<?php

declare(strict_types=1);

namespace Oki\People\Relationships;

use Oki\People\Exceptions\PeopleRefused;
use Oki\People\Exceptions\PeopleUnreachable;
use Oki\People\Http\Bearer;
use Oki\People\Http\Transport;
use Oki\People\Support\Payload;

/**
 * Anybody's relationships, for administrative clients.
 *
 * Reached two ways, never mixed: on the key People issued to this service,
 * naming `relationships.manage.all`, or on the token of a person who holds
 * that permission. Every read names a purpose and is written to People's
 * access log.
 *
 * A tie written here settles on arrival: it is a reviewer recording what a
 * document or an interview established, not a claim waiting on somebody.
 */
final readonly class ManagedRelationships
{
    public function __construct(
        private string $issuer,
        private Transport $http,
        private Bearer $caller,
        private ?string $actingFor = null,
    ) {}

    /**
     * One page of somebody's ties.
     *
     * @param  string  $person  A person id.
     * @param  int|null  $perPage  Up to 100; People picks a size when null.
     * @param  string|null  $cursor  The `next` of the page before.
     *
     * @throws PeopleRefused when the caller may not read, or the purpose is missing from People's list.
     * @throws PeopleUnreachable
     */
    public function page(string $person, Purpose $purpose, ?Category $category = null, ?int $perPage = null, ?string $cursor = null): RelationshipPage
    {
        $query = array_filter(
            ['purpose' => $purpose->value, 'category' => $category?->value, 'per_page' => $perPage, 'cursor' => $cursor],
            fn (string|int|null $field): bool => $field !== null,
        );

        return RelationshipPage::from($this->http->get($this->at($person).'?'.http_build_query($query), $this->headers()));
    }

    /**
     * All of somebody's ties, however many pages that is.
     *
     * @return list<Relationship>
     *
     * @throws PeopleRefused|PeopleUnreachable
     */
    public function of(string $person, Purpose $purpose, ?Category $category = null): array
    {
        return RelationshipPage::walk(fn (?string $cursor): RelationshipPage => $this->page($person, $purpose, $category, 100, $cursor));
    }

    /**
     * Who one person reaches, and how many ties away each one is.
     *
     * @param  Category|null  $category  People walks family ties unless told otherwise.
     * @param  int|null  $depth  How many ties out; People's own limit applies.
     * @return list<Related>
     *
     * @throws PeopleRefused|PeopleUnreachable
     */
    public function network(string $person, Purpose $purpose, ?Category $category = null, ?int $depth = null): array
    {
        $query = array_filter(
            ['purpose' => $purpose->value, 'category' => $category?->value, 'depth' => $depth],
            fn (string|int|null $field): bool => $field !== null,
        );

        return Related::all(Payload::rows($this->http->get(
            $this->issuer.'/v1/manage/people/'.rawurlencode($person).'/network?'.http_build_query($query),
            $this->headers(),
        )));
    }

    /**
     * Write a tie down. It settles on arrival.
     *
     * @param  string  $person  Who the tie is read from.
     * @param  string  $object  Who it is to.
     * @param  string  $type  A relationship type's slug.
     * @param  array<string, mixed>  $details  Any of `is_next_of_kin`, `is_emergency_contact`, `valid_from`, `valid_to`, `evidence_type`, `evidence_id`, `note`, `subject_type`, `object_type`.
     *
     * @throws PeopleRefused when People will not take the tie, or the caller may not write.
     * @throws PeopleUnreachable
     */
    public function assert(string $person, string $object, string $type, array $details = []): Relationship
    {
        $body = $this->http->json(
            'POST',
            $this->at($person),
            [...$details, 'object_id' => $object, 'type' => $type],
            $this->headers(),
        );

        return Relationship::from(Payload::data($body)) ?? throw new PeopleUnreachable('People took a relationship and did not say what it is.');
    }

    /**
     * Take a tie out of every read.
     *
     * A retraction, not a delete: the claim stays in People's ledger, because a
     * decision made while it stood still has to be explicable afterwards.
     *
     * @throws PeopleRefused when the tie names nobody by that id, or the caller may not write.
     * @throws PeopleUnreachable
     */
    public function retract(string $person, string $relationship): Relationship
    {
        $body = $this->http->json('DELETE', $this->at($person).'/'.rawurlencode($relationship), [], $this->headers());

        return Relationship::from(Payload::data($body)) ?? throw new PeopleUnreachable('People retracted a relationship and did not say what it is.');
    }

    /** @return array<string, string> */
    private function headers(): array
    {
        return $this->caller->headers() + ($this->actingFor === null ? [] : ['X-Acting-For' => $this->actingFor]);
    }

    private function at(string $person): string
    {
        return $this->issuer.'/v1/manage/people/'.rawurlencode($person).'/relationships';
    }
}
