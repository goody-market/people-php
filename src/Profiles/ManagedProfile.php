<?php

declare(strict_types=1);

namespace Oki\People\Profiles;

use Oki\People\Exceptions\PeopleUnreachable;
use Oki\People\Register\Person;
use Oki\People\Support\Payload;

/**
 * A profile as a client that keeps a register of people reads it.
 */
final readonly class ManagedProfile
{
    /**
     * @param  bool  $selfManaged  The record is somebody's own to keep: a client may fill what is empty and change nothing already there.
     */
    public function __construct(
        public Person $person,
        public bool $selfManaged,
    ) {}

    /**
     * @param  array<string, mixed>  $row
     *
     * @throws PeopleUnreachable when People answered with something that is not a profile.
     */
    public static function from(array $row): self
    {
        $person = Person::from($row);

        if ($person === null) {
            throw new PeopleUnreachable('People answered with no profile.');
        }

        // Read as somebody's own where People does not say.
        return new self($person, Payload::flag($row, 'self_managed', true));
    }
}
