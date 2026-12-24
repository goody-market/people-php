<?php

declare(strict_types=1);

namespace Oki\People\Accounts;

use Oki\People\Config;
use Oki\People\Exceptions\PeopleRefused;
use Oki\People\Exceptions\PeopleUnreachable;
use Oki\People\Http\Bearer;
use Oki\People\Http\Transport;
use Oki\People\Support\Payload;

/**
 * Opening an account for a person, on the key People issued to this service.
 *
 * The key acts as this service, so it needs no rights of the administrator on
 * whose word it opens one: this service decides whether they may, and People
 * checks the one-time code they were sent, against them, so somebody was at
 * the keyboard. A key naming `identity.accounts` is what People asks for.
 */
final readonly class OpenAccounts
{
    public function __construct(
        private Config $config,
        private Transport $http,
    ) {}

    /**
     * Open an account for a person, with a password handed over, so they can
     * sign in at once without an invitation to accept.
     *
     * The person is found by `$contact` — an email, a phone number or an ID
     * number People holds. Where nobody holds it, give the names and an email
     * or phone number and they are written down first. Leave the password out
     * and People generates one. The account is flagged must-change-on-arrival
     * and no email is needed.
     *
     * A contact whose person already holds an account is refused with a 409
     * and nothing is written: `PeopleRefused::$status` is 409 and `errors()`
     * names the `contact`. An account is never re-owned this way.
     *
     * @param  string  $actor  The People account id of the administrator who asked, so People can name them.
     * @param  string  $code  The one-time code `$caller->passwords()->sendCode()` sent that administrator; People spends it.
     * @param  string  $contact  Email, phone number or ID number.
     *
     * @throws PeopleRefused when the code is spent, People will not take the key, nobody holds the contact (422), or it already holds an account (409).
     * @throws PeopleUnreachable
     */
    public function open(string $actor, string $code, string $contact, ?string $password = null, ?string $firstName = null, ?string $lastName = null): OpenedAccount
    {
        $body = $this->http->json(
            'POST',
            $this->config->issuer().'/v1/manage/identity/accounts',
            array_filter([
                'actor' => $actor,
                'code' => $code,
                'contact' => $contact,
                'password' => $password,
                'first_name' => $firstName,
                'last_name' => $lastName,
            ], fn (?string $field): bool => $field !== null),
            Bearer::system($this->config->apiKey())->headers(),
        );

        return OpenedAccount::from(Payload::data($body));
    }
}
