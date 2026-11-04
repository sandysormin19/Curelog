<?php

namespace Tests\Feature;

use App\Models\DoseLog;
use App\Models\Medication;
use App\Models\User;
use App\Notifications\CareReminder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ReminderTest extends TestCase
{
    use RefreshDatabase;

    private User $patient;

    private User $caregiver;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-11-09 06:00:00'));
        $this->patient = User::factory()->create(['name' => 'Ibu Siti']);
        $this->caregiver = User::factory()->create(['name' => 'Anak Budi']);
        $this->caregiver->patients()->attach($this->patient->id);
    }

    private function createMedication(array $times = ['08:00'], array $overrides = []): Medication
    {
        $medication = $this->patient->medications()->create(array_merge([
            'name' => 'Metformin',
            'dosage' => '500 mg',
            'units_per_dose' => 1,
            'stock_quantity' => 100,
            'stock_unit' => 'tablet',
        ], $overrides));

        foreach ($times as $time) {
            $medication->schedules()->create(['time' => $time]);
        }

        return $medication;
    }

    private function runAt(string $time): void
    {
        $this->travelTo(Carbon::parse($time));
        $this->artisan('reminders:send')->assertSuccessful();
    }

    private function titlesFor(User $user): array
    {
        return $user->notifications()->reorder('created_at')->get()
            ->map(fn ($notification) => $notification->data['title'])
            ->all();
    }

    public function test_no_reminder_before_scheduled_time(): void
    {
        $this->createMedication();

        $this->runAt('2026-11-09 07:59:00');

        $this->assertSame([], $this->titlesFor($this->patient));
    }

    public function test_due_reminder_is_sent_once_to_patient_only(): void
    {
        $this->createMedication();

        $this->runAt('2026-11-09 08:00:00');
        $this->runAt('2026-11-09 08:01:00');

        $this->assertSame(['Saatnya minum obat'], $this->titlesFor($this->patient));
        $this->assertSame([], $this->titlesFor($this->caregiver));

        $body = $this->patient->notifications()->first()->data['body'];
        $this->assertStringContainsString('Metformin 500 mg (1 tablet)', $body);
        $this->assertStringContainsString('08:00', $body);
    }

    public function test_repeat_reminder_is_sent_when_still_unconfirmed(): void
    {
        $this->createMedication();

        $this->runAt('2026-11-09 08:00:00');
        $this->runAt('2026-11-09 08:59:00');
        $this->runAt('2026-11-09 09:00:00');
        $this->runAt('2026-11-09 09:01:00');

        $this->assertSame(['Saatnya minum obat', 'Pengingat ulang minum obat'], $this->titlesFor($this->patient));
    }

    public function test_taken_dose_gets_no_further_reminders_or_missed_notice(): void
    {
        $medication = $this->createMedication();

        $this->runAt('2026-11-09 08:00:00');

        $this->actingAs($this->patient)->post(
            route('doses.take', $medication->schedules()->first()->id),
            ['date' => '2026-11-09']
        );

        $this->runAt('2026-11-09 09:00:00');
        $this->runAt('2026-11-09 10:00:00');

        $this->assertSame(['Saatnya minum obat'], $this->titlesFor($this->patient));
        $this->assertSame([], $this->titlesFor($this->caregiver));
    }

    public function test_snooze_holds_reminders_then_reminds_after_each_snooze(): void
    {
        $medication = $this->createMedication();
        $scheduleId = $medication->schedules()->first()->id;

        $this->runAt('2026-11-09 08:00:00');
        $this->actingAs($this->patient)->post(route('doses.snooze', $scheduleId), ['date' => '2026-11-09']);

        $this->runAt('2026-11-09 08:29:00');
        $this->assertCount(1, $this->titlesFor($this->patient));

        $this->runAt('2026-11-09 08:30:00');
        $this->runAt('2026-11-09 08:31:00');
        $this->assertCount(2, $this->titlesFor($this->patient));

        $this->actingAs($this->patient)->post(route('doses.snooze', $scheduleId), ['date' => '2026-11-09']);

        $this->runAt('2026-11-09 09:01:00');
        $this->assertCount(3, $this->titlesFor($this->patient));
    }

    public function test_undoing_confirmation_does_not_resend_due_reminder(): void
    {
        $medication = $this->createMedication();
        $scheduleId = $medication->schedules()->first()->id;

        $this->runAt('2026-11-09 08:00:00');
        $this->actingAs($this->patient)->post(route('doses.take', $scheduleId), ['date' => '2026-11-09']);
        $this->actingAs($this->patient)->delete(route('doses.undo', $scheduleId), ['date' => '2026-11-09']);

        $this->runAt('2026-11-09 08:05:00');

        $this->assertCount(1, $this->titlesFor($this->patient));
    }

    public function test_late_scheduler_sends_only_latest_reminder(): void
    {
        $this->createMedication();

        $this->runAt('2026-11-09 09:30:00');

        $this->assertSame(['Pengingat ulang minum obat'], $this->titlesFor($this->patient));
    }

    public function test_missed_dose_notifies_caregiver_once(): void
    {
        $this->createMedication();

        $this->runAt('2026-11-09 09:59:00');
        $this->assertSame([], $this->titlesFor($this->caregiver));

        $this->runAt('2026-11-09 10:00:00');
        $this->runAt('2026-11-09 10:01:00');

        $this->assertSame(['Dosis obat terlewat'], $this->titlesFor($this->caregiver));

        $body = $this->caregiver->notifications()->first()->data['body'];
        $this->assertStringContainsString('Ibu Siti', $body);
        $this->assertStringContainsString('08:00', $body);
    }

    public function test_every_caregiver_is_notified_but_unlinked_user_is_not(): void
    {
        $second = User::factory()->create();
        $second->patients()->attach($this->patient->id);
        $stranger = User::factory()->create();
        $this->createMedication();

        $this->runAt('2026-11-09 10:00:00');

        $this->assertCount(1, $this->titlesFor($this->caregiver));
        $this->assertCount(1, $this->titlesFor($second));
        $this->assertCount(0, $this->titlesFor($stranger));
    }

    public function test_dose_marked_missed_by_opening_page_still_notifies_caregiver(): void
    {
        $this->createMedication();
        $this->travelTo(Carbon::parse('2026-11-09 10:05:00'));

        $this->actingAs($this->patient)->get(route('medications.index'))->assertOk();
        $this->assertSame(1, DoseLog::where('status', DoseLog::MISSED)->count());

        $this->runAt('2026-11-09 10:06:00');

        $this->assertSame(['Dosis obat terlewat'], $this->titlesFor($this->caregiver));
    }

    public function test_old_missed_doses_are_not_sent_in_bulk(): void
    {
        $this->createMedication();

        // Penjadwal mati beberapa hari; hanya dosis 24 jam terakhir yang diberitahukan.
        $this->runAt('2026-11-13 07:00:00');

        $this->assertSame(4, DoseLog::where('status', DoseLog::MISSED)->count());
        $this->assertCount(1, $this->titlesFor($this->caregiver));
    }

    public function test_low_stock_alerts_patient_and_caregiver_once(): void
    {
        $this->createMedication(['23:00'], ['stock_quantity' => 3]);

        $this->runAt('2026-11-09 07:00:00');
        $this->runAt('2026-11-09 07:01:00');

        $this->assertSame(['Stok obat hampir habis'], $this->titlesFor($this->patient));
        $this->assertSame(['Stok obat orang tua hampir habis'], $this->titlesFor($this->caregiver));
        $this->assertStringContainsString('3 hari lagi', $this->patient->notifications()->first()->data['body']);
    }

    public function test_healthy_stock_sends_no_alert(): void
    {
        $this->createMedication(['23:00'], ['stock_quantity' => 8]);

        $this->runAt('2026-11-09 07:00:00');

        $this->assertSame([], $this->titlesFor($this->patient));
    }

    public function test_low_stock_alert_returns_after_restock_and_running_low_again(): void
    {
        $medication = $this->createMedication(['23:00'], ['stock_quantity' => 3]);

        $this->runAt('2026-11-09 07:00:00');

        $medication->update(['stock_quantity' => 50]);
        $this->runAt('2026-11-09 07:01:00');
        $this->assertNull($medication->fresh()->low_stock_notified_at);

        $medication->update(['stock_quantity' => 2]);
        $this->runAt('2026-11-09 07:02:00');

        $this->assertCount(2, $this->titlesFor($this->patient));
    }

    public function test_mail_failure_keeps_web_notification_and_other_users_processed(): void
    {
        config(['mail.default' => 'failover', 'mail.mailers.failover' => ['transport' => 'failover', 'mailers' => []]]);

        $other = User::factory()->create();
        $other->medications()->create([
            'name' => 'Vitamin',
            'dosage' => '1 mg',
            'units_per_dose' => 1,
            'stock_quantity' => 100,
            'stock_unit' => 'tablet',
        ])->schedules()->create(['time' => '08:00']);
        $this->createMedication();

        $this->runAt('2026-11-09 08:00:00');

        $this->assertCount(1, $this->titlesFor($this->patient));
        $this->assertCount(1, $this->titlesFor($other));
    }

    public function test_real_email_is_rendered_and_sent(): void
    {
        $this->createMedication();

        $this->runAt('2026-11-09 08:00:00');

        $messages = Mail::mailer('array')->getSymfonyTransport()->messages();

        $this->assertCount(1, $messages);
        $email = $messages->first()->getOriginalMessage();
        $this->assertSame($this->patient->email, $email->getTo()[0]->getAddress());
        $this->assertStringContainsString('Saatnya minum obat', $email->getSubject());
        $this->assertStringContainsString('Metformin 500 mg', $email->getTextBody());
        $this->assertStringContainsString('/medications', $email->getTextBody());
    }

    public function test_notification_uses_reminder_class_and_both_channels(): void
    {
        Notification::fake();
        $this->createMedication();

        $this->runAt('2026-11-09 08:00:00');

        Notification::assertSentTo(
            $this->patient,
            CareReminder::class,
            fn ($notification, $channels) => $channels === ['database', 'mail']
        );
    }

    public function test_command_is_scheduled_every_minute(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($event) => str_contains((string) $event->command, 'reminders:send'));

        $this->assertNotNull($event);
        $this->assertSame('* * * * *', $event->expression);
    }

    public function test_notifications_page_shows_own_items_and_clears_badge(): void
    {
        $this->createMedication();
        $this->runAt('2026-11-09 08:00:00');

        $this->actingAs($this->patient)->get(route('care.index'))->assertSee('nav-badge');

        $this->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Saatnya minum obat')
            ->assertSee('notification-unread');

        $this->assertSame(0, $this->patient->unreadNotifications()->count());

        $this->get(route('notifications.index'))->assertDontSee('notification-unread');
        $this->get(route('care.index'))->assertDontSee('nav-badge');

        $this->actingAs($this->caregiver)->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Belum ada notifikasi')
            ->assertDontSee('Saatnya minum obat');
    }

    public function test_guest_cannot_open_notifications(): void
    {
        $this->get(route('notifications.index'))->assertRedirect(route('login'));
    }

    public function test_landing_page_shows_notification_link_when_logged_in(): void
    {
        $this->actingAs($this->patient)->get(route('home'))
            ->assertOk()
            ->assertSee(route('notifications.index'));

        auth()->logout();

        $this->get(route('home'))->assertOk()->assertDontSee(route('notifications.index'));
    }
}
