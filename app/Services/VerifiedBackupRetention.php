<?php

namespace App\Services;

use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * Called only while the multi-cloud command holds the shared backup lock.
 * Never delete a cloud object or an unverified local archive.
 */
class VerifiedBackupRetention
{
    public function verifyArchive($local, string $path, string $password): void
    {
        if (strlen($password) < 24 || ! defined('ZipArchive::EM_AES_256')) {
            throw new RuntimeException('Archive verification requires the backup password and AES support.');
        }

        $zip = new ZipArchive();
        if ($zip->open($local->path($path), ZipArchive::CHECKCONS) !== true) {
            throw new RuntimeException('Invalid archive.');
        }

        try {
            if (! $zip->setPassword($password) || $zip->numFiles < 1) {
                throw new RuntimeException('Empty archive or invalid password.');
            }

            $hasDatabase = false;
            $hasApplication = false;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entry = $zip->statIndex($i);
                if ($entry === false) {
                    throw new RuntimeException('Unreadable archive entry.');
                }
                if (substr($entry['name'], -1) === '/') {
                    continue;
                }
                if (($entry['encryption_method'] ?? null) !== ZipArchive::EM_AES_256) {
                    throw new RuntimeException('Archive entry is not AES-256 encrypted.');
                }
                $stream = $zip->getStream($entry['name']);
                if (! is_resource($stream)) {
                    throw new RuntimeException('Cannot decrypt archive entry.');
                }
                try {
                    // Read through EOF so libzip can check the encrypted entry,
                    // rather than accepting a readable header or first two bytes.
                    $bytes = 0;
                    while (! feof($stream)) {
                        $chunk = fread($stream, 1024 * 1024);
                        if ($chunk === false || ($chunk === '' && ! feof($stream))) {
                            throw new RuntimeException('Incomplete archive entry.');
                        }
                        $bytes += strlen($chunk);
                    }
                    if ($bytes !== (int) $entry['size']) {
                        throw new RuntimeException('Archive entry length mismatch.');
                    }
                } finally {
                    fclose($stream);
                }

                if (strpos($entry['name'], 'db-dumps/') === 0 &&
                    preg_match('/\.sql(?:\.gz)?$/D', $entry['name']) && $entry['size'] > 0) {
                    $hasDatabase = true;
                }
                if ($entry['name'] === 'artisan' && $entry['size'] > 0) {
                    $hasApplication = true;
                }
            }

            if (! $hasDatabase || (strpos(basename($path), 'full-') === 0 && ! $hasApplication)) {
                throw new RuntimeException('Expected database or application files missing.');
            }
        } finally {
            $zip->close();
        }
    }

    public function prune($local, array $remotes, string $name, string $password, int $keepDb, int $keepFull, callable $report): bool
    {
        // Both independently configured cloud destinations are mandatory.
        if (! isset($remotes['aws-backup'], $remotes['do-backup']) || $keepDb < 1 || $keepFull < 1) {
            throw new RuntimeException('Unsafe retention configuration.');
        }

        $ok = true;
        $paths = $local->files($name);
        foreach (['db' => $keepDb, 'full' => $keepFull] as $type => $keep) {
            $matching = array_values(array_filter($paths, function ($path) use ($name, $type) {
                return preg_match('~^' . preg_quote($name, '~') . '/' . $type .
                    '-[0-9]{4}(?:-[0-9]{2}){5}-[a-f0-9]{8}\.zip$~D', $path);
            }));
            rsort($matching, SORT_STRING);

            // Protect the newest N of each type even if cloud verification fails.
            foreach (array_slice($matching, $keep) as $path) {
                try {
                    $size = $local->size($path);
                    if ($size <= 0 || is_link($local->path($path))) {
                        throw new RuntimeException('Unsafe local archive.');
                    }
                    foreach ($remotes as $remote) {
                        if (! $remote->exists($path) || (int) $remote->size($path) !== (int) $size) {
                            throw new RuntimeException('Cloud copy missing or size mismatch.');
                        }
                    }

                    $this->verifyArchive($local, $path, $password);
                    $hash = $this->digest($local, $path, (int) $size);
                    foreach ($remotes as $remote) {
                        if (! hash_equals($hash, $this->digest($remote, $path, (int) $size))) {
                            throw new RuntimeException('Cloud copy checksum mismatch.');
                        }
                    }

                    // The shared lock prevents application backup writers from
                    // modifying this file during verification and deletion.
                    if (! hash_equals($hash, $this->digest($local, $path, (int) $size))) {
                        throw new RuntimeException('Local archive changed during verification.');
                    }
                    if (! $local->delete($path) || $local->exists($path)) {
                        throw new RuntimeException('Local deletion failed.');
                    }
                    $report(true, $path);
                } catch (Throwable $error) {
                    $ok = false;
                    // Do not expose provider error messages or credentials.
                    $report(false, $path);
                }
            }
        }

        return $ok;
    }

    private function digest($disk, string $path, int $size): string
    {
        $stream = $disk->readStream($path);
        if (! is_resource($stream)) {
            throw new RuntimeException('Cannot read archive for checksum.');
        }
        try {
            $context = hash_init('sha256');
            $bytes = hash_update_stream($context, $stream);
            if ($bytes !== $size || ! feof($stream)) {
                throw new RuntimeException('Incomplete checksum read.');
            }
            return hash_final($context);
        } finally {
            fclose($stream);
        }
    }
}
