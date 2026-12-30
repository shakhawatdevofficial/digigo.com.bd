<?php

namespace App\Services;

use App\Models\Visitor;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Finds the country, city and internet provider of visitor IPs with the free GeoJS service.
 * Only the IP address is sent.
 */
class IpLocationService
{
    private const URL = 'https://get.geojs.io/v1/ip/geo.json';

    private const TIMEOUT = 4;

    private const MAX_IPS = 50;

    private const PAUSED = 'ip_location_paused';

    /**
     * Fill in the location of the latest visitors that have none yet.
     */
    public function fillMissing(): void
    {
        $this->locate(Visitor::whereNull('country_code')->whereNotNull('ip')
            ->orderByDesc('last_seen_at')->limit(500)->pluck('ip')->unique()->all());
    }

    /**
     * Look up IPs and save the result on their visitors. Never throws: a location is optional.
     *
     * @param  array<int, string|null>  $ips
     */
    public function locate(array $ips): void
    {
        $ips = array_filter($ips, fn (?string $ip) => $this->isPublic($ip) && ! Cache::has($this->unknownKey($ip)));
        $ips = array_slice(array_values($ips), 0, self::MAX_IPS);

        if (! $ips || Cache::has(self::PAUSED)) {
            return;
        }

        try {
            $rows = Http::timeout(self::TIMEOUT)->connectTimeout(self::TIMEOUT)
                ->get(self::URL, ['ip' => implode(',', $ips)])->throw()->json();

            if (! is_array($rows)) {
                throw new RuntimeException('Unexpected answer.');
            }

            $rows = collect($rows)->filter(fn ($row) => is_array($row))->keyBy('ip');

            foreach ($ips as $ip) {
                $this->save($ip, $rows->get($ip, []));
            }
        } catch (Throwable $e) {
            // Do not keep a struggling service, or our own pages, waiting on every visit
            Cache::put(self::PAUSED, true, now()->addMinutes(5));
            Log::warning('IP location lookup failed: '.$e->getMessage());
        }
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function save(string $ip, array $row): void
    {
        $code = $this->text($row['country_code'] ?? null, 10);

        if (! $code || ! preg_match('/^[A-Z]{2}$/', $code)) {
            Cache::put($this->unknownKey($ip), true, now()->addDay());

            return;
        }

        Visitor::where('ip', $ip)->whereNull('country_code')->update([
            'country_code' => $code,
            'country' => $this->text($row['country'] ?? null, 100),
            'region' => $this->text($row['region'] ?? null, 150),
            'city' => $this->text($row['city'] ?? null, 150),
            'isp' => $this->text($row['organization_name'] ?? null, 191),
        ]);
    }

    private function isPublic(?string $ip): bool
    {
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
    }

    private function unknownKey(string $ip): string
    {
        return "ip_location_unknown_{$ip}";
    }

    private function text(mixed $value, int $length): ?string
    {
        return is_string($value) && trim($value) !== '' ? mb_substr(trim($value), 0, $length) : null;
    }
}
