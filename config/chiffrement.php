<?php

return [
    'python' => env('CRYPTO_PYTHON', env('RSA_PYTHON', 'python')),

    // Chiffrement actuel : AES-128-ECB. AES_KEY = 32 caractères hexadécimaux,
    // à générer avec `php artisan chiffrement:generer-cle` puis à placer dans .env.
    'aes' => [
        'script' => 'crypto/aes_service.py',
        'cle' => env('AES_KEY'),
    ],

    // Ancien format RSA (v1) : conservé en lecture seule pour migrer les données existantes.
    'script' => 'crypto/rsa_service.py',
    'dossier' => env('RSA_KEY_DIR', storage_path('app/keys')),
    'passphrase' => env('RSA_KEY_PASSPHRASE', ''),
];
