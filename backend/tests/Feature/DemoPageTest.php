<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        config(['zoolens.demo_mode' => true]);

        $this->get('/demo')->assertRedirect(route('login'));
    }

    public function test_demo_page_is_404_when_demo_mode_off(): void
    {
        config(['zoolens.demo_mode' => false]);

        $this->actingAs(User::factory()->create())
            ->get('/demo')
            ->assertNotFound();
    }

    public function test_demo_page_lists_five_samples_when_demo_mode_on(): void
    {
        config(['zoolens.demo_mode' => true]);

        $this->actingAs(User::factory()->create())
            ->get('/demo')
            ->assertOk()
            ->assertSee('Mode Demo')
            ->assertViewHas('samples', fn ($samples) => $samples->count() === 5);
    }

    public function test_demo_menu_is_visible_only_when_demo_mode_on(): void
    {
        $user = User::factory()->create();

        config(['zoolens.demo_mode' => true]);
        $this->actingAs($user)->get('/')->assertSee(url('/demo'));

        config(['zoolens.demo_mode' => false]);
        $this->actingAs($user)->get('/')->assertDontSee(url('/demo'));
    }
}