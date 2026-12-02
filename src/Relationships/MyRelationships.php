<?php

declare(strict_types=1);

namespace Oki\People\Relationships;

use Oki\People\Exceptions\PeopleRefused;
use Oki\People\Exceptions\PeopleUnreachable;
use Oki\People\Http\Bearer;
use Oki\People\Http\Transport;
use Oki\People\Support\Payload;

/**
 * The relationships of the people the caller keeps, themselves included.
 *
 * On their access token. Keeping a person is what grants the right to their
 * ties, so People refuses a claim about anybody else. Nobody needs a reason to
 * read their own family, and none is asked for.
 */
final readonly class MyRelationships
{
    public function __construct(
        private string $issuer,
        private Transport $http,
        private Bearer $caller,
    ) {}

    /**
     * One page of their ties.
     *
     * @param  int|null  $perPage  Up to 100; People picks a size when null.
     * @param  string|null  $cursor  The `next` of the page before.
     *
     * @throws PeopleRefused|PeopleUnreachable
     */
    public function page(?int $perPage = null, ?string $cursor = null): RelationshipPage
    {
        $query = array_filter(['per_page' => $perPage, 'cursor' => $cursor], fn (string|int|null $field): bool => $field !== null);

        return RelationshipPage::from($this->http->get(
            $this->at().($query === [] ? '' : '?'.http_build_query($query)),
            $this->caller->headers(),
        ));
    }

    /**
     * All of their ties, however many pages that is.
     *
     * @return list<Relationship>
     *
     * @throws PeopleRefused|PeopleUnreachable
     */
    public function all(): array
    {
        return RelationshipPage::walk(fn (?string $cursor): RelationshipPage => $this->page(100, $cursor));
    }

    /**
     * Claim a tie about themselves or somebody they keep.
     *
     * It waits for the other side to answer, unless the other side is nobody
     * who can. Both ends are person ids unless `subject_type` or `object_type`
     * says otherwise.
     *
     * @param  string  $subject  Who the tie is read from, a person the caller keeps.
     * @param  string  $object  Who it is to.
     * @param  string  $type  A relationship type's slug.
     * @param  array<string, mixed>  $details  Any of `is_next_of_kin`, `is_emergency_contact`, `valid_from`, `valid_to`, `evidence_type`, `evidence_id`, `note`, `subject_type`, `object_type`.
     *
     * @throws PeopleRefused when the subject is not somebody the caller keeps, or People will not take the tie.
     * @throws PeopleUnreachable
     */
    public function claim(string $subject, string $object, string $type, array $details = []): Relationship
    {
        $body = $this->http->json(
            'POST',
            $this->at(),
            [...$details, 'subject_id' => $subject, 'object_id' => $object, 'type' => $type],
            $this->caller->headers(),
        );

        return Relationship::from(Payload::data($body)) ?? throw new PeopleUnreachable('People took a relationship and did not say what it is.');
    }

    /**
     * Agree with a tie claimed about them, deny it, or take back their own.
     *
     * Whoever claimed a tie cannot confirm it, only retract it; anybody else
     * cannot retract it.
     *
     * @throws PeopleRefused when the tie is not one of theirs, or the answer is not theirs to give.
     * @throws PeopleUnreachable
     */
    public function answer(string $relationship, Answer $answer, ?string $note = null): Relationship
    {
        $body = $this->http->json(
            'POST',
            $this->at().'/'.rawurlencode($relationship).'/answer',
            array_filter(['claim' => $answer->value, 'note' => $note], fn (?string $field): bool => $field !== null),
            $this->caller->headers(),
        );

        return Relationship::from(Payload::data($body)) ?? throw new PeopleUnreachable('People took an answer and did not say what the relationship is.');
    }

    /**
     * Ties nobody asserted, put to them. Only their own.
     *
     * @return list<Suggestion>
     *
     * @throws PeopleRefused|PeopleUnreachable
     */
    public function suggestions(): array
    {
        return Suggestion::all(Payload::rows($this->http->get($this->at().'/suggestions', $this->caller->headers())));
    }

    /**
     * Who they reach, and how many ties away each one is.
     *
     * @param  Category|null  $category  People walks family ties unless told otherwise.
     * @param  int|null  $depth  How many ties out; People's own limit applies.
     * @return list<Related>
     *
     * @throws PeopleRefused when the caller is no person People holds.
     * @throws PeopleUnreachable
     */
    public function network(?Category $category = null, ?int $depth = null): array
    {
        $query = array_filter(['category' => $category?->value, 'depth' => $depth], fn (string|int|null $field): bool => $field !== null);

        return Related::all(Payload::rows($this->http->get(
            $this->issuer.'/v1/my/network'.($query === [] ? '' : '?'.http_build_query($query)),
            $this->caller->headers(),
        )));
    }

    private function at(): string
    {
        return $this->issuer.'/v1/my/relationships';
    }
}
