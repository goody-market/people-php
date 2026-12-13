<?php

declare(strict_types=1);

use Nyholm\Psr7\Factory\Psr17Factory;
use Oki\People\Exceptions\PeopleRefused;
use Oki\People\Exceptions\PeopleUnreachable;
use Oki\People\Testing\PeopleFake;
use Oki\People\Tests\Support\ArrayCache;
use Oki\People\Tests\Support\FrozenClock;

function profiles_fake(): array
{
    $factory = new Psr17Factory;
    $fake = new PeopleFake($factory);
    $clock = new FrozenClock;

    return [$fake, $fake->people(new ArrayCache($clock), $clock, $factory, apiKey: 'pk_mine.key')];
}

it('reads a profile on the key, naming who it acts for', function () {
    [$fake, $people] = profiles_fake();
    $fake->profile('person-1', ['gender' => 'female', 'date_of_birth' => '1990-01-02', 'self_managed' => true]);

    $profile = $people->managedProfiles('account-9')->of('person-1');

    expect($profile->selfManaged)->toBeTrue()
        ->and($profile->person->gender)->toBe('female')
        ->and($profile->person->dateOfBirth?->format('Y-m-d'))->toBe('1990-01-02')
        ->and($fake->sent[0]->getHeaderLine('Authorization'))->toBe('Bearer pk_mine.key')
        ->and($fake->sent[0]->getHeaderLine('X-Acting-For'))->toBe('account-9');
});

it('reads a record People says nothing about as somebody\'s own', function () {
    [$fake, $people] = profiles_fake();
    $fake->on('/v1/manage/identity/people/person-1', ['data' => PeopleFake::personSummary()]);

    expect($people->managedProfiles()->of('person-1')->selfManaged)->toBeTrue()
        ->and($fake->sent[0]->hasHeader('X-Acting-For'))->toBeFalse();
});

it('will not read an answer that names nobody', function () {
    [$fake, $people] = profiles_fake();
    $fake->on('/v1/manage/identity/people/person-1', ['data' => []]);

    $people->managedProfiles()->of('person-1');
})->throws(PeopleUnreachable::class);

it('changes what it is given', function () {
    [$fake, $people] = profiles_fake();
    $fake->profile('person-1', ['last_name' => 'King']);

    $profile = $people->managedProfiles()->change('person-1', ['last_name' => 'King']);

    expect($profile->person->lastName)->toBe('King')
        ->and($profile->selfManaged)->toBeFalse()
        ->and($fake->sent[0]->getMethod())->toBe('PATCH')
        ->and((string) $fake->sent[0]->getBody())->toBe('{"last_name":"King"}');
});

it('sends a picture as one file in a multipart form', function () {
    [$fake, $people] = profiles_fake();
    $fake->profile('person-1', ['avatar_url' => 'https://media.example.com/a.png']);

    $profile = $people->managedProfiles()->uploadPicture('person-1', 'PNGBYTES', "a\"\r\n.png", "image/png\r\n");
    $sent = $fake->sent[0];

    expect($profile->person->avatarUrl)->toBe('https://media.example.com/a.png')
        ->and($sent->getMethod())->toBe('POST')
        ->and($sent->getUri()->getPath())->toBe('/v1/manage/identity/people/person-1/avatar')
        ->and($sent->getHeaderLine('Content-Type'))->toStartWith('multipart/form-data; boundary=people-')
        ->and((string) $sent->getBody())->toContain('name="photo"; filename="a.png"')
        ->toContain("Content-Type: image/png\r\n\r\nPNGBYTES\r\n--people-");
});

it('answers the photo it added', function () {
    [$fake, $people] = profiles_fake();
    $fake->profile('person-1', ['photo' => PeopleFake::photo()]);

    $managed = $people->managedProfiles();

    expect($managed->uploadPicture('person-1', 'PNGBYTES', 'a.png', 'image/png')->photo?->id)->toBe('photo-1')
        ->and($managed->of('person-1')->photo)->not->toBeNull();
});

it('takes a picture away', function () {
    [$fake, $people] = profiles_fake();
    $fake->profile('person-1');

    $people->managedProfiles()->removePicture('person-1');

    expect($fake->sent[0]->getMethod())->toBe('DELETE')
        ->and($fake->sent[0]->getUri()->getPath())->toBe('/v1/manage/identity/people/person-1/avatar');
});

it('says so where People refuses', function () {
    [$fake, $people] = profiles_fake();
    $fake->profile('person-1', status: 422);

    $people->managedProfiles()->change('person-1', ['first_name' => 'Ada']);
})->throws(PeopleRefused::class);
