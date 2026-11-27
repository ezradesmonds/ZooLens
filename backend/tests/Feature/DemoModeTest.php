<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AnimalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DemoModeTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->post('/scan/demo')->assertRedirect('/login');
    }

    public function test_demo_endpoint_is_not_found_when_demo_mode_is_off(): void
    {
        config(['zoolens.demo_mode' => false]);

        $this->actingAs(User::factory()->create())
            ->postJson('/scan/demo', ['sample' => 'elephant'])
            ->assertNotFound();
    }

    public function test_demo_returns_labeled_sample_without_saving(): void
    {
        config(['zoolens.demo_mode' => true]);
        $this->seed(AnimalSeeder::class);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/scan/demo', ['sample' => 'elephant'])
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('demo', true)
            ->assertJsonPath('detections.0.animal.common_name', 'Elephant')
            ->assertJsonPath('detections.0.is_new_discovery', false)
            ->assertJsonPath('detections.0.badge', null)
            ->assertJsonPath('progress.collected', 0);

        $this->assertSame(0, $user->detections()->count());
    }

    public function test_unknown_demo_sample_is_rejected(): void
    {
        config(['zoolens.demo_mode' => true]);
        $this->seed(AnimalSeeder::class);

        $this->actingAs(User::factory()->create())
            ->postJson('/scan/demo', ['sample' => 'dinosaur'])
            ->assertStatus(422);
    }

    public function test_upload_still_returns_503_when_ai_is_down_in_demo_mode(): void
    {
        config(['zoolens.demo_mode' => true]);
        Http::fake(['*' => Http::response([], 500)]);

        $this->actingAs(User::factory()->create())
            ->postJson('/scan', ['image' => UploadedFile::fake()->image('foto.jpg')])
            ->assertStatus(503)
            ->assertJsonPath('code', 'ai_unavailable')
            ->assertJsonPath('demo_available', true);
    }

    public function test_503_does_not_offer_demo_when_demo_mode_is_off(): void
    {
        config(['zoolens.demo_mode' => false]);
        Http::fake(['*' => Http::response([], 500)]);

        $this->actingAs(User::factory()->create())
            ->postJson('/scan', ['image' => UploadedFile::fake()->image('foto.jpg')])
            ->assertStatus(503)
            ->assertJsonPath('demo_available', false);
    }

    public function test_real_scan_is_marked_as_not_demo_and_is_saved(): void
    {
        $this->seed(AnimalSeeder::class);
        $user = User::factory()->create();
        Http::fake(['*' => Http::response([
            'image_width' => 1280,
            'image_height' => 960,
            'detections' => [
                ['class_id' => 3, 'class_name' => 'tiger', 'confidence' => 0.91, 'bbox' => [10, 20, 300, 400]],
            ],
        ])]);

        $this->actingAs($user)
            ->postJson('/scan', ['image' => UploadedFile::fake()->image('foto.jpg')])
            ->assertOk()
            ->assertJsonPath('demo', false);

        $this->assertGreaterThan(0, $user->detections()->count());
    }
}