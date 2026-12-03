<?php

namespace Tests\Feature;

use App\Models\Medication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MedicationTest extends TestCase
{
    use RefreshDatabase;

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Metformin',
            'dosage' => '500 mg',
            'units_per_dose' => '1',
            'stock_quantity' => '30',
            'stock_unit' => 'tablet',
            'notes' => 'Sesudah makan',
            'times' => ['20:00', '08:00'],
        ], $overrides);
    }

    private function createMedication(User $user, array $overrides = []): Medication
    {
        $data = $this->validData($overrides);
        $times = $data['times'];
        unset($data['times']);

        $medication = $user->medications()->create($data);

        foreach ($times as $time) {
            $medication->schedules()->create(['time' => $time]);
        }

        return $medication;
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('medications.index'))->assertRedirect(route('login'));
    }

    public function test_index_shows_empty_state(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('medications.index'))
            ->assertOk()
            ->assertSee('Belum ada obat');
    }

    public function test_create_form_renders(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('medications.create'))
            ->assertOk()
            ->assertSee('value="1"', false)
            ->assertSee('value="08:00"', false);
    }

    public function test_user_can_add_medication_with_schedules(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('medications.store'), $this->validData())
            ->assertRedirect(route('medications.index'));

        $medication = $user->medications()->first();

        $this->assertSame('Metformin', $medication->name);
        $this->assertSame(['08:00', '20:00'], $medication->schedules->pluck('time')->all());
    }

    public function test_index_shows_schedule_sorted_with_days_left(): void
    {
        $user = User::factory()->create();
        $this->createMedication($user);

        $this->actingAs($user)
            ->get(route('medications.index'))
            ->assertOk()
            ->assertSeeInOrder(['08:00', '20:00'])
            ->assertSee('2x sehari')
            ->assertSee('15 hari')
            ->assertSee('Stok aman')
            ->assertDontSee('Stok hampir habis');
    }

    public function test_days_left_uses_stock_divided_by_daily_usage(): void
    {
        $user = User::factory()->create();

        // 10 / (0,5 x 3) = 6,67, dibulatkan ke bawah.
        $medication = $this->createMedication($user, [
            'units_per_dose' => '0.5',
            'stock_quantity' => '10',
            'times' => ['07:00', '13:00', '19:00'],
        ]);

        $medication->load('schedules');

        $this->assertSame(1.5, $medication->dailyUsage());
        $this->assertSame(6, $medication->daysLeft());
        $this->assertTrue($medication->isLowStock());
    }

    public function test_low_stock_warning_appears_at_threshold_only(): void
    {
        $user = User::factory()->create();

        // 14 / 2 = tepat 7 hari.
        $this->createMedication($user, ['name' => 'Amlodipine', 'stock_quantity' => '14']);
        // 16 / 2 = 8 hari.
        $this->createMedication($user, ['name' => 'Vitamin D', 'stock_quantity' => '16']);

        $this->actingAs($user)
            ->get(route('medications.index'))
            ->assertSee('Stok hampir habis')
            ->assertSeeInOrder(['Amlodipine:', 'cukup untuk 7 hari lagi'])
            ->assertDontSee('Vitamin D:');
    }

    public function test_zero_stock_shows_warning(): void
    {
        $user = User::factory()->create();
        $this->createMedication($user, ['stock_quantity' => '0']);

        $this->actingAs($user)
            ->get(route('medications.index'))
            ->assertSee('stok tidak cukup untuk hari ini');
    }

    public function test_update_changes_times_and_keeps_unchanged_schedule_id(): void
    {
        $user = User::factory()->create();
        $medication = $this->createMedication($user);
        $keptId = $medication->schedules()->where('time', '08:00')->value('id');

        $this->actingAs($user)
            ->put(route('medications.update', $medication->id), $this->validData([
                'name' => 'Metformin XR',
                'times' => ['08:00', '12:30'],
            ]))
            ->assertRedirect(route('medications.index'));

        $medication->refresh();

        $this->assertSame('Metformin XR', $medication->name);
        $this->assertSame(['08:00', '12:30'], $medication->schedules->pluck('time')->all());
        $this->assertSame($keptId, $medication->schedules->first()->id);
    }

    public function test_edit_form_shows_existing_values(): void
    {
        $user = User::factory()->create();
        $medication = $this->createMedication($user, ['units_per_dose' => '1.5', 'stock_quantity' => '1000']);

        $this->actingAs($user)
            ->get(route('medications.edit', $medication->id))
            ->assertOk()
            ->assertSee('value="1.5"', false)
            ->assertSee('value="1000"', false)
            ->assertSee('value="20:00"', false);
    }

    public function test_restock_adds_to_stock(): void
    {
        $user = User::factory()->create();
        $medication = $this->createMedication($user, ['stock_quantity' => '5']);

        $this->actingAs($user)
            ->patch(route('medications.restock', $medication->id), ['amount' => '30'])
            ->assertRedirect(route('medications.index'));

        $this->assertEquals(35, $medication->fresh()->stock_quantity);
    }

    public function test_restock_rejects_non_positive_amount(): void
    {
        $user = User::factory()->create();
        $medication = $this->createMedication($user, ['stock_quantity' => '5']);

        $this->actingAs($user)
            ->patch(route('medications.restock', $medication->id), ['amount' => '-3'])
            ->assertSessionHasErrors('amount');

        $this->assertEquals(5, $medication->fresh()->stock_quantity);
    }

    public function test_delete_removes_medication_and_schedules(): void
    {
        $user = User::factory()->create();
        $medication = $this->createMedication($user);

        $this->actingAs($user)
            ->delete(route('medications.destroy', $medication->id))
            ->assertRedirect(route('medications.index'));

        $this->assertDatabaseCount('medications', 0);
        $this->assertDatabaseCount('medication_schedules', 0);
    }

    public function test_invalid_input_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('medications.store'), $this->validData([
                'name' => '',
                'stock_quantity' => '-1',
                'stock_unit' => 'galon',
            ]))
            ->assertSessionHasErrors(['name', 'stock_quantity', 'stock_unit']);

        $this->actingAs($user)
            ->post(route('medications.store'), $this->validData(['times' => []]))
            ->assertSessionHasErrors('times');

        $this->actingAs($user)
            ->post(route('medications.store'), $this->validData(['times' => ['08:00', '08:00']]))
            ->assertSessionHasErrors('times.0');

        $this->actingAs($user)
            ->post(route('medications.store'), $this->validData(['times' => ['25:00']]))
            ->assertSessionHasErrors('times.0');

        $this->assertDatabaseCount('medications', 0);
    }

    public function test_non_numeric_id_returns_not_found(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/medications/abc/edit')
            ->assertNotFound();
    }

    public function test_quantity_labels_use_indonesian_format(): void
    {
        $user = User::factory()->create();
        $medication = $this->createMedication($user, [
            'units_per_dose' => '2.5',
            'stock_quantity' => '1200',
        ]);

        $this->assertSame('2,5 tablet', $medication->fresh()->doseLabel());
        $this->assertSame('1.200 tablet', $medication->fresh()->stockLabel());
    }

    public function test_user_cannot_access_another_users_medication(): void
    {
        $owner = User::factory()->create();
        $medication = $this->createMedication($owner, ['stock_quantity' => '5']);
        $other = User::factory()->create();

        $this->actingAs($other)->get(route('medications.edit', $medication->id))->assertNotFound();
        $this->actingAs($other)->put(route('medications.update', $medication->id), $this->validData())->assertNotFound();
        $this->actingAs($other)->patch(route('medications.restock', $medication->id), ['amount' => '1'])->assertNotFound();
        $this->actingAs($other)->delete(route('medications.destroy', $medication->id))->assertNotFound();
        $this->actingAs($other)->get(route('medications.index'))->assertDontSee('Metformin');

        $this->assertEquals(5, $medication->fresh()->stock_quantity);
        $this->assertSame('Metformin', $medication->fresh()->name);
    }
}
