<?php

declare(strict_types=1);

namespace Oki\People\Relationships;

use Oki\People\Support\Payload;

/** A way one person can be related to another: parent, guardian, colleague. */
final readonly class RelationshipType
{
    /**
     * @param  string  $slug  What a tie is claimed with.
     * @param  string|null  $category  See `Category`; kept as People says it.
     * @param  string|null  $inverse  The slug of what the same tie is called from the other side.
     */
    public function __construct(
        public string $id,
        public string $name,
        public string $slug,
        public ?string $category = null,
        public bool $isSymmetric = false,
        public ?string $inverse = null,
    ) {}

    /**
     * @param  array<string, mixed>  $row
     */
    public static function from(array $row): ?self
    {
        $id = Payload::text($row, 'id');
        $name = Payload::text($row, 'name');
        $slug = Payload::text($row, 'slug');

        if ($id === null || $name === null || $slug === null) {
            return null;
        }

        return new self(
            id: $id,
            name: $name,
            slug: $slug,
            category: Payload::text($row, 'category'),
            isSymmetric: Payload::flag($row, 'is_symmetric'),
            inverse: Payload::text($row, 'inverse'),
        );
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
