<?php

namespace Tests\Feature;

use App\Models\Feedback;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['name' => 'Budi Santoso']);
        $this->admin = User::factory()->create(['name' => 'Apoteker Ani']);
        $this->admin->forceFill(['is_admin' => true])->save();
    }

    private function data(array $overrides = []): array
    {
        return array_merge([
            'category' => 'complaint',
            'subject' => 'Harga tidak sesuai',
            'message' => 'Harga di apotek berbeda dengan di aplikasi.',
        ], $overrides);
    }

    private function ticket(?User $owner = null): Ticket
    {
        return ($owner ?? $this->user)->tickets()->create($this->data());
    }

    public function test_guest_is_redirected(): void
    {
        $this->get(route('tickets.index'))->assertRedirect(route('login'));
        $this->post(route('tickets.store'), $this->data())->assertRedirect(route('login'));

        $this->assertSame(0, Ticket::count());
    }

    public function test_user_can_submit_and_view_ticket(): void
    {
        $this->actingAs($this->user)->get(route('tickets.create'))
            ->assertOk()
            ->assertSee('119');

        $response = $this->post(route('tickets.store'), $this->data());

        $ticket = Ticket::first();
        $response->assertRedirect(route('tickets.show', $ticket->id));

        $this->assertSame($this->user->id, $ticket->user_id);
        $this->assertSame(Ticket::OPEN, $ticket->fresh()->status);

        $this->get(route('tickets.index'))
            ->assertOk()
            ->assertSee('Harga tidak sesuai')
            ->assertSee('Menunggu tanggapan');

        $this->get(route('tickets.show', $ticket->id))
            ->assertOk()
            ->assertSee('Harga di apotek berbeda dengan di aplikasi.')
            ->assertSee('Belum ada tanggapan');
    }

    public function test_input_is_validated_and_status_cannot_be_forged(): void
    {
        $this->actingAs($this->user);

        $this->post(route('tickets.store'), $this->data(['category' => 'x', 'subject' => '', 'message' => 'pendek']))
            ->assertSessionHasErrors(['category', 'subject', 'message']);
        $this->assertSame(0, Ticket::count());

        $this->post(route('tickets.store'), $this->data([
            'status' => Ticket::CLOSED,
            'reply' => 'palsu',
            'user_id' => $this->admin->id,
        ]));

        $ticket = Ticket::first();
        $this->assertSame($this->user->id, $ticket->user_id);
        $this->assertSame(Ticket::OPEN, $ticket->fresh()->status);
        $this->assertNull($ticket->reply);
    }

    public function test_submit_is_rate_limited(): void
    {
        $this->actingAs($this->user);

        for ($i = 0; $i < 10; $i++) {
            $this->post(route('tickets.store'), $this->data())->assertRedirect();
        }

        $this->post(route('tickets.store'), $this->data())->assertStatus(429);
        $this->assertSame(10, Ticket::count());
    }

    public function test_message_is_escaped(): void
    {
        $ticket = $this->user->tickets()->create($this->data(['message' => '<script>alert(1)</script>']));

        $this->actingAs($this->user)->get(route('tickets.show', $ticket->id))
            ->assertDontSee('<script>alert(1)</script>', false);
        $this->actingAs($this->admin)->get(route('admin.tickets.show', $ticket))
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_ticket_is_private_to_owner_and_admin(): void
    {
        $ticket = $this->ticket();
        $other = User::factory()->create();

        $this->actingAs($other)->get(route('tickets.show', $ticket->id))->assertNotFound();
        $this->get(route('tickets.index'))->assertDontSee('Harga tidak sesuai');

        $other->patients()->attach($this->user->id);
        $this->post(route('care.manage', $this->user->id));
        $this->get(route('tickets.show', $ticket->id))->assertNotFound();

        $this->get(route('admin.tickets.index'))->assertForbidden();
        $this->get(route('admin.tickets.show', $ticket))->assertForbidden();
        $this->put(route('admin.tickets.reply', $ticket), ['reply' => 'palsu'])->assertForbidden();
        $this->post(route('admin.tickets.close', $ticket))->assertForbidden();

        $this->assertNull($ticket->fresh()->reply);
    }

    public function test_care_mode_ticket_belongs_to_logged_in_caregiver(): void
    {
        $patient = User::factory()->create();
        $this->user->patients()->attach($patient->id);

        $this->actingAs($this->user)->post(route('care.manage', $patient->id));
        $this->post(route('tickets.store'), $this->data());

        $this->assertSame($this->user->id, Ticket::first()->user_id);
    }

    public function test_admins_are_notified_of_new_ticket_except_the_sender(): void
    {
        $second = User::factory()->create();
        $second->forceFill(['is_admin' => true])->save();

        $this->actingAs($this->admin)->post(route('tickets.store'), $this->data());

        $this->assertSame(0, $this->admin->notifications()->count());
        $this->assertSame(1, $second->notifications()->count());
        $this->assertSame(0, $this->user->notifications()->count());

        $data = $second->notifications()->first()->data;
        $this->assertStringContainsString('Harga tidak sesuai', $data['body']);
        $this->assertSame(route('admin.tickets.show', Ticket::first(), false), $data['path']);
    }

    public function test_admin_reply_updates_status_and_notifies_user(): void
    {
        $ticket = $this->ticket();

        $this->actingAs($this->admin)->get(route('admin.tickets.index'))
            ->assertOk()
            ->assertSee('Harga tidak sesuai')
            ->assertSee('Budi Santoso');

        $this->get(route('admin.tickets.show', $ticket))->assertOk()->assertSee($this->user->email);

        $this->put(route('admin.tickets.reply', $ticket), ['reply' => 'Data harga sudah kami periksa.'])
            ->assertRedirect(route('admin.tickets.show', $ticket));

        $ticket->refresh();
        $this->assertSame(Ticket::ANSWERED, $ticket->status);
        $this->assertSame($this->admin->id, $ticket->replied_by);
        $this->assertNotNull($ticket->replied_at);

        $notification = $this->user->notifications()->first();
        $this->assertSame('Laporan Anda ditanggapi', $notification->data['title']);
        $this->assertSame(route('tickets.show', $ticket->id, false), $notification->data['path']);

        $this->actingAs($this->user)->get(route('tickets.show', $ticket->id))
            ->assertSee('Data harga sudah kami periksa.')
            ->assertSee('Sudah ditanggapi')
            ->assertDontSee('Belum ada tanggapan');
    }

    public function test_empty_reply_is_rejected(): void
    {
        $ticket = $this->ticket();

        $this->actingAs($this->admin)
            ->put(route('admin.tickets.reply', $ticket), ['reply' => ''])
            ->assertSessionHasErrors('reply');

        $this->assertSame(Ticket::OPEN, $ticket->fresh()->status);
        $this->assertSame(0, $this->user->notifications()->count());
    }

    public function test_mail_failure_does_not_lose_ticket_or_reply(): void
    {
        config(['mail.default' => 'failover', 'mail.mailers.failover' => ['transport' => 'failover', 'mailers' => []]]);

        $this->actingAs($this->user)->post(route('tickets.store'), $this->data())->assertRedirect();

        $ticket = Ticket::first();
        $this->assertNotNull($ticket);
        $this->assertSame(1, $this->admin->notifications()->count());

        $this->actingAs($this->admin)
            ->put(route('admin.tickets.reply', $ticket), ['reply' => 'Tanggapan'])
            ->assertRedirect(route('admin.tickets.show', $ticket));

        $this->assertSame('Tanggapan', $ticket->fresh()->reply);
        $this->assertSame(1, $this->user->notifications()->count());
    }

    public function test_close_and_reply_after_close(): void
    {
        $ticket = $this->ticket();

        $this->actingAs($this->admin)->post(route('admin.tickets.close', $ticket));
        $this->assertSame(Ticket::CLOSED, $ticket->fresh()->status);
        $this->get(route('admin.tickets.show', $ticket))->assertDontSee('Tandai Selesai');

        $this->put(route('admin.tickets.reply', $ticket), ['reply' => 'Ada tambahan.']);
        $this->assertSame(Ticket::ANSWERED, $ticket->fresh()->status);
    }

    public function test_open_filter_and_open_first_ordering(): void
    {
        $answered = $this->user->tickets()->create($this->data(['subject' => 'Sudah dijawab']));
        $answered->forceFill(['status' => Ticket::ANSWERED])->save();
        $this->user->tickets()->create($this->data(['subject' => 'Masih terbuka']));
        $this->travel(1)->minutes();
        $latest = $this->user->tickets()->create($this->data(['subject' => 'Terbaru dijawab']));
        $latest->forceFill(['status' => Ticket::ANSWERED])->save();

        $this->actingAs($this->admin)->get(route('admin.tickets.index'))
            ->assertSeeInOrder(['Masih terbuka', 'Terbaru dijawab', 'Sudah dijawab']);

        $this->get(route('admin.tickets.index', ['status' => Ticket::OPEN]))
            ->assertSee('Masih terbuka')
            ->assertDontSee('Sudah dijawab');
    }

    public function test_deleting_user_removes_tickets_and_keeps_others_after_admin_removal(): void
    {
        $this->ticket();
        $replied = $this->ticket(User::factory()->create());
        $replied->forceFill(['reply' => 'Ok', 'replied_by' => $this->admin->id, 'replied_at' => now()])->save();

        $this->user->delete();
        $this->assertSame(1, Ticket::count());

        $this->admin->delete();
        $this->assertNull($replied->fresh()->replied_by);
        $this->assertSame('Ok', $replied->fresh()->reply);
    }

    public function test_admin_can_see_and_delete_public_feedback(): void
    {
        $feedback = Feedback::create([
            'name' => 'Pengunjung',
            'email' => 'pengunjung@example.test',
            'message' => 'Aplikasinya membantu sekali.',
        ]);

        $this->actingAs($this->user)->get(route('admin.feedback.index'))->assertForbidden();
        $this->delete(route('admin.feedback.destroy', $feedback))->assertForbidden();
        $this->assertSame(1, Feedback::count());

        $this->actingAs($this->admin)->get(route('admin.feedback.index'))
            ->assertOk()
            ->assertSee('Aplikasinya membantu sekali.')
            ->assertSee('pengunjung@example.test');

        $this->get(route('home'))->assertSee('Aplikasinya membantu sekali.');

        $this->delete(route('admin.feedback.destroy', $feedback))->assertRedirect(route('admin.feedback.index'));

        $this->assertSame(0, Feedback::count());
        $this->get(route('home'))->assertDontSee('Aplikasinya membantu sekali.');
    }

    public function test_links_to_tickets_are_reachable(): void
    {
        $this->actingAs($this->user)->get(route('profile'))->assertSee(route('tickets.index'));
        $this->get(route('medications.index'))->assertSee(route('tickets.index'));
    }
}
