<?php
// Formly runtime configuration.
// Supports local config.php and environment variables on Vercel.

// Load local configuration if it exists.
$localConfig = __DIR__ . '/config.php';

if (is_file($localConfig)) {
    require_once $localConfig;
}

// Read deployment environment variables.
$supabaseUrl = getenv('SUPABASE_URL');
$supabaseSecret = getenv('SUPABASE_SECRET_KEY');
$appUrl = getenv('APP_URL');

// Define constants only if they haven't already been defined locally.
if (!defined('SUPABASE_URL') && $supabaseUrl !== false && $supabaseUrl !== '') {
    define('SUPABASE_URL', rtrim($supabaseUrl, '/'));
}

if (!defined('SUPABASE_SECRET_KEY') && $supabaseSecret !== false && $supabaseSecret !== '') {
    define('SUPABASE_SECRET_KEY', $supabaseSecret);
}

if (!defined('APP_URL')) {
    if (($appUrl === false || $appUrl === '') && getenv('VERCEL_URL')) {
        $appUrl = 'https://' . getenv('VERCEL_URL');
    }

    define('APP_URL', rtrim($appUrl ?: 'http://localhost:8000', '/'));
}

// Fail safely if the required Supabase configuration is missing.
if (
    !defined('SUPABASE_URL') ||
    !defined('SUPABASE_SECRET_KEY') ||
    SUPABASE_URL === '' ||
    SUPABASE_SECRET_KEY === ''
) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');

    echo json_encode([
        'error' => 'Server configuration is incomplete. Set SUPABASE_URL and SUPABASE_SECRET_KEY.'
    ]);

    exit;
}
