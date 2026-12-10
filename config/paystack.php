<?php

declare(strict_types=1);

/**
 * Paystack configuration. Keep credentials in the hosting provider's
 * environment variables; never commit secret keys to source control.
 */

$secretKey = getenv('PAYSTACK_SECRET_KEY') ?: '';
$publicKey = getenv('PAYSTACK_PUBLIC_KEY') ?: '';

return [
    'secret_key' => $secretKey,
    'public_key' => $publicKey,
    'base_url' => 'https://api.paystack.co',
    'currency' => 'GHS',
];
