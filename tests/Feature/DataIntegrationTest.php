<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Illuminate\Validation\ValidationException;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\AddressModel;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\ProfileData;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\StoreUserRequest;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\UserData;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\UserModel;
use Pharaonic\Laravel\Architecture\Tests\TestCase;

final class DataIntegrationTest extends TestCase
{
    private function formRequest(array $input): StoreUserRequest
    {
        $request = StoreUserRequest::create('/', 'POST', $input);
        $request->setContainer($this->app)->setRedirector($this->app->make(Redirector::class));
        $request->validateResolved();

        return $request;
    }

    public function test_a_plain_request_uses_all_input_without_validation(): void
    {
        $user = UserData::fromRequest(Request::create('/', 'POST', ['name' => 'Ahmed', 'email' => 'not-an-email']));

        $this->assertSame('not-an-email', $user->email);
    }

    public function test_a_form_request_uses_only_validated_input(): void
    {
        $request = $this->formRequest(['name' => 'Ahmed', 'email' => 'ahmed@example.com', 'active' => false]);

        $this->assertTrue(UserData::fromRequest($request)->active);
        $this->assertFalse(UserData::fromArray($request->all())->active);
    }

    public function test_a_failing_form_request_never_reaches_the_data(): void
    {
        $this->expectException(ValidationException::class);

        $this->formRequest(['name' => 'Ahmed', 'email' => 'not-an-email']);
    }

    public function test_from_model_follows_eloquent_serialization(): void
    {
        $model = new UserModel(['name' => 'Ahmed', 'active' => 1, 'password' => 'secret']);
        $model->setRelation('address', new AddressModel(['city' => 'Cairo']));

        $profile = ProfileData::fromModel($model);

        $this->assertTrue($profile->active);
        $this->assertNull($profile->password);
        $this->assertNotNull($profile->address);
        $this->assertSame('Cairo', $profile->address->city);
    }

    public function test_from_model_does_not_load_relations_or_bypass_visibility(): void
    {
        $model = new UserModel(['name' => 'Ahmed', 'active' => true, 'password' => 'secret']);

        $this->assertNull(ProfileData::fromModel($model)->address);
        $this->assertSame('secret', ProfileData::fromModel($model->makeVisible('password'))->password);
    }
}
