<?php

declare(strict_types=1);

use Nyholm\Psr7\Factory\Psr17Factory;
use Oki\People\Exceptions\PeopleUnreachable;
use Oki\People\Testing\PeopleFake;
use Oki\People\Tests\Support\ArrayCache;
use Oki\People\Tests\Support\FrozenClock;

function photos_fake(): array
{
    $factory = new Psr17Factory;
    $fake = new PeopleFake($factory);
    $clock = new FrozenClock;

    return [$fake, $fake->people(new ArrayCache($clock), $clock, $factory)];
}

it('lists their photos on their own token', function () {
    [$fake, $people] = photos_fake();
    $fake->photos([PeopleFake::photo(['is_primary' => true]), PeopleFake::photo(['id' => 'photo-2', 'created_at' => null])]);

    $photos = $people->caller('their-token')->photos()->all();

    expect($photos)->toHaveCount(2)
        ->and($photos[0]->isPrimary)->toBeTrue()
        ->and($photos[0]->createdAt?->format('Y-m-d'))->toBe('2026-01-04')
        ->and($photos[1]->createdAt)->toBeNull()
        ->and($fake->sent[0]->getHeaderLine('Authorization'))->toBe('Bearer their-token');
});

it('adds, chooses and deletes', function () {
    [$fake, $people] = photos_fake();
    $fake->photos([PeopleFake::photo()]);
    $fake->on('/v1/my/photos', ['data' => PeopleFake::photo()], 201);
    $mine = $people->caller('their-token')->photos();

    expect($mine->upload('PNGBYTES', 'me.png', 'image/png')->id)->toBe('photo-1')
        ->and($mine->makePrimary('photo-1')->url)->toBe('https://media.example.com/photo-1.jpg');

    $mine->delete('photo-1');

    expect(array_map(fn ($sent) => $sent->getMethod().' '.$sent->getUri()->getPath(), $fake->sent))->toBe([
        'POST /v1/my/photos',
        'PUT /v1/my/photos/photo-1/primary',
        'DELETE /v1/my/photos/photo-1',
    ]);
});

it('will not read an answer that is no photo', function () {
    [$fake, $people] = photos_fake();
    $fake->on('/v1/my/photos', ['data' => [['id' => 'photo-1']]]);

    $people->caller('their-token')->photos()->all();
})->throws(PeopleUnreachable::class);
