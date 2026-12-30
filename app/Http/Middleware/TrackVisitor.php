<?php

namespace App\Http\Middleware;

use App\Models\Product;
use App\Services\UserAgentParser;
use App\Services\VisitorTracker;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Logs which public pages each visitor opens, for Admin > Visitors.
 */
class TrackVisitor
{
    public const COOKIE = 'digigo_visitor';

    /** Browsers keep a cookie for 400 days at most; it is renewed on every page */
    private const COOKIE_MINUTES = 60 * 24 * 400;

    /** Route parameters that are secret and must not end up in the log */
    private const SECRET_PARAMETERS = ['token', 'uuid'];

    public function __construct(
        private UserAgentParser $agents,
        private VisitorTracker $tracker,
    ) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        try {
            if ($this->shouldTrack($request, $response)) {
                $cookie = $request->cookie(self::COOKIE);
                $hasCookie = is_string($cookie) && Str::isUuid($cookie);
                $uuid = $hasCookie ? $cookie : (string) Str::uuid();

                $response->headers->setCookie(cookie(self::COOKIE, $uuid, self::COOKIE_MINUTES));
                $request->attributes->set(self::COOKIE, [
                    'uuid' => $uuid,
                    'has_cookie' => $hasCookie,
                    'user_id' => $request->user()?->id,
                ]);
            }
        } catch (Throwable $e) {
            Log::warning('Visitor tracking failed: '.$e->getMessage());
        }

        return $response;
    }

    /**
     * Runs after the page has been sent, so logging never slows a visitor down.
     */
    public function terminate(Request $request, Response $response): void
    {
        $visit = $request->attributes->get(self::COOKIE);

        if (! $visit) {
            return;
        }

        try {
            $this->tracker->record($visit + [
                'ip' => $request->ip(),
                'user_agent' => $this->clean($request->userAgent(), 500),
                'product_id' => $this->productId($request),
                'path' => $this->path($request),
                'title' => $this->title($response),
                'source' => VisitorTracker::source($request->headers->get('referer'), $request->getHost(), $request->query()),
            ]);
        } catch (Throwable $e) {
            Log::warning('Visitor tracking failed: '.$e->getMessage());
        }
    }

    private function shouldTrack(Request $request, Response $response): bool
    {
        // Browsers say when they fetch a page in the background instead of opening it
        $fetchMode = $request->headers->get('Sec-Fetch-Mode', 'navigate');
        $purpose = $request->headers->get('Sec-Purpose', $request->headers->get('Purpose', ''));

        return $request->isMethod('GET')
            && $response->getStatusCode() === 200
            && Str::startsWith((string) $response->headers->get('Content-Type'), 'text/html')
            && ! $request->ajax()
            && $fetchMode === 'navigate'
            && ! Str::contains($purpose, 'prefetch')
            && ! $request->is('admin', 'admin/*')
            && ! $request->routeIs('checkout.dgepay.callback', 'checkout.moneybag.return')
            && $request->user()?->role !== 'admin'
            && ! $this->agents->isBot($request->userAgent());
    }

    private function productId(Request $request): ?int
    {
        $slug = $request->route('slug');

        if (! $slug || ! $request->routeIs('product.show', 'catalog.product.show')) {
            return null;
        }

        return Product::where('slug', $slug)->value('id');
    }

    /**
     * The address without its query string, which can carry e-mails or tokens.
     */
    private function path(Request $request): string
    {
        $path = '/'.ltrim($request->decodedPath(), '/');

        foreach (self::SECRET_PARAMETERS as $name) {
            if ($value = $request->route($name)) {
                $path = str_replace((string) $value, '***', $path);
            }
        }

        // The catalog lives on its own subdomain, where "/" is another page
        $domain = $request->route()?->getDomain();

        return $this->clean(($domain ?? '').$path, 255);
    }

    private function title(Response $response): ?string
    {
        if (! preg_match('~<title[^>]*>(.*?)</title>~is', (string) $response->getContent(), $match)) {
            return null;
        }

        return $this->clean(Str::squish(html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5)), 255) ?: null;
    }

    private function clean(?string $text, int $length): string
    {
        return mb_substr(mb_scrub((string) $text), 0, $length);
    }
}
