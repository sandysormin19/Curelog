<?php

namespace Tests\Feature;

use App\Models\DoseLog;
use App\Models\Medication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DoseConfirmationTest extends TestCase
{
    use RefreshDatabase;

    private const TODAY = '2026-11-10';

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        // Jadwal dibuat kemarin supaya dosis hari ini sudah berlaku.
        $this->travelTo(Carbon::parse('2026-11-09 06:00:00'));
        $this->user = User::factory()->create();
    }

    private function createMedication(array $times = ['08:00'], array $overrides = []): Medication
    {
        $medication = $this->user->medications()->create(array_merge([
            'name' => 'Metformin',
            'dosage' => '500 mg',
            'units_per_dose' => 1,
            'stock_quantity' => 10,
            'stock_unit' => 'tablet',
        ], $overrides));

        foreach ($times as $time) {
            $medication->schedules()->create(['time' => $time]);
        }

        return $medication;
    }

    private function at(string $time): void
    {
        $this->travelTo(Carbon::parse(self::TODAY.' '.$time));
    }

    private function postTake(Medication $medication, ?User $as = null)
    {
        return $this->actingAs($as ?? $this->user)->post(
            route('doses.take', $medication->schedules()->first()->id),
            ['date' => now()->format('Y-m-d')]
        );
    }

    public function test_taking_a_dose_reduces_stock_and_records_time(): void
    {
        $medication = $this->createMedication(['08:00'], ['units_per_dose' => 1.5]);
        $this->at('08:10:00');

        $this->postTake($medication)
            ->assertRedirect(route('medications.index'))
            ->assertSessionHas('success');

        $this->assertEquals(8.5, $medication->fresh()->stock_quantity);

        $log = $medication->doseLogs()->first();
        $this->assertSame(DoseLog::TAKEN, $log->status);
        $this->assertSame('2026-11-10 08:00', $log->scheduled_at->format('Y-m-d H:i'));
        $this->assertSame('08:10', $log->taken_at->format('H:i'));
    }

    public function test_confirming_twice_only_reduces_stock_once(): void
    {
        $medication = $this->createMedication();
        $this->at('08:10:00');

        $this->postTake($medication);
        $this->postTake($medication);

        $this->assertEquals(9, $medication->fresh()->stock_quantity);
        $this->assertSame(1, $medication->doseLogs()->count());
    }

    public function test_each_schedule_is_tracked_separately(): void
    {
        $medication = $this->createMedication(['08:00', '20:00']);
        $this->at('20:05:00');

        foreach ($medication->schedules as $schedule) {
            $this->actingAs($this->user)->post(route('doses.take', $schedule->id), ['date' => self::TODAY]);
        }

        $this->assertEquals(8, $medication->fresh()->stock_quantity);
        $this->assertSame(2, $medication->doseLogs()->where('status', DoseLog::TAKEN)->count());
    }

    public function test_stock_never_goes_negative_and_undo_restores_actual_amount(): void
    {
        $medication = $this->createMedication(['08:00'], ['units_per_dose' => 2, 'stock_quantity' => 0.5]);
        $this->at('08:10:00');

        $this->postTake($medication)->assertSessionHas('success', fn ($message) => str_contains($message, 'Stok tercatat habis'));

        $this->assertEquals(0, $medication->fresh()->stock_quantity);

        $this->actingAs($this->user)->delete(
            route('doses.undo', $medication->schedules()->first()->id),
            ['date' => self::TODAY]
        );

        $this->assertEquals(0.5, $medication->fresh()->stock_quantity);
        $this->assertSame(0, $medication->doseLogs()->count());
    }

    public function test_snooze_does_not_reduce_stock_and_shows_until_time(): void
    {
        $medication = $this->createMedication();
        $this->at('08:10:00');

        $this->actingAs($this->user)
            ->post(route('doses.snooze', $medication->schedules()->first()->id), ['date' => self::TODAY])
            ->assertSessionHas('success');

        $this->assertEquals(10, $medication->fresh()->stock_quantity);

        $this->get(route('medications.index'))->assertSee('Ditunda sampai 08:40');

        // Setelah waktu tunda habis, dosis kembali menunggu konfirmasi.
        $this->at('08:45:00');
        $this->get(route('medications.index'))->assertSee('Saatnya minum');
    }

    public function test_snooze_is_rejected_before_schedule_and_after_deadline(): void
    {
        $medication = $this->createMedication();
        $scheduleId = $medication->schedules()->first()->id;

        $this->at('07:00:00');
        $this->actingAs($this->user)
            ->post(route('doses.snooze', $scheduleId), ['date' => self::TODAY])
            ->assertSessionHasErrors('dose');

        $this->at('10:00:00');
        $this->actingAs($this->user)
            ->post(route('doses.snooze', $scheduleId), ['date' => self::TODAY])
            ->assertSessionHasErrors('dose');

        $this->assertSame(0, $medication->doseLogs()->count());
    }

    public function test_repeated_snooze_cannot_postpone_missed_deadline(): void
    {
        $medication = $this->createMedication();
        $scheduleId = $medication->schedules()->first()->id;

        foreach (['08:10:00', '08:45:00', '09:20:00', '09:55:00'] as $time) {
            $this->at($time);
            $this->actingAs($this->user)->post(route('doses.snooze', $scheduleId), ['date' => self::TODAY]);
        }

        $this->at('10:00:00');

        $this->actingAs($this->user)->get(route('medications.index'))->assertSee('Terlewat');

        $log = $medication->doseLogs()->first();
        $this->assertSame(DoseLog::MISSED, $log->status);
        $this->assertNull($log->snoozed_until);
    }

    public function test_status_changes_over_time_and_marks_missed_after_deadline(): void
    {
        $medication = $this->createMedication();

        $this->at('07:00:00');
        $this->actingAs($this->user)->get(route('medications.index'))->assertSee('Terjadwal');

        $this->at('09:59:00');
        $this->get(route('medications.index'))->assertSee('Saatnya minum');
        $this->assertSame(0, $medication->doseLogs()->where('scheduled_at', '>=', self::TODAY)->count());

        $this->at('10:00:00');
        $this->get(route('medications.index'))->assertSee('Terlewat');
        $this->assertSame(1, $medication->doseLogs()->where('status', DoseLog::MISSED)->where('scheduled_at', '>=', self::TODAY)->count());
    }

    public function test_missed_dose_can_still_be_confirmed_late_today(): void
    {
        $medication = $this->createMedication();
        $this->at('12:00:00');

        $this->actingAs($this->user)->get(route('medications.index'))->assertSee('Terlewat');

        $this->postTake($medication);

        $this->assertEquals(9, $medication->fresh()->stock_quantity);
        $this->actingAs($this->user)->get(route('medications.index'))->assertSee('Sudah diminum pukul 12:00');
        $this->assertSame(1, $medication->doseLogs()->where('scheduled_at', '>=', self::TODAY)->count());
    }

    public function test_undoing_after_deadline_returns_dose_to_missed(): void
    {
        $medication = $this->createMedication();
        $this->at('12:00:00');

        $this->postTake($medication);

        $this->actingAs($this->user)->delete(
            route('doses.undo', $medication->schedules()->first()->id),
            ['date' => self::TODAY]
        );

        $this->assertEquals(10, $medication->fresh()->stock_quantity);
        $this->get(route('medications.index'))->assertSee('Terlewat');
    }

    public function test_times_before_medication_was_added_are_not_marked_missed(): void
    {
        $this->at('10:30:00');
        $medication = $this->createMedication(['08:00', '20:00']);

        $this->at('11:00:00');
        $this->actingAs($this->user)->get(route('medications.index'))
            ->assertOk()
            ->assertDontSee('Terlewat');

        $this->assertSame(0, $medication->doseLogs()->count());

        $earlyId = $medication->schedules()->where('time', '08:00')->value('id');
        $this->actingAs($this->user)
            ->post(route('doses.take', $earlyId), ['date' => self::TODAY])
            ->assertNotFound();

        $this->assertEquals(10, $medication->fresh()->stock_quantity);
    }

    public function test_medication_added_after_all_times_shows_empty_message(): void
    {
        $this->at('21:00:00');
        $this->createMedication(['08:00']);

        $this->actingAs($this->user)->get(route('medications.index'))
            ->assertOk()
            ->assertSee('Tidak ada dosis lagi hari ini');
    }

    public function test_previous_days_are_marked_missed_when_page_is_opened_later(): void
    {
        $medication = $this->createMedication();

        // 09/11 08:00 sudah berlaku, lalu pengguna baru membuka lagi pada 12/11 pagi.
        $this->travelTo(Carbon::parse('2026-11-12 07:00:00'));

        $this->actingAs($this->user)->get(route('medications.index'))->assertOk();

        $this->assertSame(3, $medication->doseLogs()->where('status', DoseLog::MISSED)->count());
    }

    public function test_opening_page_repeatedly_does_not_duplicate_missed_logs(): void
    {
        $medication = $this->createMedication();
        $this->at('12:00:00');

        $this->actingAs($this->user)->get(route('medications.index'));
        $this->get(route('medications.index'));

        $this->assertSame(2, $medication->doseLogs()->count());
    }

    public function test_stale_page_from_yesterday_is_rejected(): void
    {
        $medication = $this->createMedication();
        $this->at('08:10:00');

        $this->actingAs($this->user)
            ->post(route('doses.take', $medication->schedules()->first()->id), ['date' => '2026-11-09'])
            ->assertSessionHasErrors('date');

        $this->assertEquals(10, $medication->fresh()->stock_quantity);
        $this->assertSame(0, $medication->doseLogs()->where('status', DoseLog::TAKEN)->count());
    }

    public function test_user_cannot_touch_another_users_dose(): void
    {
        $medication = $this->createMedication();
        $scheduleId = $medication->schedules()->first()->id;
        $other = User::factory()->create();
        $this->at('08:10:00');

        $this->actingAs($other)->post(route('doses.take', $scheduleId), ['date' => self::TODAY])->assertNotFound();
        $this->actingAs($other)->post(route('doses.snooze', $scheduleId), ['date' => self::TODAY])->assertNotFound();
        $this->actingAs($other)->delete(route('doses.undo', $scheduleId), ['date' => self::TODAY])->assertNotFound();
        $this->actingAs($other)->get(route('doses.history'))->assertOk()->assertDontSee('Metformin');

        $this->assertEquals(10, $medication->fresh()->stock_quantity);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $medication = $this->createMedication();

        $this->post(route('doses.take', $medication->schedules()->first()->id), ['date' => self::TODAY])
            ->assertRedirect(route('login'));

        $this->get(route('doses.history'))->assertRedirect(route('login'));
    }

    public function test_history_shows_taken_and_missed_doses(): void
    {
        $medication = $this->createMedication(['08:00', '20:00']);
        $this->at('08:10:00');
        $this->actingAs($this->user)->post(
            route('doses.take', $medication->schedules()->where('time', '08:00')->value('id')),
            ['date' => self::TODAY]
        );

        $this->travelTo(Carbon::parse('2026-11-11 07:00:00'));

        $this->actingAs($this->user)->get(route('doses.history'))
            ->assertOk()
            ->assertSee('10/11/2026')
            ->assertSee('Sudah diminum pukul 08:10')
            ->assertSee('Terlewat')
            ->assertSee('Metformin');
    }

    public function test_deleting_medication_removes_its_logs(): void
    {
        $medication = $this->createMedication();
        $this->at('08:10:00');
        $this->postTake($medication);

        $this->actingAs($this->user)->delete(route('medications.destroy', $medication->id));

        $this->assertDatabaseCount('dose_logs', 0);
    }
}
