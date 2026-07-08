<?php

return [
    'client_id' => env('BLUEDART_CLIENT_ID', 'j4oUpX9D0gezgh4uH1PgpaOWzkTRXp1c'),
    'client_secret' => env('BLUEDART_CLIENT_SECRET', 'fNIYI87EQr6i9RlO'),
     'sandbox' => env('BLUEDART_SANDBOX', false), // set false for production
    'sandbox_token_url' => 'https://apigateway.bluedart.com/in/transportation/token/v1/login',
    'production_token_url' => 'https://apigateway.bluedart.com/in/transportation/token/v1/login',
    'tracking_url_sandbox' => 'https://apigateway-sandbox.bluedart.com/in/track/shipments/v1/',
    'tracking_url_production' => 'https://apigateway.bluedart.com/in/track/shipments/v1/',

];