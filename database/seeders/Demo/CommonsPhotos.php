<?php

namespace Database\Seeders\Demo;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Demo-only: real car photos from Wikimedia Commons, pinned by exact file title so every
 * car shows exactly its model generation. Free licenses only; each photo keeps its credit.
 * Downloads once into storage/app/demo-photos/{slug} and reuses the cache afterwards.
 */
class CommonsPhotos
{
    private const API = 'https://commons.wikimedia.org/w/api.php';

    private const AGENT = 'LiveAuctionDemoSeeder/1.0 (local development)';

    /**
     * @param  list<string>  $titles  Commons file titles, without the "File:" prefix
     * @return list<array{file: string, credit: string, credit_url: string}>
     */
    public static function fetch(string $slug, array $titles): array
    {
        $dir = storage_path("app/demo-photos/{$slug}");
        $manifest = "{$dir}/manifest.json";

        if (File::exists($manifest)) {
            /** @var list<array{file: string, credit: string, credit_url: string}> */
            return json_decode(File::get($manifest), true);
        }

        $pages = self::withRetry(fn () => Http::withUserAgent(self::AGENT)->timeout(30)->get(self::API, [
            'action' => 'query',
            'format' => 'json',
            'titles' => implode('|', array_map(fn (string $t) => "File:{$t}", $titles)),
            'prop' => 'imageinfo',
            'iiprop' => 'url|extmetadata',
            'iiurlwidth' => 1600,
            'iiextmetadatafilter' => 'LicenseShortName|Artist',
        ])->json('query.pages'));

        /** @var array<int|string, array<string, mixed>> $pages */
        // Keep the order given in the catalogue (the first photo is the cover).
        $byTitle = collect($pages)
            ->keyBy(fn (array $p) => str_replace('_', ' ', substr((string) $p['title'], 5)));

        File::ensureDirectoryExists($dir);
        $photos = [];

        foreach ($titles as $title) {
            $info = $byTitle->get($title)['imageinfo'][0] ?? null;
            $license = strip_tags((string) ($info['extmetadata']['LicenseShortName']['value'] ?? ''));

            if ($info === null || preg_match('/^(CC BY(-SA)? [\d.]+|CC0|Public domain)/i', $license) !== 1) {
                throw new RuntimeException("Commons file missing or not freely licensed: {$title}");
            }

            $body = self::withRetry(function () use ($info) {
                $image = Http::withUserAgent(self::AGENT)->timeout(60)->get($info['thumburl']);

                return $image->successful() ? $image->body() : null;
            });

            $file = sprintf('%d.jpg', count($photos) + 1);
            File::put("{$dir}/{$file}", $body);
            $artist = trim(preg_replace('/\s+/', ' ', strip_tags((string) ($info['extmetadata']['Artist']['value'] ?? 'Unknown'))) ?? 'Unknown');

            $photos[] = [
                'file' => $file,
                'credit' => mb_strimwidth($artist, 0, 80, '…').' · '.$license.' · Wikimedia Commons',
                'credit_url' => (string) $info['descriptionurl'],
            ];
        }

        File::put($manifest, json_encode($photos, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return $photos;
    }

    /**
     * Wikimedia rate-limits bursts: retry with a growing pause until a value comes back.
     *
     * @template T
     *
     * @param  callable(): (T|null)  $call
     * @return T
     */
    private static function withRetry(callable $call): mixed
    {
        foreach ([0, 2, 5, 10, 20] as $pause) {
            sleep($pause);
            $value = $call();

            if ($value !== null && $value !== []) {
                return $value;
            }
        }

        throw new RuntimeException('Wikimedia Commons did not answer after several retries.');
    }
}
