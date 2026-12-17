<?php

declare(strict_types=1);

use Oki\People\Config;
use Oki\People\Exceptions\PeopleRefused;
use Oki\People\Exceptions\PeopleUnreachable;
use Oki\People\Identity\AliasSet;
use Oki\People\Tests\Support\ArrayCache;
use Oki\People\Tests\Support\FakePeople;
use Oki\People\Tests\Support\FrozenClock;
use Oki\People\Tests\Support\Stage;

const ALIASES = '/v1/manage/identity/workspaces/ws-1/users/user-1/aliases';

it('replaces the forms an account is typed as, on this service\'s own key', function () {
    $stage = stage();
    $stage->http->on(ALIASES, ['data' => ['aliases' => ['633-022', '022'], 'skipped' => ['633022']]]);

    $set = $stage->people->aliases()->replace('ws-1', 'user-1', ['633-022', '633022', '022']);
    $asked = $stage->http->last(ALIASES);

    expect($set->aliases)->toBe(['633-022', '022'])
        ->and($set->skipped)->toBe(['633022'])
        ->and($set->isComplete())->toBeFalse()
        ->and($asked?->getMethod())->toBe('PUT')
        ->and($asked?->getHeaderLine('Authorization'))->toBe('Bearer '.API_KEY)
        ->and(json_decode((string) $asked?->getBody(), true))->toBe(['aliases' => ['633-022', '633022', '022']]);
});

it('says nothing was skipped when every form was stored', function () {
    $stage = stage();
    $stage->http->on(ALIASES, ['data' => ['aliases' => ['022'], 'skipped' => []]]);

    expect($stage->people->aliases()->replace('ws-1', 'user-1', ['022'])->isComplete())->toBeTrue();
});

it('clears the forms by replacing them with none', function () {
    $stage = stage();
    $stage->http->on(ALIASES, ['data' => ['aliases' => [], 'skipped' => []]]);

    $set = $stage->people->aliases()->replace('ws-1', 'user-1', []);

    expect($set->aliases)->toBe([])
        ->and(json_decode((string) $stage->http->last(ALIASES)?->getBody(), true))->toBe(['aliases' => []]);
});

it('reads an answer that names nothing as an empty set', function () {
    expect(AliasSet::from([]))->toEqual(new AliasSet);
});

it('encodes a workspace or account that is not a plain word', function () {
    $stage = stage();
    $stage->http->on('/v1/manage/identity/workspaces/a%2Fb/users/user-1/aliases', ['data' => ['aliases' => ['x']]]);

    expect($stage->people->aliases()->replace('a/b', 'user-1', ['x'])->aliases)->toBe(['x']);
});

it('removes every form held for an account in a workspace', function () {
    $stage = stage();
    $stage->http->on(ALIASES, [], 204);

    $stage->people->aliases()->remove('ws-1', 'user-1');
    $asked = $stage->http->last(ALIASES);

    expect($asked?->getMethod())->toBe('DELETE')
        ->and($asked?->getHeaderLine('Authorization'))->toBe('Bearer '.API_KEY);
});

it('refuses to write when the key does not name identity.alias', function () {
    $stage = stage();
    $stage->http->on(ALIASES, ['message' => 'This action is unauthorized.'], 403);

    $stage->people->aliases()->replace('ws-1', 'user-1', ['022']);
})->throws(PeopleRefused::class, 'This action is unauthorized.');

it('carries People\'s reasons for refusing the forms', function () {
    $stage = stage();
    $stage->http->on(ALIASES, ['message' => 'Invalid.', 'errors' => ['aliases.0' => ['Too long.']]], 422);

    try {
        $stage->people->aliases()->replace('ws-1', 'user-1', [str_repeat('1', 65)]);
    } catch (PeopleRefused $refused) {
        expect($refused->status)->toBe(422)->and($refused->errors())->toBe(['aliases.0' => ['Too long.']]);
    }
});

it('refuses to remove when the key may not', function () {
    $stage = stage();
    $stage->http->on(ALIASES, ['message' => 'Unauthenticated.'], 401);

    $stage->people->aliases()->remove('ws-1', 'user-1');
})->throws(PeopleRefused::class, 'Unauthenticated.');

it('says so when People cannot be reached about aliases', function () {
    $stage = stage();
    $stage->http->down(ALIASES);

    $stage->people->aliases()->replace('ws-1', 'user-1', ['022']);
})->throws(PeopleUnreachable::class);

it('will not write aliases without the key People issued to this service', function () {
    $clock = new FrozenClock;
    $http = new FakePeople;
    $stage = new Stage($http, $clock, new ArrayCache($clock), new Config(issuer: ISSUER, clientId: CLIENT));

    expect(fn () => $stage->people->aliases()->replace('ws-1', 'user-1', ['022']))
        ->toThrow(InvalidArgumentException::class, 'This needs the API key People issued to this service.')
        ->and($http->sent)->toBe([]);
});
