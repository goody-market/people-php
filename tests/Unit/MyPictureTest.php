<?php

declare(strict_types=1);

use Nyholm\Psr7\Factory\Psr17Factory;
use Oki\People\Testing\PeopleFake;
use Oki\People\Tests\Support\ArrayCache;
use Oki\People\Tests\Support\FrozenClock;

it('changes the caller\'s own picture on their own token', function () {
    $factory = new Psr17Factory;
    $fake = new PeopleFake($factory);
    $clock = new FrozenClock;
    $people = $fake->people(new ArrayCache($clock), $clock, $factory);
    $fake->on('/v1/my/avatar', ['data' => ['id' => 'account-1', 'person' => PeopleFake::personSummary(['avatar_url' => 'https://media.example.com/me.jpg'])]]);
    $mine = $people->caller('their-token')->profile();

    expect($mine->uploadPicture('JPEG', 'me.jpg', 'image/jpeg')->person?->avatarUrl)->toBe('https://media.example.com/me.jpg')
        ->and($mine->removePicture()->id)->toBe('account-1')
        ->and($fake->sent[0]->getHeaderLine('Authorization'))->toBe('Bearer their-token')
        ->and((string) $fake->sent[0]->getBody())->toContain('name="photo"; filename="me.jpg"')
        ->and($fake->sent[1]->getMethod())->toBe('DELETE');
});
