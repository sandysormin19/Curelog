<?php

namespace Tests\Feature;

use App\Models\Drug;
use App\Models\DrugPrice;
use App\Models\HealthProvider;
use App\Models\ListingPayment;
use App\Models\Order;
use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PartnerAndOrderTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private User $partner;

    private User $admin;

    private Pharmacy $pharmacy;

    private Drug $drug;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-11-10 09:00:00'));

        $this->user = User::factory()->create(['name' => 'Budi Santoso']);
        $this->partner = User::factory()->create(['email' => 'mitra@example.test']);
        $this->admin = User::factory()->create();
        $this->admin->forceFill(['is_admin' => true])->save();

        $this->pharmacy = Pharmacy::create(['name' => 'Apotek Uji', 'address' => 'Jl. Uji', 'city' => 'Bandung']);
        $this->drug = Drug::create(['name' => 'Oralit', 'dosage' => '200 ml', 'package' => 'Sachet', 'is_otc' => true]);
    }

    private function price(int $amount = 1000, bool $validated = true, ?Drug $drug = null): DrugPrice
    {
        $price = DrugPrice::create([
            'drug_id' => ($drug ?? $this->drug)->id,
            'pharmacy_id' => $this->pharmacy->id,
            'price' => $amount,
        ]);

        if ($validated) {
            $price->forceFill(['validated_at' => now()])->save();
        }

        return $price;
    }

    private function makePharmacyPartner(): void
    {
        $this->partner->forceFill(['partner_pharmacy_id' => $this->pharmacy->id])->save();
    }

    private function provider(bool $validated = true): HealthProvider
    {
        $provider = HealthProvider::create([
            'name' => 'Klinik Uji', 'type' => 'clinic', 'specialty' => 'Dokter Umum',
            'address' => 'Jl. Uji', 'city' => 'Bandung',
        ]);

        if ($validated) {
            $provider->forceFill(['validated_at' => now()])->save();
        }

        $this->partner->forceFill(['partner_provider_id' => $provider->id])->save();

        return $provider;
    }

    public function test_order_uses_server_price_and_calculates_commission(): void
    {
        $price = $this->price(10000);

        $this->actingAs($this->user)
            ->post(route('orders.store'), ['price_id' => $price->id, 'quantity' => 3, 'total' => 1, 'commission' => 0])
            ->assertRedirect(route('orders.index'));

        $order = Order::first();
        $this->assertSame(10000, $order->unit_price);
        $this->assertSame(30000, $order->total);
        $this->assertSame(1500, $order->commission);
        $this->assertSame($this->user->id, $order->user_id);

        $this->get(route('orders.index'))
            ->assertOk()
            ->assertSee('Simulasi.')
            ->assertSee('Oralit 200 ml')
            ->assertSee('Rp 30.000')
            ->assertDontSee('1.500');
    }

    public function test_unvalidated_price_cannot_be_ordered_and_quantity_is_limited(): void
    {
        $price = $this->price(1000, validated: false);

        $this->actingAs($this->user)
            ->post(route('orders.store'), ['price_id' => $price->id, 'quantity' => 1])
            ->assertNotFound();

        $price->forceFill(['validated_at' => now()])->save();

        $this->post(route('orders.store'), ['price_id' => $price->id, 'quantity' => 21])
            ->assertSessionHasErrors('quantity');
        $this->post(route('orders.store'), ['price_id' => $price->id, 'quantity' => 0])
            ->assertSessionHasErrors('quantity');

        $this->assertSame(0, Order::count());
    }

    public function test_double_click_creates_one_order(): void
    {
        $price = $this->price();

        $this->actingAs($this->user)->post(route('orders.store'), ['price_id' => $price->id, 'quantity' => 1]);
        $this->post(route('orders.store'), ['price_id' => $price->id, 'quantity' => 1])
            ->assertSessionHas('success', 'Pesanan ini sudah tercatat.');

        $this->assertSame(1, Order::count());
    }

    public function test_prescription_drug_is_flagged(): void
    {
        $prescription = Drug::create(['name' => 'Metformin', 'dosage' => '500 mg', 'package' => 'Strip', 'is_otc' => false]);
        $price = $this->price(5000, drug: $prescription);

        $this->actingAs($this->user)->get(route('prices.show', $prescription))
            ->assertSee('memerlukan resep dokter');

        $this->post(route('orders.store'), ['price_id' => $price->id, 'quantity' => 1]);

        $this->assertTrue(Order::first()->requires_prescription);
        $this->get(route('orders.index'))->assertSee('Perlu resep dokter');
    }

    public function test_care_mode_records_patient(): void
    {
        $parent = User::factory()->create(['name' => 'Ibu Siti']);
        $this->user->patients()->attach($parent->id);
        $price = $this->price();

        $this->actingAs($this->user)->post(route('care.manage', $parent->id));
        $this->post(route('orders.store'), ['price_id' => $price->id, 'quantity' => 1]);

        $this->assertSame($parent->id, Order::first()->patient_id);
        $this->get(route('orders.index'))->assertSee('untuk Ibu Siti');
    }

    public function test_only_owner_can_cancel_and_only_while_placed(): void
    {
        $price = $this->price();
        $this->actingAs($this->user)->post(route('orders.store'), ['price_id' => $price->id, 'quantity' => 1]);
        $order = Order::first();

        $this->actingAs($this->partner)->post(route('orders.cancel', $order->id))->assertNotFound();
        $this->assertSame(Order::PLACED, $order->fresh()->status);

        $this->actingAs($this->user)->post(route('orders.cancel', $order->id))->assertRedirect();
        $this->assertSame(Order::CANCELLED, $order->fresh()->status);

        $this->post(route('orders.cancel', $order->id))->assertNotFound();
    }

    public function test_order_survives_catalog_changes(): void
    {
        $price = $this->price(1000);
        $this->actingAs($this->user)->post(route('orders.store'), ['price_id' => $price->id, 'quantity' => 1]);

        $this->pharmacy->delete();

        $order = Order::first();
        $this->assertSame('Apotek Uji', $order->pharmacy_name);
        $this->assertSame(1000, $order->total);
        $this->assertNull($order->pharmacy_id);
    }

    public function test_non_partner_cannot_access_partner_area(): void
    {
        $this->get(route('partner.index'))->assertRedirect(route('login'));

        $this->actingAs($this->user);

        $this->get(route('partner.index'))->assertForbidden();
        $this->put(route('partner.prices'), ['drug_id' => $this->drug->id, 'price' => 1])->assertForbidden();
        $this->post(route('partner.sponsor'))->assertForbidden();

        $this->assertSame(0, DrugPrice::count());
        $this->get(route('prices.index'))->assertDontSee(route('partner.index'));
    }

    public function test_admin_assigns_and_releases_partner(): void
    {
        $this->actingAs($this->admin);

        $data = ['name' => 'Apotek Uji', 'address' => 'Jl. Uji', 'city' => 'Bandung'];

        $this->put(route('admin.pharmacies.update', $this->pharmacy), $data + ['partner_email' => 'tidak-ada@example.test'])
            ->assertSessionHasErrors('partner_email');

        $this->put(route('admin.pharmacies.update', $this->pharmacy), $data + ['partner_email' => 'mitra@example.test'])
            ->assertSessionHasNoErrors();
        $this->assertSame($this->pharmacy->id, $this->partner->fresh()->partner_pharmacy_id);

        $this->get(route('admin.pharmacies.edit', $this->pharmacy))->assertSee('value="mitra@example.test"', false);

        $this->put(route('admin.pharmacies.update', $this->pharmacy), $data)->assertSessionHasNoErrors();
        $this->assertNull($this->partner->fresh()->partner_pharmacy_id);
    }

    public function test_partner_fields_cannot_be_self_assigned(): void
    {
        $this->actingAs($this->user)->put(route('profile.update'), [
            'name' => 'Biasa',
            'email' => $this->user->email,
            'partner_pharmacy_id' => $this->pharmacy->id,
        ]);

        $this->assertNull($this->user->fresh()->partner_pharmacy_id);
    }

    public function test_partner_price_waits_for_validation_and_change_resets_it(): void
    {
        $this->makePharmacyPartner();

        $this->actingAs($this->partner)->get(route('partner.index'))->assertOk()->assertSee('Apotek Uji');

        $this->put(route('partner.prices'), ['drug_id' => $this->drug->id, 'price' => 1200])
            ->assertSessionHasNoErrors();

        $price = DrugPrice::first();
        $this->assertSame($this->pharmacy->id, $price->pharmacy_id);
        $this->assertNull($price->validated_at);

        $this->get(route('partner.index'))->assertSee('Menunggu validasi');
        $this->actingAs($this->user)->get(route('prices.index'))->assertDontSee('Rp 1.200');

        $price->forceFill(['validated_at' => now()])->save();

        // Mengirim harga yang sama tidak mengubah status validasi.
        $this->actingAs($this->partner)->put(route('partner.prices'), ['drug_id' => $this->drug->id, 'price' => 1200]);
        $this->assertNotNull($price->fresh()->validated_at);

        $this->put(route('partner.prices'), ['drug_id' => $this->drug->id, 'price' => 1500]);
        $this->assertNull($price->fresh()->validated_at);
        $this->assertSame(1, DrugPrice::count());
    }

    public function test_partner_cannot_change_another_pharmacys_price(): void
    {
        $this->makePharmacyPartner();
        $other = Pharmacy::create(['name' => 'Apotek Lain', 'address' => 'Jl. Lain', 'city' => 'Medan']);
        $otherPrice = DrugPrice::create(['drug_id' => $this->drug->id, 'pharmacy_id' => $other->id, 'price' => 500]);

        $this->actingAs($this->partner)->put(route('partner.prices'), [
            'drug_id' => $this->drug->id,
            'price' => 1,
            'pharmacy_id' => $other->id,
        ]);

        $this->assertSame(500, $otherPrice->fresh()->price);
    }

    public function test_partner_sees_and_completes_only_own_orders(): void
    {
        $this->makePharmacyPartner();
        $price = $this->price();
        $this->actingAs($this->user)->post(route('orders.store'), ['price_id' => $price->id, 'quantity' => 2]);
        $order = Order::first();

        $this->actingAs($this->partner)->get(route('partner.index'))->assertSee('Oralit 200 ml');
        $this->post(route('partner.orders.complete', $order->id))->assertRedirect();
        $this->assertSame(Order::COMPLETED, $order->fresh()->status);

        $otherPartner = User::factory()->create();
        $other = Pharmacy::create(['name' => 'Apotek Lain', 'address' => 'Jl. Lain', 'city' => 'Medan']);
        $otherPartner->forceFill(['partner_pharmacy_id' => $other->id])->save();

        $order->refresh()->forceFill(['status' => Order::PLACED])->save();
        $this->actingAs($otherPartner)->post(route('partner.orders.complete', $order->id))->assertNotFound();
        $this->assertSame(Order::PLACED, $order->fresh()->status);
    }

    public function test_provider_partner_update_resets_validation_and_keeps_sponsor_flag(): void
    {
        $provider = $this->provider();

        $this->actingAs($this->partner)->put(route('partner.listing'), [
            'name' => 'Klinik Baru',
            'type' => 'clinic',
            'specialty' => 'Dokter Umum',
            'address' => 'Jl. Uji',
            'city' => 'Bandung',
            'is_sponsored' => '1',
            'sponsored_until' => '2099-01-01',
        ])->assertSessionHasNoErrors();

        $provider->refresh();
        $this->assertSame('Klinik Baru', $provider->name);
        $this->assertNull($provider->validated_at);
        $this->assertFalse($provider->is_sponsored);
        $this->assertNull($provider->sponsored_until);
    }

    public function test_listing_purchase_requires_validation_then_shows_sponsor_until_expired(): void
    {
        $provider = $this->provider(validated: false);

        $this->actingAs($this->partner)->post(route('partner.sponsor'))->assertSessionHasErrors('listing');
        $this->assertSame(0, ListingPayment::count());

        $provider->forceFill(['validated_at' => now()])->save();
        $this->actingAs($this->partner->refresh());

        $this->post(route('partner.sponsor'))->assertSessionHas('success');
        $this->post(route('partner.sponsor'))->assertSessionHas('success', 'Pembayaran sudah tercatat.');

        $this->assertSame(1, ListingPayment::count());
        $this->assertSame(150000, ListingPayment::first()->amount);
        $this->assertSame('2026-12-10', $provider->fresh()->sponsored_until->format('Y-m-d'));

        HealthProvider::create(['name' => 'Aaa Biasa', 'type' => 'doctor', 'specialty' => 'Dokter Umum', 'address' => 'Jl', 'city' => 'Bandung'])
            ->forceFill(['validated_at' => now()])->save();

        $this->actingAs($this->user)->get(route('doctors.index'))
            ->assertSeeInOrder(['Klinik Uji', 'Sponsor', 'Aaa Biasa']);

        $this->travelTo(Carbon::parse('2027-01-01 09:00:00'));

        $this->get(route('doctors.index'))
            ->assertSeeInOrder(['Aaa Biasa', 'Klinik Uji'])
            ->assertDontSee('bukan rekomendasi medis');
    }

    public function test_admin_metrics_show_all_revenue_streams(): void
    {
        $price = $this->price(10000);
        $this->actingAs($this->user)->post(route('orders.store'), ['price_id' => $price->id, 'quantity' => 1]);
        $this->post(route('premium.subscribe'));

        $provider = $this->provider();
        $this->actingAs($this->partner)->post(route('partner.sponsor'));

        $this->actingAs($this->admin)->get(route('admin.premium.index'))
            ->assertOk()
            ->assertSeeInOrder(['Langganan premium', 'Rp 29.000', 'Komisi pembelian obat', 'Rp 500', 'Listing berbayar', 'Rp 150.000']);

        Order::first()->forceFill(['status' => Order::CANCELLED])->save();

        $this->get(route('admin.premium.index'))->assertSeeInOrder(['Komisi pembelian obat', 'Rp 0']);
    }
}
