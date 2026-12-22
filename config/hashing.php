<?php

return [
    'driver' => env('HASH_DRIVER', 'bcrypt'),
    'rehash_on_login' => env('HASH_REHASH_ON_LOGIN', true),

    'bcrypt' => [
        'rounds' => env('BCRYPT_ROUNDS', 12),
        'verify' => env('HASH_VERIFY', true),
    ],

    'argon' => [
        'memory' => 65_536,
        'threads' => 1,
        'time' => 4,
        'verify' => env('HASH_VERIFY', true),
    ],
];
