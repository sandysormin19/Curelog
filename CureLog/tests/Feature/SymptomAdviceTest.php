<?php

namespace Tests\Feature;

use App\Models\Drug;
use App\Models\DrugPrice;
use App\Models\HealthProvider;
use App\Models\Pharmacy;
use App\Models\Symptom;
use App\Models\User;
use Database\Seeders\SampleHealthSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SymptomAdviceTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
    }

    private function profile(User $user, int $age = 40, ?string $conditions = null): void
    {
        $user->healthProfile()->create([
            'birth_date' => now()->subYears($age)->subDay(),
            'gender' => 'female',
            'conditions' => $conditions,
        ]);
    }

    private function drug(array $overrides = []): Drug
    {
        return Drug::create(array_merge([
            'name' => 'Paracetamol',
            'dosage' => '500 mg',
            'package' => 'Strip',
            'is_otc' => true,
        ], $overrides));
    }

    private function symptom(string $name, string $keywords, string $level, array $drugs = [], bool $validated = true): Symptom
    {
        $symptom = Symptom::create([
            'name' => $name,
            'keywords' => $keywords,
            'level' => $level,
            'specialty' => 'Dokter Umum',
            'advice' => 'Informasi '.$name,
            'warning_signs' => 'Tanda bahaya '.$name,
        ]);

        $symptom->drugs()->sync(collect($drugs)->pluck('id'));

        if ($validated) {
            $symptom->forceFill(['validated_at' => now()])->save();
        }

        return $symptom;
    }

    private function check(string $complaint, ?User $as = null)
    {
        return $this->actingAs($as ?? $this->user)->post(route('advice.check'), ['complaint' => $complaint]);
    }

    public function test_guest_is_redirected(): void
    {
        $this->get(route('advice.index'))->assertRedirect(route('login'));
        $this->post(route('advice.check'), ['complaint' => 'demam'])->assertRedirect(route('login'));
        $this->get(route('doctors.index'))->assertRedirect(route('login'));
    }

    public function test_page_always_shows_disclaimer_and_emergency_number(): void
    {
        $this->actingAs($this->user)->get(route('advice.index'))
            ->assertOk()
            ->assertSee('bukan pengganti diagnosis dokter', false)
            ->assertSee('119')
            ->assertSee('Data contoh');
    }

    public function test_self_care_match_shows_advice_drug_and_lowest_validated_price(): void
    {
        $this->profile($this->user);
        $drug = $this->drug();
        $this->symptom('Demam', 'demam, meriang', Symptom::SELF_CARE, [$drug]);

        $pharmacy = Pharmacy::create(['name' => 'Apotek Uji', 'address' => 'Jl. Uji', 'city' => 'Bandung']);
        $other = Pharmacy::create(['name' => 'Apotek Dua', 'address' => 'Jl. Dua', 'city' => 'Bandung']);
        DrugPrice::create(['drug_id' => $drug->id, 'pharmacy_id' => $pharmacy->id, 'price' => 4000])
            ->forceFill(['validated_at' => now()])->save();
        DrugPrice::create(['drug_id' => $drug->id, 'pharmacy_id' => $other->id, 'price' => 100]);

        $this->check('Ibu DEMAMNYA tinggi')
            ->assertOk()
            ->assertSee('Informasi Demam')
            ->assertSee('Tanda bahaya Demam')
            ->assertSee('Paracetamol 500 mg')
            ->assertSee('Mulai Rp 4.000')
            ->assertSee('Tanyakan apoteker atau dokter lebih dulu')
            ->assertSee(route('prices.show', $drug->id));
    }

    public function test_emergency_overrides_everything_and_hides_drugs(): void
    {
        $this->profile($this->user);
        $drug = $this->drug();
        $this->symptom('Demam', 'demam', Symptom::SELF_CARE, [$drug]);
        $this->symptom('Nyeri dada', 'nyeri dada', Symptom::EMERGENCY);

        $this->check('demam dan nyeri dada')
            ->assertOk()
            ->assertSeeInOrder(['Segera cari pertolongan medis', 'Informasi Nyeri dada', 'Apa keluhan yang dirasakan?'])
            ->assertDontSee('Informasi Demam')
            ->assertDontSee('Paracetamol');
    }

    public function test_see_doctor_shows_specialty_link_without_drugs(): void
    {
        $this->profile($this->user);
        $this->symptom('Sakit gigi', 'sakit gigi', Symptom::SEE_DOCTOR);

        $this->check('sakit gigi')
            ->assertOk()
            ->assertSee('Sebaiknya periksa ke dokter')
            ->assertSee('Informasi Sakit gigi')
            ->assertSee(route('doctors.index', ['specialty' => 'Dokter Umum']), false)
            ->assertDontSee('Obat bebas yang umum digunakan');
    }

    public function test_unknown_complaint_points_to_general_doctor(): void
    {
        $this->check('keluhan yang tidak dikenal')
            ->assertOk()
            ->assertSee('Keluhan belum dikenali')
            ->assertSee('Cari Dokter Umum');
    }

    public function test_unvalidated_symptom_is_never_used(): void
    {
        $this->symptom('Demam', 'demam', Symptom::SELF_CARE, [], validated: false);

        $this->check('demam')
            ->assertSee('Keluhan belum dikenali')
            ->assertDontSee('Informasi Demam');
    }

    public function test_prescription_drug_is_never_suggested(): void
    {
        $this->profile($this->user);
        $this->symptom('Demam', 'demam', Symptom::SELF_CARE, [$this->drug(['name' => 'ObatResep', 'is_otc' => false])]);

        $this->check('demam')
            ->assertSee('Informasi Demam')
            ->assertDontSee('ObatResep');
    }

    public function test_drugs_are_hidden_until_profile_can_be_checked(): void
    {
        $this->symptom('Demam', 'demam', Symptom::SELF_CARE, [$this->drug()]);

        $this->check('demam')
            ->assertSee('Informasi Demam')
            ->assertSee('Lengkapi profil kesehatan')
            ->assertDontSee('Paracetamol');
    }

    public function test_drug_below_minimum_age_is_excluded(): void
    {
        $this->profile($this->user, 8);
        $this->symptom('Demam', 'demam', Symptom::SELF_CARE, [$this->drug(['min_age' => 12])]);

        $this->check('demam')
            ->assertSee('tidak disarankan otomatis')
            ->assertSee('Usia di bawah 12 tahun')
            ->assertDontSee('Obat bebas yang umum digunakan');
    }

    public function test_drug_conflicting_with_condition_is_excluded_case_insensitively(): void
    {
        $this->profile($this->user, 60, 'Diabetes, HEPATITIS kronis');
        $this->symptom('Demam', 'demam', Symptom::SELF_CARE, [$this->drug(['avoid_conditions' => 'gangguan hati, hepatitis'])]);

        $this->check('demam')
            ->assertSee('tidak disarankan otomatis')
            ->assertSee('Profil kesehatan mencantumkan hepatitis')
            ->assertDontSee('Obat bebas yang umum digunakan');
    }

    public function test_care_mode_uses_patient_profile_not_caregiver(): void
    {
        $patient = User::factory()->create(['name' => 'Ibu Siti']);
        $this->profile($patient, 70, 'hepatitis');
        $this->profile($this->user, 30);
        $this->user->patients()->attach($patient->id);
        $this->symptom('Demam', 'demam', Symptom::SELF_CARE, [$this->drug(['avoid_conditions' => 'hepatitis'])]);

        $this->actingAs($this->user)->post(route('care.manage', $patient->id));

        $this->post(route('advice.check'), ['complaint' => 'demam'])
            ->assertSee('Disesuaikan dengan profil Ibu Siti')
            ->assertSee('tidak disarankan otomatis');
    }

    public function test_complaint_is_not_stored_and_is_escaped(): void
    {
        $tables = ['symptoms', 'notifications', 'dose_logs'];
        $before = collect($tables)->mapWithKeys(fn ($table) => [$table => DB::table($table)->count()]);

        $this->check('<script>alert(1)</script>')
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false);

        foreach ($before as $table => $count) {
            $this->assertSame($count, DB::table($table)->count());
        }
    }

    public function test_complaint_validation(): void
    {
        $this->check('')->assertSessionHasErrors('complaint');
        $this->check(str_repeat('a', 501))->assertSessionHasErrors('complaint');
    }

    public function test_doctor_search_filters_validated_and_puts_labeled_sponsor_first(): void
    {
        $make = function (string $name, string $specialty, string $city, bool $sponsored = false, bool $validated = true) {
            $provider = HealthProvider::create([
                'name' => $name, 'type' => 'doctor', 'specialty' => $specialty,
                'address' => 'Jl. Uji', 'city' => $city, 'is_sponsored' => $sponsored,
            ]);

            if ($validated) {
                $provider->forceFill(['validated_at' => now()])->save();
            }
        };

        $make('Aaa Biasa', 'Dokter Umum', 'Bandung');
        $make('Zzz Berbayar', 'Dokter Umum', 'Bandung', sponsored: true);
        $make('Beda Kota', 'Dokter Umum', 'Medan');
        $make('Beda Spesialis', 'Dokter Gigi', 'Bandung');
        $make('Belum Valid', 'Dokter Umum', 'Bandung', validated: false);

        $this->actingAs($this->user)
            ->get(route('doctors.index', ['specialty' => 'Dokter Umum', 'city' => 'Bandung']))
            ->assertOk()
            ->assertSeeInOrder(['Zzz Berbayar', 'Sponsor', 'Aaa Biasa'])
            ->assertSee('bukan rekomendasi medis')
            ->assertDontSee('Beda Kota')
            ->assertDontSee('Beda Spesialis')
            ->assertDontSee('Belum Valid');
    }

    public function test_doctor_search_empty_state(): void
    {
        $this->actingAs($this->user)
            ->get(route('doctors.index', ['specialty' => 'Tidak Ada']))
            ->assertOk()
            ->assertSee('Tidak ditemukan');
    }

    public function test_seeded_red_flags_win_and_have_no_drugs(): void
    {
        $this->seed(SampleHealthSeeder::class);
        $this->seed(SampleHealthSeeder::class);
        $this->profile($this->user, 60);

        $this->assertSame(0, Symptom::where('level', Symptom::EMERGENCY)->whereHas('drugs')->count());
        $this->assertSame(0, Symptom::whereNull('validated_at')->count());
        $this->assertSame(0, Drug::whereHas('symptoms', fn ($q) => $q)->where('is_otc', false)->count());

        foreach ([
            'nyeri dada sejak tadi',
            'sesak napas',
            'bicara pelo',
            'tiba-tiba pingsan',
            'muntah darah',
            'sakit kepala hebat',
            'demam dan sesak',
        ] as $complaint) {
            $this->check($complaint)
                ->assertSee('Segera cari pertolongan medis')
                ->assertDontSee('Obat bebas yang umum digunakan');
        }

        $this->check('demam')->assertSee('Paracetamol 500 mg');
        $this->check('diare')->assertSee('Oralit');
        $this->check('maag')->assertSee('Antasida');

        $this->assertSame(0, HealthProvider::where('name', 'not like', '%Contoh%')->count());
    }

    public function test_every_seeded_referral_has_a_provider(): void
    {
        $this->seed(SampleHealthSeeder::class);

        $specialties = HealthProvider::validated()->pluck('specialty');

        Symptom::whereNotNull('specialty')->pluck('specialty')->unique()->each(
            fn ($specialty) => $this->assertTrue($specialties->contains($specialty), $specialty)
        );
    }

    public function test_admin_access_control(): void
    {
        foreach (['admin.symptoms.index', 'admin.symptoms.create', 'admin.providers.index', 'admin.providers.create'] as $name) {
            $this->actingAs($this->user)->get(route($name))->assertForbidden();
        }

        $symptom = $this->symptom('Demam', 'demam', Symptom::SELF_CARE, [], validated: false);
        $this->post(route('admin.symptoms.validate', $symptom))->assertForbidden();

        $this->assertNull($symptom->fresh()->validated_at);
    }

    public function test_admin_manages_symptom_with_revalidation(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $drug = $this->drug();
        $second = $this->drug(['name' => 'Oralit']);

        $data = [
            'name' => 'Demam',
            'keywords' => 'demam',
            'level' => Symptom::SELF_CARE,
            'advice' => 'Istirahat',
            'drugs' => [$drug->id],
        ];

        $this->actingAs($admin)->get(route('admin.symptoms.create'))->assertOk()->assertSee('Paracetamol');
        $this->post(route('admin.symptoms.store'), $data)->assertSessionHasNoErrors();

        $symptom = Symptom::first();
        $this->assertNull($symptom->validated_at);

        $this->get(route('admin.symptoms.index'))->assertOk()->assertSee('Menunggu validasi');
        $this->post(route('admin.symptoms.validate', $symptom));
        $this->assertSame($admin->id, $symptom->fresh()->validated_by);

        $this->get(route('admin.symptoms.edit', $symptom))->assertOk();

        // Menyimpan tanpa perubahan tetap tervalidasi.
        $this->put(route('admin.symptoms.update', $symptom), $data)->assertSessionHasNoErrors();
        $this->assertNotNull($symptom->fresh()->validated_at);

        // Mengganti obat wajib divalidasi ulang.
        $this->put(route('admin.symptoms.update', $symptom), ['drugs' => [$second->id]] + $data)->assertSessionHasNoErrors();
        $this->assertNull($symptom->fresh()->validated_at);

        $this->delete(route('admin.symptoms.destroy', $symptom));
        $this->assertSame(0, Symptom::count());
        $this->assertSame(2, Drug::count());
    }

    public function test_symptom_rules_block_unsafe_configuration(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $otc = $this->drug();
        $prescription = $this->drug(['name' => 'ObatResep', 'is_otc' => false]);
        $base = ['name' => 'Uji', 'keywords' => 'uji', 'advice' => 'Uji'];

        $this->actingAs($admin);

        $this->post(route('admin.symptoms.store'), $base + ['level' => Symptom::EMERGENCY, 'drugs' => [$otc->id]])
            ->assertSessionHasErrors('drugs');
        $this->post(route('admin.symptoms.store'), $base + ['level' => Symptom::SELF_CARE, 'drugs' => [$prescription->id]])
            ->assertSessionHasErrors('drugs.0');
        $this->post(route('admin.symptoms.store'), $base + ['level' => Symptom::SEE_DOCTOR])
            ->assertSessionHasErrors('specialty');

        $this->assertSame(0, Symptom::count());
    }

    public function test_admin_manages_provider_with_revalidation(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $data = ['name' => 'dr. Uji', 'type' => 'doctor', 'specialty' => 'Dokter Umum', 'address' => 'Jl. Uji', 'city' => 'Bandung'];

        $this->actingAs($admin)->get(route('admin.providers.create'))->assertOk();
        $this->post(route('admin.providers.store'), $data + ['is_sponsored' => '1'])->assertSessionHasNoErrors();

        $provider = HealthProvider::first();
        $this->assertTrue($provider->is_sponsored);
        $this->assertNull($provider->validated_at);

        $this->post(route('admin.providers.validate', $provider));
        $this->assertNotNull($provider->fresh()->validated_at);

        $this->get(route('admin.providers.index'))->assertOk()->assertSee('dr. Uji');
        $this->get(route('admin.providers.edit', $provider))->assertOk();

        // Mencabut status sponsor mengubah data, jadi perlu validasi ulang.
        $this->put(route('admin.providers.update', $provider), $data)->assertSessionHasNoErrors();
        $this->assertFalse($provider->fresh()->is_sponsored);
        $this->assertNull($provider->fresh()->validated_at);

        $this->post(route('admin.providers.store'), ['type' => 'x'])->assertSessionHasErrors(['name', 'type', 'specialty', 'address', 'city']);

        $this->delete(route('admin.providers.destroy', $provider));
        $this->assertSame(0, HealthProvider::count());
    }

    public function test_admin_can_mark_drug_as_otc_with_restrictions(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($admin)->post(route('admin.drugs.store'), [
            'name' => 'Oralit',
            'dosage' => '200 ml',
            'package' => 'Sachet',
            'is_otc' => '1',
            'min_age' => '12',
            'avoid_conditions' => 'gagal ginjal',
        ])->assertSessionHasNoErrors();

        $drug = Drug::first();
        $this->assertTrue($drug->is_otc);
        $this->assertSame(12, $drug->min_age);

        // Checkbox yang dikosongkan mencabut status obat bebas.
        $this->put(route('admin.drugs.update', $drug), [
            'name' => 'Oralit',
            'dosage' => '200 ml',
            'package' => 'Sachet',
        ])->assertSessionHasNoErrors();

        $this->assertFalse($drug->fresh()->is_otc);
    }
}
