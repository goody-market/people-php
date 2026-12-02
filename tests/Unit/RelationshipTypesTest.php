<?php

declare(strict_types=1);

use Oki\People\Exceptions\PeopleRefused;
use Oki\People\Exceptions\PeopleUnreachable;
use Oki\People\Testing\PeopleFake;

const RELATIONSHIP_TYPES = '/v1/relationship-types';

beforeEach(function () {
    $this->stage = stage();
});

it('lists the ways two people can be related, on no credential', function () {
    $this->stage->http->on(RELATIONSHIP_TYPES, ['data' => [
        PeopleFake::relationshipType(),
        PeopleFake::relationshipType(['id' => 'type-2', 'name' => 'Friend', 'slug' => 'friend', 'is_symmetric' => true, 'inverse' => 'friend']),
        ['slug' => 'nameless'],
    ]]);

    $types = $this->stage->people->relationshipTypes()->all();

    expect($types)->toHaveCount(2)
        ->and($types[0]->slug)->toBe('parent')
        ->and($types[1]->isSymmetric)->toBeTrue()
        ->and($this->stage->http->last(RELATIONSHIP_TYPES)?->hasHeader('Authorization'))->toBeFalse();
});

it('refuses with what People said', function () {
    $this->stage->http->on(RELATIONSHIP_TYPES, ['message' => 'Too many attempts.'], 429);

    $this->stage->people->relationshipTypes()->all();
})->throws(PeopleRefused::class, 'Too many attempts.');

it('says so when People cannot be reached for the types', function () {
    $this->stage->http->down(RELATIONSHIP_TYPES);

    $this->stage->people->relationshipTypes()->all();
})->throws(PeopleUnreachable::class);
