<?php

namespace Tests\Feature;

use App\Http\Controllers\ClientController;
use App\Models\Client;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ClientPhoneRulesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('clients');
        Schema::create('clients', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('created_by')->nullable();
            $table->string('name');
            $table->integer('code');
            $table->string('email')->nullable();
            $table->string('country')->nullable();
            $table->string('city')->nullable();
            $table->string('phone');
            $table->string('phone2')->nullable();
            $table->string('adresse')->nullable();
            $table->timestamp('registered_at')->nullable();
            $table->string('reward_status')->default('active');
            $table->timestamps();
            $table->softDeletes();
        });

        Gate::before(function () {
            return true;
        });
    }

    private function save(array $data, $id = null)
    {
        $request = Request::create('/api/clients', 'POST', $data);
        $request->setUserResolver(function () {
            return new User();
        });

        $controller = app(ClientController::class);

        return $id ? $controller->update($request, $id) : $controller->store($request);
    }

    private function existingClient()
    {
        return Client::create(['name' => 'سارة', 'code' => 1, 'phone' => '059-123 4567', 'reward_status' => 'active']);
    }

    public function test_customer_is_saved_with_only_name_and_phone()
    {
        $response = $this->save(['name' => 'ليلى', 'phone' => '0599000000']);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame(1, Client::count());
    }

    public function test_phone_is_required()
    {
        $this->expectException(ValidationException::class);

        $this->save(['name' => 'ليلى']);
    }

    public function test_duplicate_phone_is_rejected_and_names_the_customer()
    {
        $this->existingClient();

        $response = $this->save(['name' => 'ليلى', 'phone' => '0591234567']);

        $this->assertSame(422, $response->getStatusCode());
        $this->assertStringContainsString('سارة', $response->getData(true)['errors']['phone'][0]);
        $this->assertSame(1, Client::count());
    }

    public function test_duplicate_second_phone_is_reported_on_its_own_field()
    {
        $this->existingClient();

        $response = $this->save(['name' => 'ليلى', 'phone' => '0599000000', 'phone2' => '0591234567']);

        $this->assertSame(422, $response->getStatusCode());
        $this->assertArrayHasKey('phone2', $response->getData(true)['errors']);
    }

    public function test_customer_can_be_updated_with_their_own_phone()
    {
        $client = $this->existingClient();

        $response = $this->save(['name' => 'سارة أحمد', 'phone' => '0591234567'], $client->id);

        $this->assertSame(200, $response->getStatusCode());
    }
}
