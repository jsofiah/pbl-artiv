<?php

use App\Models\BlacklistKeyword;
use App\Models\ExpressFee;
use App\Models\GalleryItem;
use App\Models\Product;
use App\Models\ProductTier;
use App\Models\User;

return [
    'tabs' => [
        'akun' => [
            'label'          => 'Akun',
            'model'          => User::class,
            'target_type'    => 'user',
            'name_column'    => 'full_name',
            'search_columns' => ['full_name', 'username', 'email'],
            'columns'        => [
                ['key' => 'full_name',  'label' => 'Nama',            'type' => 'text'],
                ['key' => 'username',   'label' => 'Username',        'type' => 'text'],
                ['key' => 'email',      'label' => 'Email',           'type' => 'text'],
                ['key' => 'role',       'label' => 'Role',            'type' => 'badge'],
                ['key' => 'deleted_at', 'label' => 'Diarsipkan Pada', 'type' => 'datetime'],
            ],
        ],
        'katalog' => [
            'label'          => 'Katalog',
            'model'          => Product::class,
            'target_type'    => 'product',
            'name_column'    => 'name',
            'search_columns' => ['name', 'description'],
            'columns'        => [
                ['key' => 'name',       'label' => 'Nama Katalog',    'type' => 'text'],
                ['key' => 'price',      'label' => 'Harga Dasar',     'type' => 'currency'],
                ['key' => 'is_active',  'label' => 'Status',          'type' => 'boolean'],
                ['key' => 'deleted_at', 'label' => 'Diarsipkan Pada', 'type' => 'datetime'],
            ],
        ],
        'tier' => [
            'label'          => 'Tier Katalog',
            'model'          => ProductTier::class,
            'target_type'    => 'product_tier',
            'name_column'    => 'name',
            'search_columns' => ['name', 'description'],
            'columns'        => [
                ['key' => 'name',       'label' => 'Nama Tier',       'type' => 'text'],
                ['key' => 'product',    'label' => 'Katalog Induk',   'type' => 'relation', 'relation' => 'product', 'relation_field' => 'name'],
                ['key' => 'price',      'label' => 'Harga',           'type' => 'currency'],
                ['key' => 'is_active',  'label' => 'Status',          'type' => 'boolean'],
                ['key' => 'deleted_at', 'label' => 'Diarsipkan Pada', 'type' => 'datetime'],
            ],
        ],
        'galeri' => [
            'label'          => 'Galeri',
            'model'          => GalleryItem::class,
            'target_type'    => 'gallery_item',
            'name_column'    => 'title',
            'search_columns' => ['title', 'description'],
            'columns'        => [
                ['key' => 'display_url', 'label' => 'Preview',         'type' => 'image'],
                ['key' => 'title',       'label' => 'Judul',           'type' => 'text'],
                ['key' => 'product',     'label' => 'Katalog',         'type' => 'relation', 'relation' => 'product', 'relation_field' => 'name'],
                ['key' => 'order',       'label' => 'Kode Order',      'type' => 'relation', 'relation' => 'order',   'relation_field' => 'order_code', 'prefix' => '#'],
                ['key' => 'is_active',   'label' => 'Status',          'type' => 'boolean'],
                ['key' => 'deleted_at',  'label' => 'Diarsipkan Pada', 'type' => 'datetime'],
            ],
        ],
        'harga-express' => [
            'label'          => 'Harga Express',
            'model'          => ExpressFee::class,
            'target_type'    => 'express_fee',
            'name_column'    => 'name',
            'search_columns' => ['name'],
            'columns'        => [
                ['key' => 'name',       'label' => 'Durasi',          'type' => 'text'],
                ['key' => 'fee',        'label' => 'Biaya Tambahan',  'type' => 'currency'],
                ['key' => 'is_active',  'label' => 'Status',          'type' => 'boolean'],
                ['key' => 'deleted_at', 'label' => 'Diarsipkan Pada', 'type' => 'datetime'],
            ],
        ],
        'blacklist' => [
            'label'          => 'Blacklist Keyword',
            'model'          => BlacklistKeyword::class,
            'target_type'    => 'blacklist_keyword',
            'name_column'    => 'keyword',
            'search_columns' => ['keyword', 'type'],
            'columns'        => [
                ['key' => 'keyword',    'label' => 'Keyword',         'type' => 'text'],
                ['key' => 'type',       'label' => 'Tipe',            'type' => 'badge'],
                ['key' => 'is_active',  'label' => 'Status',          'type' => 'boolean'],
                ['key' => 'deleted_at', 'label' => 'Diarsipkan Pada', 'type' => 'datetime'],
            ],
        ],
    ],
];
