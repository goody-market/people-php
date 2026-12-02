<?php

declare(strict_types=1);

namespace Oki\People\Relationships;

use Oki\People\Exceptions\PeopleRefused;
use Oki\People\Exceptions\PeopleUnreachable;
use Oki\People\Http\Transport;
use Oki\People\Support\Payload;

/**
 * The ways two people can be related, as a picker draws them.
 *
 * On no credential at all: that "parent" and "guardian" exist is no fact about
 * anybody.
 */
final readonly class RelationshipTypes
{
    public function __construct(
        private string $issuer,
        private Transport $http,
    ) {}

    /**
     * Every type, by name.
     *
     * @return list<RelationshipType>
     *
     * @throws PeopleRefused|PeopleUnreachable
     */
    public function all(): array
    {
        return RelationshipType::all(Payload::rows($this->http->get($this->issuer.'/v1/relationship-types')));
    }
}
