<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Thin wrapper around the Bunny Stream API, used only from the server so the
 * library key never ships inside the mobile app.
 */
class BunnyStreamService
{
    // Bunny's "Finished" encoding status — anything else has no playable file yet.
    const STATUS_FINISHED = 4;

    const GUID_PATTERN = '/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}/i';

    /**
     * Pulls the video GUID out of whatever the user pasted: the bare GUID, the dashboard
     * page URL, the embed/play URL or a CDN file URL all contain it.
     */
    public function parseVideoId(?string $input): ?string
    {
        if ($input && preg_match(self::GUID_PATTERN, $input, $match)) {
            return strtolower($match[0]);
        }

        return null;
    }

    /**
     * Confirms the video exists in our library and has finished encoding.
     * Throws a validation error (field `video`) with an Arabic message otherwise.
     *
     * @return array{title: ?string, length: ?int}
     */
    public function assertPlayable(string $videoId): array
    {
        $libraryId = config('services.bunny.library_id');
        $apiKey = config('services.bunny.api_key');
        if (!$libraryId || !$apiKey || !config('services.bunny.pull_zone_host')) {
            throw ValidationException::withMessages(['video' => ['إعدادات Bunny غير مكتملة على السيرفر.']]);
        }

        try {
            $response = Http::withHeaders(['AccessKey' => $apiKey, 'accept' => 'application/json'])
                ->timeout(10)
                ->get("https://video.bunnycdn.com/library/{$libraryId}/videos/{$videoId}");
        } catch (Throwable $e) {
            throw ValidationException::withMessages(['video' => ['تعذّر الاتصال بـ Bunny للتحقق من الفيديو، حاول مرة أخرى.']]);
        }

        if ($response->status() === 404) {
            throw ValidationException::withMessages(['video' => ['الفيديو غير موجود في مكتبة Bunny.']]);
        }
        if (!$response->successful()) {
            throw ValidationException::withMessages(['video' => ['تعذّر التحقق من الفيديو على Bunny، حاول مرة أخرى.']]);
        }
        if ((int) $response->json('status') !== self::STATUS_FINISHED) {
            throw ValidationException::withMessages(['video' => ['الفيديو ما زال قيد المعالجة على Bunny، حاول بعد دقائق.']]);
        }

        return [
            'title' => $response->json('title'),
            'length' => $response->json('length'),
        ];
    }

    // MP4 fallback rendition — needs "MP4 Fallback" enabled on the library (the app already relies on it).
    public function playUrl(string $videoId): string
    {
        return $this->cdn($videoId, 'play_480p.mp4');
    }

    public function hlsUrl(string $videoId): string
    {
        return $this->cdn($videoId, 'playlist.m3u8');
    }

    public function thumbnailUrl(string $videoId): string
    {
        return $this->cdn($videoId, 'thumbnail.jpg');
    }

    private function cdn(string $videoId, string $file): string
    {
        return 'https://' . config('services.bunny.pull_zone_host') . '/' . $videoId . '/' . $file;
    }
}
