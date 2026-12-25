<?php

return [
    'google' => [
        'api_key' => env('GOOGLE_AI_API_KEY'),
        'model'   => env('GOOGLE_AI_MODEL', 'gemini-3.5-flash-lite'),
        'base_url' => 'https://generativelanguage.googleapis.com/v1beta',
    ],
    'elevenlabs' => [
        'api_key' => env('ELEVENLABS_API_KEY'),
        'voice_id' => env('ELEVENLABS_VOICE_ID', '21m00Tcm4TlvDq8ikWAM'),
        'model_id' => env('ELEVENLABS_MODEL_ID', 'eleven_multilingual_v2'),
        'base_url' => 'https://api.elevenlabs.io/v1',
    ],
];