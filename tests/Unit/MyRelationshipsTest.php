<?php

declare(strict_types=1);

use Oki\People\Exceptions\PeopleRefused;
use Oki\People\Exceptions\PeopleUnreachable;
use Oki\People\Relationships\Answer;
use Oki\People\Relationships\Category;
use Oki\People\Testing\PeopleFake;

const MY_RELATIONSHIPS = '/v1/my/relationships';

beforeEach(function () {
    $this->stage = stage();
    $this->mine = $this->stage->people->caller('access-1')->relationships();
});

it('reads a page of the ties they keep', function () {
    $this->stage->http->on(MY_RELATIONSHIPS, ['data' => [PeopleFake::relationship(), ['id' => 'broken']], 'meta' => ['next_cursor' => 'abc']]);

    $page = $this->mine->page();
    $asked = $this->stage->http->last(MY_RELATIONSHIPS);

    expect($page->relationships)->toHaveCount(1)
        ->and($page->next)->toBe('abc')
        ->and($asked?->getMethod())->toBe('GET')
        ->and($asked?->getHeaderLine('Authorization'))->toBe('Bearer access-1')
        ->and($asked?->getUri()->getQuery())->toBe('');
});

it('asks for a size and a place in the list', function () {
    $this->stage->http->on(MY_RELATIONSHIPS, ['data' => []]);

    $this->mine->page(20, 'abc');

    expect($this->stage->http->last(MY_RELATIONSHIPS)?->getUri()->getQuery())->toBe('per_page=20&cursor=abc');
});

it('reads all of them, page after page', function () {
    $this->stage->http->sequence(MY_RELATIONSHIPS, [
        [200, ['data' => [PeopleFake::relationship()], 'meta' => ['next_cursor' => 'two']]],
        [200, ['data' => [PeopleFake::relationship(['id' => 'tie-2'])], 'meta' => ['next_cursor' => null]]],
    ]);

    $all = $this->mine->all();

    expect($all)->toHaveCount(2)
        ->and($all[1]->id)->toBe('tie-2')
        ->and($this->stage->http->sent[1]->getUri()->getQuery())->toBe('per_page=100&cursor=two');
});

it('says so when People cannot be reached for their ties', function () {
    $this->stage->http->down(MY_RELATIONSHIPS);

    $this->mine->page();
})->throws(PeopleUnreachable::class);

it('claims a tie', function () {
    $this->stage->http->on(MY_RELATIONSHIPS, ['data' => PeopleFake::relationship(['status' => 'pending'])], 201);

    $tie = $this->mine->claim('person-1', 'person-2', 'parent', ['is_next_of_kin' => true, 'note' => 'Since birth.']);
    $asked = $this->stage->http->last(MY_RELATIONSHIPS);

    expect($tie->status)->toBe('pending')
        ->and($asked?->getMethod())->toBe('POST')
        ->and($asked?->getHeaderLine('Authorization'))->toBe('Bearer access-1')
        ->and(json_decode((string) $asked?->getBody(), true))
        ->toBe(['is_next_of_kin' => true, 'note' => 'Since birth.', 'subject_id' => 'person-1', 'object_id' => 'person-2', 'type' => 'parent']);
});

it('claims a tie with nothing else said', function () {
    $this->stage->http->on(MY_RELATIONSHIPS, ['data' => PeopleFake::relationship()], 201);

    $this->mine->claim('person-1', 'person-2', 'parent');

    expect(json_decode((string) $this->stage->http->last(MY_RELATIONSHIPS)?->getBody(), true))
        ->toBe(['subject_id' => 'person-1', 'object_id' => 'person-2', 'type' => 'parent']);
});

it('cannot claim what the details would overwrite', function () {
    $this->stage->http->on(MY_RELATIONSHIPS, ['data' => PeopleFake::relationship()], 201);

    $this->mine->claim('person-1', 'person-2', 'parent', ['type' => 'sibling', 'object_id' => 'person-9']);

    expect(json_decode((string) $this->stage->http->last(MY_RELATIONSHIPS)?->getBody(), true))
        ->toMatchArray(['object_id' => 'person-2', 'type' => 'parent']);
});

it('refuses a claim about somebody they do not keep', function () {
    $this->stage->http->on(MY_RELATIONSHIPS, ['message' => 'This action is unauthorized.'], 403);

    $this->mine->claim('person-9', 'person-2', 'parent');
})->throws(PeopleRefused::class);

it('says why People will not take a tie', function () {
    $this->stage->http->on(MY_RELATIONSHIPS, ['message' => 'The given data was invalid.', 'errors' => ['object_id' => ['Nobody is related to themselves.']]], 422);

    try {
        $this->mine->claim('person-1', 'person-1', 'parent');
    } catch (PeopleRefused $refused) {
        expect($refused->sentences())->toBe(['Nobody is related to themselves.']);

        return;
    }

    throw new RuntimeException('Was not refused.');
});

it('says so when People takes a claim and does not say what it is', function () {
    $this->stage->http->on(MY_RELATIONSHIPS, ['data' => ['status' => 'pending']], 201);

    $this->mine->claim('person-1', 'person-2', 'parent');
})->throws(PeopleUnreachable::class, 'People took a relationship and did not say what it is.');

it('answers a tie claimed about them', function () {
    $this->stage->http->on(MY_RELATIONSHIPS.'/tie-1/answer', ['data' => PeopleFake::relationship()]);

    $tie = $this->mine->answer('tie-1', Answer::Confirmed, 'Yes, that is my mother.');
    $asked = $this->stage->http->last(MY_RELATIONSHIPS.'/tie-1/answer');

    expect($tie->id)->toBe('tie-1')
        ->and($asked?->getMethod())->toBe('POST')
        ->and(json_decode((string) $asked?->getBody(), true))->toBe(['claim' => 'confirmed', 'note' => 'Yes, that is my mother.']);
});

it('answers without a note', function () {
    $this->stage->http->on(MY_RELATIONSHIPS.'/tie-1/answer', ['data' => PeopleFake::relationship()]);

    $this->mine->answer('tie-1', Answer::Retracted);

    expect(json_decode((string) $this->stage->http->last(MY_RELATIONSHIPS.'/tie-1/answer')?->getBody(), true))->toBe(['claim' => 'retracted']);
});

it('refuses an answer that is not theirs to give', function () {
    $this->stage->http->on(MY_RELATIONSHIPS.'/tie-1/answer', ['message' => 'This action is unauthorized.'], 403);

    $this->mine->answer('tie-1', Answer::Confirmed);
})->throws(PeopleRefused::class);

it('says so when People takes an answer and does not say what the tie is', function () {
    $this->stage->http->on(MY_RELATIONSHIPS.'/tie-1/answer', ['data' => []]);

    $this->mine->answer('tie-1', Answer::Denied);
})->throws(PeopleUnreachable::class, 'People took an answer and did not say what the relationship is.');

it('writes a relationship id into the path safely', function () {
    $this->stage->http->on(MY_RELATIONSHIPS.'/a%2Fb/answer', ['data' => PeopleFake::relationship()]);

    $this->mine->answer('a/b', Answer::Denied);

    expect($this->stage->http->asked(MY_RELATIONSHIPS.'/a%2Fb/answer'))->toBe(1);
});

it('reads the ties put to them', function () {
    $this->stage->http->on(MY_RELATIONSHIPS.'/suggestions', ['data' => [
        ['id' => 'tie-9', 'person' => PeopleFake::personSummary(), 'type' => 'sibling', 'relationship_type' => PeopleFake::relationshipType(['slug' => 'sibling'])],
        ['id' => 'tie-10'],
    ]]);

    $suggestions = $this->mine->suggestions();

    expect($suggestions)->toHaveCount(1)
        ->and($suggestions[0]->id)->toBe('tie-9')
        ->and($this->stage->http->last(MY_RELATIONSHIPS.'/suggestions')?->getHeaderLine('Authorization'))->toBe('Bearer access-1');
});

it('refuses suggestions to somebody who is no person', function () {
    $this->stage->http->on(MY_RELATIONSHIPS.'/suggestions', ['message' => 'Not found.'], 404);

    $this->mine->suggestions();
})->throws(PeopleRefused::class);

it('reads who they reach', function () {
    $this->stage->http->on('/v1/my/network', ['data' => [
        ['person' => PeopleFake::personSummary(['id' => 'person-3']), 'degree' => 2, 'through' => PeopleFake::relationship()],
        ['degree' => 1],
    ]]);

    $reached = $this->mine->network();

    expect($reached)->toHaveCount(1)
        ->and($reached[0]->person->id)->toBe('person-3')
        ->and($reached[0]->degree)->toBe(2)
        ->and($reached[0]->through?->type)->toBe('parent')
        ->and($this->stage->http->last('/v1/my/network')?->getUri()->getQuery())->toBe('');
});

it('narrows who they reach', function () {
    $this->stage->http->on('/v1/my/network', ['data' => []]);

    $this->mine->network(Category::Household, 3);

    expect($this->stage->http->last('/v1/my/network')?->getUri()->getQuery())->toBe('category=household&depth=3');
});

it('says so when People cannot be reached for the network', function () {
    $this->stage->http->down('/v1/my/network');

    $this->mine->network();
})->throws(PeopleUnreachable::class);
