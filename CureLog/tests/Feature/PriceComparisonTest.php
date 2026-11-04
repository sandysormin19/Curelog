<?php

namespace Tests\Feature;

use App\Models\Drug;
use App\Models\DrugPrice;
use App\Models\Pharmacy;
use App\Models\User;
use Database\Seeders\SampleCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PriceComparisonTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
    }

    private function drug(string $name = 'Metformin'): Drug
    {
        return Drug::create(['name' => $name, 'dosage' => '500 mg', 'package' => 'Strip isi 10 tablet']);
    }

    private function pharmacy(string $name, string $city = 'Bandung'): Pharmacy
    {
        return Pharmacy::create(['name' => $name, 'address' => 'Jl. Uji 1', 'city' => $city]);
    }

    private function price(Drug $drug, Pharmacy $pharmacy, int $price, bool $validated = true): DrugPrice
    {
        $row = DrugPrice::create(['drug_id' => $drug->id, 'pharmacy_id' => $pharmacy->id, 'price' => $price]);

        if ($validated) {
            $row->forceFill(['validated_at' => now()])->save();
        }

        return $row;
    }

    public function test_guest_is_redirected(): void
    {
        $this->get(route('prices.index'))->assertRedirect(route('login'));
    }

    public function test_index_shows_lowest_and_average_of_validated_prices_only(): void
    {
        $drug = $this->drug();
        $this->price($drug, $this->pharmacy('A'), 8000);
        $this->price($drug, $this->pharmacy('B'), 10000);
        $this->price($drug, $this->pharmacy('C'), 1000, validated: false);

        $this->actingAs($this->user)->get(route('prices.index'))
            ->assertOk()
            ->assertSee('Rp 8.000')
            ->assertSee('Rp 9.000')
            ->assertSee('Bandingkan 2 apotek')
            ->assertDontSee('Rp 1.000');
    }

    public function test_drug_without_validated_price_is_hidden(): void
    {
        $this->price($this->drug('Rahasia'), $this->pharmacy('A'), 5000, validated: false);

        $this->actingAs($this->user)->get(route('prices.index'))
            ->assertOk()
            ->assertSee('Harga tidak ditemukan')
            ->assertDontSee('Rahasia');
    }

    public function test_search_is_case_insensitive_and_partial(): void
    {
        $pharmacy = $this->pharmacy('A');
        $this->price($this->drug('Metformin'), $pharmacy, 8000);
        $this->price($this->drug('Amlodipine'), $pharmacy, 9000);

        $this->actingAs($this->user)->get(route('prices.index', ['q' => 'metfor']))
            ->assertOk()
            ->assertSee('Metformin')
            ->assertDontSee('Amlodipine');
    }

    public function test_city_filter_changes_statistics_and_cities_exclude_unvalidated(): void
    {
        $drug = $this->drug();
        $this->price($drug, $this->pharmacy('A', 'Bandung'), 8000);
        $this->price($drug, $this->pharmacy('B', 'Jakarta'), 12000);
        $this->price($drug, $this->pharmacy('C', 'Medan'), 3000, validated: false);

        $response = $this->actingAs($this->user)->get(route('prices.index', ['city' => 'Jakarta']));

        $response->assertOk()
            ->assertSee('Rp 12.000')
            ->assertDontSee('Rp 8.000')
            ->assertSee('Bandingkan 1 apotek')
            ->assertSee('>Bandung<', false)
            ->assertDontSee('>Medan<', false);
    }

    public function test_array_query_is_rejected_instead_of_crashing(): void
    {
        $this->actingAs($this->user)
            ->get('/prices?q[]=x')
            ->assertRedirect();
    }

    public function test_detail_sorts_cheapest_first_with_statistics(): void
    {
        $drug = $this->drug();
        $this->price($drug, $this->pharmacy('Mahal'), 12000);
        $this->price($drug, $this->pharmacy('Murah'), 8000);
        $this->price($drug, $this->pharmacy('Tengah'), 10000);
        $this->price($drug, $this->pharmacy('Belum'), 500, validated: false);

        $this->actingAs($this->user)->get(route('prices.show', $drug))
            ->assertOk()
            ->assertSeeInOrder(['Murah', 'Rp 8.000', 'Termurah', 'Tengah', 'Rp 10.000', 'Mahal', 'Rp 12.000'])
            ->assertSee('Rp 4.000')
            ->assertDontSee('Belum<', false);
    }

    public function test_every_tied_lowest_price_is_marked(): void
    {
        $drug = $this->drug();
        $this->price($drug, $this->pharmacy('A'), 8000);
        $this->price($drug, $this->pharmacy('B'), 8000);

        $content = $this->actingAs($this->user)->get(route('prices.show', $drug))->getContent();

        $this->assertSame(2, substr_count($content, 'Termurah'));
    }

    public function test_detail_with_city_without_prices_shows_empty_state(): void
    {
        $drug = $this->drug();
        $this->price($drug, $this->pharmacy('A', 'Bandung'), 8000);

        $this->actingAs($this->user)->get(route('prices.show', ['drug' => $drug->id, 'city' => 'Surabaya']))
            ->assertOk()
            ->assertSee('Belum ada harga');
    }

    public function test_sample_notice_shows_and_hides_map_link_until_real_data(): void
    {
        $drug = $this->drug();
        $this->price($drug, $this->pharmacy('A'), 8000);

        $this->actingAs($this->user)->get(route('prices.index'))->assertSee('Data contoh');
        $this->get(route('prices.show', $drug))
            ->assertSee('Data contoh')
            ->assertDontSee('Lihat di peta');

        config(['curelog.sample_prices' => false]);

        $this->get(route('prices.show', $drug))
            ->assertDontSee('Data contoh')
            ->assertSee('Lihat di peta');
    }

    public function test_low_stock_links_to_price_comparison(): void
    {
        $medication = $this->user->medications()->create([
            'name' => 'Metformin',
            'dosage' => '500 mg',
            'units_per_dose' => 1,
            'stock_quantity' => 2,
            'stock_unit' => 'tablet',
        ]);
        $medication->schedules()->create(['time' => '23:59']);

        $this->actingAs($this->user)->get(route('medications.index'))
            ->assertSee(route('prices.index', ['q' => 'Metformin']));

        $this->artisan('reminders:send')->assertSuccessful();

        $this->assertSame(
            route('prices.index', ['q' => 'Metformin'], false),
            $this->user->notifications()->first()->data['path']
        );
    }

    public function test_sample_seeder_is_repeatable_and_leaves_one_pending(): void
    {
        $this->seed(SampleCatalogSeeder::class);
        $this->seed(SampleCatalogSeeder::class);

        $this->assertSame(5, Pharmacy::count());
        $this->assertSame(6, Drug::count());
        $this->assertSame(1, DrugPrice::whereNull('validated_at')->count());
        $this->assertSame(0, Pharmacy::where('name', 'not like', 'Apotek Contoh%')->count());
    }
}
