<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserPanelSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_panel_has_the_same_live_search_as_the_main_site(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        foreach ([route('user.dashboard'), url('/')] as $page) {
            $response = $this->actingAs($user)->get($page)->assertOk();

            foreach (['desktopSearchInput', 'desktopSearchSuggestions', 'mobileSearchModal', 'mobileSearchInput'] as $id) {
                $this->assertSame(1, substr_count($response->getContent(), "id=\"{$id}\""), "{$id} on {$page}");
            }

            $response->assertSee(route('search.suggestions'));
        }
    }
}
