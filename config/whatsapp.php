<?php

return [

    /*
    |--------------------------------------------------------------------------
    | WhatsApp Business API Configuration
    |--------------------------------------------------------------------------
    |
    | This file contains configuration for Meta's WhatsApp Business Cloud API.
    | You need to set up a WhatsApp Business account and obtain these credentials
    | from the Meta Business Dashboard: https://business.facebook.com/
    |
    */

    /*
    |--------------------------------------------------------------------------
    | WhatsApp API URL
    |--------------------------------------------------------------------------
    |
    | The base URL for the WhatsApp Cloud API. This is typically:
    | https://graph.facebook.com/v18.0
    | (Replace v18.0 with the latest API version if needed)
    |
    */

    'api_url' => env('WHATSAPP_API_URL', 'https://graph.facebook.com/v18.0'),

    /*
    |--------------------------------------------------------------------------
    | WhatsApp Access Token
    |--------------------------------------------------------------------------
    |
    | Your WhatsApp Business API access token. You can generate this token
    | from the Meta Business Dashboard under your WhatsApp Business app.
    | Keep this token secure and never commit it to version control.
    |
    */

    'access_token' => env('WHATSAPP_ACCESS_TOKEN', ''),

    /*
    |--------------------------------------------------------------------------
    | WhatsApp Phone Number ID
    |--------------------------------------------------------------------------
    |
    | The Phone Number ID associated with your WhatsApp Business account.
    | This is NOT your phone number, but the ID that Meta assigns to it.
    | You can find this in your Meta Business Dashboard.
    |
    */

    'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID', ''),

    /*
    |--------------------------------------------------------------------------
    | Request Timeout
    |--------------------------------------------------------------------------
    |
    | The timeout in seconds for WhatsApp API requests.
    | Adjust this based on your network conditions and requirements.
    |
    */

    'timeout' => env('WHATSAPP_TIMEOUT', 30),

    /*
    |--------------------------------------------------------------------------
    | Enable Logging
    |--------------------------------------------------------------------------
    |
    | Enable or disable logging for WhatsApp API requests and responses.
    | Useful for debugging but consider disabling in production to reduce
    | log file size and improve performance.
    |
    */

    'logging_enabled' => env('WHATSAPP_LOGGING_ENABLED', true),

];



