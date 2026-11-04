<?php

namespace Tests\Feature;

use App\Models\DoseLog;
use App\Models\Medication;
use App\Models\User;
use App\Services\AdherenceReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AdherenceTest extends TestCase
{
    use RefreshDatabase;

    private User $patient;

    protected function setUp(): void
    {
        parent::setUp();

        // Rabu, 11 November 2026 pukul 12.00.
        $this->travelTo(Carbon::parse('2026-11-11 12:00:00'));
        $this->patient = User::factory()->create(['name' => 'Ibu Siti']);
    }

    /**
     * Jadwal dibuat tepat sebelum log agar markMissed tidak menambah catatan lain.
     */
    private function medication(string $name = 'Metformin'): Medication
    {
        return $this->patient->medications()->create([
            'name' => $name,
            'dosage' => '500 mg',
            'units_per_dose' => 1,
            'stock_quantity' => 100,
            'stock_unit' => 'tablet',
        ]);
    }

    private function log(Medication $medication, string $at, string $status, ?string $takenAt = null): void
    {
        $medication->doseLogs()->create([
            'scheduled_at' => Carbon::parse($at),
            'status' => $status,
            'taken_at' => $status === DoseLog::TAKEN ? Carbon::parse($takenAt ?? $at) : null,
        ]);
    }

    private function report(): array
    {
        return app(AdherenceReport::class)->for($this->patient);
    }

    public function test_percent_counts_only_taken_and_missed(): void
    {
        $medication = $this->medication();
        $this->log($medication, '2026-11-10 08:00', DoseLog::TAKEN);
        $this->log($medication, '2026-11-10 20:00', DoseLog::TAKEN);
        $this->log($medication, '2026-11-11 08:00', DoseLog::MISSED);
        $this->log($medication, '2026-11-11 11:30', DoseLog::SNOOZED);

        $report = $this->report();

        $this->assertSame(2, $report['taken']);
        $this->assertSame(1, $report['missed']);
        $this->assertSame(3, $report['total']);
        $this->assertSame(67, $report['percent']);
    }

    public function test_upcoming_dose_today_does_not_lower_percent(): void
    {
        $medication = $this->medication();
        $medication->schedules()->create(['time' => '20:00']);
        $this->log($medication, '2026-11-11 08:00', DoseLog::TAKEN);

        $this->assertSame(100, $this->report()['percent']);
    }

    public function test_empty_report_has_null_percent_not_zero(): void
    {
        $report = $this->report();

        $this->assertSame(0, $report['total']);
        $this->assertNull($report['percent']);
        $this->assertCount(7, $report['days']);
        $this->assertNull($report['days'][0]['percent']);
    }

    public function test_window_is_today_and_previous_six_days_only(): void
    {
        $medication = $this->medication();
        $this->log($medication, '2026-11-04 23:59', DoseLog::MISSED);
        $this->log($medication, '2026-11-05 00:00', DoseLog::TAKEN);

        $report = $this->report();

        $this->assertSame(1, $report['total']);
        $this->assertSame('05/11', $report['days'][0]['date']);
        $this->assertSame('11/11', $report['days'][6]['date']);
        $this->assertSame('Kam', $report['days'][0]['dayName']);
        $this->assertSame('Rab', $report['days'][6]['dayName']);
    }

    public function test_daily_values_are_grouped_correctly(): void
    {
        $medication = $this->medication();
        $this->log($medication, '2026-11-09 08:00', DoseLog::TAKEN);
        $this->log($medication, '2026-11-09 20:00', DoseLog::MISSED);

        $day = collect($this->report()['days'])->firstWhere('date', '09/11');

        $this->assertSame(1, $day['taken']);
        $this->assertSame(1, $day['missed']);
        $this->assertSame(50, $day['percent']);
    }

    public function test_only_lowest_and_latest_days_are_labeled(): void
    {
        $medication = $this->medication();
        $this->log($medication, '2026-11-08 08:00', DoseLog::TAKEN);
        $this->log($medication, '2026-11-09 08:00', DoseLog::MISSED);
        $this->log($medication, '2026-11-10 08:00', DoseLog::TAKEN);
        $this->log($medication, '2026-11-11 08:00', DoseLog::TAKEN);

        $labeled = collect($this->report()['days'])->where('labeled', true)->pluck('date')->all();

        $this->assertSame(['09/11', '11/11'], $labeled);
    }

    public function test_zero_percent_day_is_distinct_from_day_without_data(): void
    {
        $medication = $this->medication();
        $this->log($medication, '2026-11-09 08:00', DoseLog::MISSED);

        $days = collect($this->report()['days']);

        $this->assertSame(0, $days->firstWhere('date', '09/11')['percent']);
        $this->assertNull($days->firstWhere('date', '10/11')['percent']);
    }

    public function test_late_counts_only_doses_taken_after_deadline(): void
    {
        $medication = $this->medication();
        $this->log($medication, '2026-11-10 08:00', DoseLog::TAKEN, '2026-11-10 09:59');
        $this->log($medication, '2026-11-10 12:00', DoseLog::TAKEN, '2026-11-10 14:00');
        $this->log($medication, '2026-11-10 16:00', DoseLog::TAKEN, '2026-11-10 18:01');
        $this->log($medication, '2026-11-10 20:00', DoseLog::MISSED);

        $report = $this->report();

        $this->assertSame(1, $report['late']);
        $this->assertSame(3, $report['taken']);
    }

    public function test_medications_are_sorted_from_lowest_percent(): void
    {
        $good = $this->medication('Amlodipine');
        $bad = $this->medication('Metformin');
        $this->log($good, '2026-11-10 08:00', DoseLog::TAKEN);
        $this->log($bad, '2026-11-10 08:00', DoseLog::MISSED);
        $this->log($bad, '2026-11-10 20:00', DoseLog::TAKEN);

        $medications = $this->report()['medications'];

        $this->assertSame('Metformin', $medications[0]['name']);
        $this->assertSame(50, $medications[0]['percent']);
        $this->assertSame('Amlodipine', $medications[1]['name']);
    }

    public function test_missed_doses_are_recorded_before_counting(): void
    {
        $this->travelTo(Carbon::parse('2026-11-10 06:00:00'));
        $this->medication()->schedules()->create(['time' => '08:00']);
        $this->travelTo(Carbon::parse('2026-11-11 12:00:00'));

        $report = $this->report();

        $this->assertSame(2, $report['missed']);
        $this->assertSame(0, $report['percent']);
    }

    public function test_page_shows_summary_chart_and_table(): void
    {
        $medication = $this->medication();
        $this->log($medication, '2026-11-10 08:00', DoseLog::TAKEN);
        $this->log($medication, '2026-11-10 20:00', DoseLog::TAKEN);
        $this->log($medication, '2026-11-11 08:00', DoseLog::TAKEN);
        $this->log($medication, '2026-11-09 08:00', DoseLog::MISSED);

        $this->actingAs($this->patient)->get(route('adherence.index'))
            ->assertOk()
            ->assertSee('Kepatuhan Saya')
            ->assertSee('75%')
            ->assertSee('Lihat sebagai tabel');

        $response = $this->get(route('adherence.index'));
        $response->assertSee('height: 100%', false);
        $response->assertSee('height: 0%', false);
        $response->assertSee('Sen 09/11: 0%, 0 diminum, 1 terlewat', false);
        $response->assertSee('3/4 dosis');
    }

    public function test_page_shows_empty_state(): void
    {
        $this->actingAs($this->patient)->get(route('adherence.index'))
            ->assertOk()
            ->assertSee('Belum ada data kepatuhan')
            ->assertDontSee('adherence-plot');
    }

    public function test_caregiver_can_view_linked_patient(): void
    {
        $caregiver = User::factory()->create();
        $caregiver->patients()->attach($this->patient->id);
        $this->log($this->medication(), '2026-11-10 08:00', DoseLog::TAKEN);

        $this->actingAs($caregiver)->get(route('care.adherence', $this->patient->id))
            ->assertOk()
            ->assertSee('Kepatuhan Ibu Siti')
            ->assertSee('100%');

        $this->get(route('care.index'))
            ->assertOk()
            ->assertSee('Kepatuhan 7 hari')
            ->assertSee('100%')
            ->assertSee(route('care.adherence', $this->patient->id));
    }

    public function test_care_card_shows_dash_when_no_data(): void
    {
        $caregiver = User::factory()->create();
        $caregiver->patients()->attach($this->patient->id);

        $this->actingAs($caregiver)->get(route('care.index'))
            ->assertOk()
            ->assertDontSee('0%');
    }

    public function test_care_mode_shows_patient_adherence_on_own_route(): void
    {
        $caregiver = User::factory()->create();
        $caregiver->patients()->attach($this->patient->id);
        $this->log($this->medication(), '2026-11-10 08:00', DoseLog::MISSED);

        $this->actingAs($caregiver)->post(route('care.manage', $this->patient->id));

        $this->get(route('adherence.index'))
            ->assertOk()
            ->assertSee('Kepatuhan Ibu Siti')
            ->assertSee('0%');
    }

    public function test_unlinked_user_cannot_view_patient(): void
    {
        $stranger = User::factory()->create();
        $this->log($this->medication(), '2026-11-10 08:00', DoseLog::TAKEN);

        $this->actingAs($stranger)->get(route('care.adherence', $this->patient->id))->assertNotFound();

        $this->get(route('adherence.index'))
            ->assertOk()
            ->assertSee('Belum ada data kepatuhan');
    }

    public function test_guest_is_redirected(): void
    {
        $this->get(route('adherence.index'))->assertRedirect(route('login'));
        $this->get(route('care.adherence', $this->patient->id))->assertRedirect(route('login'));
    }
}
