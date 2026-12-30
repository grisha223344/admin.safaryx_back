<?php

return [

    'comfy' => [
        'api_key' => env('COMFY_API_KEY'),
        'base_url' => rtrim((string) env('COMFY_BASE_URL', 'https://cloud.comfy.org'), '/'),
    ],

    'media' => [
        'url' => rtrim((string) env('MEDIA_URL', 'http://localhost:8000'), '/'),
    ],

];
