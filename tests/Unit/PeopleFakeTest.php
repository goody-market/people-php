<?php

declare(strict_types=1);

use Nyholm\Psr7\Factory\Psr17Factory;
use Oki\People\Exceptions\PeopleRefused;
use Oki\People\Relationships\Purpose;
use Oki\People\Testing\PeopleFake;
use Oki\People\Tests\Support\ArrayCache;
use Oki\People\Tests\Support\FrozenClock;

function fake_people(?array $keys = null): array
{
    $factory = new Psr17Factory;
    $fake = new PeopleFake($factory, keys: $keys);
    $clock = new FrozenClock;

    return [$fake, $fake->people(new ArrayCache($clock), $clock, $factory)];
}

it('issues tokens the SDK verifies, with nothing going over the network', function () {
    [$fake, $people] = fake_people();

    $token = $people->accessTokens()->verify($fake->token('user-9', ['scopes' => ['orders.read']]));

    expect($token->subject)->toBe('user-9')
        ->and($token->can('orders.read'))->toBeTrue()
        ->and($token->clientId)->toBe('client-1')
        ->and($fake->sent)->toHaveCount(2);
});

it('signs with the keypair it is given', function () {
    [$fake] = fake_people(keypair());

    expect($fake->keys)->toBe(keypair());
});

it('answers whatever else it is told to', function () {
    [$fake, $people] = fake_people();
    $fake->on('/oauth/userinfo', ['sub' => 'user-9', 'name' => 'Ada']);

    expect($people->userinfo()->of('access')->name)->toBe('Ada');
});

it('knows nothing it was not told', function () {
    [$fake, $people] = fake_people();

    $people->userinfo()->of('access');
})->throws(PeopleRefused::class);

it('refuses to issue a token for nobody', function () {
    [$fake] = fake_people();

    $fake->token('');
})->throws(RuntimeException::class);

it('refuses a keypair that is not RSA', function () {
    $ec = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']) ?: throw new RuntimeException('No key.');
    openssl_pkey_export($ec, $private);
    [$fake, $people] = fake_people(['private' => $private, 'public' => openssl_pkey_get_details($ec)['key']]);

    $fake->sendRequest((new Psr17Factory)->createRequest('GET', 'https://people.example.com/oauth/jwks'));
})->throws(RuntimeException::class, 'not an RSA key');

it('answers the relationship types and regions it is given', function () {
    [$fake, $people] = fake_people();
    $fake->relationshipTypes([PeopleFake::relationshipType()])
        ->regions([PeopleFake::region(), PeopleFake::region(['id' => 'gh', 'name' => 'Ghana'])])
        ->levels('ng', [['position' => 1, 'type' => 'state', 'name' => 'State', 'expected' => true]]);

    expect($people->relationshipTypes()->all()[0]->slug)->toBe('parent')
        ->and($people->regions()->options())->toHaveCount(2)
        ->and($people->regions()->levels('ng')[0]->name)->toBe('State');
});

it('answers somebody\'s ties and network on the key it is configured with', function () {
    [$fake, $people] = fake_people();
    $fake->relationships([PeopleFake::relationship()], next: 'abc')
        ->relationships([PeopleFake::relationship(['id' => 'tie-2'])], 'person-1')
        ->network([['person' => PeopleFake::personSummary(), 'degree' => 1]])
        ->network([['person' => PeopleFake::personSummary(['id' => 'person-3']), 'degree' => 2]], 'person-1');
    $caller = $people->caller($fake->token('user-1'));

    expect($caller->relationships()->page()->next)->toBe('abc')
        ->and($caller->relationships()->network()[0]->degree)->toBe(1)
        ->and($people->relationships()->page('person-1', Purpose::Welfare)->relationships[0]->id)->toBe('tie-2')
        ->and($people->relationships()->network('person-1', Purpose::Welfare)[0]->person->id)->toBe('person-3');
});

it('is configured with a key of its own, or none', function () {
    $factory = new Psr17Factory;
    $fake = new PeopleFake($factory);
    $clock = new FrozenClock;

    expect($fake->people(new ArrayCache($clock), $clock, $factory, apiKey: 'pk_mine.key')->config->apiKey)->toBe('pk_mine.key')
        ->and($fake->people(new ArrayCache($clock), $clock, $factory)->config->apiKey())->not->toBe('');
});
