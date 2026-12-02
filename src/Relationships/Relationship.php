<?php

declare(strict_types=1);

namespace Oki\People\Relationships;

use DateTimeImmutable;
use Oki\People\Support\Payload;

/**
 * What People currently believes about one tie, read from the subject's side.
 *
 * `status` and `source` say how far to trust it: a welfare payment should run
 * on a tie somebody confirmed or a reviewer recorded, not on a pending claim.
 */
final readonly class Relationship
{
    /**
     * @param  string  $type  The relationship type's slug.
     * @param  string|null  $status  `pending`, `approved` or `rejected`, as People says it.
     * @param  string|null  $source  How it came to be known: `self`, `admin`, `document`, `import`, `inference`.
     */
    public function __construct(
        public string $id,
        public Subject $subject,
        public Subject $object,
        public string $type,
        public ?RelationshipType $relationshipType = null,
        public ?string $status = null,
        public ?string $source = null,
        public ?int $confidence = null,
        public bool $isAsserted = false,
        public bool $isNextOfKin = false,
        public bool $isEmergencyContact = false,
        public bool $isCurrent = false,
        public ?DateTimeImmutable $startedOn = null,
        public ?DateTimeImmutable $endedOn = null,
        public ?DateTimeImmutable $answeredAt = null,
        public ?DateTimeImmutable $createdAt = null,
    ) {}

    /**
     * @param  array<string, mixed>  $row
     */
    public static function from(array $row): ?self
    {
        $id = Payload::text($row, 'id');
        $type = Payload::text($row, 'type');
        $subject = is_array($row['subject'] ?? null) ? Subject::from(Payload::named($row['subject'])) : null;
        $object = is_array($row['object'] ?? null) ? Subject::from(Payload::named($row['object'])) : null;

        if ($id === null || $type === null || $subject === null || $object === null) {
            return null;
        }

        $relationshipType = $row['relationship_type'] ?? null;

        return new self(
            id: $id,
            subject: $subject,
            object: $object,
            type: $type,
            relationshipType: is_array($relationshipType) ? RelationshipType::from(Payload::named($relationshipType)) : null,
            status: Payload::text($row, 'status'),
            source: Payload::text($row, 'source'),
            confidence: Payload::whole($row, 'confidence'),
            isAsserted: Payload::flag($row, 'is_asserted'),
            isNextOfKin: Payload::flag($row, 'is_next_of_kin'),
            isEmergencyContact: Payload::flag($row, 'is_emergency_contact'),
            isCurrent: Payload::flag($row, 'is_current'),
            startedOn: Payload::moment($row, 'started_on'),
            endedOn: Payload::moment($row, 'ended_on'),
            answeredAt: Payload::moment($row, 'answered_at'),
            createdAt: Payload::moment($row, 'created_at'),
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
