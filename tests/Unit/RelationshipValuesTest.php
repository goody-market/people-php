<?php

declare(strict_types=1);

use Oki\People\Relationships\Related;
use Oki\People\Relationships\Relationship;
use Oki\People\Relationships\RelationshipPage;
use Oki\People\Relationships\RelationshipType;
use Oki\People\Relationships\Subject;
use Oki\People\Relationships\Suggestion;
use Oki\People\Testing\PeopleFake;

it('reads a relationship type', function () {
    $type = RelationshipType::from(PeopleFake::relationshipType(['is_symmetric' => true]));

    expect($type?->slug)->toBe('parent')
        ->and($type?->category)->toBe('family')
        ->and($type?->isSymmetric)->toBeTrue()
        ->and($type?->inverse)->toBe('child');
});

it('reads a relationship type that says little', function () {
    $type = RelationshipType::from(['id' => 'type-1', 'name' => 'Friend', 'slug' => 'friend']);

    expect($type?->category)->toBeNull()
        ->and($type?->isSymmetric)->toBeFalse()
        ->and($type?->inverse)->toBeNull();
});

it('skips a relationship type missing what names it', function (array $row) {
    expect(RelationshipType::from($row))->toBeNull()
        ->and(RelationshipType::all([$row]))->toBe([]);
})->with([
    'id' => [['name' => 'Friend', 'slug' => 'friend']],
    'name' => [['id' => 'type-1', 'slug' => 'friend']],
    'slug' => [['id' => 'type-1', 'name' => 'Friend']],
]);

it('reads a relationship from both ends', function () {
    $tie = Relationship::from(PeopleFake::relationship([
        'is_next_of_kin' => true,
        'is_emergency_contact' => true,
        'started_on' => '2020-02-01',
        'ended_on' => '2025-03-04',
        'answered_at' => '2026-01-05T10:00:00+00:00',
    ]));

    expect($tie?->id)->toBe('tie-1')
        ->and($tie?->type)->toBe('parent')
        ->and($tie?->subject->person?->name)->toBe('Ada Lovelace')
        ->and($tie?->object->id)->toBe('person-2')
        ->and($tie?->relationshipType?->name)->toBe('Parent')
        ->and($tie?->status)->toBe('approved')
        ->and($tie?->source)->toBe('admin')
        ->and($tie?->confidence)->toBe(90)
        ->and($tie?->isAsserted)->toBeTrue()
        ->and($tie?->isNextOfKin)->toBeTrue()
        ->and($tie?->isEmergencyContact)->toBeTrue()
        ->and($tie?->isCurrent)->toBeTrue()
        ->and($tie?->startedOn?->format('Y-m-d'))->toBe('2020-02-01')
        ->and($tie?->endedOn?->format('Y-m-d'))->toBe('2025-03-04')
        ->and($tie?->answeredAt?->format('c'))->toBe('2026-01-05T10:00:00+00:00')
        ->and($tie?->createdAt?->format('c'))->toBe('2026-01-04T09:00:00+00:00');
});

it('reads a relationship to something People does not describe', function () {
    $tie = Relationship::from(PeopleFake::relationship([
        'object' => ['type' => 'workspace', 'id' => 'workspace-1', 'person' => null],
        'relationship_type' => null,
    ]));

    expect($tie?->object->type)->toBe('workspace')
        ->and($tie?->object->person)->toBeNull()
        ->and($tie?->relationshipType)->toBeNull();
});

it('skips a relationship missing what makes it one', function (array $overrides) {
    expect(Relationship::from(PeopleFake::relationship($overrides)))->toBeNull()
        ->and(Relationship::all([PeopleFake::relationship($overrides)]))->toBe([]);
})->with([
    'id' => [['id' => null]],
    'type' => [['type' => null]],
    'subject' => [['subject' => null]],
    'subject id' => [['subject' => ['type' => 'person']]],
    'object' => [['object' => 'nobody']],
]);

it('names an end by its type and id alone', function () {
    expect(Subject::from(['type' => 'person']))->toBeNull()
        ->and(Subject::from(['id' => 'person-1']))->toBeNull();
});

it('reads who a read of the network reached', function () {
    $related = Related::from(['person' => PeopleFake::personSummary(), 'degree' => 2, 'through' => PeopleFake::relationship()]);

    expect($related?->person->id)->toBe('person-1')
        ->and($related?->degree)->toBe(2)
        ->and($related?->through?->id)->toBe('tie-1');
});

it('reads somebody reached without the tie that reached them', function () {
    expect(Related::from(['person' => PeopleFake::personSummary(), 'degree' => 1])?->through)->toBeNull();
});

it('skips somebody reached who cannot be told apart', function (array $row) {
    expect(Related::from($row))->toBeNull()
        ->and(Related::all([$row]))->toBe([]);
})->with([
    'no person' => [['degree' => 1]],
    'person without an id' => [['person' => ['name' => 'Ada'], 'degree' => 1]],
    'no degree' => [['person' => ['id' => 'person-1']]],
]);

it('reads a suggestion', function () {
    $suggestion = Suggestion::from(['id' => 'tie-9', 'person' => PeopleFake::personSummary(), 'type' => 'sibling', 'relationship_type' => PeopleFake::relationshipType(['slug' => 'sibling'])]);

    expect($suggestion?->id)->toBe('tie-9')
        ->and($suggestion?->person->name)->toBe('Ada Lovelace')
        ->and($suggestion?->type)->toBe('sibling')
        ->and($suggestion?->relationshipType?->slug)->toBe('sibling');
});

it('reads a suggestion without its type spelled out', function () {
    expect(Suggestion::from(['id' => 'tie-9', 'person' => PeopleFake::personSummary(), 'type' => 'sibling'])?->relationshipType)->toBeNull();
});

it('skips a suggestion that names nobody', function (array $row) {
    expect(Suggestion::from($row))->toBeNull()
        ->and(Suggestion::all([$row]))->toBe([]);
})->with([
    'id' => [['person' => ['id' => 'person-1'], 'type' => 'sibling']],
    'type' => [['id' => 'tie-9', 'person' => ['id' => 'person-1']]],
    'person' => [['id' => 'tie-9', 'type' => 'sibling']],
]);

it('reads a page and the cursor after it', function () {
    $page = RelationshipPage::from(['data' => [PeopleFake::relationship()], 'meta' => ['next_cursor' => 'abc']]);

    expect($page->relationships)->toHaveCount(1)
        ->and($page->next)->toBe('abc');
});

it('knows the last page by its missing cursor', function (array $body) {
    expect(RelationshipPage::from($body)->next)->toBeNull();
})->with([
    'no meta' => [['data' => []]],
    'null cursor' => [['data' => [], 'meta' => ['next_cursor' => null]]],
    'meta of nonsense' => [['data' => [], 'meta' => 'nonsense']],
]);

it('walks every page', function () {
    $tie = Relationship::from(PeopleFake::relationship()) ?? throw new RuntimeException('No tie.');
    $asked = [];

    $all = RelationshipPage::walk(function (?string $cursor) use ($tie, &$asked): RelationshipPage {
        $asked[] = $cursor;

        return new RelationshipPage([$tie], $cursor === null ? 'two' : null);
    });

    expect($all)->toHaveCount(2)
        ->and($asked)->toBe([null, 'two']);
});

it('stops walking when a cursor does not move', function () {
    $asked = 0;

    RelationshipPage::walk(function () use (&$asked): RelationshipPage {
        $asked++;

        return new RelationshipPage([], 'stuck');
    });

    expect($asked)->toBe(2);
});
