<?php

return [
    'starter_credit_minutes' => (int) env('TIMEBANK_STARTER_CREDIT_MINUTES', 60),

    'min_session_minutes' => 15,
    'max_session_minutes' => 120,
    'timezone' => 'Asia/Jakarta',

    'materials' => [
        'extensions' => ['pdf', 'docx', 'pptx', 'jpg', 'jpeg', 'png'],
        'max_size_bytes' => 10 * 1024 * 1024,
    ],
];
