<?php

namespace App\Support;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Database\DatabaseManager;
use Throwable;

class HaRoleGuard
{
    private $config;
    private $database;

    public function __construct(Repository $config, DatabaseManager $database)
    {
        $this->config = $config;
        $this->database = $database;
    }

    public function allowsPrimaryWork(): bool
    {
        if (!$this->config->get('ha.enabled', false)) {
            return true;
        }

        $expected = $this->config->get('ha.primary_role');
        $path = $this->config->get('ha.role_file');
        $uuid = $this->config->get('ha.server_uuid');
        $port = $this->config->get('ha.server_port');
        $database = $this->config->get('ha.database');

        if (!in_array($expected, ['local-primary', 'cloud-primary'], true)
            || !is_string($path) || $path === ''
            || !is_string($uuid) || $uuid === ''
            || !is_numeric($port) || (int) $port < 1 || (int) $port > 65535
            || !is_string($database) || $database === '') {
            return false;
        }

        // Do not cache the role across requests or long-lived CLI processes.
        if (!$this->roleMatches($path, $expected)) {
            return false;
        }

        try {
            // Use the write PDO, not a potentially different read connection.
            $row = $this->database->connection()->selectOne(
                'SELECT DATABASE() AS db, @@server_uuid AS uuid, @@port AS port, '
                . '@@read_only AS ro, @@super_read_only AS sro',
                [],
                false
            );

            return $row
                && isset($row->db, $row->uuid, $row->port, $row->ro, $row->sro)
                && $row->db === $database
                && $row->uuid === $uuid
                && (int) $row->port === (int) $port
                && (string) $row->ro === '0'
                && (string) $row->sro === '0'
                && $this->roleMatches($path, $expected);
        } catch (Throwable $e) {
            // Avoid exposing connection details or secrets in a standby response.
            return false;
        }
    }

    private function roleMatches(string $path, string $expected): bool
    {
        clearstatcache(true, $path);

        return !is_link($path)
            && is_file($path)
            && trim((string) @file_get_contents($path)) === $expected;
    }
}
