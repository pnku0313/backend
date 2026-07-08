<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */
	'shipsy' => [
		'api_key'       => env('SHIPSY_API_KEY'),
		'endpoint'      => env('SHIPSY_ENDPOINT', 'https://dtdcapi.shipsy.io'),
		'customer_code' => env('SHIPSY_CUSTOMER_CODE'),
		'webhook_key'   => env('SHIPSY_WEBHOOK_KEY'),
	],

	'dtdc' => [
		'track_api_key' => env('DTDC_TRACK_API_KEY'),
		'username' => env('DTDC_USERNAME'),
		'password' => env('DTDC_PASSWORD'),
		'track_endpoint' => 'https://blktracksvc.dtdc.com/dtdc-api/rest/JSONCnTrk/getTrackDetails',
	],
	'payu' => [
		'key'      => env('PAYU_KEY'),
		'salt'     => env('PAYU_SALT'),
		'base_url' => env('PAYU_BASE_URL', 'https://secure.payu.in'),
	],
    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],
	'paypal' => [
		'mode'           => env('PAYPAL_MODE', 'sandbox'),
		'business_email' => env('PAYPAL_BUSINESS_EMAIL'),
		'client_id' => env('PAYPAL_CLIENT_ID'),
		'secret'    => env('PAYPAL_SECRET'),
		'currency'  => env('PAYPAL_CURRENCY', 'INR'),
		'base_url' => env('PAYPAL_MODE', 'sandbox') === 'sandbox'
			? 'https://www.sandbox.paypal.com'
			: 'https://www.paypal.com',
	],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
