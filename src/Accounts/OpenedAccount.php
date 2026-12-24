<?php

declare(strict_types=1);

namespace Oki\People\Accounts;

use Oki\People\Exceptions\PeopleUnreachable;
use Oki\People\Support\Payload;

/**
 * An account People has just opened for a person, and the password it opened
 * it with, in plain text.
 *
 * People shows the password once and never again. Hand it to whoever asked for
 * it and keep no copy: `mustChange` says it is not meant to outlive its first
 * use, and nobody but the owner ever chooses one.
 */
final readonly class OpenedAccount
{
    public function __construct(
        /** People's user id — the account. */
        public string $id,
        /** People's person id — who it was opened for. */
        public string $personId,
        public string $password,
        public bool $mustChange = true,
    ) {}

    /**
     * @param  array<string, mixed>  $row
     *
     * @throws PeopleUnreachable when People opened an account and did not say which, or with what.
     */
    public static function from(array $row): self
    {
        $id = Payload::text($row, 'id');
        $personId = Payload::text($row, 'person_id');
        $password = Payload::text($row, 'password');

        if ($id === null || $personId === null || $password === null) {
            throw new PeopleUnreachable('People opened an account and did not say which, or what its password is.');
        }

        return new self($id, $personId, $password, Payload::flag($row, 'must_change', true));
    }
}
