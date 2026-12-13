<?php

declare(strict_types=1);

namespace Oki\People\Profiles;

use Oki\People\Exceptions\PeopleRefused;
use Oki\People\Exceptions\PeopleUnreachable;
use Oki\People\Http\Bearer;
use Oki\People\Http\Transport;
use Oki\People\Support\Payload;

/**
 * The profiles of the people a client keeps a register of.
 *
 * On the key People issued to this service, naming `identity.profile`. Names,
 * gender, date of birth and picture, and nothing anybody signs in with. Which
 * people a caller of this service may reach is this service's to decide before
 * it asks.
 */
final readonly class ManagedProfiles
{
    public function __construct(
        private string $issuer,
        private Transport $http,
        private Bearer $caller,
        private ?string $actingFor = null,
    ) {}

    /**
     * @param  string  $person  A person id.
     *
     * @throws PeopleRefused when the key may not, or nobody has that id (404).
     * @throws PeopleUnreachable
     */
    public function of(string $person): ManagedProfile
    {
        return $this->read($this->http->get($this->at($person), $this->headers()));
    }

    /**
     * @param  array<string, mixed>  $details  Any of `first_name`, `other_name`, `last_name`, `gender`, `date_of_birth`.
     *
     * @throws PeopleRefused when People will not take the details, or they would change what somebody keeps themselves (422).
     * @throws PeopleUnreachable
     */
    public function change(string $person, array $details): ManagedProfile
    {
        return $this->read($this->http->json('PATCH', $this->at($person), $details, $this->headers()));
    }

    /**
     * Add a photo to their library. The answer carries it as `photo`; it becomes
     * their primary only where they have none, and nothing already held is
     * replaced.
     *
     * @param  string  $contents  The file's bytes.
     * @param  string  $type  `image/jpeg`, `image/png` or `image/webp`.
     *
     * @throws PeopleRefused when People will not take the file.
     * @throws PeopleUnreachable
     */
    public function uploadPicture(string $person, string $contents, string $filename, string $type): ManagedProfile
    {
        return $this->read($this->http->upload($this->at($person).'/avatar', 'photo', $contents, $filename, $type, $this->headers()));
    }

    /**
     * @deprecated People keeps every photo a service did not take itself, and
     * refuses this.
     *
     * @throws PeopleRefused (422).
     * @throws PeopleUnreachable
     */
    public function removePicture(string $person): ManagedProfile
    {
        return $this->read($this->http->json('DELETE', $this->at($person).'/avatar', [], $this->headers()));
    }

    /** @param  array<mixed>  $body */
    private function read(array $body): ManagedProfile
    {
        return ManagedProfile::from(Payload::data($body));
    }

    /** @return array<string, string> */
    private function headers(): array
    {
        return $this->caller->headers() + ($this->actingFor === null ? [] : ['X-Acting-For' => $this->actingFor]);
    }

    private function at(string $person): string
    {
        return $this->issuer.'/v1/manage/identity/people/'.rawurlencode($person);
    }
}
