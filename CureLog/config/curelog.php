<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Sample Prices
    |--------------------------------------------------------------------------
    |
    | Selama true, halaman harga menampilkan pemberitahuan bahwa datanya adalah
    | contoh. Matikan hanya jika seluruh harga sudah berasal dari apotek sungguhan.
    |
    */

    'sample_prices' => env('CURELOG_SAMPLE_PRICES', true),

    /*
    |--------------------------------------------------------------------------
    | Sample Health Data
    |--------------------------------------------------------------------------
    |
    | Selama true, halaman saran keluhan dan dokter menampilkan pemberitahuan
    | bahwa datanya contoh. Matikan hanya setelah isinya ditinjau apoteker
    | sungguhan dan data dokternya nyata.
    |
    */

    'sample_health' => env('CURELOG_SAMPLE_HEALTH', true),

    /*
    |--------------------------------------------------------------------------
    | Premium
    |--------------------------------------------------------------------------
    |
    | Harga dan batas paket. Pembayarannya masih simulasi.
    |
    */

    'premium' => [
        'price' => (int) env('CURELOG_PREMIUM_PRICE', 29000),
        'days' => 30,
        'free_medications' => 3,
        'free_caregivers' => 1,
    ],

    /*
    |--------------------------------------------------------------------------
    | Partner Revenue
    |--------------------------------------------------------------------------
    |
    | Komisi pembelian obat dan harga listing berbayar. Keduanya masih simulasi.
    |
    */

    'commission_percent' => (int) env('CURELOG_COMMISSION_PERCENT', 5),

    'listing' => [
        'price' => (int) env('CURELOG_LISTING_PRICE', 150000),
        'days' => 30,
    ],

];
