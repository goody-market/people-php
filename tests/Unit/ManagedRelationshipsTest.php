<?php

declare(strict_types=1);

use Nyholm\Psr7\Response;
use Oki\People\Exceptions\PeopleRefused;
use Oki\People\Exceptions\PeopleUnreachable;
use Oki\People\Relationships\Category;
use Oki\People\Relationships\Purpose;
use Oki\People\Testing\PeopleFake;

const MANAGED = '/v1/manage/people/person-1/relationships';

beforeEach(function () {
    $this->stage = stage();
    $this->onKey = $this->stage->people->relationships('user-7');
    $this->onToken = $this->stage->people->caller('access-1')->managedRelationships();
});

it('reads somebody\'s ties on the service key, naming who it is for', function () {
    $this->stage->http->on(MANAGED, ['data' => [PeopleFake::relationship(), ['id' => 'broken']], 'meta' => ['next_cursor' => 'abc']]);

    $page = $this->onKey->page('person-1', Purpose::Welfare);
    $asked = $this->stage->http->last(MANAGED);

    expect($page->relationships)->toHaveCount(1)
        ->and($page->next)->toBe('abc')
        ->and($asked?->getHeaderLine('Authorization'))->toBe('Bearer '.API_KEY)
        ->and($asked?->getHeaderLine('X-Acting-For'))->toBe('user-7')
        ->and($asked?->getUri()->getQuery())->toBe('purpose=welfare');
});

it('reads them on a manager\'s own token, which names nobody else', function () {
    $this->stage->http->on(MANAGED, ['data' => []]);

    $this->onToken->page('person-1', Purpose::Support, Category::Legal, 10, 'abc');
    $asked = $this->stage->http->last(MANAGED);

    expect($asked?->getHeaderLine('Authorization'))->toBe('Bearer access-1')
        ->and($asked?->hasHeader('X-Acting-For'))->toBeFalse()
        ->and($asked?->getUri()->getQuery())->toBe('purpose=support&category=legal&per_page=10&cursor=abc');
});

it('reads on the key alone where nobody is named', function () {
    $this->stage->http->on(MANAGED, ['data' => []]);

    $this->stage->people->relationships()->page('person-1', Purpose::Emergency);

    expect($this->stage->http->last(MANAGED)?->hasHeader('X-Acting-For'))->toBeFalse();
});

it('reads all of somebody\'s ties, page after page', function () {
    $this->stage->http->sequence(MANAGED, [
        [200, ['data' => [PeopleFake::relationship()], 'meta' => ['next_cursor' => 'two']]],
        [200, ['data' => [PeopleFake::relationship(['id' => 'tie-2'])]]],
    ]);

    $all = $this->onKey->of('person-1', Purpose::Welfare, Category::Family);

    expect($all)->toHaveCount(2)
        ->and($this->stage->http->sent[0]->getUri()->getQuery())->toBe('purpose=welfare&category=family&per_page=100')
        ->and($this->stage->http->sent[1]->getUri()->getQuery())->toBe('purpose=welfare&category=family&per_page=100&cursor=two');
});

it('refuses a read it may not make', function () {
    $this->stage->http->on(MANAGED, ['message' => 'This action is unauthorized.'], 403);

    $this->onKey->of('person-1', Purpose::Welfare);
})->throws(PeopleRefused::class, 'This action is unauthorized.');

it('says so when People cannot be reached for somebody\'s ties', function () {
    $this->stage->http->down(MANAGED);

    $this->onKey->page('person-1', Purpose::Welfare);
})->throws(PeopleUnreachable::class);

it('reads who somebody reaches', function () {
    $this->stage->http->on('/v1/manage/people/person-1/network', ['data' => [
        ['person' => PeopleFake::personSummary(['id' => 'person-3']), 'degree' => 1, 'through' => PeopleFake::relationship()],
        ['degree' => 2],
    ]]);

    $reached = $this->onKey->network('person-1', Purpose::Emergency, Category::Household, 2);
    $asked = $this->stage->http->last('/v1/manage/people/person-1/network');

    expect($reached)->toHaveCount(1)
        ->and($reached[0]->person->id)->toBe('person-3')
        ->and($asked?->getHeaderLine('X-Acting-For'))->toBe('user-7')
        ->and($asked?->getUri()->getQuery())->toBe('purpose=emergency&category=household&depth=2');
});

it('reads the network on the purpose alone', function () {
    $this->stage->http->on('/v1/manage/people/person-1/network', ['data' => []]);

    $this->onToken->network('person-1', Purpose::Investigation);

    expect($this->stage->http->last('/v1/manage/people/person-1/network')?->getUri()->getQuery())->toBe('purpose=investigation');
});

it('says so when People cannot be reached for the network', function () {
    $this->stage->http->down('/v1/manage/people/person-1/network');

    $this->onKey->network('person-1', Purpose::Welfare);
})->throws(PeopleUnreachable::class);

it('writes a tie down', function () {
    $this->stage->http->on(MANAGED, ['data' => PeopleFake::relationship()], 201);

    $tie = $this->onKey->assert('person-1', 'person-2', 'parent', ['is_next_of_kin' => true, 'evidence_type' => 'document', 'evidence_id' => 'doc-1']);
    $asked = $this->stage->http->last(MANAGED);

    expect($tie->source)->toBe('admin')
        ->and($asked?->getMethod())->toBe('POST')
        ->and($asked?->getHeaderLine('Authorization'))->toBe('Bearer '.API_KEY)
        ->and($asked?->getHeaderLine('X-Acting-For'))->toBe('user-7')
        ->and(json_decode((string) $asked?->getBody(), true))
        ->toBe(['is_next_of_kin' => true, 'evidence_type' => 'document', 'evidence_id' => 'doc-1', 'object_id' => 'person-2', 'type' => 'parent']);
});

it('writes a tie down with nothing else said', function () {
    $this->stage->http->on(MANAGED, ['data' => PeopleFake::relationship()], 201);

    $this->onToken->assert('person-1', 'person-2', 'parent');

    expect(json_decode((string) $this->stage->http->last(MANAGED)?->getBody(), true))->toBe(['object_id' => 'person-2', 'type' => 'parent']);
});

it('says why People will not write a tie', function () {
    $this->stage->http->on(MANAGED, ['message' => 'The given data was invalid.', 'errors' => ['type' => ['Relationship is "cousin" — ask /v1/relationship-types for the ones this register knows.']]], 422);

    try {
        $this->onKey->assert('person-1', 'person-2', 'cousin');
    } catch (PeopleRefused $refused) {
        expect($refused->status)->toBe(422)
            ->and($refused->errors())->toHaveKey('type');

        return;
    }

    throw new RuntimeException('Was not refused.');
});

it('says so when People writes a tie and does not say what it is', function () {
    $this->stage->http->on(MANAGED, ['data' => []], 201);

    $this->onKey->assert('person-1', 'person-2', 'parent');
})->throws(PeopleUnreachable::class, 'People took a relationship and did not say what it is.');

it('retracts a tie', function () {
    $this->stage->http->on(MANAGED.'/tie-1', ['data' => PeopleFake::relationship(['status' => 'rejected', 'is_current' => false])]);

    $tie = $this->onKey->retract('person-1', 'tie-1');
    $asked = $this->stage->http->last(MANAGED.'/tie-1');

    expect($tie->status)->toBe('rejected')
        ->and($tie->isCurrent)->toBeFalse()
        ->and($asked?->getMethod())->toBe('DELETE')
        ->and($asked?->getHeaderLine('Authorization'))->toBe('Bearer '.API_KEY);
});

it('refuses to retract a tie that names nobody by that id', function () {
    $this->stage->http->on(MANAGED.'/tie-9', ['message' => 'Not found.'], 404);

    $this->onToken->retract('person-1', 'tie-9');
})->throws(PeopleRefused::class);

it('says so when People retracts a tie and does not say what it is', function () {
    $this->stage->http->on(MANAGED.'/tie-1', fn (): Response => new Response(204));

    $this->onKey->retract('person-1', 'tie-1');
})->throws(PeopleUnreachable::class, 'People retracted a relationship and did not say what it is.');

it('writes ids into the path safely', function () {
    $this->stage->http->on('/v1/manage/people/a%20b/relationships', ['data' => []]);

    $this->onKey->page('a b', Purpose::Welfare);

    expect($this->stage->http->asked('/v1/manage/people/a%20b/relationships'))->toBe(1);
});

it('needs the service key to read on it', function () {
    $stage = stage();
    $people = new Oki\People\People(
        new Oki\People\Config(issuer: ISSUER),
        $stage->http,
        new Nyholm\Psr7\Factory\Psr17Factory,
        new Nyholm\Psr7\Factory\Psr17Factory,
        $stage->cache,
        $stage->clock,
    );

    $people->relationships();
})->throws(InvalidArgumentException::class, 'API key');
