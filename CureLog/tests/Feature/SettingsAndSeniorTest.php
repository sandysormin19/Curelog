<?php

namespace Tests\Feature;

use App\Models\Drug;
use App\Models\DoseLog;
use App\Models\DrugPrice;
use App\Models\HealthProvider;
use App\Models\Medication;
use App\Models\Pharmacy;
use App\Models\Symptom;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\CareReminder;
use App\Support\Geo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class SettingsAndSeniorTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-11-09 06:00:00'));
        $this->user = User::factory()->create(['name' => 'Ibu Siti']);
    }

    private function medication(array $times = ['08:00'], ?User $owner = null): Medication
    {
        $medication = ($owner ?? $this->user)->medications()->create([
            'name' => 'Metformin',
            'dosage' => '500 mg',
            'units_per_dose' => 1,
            'stock_quantity' => 100,
            'stock_unit' => 'tablet',
        ]);

        foreach ($times as $time) {
            $medication->schedules()->create(['time' => $time]);
        }

        return $medication;
    }

    private function seniorUrl(?User $user = null): string
    {
        return URL::temporarySignedRoute('senior.show', now()->addDay(), ['user' => ($user ?? $this->user)->id], false);
    }

    private function seniorAction(string $action, int $scheduleId): string
    {
        return URL::temporarySignedRoute('senior.'.$action, now()->addDay(), ['user' => $this->user->id, 'schedule' => $scheduleId], false);
    }

    // Kustom Fitur

    public function test_settings_page_works_for_guest_and_user(): void
    {
        $this->get(route('customize.features'))->assertOk()->assertSee('Masuk untuk mengatur');

        $this->actingAs($this->user)->get(route('customize.features'))
            ->assertOk()
            ->assertSee('Email pengingat minum obat')
            ->assertDontSee('WhatsApp')
            ->assertDontSee('localStorage');
    }

    public function test_settings_are_saved_and_guest_cannot_save(): void
    {
        $this->put(route('customize.features.update'), [])->assertRedirect(route('login'));

        $this->actingAs($this->user)->put(route('customize.features.update'), [
            'email_stock_alerts' => '1',
            'senior_mode' => '1',
        ])->assertRedirect(route('customize.features'));

        $user = $this->user->fresh();
        $this->assertFalse($user->email_dose_reminders);
        $this->assertFalse($user->email_missed_alerts);
        $this->assertTrue($user->email_stock_alerts);
        $this->assertTrue($user->senior_mode);
    }

    public function test_disabled_email_keeps_web_notification(): void
    {
        $this->user->forceFill(['email_dose_reminders' => false])->save();
        $this->medication();

        $this->travelTo(Carbon::parse('2026-11-09 08:00:00'));
        $this->artisan('reminders:send')->assertSuccessful();

        $this->assertSame(1, $this->user->notifications()->count());
        $this->assertCount(0, Mail::mailer('array')->getSymfonyTransport()->messages());
    }

    public function test_each_email_category_is_independent(): void
    {
        $this->user->forceFill(['email_stock_alerts' => false])->save();

        $this->assertSame(['database'], (new CareReminder('a', 'b', '/', CareReminder::STOCK))->via($this->user->fresh()));
        $this->assertSame(['database', 'mail'], (new CareReminder('a', 'b', '/', CareReminder::DOSE))->via($this->user->fresh()));
        $this->assertSame(['database', 'mail'], (new CareReminder('a', 'b', '/'))->via($this->user->fresh()));
    }

    // Mode lansia

    public function test_senior_page_requires_valid_signature(): void
    {
        $this->medication();

        $this->get('/senior/'.$this->user->id)->assertForbidden();

        $url = $this->seniorUrl();
        $this->get($url)->assertOk()->assertSee('Metformin')->assertSee('Sudah Diminum');

        // Mengganti akun pada URL membuat tanda tangannya tidak berlaku.
        $other = User::factory()->create();
        $this->get(str_replace('/senior/'.$this->user->id, '/senior/'.$other->id, $url))->assertForbidden();

        $this->travelTo(Carbon::parse('2026-11-10 07:00:00'));
        $this->get($url)->assertForbidden();
    }

    public function test_senior_can_confirm_without_login_and_stock_reduces(): void
    {
        $medication = $this->medication();
        $schedule = $medication->schedules()->first();

        $this->travelTo(Carbon::parse('2026-11-09 08:05:00'));

        $this->post($this->seniorAction('take', $schedule->id), ['date' => '2026-11-09'])->assertRedirect();

        $this->assertEquals(99, $medication->fresh()->stock_quantity);
        $this->assertSame($this->user->id, $medication->doseLogs()->first()->confirmed_by);

        $this->get($this->seniorUrl())->assertSee('Sudah diminum');
    }

    public function test_senior_snooze_and_cannot_touch_other_users_schedule(): void
    {
        $medication = $this->medication();
        $other = User::factory()->create();
        $otherSchedule = $this->medication(['08:00'], $other)->schedules()->first();

        $this->travelTo(Carbon::parse('2026-11-09 08:05:00'));

        $this->post($this->seniorAction('snooze', $medication->schedules()->first()->id), ['date' => '2026-11-09'])
            ->assertRedirect();
        $this->assertSame(DoseLog::SNOOZED, $medication->doseLogs()->first()->status);

        $this->post($this->seniorAction('take', $otherSchedule->id), ['date' => '2026-11-09'])->assertNotFound();
        $this->assertSame(0, $otherSchedule->medication->doseLogs()->count());

        $this->post('/senior/'.$this->user->id.'/take/'.$medication->schedules()->first()->id, ['date' => '2026-11-09'])
            ->assertForbidden();
    }

    public function test_reminder_links_to_senior_page_only_when_enabled(): void
    {
        $this->medication();
        $this->travelTo(Carbon::parse('2026-11-09 08:00:00'));

        $this->artisan('reminders:send');
        $this->assertSame(route('medications.index', [], false), $this->user->notifications()->first()->data['path']);

        DB::table('notifications')->delete();
        DB::table('dose_reminders')->delete();
        $this->user->forceFill(['senior_mode' => true])->save();

        $this->artisan('reminders:send');

        $path = $this->user->notifications()->first()->data['path'];
        $this->assertStringContainsString('/senior/'.$this->user->id, $path);
        $this->assertStringContainsString('signature=', $path);
        $this->get($path)->assertOk()->assertSee('Obat Hari Ini');
    }

    public function test_logged_in_user_can_open_own_senior_page(): void
    {
        $this->actingAs($this->user)->get(route('senior.open'))->assertRedirect();
        $this->get(route('senior.open'))->assertRedirectContains('signature=');
    }

    // Dosis lewat tengah malam

    public function test_late_dose_can_be_confirmed_after_midnight_until_deadline(): void
    {
        $medication = $this->medication(['23:00']);
        $schedule = $medication->schedules()->first();

        $this->travelTo(Carbon::parse('2026-11-10 00:30:00'));

        $this->actingAs($this->user)->get(route('medications.index'))
            ->assertSee('kemarin')
            ->assertSee('value="2026-11-09"', false);

        $this->post(route('doses.take', $schedule->id), ['date' => '2026-11-09'])->assertSessionHasNoErrors();

        $this->assertEquals(99, $medication->fresh()->stock_quantity);
        $this->assertSame('2026-11-09 23:00', $medication->doseLogs()->first()->scheduled_at->format('Y-m-d H:i'));
    }

    public function test_after_deadline_yesterdays_dose_is_gone_and_rejected(): void
    {
        $medication = $this->medication(['23:00']);
        $schedule = $medication->schedules()->first();

        $this->travelTo(Carbon::parse('2026-11-10 01:00:00'));

        $this->actingAs($this->user)
            ->post(route('doses.take', $schedule->id), ['date' => '2026-11-09'])
            ->assertSessionHasErrors('date');

        $this->assertEquals(100, $medication->fresh()->stock_quantity);
        $this->get(route('medications.index'))->assertDontSee('kemarin');
    }

    public function test_repeat_reminder_crosses_midnight(): void
    {
        $this->medication(['23:30']);

        $this->travelTo(Carbon::parse('2026-11-09 23:30:00'));
        $this->artisan('reminders:send');

        $this->travelTo(Carbon::parse('2026-11-10 00:30:00'));
        $this->artisan('reminders:send');

        $titles = $this->user->notifications()->reorder('created_at')->get()->map(fn ($n) => $n->data['title'])->all();
        $this->assertSame(['Saatnya minum obat', 'Pengingat ulang minum obat'], $titles);
    }

    // Profil: hamil, menyusui, alergi

    private function symptomWithDrug(): void
    {
        $drug = Drug::create(['name' => 'Paracetamol', 'dosage' => '500 mg', 'package' => 'Strip', 'is_otc' => true]);
        $symptom = Symptom::create(['name' => 'Demam', 'keywords' => 'demam', 'level' => Symptom::SELF_CARE, 'advice' => 'Istirahat']);
        $symptom->drugs()->sync([$drug->id]);
        $symptom->forceFill(['validated_at' => now()])->save();
    }

    private function profile(array $overrides = []): void
    {
        $this->user->healthProfile()->create(array_merge(['birth_date' => '1990-01-01', 'gender' => 'female'], $overrides));
    }

    public function test_pregnancy_breastfeeding_and_allergy_block_suggestion(): void
    {
        $this->symptomWithDrug();

        foreach ([
            [['is_pregnant' => true], 'sedang hamil'],
            [['is_breastfeeding' => true], 'sedang menyusui'],
            [['allergies' => 'Kacang, PARACETAMOL'], 'alergi paracetamol'],
        ] as [$fields, $reason]) {
            $this->user->healthProfile()->delete();
            $this->user->unsetRelation('healthProfile');
            $this->profile($fields);

            $this->actingAs($this->user)->post(route('advice.check'), ['complaint' => 'demam'])
                ->assertSee('tidak disarankan otomatis')
                ->assertSee($reason)
                ->assertDontSee('Obat bebas yang umum digunakan');
        }

        $this->user->healthProfile()->delete();
        $this->user->unsetRelation('healthProfile');
        $this->profile(['allergies' => 'kacang']);

        $this->actingAs($this->user)->post(route('advice.check'), ['complaint' => 'demam'])
            ->assertSee('Obat bebas yang umum digunakan');
    }

    public function test_profile_form_saves_and_clears_new_fields(): void
    {
        $data = ['birth_date' => '1990-01-01', 'gender' => 'female'];

        $this->actingAs($this->user)->put(route('profile.health'), $data + [
            'is_pregnant' => '1',
            'allergies' => 'Paracetamol',
        ])->assertSessionHasNoErrors();

        $profile = $this->user->healthProfile()->first();
        $this->assertTrue($profile->is_pregnant);
        $this->assertSame('Paracetamol', $profile->allergies);

        $this->put(route('profile.health'), $data)->assertSessionHasNoErrors();
        $this->assertFalse($profile->fresh()->is_pregnant);
    }

    // Jarak

    public function test_distance_formula_is_reasonable(): void
    {
        // Jakarta ke Bandung sekitar 120 km garis lurus.
        $distance = Geo::distanceKm(-6.2, 106.8, -6.9, 107.6);

        $this->assertGreaterThan(110, $distance);
        $this->assertLessThan(130, $distance);
        $this->assertSame(0.0, Geo::distanceKm(-6.2, 106.8, -6.2, 106.8));
    }

    public function test_prices_can_sort_by_distance_with_unknown_last(): void
    {
        $drug = Drug::create(['name' => 'Oralit', 'dosage' => '200 ml', 'package' => 'Sachet']);
        $make = function (string $name, int $amount, ?float $lat, ?float $lng) use ($drug) {
            $pharmacy = Pharmacy::create(['name' => $name, 'address' => 'Jl', 'city' => 'Kota', 'latitude' => $lat, 'longitude' => $lng]);
            DrugPrice::create(['drug_id' => $drug->id, 'pharmacy_id' => $pharmacy->id, 'price' => $amount])
                ->forceFill(['validated_at' => now()])->save();
        };

        $make('Jauh Murah', 1000, -6.9, 107.6);
        $make('Dekat Mahal', 9000, -6.2, 106.8);
        $make('Tanpa Lokasi', 500, null, null);

        $this->actingAs($this->user)->get(route('prices.show', $drug))
            ->assertSeeInOrder(['Tanpa Lokasi', 'Jauh Murah', 'Dekat Mahal']);

        $this->get(route('prices.show', ['drug' => $drug->id, 'lat' => -6.2, 'lng' => 106.8]))
            ->assertOk()
            ->assertSeeInOrder(['Dekat Mahal', 'Jauh Murah', 'Tanpa Lokasi'])
            ->assertSee('Lokasi Anda tidak disimpan')
            ->assertSee('Sekitar 0,0 km');

        $this->get(route('prices.show', ['drug' => $drug->id, 'lat' => 999, 'lng' => 106.8]))
            ->assertRedirect();
    }

    public function test_doctors_sorted_by_distance_ignore_sponsor_priority(): void
    {
        $make = function (string $name, float $lat, float $lng, bool $sponsored) {
            HealthProvider::create([
                'name' => $name, 'type' => 'doctor', 'specialty' => 'Dokter Umum', 'address' => 'Jl', 'city' => 'Kota',
                'latitude' => $lat, 'longitude' => $lng, 'is_sponsored' => $sponsored,
            ])->forceFill(['validated_at' => now()])->save();
        };

        $make('Jauh Sponsor', -6.9, 107.6, true);
        $make('Dekat Biasa', -6.2, 106.8, false);

        $this->actingAs($this->user)->get(route('doctors.index'))
            ->assertSeeInOrder(['Jauh Sponsor', 'Dekat Biasa']);

        $this->get(route('doctors.index', ['lat' => -6.2, 'lng' => 106.8]))
            ->assertOk()
            ->assertSeeInOrder(['Dekat Biasa', 'Jauh Sponsor']);
    }

    // Referral

    public function test_referral_link_records_referrer_and_grants_no_data_access(): void
    {
        $this->actingAs($this->user)->get(route('care.index'))
            ->assertOk()
            ->assertSee('Tautan ini tidak memberi akses');

        $code = $this->user->fresh()->referral_code;
        $this->assertNotNull($code);

        auth()->logout();

        $this->get(route('register', ['ref' => $code]))->assertOk()->assertSee('value="'.$code.'"', false);

        $this->post(route('register'), [
            'name' => 'Teman',
            'email' => 'teman@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'ref' => strtolower($code),
        ])->assertRedirect();

        $friend = User::where('email', 'teman@example.test')->first();
        $this->assertSame($this->user->id, $friend->referred_by);
        $this->assertSame(0, $friend->patients()->count());
        $this->assertSame(0, $this->user->caregivers()->count());
        $this->assertSame(1, $this->user->referrals()->count());
    }

    public function test_unknown_referral_code_does_not_block_registration(): void
    {
        foreach (['TIDAKADA', ['x']] as $index => $ref) {
            $this->post(route('register'), [
                'name' => 'Baru',
                'email' => "baru{$index}@example.test",
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'ref' => $ref,
            ])->assertRedirect();

            $this->assertNull(User::where('email', "baru{$index}@example.test")->first()->referred_by);
            auth()->logout();
        }
    }

    // Metrik

    public function test_activity_is_recorded_once_per_day(): void
    {
        $this->actingAs($this->user)->get(route('prices.index'));
        $this->get(route('doctors.index'));

        $this->assertSame(1, DB::table('user_activity_days')->count());

        $this->travel(1)->days();
        $this->get(route('doctors.index'));

        $this->assertSame(2, DB::table('user_activity_days')->count());
    }

    public function test_guest_activity_is_not_recorded(): void
    {
        $this->get(route('login'))->assertOk();

        $this->assertSame(0, DB::table('user_activity_days')->count());
    }

    public function test_admin_metrics_calculate_active_users_and_retention(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $stayed = User::factory()->create();
        $left = User::factory()->create();

        $old = now()->subDays(40)->format('Y-m-d');
        $recent = now()->subDays(5)->format('Y-m-d');

        DB::table('user_activity_days')->insert([
            ['user_id' => $stayed->id, 'date' => $old],
            ['user_id' => $left->id, 'date' => $old],
            ['user_id' => $stayed->id, 'date' => $recent],
        ]);

        $medication = $this->medication();
        $medication->doseLogs()->create(['scheduled_at' => now()->subDay(), 'status' => DoseLog::TAKEN, 'taken_at' => now()]);
        $medication->doseLogs()->create(['scheduled_at' => now()->subDays(2), 'status' => DoseLog::TAKEN, 'taken_at' => now()]);
        $medication->doseLogs()->create(['scheduled_at' => now()->subDays(3), 'status' => DoseLog::MISSED]);

        $this->actingAs($admin)->get(route('admin.premium.index'))
            ->assertOk()
            ->assertSeeInOrder(['Pengguna aktif 30 hari', '2', 'Retensi', '50%', 'Kepatuhan 30 hari', '67%']);
    }

    // Pengaduan

    public function test_ticket_conversation_keeps_history_and_user_reply_reopens(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $ticket = $this->user->tickets()->create(['category' => 'complaint', 'subject' => 'Judul', 'message' => 'Isi laporan awal.']);

        $this->actingAs($admin)->put(route('admin.tickets.reply', $ticket), ['reply' => 'Tanggapan pertama.']);
        $this->assertSame(Ticket::ANSWERED, $ticket->fresh()->status);

        $this->actingAs($this->user)->post(route('tickets.reply', $ticket->id), ['body' => 'Masih belum jelas.'])
            ->assertRedirect();
        $this->assertSame(Ticket::OPEN, $ticket->fresh()->status);
        $this->assertSame(1, $admin->notifications()->count());

        $this->actingAs($admin)->put(route('admin.tickets.reply', $ticket), ['reply' => 'Tanggapan kedua.']);

        $this->actingAs($this->user)->get(route('tickets.show', $ticket->id))
            ->assertSeeInOrder(['Isi laporan awal.', 'Tanggapan pertama.', 'Masih belum jelas.', 'Tanggapan kedua.']);

        $this->actingAs($admin)->get(route('admin.tickets.show', $ticket))
            ->assertSeeInOrder(['Tanggapan pertama.', 'Masih belum jelas.', 'Tanggapan kedua.']);
    }

    public function test_user_cannot_reply_to_other_ticket(): void
    {
        $ticket = $this->user->tickets()->create(['category' => 'complaint', 'subject' => 'Judul', 'message' => 'Isi laporan awal.']);
        $other = User::factory()->create();

        $this->actingAs($other)->post(route('tickets.reply', $ticket->id), ['body' => 'Palsu'])->assertNotFound();
        $this->assertSame(0, $ticket->messages()->count());

        $this->actingAs($this->user)->post(route('tickets.reply', $ticket->id), ['body' => ''])
            ->assertSessionHasErrors('body');
    }

    // Tampilan

    public function test_landing_preview_is_labeled_and_mobile_nav_class_present(): void
    {
        $this->actingAs($this->user)->get(route('home'))
            ->assertOk()
            ->assertSee('Contoh tampilan')
            ->assertSee('app-navbar');

        $this->get(route('profile'))->assertSee('app-navbar');
    }
}
