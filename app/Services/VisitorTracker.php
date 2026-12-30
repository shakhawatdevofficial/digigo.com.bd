<?php

namespace App\Services;

use App\Models\Visitor;
use App\Models\VisitorPageView;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class VisitorTracker
{
    public function __construct(
        private UserAgentParser $agents,
        private IpLocationService $locations,
    ) {}

    /**
     * @param  array{uuid: string, has_cookie: bool, ip: ?string, user_agent: string, user_id: ?int, product_id: ?int, path: string, title: ?string, source: string}  $visit
     */
    public function record(array $visit): void
    {
        $visitor = DB::transaction(function () use ($visit) {
            $visitor = $this->findVisitor($visit) ?? $this->createVisitor($visit);
            $credited = $visitor->uuid === $visit['uuid'];

            $visitor->pageViews()->create([
                'user_id' => $visit['user_id'],
                'product_id' => $visit['product_id'],
                'path' => $visit['path'],
                'title' => $visit['title'],
                'pending_uuid' => $credited ? null : $visit['uuid'],
                'pending_source' => $credited ? null : $visit['source'],
                'created_at' => now(),
            ]);

            $changes = ['last_path' => $visit['path'], 'last_seen_at' => now()];

            if ($visit['has_cookie']) {
                $changes['keeps_cookie'] = true;
            }

            if ($visit['user_id']) {
                $changes['user_id'] = $visit['user_id'];
            }

            if ($visitor->ip !== $visit['ip']) {
                $changes += ['ip' => $visit['ip'], 'country_code' => null, 'country' => null, 'region' => null, 'city' => null, 'isp' => null];
            }

            if ($visitor->user_agent !== $visit['user_agent']) {
                $changes += ['user_agent' => $visit['user_agent']] + $this->agents->parse($visit['user_agent']);
            }

            $visitor->increment('page_views', 1, $changes);

            return $visitor;
        }, 3);

        // Outside the transaction, so a slow lookup never holds the tables
        if ($visitor->country_code === null) {
            $this->locations->locate([$visitor->ip]);
        }
    }

    /**
     * A browser that refuses cookies looks new on every page. Until it proves it keeps
     * the cookie, the same IP and browser count as one visitor per day.
     *
     * @param  array<string, mixed>  $visit
     */
    private function findVisitor(array $visit): ?Visitor
    {
        if ($visit['has_cookie']) {
            return Visitor::where('uuid', $visit['uuid'])->first() ?? $this->claimPendingView($visit);
        }

        return Visitor::where('fingerprint', $this->fingerprint($visit))
            ->where('last_seen_at', '>=', today())
            ->where('keeps_cookie', false)
            ->first();
    }

    /**
     * Two different people can share an IP and browser version (common on mobile data).
     * When the second one comes back with a cookie, give them their first page back.
     *
     * @param  array<string, mixed>  $visit
     */
    private function claimPendingView(array $visit): ?Visitor
    {
        $view = VisitorPageView::with('visitor')->where('pending_uuid', $visit['uuid'])->first();

        if (! $view) {
            return null;
        }

        $visitor = $this->createVisitor([
            'source' => $view->pending_source,
            'path' => $view->path,
        ] + $visit, $view->created_at);

        $view->visitor->decrement('page_views');
        $view->update(['visitor_id' => $visitor->id, 'pending_uuid' => null, 'pending_source' => null]);
        $visitor->increment('page_views');

        return $visitor;
    }

    /**
     * @param  array<string, mixed>  $visit
     */
    private function createVisitor(array $visit, ?\DateTimeInterface $firstSeen = null): Visitor
    {
        return Visitor::createOrFirst(['uuid' => $visit['uuid']], [
            'user_id' => $visit['user_id'],
            'fingerprint' => $this->fingerprint($visit),
            'ip' => $visit['ip'],
            'user_agent' => $visit['user_agent'],
            'source' => $visit['source'],
            'first_path' => $visit['path'],
            'last_path' => $visit['path'],
            'first_seen_at' => $firstSeen ?? now(),
            'last_seen_at' => now(),
        ] + $this->agents->parse($visit['user_agent']));
    }

    /**
     * @param  array<string, mixed>  $visit
     */
    private function fingerprint(array $visit): string
    {
        return sha1($visit['ip'].'|'.$visit['user_agent']);
    }

    /**
     * Where a visitor came from, by the address of the previous website.
     *
     * @param  array<string, mixed>  $query
     */
    public static function source(?string $referer, string $ownHost, array $query = []): string
    {
        $host = Str::lower((string) parse_url((string) $referer, PHP_URL_HOST));
        $host = preg_replace('/^(www|m|l|lm|mobile)\./', '', $host);
        $own = preg_replace('/^(www|catalog)\./', '', Str::lower($ownHost));

        if ($host === '' || $host === $own || Str::endsWith($host, ".{$own}")) {
            return match (true) {
                isset($query['fbclid']) => 'Facebook',
                isset($query['gclid']) => 'Google',
                default => Visitor::DIRECT,
            };
        }

        return match (1) {
            preg_match('/(^|\.)google\.|^com\.google\./', $host) => 'Google',
            preg_match('/(^|\.)(facebook|messenger)\.com$|^fb\.(com|me)$|^com\.facebook\./', $host) => 'Facebook',
            preg_match('/(^|\.)instagram\.com$/', $host) => 'Instagram',
            preg_match('/(^|\.)(youtube\.com|youtu\.be)$/', $host) => 'YouTube',
            preg_match('/(^|\.)bing\.com$/', $host) => 'Bing',
            preg_match('/(^|\.)(whatsapp\.com|wa\.me)$|^com\.whatsapp$/', $host) => 'WhatsApp',
            default => Str::limit($host, 150, ''),
        };
    }
}
