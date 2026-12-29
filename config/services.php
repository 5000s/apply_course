<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'recaptcha' => [
        'site_key'   => env('RECAPTCHA_SITE_KEY'),
        'secret_key' => env('RECAPTCHA_SECRET_KEY'),
    ],

    'smskub' => [
        'url'    => env('SMSKUB_API_URL', 'https://console.sms-kub.com/api/messages'),
        'key'    => env('SMSKUB_API_KEY'),
        'sender' => env('SMSKUB_SENDER', 'KBO staff'),
        // เบอร์แอดมินที่รับแจ้งเตือนผู้สมัครใหม่ (คั่นด้วยคอมมา เช่น 0812345678,0898765432)
        'admin_phones' => env('SMSKUB_ADMIN_PHONES', ''),
    ],

    // รายงานผลตัดรอบ 7 วันก่อนเริ่มคอร์ส (ยืนยัน/ยกเลิก + ผลการส่งอีเมล/SMS) ส่งทางอีเมลหลังตัดรอบทุกครั้ง
    // หลายอีเมลคั่นด้วยคอมมา
    'cutoff_report' => [
        'to' => env('CUTOFF_REPORT_TO', 'info@bodhidhammayan.org'),
        'cc' => env('CUTOFF_REPORT_CC', 'rachata.wkw@gmail.com'),
    ],

    // เข้าสู่ระบบด้วย Google / LINE (ไม่ตั้งค่า = ซ่อนปุ่มและปิด route นั้น)
    // Redirect URI ที่ต้องลงทะเบียนในคอนโซล: {APP_URL}/auth/google/callback และ {APP_URL}/auth/line/callback
    'social_login' => [
        'google' => [
            'client_id' => env('GOOGLE_LOGIN_CLIENT_ID'),
            'client_secret' => env('GOOGLE_LOGIN_CLIENT_SECRET'),
        ],
        'line' => [
            'client_id' => env('LINE_LOGIN_CHANNEL_ID'),
            'client_secret' => env('LINE_LOGIN_CHANNEL_SECRET'),
        ],
    ],

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

//    'google' => [
//        'oauth_credentials' => env('GOOGLE_OAUTH_CREDENTIALS_PATH'),
//        'token' => env('GOOGLE_TOKEN_PATH'),
//    ],

];
