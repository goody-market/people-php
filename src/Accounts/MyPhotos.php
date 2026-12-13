<?php

declare(strict_types=1);

namespace Oki\People\Accounts;

use Oki\People\Exceptions\PeopleRefused;
use Oki\People\Exceptions\PeopleUnreachable;
use Oki\People\Http\Bearer;
use Oki\People\Http\Transport;
use Oki\People\Photos\Photo;
use Oki\People\Support\Payload;

/**
 * The caller's own photo library at People, on their own token.
 *
 * Nothing here can reach anybody else's: a photo id that is not theirs is a
 * refusal (404).
 */
final readonly class MyPhotos
{
    public function __construct(
        private string $issuer,
        private Transport $http,
        private Bearer $caller,
    ) {}

    /**
     * Every photo of them, oldest first.
     *
     * @return list<Photo>
     *
     * @throws PeopleRefused|PeopleUnreachable
     */
    public function all(): array
    {
        return array_map(Photo::from(...), Payload::rows($this->http->get($this->at(), $this->caller->headers())));
    }

    /**
     * Add one. It becomes their primary only where they have none.
     *
     * @param  string  $contents  The file's bytes.
     * @param  string  $type  Its media type, such as `image/png`.
     *
     * @throws PeopleRefused when People will not take the file.
     * @throws PeopleUnreachable
     */
    public function upload(string $contents, string $filename, string $type): Photo
    {
        return Photo::from(Payload::data(
            $this->http->upload($this->at(), 'photo', $contents, $filename, $type, $this->caller->headers()),
        ));
    }

    /**
     * Show them by this one.
     *
     * @throws PeopleRefused|PeopleUnreachable
     */
    public function makePrimary(string $photo): Photo
    {
        return Photo::from(Payload::data(
            $this->http->json('PUT', $this->at($photo).'/primary', [], $this->caller->headers()),
        ));
    }

    /**
     * Delete one. Deleting the primary shows them by the oldest one left.
     *
     * @throws PeopleRefused|PeopleUnreachable
     */
    public function delete(string $photo): void
    {
        $this->http->json('DELETE', $this->at($photo), [], $this->caller->headers());
    }

    private function at(?string $photo = null): string
    {
        return $this->issuer.'/v1/my/photos'.($photo === null ? '' : '/'.rawurlencode($photo));
    }
}
