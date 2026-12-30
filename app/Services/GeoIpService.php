<?php

namespace App\Services;

use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use MaxMind\Db\Reader;
use RuntimeException;
use Throwable;

/**
 * Looks up location and internet provider in the free DB-IP Lite databases,
 * kept on this server so visitor IPs are never sent anywhere.
 */
class GeoIpService
{
    private const EMPTY = ['country_code' => null, 'country' => null, 'region' => null, 'city' => null, 'isp' => null];

    /** @var array<string, Reader|null> */
    private array $readers = [];

    /**
     * @return array{country_code: ?string, country: ?string, region: ?string, city: ?string, isp: ?string}
     */
    public function lookup(?string $ip): array
    {
        if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return self::EMPTY;
        }

        $city = $this->find('city', $ip);
        $asn = $this->find('asn', $ip);
        $code = $city['country']['iso_code'] ?? null;

        return [
            'country_code' => is_string($code) && preg_match('/^[A-Z]{2}$/', $code) && $code !== 'ZZ' ? $code : null,
            'country' => $this->text($city['country']['names']['en'] ?? null, 100),
            'region' => $this->text($city['subdivisions'][0]['names']['en'] ?? null, 150),
            'city' => $this->text($city['city']['names']['en'] ?? null, 150),
            'isp' => $this->text($asn['autonomous_system_organization'] ?? null, 191),
        ];
    }

    public function isInstalled(): bool
    {
        return is_file($this->path('city')) && is_file($this->path('asn'));
    }

    public function path(string $database): string
    {
        return config('services.geoip.path')."/{$database}.mmdb";
    }

    /**
     * Download this month's database, or last month's while this month's is not out yet.
     *
     * @return string the month installed, as YYYY-MM
     */
    public function download(string $database): string
    {
        File::ensureDirectoryExists(dirname($this->path($database)));

        $month = Carbon::now()->startOfMonth();

        try {
            $this->install($database, $month->format('Y-m'));
        } catch (RequestException $e) {
            if ($e->response->status() !== 404) {
                throw $e;
            }

            $this->install($database, $month->subMonth()->format('Y-m'));
        }

        return $month->format('Y-m');
    }

    private function install(string $database, string $month): void
    {
        $target = $this->path($database);
        $archive = "{$target}.gz.tmp";
        $unpacked = "{$target}.tmp";

        try {
            Http::timeout(600)->connectTimeout(20)->sink($archive)
                ->get("https://download.db-ip.com/free/dbip-{$database}-lite-{$month}.mmdb.gz")
                ->throw();

            $this->unpack($archive, $unpacked);

            // A damaged download must not replace a working database
            $reader = new Reader($unpacked);
            $works = $reader->get('8.8.8.8') !== null;
            $reader->close();

            if (! $works) {
                throw new RuntimeException("The downloaded {$database} database has no data.");
            }

            ($this->readers[$database] ?? null)?->close();
            unset($this->readers[$database]);

            if (! rename($unpacked, $target)) {
                throw new RuntimeException("Could not save the {$database} database.");
            }
        } finally {
            File::delete([$archive, $unpacked]);
        }
    }

    private function unpack(string $archive, string $target): void
    {
        $in = gzopen($archive, 'rb');
        $out = fopen($target, 'wb');

        if (! $in || ! $out) {
            throw new RuntimeException('Could not unpack the IP database.');
        }

        try {
            while (! gzeof($in)) {
                $chunk = gzread($in, 1024 * 1024);

                if ($chunk === false || fwrite($out, $chunk) !== strlen($chunk)) {
                    throw new RuntimeException('Could not unpack the IP database. Is the disk full?');
                }
            }
        } finally {
            gzclose($in);
            fclose($out);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function find(string $database, string $ip): array
    {
        try {
            if (! array_key_exists($database, $this->readers)) {
                $this->readers[$database] = is_file($this->path($database)) ? new Reader($this->path($database)) : null;
            }

            return $this->readers[$database]?->get($ip) ?? [];
        } catch (Throwable $e) {
            Log::warning("GeoIP lookup failed ({$database}): ".$e->getMessage());

            return [];
        }
    }

    private function text(mixed $value, int $length): ?string
    {
        return is_string($value) && $value !== '' ? mb_substr($value, 0, $length) : null;
    }
}
