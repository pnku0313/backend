<?php
return [

    'paths' => ['*'],


    'allowed_methods' => ['*'],

    'allowed_origins' => [
        'http://localhost:3000','http://localhost:3001','https://tyka.premierwebtechservices.com','https://tyka-v1.premierwebtechservices.com','https://www.tyka.com','https://tyka.premierhostings.com', 'http://localhost:3002'
    ],

    'allowed_origins_patterns' => [], // ✅ Disable this to avoid conflict

    'allowed_headers' => ['*'],

    'exposed_headers' => ['Authorization', 'Content-Type'], // optional but helpful

    'max_age' => 3600,

    'supports_credentials' => true, // ✅ safer to set true, even if you don't use cookies

];
