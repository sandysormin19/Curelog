<?php

namespace Database\Seeders;

use App\Models\Drug;
use App\Models\DrugPrice;
use App\Models\HealthProvider;
use App\Models\Pharmacy;
use App\Models\Symptom;
use Illuminate\Database\Seeder;

/**
 * Data contoh untuk demo. Isinya informasi umum yang belum ditinjau apoteker
 * sungguhan, dan nama dokter serta fasilitas kesehatannya fiktif.
 */
class SampleHealthSeeder extends Seeder
{
    public function run(): void
    {
        if (! Pharmacy::where('name', 'like', 'Apotek Contoh%')->exists()) {
            $this->call(SampleCatalogSeeder::class);
        }

        $drugs = $this->seedDrugs();
        $this->seedSymptoms($drugs);
        $this->seedProviders();
    }

    private function seedDrugs(): array
    {
        $note = 'Ikuti aturan pakai pada kemasan atau tanyakan apoteker.';
        $package = 'Strip isi 10 tablet';

        $paracetamol = Drug::firstOrCreate(['name' => 'Paracetamol', 'dosage' => '500 mg', 'package' => $package]);
        $paracetamol->update([
            'is_otc' => true,
            'min_age' => 12,
            'avoid_conditions' => 'gangguan hati, penyakit hati, hepatitis, sirosis',
            'usage_note' => $note,
        ]);

        $antacid = Drug::firstOrCreate(['name' => 'Antasida', 'dosage' => 'kombinasi', 'package' => $package]);
        $antacid->update([
            'is_otc' => true,
            'min_age' => 12,
            'avoid_conditions' => 'gagal ginjal, penyakit ginjal, gangguan ginjal',
            'usage_note' => $note,
        ]);

        $oralit = Drug::firstOrCreate(['name' => 'Oralit', 'dosage' => '200 ml', 'package' => 'Sachet']);
        $oralit->update([
            'is_otc' => true,
            'avoid_conditions' => 'gagal ginjal, penyakit ginjal, gangguan ginjal',
            'usage_note' => $note,
        ]);

        $pharmacies = Pharmacy::where('name', 'like', 'Apotek Contoh%')->orderBy('id')->get();

        foreach ([[$antacid, [7500, 8200, 7000]], [$oralit, [1500, 1800, 1400]]] as [$drug, $prices]) {
            foreach ($prices as $index => $price) {
                $row = DrugPrice::updateOrCreate(
                    ['drug_id' => $drug->id, 'pharmacy_id' => $pharmacies[$index]->id],
                    ['price' => $price]
                );

                $row->forceFill(['validated_at' => now()])->save();
            }
        }

        return compact('paracetamol', 'antacid', 'oralit');
    }

    private function seedSymptoms(array $drugs): void
    {
        $rows = [
            // Tanda bahaya: tidak boleh punya saran obat.
            ['Nyeri dada', 'nyeri dada, sakit dada, dada sakit, dada terasa berat, dada sesak', Symptom::EMERGENCY, null,
                'Nyeri dada bisa berkaitan dengan masalah jantung.', null, []],
            ['Sesak napas', 'sesak, susah bernapas, sulit bernapas, napas berat', Symptom::EMERGENCY, null,
                'Sesak napas perlu segera diperiksa.', null, []],
            ['Tanda stroke', 'bicara pelo, wajah mencong, mulut mencong, lemah sebelah, lumpuh, kebas sebelah', Symptom::EMERGENCY, null,
                'Tanda ini bisa berkaitan dengan stroke, dan penanganannya sangat bergantung pada waktu.', null, []],
            ['Penurunan kesadaran', 'pingsan, tidak sadar, kejang', Symptom::EMERGENCY, null,
                'Penurunan kesadaran atau kejang perlu pertolongan segera.', null, []],
            ['Perdarahan', 'muntah darah, bab hitam, bab darah, berak darah, perdarahan', Symptom::EMERGENCY, null,
                'Perdarahan perlu segera diperiksa.', null, []],
            ['Sakit kepala hebat', 'sakit kepala hebat, sakit kepala parah, sakit kepala mendadak', Symptom::EMERGENCY, null,
                'Sakit kepala hebat yang muncul mendadak perlu segera diperiksa.', null, []],
            // Perlu ke dokter.
            ['Tekanan darah tinggi', 'tensi tinggi, tekanan darah tinggi, darah tinggi, hipertensi', Symptom::SEE_DOCTOR, 'Penyakit Dalam',
                'Tekanan darah yang tinggi perlu dipantau dan ditangani dokter.', 'disertai nyeri dada, sesak napas, atau sakit kepala hebat.', []],
            ['Gula darah tinggi', 'gula darah, kencing manis, diabetes, kesemutan', Symptom::SEE_DOCTOR, 'Penyakit Dalam',
                'Keluhan terkait gula darah perlu diperiksa dan dipantau dokter.', 'disertai lemas berat, bingung, atau penurunan kesadaran.', []],
            ['Sakit gigi', 'sakit gigi, gigi sakit, gigi berlubang, gusi bengkak', Symptom::SEE_DOCTOR, 'Dokter Gigi',
                'Sakit gigi umumnya perlu diperiksa dokter gigi untuk mengetahui penyebabnya.', 'disertai bengkak di wajah, demam, atau sulit menelan.', []],
            ['Ruam dan gatal', 'ruam, gatal, biduran, bentol', Symptom::SEE_DOCTOR, 'Kulit dan Kelamin',
                'Ruam atau gatal yang menetap sebaiknya diperiksa dokter.', 'disertai bengkak di wajah atau bibir, atau sesak napas.', []],
            ['Nyeri sendi', 'nyeri sendi, sendi bengkak, sendi sakit, asam urat', Symptom::SEE_DOCTOR, 'Penyakit Dalam',
                'Nyeri sendi yang menetap sebaiknya diperiksa untuk mengetahui penyebabnya.', 'sendi tampak merah, panas, dan sangat nyeri disertai demam.', []],
            // Perawatan mandiri.
            ['Demam', 'demam, panas badan, badan panas, meriang', Symptom::SELF_CARE, 'Dokter Umum',
                'Perbanyak istirahat dan minum air yang cukup.', 'demam lebih dari 3 hari, sangat tinggi, disertai ruam, kaku leher, atau sesak napas.', ['paracetamol']],
            ['Sakit kepala ringan', 'sakit kepala, pusing, kepala pusing', Symptom::SELF_CARE, 'Dokter Umum',
                'Beristirahatlah di tempat yang tenang dan minum air yang cukup.', 'sakitnya hebat atau mendadak, tidak membaik, atau disertai muntah, gangguan penglihatan, atau kelemahan anggota badan.', ['paracetamol']],
            ['Maag', 'maag, perih lambung, nyeri ulu hati, kembung, asam lambung', Symptom::SELF_CARE, 'Penyakit Dalam',
                'Makan dalam porsi kecil dan teratur, serta hindari makanan pedas, asam, dan kopi.', 'nyeri menjalar ke dada atau lengan, muntah darah, BAB hitam, atau berat badan turun.', ['antacid']],
            ['Diare', 'diare, mencret, buang air terus', Symptom::SELF_CARE, 'Dokter Umum',
                'Cegah kekurangan cairan dengan banyak minum.', 'lebih dari 2 hari, BAB berdarah, sangat lemas, jarang buang air kecil, atau terjadi pada lansia dengan penyakit kronis.', ['oralit']],
            ['Batuk pilek ringan', 'batuk, pilek, flu, hidung tersumbat', Symptom::SELF_CARE, 'Dokter Umum',
                'Perbanyak istirahat dan minum air hangat.', 'lebih dari 2 minggu, batuk berdarah, demam tinggi, atau sesak napas.', []],
        ];

        foreach ($rows as [$name, $keywords, $level, $specialty, $advice, $warning, $drugKeys]) {
            $symptom = Symptom::updateOrCreate(
                ['name' => $name],
                compact('keywords', 'level', 'specialty', 'advice') + ['warning_signs' => $warning]
            );

            $symptom->drugs()->sync(array_map(fn (string $key) => $drugs[$key]->id, $drugKeys));
            $symptom->forceFill(['validated_at' => now()])->save();
        }
    }

    private function seedProviders(): void
    {
        $rows = [
            ['dr. Contoh Pratama', 'doctor', 'Dokter Umum', 'Jl. Contoh Raya No. 5', 'Jakarta Selatan', false, -6.2600, 106.8150],
            ['Klinik Contoh Keluarga', 'clinic', 'Dokter Umum', 'Jl. Contoh Tengah No. 20', 'Jakarta Selatan', true, -6.2450, 106.8050],
            ['dr. Contoh Wijaya', 'doctor', 'Dokter Umum', 'Jl. Contoh Utara No. 9', 'Bandung', false, -6.8950, 107.6150],
            ['dr. Contoh Santoso, Sp.PD', 'doctor', 'Penyakit Dalam', 'Jl. Contoh Barat No. 11', 'Jakarta Selatan', false, -6.2850, 106.7850],
            ['RS Contoh Sejahtera', 'hospital', 'Penyakit Dalam', 'Jl. Contoh Timur No. 1', 'Bandung', true, -6.9250, 107.6450],
            ['drg. Contoh Lestari', 'doctor', 'Dokter Gigi', 'Jl. Contoh Raya No. 30', 'Jakarta Selatan', false, -6.2650, 106.8080],
            ['dr. Contoh Maharani, Sp.DVE', 'doctor', 'Kulit dan Kelamin', 'Jl. Contoh Utara No. 15', 'Bandung', false, -6.9050, 107.6050],
        ];

        foreach ($rows as [$name, $type, $specialty, $address, $city, $sponsored, $latitude, $longitude]) {
            $provider = HealthProvider::updateOrCreate(
                ['name' => $name],
                compact('type', 'specialty', 'address', 'city', 'latitude', 'longitude') + ['is_sponsored' => $sponsored]
            );

            $provider->forceFill(['validated_at' => now()])->save();
        }
    }
}
