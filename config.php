<?php
// ====== PENGATURAN — sesuaikan dengan hosting Anda ======
return [
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'andre_tari',
        'user' => 'root',
        'pass' => '',
    ],
    'timezone'    => 'Asia/Jakarta',
    'max_file_mb' => 500,          // batas ukuran satu foto/video

    // ====== AI Teman Cerita (API yang kompatibel dengan format OpenAI) ======
    // Contoh Google Gemini: buat API key di https://aistudio.google.com
    'ai' => [
        'api_key'  => 'AQ.Ab8RN6IpXSigjcP9YIgIU4ci8oiNqpseRmmJYsbabNOBAJotuA',          // <-- tempel API key di sini
        'base_url' => 'https://generativelanguage.googleapis.com/v1beta/openai',
        'model'    => 'gemini-3.8-flash',
    ],
];
