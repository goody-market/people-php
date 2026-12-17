<?php

declare(strict_types=1);

namespace Oki\People\Identity;

use Oki\People\Support\Payload;

/**
 * The forms People now holds for an account in one workspace.
 *
 * `aliases` are the forms stored, trimmed and lowercased as People keeps them.
 * `skipped` are forms another account of this key already holds in the same
 * workspace: they name nobody until that account lets them go.
 */
final readonly class AliasSet
{
    /**
     * @param  list<string>  $aliases
     * @param  list<string>  $skipped
     */
    public function __construct(
        public array $aliases = [],
        public array $skipped = [],
    ) {}

    /** Whether every form asked for was stored. */
    public function isComplete(): bool
    {
        return $this->skipped === [];
    }

    /**
     * @param  array<string, mixed>  $row
     */
    public static function from(array $row): self
    {
        return new self(
            aliases: Payload::words($row, 'aliases'),
            skipped: Payload::words($row, 'skipped'),
        );
    }
}
