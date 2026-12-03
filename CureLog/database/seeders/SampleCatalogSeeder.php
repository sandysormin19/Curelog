<?php

namespace Database\Seeders;

use App\Models\Drug;
use App\Models\DrugPrice;
use App\Models\Pharmacy;
use Illuminate\Database\Seeder;

/**
 * Data contoh untuk demo. Nama apotek, alamat, dan harga semuanya fiktif.
 */
class SampleCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $pharmacies = collect([
            ['Apotek Contoh Sehat', 'Jl. Contoh Raya No. 1', 'Jakarta Selatan', -6.2615, 106.8106],
            ['Apotek Contoh Keluarga', 'Jl. Contoh Tengah No. 12', 'Jakarta Selatan', -6.2440, 106.8000],
            ['Apotek Contoh Sentosa', 'Jl. Contoh Barat No. 7', 'Jakarta Selatan', -6.2900, 106.7800],
            ['Apotek Contoh Medika', 'Jl. Contoh Utara No. 3', 'Bandung', -6.9000, 107.6100],
            ['Apotek Contoh Prima', 'Jl. Contoh Timur No. 21', 'Bandung', -6.9300, 107.6500],
        ])->map(fn (array $row) => Pharmacy::updateOrCreate(
            ['name' => $row[0]],
            ['address' => $row[1], 'city' => $row[2], 'latitude' => $row[3], 'longitude' => $row[4]]
        ));

        // Harga per kemasan, urut sesuai daftar apotek; null berarti apotek itu tidak menjualnya.
        $catalog = [
            ['Metformin', '500 mg', 'Strip isi 10 tablet', [8500, 9200, 7800, 8900, 9500]],
            ['Amlodipine', '5 mg', 'Strip isi 10 tablet', [12500, 11800, 13000, 12200, null]],
            ['Simvastatin', '10 mg', 'Strip isi 10 tablet', [14000, 15500, null, 13500, 14800]],
            ['Captopril', '25 mg', 'Strip isi 10 tablet', [6500, 7000, 6200, null, 6800]],
            ['Glimepiride', '2 mg', 'Strip isi 10 tablet', [21000, 19500, 22500, 20500, 21500]],
            ['Paracetamol', '500 mg', 'Strip isi 10 tablet', [4500, 5000, 4200, 4800, 5200]],
        ];

        foreach ($catalog as [$name, $dosage, $package, $prices]) {
            $drug = Drug::firstOrCreate(['name' => $name, 'dosage' => $dosage, 'package' => $package]);

            foreach ($prices as $index => $price) {
                if ($price === null) {
                    continue;
                }

                $row = DrugPrice::updateOrCreate(
                    ['drug_id' => $drug->id, 'pharmacy_id' => $pharmacies[$index]->id],
                    ['price' => $price]
                );

                $row->forceFill(['validated_at' => now()])->save();
            }
        }

        // Satu harga dibiarkan belum divalidasi untuk memperagakan alur apoteker.
        DrugPrice::whereHas('drug', fn ($query) => $query->where('name', 'Paracetamol'))
            ->where('pharmacy_id', $pharmacies[4]->id)
            ->update(['validated_at' => null]);
    }
}
