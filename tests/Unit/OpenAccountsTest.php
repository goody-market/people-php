<?php

declare(strict_types=1);

use Oki\People\Exceptions\PeopleRefused;
use Oki\People\Exceptions\PeopleUnreachable;

const OPEN_ACCOUNT = '/v1/manage/identity/accounts';

it('opens an account for a person on this service\'s own key, naming who asked', function () {
    $stage = stage();
    $stage->http->on(OPEN_ACCOUNT, ['data' => ['id' => 'user-9', 'person_id' => 'person-9', 'password' => 'generated-one', 'must_change' => true]], 201);

    $opened = $stage->people->accounts()->open('admin-1', 'code-1', '+2348012345678');
    $asked = $stage->http->last(OPEN_ACCOUNT);

    expect($opened->id)->toBe('user-9')
        ->and($opened->personId)->toBe('person-9')
        ->and($opened->password)->toBe('generated-one')
        ->and($opened->mustChange)->toBeTrue()
        ->and($asked?->getMethod())->toBe('POST')
        ->and($asked?->getHeaderLine('Authorization'))->toBe('Bearer '.API_KEY)
        ->and(json_decode((string) $asked?->getBody(), true))->toBe(['actor' => 'admin-1', 'code' => 'code-1', 'contact' => '+2348012345678']);
});

it('sends the password and names when it has them', function () {
    $stage = stage();
    $stage->http->on(OPEN_ACCOUNT, ['data' => ['id' => 'user-9', 'person_id' => 'person-9', 'password' => 'chosen-one']], 201);

    $stage->people->accounts()->open('admin-1', 'code-1', 'grace@example.com', 'chosen-one', 'Grace', 'Hopper');

    expect(json_decode((string) $stage->http->last(OPEN_ACCOUNT)?->getBody(), true))
        ->toBe(['actor' => 'admin-1', 'code' => 'code-1', 'contact' => 'grace@example.com', 'password' => 'chosen-one', 'first_name' => 'Grace', 'last_name' => 'Hopper']);
});

it('reports a contact that already holds an account', function () {
    $stage = stage();
    $stage->http->on(OPEN_ACCOUNT, ['message' => 'That contact already holds an account.', 'errors' => ['contact' => ['That contact already holds an account.']]], 409);

    try {
        $stage->people->accounts()->open('admin-1', 'code-1', '+2348012345678');
    } catch (PeopleRefused $refused) {
        expect($refused->status)->toBe(409)
            ->and($refused->errors())->toBe(['contact' => ['That contact already holds an account.']]);

        return;
    }

    $this->fail('People was expected to refuse.');
});

it('does not trust an answer that leaves out the password', function () {
    $stage = stage();
    $stage->http->on(OPEN_ACCOUNT, ['data' => ['id' => 'user-9', 'person_id' => 'person-9']], 201);

    $stage->people->accounts()->open('admin-1', 'code-1', '+2348012345678');
})->throws(PeopleUnreachable::class);
