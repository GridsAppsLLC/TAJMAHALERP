<?php

namespace Tests\Unit;

use App\Support\HaRoleGuard;
use Illuminate\Config\Repository;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use Mockery;
use PHPUnit\Framework\TestCase;

class HaRoleGuardTest extends TestCase
{
    private $roleFile;
    private $config;
    private $manager;
    private $guard;

    protected function setUp(): void
    {
        parent::setUp();
        $this->roleFile = tempnam(sys_get_temp_dir(), 'taj-ha-');
        file_put_contents($this->roleFile, "local-primary\n");
        $this->config = new Repository(['ha' => [
            'enabled' => true,
            'role_file' => $this->roleFile,
            'primary_role' => 'local-primary',
            'server_uuid' => 'expected-uuid',
            'server_port' => 3306,
            'database' => 'TAJMAHALERP',
        ]]);
        $this->manager = Mockery::mock(DatabaseManager::class);
        $this->guard = new HaRoleGuard($this->config, $this->manager);
    }

    protected function tearDown(): void
    {
        if (file_exists($this->roleFile)) {
            unlink($this->roleFile);
        }
        Mockery::close();
        parent::tearDown();
    }

    public function testDisabledModePreservesLegacyInstall(): void
    {
        $this->config->set('ha.enabled', false);
        $this->manager->shouldNotReceive('connection');
        self::assertTrue($this->guard->allowsPrimaryWork());
    }

    public function testInactiveMissingAndInvalidRoleFailClosed(): void
    {
        $this->manager->shouldNotReceive('connection');
        foreach (['standby', 'fenced', 'cloud-primary', 'unknown', ''] as $role) {
            file_put_contents($this->roleFile, $role);
            self::assertFalse($this->guard->allowsPrimaryWork());
        }
        unlink($this->roleFile);
        self::assertFalse($this->guard->allowsPrimaryWork());
    }

    public function testInvalidConfigurationFailsClosed(): void
    {
        $this->config->set('ha.server_uuid', null);
        $this->manager->shouldNotReceive('connection');
        self::assertFalse($this->guard->allowsPrimaryWork());
    }

    public function testActiveLocalWithWritableExpectedDatabasePasses(): void
    {
        $this->expectRow([]);
        self::assertTrue($this->guard->allowsPrimaryWork());
    }

    public function testCloudPrimaryWithCorrectRoleAndDatabasePasses(): void
    {
        $this->config->set('ha.primary_role', 'cloud-primary');
        $this->config->set('ha.server_port', 3307);
        file_put_contents($this->roleFile, "cloud-primary\n");
        $this->expectRow(['port' => 3307]);
        self::assertTrue($this->guard->allowsPrimaryWork());
    }

    /** @dataProvider invalidDatabaseRows */
    public function testWrongOrReadOnlyDatabaseFailsClosed(array $row): void
    {
        $this->expectRow($row);
        self::assertFalse($this->guard->allowsPrimaryWork());
    }

    public function invalidDatabaseRows(): array
    {
        return [
            [['db' => 'test']],
            [['uuid' => 'different']],
            [['port' => 3307]],
            [['ro' => 1]],
            [['sro' => 1]],
            [['ro' => null]],
        ];
    }

    public function testDatabaseFailureFailsClosed(): void
    {
        $this->manager->shouldReceive('connection')->once()
            ->andThrow(new \RuntimeException('connection failed'));
        self::assertFalse($this->guard->allowsPrimaryWork());
    }

    private function expectRow(array $overrides): void
    {
        $connection = Mockery::mock(Connection::class);
        $this->manager->shouldReceive('connection')->once()->andReturn($connection);
        $connection->shouldReceive('selectOne')->once()
            ->with(Mockery::type('string'), [], false)
            ->andReturn((object) array_replace([
                'db' => 'TAJMAHALERP', 'uuid' => 'expected-uuid',
                'port' => 3306, 'ro' => 0, 'sro' => 0,
            ], $overrides));
    }
}
