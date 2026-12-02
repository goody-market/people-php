<?php

declare(strict_types=1);

namespace Oki\People\Regions;

use Oki\People\Support\Payload;

/**
 * One rung of the ladder a country asks its addresses for.
 *
 * `expected` is a hint for the prompt, never a refusal: an address may stop at
 * any rung.
 */
final readonly class Level
{
    public function __construct(
        public int $position,
        public string $type,
        public string $name,
        public bool $expected = false,
    ) {}

    /**
     * @param  array<string, mixed>  $row
     */
    public static function from(array $row): ?self
    {
        $position = Payload::whole($row, 'position');
        $type = Payload::text($row, 'type');
        $name = Payload::text($row, 'name');

        if ($position === null || $type === null || $name === null) {
            return null;
        }

        return new self($position, $type, $name, Payload::flag($row, 'expected'));
    }
}
