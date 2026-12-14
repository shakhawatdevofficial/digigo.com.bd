<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class AdminLogManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $customer;

    private string $logPath;

    private ?string $originalLogContent = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'email' => 'admin@digigo.test',
        ]);

        $this->customer = User::factory()->create([
            'role' => 'user',
            'email' => 'customer@digigo.test',
        ]);

        $this->logPath = storage_path('logs/laravel.log');
        if (File::exists($this->logPath)) {
            $this->originalLogContent = File::get($this->logPath);
        }
    }

    protected function tearDown(): void
    {
        // Restore original log content if existed
        if ($this->originalLogContent !== null) {
            File::put($this->logPath, $this->originalLogContent);
        }

        parent::tearDown();
    }

    public function test_guest_cannot_access_admin_logs(): void
    {
        $response = $this->get(route('admin.logs.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_regular_user_cannot_access_admin_logs(): void
    {
        $response = $this->actingAs($this->customer)->get(route('admin.logs.index'));
        $response->assertRedirect(route('user.dashboard'));
    }

    public function test_admin_can_view_logs_page_and_see_parsed_entries(): void
    {
        // Seed sample logs
        $sampleLog = <<<'LOG'
[2026-10-26 10:15:30] local.INFO: Application booted successfully.
[2026-10-26 11:20:45] local.WARNING: Low disk space detected.
[2026-10-26 12:45:10] local.ERROR: Call to undefined function sample_test_error()
#0 /app/Test.php(15): test()
#1 {main}
LOG;
        File::put($this->logPath, $sampleLog);

        $response = $this->actingAs($this->admin)->get(route('admin.logs.index'));
        $response->assertOk();
        $response->assertSee('System Logs');
        $response->assertSee('Call to undefined function sample_test_error()');
        $response->assertSee('Low disk space detected');
        $response->assertSee('Application booted successfully');
        $response->assertSee('ERROR');
        $response->assertSee('WARNING');
        $response->assertSee('INFO');
    }

    public function test_admin_can_filter_logs_by_level_and_search(): void
    {
        $sampleLog = <<<'LOG'
[2026-10-26 10:15:30] local.INFO: User logged in {"id":1}
[2026-10-26 11:20:45] local.ERROR: Database connection timeout occurred.
LOG;
        File::put($this->logPath, $sampleLog);

        // Filter by level=error
        $responseError = $this->actingAs($this->admin)->get(route('admin.logs.index', ['level' => 'error']));
        $responseError->assertOk();
        $responseError->assertSee('Database connection timeout occurred');
        $responseError->assertDontSee('User logged in');

        // Filter by search query
        $responseSearch = $this->actingAs($this->admin)->get(route('admin.logs.index', ['search' => 'logged in']));
        $responseSearch->assertOk();
        $responseSearch->assertSee('User logged in');
        $responseSearch->assertDontSee('Database connection timeout occurred');
    }

    public function test_admin_can_download_log_file(): void
    {
        File::put($this->logPath, "[2026-10-26 10:00:00] local.INFO: Test log file\n");

        $response = $this->actingAs($this->admin)->get(route('admin.logs.download'));
        $response->assertOk();
        $this->assertTrue($response->headers->get('content-type') === 'text/plain; charset=UTF-8' || str_contains($response->headers->get('content-type'), 'text/plain'));
    }

    public function test_admin_can_clear_log_file(): void
    {
        File::put($this->logPath, "[2026-10-26 10:00:00] local.ERROR: Error to be cleared\n");
        $this->assertGreaterThan(0, filesize($this->logPath));

        $response = $this->actingAs($this->admin)->delete(route('admin.logs.clear'));
        $response->assertRedirect(route('admin.logs.index'));
        $response->assertSessionHas('success');

        $this->assertEquals(0, filesize($this->logPath));
    }
}
