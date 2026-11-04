<?php

namespace Tests\Feature;

use App\Models\Medication;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PremiumTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-11-10 09:00:00'));
        $this->user = User::factory()->create(['name' => 'Budi Santoso']);
    }

    private function medicationData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Metformin',
            'dosage' => '500 mg',
            'units_per_dose' => '1',
            'stock_quantity' => '30',
            'stock_unit' => 'tablet',
            'times' => ['08:00'],
        ], $overrides);
    }

    private function createMedications(User $owner, int $count): void
    {
        for ($i = 1; $i <= $count; $i++) {
            $owner->medications()->create([
                'name' => 'Obat '.$i,
                'dosage' => '5 mg',
                'units_per_dose' => 1,
                'stock_quantity' => 100,
                'stock_unit' => 'tablet',
            ])->schedules()->create(['time' => '20:00']);
        }
    }

    private function makePremium(User $user): void
    {
        $user->forceFill(['premium_until' => now()->addDays(30)])->save();
    }

    public function test_guest_is_redirected(): void
    {
        $this->get(route('premium.index'))->assertRedirect(route('login'));
        $this->post(route('premium.subscribe'))->assertRedirect(route('login'));
    }

    public function test_page_is_labeled_as_simulation_and_asks_no_payment_data(): void
    {
        $this->actingAs($this->user)->get(route('premium.index'))
            ->assertOk()
            ->assertSee('Simulasi.')
            ->assertSee('Rp 29.000')
            ->assertSee('Langganan (Simulasi)')
            ->assertDontSee('name="card', false);
    }

    public function test_subscribe_activates_and_records_payment(): void
    {
        $this->actingAs($this->user)->post(route('premium.subscribe'))
            ->assertRedirect(route('premium.index'))
            ->assertSessionHas('success');

        $this->user->refresh();
        $this->assertTrue($this->user->isPremium());
        $this->assertSame('2026-12-10', $this->user->premium_until->format('Y-m-d'));

        $payment = Payment::first();
        $this->assertSame($this->user->id, $payment->user_id);
        $this->assertSame(29000, $payment->amount);

        $this->get(route('premium.index'))
            ->assertSee('Aktif sampai')
            ->assertSee('10/12/2026')
            ->assertSee('Perpanjang (Simulasi)')
            ->assertSee('Riwayat Simulasi Pembayaran');
    }

    public function test_double_click_is_charged_once(): void
    {
        $this->actingAs($this->user)->post(route('premium.subscribe'));
        $this->post(route('premium.subscribe'))->assertSessionHas('success', 'Pembayaran sudah tercatat.');

        $this->assertSame(1, Payment::count());
        $this->assertSame('2026-12-10', $this->user->fresh()->premium_until->format('Y-m-d'));
    }

    public function test_renewal_extends_from_current_end_date_and_expired_starts_today(): void
    {
        $this->actingAs($this->user)->post(route('premium.subscribe'));

        $this->travel(10)->days();
        $this->post(route('premium.subscribe'));
        $this->assertSame('2027-01-09', $this->user->fresh()->premium_until->format('Y-m-d'));

        $this->travelTo(Carbon::parse('2027-03-01 09:00:00'));
        $this->assertFalse($this->user->fresh()->isPremium());

        $this->post(route('premium.subscribe'));
        $this->assertSame('2027-03-31', $this->user->fresh()->premium_until->format('Y-m-d'));
    }

    public function test_price_and_premium_field_cannot_be_forged(): void
    {
        $this->actingAs($this->user)->post(route('premium.subscribe'), ['amount' => 1, 'price' => 1]);
        $this->assertSame(29000, Payment::first()->amount);

        $other = User::factory()->create();
        $this->actingAs($other)->put(route('profile.update'), [
            'name' => 'Biasa',
            'email' => $other->email,
            'premium_until' => '2099-01-01',
        ]);
        $this->assertNull($other->fresh()->premium_until);
    }

    public function test_price_is_configurable(): void
    {
        config(['curelog.premium.price' => 15000]);

        $this->actingAs($this->user)->get(route('premium.index'))->assertSee('Rp 15.000');
        $this->post(route('premium.subscribe'));

        $this->assertSame(15000, Payment::first()->amount);
    }

    public function test_free_plan_can_add_up_to_limit_then_is_blocked(): void
    {
        $this->createMedications($this->user, 2);

        $this->actingAs($this->user)->get(route('medications.create'))->assertOk();
        $this->post(route('medications.store'), $this->medicationData())->assertSessionHasNoErrors();
        $this->assertSame(3, $this->user->medications()->count());

        $this->get(route('medications.create'))
            ->assertRedirect(route('medications.index'))
            ->assertSessionHasErrors('plan');

        $this->post(route('medications.store'), $this->medicationData(['name' => 'Keempat']))
            ->assertRedirect(route('medications.index'))
            ->assertSessionHasErrors('plan');

        $this->assertSame(3, $this->user->medications()->count());
    }

    public function test_medication_page_shows_plan_usage(): void
    {
        $this->createMedications($this->user, 3);

        $this->actingAs($this->user)->get(route('medications.index'))
            ->assertSee('Paket gratis: 3 dari 3 obat.')
            ->assertSee('Batas tercapai');

        $this->makePremium($this->user);

        $this->get(route('medications.index'))->assertDontSee('Paket gratis');
    }

    public function test_premium_can_add_beyond_limit(): void
    {
        $this->makePremium($this->user);
        $this->createMedications($this->user, 3);

        $this->actingAs($this->user)
            ->post(route('medications.store'), $this->medicationData())
            ->assertSessionHasNoErrors();

        $this->assertSame(4, $this->user->medications()->count());
    }

    public function test_expired_premium_keeps_existing_data_and_reminders_but_blocks_additions(): void
    {
        $this->makePremium($this->user);
        $this->createMedications($this->user, 5);

        $this->travelTo(Carbon::parse('2027-01-15 20:00:00'));
        $this->assertFalse($this->user->fresh()->isPremium());

        $this->actingAs($this->user)
            ->post(route('medications.store'), $this->medicationData())
            ->assertSessionHasErrors('plan');
        $this->assertSame(5, $this->user->medications()->count());

        // Obat yang ada masih bisa diubah, dan dosisnya masih bisa dikonfirmasi.
        $medication = $this->user->medications()->first();
        $this->put(route('medications.update', $medication->id), $this->medicationData(['times' => ['20:00']]))
            ->assertSessionHasNoErrors();

        $this->patch(route('medications.restock', $medication->id), ['amount' => '10'])
            ->assertSessionHasNoErrors();

        $this->post(route('doses.take', $medication->schedules()->first()->id), ['date' => '2027-01-15'])
            ->assertSessionHasNoErrors();

        // Pengingat tetap terkirim untuk semua obat, tidak hanya tiga pertama.
        $this->artisan('reminders:send')->assertSuccessful();
        $this->assertSame(
            4,
            $this->user->notifications()->get()->where('data.title', 'Saatnya minum obat')->count()
        );
    }

    public function test_ending_premium_takes_effect_and_keeps_data(): void
    {
        $this->actingAs($this->user)->post(route('premium.subscribe'));
        $this->createMedications($this->user, 4);

        $this->delete(route('premium.end'))->assertSessionHas('success');

        $this->assertFalse($this->user->fresh()->isPremium());
        $this->assertSame(4, $this->user->medications()->count());
        $this->assertSame(1, Payment::count());
    }

    public function test_caregiver_premium_applies_to_linked_parent(): void
    {
        $parent = User::factory()->create();
        $this->createMedications($parent, 3);
        $this->user->patients()->attach($parent->id);

        $this->actingAs($parent)
            ->post(route('medications.store'), $this->medicationData())
            ->assertSessionHasErrors('plan');

        $this->makePremium($this->user);

        $this->post(route('medications.store'), $this->medicationData())->assertSessionHasNoErrors();
        $this->assertSame(4, $parent->medications()->count());

        $this->get(route('premium.index'))
            ->assertSee('Aktif lewat paket milik')
            ->assertSee('Budi Santoso')
            ->assertDontSee('Akhiri Premium');
    }

    public function test_parent_premium_does_not_apply_to_caregivers_own_medications(): void
    {
        $parent = User::factory()->create();
        $this->makePremium($parent);
        $this->user->patients()->attach($parent->id);
        $this->createMedications($this->user, 3);

        $this->actingAs($this->user)
            ->post(route('medications.store'), $this->medicationData())
            ->assertSessionHasErrors('plan');
    }

    public function test_care_mode_limit_uses_parent_not_caregiver(): void
    {
        $parent = User::factory()->create();
        $this->createMedications($parent, 3);
        $this->user->patients()->attach($parent->id);

        $this->actingAs($this->user)->post(route('care.manage', $parent->id));

        $this->post(route('medications.store'), $this->medicationData())->assertSessionHasErrors('plan');
        $this->assertSame(0, $this->user->medications()->count());
        $this->assertSame(3, $parent->medications()->count());
    }

    private function redeemCode(User $parent, User $caregiver)
    {
        $this->actingAs($parent)->post(route('care.invite.store'));
        $code = $parent->careInvite()->first()->code;

        return $this->actingAs($caregiver)->post(route('care.redeem'), ['code' => $code]);
    }

    public function test_second_caregiver_blocked_on_free_and_code_stays_valid(): void
    {
        $parent = User::factory()->create();
        $second = User::factory()->create();

        $this->redeemCode($parent, $this->user)->assertSessionHas('success');

        $this->redeemCode($parent, $second)->assertSessionHasErrors('plan');

        $this->assertSame(1, $parent->caregivers()->count());
        $this->assertSame(1, $parent->careInvite()->count());

        // Keluarga yang sudah terhubung tidak terkena batas saat memakai kode lagi.
        $this->redeemCode($parent, $this->user)->assertSessionHas('success');
        $this->assertSame(1, $parent->caregivers()->count());
    }

    public function test_second_caregiver_allowed_with_premium_on_either_side(): void
    {
        $parent = User::factory()->create();
        $second = User::factory()->create();
        $third = User::factory()->create();
        $this->user->patients()->attach($parent->id);

        $this->makePremium($second);
        $this->redeemCode($parent, $second)->assertSessionHas('success');
        $this->assertSame(2, $parent->caregivers()->count());

        // Paket keluarga yang sudah terhubung juga membuka batas untuk keluarga berikutnya.
        $this->redeemCode($parent, $third)->assertSessionHas('success');
        $this->assertSame(3, $parent->caregivers()->count());
    }

    public function test_safety_features_stay_free_at_limit(): void
    {
        $this->createMedications($this->user, 3);

        $this->actingAs($this->user);

        foreach (['advice.index', 'doses.history', 'adherence.index', 'prices.index', 'doctors.index', 'notifications.index'] as $name) {
            $this->get(route($name))->assertOk();
        }
    }

    public function test_admin_premium_page_requires_admin_and_shows_conversion(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        User::factory()->count(2)->create();

        $this->actingAs($this->user)->post(route('premium.subscribe'));
        $this->get(route('admin.premium.index'))->assertForbidden();

        $this->actingAs($admin)->get(route('admin.premium.index'))
            ->assertOk()
            ->assertSee('25%')
            ->assertSee('Rp 29.000')
            ->assertSee('Budi Santoso')
            ->assertSee('Simulasi.');
    }

    public function test_deleting_user_removes_payments(): void
    {
        $this->actingAs($this->user)->post(route('premium.subscribe'));

        $this->user->delete();

        $this->assertSame(0, Payment::count());
    }

    public function test_premium_link_is_reachable(): void
    {
        $this->actingAs($this->user)->get(route('profile'))->assertSee(route('premium.index'));
        $this->get(route('medications.index'))->assertSee(route('premium.index'));
    }
}
