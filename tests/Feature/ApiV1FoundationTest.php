<?php

namespace Tests\Feature;

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class ApiV1FoundationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['api_v1.allowed_origins' => ['https://shop.example.test']]);
        config(['api_v1.rate_limits.public' => 60]);
    }

    public function test_ping_returns_standard_success_shape()
    {
        $this->getJson('/api/v1/ping')
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'ok')
            ->assertJsonPath('data.version', 'v1')
            ->assertJsonStructure(['data' => ['status', 'version', 'server_time']]);
    }

    public function test_unknown_path_is_json_404_not_the_dashboard_spa()
    {
        $this->get('/api/v1/does-not-exist')
            ->assertStatus(404)
            ->assertExactJson(['error' => ['code' => 'not_found', 'message' => 'Not found.']]);
    }

    public function test_every_response_carries_a_request_id()
    {
        $generated = $this->getJson('/api/v1/ping')->headers->get('X-Request-Id');
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $generated);

        $this->getJson('/api/v1/ping', ['X-Request-Id' => 'store-abc-12345'])
            ->assertHeader('X-Request-Id', 'store-abc-12345');

        // Anything that could inject into the log line is replaced.
        $unsafe = $this->getJson('/api/v1/ping', ['X-Request-Id' => "bad\nid injected"])->headers->get('X-Request-Id');
        $this->assertNotSame("bad\nid injected", $unsafe);
    }

    public function test_request_log_line_never_contains_the_body_or_query()
    {
        Log::shouldReceive('channel')->with('api_v1')->andReturnSelf();
        Log::shouldReceive('info')->once()->withArgs(function ($message, $context) {
            return $message === 'request'
                && $context['path'] === '/api/v1/ping'
                && $context['status'] === 200
                && !array_key_exists('body', $context)
                && strpos(json_encode($context), 'secret-otp') === false;
        });

        $this->getJson('/api/v1/ping?code=secret-otp', ['Authorization' => 'Bearer secret-otp']);
    }

    public function test_rate_limit_returns_429_in_standard_shape()
    {
        config(['api_v1.rate_limits.public' => 2]);

        $this->getJson('/api/v1/ping')->assertStatus(200);
        $this->getJson('/api/v1/ping')->assertStatus(200);
        $this->getJson('/api/v1/ping')
            ->assertStatus(429)
            ->assertJsonPath('error.code', 'too_many_requests')
            ->assertHeader('Retry-After');
    }

    public function test_wrong_method_on_known_path_is_json_404()
    {
        // The v1 catch-all accepts every method, so an unsupported method reads as an unknown endpoint.
        $this->deleteJson('/api/v1/ping')
            ->assertStatus(404)
            ->assertJsonPath('error.code', 'not_found');
    }

    public function test_cors_headers_only_for_allowed_origins()
    {
        $this->getJson('/api/v1/ping', ['Origin' => 'https://shop.example.test'])
            ->assertHeader('Access-Control-Allow-Origin', 'https://shop.example.test');

        $this->getJson('/api/v1/ping', ['Origin' => 'https://evil.example.test'])
            ->assertStatus(200)
            ->assertHeaderMissing('Access-Control-Allow-Origin');
    }

    public function test_cors_preflight()
    {
        $this->call('OPTIONS', '/api/v1/ping', [], [], [], [
            'HTTP_ORIGIN' => 'https://shop.example.test',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
        ])
            ->assertStatus(204)
            ->assertHeader('Access-Control-Allow-Origin', 'https://shop.example.test')
            ->assertHeader('Access-Control-Allow-Methods');

        $this->call('OPTIONS', '/api/v1/ping', [], [], [], [
            'HTTP_ORIGIN' => 'https://evil.example.test',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
        ])
            ->assertStatus(403)
            ->assertHeaderMissing('Access-Control-Allow-Origin');
    }

    public function test_cors_does_not_touch_other_routes()
    {
        $response = $this->call('OPTIONS', '/api/report/report_dashboard', [], [], [], [
            'HTTP_ORIGIN' => 'https://shop.example.test',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
        ]);

        $this->assertFalse($response->headers->has('Access-Control-Allow-Origin'));
    }

    public function test_validation_errors_use_standard_shape()
    {
        $exception = ValidationException::withMessages(['phone' => ['The phone field is required.']]);

        $response = $this->renderForV1($exception);

        $this->assertSame(422, $response->getStatusCode());
        $this->assertSame([
            'error' => [
                'code' => 'validation_failed',
                'message' => 'The given data was invalid.',
                'details' => ['phone' => ['The phone field is required.']],
            ],
        ], $response->getData(true));
    }

    public function test_server_errors_never_leak_the_exception_message()
    {
        config(['app.debug' => true]);

        $response = $this->renderForV1(new RuntimeException('SQLSTATE secret table name'));

        $this->assertSame(500, $response->getStatusCode());
        $this->assertSame('server_error', $response->getData(true)['error']['code']);
        $this->assertStringNotContainsString('SQLSTATE', $response->getContent());
    }

    public function test_dashboard_api_errors_keep_their_old_shape()
    {
        $request = Request::create('/api/clients/999', 'GET');
        $response = $this->app->make(ExceptionHandler::class)
            ->render($request, new \Illuminate\Auth\Access\AuthorizationException());

        $this->assertSame(['message' => 'You are not authorized', 'status' => 403], $response->getData(true));
    }

    private function renderForV1(\Throwable $exception)
    {
        $request = Request::create('/api/v1/anything', 'POST', [], [], [], ['HTTP_ACCEPT' => 'application/json']);

        return $this->app->make(ExceptionHandler::class)->render($request, $exception);
    }
}
