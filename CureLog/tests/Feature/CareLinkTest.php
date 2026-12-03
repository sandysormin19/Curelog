<?php

namespace Tests\Feature;

use App\Models\CareInvite;
use App\Models\DoseLog;
use App\Models\Medication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CareLinkTest extends TestCase
{
    use RefreshDatabase;

    private User $caregiver;

    private User $patient;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-11-09 06:00:00'));

        $this->caregiver = User::factory()->create(['name' => 'Anak Budi']);
        $this->patient = User::factory()->create(['name' => 'Ibu Siti']);
    }

    private function link(): void
    {
        $this->caregiver->patients()->attach($this->patient->id);
    }

    private function inviteCode(User $patient): string
    {
        $this->actingAs($patient)->post(route('care.invite.store'))->assertSessionHas('success');

        return $patient->careInvite()->first()->code;
    }

    private function createMedication(User $owner, array $times = ['08:00']): Medication
    {
        $medication = $owner->medications()->create([
            'name' => 'Metformin',
            'dosage' => '500 mg',
            'units_per_dose' => 1,
            'stock_quantity' => 10,
            'stock_unit' => 'tablet',
        ]);

        foreach ($times as $time) {
            $medication->schedules()->create(['time' => $time]);
        }

        return $medication;
    }

    private function medicationData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Amlodipine',
            'dosage' => '5 mg',
            'units_per_dose' => '1',
            'stock_quantity' => '30',
            'stock_unit' => 'tablet',
            'times' => ['08:00'],
        ], $overrides);
    }

    private function enterCareMode(): void
    {
        $this->actingAs($this->caregiver)
            ->post(route('care.manage', $this->patient->id))
            ->assertRedirect(route('medications.index'));
    }

    public function test_patient_can_create_invite_valid_for_a_day_and_regenerate_replaces_it(): void
    {
        $first = $this->inviteCode($this->patient);
        $this->assertSame(8, strlen($first));
        $this->assertTrue($this->patient->careInvite()->first()->expires_at->equalTo(now()->addHours(24)));

        $second = $this->inviteCode($this->patient);

        $this->assertNotSame($first, $second);
        $this->assertDatabaseCount('care_invites', 1);
    }

    public function test_code_page_shows_code_only_to_its_owner(): void
    {
        $code = $this->inviteCode($this->patient);
        $display = implode('-', str_split($code, 4));

        $this->actingAs($this->patient)->get(route('care.index'))->assertOk()->assertSee($display);
        $this->actingAs($this->caregiver)->get(route('care.index'))->assertOk()->assertDontSee($display);
    }

    public function test_caregiver_can_link_using_code_in_any_format_and_code_is_single_use(): void
    {
        $code = $this->inviteCode($this->patient);
        $typed = ' '.strtolower(substr($code, 0, 4)).'-'.strtolower(substr($code, 4)).' ';

        $this->actingAs($this->caregiver)
            ->post(route('care.redeem'), ['code' => $typed])
            ->assertRedirect(route('care.index'))
            ->assertSessionHas('success');

        $this->assertTrue($this->caregiver->patients->contains($this->patient));
        $this->assertTrue($this->patient->caregivers->contains($this->caregiver));
        $this->assertDatabaseCount('care_invites', 0);

        $third = User::factory()->create();
        $this->actingAs($third)
            ->post(route('care.redeem'), ['code' => $code])
            ->assertSessionHasErrors('code');

        $this->assertCount(0, $third->patients);
    }

    public function test_expired_or_unknown_code_is_rejected_with_same_message(): void
    {
        $code = $this->inviteCode($this->patient);
        $this->travel(24)->hours();

        $expired = $this->actingAs($this->caregiver)->post(route('care.redeem'), ['code' => $code]);
        $expired->assertSessionHasErrors(['code' => 'Kode tidak valid atau sudah kedaluwarsa.']);

        $unknown = $this->actingAs($this->caregiver)->post(route('care.redeem'), ['code' => 'ZZZZZZZZ']);
        $unknown->assertSessionHasErrors(['code' => 'Kode tidak valid atau sudah kedaluwarsa.']);

        $this->assertCount(0, $this->caregiver->patients);
    }

    public function test_user_cannot_link_to_themselves(): void
    {
        $code = $this->inviteCode($this->patient);

        $this->actingAs($this->patient)
            ->post(route('care.redeem'), ['code' => $code])
            ->assertSessionHasErrors('code');

        $this->assertDatabaseCount('care_links', 0);
    }

    public function test_relinking_does_not_duplicate(): void
    {
        $this->link();
        $code = $this->inviteCode($this->patient);

        $this->actingAs($this->caregiver)->post(route('care.redeem'), ['code' => $code])->assertSessionHas('success');

        $this->assertDatabaseCount('care_links', 1);
    }

    public function test_cancelled_invite_cannot_be_used(): void
    {
        $code = $this->inviteCode($this->patient);

        $this->actingAs($this->patient)->delete(route('care.invite.destroy'));

        $this->actingAs($this->caregiver)
            ->post(route('care.redeem'), ['code' => $code])
            ->assertSessionHasErrors('code');
    }

    public function test_redeem_is_rate_limited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->actingAs($this->caregiver)->post(route('care.redeem'), ['code' => 'WRONG'.$i])->assertRedirect();
        }

        $this->actingAs($this->caregiver)->post(route('care.redeem'), ['code' => 'WRONG'])->assertStatus(429);
    }

    public function test_dashboard_shows_patient_doses_and_stats(): void
    {
        $this->link();
        $this->createMedication($this->patient, ['08:00', '20:00']);
        $this->travelTo(Carbon::parse('2026-11-10 12:00:00'));

        $this->actingAs($this->caregiver)->get(route('care.index'))
            ->assertOk()
            ->assertSee('Ibu Siti')
            ->assertSee('Metformin')
            ->assertSee('0/2')
            ->assertSee('Terlewat')
            ->assertSee('Terjadwal');
    }

    public function test_care_mode_shows_banner_and_patient_medications_only(): void
    {
        $this->link();
        $this->createMedication($this->patient);
        $own = $this->createMedication($this->caregiver);
        $own->update(['name' => 'Vitamin Anak']);

        $this->enterCareMode();

        $this->get(route('medications.index'))
            ->assertOk()
            ->assertSee('Anda sedang mengelola obat milik')
            ->assertSee('Obat Ibu Siti')
            ->assertSee('Metformin')
            ->assertDontSee('Vitamin Anak');

        $this->post(route('care.exit'))->assertRedirect(route('care.index'));

        $this->get(route('medications.index'))
            ->assertSee('Vitamin Anak')
            ->assertDontSee('Anda sedang mengelola obat milik');
    }

    public function test_caregiver_can_add_medication_for_patient(): void
    {
        $this->link();
        $this->enterCareMode();

        $this->post(route('medications.store'), $this->medicationData())
            ->assertRedirect(route('medications.index'));

        $this->assertSame(1, $this->patient->medications()->count());
        $this->assertSame(0, $this->caregiver->medications()->count());
    }

    public function test_caregiver_confirmation_reduces_patient_stock_and_records_who(): void
    {
        $this->link();
        $medication = $this->createMedication($this->patient);
        $this->travelTo(Carbon::parse('2026-11-10 08:30:00'));
        $this->enterCareMode();

        $this->post(route('doses.take', $medication->schedules()->first()->id), ['date' => '2026-11-10'])
            ->assertSessionHas('success');

        $this->assertEquals(9, $medication->fresh()->stock_quantity);
        $log = $medication->doseLogs()->where('status', DoseLog::TAKEN)->first();
        $this->assertSame($this->caregiver->id, $log->confirmed_by);

        $this->get(route('medications.index'))->assertSeeInOrder(['dikonfirmasi', 'Anak Budi']);
        $this->get(route('doses.history'))->assertSeeInOrder(['dikonfirmasi', 'Anak Budi']);
    }

    public function test_patient_own_confirmation_does_not_show_confirmed_by(): void
    {
        $medication = $this->createMedication($this->patient);
        $this->travelTo(Carbon::parse('2026-11-10 08:30:00'));

        $this->actingAs($this->patient)
            ->post(route('doses.take', $medication->schedules()->first()->id), ['date' => '2026-11-10']);

        $this->assertSame($this->patient->id, $medication->doseLogs()->where('status', DoseLog::TAKEN)->first()->confirmed_by);
        $this->get(route('medications.index'))->assertDontSee('dikonfirmasi');
    }

    public function test_caregiver_can_edit_patient_health_profile(): void
    {
        $this->link();

        $this->actingAs($this->caregiver)->get(route('care.health.edit', $this->patient->id))
            ->assertOk()
            ->assertSee('Profil Kesehatan Ibu Siti');

        $this->put(route('care.health.update', $this->patient->id), [
            'birth_date' => '1958-03-12',
            'gender' => 'female',
            'conditions' => 'Hipertensi',
        ])->assertSessionHasNoErrors();

        $this->assertSame('Hipertensi', $this->patient->healthProfile()->first()->conditions);
        $this->assertNull($this->caregiver->healthProfile()->first());

        $this->get(route('care.index'))->assertSee('Hipertensi');
    }

    public function test_unlinked_user_cannot_access_patient(): void
    {
        $medication = $this->createMedication($this->patient);
        $health = ['birth_date' => '1958-03-12', 'gender' => 'female'];

        $this->actingAs($this->caregiver);

        $this->post(route('care.manage', $this->patient->id))->assertNotFound();
        $this->get(route('care.health.edit', $this->patient->id))->assertNotFound();
        $this->put(route('care.health.update', $this->patient->id), $health)->assertNotFound();
        $this->delete(route('care.patients.destroy', $this->patient->id))->assertNotFound();
        $this->delete(route('care.caregivers.destroy', $this->patient->id))->assertNotFound();
        $this->get(route('medications.edit', $medication->id))->assertNotFound();

        $this->assertNull($this->patient->healthProfile()->first());
    }

    public function test_forged_session_for_unlinked_patient_falls_back_to_own_account(): void
    {
        $this->createMedication($this->patient);

        $this->actingAs($this->caregiver)
            ->withSession(['care_patient_id' => $this->patient->id])
            ->get(route('medications.index'))
            ->assertOk()
            ->assertDontSee('Metformin')
            ->assertDontSee('Anda sedang mengelola obat milik')
            ->assertSessionMissing('care_patient_id');
    }

    public function test_patient_revoking_stops_access_immediately_during_care_mode(): void
    {
        $this->link();
        $medication = $this->createMedication($this->patient);
        $this->enterCareMode();
        $this->get(route('medications.edit', $medication->id))->assertOk();

        $this->patient->caregivers()->detach($this->caregiver->id);

        $this->get(route('medications.edit', $medication->id))->assertNotFound();
        $this->delete(route('medications.destroy', $medication->id))->assertNotFound();
        $this->assertNotNull($medication->fresh());
        $this->get(route('medications.index'))->assertOk()->assertDontSee('Metformin');
    }

    public function test_patient_can_revoke_caregiver_and_caregiver_can_unlink(): void
    {
        $this->link();

        $this->actingAs($this->patient)->get(route('care.index'))->assertSee('Anak Budi');
        $this->actingAs($this->patient)
            ->delete(route('care.caregivers.destroy', $this->caregiver->id))
            ->assertSessionHas('success');
        $this->assertDatabaseCount('care_links', 0);

        $this->link();

        $this->actingAs($this->caregiver)
            ->delete(route('care.patients.destroy', $this->patient->id))
            ->assertSessionHas('success');
        $this->assertDatabaseCount('care_links', 0);
    }

    public function test_deleting_account_removes_links_and_invite(): void
    {
        $this->link();
        $this->inviteCode($this->patient);

        $this->patient->delete();

        $this->assertDatabaseCount('care_links', 0);
        $this->assertDatabaseCount('care_invites', 0);
    }

    public function test_guest_is_redirected(): void
    {
        $this->get(route('care.index'))->assertRedirect(route('login'));
        $this->post(route('care.redeem'), ['code' => 'ABCDEFGH'])->assertRedirect(route('login'));
    }
}
