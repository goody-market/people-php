<?php

declare(strict_types=1);

namespace Oki\People\Relationships;

use Oki\People\Register\Person;
use Oki\People\Support\Payload;

/** Somebody a read of the network reached: who, how many ties away, and the tie the route leaves by. */
final readonly class Related
{
    public function __construct(
        public Person $person,
        public int $degree,
        public ?Relationship $through = null,
    ) {}

    /**
     * @param  array<string, mixed>  $row
     */
    public static function from(array $row): ?self
    {
        $person = is_array($row['person'] ?? null) ? Person::from(Payload::named($row['person'])) : null;
        $degree = Payload::whole($row, 'degree');

        if ($person === null || $degree === null) {
            return null;
        }

        $through = $row['through'] ?? null;

        return new self($person, $degree, is_array($through) ? Relationship::from(Payload::named($through)) : null);
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<self>
     */
    public static function all(array $rows): array
    {
        return array_values(array_filter(array_map(self::from(...), $rows)));
    }
}
