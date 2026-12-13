<?php

declare(strict_types=1);

namespace Oki\People\Photos;

use DateTimeImmutable;
use Oki\People\Exceptions\PeopleUnreachable;
use Oki\People\Support\Payload;

/**
 * One photo in somebody's library at People.
 */
final readonly class Photo
{
    /**
     * @param  bool  $isPrimary  Whether they are shown by this one.
     */
    public function __construct(
        public string $id,
        public string $url,
        public bool $isPrimary = false,
        public ?DateTimeImmutable $createdAt = null,
    ) {}

    /**
     * @param  array<string, mixed>  $row
     *
     * @throws PeopleUnreachable when People answered with something that is not a photo.
     */
    public static function from(array $row): self
    {
        $id = Payload::text($row, 'id');
        $url = Payload::text($row, 'url');

        if ($id === null || $url === null) {
            throw new PeopleUnreachable('People answered with no photo.');
        }

        return new self($id, $url, Payload::flag($row, 'is_primary'), Payload::moment($row, 'created_at'));
    }
}
