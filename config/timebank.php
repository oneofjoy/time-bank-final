<?php

return [
    'starter_credit_minutes' => (int) env('TIMEBANK_STARTER_CREDIT_MINUTES', 60),

    'session_durations' => [30, 60, 90, 120],

    'materials' => [
        'extensions' => ['pdf', 'docx', 'pptx', 'jpg', 'jpeg', 'png'],
        'max_size_bytes' => 10 * 1024 * 1024,
    ],
];
