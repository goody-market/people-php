<?php

declare(strict_types=1);

namespace Oki\People\Relationships;

use Closure;
use Oki\People\Support\Payload;

/**
 * One page of ties.
 *
 * Ask for what comes after it with `next`. Null means this was the last page.
 */
final readonly class RelationshipPage
{
    /**
     * @param  list<Relationship>  $relationships
     */
    public function __construct(
        public array $relationships,
        public ?string $next = null,
    ) {}

    /**
     * @param  array<mixed>  $body
     */
    public static function from(array $body): self
    {
        $meta = is_array($body['meta'] ?? null) ? Payload::named($body['meta']) : [];

        return new self(Relationship::all(Payload::rows($body)), Payload::text($meta, 'next_cursor'));
    }

    /**
     * Every tie, page after page.
     *
     * @param  Closure(?string): self  $page  Reads the page after a cursor; null for the first.
     * @return list<Relationship>
     */
    public static function walk(Closure $page): array
    {
        $ties = [];
        $cursor = null;

        do {
            $read = $page($cursor);
            $ties = [...$ties, ...$read->relationships];
            $previous = $cursor;
            $cursor = $read->next;
        } while ($cursor !== null && $cursor !== $previous);

        return $ties;
    }
}
