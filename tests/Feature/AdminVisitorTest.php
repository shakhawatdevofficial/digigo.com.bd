<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Visitor;
use App\Models\VisitorPageView;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminVisitorTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        $this->travelTo(Carbon::parse('2026-12-30 15:30:00'));
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($this->admin);
    }

    /**
     * @param  array<int, string>  $times  when each page was opened
     * @param  array<string, mixed>  $data
     */
    private function visitor(array $times, array $data = [], string $path = '/shop'): Visitor
    {
        sort($times);
        $visitor = Visitor::create($data + [
            'uuid' => (string) Str::uuid(), 'fingerprint' => sha1(Str::random()), 'ip' => '203.0.113.5',
            'country_code' => 'BD', 'country' => 'Bangladesh', 'city' => 'Dhaka', 'isp' => 'Grameenphone',
            'device' => 'mobile', 'os' => 'Android', 'browser' => 'Chrome', 'user_agent' => 'test', 'source' => 'Direct',
            'first_path' => $path, 'last_path' => $path, 'page_views' => count($times),
            'first_seen_at' => $times[0], 'last_seen_at' => end($times),
        ]);

        foreach ($times as $time) {
            $visitor->pageViews()->create(['path' => $path, 'created_at' => $time]);
        }

        return $visitor;
    }

    public function test_only_admins_can_see_or_clear_visitors(): void
    {
        $visitor = $this->visitor(['2026-12-30 10:00:00']);
        $this->actingAs(User::factory()->create(['role' => 'user']));

        $this->get(route('admin.visitors.index'))->assertRedirect();
        $this->get(route('admin.visitors.show', $visitor))->assertRedirect();
        $this->delete(route('admin.visitors.clear'))->assertRedirect();
        $this->assertSame(1, Visitor::count());
    }

    public function test_unique_visitors_per_period_respect_the_day_boundaries(): void
    {
        $this->visitor(['2026-12-30 15:28:00', '2026-12-30 09:00:00', '2026-12-20 09:00:00']); // counted once
        $this->visitor(['2026-12-30 00:00:00']);
        $this->visitor(['2026-12-29 23:59:59']);
        $this->visitor(['2026-12-24 00:00:00']);
        $this->visitor(['2026-12-23 23:59:59']);
        $this->visitor(['2026-12-01 00:00:00']);
        $this->visitor(['2026-11-30 23:59:59']);
        $this->visitor(['2026-10-02 00:00:00']);
        $this->visitor(['2026-10-01 23:59:59']);

        $expected = ['today' => 2, '7' => 4, '30' => 6, '90' => 8];

        foreach ($expected as $period => $total) {
            $response = $this->get(route('admin.visitors.index', ['period' => $period]))->assertOk();
            $this->assertSame($expected, $response->viewData('cards')['unique']);
            $this->assertSame($total, $response->viewData('visitors')->total(), "table for {$period}");
            $this->assertSame($total, $response->viewData('devices')->sum('total'), "devices for {$period}");
        }

        $this->assertSame(1, $response->viewData('cards')['online']);
    }

    public function test_month_is_compared_with_the_same_days_of_last_month(): void
    {
        $this->visitor(['2026-12-02 10:00:00', '2026-12-03 10:00:00']);
        $this->visitor(['2026-12-04 10:00:00', '2026-11-30 15:00:00']);
        $this->visitor(['2026-12-05 10:00:00']);
        $this->visitor(['2026-11-30 16:00:00']); // later than this time of the month

        $cards = $this->get(route('admin.visitors.index'))->viewData('cards');

        $this->assertSame([3, 1, 200, 4], [$cards['month'], $cards['last_month'], $cards['change'], $cards['month_views']]);
    }

    public function test_charts_group_by_hour_day_and_month(): void
    {
        $this->visitor(['2026-12-30 09:10:00', '2026-12-30 09:50:00', '2026-12-29 09:00:00', '2026-01-05 09:00:00']);
        $this->visitor(['2026-12-30 09:20:00']);

        $today = $this->get(route('admin.visitors.index', ['period' => 'today']))->viewData('timeline');
        $this->assertCount(16, $today);
        $this->assertSame(['label' => '9 AM', 'visitors' => 2, 'views' => 3], $today[9]);

        $response = $this->get(route('admin.visitors.index', ['period' => '7']));
        $this->assertCount(7, $response->viewData('timeline'));
        $this->assertSame(['label' => '30 Dec', 'visitors' => 2, 'views' => 3], $response->viewData('timeline')->last());
        $this->assertCount(12, $response->viewData('months'));
        $this->assertSame(['label' => 'Jan 2026', 'visitors' => 1, 'views' => 1], $response->viewData('months')->first());
    }

    public function test_filters_and_search(): void
    {
        $user = User::factory()->create(['name' => 'Karim Mia', 'email' => 'karim@example.com', 'role' => 'user']);
        $registered = $this->visitor(['2026-12-30 10:00:00'], ['user_id' => $user->id]);
        $guest = $this->visitor(['2026-12-30 11:00:00'], [
            'country_code' => 'IN', 'country' => 'India', 'city' => 'Kolkata', 'isp' => 'Jio', 'ip' => '198.51.100.9', 'device' => 'desktop',
        ], '/product/netflix_premium');

        $find = fn (array $query) => $this->get(route('admin.visitors.index', $query))->assertOk()->viewData('visitors')->pluck('id')->all();

        $this->assertSame([$guest->id, $registered->id], $find([]));
        $this->assertSame([$registered->id], $find(['account' => 'registered']));
        $this->assertSame([$guest->id], $find(['account' => 'guest']));
        $this->assertSame([$guest->id], $find(['country' => 'in']));
        $this->assertSame([$guest->id], $find(['device' => 'desktop']));

        foreach (['karim@example' => $registered, 'Karim' => $registered, 'Kolkata' => $guest, '198.51' => $guest, 'Jio' => $guest, 'netflix_' => $guest] as $search => $visitor) {
            $this->assertSame([$visitor->id], $find(['search' => $search]), $search);
        }

        $this->assertSame([], $find(['search' => '%']));
        $this->assertSame([], $find(['search' => 'Karim', 'device' => 'desktop']));
        $this->assertCount(2, $find(['period' => 'bogus', 'device' => ['x'], 'country' => '<script>', 'account' => 'x']));
    }

    public function test_sources_beyond_five_are_grouped(): void
    {
        foreach (['a.com', 'b.com', 'c.com', 'd.com', 'e.com', 'f.com', 'g.com'] as $source) {
            $this->visitor(['2026-12-30 10:00:00'], ['source' => $source]);
        }

        $sources = $this->get(route('admin.visitors.index'))->viewData('sources');

        $this->assertCount(6, $sources);
        $this->assertSame(['Other', 2], [$sources->last()['label'], $sources->last()['total']]);
    }

    public function test_detail_page_shows_the_visitor_and_escapes_their_input(): void
    {
        $visitor = $this->visitor(['2026-12-30 10:00:00'], ['user_agent' => '<script>alert(1)</script>'], '/shop');

        $this->get(route('admin.visitors.show', $visitor))->assertOk()
            ->assertSee('Dhaka')->assertSee('Grameenphone')->assertSee('Guest')
            ->assertDontSee('<script>alert(1)</script>', false);
        $this->get(route('admin.visitors.index'))->assertOk();
    }

    public function test_clear_log(): void
    {
        $this->visitor(['2026-12-30 10:00:00']);
        $this->get(route('admin.visitors.index'))->assertSee('/shop');

        $this->delete(route('admin.visitors.clear'))->assertRedirect(route('admin.visitors.index'));

        $this->assertSame([0, 0], [Visitor::count(), VisitorPageView::count()]);
        $this->get(route('admin.visitors.index'))->assertOk()->assertSee('No visitors match')->assertDontSee('/shop"', false)->assertViewHas('pages', fn ($pages) => $pages->isEmpty());
    }

    public function test_prune_deletes_only_entries_older_than_13_months(): void
    {
        $this->visitor(['2025-11-29 23:00:00']);
        $kept = $this->visitor(['2025-11-29 23:00:00', '2025-11-30 00:00:00']);

        $this->artisan('visitors:prune')->assertSuccessful();

        $this->assertSame($kept->id, Visitor::sole()->id);
        $this->assertSame('2025-11-30 00:00:00', VisitorPageView::sole()->created_at->toDateTimeString());
    }

    public function test_opening_the_page_adds_missing_locations(): void
    {
        $missing = ['country_code' => null, 'country' => null, 'city' => null, 'isp' => null];
        $found = $this->visitor(['2026-12-30 10:00:00'], ['ip' => '202.4.96.1'] + $missing);
        $unknown = $this->visitor(['2026-12-30 10:00:00'], ['ip' => '8.8.8.8'] + $missing);
        $local = $this->visitor(['2026-12-30 10:00:00'], ['ip' => '127.0.0.1'] + $missing);
        Http::fake(['get.geojs.io/*' => Http::response([
            ['ip' => '202.4.96.1', 'country_code' => 'BD', 'country' => 'Bangladesh', 'city' => 'Dhaka', 'organization_name' => 'AmberIT Limited'],
            ['ip' => '8.8.8.8'],
        ])]);

        $this->get(route('admin.visitors.index'))->assertOk()->assertSee('AmberIT Limited');
        $this->get(route('admin.visitors.index'))->assertOk();

        $this->assertSame('Dhaka', $found->refresh()->city);
        $this->assertNull($unknown->refresh()->country_code);
        $this->assertNull($local->refresh()->country_code);
        // Unknown and private IPs are not asked for again
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => ! str_contains($request->url(), '127.0.0.1'));
    }
}
