<?php

return [
    'python' => env('RSA_PYTHON', 'python'),
    'script' => 'crypto/rsa_service.py',
    'dossier' => env('RSA_KEY_DIR', storage_path('app/keys')),
    'passphrase' => env('RSA_KEY_PASSPHRASE', ''),
];