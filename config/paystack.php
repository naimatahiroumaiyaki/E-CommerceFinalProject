<?php

$privatePaystackConfig = __DIR__ . '/paystack_cred.php';
if (is_file($privatePaystackConfig)) {
    require_once $privatePaystackConfig;
}

$publicKeyFromEnvironment = getenv('PAYSTACK_PUBLIC_KEY');
$secretKeyFromEnvironment = getenv('PAYSTACK_SECRET_KEY');

if (!defined('PAYSTACK_PUBLIC_KEY') && is_string($publicKeyFromEnvironment)) {
    define('PAYSTACK_PUBLIC_KEY', trim($publicKeyFromEnvironment));
}
if (!defined('PAYSTACK_SECRET_KEY') && is_string($secretKeyFromEnvironment)) {
    define('PAYSTACK_SECRET_KEY', trim($secretKeyFromEnvironment));
}

if (!defined('PAYSTACK_PUBLIC_KEY')) {
    define('PAYSTACK_PUBLIC_KEY', '');
}
if (!defined('PAYSTACK_SECRET_KEY')) {
    define('PAYSTACK_SECRET_KEY', '');
}

if (!defined('PAYSTACK_INITIALIZE_URL')) {
    define(
        'PAYSTACK_INITIALIZE_URL',
        'https://api.paystack.co/transaction/initialize'
    );
}
if (!defined('PAYSTACK_VERIFY_URL')) {
    define(
        'PAYSTACK_VERIFY_URL',
        'https://api.paystack.co/transaction/verify/'
    );
}

function paystackIsConfigured(): bool
{
    $publicMode = [];
    $secretMode = [];
    $validPublicKey = preg_match(
        '/^pk_(test|live)_[A-Za-z0-9]+$/',
        PAYSTACK_PUBLIC_KEY,
        $publicMode
    );
    $validSecretKey = preg_match(
        '/^sk_(test|live)_[A-Za-z0-9]+$/',
        PAYSTACK_SECRET_KEY,
        $secretMode
    );

    return $validPublicKey === 1
        && $validSecretKey === 1
        && $publicMode[1] === $secretMode[1];
}
