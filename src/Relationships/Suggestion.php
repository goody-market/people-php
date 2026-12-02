<?php

declare(strict_types=1);

namespace Oki\People\Relationships;

use Oki\People\Register\Person;
use Oki\People\Support\Payload;

/**
 * A tie nobody asserted, put to the person it is about.
 *
 * It says who and what it would be, never why. Answer it with the id.
 */
final readonly class Suggestion
{
    /**
     * @param  string  $id  The tie's id, which `answer()` takes.
     * @param  string  $type  The relationship type's slug.
     */
    public function __construct(
        public string $id,
        public Person $person,
        public string $type,
        public ?RelationshipType $relationshipType = null,
    ) {}

    /**
     * @param  array<string, mixed>  $row
     */
    public static function from(array $row): ?self
    {
        $id = Payload::text($row, 'id');
        $type = Payload::text($row, 'type');
        $person = is_array($row['person'] ?? null) ? Person::from(Payload::named($row['person'])) : null;

        if ($id === null || $type === null || $person === null) {
            return null;
        }

        $relationshipType = $row['relationship_type'] ?? null;

        return new self($id, $person, $type, is_array($relationshipType) ? RelationshipType::from(Payload::named($relationshipType)) : null);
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
