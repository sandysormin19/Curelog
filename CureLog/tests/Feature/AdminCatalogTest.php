<?php

namespace Tests\Feature;

use App\Models\Drug;
use App\Models\DrugPrice;
use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCatalogTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['name' => 'Apoteker Ani']);
        $this->admin->forceFill(['is_admin' => true])->save();
        $this->user = User::factory()->create();
    }

    private function catalog(): array
    {
        return [
            Drug::create(['name' => 'Metformin', 'dosage' => '500 mg', 'package' => 'Strip isi 10 tablet']),
            Pharmacy::create(['name' => 'Apotek Uji', 'address' => 'Jl. Uji 1', 'city' => 'Bandung']),
        ];
    }

    private function storedPrice(int $amount = 8000): DrugPrice
    {
        [$drug, $pharmacy] = $this->catalog();

        return DrugPrice::create(['drug_id' => $drug->id, 'pharmacy_id' => $pharmacy->id, 'price' => $amount]);
    }

    public function test_is_admin_defaults_to_false_and_cannot_be_mass_assigned(): void
    {
        $this->assertFalse($this->user->fresh()->is_admin);

        $this->post(route('register'), [
            'name' => 'Penyusup',
            'email' => 'penyusup@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'is_admin' => '1',
        ]);
        $this->assertFalse(User::where('email', 'penyusup@example.test')->first()->is_admin);

        $this->actingAs($this->user)->put(route('profile.update'), [
            'name' => 'Biasa',
            'email' => $this->user->email,
            'is_admin' => '1',
        ]);
        $this->assertFalse($this->user->fresh()->is_admin);
    }

    public function test_regular_user_and_guest_cannot_access_admin(): void
    {
        $price = $this->storedPrice();
        $routes = [
            ['get', route('admin.home')],
            ['get', route('admin.prices.index')],
            ['get', route('admin.drugs.index')],
            ['get', route('admin.pharmacies.index')],
            ['post', route('admin.prices.validate', $price)],
            ['delete', route('admin.prices.destroy', $price)],
            ['delete', route('admin.drugs.destroy', $price->drug_id)],
            ['delete', route('admin.pharmacies.destroy', $price->pharmacy_id)],
        ];

        foreach ($routes as [$method, $url]) {
            $this->$method($url)->assertRedirect(route('login'));
        }

        foreach ($routes as [$method, $url]) {
            $this->actingAs($this->user)->$method($url)->assertForbidden();
        }

        $this->assertNull($price->fresh()->validated_at);
        $this->assertSame(1, Drug::count());
    }

    public function test_admin_link_only_visible_to_admin(): void
    {
        $this->actingAs($this->user)->get(route('prices.index'))->assertDontSee(route('admin.home'));
        $this->actingAs($this->admin)->get(route('prices.index'))->assertSee(route('admin.home'));
        $this->get(route('admin.home'))->assertRedirect('/admin/prices');
    }

    public function test_admin_can_manage_drugs(): void
    {
        $this->actingAs($this->admin)->get(route('admin.drugs.create'))->assertOk();

        $this->post(route('admin.drugs.store'), [
            'name' => 'Metformin',
            'dosage' => '500 mg',
            'package' => 'Strip isi 10 tablet',
        ])->assertRedirect(route('admin.drugs.index'));

        $drug = Drug::first();

        $this->get(route('admin.drugs.index'))->assertOk()->assertSee('Metformin 500 mg');
        $this->get(route('admin.drugs.edit', $drug))->assertOk()->assertSee('value="Metformin"', false);

        $this->put(route('admin.drugs.update', $drug), [
            'name' => 'Metformin',
            'dosage' => '850 mg',
            'package' => 'Strip isi 10 tablet',
        ])->assertSessionHasNoErrors();

        $this->assertSame('850 mg', $drug->fresh()->dosage);

        $this->delete(route('admin.drugs.destroy', $drug));
        $this->assertSame(0, Drug::count());
    }

    public function test_duplicate_drug_is_rejected_but_saving_itself_is_allowed(): void
    {
        [$drug] = $this->catalog();
        $data = ['name' => 'Metformin', 'dosage' => '500 mg', 'package' => 'Strip isi 10 tablet'];

        $this->actingAs($this->admin)->post(route('admin.drugs.store'), $data)->assertSessionHasErrors('name');
        $this->put(route('admin.drugs.update', $drug), $data)->assertSessionHasNoErrors();

        $this->assertSame(1, Drug::count());
    }

    public function test_admin_can_manage_pharmacies_and_delete_cascades(): void
    {
        $this->actingAs($this->admin)->post(route('admin.pharmacies.store'), [
            'name' => 'Apotek Baru',
            'address' => 'Jl. Baru 1',
            'city' => 'Medan',
        ])->assertRedirect(route('admin.pharmacies.index'));

        $this->get(route('admin.pharmacies.index'))->assertOk()->assertSee('Apotek Baru');

        $price = $this->storedPrice();
        $pharmacy = $price->pharmacy;

        $this->get(route('admin.pharmacies.edit', $pharmacy))->assertOk();
        $this->put(route('admin.pharmacies.update', $pharmacy), [
            'name' => 'Apotek Uji',
            'address' => 'Jl. Ganti 2',
            'city' => 'Bandung',
        ])->assertSessionHasNoErrors();
        $this->assertSame('Jl. Ganti 2', $pharmacy->fresh()->address);

        $this->delete(route('admin.pharmacies.destroy', $pharmacy));
        $this->assertSame(0, DrugPrice::count());
    }

    public function test_new_price_stays_hidden_until_validated(): void
    {
        [$drug, $pharmacy] = $this->catalog();

        $this->actingAs($this->admin)->get(route('admin.prices.create'))->assertOk();

        $this->post(route('admin.prices.store'), [
            'drug_id' => $drug->id,
            'pharmacy_id' => $pharmacy->id,
            'price' => '8500',
        ])->assertRedirect(route('admin.prices.index'));

        $price = DrugPrice::first();
        $this->assertNull($price->validated_at);

        $this->get(route('admin.prices.index'))->assertSee('Menunggu validasi');

        $this->actingAs($this->user)->get(route('prices.index'))->assertDontSee('Rp 8.500');

        $this->actingAs($this->admin)
            ->post(route('admin.prices.validate', $price))
            ->assertRedirect(route('admin.prices.index'));

        $price->refresh();
        $this->assertNotNull($price->validated_at);
        $this->assertSame($this->admin->id, $price->validated_by);

        $this->get(route('admin.prices.index'))->assertSee('Tervalidasi')->assertSee('Apoteker Ani');
        $this->actingAs($this->user)->get(route('prices.index'))->assertSee('Rp 8.500');
    }

    public function test_changing_price_requires_revalidation_but_resaving_does_not(): void
    {
        $price = $this->storedPrice(8000);
        $price->forceFill(['validated_at' => now(), 'validated_by' => $this->admin->id])->save();
        $data = ['drug_id' => $price->drug_id, 'pharmacy_id' => $price->pharmacy_id];

        $this->actingAs($this->admin)
            ->put(route('admin.prices.update', $price), $data + ['price' => '8000'])
            ->assertSessionHasNoErrors();
        $this->assertNotNull($price->fresh()->validated_at);

        $this->put(route('admin.prices.update', $price), $data + ['price' => '9000'])
            ->assertSessionHasNoErrors();

        $price->refresh();
        $this->assertSame(9000, $price->price);
        $this->assertNull($price->validated_at);
        $this->assertNull($price->validated_by);
    }

    public function test_price_validation_rules(): void
    {
        $price = $this->storedPrice();
        $data = ['drug_id' => $price->drug_id, 'pharmacy_id' => $price->pharmacy_id];

        $this->actingAs($this->admin);

        $this->post(route('admin.prices.store'), $data + ['price' => '8000'])->assertSessionHasErrors('drug_id');
        $this->put(route('admin.prices.update', $price), $data + ['price' => '0'])->assertSessionHasErrors('price');
        $this->put(route('admin.prices.update', $price), $data + ['price' => '8.5'])->assertSessionHasErrors('price');
        $this->post(route('admin.prices.store'), ['drug_id' => 999, 'pharmacy_id' => 999, 'price' => '100'])
            ->assertSessionHasErrors(['drug_id', 'pharmacy_id']);

        $this->assertSame(1, DrugPrice::count());
    }

    public function test_price_form_explains_when_catalog_is_empty(): void
    {
        $this->actingAs($this->admin)->get(route('admin.prices.create'))
            ->assertOk()
            ->assertSee('Tambahkan minimal satu obat');
    }

    public function test_pending_filter_shows_only_unvalidated(): void
    {
        $price = $this->storedPrice();
        $other = Drug::create(['name' => 'Amlodipine', 'dosage' => '5 mg', 'package' => 'Strip']);
        $validated = DrugPrice::create(['drug_id' => $other->id, 'pharmacy_id' => $price->pharmacy_id, 'price' => 100]);
        $validated->forceFill(['validated_at' => now()])->save();

        $this->actingAs($this->admin)->get(route('admin.prices.index', ['status' => 'pending']))
            ->assertOk()
            ->assertSee('Metformin')
            ->assertDontSee('Amlodipine');

        $this->get(route('admin.prices.index'))->assertSeeInOrder(['Metformin', 'Amlodipine']);
    }

    public function test_make_admin_command(): void
    {
        $this->artisan('curelog:make-admin', ['email' => $this->user->email])->assertSuccessful();
        $this->assertTrue($this->user->fresh()->is_admin);

        $this->artisan('curelog:make-admin', ['email' => 'tidak-ada@example.test'])->assertFailed();
    }
}
