<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Path Gambar QRIS
    |--------------------------------------------------------------------------
    | Path relatif terhadap folder public/. Ganti di .env jika perlu
    | tanpa mengubah kode (QRIS_IMAGE_PATH=assets/qris.png).
    */
    'qris_image' => env('QRIS_IMAGE_PATH', 'assets/qris.png'),

    /*
    |--------------------------------------------------------------------------
    | Nama Merchant
    |--------------------------------------------------------------------------
    */
    'merchant_name' => env('MERCHANT_NAME', 'ARTIV Official'),
];