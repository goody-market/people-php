<?php

declare(strict_types=1);

namespace Oki\People\Identity;

use Oki\People\Config;
use Oki\People\Exceptions\PeopleRefused;
use Oki\People\Exceptions\PeopleUnreachable;
use Oki\People\Http\Bearer;
use Oki\People\Http\Transport;
use Oki\People\Support\Payload;

/**
 * What an account is typed as at sign-in inside one of this service's workspaces.
 *
 * An employee ID means something only inside a workspace, so People holds it
 * as a form the account is typed as, named by this service's own workspace id.
 * People knows nothing of how the forms are made: send every one that should
 * match. A key reads and changes only the rows it wrote, on a key naming
 * `identity.alias`.
 */
final readonly class Aliases
{
    public function __construct(
        private Config $config,
        private Transport $http,
    ) {}

    /**
     * Make the forms this service holds for an account exactly these.
     *
     * An empty list clears them. Forms are trimmed and lowercased, and a form
     * another account of this service already holds in the workspace is not
     * stored but answered in `skipped`.
     *
     * @param  string  $workspace  This service's own id for the workspace; a slug can change.
     * @param  string  $accountId  The People account id.
     * @param  list<string>  $forms  Up to 20, of at most 64 characters each.
     *
     * @throws PeopleRefused when People will not take the key or the forms.
     * @throws PeopleUnreachable
     */
    public function replace(string $workspace, string $accountId, array $forms): AliasSet
    {
        $body = $this->http->json('PUT', $this->at($workspace, $accountId), ['aliases' => $forms], $this->headers());

        return AliasSet::from(Payload::data($body));
    }

    /**
     * Remove every form this service holds for an account in a workspace.
     *
     * Removing what is not there is not an error.
     *
     * @throws PeopleRefused|PeopleUnreachable
     */
    public function remove(string $workspace, string $accountId): void
    {
        $this->http->json('DELETE', $this->at($workspace, $accountId), headers: $this->headers());
    }

    /** @return array<string, string> */
    private function headers(): array
    {
        return Bearer::system($this->config->apiKey())->headers();
    }

    private function at(string $workspace, string $accountId): string
    {
        return $this->config->issuer().'/v1/manage/identity/workspaces/'.rawurlencode($workspace).'/users/'.rawurlencode($accountId).'/aliases';
    }
}
