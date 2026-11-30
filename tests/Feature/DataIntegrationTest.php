<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Illuminate\Validation\ValidationException;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\AddressModel;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\ProfileData;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\StoreUserRequest;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\UserData;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\UserModel;

/**
 * A FormRequest validated the way Laravel validates one it resolves.
 *
 * @param  array<string, mixed>  $input
 */
function formRequest(array $input): StoreUserRequest
{
    $request = StoreUserRequest::create('/', 'POST', $input);
    $request->setContainer(app())->setRedirector(app(Redirector::class));
    $request->validateResolved();

    return $request;
}

test('a plain request uses all input without validation', function () {
    $user = UserData::fromRequest(Request::create('/', 'POST', ['name' => 'Ahmed', 'email' => 'not-an-email']));

    $this->assertSame('not-an-email', $user->email);
});

test('a form request uses only validated input', function () {
    $request = formRequest(['name' => 'Ahmed', 'email' => 'ahmed@example.com', 'active' => false]);

    $this->assertTrue(UserData::fromRequest($request)->active);
    $this->assertFalse(UserData::fromArray($request->all())->active);
});

test('a failing form request never reaches the data', function () {
    $this->expectException(ValidationException::class);

    formRequest(['name' => 'Ahmed', 'email' => 'not-an-email']);
});

test('from model follows eloquent serialization', function () {
    $model = new UserModel(['name' => 'Ahmed', 'active' => 1, 'password' => 'secret']);
    $model->setRelation('address', new AddressModel(['city' => 'Cairo']));

    $profile = ProfileData::fromModel($model);

    $this->assertTrue($profile->active);
    $this->assertNull($profile->password);
    $this->assertNotNull($profile->address);
    $this->assertSame('Cairo', $profile->address->city);
});

test('from model does not load relations or bypass visibility', function () {
    $model = new UserModel(['name' => 'Ahmed', 'active' => true, 'password' => 'secret']);

    $this->assertNull(ProfileData::fromModel($model)->address);
    $this->assertSame('secret', ProfileData::fromModel($model->makeVisible('password'))->password);
});
