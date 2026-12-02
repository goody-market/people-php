<?php

declare(strict_types=1);

use Oki\People\Exceptions\PeopleRefused;
use Oki\People\Exceptions\PeopleUnreachable;

const REGIONS = '/v1/regions';

beforeEach(function () {
    $this->stage = stage();
    $this->regions = $this->stage->people->regions();
});

it('lists the countries on no credential', function () {
    $this->stage->http->on(REGIONS, ['data' => [
        ['id' => 'ng', 'name' => 'Nigeria', 'type' => 'country', 'type_name' => 'Country', 'parent_id' => null, 'has_children' => true],
        ['id' => 'gh', 'name' => 'Ghana'],
        ['id' => 'no-name'],
    ]]);

    $regions = $this->regions->options();
    $asked = $this->stage->http->last(REGIONS);

    expect($regions)->toHaveCount(2)
        ->and($regions[0]->name)->toBe('Nigeria')
        ->and($regions[0]->type)->toBe('country')
        ->and($regions[0]->typeName)->toBe('Country')
        ->and($regions[0]->parentId)->toBeNull()
        ->and($regions[0]->hasChildren)->toBeTrue()
        ->and($regions[1]->hasChildren)->toBeNull()
        ->and($asked?->getUri()->getQuery())->toBe('')
        ->and($asked?->hasHeader('Authorization'))->toBeFalse();
});

it('narrows by parent, search, kind and size', function () {
    $this->stage->http->on(REGIONS, ['data' => []]);

    $this->regions->options('ng', 'Enu', 'state', 5);

    expect($this->stage->http->last(REGIONS)?->getUri()->getQuery())->toBe('parent=ng&search=Enu&type=state&limit=5');
});

it('leaves out what it was not asked to narrow by', function () {
    $this->stage->http->on(REGIONS, ['data' => []]);

    $this->regions->options(search: '');

    expect($this->stage->http->last(REGIONS)?->getUri()->getQuery())->toBe('');
});

it('says so when People cannot be reached for regions', function () {
    $this->stage->http->down(REGIONS);

    $this->regions->options();
})->throws(PeopleUnreachable::class);

it('reads the ladder a country asks its addresses for', function () {
    $this->stage->http->on(REGIONS.'/ng/levels', ['data' => [
        ['position' => 1, 'type' => 'state', 'name' => 'State', 'expected' => true],
        ['position' => 2, 'type' => 'lga', 'name' => 'Local Government Area', 'expected' => false],
        ['position' => 3, 'type' => 'city'],
        ['position' => 'x', 'type' => 'town', 'name' => 'Town'],
    ]]);

    $levels = $this->regions->levels('ng');

    expect($levels)->toHaveCount(2)
        ->and($levels[0]->position)->toBe(1)
        ->and($levels[0]->type)->toBe('state')
        ->and($levels[0]->expected)->toBeTrue()
        ->and($levels[1]->name)->toBe('Local Government Area')
        ->and($levels[1]->expected)->toBeFalse();
});

it('writes a region id into the path safely', function () {
    $this->stage->http->on(REGIONS.'/a%20b/levels', ['data' => []]);

    expect($this->regions->levels('a b'))->toBe([])
        ->and($this->stage->http->asked(REGIONS.'/a%20b/levels'))->toBe(1);
});

it('answers empty for a region People does not know', function () {
    $this->stage->http->on(REGIONS.'/nowhere/levels', ['message' => 'Not found.'], 404);

    expect($this->regions->levels('nowhere'))->toBe([]);
});

it('does not hide a refusal behind an empty ladder', function () {
    $this->stage->http->on(REGIONS.'/ng/levels', ['message' => 'Too many requests.'], 429);

    $this->regions->levels('ng');
})->throws(PeopleRefused::class);

it('says so when People cannot be reached for levels', function () {
    $this->stage->http->down(REGIONS.'/ng/levels');

    $this->regions->levels('ng');
})->throws(PeopleUnreachable::class);
