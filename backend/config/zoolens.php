<?php

return [
    'confidence_threshold' => (float) env('SCAN_CONFIDENCE_THRESHOLD', 0.5),

    'names_id' => [
        'elephant' => 'Gajah',
        'giraffe' => 'Jerapah',
        'zebra' => 'Zebra',
        'tiger' => 'Harimau',
        'rhinoceros' => 'Badak',
    ],

    // Mode demo: hasil contoh untuk presentasi jika FastAPI/model tidak berjalan.
    // Mati secara default. Bukan hasil deteksi AI dan selalu diberi label demo.
    'demo_mode' => (bool) env('DEMO_MODE', false),

    'demo_image' => ['width' => 1280, 'height' => 960],

    'demo_samples' => [
        'elephant' => ['class_id' => 0, 'confidence' => 0.95, 'bbox' => [240, 160, 1040, 800]],
        'giraffe' => ['class_id' => 1, 'confidence' => 0.93, 'bbox' => [240, 160, 1040, 800]],
        'zebra' => ['class_id' => 2, 'confidence' => 0.94, 'bbox' => [240, 160, 1040, 800]],
        'tiger' => ['class_id' => 3, 'confidence' => 0.96, 'bbox' => [240, 160, 1040, 800]],
        'rhinoceros' => ['class_id' => 4, 'confidence' => 0.92, 'bbox' => [240, 160, 1040, 800]],
    ],
];