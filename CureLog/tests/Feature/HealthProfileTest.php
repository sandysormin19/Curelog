<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HealthProfileTest extends TestCase
{
    use RefreshDatabase;

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'birth_date' => '1960-05-20',
            'gender' => 'female',
            'height_cm' => '155.5',
            'weight_kg' => '60',
            'conditions' => 'Hipertensi, diabetes tipe 2',
        ], $overrides);
    }

    public function test_guest_cannot_update_health_profile(): void
    {
        $this->put(route('profile.health'), $this->validData())
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('health_profiles', 0);
    }

    public function test_user_can_create_then_update_a_single_health_profile(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('profile.health'), $this->validData())
            ->assertSessionHasNoErrors();

        $this->actingAs($user)
            ->put(route('profile.health'), $this->validData(['weight_kg' => '58']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('health_profiles', 1);
        $this->assertEquals(58, $user->healthProfile()->first()->weight_kg);
    }

    public function test_profile_page_shows_saved_health_data_and_age(): void
    {
        $user = User::factory()->create();
        $birthDate = now()->subYears(66)->subDays(2);

        $user->healthProfile()->create($this->validData([
            'birth_date' => $birthDate->format('Y-m-d'),
        ]));

        $this->actingAs($user)
            ->get(route('profile'))
            ->assertOk()
            ->assertSee('66 tahun')
            ->assertSee('Hipertensi, diabetes tipe 2')
            ->assertSee('value="155.5"', false);
    }

    public function test_profile_page_renders_without_optional_measurements(): void
    {
        $user = User::factory()->create();

        $user->healthProfile()->create($this->validData([
            'height_cm' => null,
            'weight_kg' => null,
        ]));

        $this->actingAs($user)
            ->get(route('profile'))
            ->assertOk()
            ->assertSee('id="height_cm"', false);
    }

    public function test_invalid_health_data_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('profile.health'), $this->validData([
                'birth_date' => now()->addDay()->format('Y-m-d'),
                'gender' => 'x',
                'height_cm' => '10',
            ]))
            ->assertSessionHasErrors(['birth_date', 'gender', 'height_cm']);

        $this->assertDatabaseCount('health_profiles', 0);
    }

    public function test_deleting_user_removes_health_profile(): void
    {
        $user = User::factory()->create();
        $user->healthProfile()->create($this->validData());

        $user->delete();

        $this->assertDatabaseCount('health_profiles', 0);
    }
}
