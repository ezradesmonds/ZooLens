<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AnimalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class UnknownClassTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_class_id_5_is_ignored(): void
    {
        $this->seed(AnimalSeeder::class);
        $user = User::factory()->create();

        Http::fake(['*' => Http::response([
            'image_width' => 1280,
            'image_height' => 960,
            'detections' => [
                ['class_id' => 5, 'class_name' => 'unknown', 'confidence' => 0.9, 'bbox' => [10, 20, 300, 400]],
            ],
        ])]);

        $this->actingAs($user)
            ->postJson('/scan', ['image' => UploadedFile::fake()->image('foto.jpg')])
            ->assertStatus(422)
            ->assertJsonPath('code', 'no_animal_detected');

        $this->assertSame(0, $user->detections()->count());
    }

    public function test_unknown_class_is_skipped_but_known_animal_is_kept(): void
    {
        $this->seed(AnimalSeeder::class);
        $user = User::factory()->create();

        Http::fake(['*' => Http::response([
            'image_width' => 1280,
            'image_height' => 960,
            'detections' => [
                ['class_id' => 5, 'class_name' => 'unknown', 'confidence' => 0.9, 'bbox' => [10, 20, 300, 400]],
                ['class_id' => 3, 'class_name' => 'tiger', 'confidence' => 0.91, 'bbox' => [50, 60, 500, 600]],
            ],
        ])]);

        $this->actingAs($user)
            ->postJson('/scan', ['image' => UploadedFile::fake()->image('foto.jpg')])
            ->assertOk()
            ->assertJsonCount(1, 'detections')
            ->assertJsonPath('detections.0.class_id', 3);
    }
}