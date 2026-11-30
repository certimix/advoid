<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    // Diário de Justiça Eletrônico Nacional (API pública do CNJ)
    'djen' => [
        'url' => env('DJEN_URL', 'https://comunicaapi.pje.jus.br/api/v1'),
    ],

    // Caixa de e-mail que recebe o push dos tribunais (gratuito, cadastrado no site de cada tribunal)
    'push' => [
        'host' => env('PUSH_IMAP_HOST'),
        'port' => env('PUSH_IMAP_PORT', 993),
        'encryption' => env('PUSH_IMAP_ENCRYPTION', 'ssl'),
        'validar_certificado' => env('PUSH_IMAP_VALIDAR_CERTIFICADO', true),
        'username' => env('PUSH_IMAP_USERNAME'),
        'password' => env('PUSH_IMAP_PASSWORD'),
        'pasta' => env('PUSH_IMAP_PASTA', 'INBOX'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
