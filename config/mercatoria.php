<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Ongkir & Harga (PRD 20 / 47)
    |--------------------------------------------------------------------------
    */
    'shipping' => [
        'cn_btm_per_kg' => env('SHIPPING_CN_BTM_PER_KG', 25000),
        'btm_jkt_per_kg' => env('SHIPPING_BTM_JKT_PER_KG', 60000),
        'default_weight_gram' => env('SHIPPING_DEFAULT_WEIGHT', 0),
        'local_cn_mode' => 'per_variant_customer_pays_directly',
    ],

    /*
    |--------------------------------------------------------------------------
    | Kontrol Email (PRD 23 — pause_customer_emails)
    |--------------------------------------------------------------------------
    */
    'mail_control' => [
        'pause_customer_emails' => env('MAIL_PAUSE_CUSTOMER_EMAILS', false),
        'always_allow_templates' => [
            'admin_otp',
        ],
    ],

];
