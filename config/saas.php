<?php

return [

    /*
    | Lama masa uji coba toko baru sejak mendaftar.
    */
    'trial_days' => (int) env('SAAS_TRIAL_DAYS', 14),

    /*
    | Paket langganan bawaan sebelum diubah dari Platform -> Pengaturan Layanan. Batas null
    | berarti tidak dibatasi; harga per bulan (Rupiah) hanya informasi untuk toko, pembayaran
    | tetap dicatat manual oleh admin platform.
    */
    'plans' => [
        'trial' => ['label' => 'Uji Coba', 'price' => null, 'max_users' => 3, 'max_products' => 100],
        'basic' => ['label' => 'Basic', 'price' => null, 'max_users' => 3, 'max_products' => 1000],
        'pro' => ['label' => 'Pro', 'price' => null, 'max_users' => null, 'max_products' => null],
    ],

];
