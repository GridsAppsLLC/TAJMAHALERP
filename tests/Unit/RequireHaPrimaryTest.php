<?php

namespace Tests\Unit;

use App\Http\Middleware\RequireHaPrimary;
use App\Support\HaRoleGuard;
use Illuminate\Http\Request;
use Mockery;
use PHPUnit\Framework\TestCase;

class RequireHaPrimaryTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /** @dataProvider blockedRequests */
    public function testInactiveNodeBlocksBeforeDownstreamMiddleware(string $method, string $path): void
    {
        $guard = Mockery::mock(HaRoleGuard::class);
        $guard->shouldReceive('allowsPrimaryWork')->once()->andReturn(false);
        $request = Request::create($path, $method);
        $response = (new RequireHaPrimary($guard))->handle($request, function () {
            self::fail('Inactive node must not execute downstream middleware.');
        });
        self::assertSame(503, $response->getStatusCode());
        self::assertSame('30', $response->headers->get('Retry-After'));
        self::assertTrue($response->headers->hasCacheControlDirective('no-store'));
        if (strpos($path, '/api/') === 0) {
            self::assertSame('application/json', $response->headers->get('Content-Type'));
        }
    }

    public function blockedRequests(): array
    {
        return [
            ['GET', '/login'],
            ['POST', '/login'],
            ['GET', '/api/v1/products'],
            ['POST', '/api/v1/sales'],
            ['HEAD', '/'],
            ['OPTIONS', '/api/v1/sales'],
        ];
    }

    public function testActiveNodePassesThrough(): void
    {
        $guard = Mockery::mock(HaRoleGuard::class);
        $guard->shouldReceive('allowsPrimaryWork')->once()->andReturn(true);
        $request = Request::create('/login');
        self::assertSame('next', (new RequireHaPrimary($guard))->handle(
            $request, function ($passed) use ($request) {
                self::assertSame($request, $passed);
                return 'next';
            }
        ));
    }
}
