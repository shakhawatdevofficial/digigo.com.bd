<?php

namespace Tests\Feature;

use App\Http\Middleware\TrackVisitor;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Models\Visitor;
use App\Models\VisitorPageView;
use App\Services\UserAgentParser;
use App\Services\VisitorTracker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class VisitorTrackingTest extends TestCase
{
    use RefreshDatabase;

    private const CHROME = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36';

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    /**
     * @param  array<string, string>  $headers
     */
    private function visit(string $url, ?string $cookie = null, array $headers = []): TestResponse
    {
        $this->defaultCookies = $cookie ? [TrackVisitor::COOKIE => $cookie] : [];

        return $this->get($url, $headers + ['User-Agent' => self::CHROME]);
    }

    private function product(string $name): Product
    {
        return Product::factory()->create(['name' => $name, 'slug' => Str::slug($name), 'status' => 'active', 'category_id' => Category::factory()]);
    }

    public function test_first_visit_is_logged_and_sets_a_cookie(): void
    {
        $response = $this->visit('/contact?email=secret@example.com', headers: ['Referer' => 'https://www.google.com/']);

        $response->assertOk()->assertCookie(TrackVisitor::COOKIE);
        $visitor = Visitor::sole();
        $this->assertSame($response->getCookie(TrackVisitor::COOKIE)->getValue(), $visitor->uuid);
        $this->assertSame(['desktop', 'Windows', 'Chrome', 'Google'], [$visitor->device, $visitor->os, $visitor->browser, $visitor->source]);
        $this->assertSame('/contact', $visitor->first_path);
        $this->assertSame(1, $visitor->page_views);
        $this->assertNull($visitor->user_id);
        $this->assertDatabaseMissing('visitor_page_views', ['path' => '/contact?email=secret@example.com']);
        $this->assertNotEmpty(VisitorPageView::sole()->title);
    }

    public function test_returning_visitor_is_counted_once(): void
    {
        $cookie = $this->visit('/contact')->getCookie(TrackVisitor::COOKIE)->getValue();
        $this->travel(3)->days();
        $this->visit('/blog', $cookie);
        $this->visit('/shop', $cookie);

        $visitor = Visitor::sole();
        $this->assertSame([3, '/contact', '/shop'], [$visitor->page_views, $visitor->first_path, $visitor->last_path]);
        $this->assertTrue($visitor->last_seen_at->isToday());
        $this->assertSame(3, VisitorPageView::count());
    }

    public function test_guest_becomes_registered_after_login_and_keeps_earlier_pages(): void
    {
        $product = $this->product('Netflix Premium');
        $user = User::factory()->create(['role' => 'user', 'status' => 'active']);

        $cookie = $this->visit('/product/netflix-premium')->getCookie(TrackVisitor::COOKIE)->getValue();
        $this->assertNull(Visitor::sole()->user_id);

        $this->actingAs($user);
        $this->visit('/product/netflix-premium', $cookie);

        $this->assertSame($user->id, Visitor::sole()->user_id);
        $this->assertSame([null, $user->id], VisitorPageView::orderBy('id')->pluck('user_id')->all());
        $this->assertSame([$product->id, $product->id], VisitorPageView::pluck('product_id')->all());
    }

    public function test_two_users_on_one_device_keep_their_own_products(): void
    {
        $this->product('Netflix Premium');
        $this->product('Spotify Family');
        [$first, $second] = User::factory()->count(2)->create(['role' => 'user', 'status' => 'active']);
        $cookie = (string) Str::uuid();

        $this->actingAs($first);
        $this->visit('/product/netflix-premium', $cookie);
        $this->actingAs($second);
        $this->visit('/product/spotify-family', $cookie);

        $admin = User::factory()->create(['role' => 'admin']);
        $visitor = Visitor::sole();
        $this->assertSame($second->id, $visitor->user_id);

        $products = $this->actingAs($admin)->get(route('admin.visitors.show', $visitor))->assertOk()->viewData('products');
        $this->assertSame(['Spotify Family'], $products->pluck('product.name')->all());
    }

    public function test_browser_without_cookies_counts_as_one_visitor_per_day(): void
    {
        $this->visit('/contact');
        $this->visit('/blog');
        $this->visit('/shop');

        $this->assertSame(3, Visitor::sole()->page_views);

        $this->travel(1)->days();
        $this->visit('/shop');
        $this->assertSame(2, Visitor::count());
    }

    public function test_second_person_with_same_ip_and_browser_gets_their_first_page_back(): void
    {
        $first = $this->visit('/contact')->getCookie(TrackVisitor::COOKIE)->getValue();
        $second = $this->visit('/blog', headers: ['Referer' => 'https://facebook.com/x'])->getCookie(TrackVisitor::COOKIE)->getValue();
        $this->assertSame(1, Visitor::count());

        $this->visit('/shop', $second);

        $one = Visitor::where('uuid', $first)->sole();
        $two = Visitor::where('uuid', $second)->sole();
        $this->assertSame([1, 1], [$one->page_views, $one->pageViews()->count()]);
        $this->assertSame([2, 2], [$two->page_views, $two->pageViews()->count()]);
        $this->assertSame(['Facebook', '/blog', '/shop'], [$two->source, $two->first_path, $two->last_path]);
    }

    public function test_requests_that_are_not_a_person_opening_a_page_are_ignored(): void
    {
        $this->visit('/contact', headers: ['User-Agent' => 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)']);
        $this->visit('/contact', headers: ['X-Requested-With' => 'XMLHttpRequest']);
        $this->visit('/contact', headers: ['Sec-Purpose' => 'prefetch;prerender']);
        $this->visit('/contact', headers: ['Sec-Fetch-Mode' => 'cors']);
        $this->visit('/search/suggestions?q=net');
        $this->visit('/checkout/callback');
        $this->visit('/checkout/moneybag/success');
        $this->visit('/product-that-does-not-exist');
        $this->visit('/page/missing-page');

        $this->assertSame(0, Visitor::count());
    }

    public function test_admins_are_not_logged(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->visit('/contact')->assertOk()->assertCookieMissing(TrackVisitor::COOKIE);
        $this->visit('/admin/dashboard')->assertOk();

        $this->assertSame(0, Visitor::count());
    }

    public function test_password_reset_token_is_not_stored(): void
    {
        $this->visit('/reset-password/super-secret-token?email=a@example.com')->assertOk();

        $this->assertSame('/reset-password/***', Visitor::sole()->first_path);
        $this->assertSame('/reset-password/***', VisitorPageView::sole()->path);
    }

    public function test_page_still_opens_when_the_log_fails(): void
    {
        Schema::drop('visitor_page_views');
        Schema::drop('visitors');

        $this->visit('/contact')->assertOk();
    }

    public function test_forged_cookie_is_replaced(): void
    {
        $cookie = $this->visit('/contact', "x' OR 1=1")->getCookie(TrackVisitor::COOKIE)->getValue();

        $this->assertTrue(Str::isUuid($cookie));
        $this->assertSame($cookie, Visitor::sole()->uuid);
    }

    private function fakeLocation(string $ip): void
    {
        Http::fake(['get.geojs.io/*' => Http::response([[
            'ip' => $ip, 'country_code' => 'BD', 'country' => 'Bangladesh', 'region' => 'Dhaka Division',
            'city' => 'Dhaka', 'organization_name' => 'AmberIT Limited',
        ]])]);
    }

    public function test_location_and_provider_are_found_from_the_ip_once(): void
    {
        $this->fakeLocation('202.4.96.1');
        $this->withServerVariables(['REMOTE_ADDR' => '202.4.96.1']);

        $cookie = $this->visit('/contact')->getCookie(TrackVisitor::COOKIE)->getValue();
        $this->visit('/shop', $cookie);

        $visitor = Visitor::sole();
        $this->assertSame(['BD', 'Bangladesh', 'Dhaka', 'AmberIT Limited'], [$visitor->country_code, $visitor->country, $visitor->city, $visitor->isp]);
        Http::assertSentCount(1);
    }

    public function test_location_follows_a_new_ip(): void
    {
        $this->fakeLocation('202.4.96.1');
        $this->withServerVariables(['REMOTE_ADDR' => '202.4.96.1']);
        $cookie = $this->visit('/contact')->getCookie(TrackVisitor::COOKIE)->getValue();

        $this->withServerVariables(['REMOTE_ADDR' => '192.168.0.5']);
        $this->visit('/shop', $cookie);

        $visitor = Visitor::sole();
        $this->assertSame(['192.168.0.5', null, null], [$visitor->ip, $visitor->country_code, $visitor->isp]);
    }

    public function test_visit_is_logged_when_the_location_service_is_down(): void
    {
        Http::fake(['get.geojs.io/*' => Http::response('', 503)]);
        $this->withServerVariables(['REMOTE_ADDR' => '202.4.96.1']);

        $cookie = $this->visit('/contact')->assertOk()->getCookie(TrackVisitor::COOKIE)->getValue();
        $this->visit('/shop', $cookie)->assertOk();

        $this->assertSame(2, Visitor::sole()->page_views);
        Http::assertSentCount(1);
    }

    #[DataProvider('browsers')]
    public function test_browser_is_recognised(string $userAgent, string $device, string $os, string $browser): void
    {
        $parser = new UserAgentParser;

        $this->assertFalse($parser->isBot($userAgent));
        $this->assertSame(compact('device', 'os', 'browser'), $parser->parse($userAgent));
    }

    public static function browsers(): array
    {
        return [
            'Android Chrome' => ['Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Mobile Safari/537.36', 'mobile', 'Android', 'Chrome'],
            'Android tablet' => ['Mozilla/5.0 (Linux; Android 13; SM-X200) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', 'tablet', 'Android', 'Chrome'],
            'iPhone Safari' => ['Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.1 Mobile/15E148 Safari/604.1', 'mobile', 'iOS', 'Safari'],
            'iPad' => ['Mozilla/5.0 (iPad; CPU OS 16_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/16.0 Mobile/15E148 Safari/604.1', 'tablet', 'iPadOS', 'Safari'],
            'Facebook app' => ['Mozilla/5.0 (Linux; Android 14; SM-A155F; wv) AppleWebKit/537.36 (KHTML, like Gecko) Version/4.0 Chrome/143.0.0.0 Mobile Safari/537.36 [FB_IAB/FB4A;FBAV/490.0;]', 'mobile', 'Android', 'Facebook'],
            'Edge' => ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36 Edg/143.0.0.0', 'desktop', 'Windows', 'Edge'],
            'Mac Firefox' => ['Mozilla/5.0 (Macintosh; Intel Mac OS X 10.15; rv:145.0) Gecko/20100101 Firefox/145.0', 'desktop', 'macOS', 'Firefox'],
            'Cubot phone is not a bot' => ['Mozilla/5.0 (Linux; Android 12; CUBOT P60) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Mobile Safari/537.36', 'mobile', 'Android', 'Chrome'],
        ];
    }

    #[DataProvider('bots')]
    public function test_bot_is_recognised(string $userAgent): void
    {
        $this->assertTrue((new UserAgentParser)->isBot($userAgent));
    }

    public static function bots(): array
    {
        return array_map(fn (string $userAgent) => [$userAgent], [
            '', 'curl/8.5.0', 'python-requests/2.32', 'WhatsApp/2.24.6 A',
            'facebookexternalhit/1.1 (+http://www.facebook.com/externalhit_uatext.php)',
            'Mozilla/5.0 (compatible; AhrefsBot/7.0; +http://ahrefs.com/robot/)',
            'Mozilla/5.0 (compatible; bingbot/2.0; +http://www.bing.com/bingbot.htm)',
            'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; GPTBot/1.2; +https://openai.com/gptbot)',
            'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/143.0.0.0 Safari/537.36',
        ]);
    }

    #[DataProvider('referers')]
    public function test_source(?string $referer, string $expected, array $query = []): void
    {
        $this->assertSame($expected, VisitorTracker::source($referer, 'digigo.com.bd', $query));
    }

    public static function referers(): array
    {
        return [
            [null, 'Direct'],
            ['https://digigo.com.bd/shop', 'Direct'],
            ['https://catalog.digigo.com.bd/', 'Direct'],
            ['https://www.google.com.bd/', 'Google'],
            ['android-app://com.google.android.googlequicksearchbox/', 'Google'],
            ['https://l.facebook.com/l.php', 'Facebook'],
            [null, 'Facebook', ['fbclid' => 'x']],
            ['https://notgoogle.com/', 'notgoogle.com'],
            ['https://www.example.org/post', 'example.org'],
        ];
    }
}
