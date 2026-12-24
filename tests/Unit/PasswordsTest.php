<?php

declare(strict_types=1);

use Oki\People\Exceptions\PeopleRefused;
use Oki\People\Exceptions\PeopleUnreachable;

const CODE = '/v1/my/password/code';
const ACCOUNT_PASSWORD = '/v1/manage/users/user-2/password';

beforeEach(function () {
    $this->stage = stage();
    $this->passwords = $this->stage->people->caller('access-1')->passwords();
});

it('sends the caller a one-time code', function () {
    $this->stage->http->on(CODE, ['message' => 'We have sent a code to your email.'], 202);

    $this->passwords->sendCode();
    $asked = $this->stage->http->last(CODE);

    expect($asked?->getMethod())->toBe('POST')
        ->and($asked?->getHeaderLine('Authorization'))->toBe('Bearer access-1')
        ->and((string) $asked?->getBody())->toBe('{}');
});

it('says so when the account has nowhere to send a code', function () {
    $this->stage->http->on(CODE, ['message' => 'This account has no email address, so we cannot send a code.'], 422);

    $this->passwords->sendCode();
})->throws(PeopleRefused::class, 'This account has no email address, so we cannot send a code.');

it('says so when People cannot be reached to send a code', function () {
    $this->stage->http->down(CODE);

    $this->passwords->sendCode();
})->throws(PeopleUnreachable::class);

it('sets a password and says what it is', function () {
    $this->stage->http->on(ACCOUNT_PASSWORD, ['data' => ['password' => 'chosen-one', 'must_change' => false, 'signed_out_everywhere' => true]]);

    $set = $this->passwords->set('user-2', 'code-1', 'chosen-one', force: false, signOutEverywhere: true);
    $asked = $this->stage->http->last(ACCOUNT_PASSWORD);

    expect($set->password)->toBe('chosen-one')
        ->and($set->mustChange)->toBeFalse()
        ->and($set->signedOutEverywhere)->toBeTrue()
        ->and($asked?->getMethod())->toBe('PUT')
        ->and($asked?->getHeaderLine('Authorization'))->toBe('Bearer access-1')
        ->and(json_decode((string) $asked?->getBody(), true))
        ->toBe(['code' => 'code-1', 'password' => 'chosen-one', 'force' => false, 'sign_out_everywhere' => true]);
});

it('lets People generate one, which must then be changed', function () {
    $this->stage->http->on(ACCOUNT_PASSWORD, ['data' => ['password' => 'generated-one']]);

    $set = $this->passwords->set('user-2', 'code-1');

    expect($set->password)->toBe('generated-one')
        ->and($set->mustChange)->toBeTrue()
        ->and($set->signedOutEverywhere)->toBeFalse()
        ->and(json_decode((string) $this->stage->http->last(ACCOUNT_PASSWORD)?->getBody(), true))
        ->toBe(['code' => 'code-1', 'force' => true, 'sign_out_everywhere' => false]);
});

it('refuses to set a password on a spent code', function () {
    $this->stage->http->on(ACCOUNT_PASSWORD, ['message' => 'That code has been used.'], 422);

    $this->passwords->set('user-2', 'code-1');
})->throws(PeopleRefused::class, 'That code has been used.');

it('says so when People sets a password and does not say what it is', function () {
    $this->stage->http->on(ACCOUNT_PASSWORD, ['data' => ['must_change' => true]]);

    $this->passwords->set('user-2', 'code-1');
})->throws(PeopleUnreachable::class, 'People set a password and did not say what it is.');

it('says so when People cannot be reached to set a password', function () {
    $this->stage->http->down(ACCOUNT_PASSWORD);

    $this->passwords->set('user-2', 'code-1');
})->throws(PeopleUnreachable::class);

const OPEN_ACCOUNT = '/v1/manage/accounts';

it('opens an account for a person and says what its password is', function () {
    $this->stage->http->on(OPEN_ACCOUNT, ['data' => ['id' => 'user-9', 'person_id' => 'person-9', 'password' => 'generated-one', 'must_change' => true]], 201);

    $opened = $this->passwords->open('+2348012345678', 'code-1');
    $asked = $this->stage->http->last(OPEN_ACCOUNT);

    expect($opened->id)->toBe('user-9')
        ->and($opened->personId)->toBe('person-9')
        ->and($opened->password)->toBe('generated-one')
        ->and($opened->mustChange)->toBeTrue()
        ->and($asked?->getMethod())->toBe('POST')
        ->and($asked?->getHeaderLine('Authorization'))->toBe('Bearer access-1')
        ->and(json_decode((string) $asked?->getBody(), true))->toBe(['code' => 'code-1', 'contact' => '+2348012345678']);
});

it('sends the password and names when it has them', function () {
    $this->stage->http->on(OPEN_ACCOUNT, ['data' => ['id' => 'user-9', 'person_id' => 'person-9', 'password' => 'chosen-one']], 201);

    $this->passwords->open('grace@example.com', 'code-1', 'chosen-one', 'Grace', 'Hopper');

    expect(json_decode((string) $this->stage->http->last(OPEN_ACCOUNT)?->getBody(), true))
        ->toBe(['code' => 'code-1', 'contact' => 'grace@example.com', 'password' => 'chosen-one', 'first_name' => 'Grace', 'last_name' => 'Hopper']);
});

it('reports a contact that already holds an account', function () {
    $this->stage->http->on(OPEN_ACCOUNT, ['message' => 'That contact already holds an account.', 'errors' => ['contact' => ['That contact already holds an account.']]], 409);

    try {
        $this->passwords->open('+2348012345678', 'code-1');
    } catch (PeopleRefused $refused) {
        expect($refused->status)->toBe(409)
            ->and($refused->errors())->toBe(['contact' => ['That contact already holds an account.']]);

        return;
    }

    $this->fail('People was expected to refuse.');
});

it('does not trust an answer that leaves out the password', function () {
    $this->stage->http->on(OPEN_ACCOUNT, ['data' => ['id' => 'user-9', 'person_id' => 'person-9']], 201);

    $this->passwords->open('+2348012345678', 'code-1');
})->throws(PeopleUnreachable::class);
