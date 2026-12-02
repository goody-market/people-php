<?php

declare(strict_types=1);

namespace Oki\People\Regions;

use Oki\People\Support\Payload;

/** A named part of the world: a country, a state, a local government area. */
final readonly class Region
{
    /**
     * @param  string  $type  What kind of region it is, as the ladder names it: `country`, `state`, `lga`.
     * @param  bool|null  $hasChildren  Whether another rung sits under it; null where People was not asked to say.
     */
    public function __construct(
        public string $id,
        public string $name,
        public ?string $type = null,
        public ?string $typeName = null,
        public ?string $parentId = null,
        public ?bool $hasChildren = null,
    ) {}

    /**
     * @param  array<string, mixed>  $row
     */
    public static function from(array $row): ?self
    {
        $id = Payload::text($row, 'id');
        $name = Payload::text($row, 'name');

        if ($id === null || $name === null) {
            return null;
        }

        return new self(
            id: $id,
            name: $name,
            type: Payload::text($row, 'type'),
            typeName: Payload::text($row, 'type_name'),
            parentId: Payload::text($row, 'parent_id'),
            hasChildren: is_bool($row['has_children'] ?? null) ? $row['has_children'] : null,
        );
    }
}
