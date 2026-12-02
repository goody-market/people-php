<?php

declare(strict_types=1);

namespace Oki\People\Relationships;

use Oki\People\Register\Person;
use Oki\People\Support\Payload;

/**
 * One end of a tie: what kind of thing it is, which one, and who they are where People holds them.
 *
 * Something kept in another service is named and not described: `person` is null.
 */
final readonly class Subject
{
    public function __construct(
        public string $type,
        public string $id,
        public ?Person $person = null,
    ) {}

    /**
     * @param  array<string, mixed>  $row
     */
    public static function from(array $row): ?self
    {
        $type = Payload::text($row, 'type');
        $id = Payload::text($row, 'id');

        if ($type === null || $id === null) {
            return null;
        }

        $person = $row['person'] ?? null;

        return new self($type, $id, is_array($person) ? Person::from(Payload::named($person)) : null);
    }
}
