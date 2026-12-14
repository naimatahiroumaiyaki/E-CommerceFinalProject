<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/paystack.php';

class PaystackClient
{
    public function initialize(
        string $email,
        float $amount,
        string $reference,
        string $callbackUrl,
        array $metadata = []
    ): string {
        $response = $this->request(
            PAYSTACK_INITIALIZE_URL,
            'POST',
            [
                'email' => $email,
                'amount' => self::amountInSubunits($amount),
                'currency' => 'GHS',
                'reference' => $reference,
                'callback_url' => $callbackUrl,
                'channels' => ['card', 'mobile_money'],
                'metadata' => $metadata
            ]
        );

        $authorizationUrl = $response['data']['authorization_url'] ?? '';
        $parts = is_string($authorizationUrl)
            ? parse_url($authorizationUrl)
            : false;
        if (
            !is_array($parts) ||
            ($parts['scheme'] ?? '') !== 'https' ||
            ($parts['host'] ?? '') !== 'checkout.paystack.com'
        ) {
            throw new RuntimeException(
                'Paystack did not return a valid hosted checkout URL.'
            );
        }

        return $authorizationUrl;
    }

    public function verify(string $reference): array
    {
        $response = $this->request(
            PAYSTACK_VERIFY_URL . rawurlencode($reference),
            'GET'
        );
        $data = $response['data'] ?? null;

        if (!is_array($data)) {
            throw new RuntimeException(
                'Paystack returned an invalid transaction verification response.'
            );
        }

        return $data;
    }

    public function hasValidSignature(string $payload, string $signature): bool
    {
        if ($signature === '' || !paystackIsConfigured()) {
            return false;
        }

        return hash_equals(
            hash_hmac('sha512', $payload, PAYSTACK_SECRET_KEY),
            $signature
        );
    }

    public static function amountInSubunits(float $amount): int
    {
        if (!is_finite($amount) || $amount <= 0 || $amount >= 100000000) {
            throw new DomainException('The payment amount is outside supported limits.');
        }

        return (int) round($amount * 100, 0, PHP_ROUND_HALF_UP);
    }

    private function request(
        string $url,
        string $method,
        ?array $payload = null
    ): array {
        if (!paystackIsConfigured()) {
            throw new RuntimeException('Paystack credentials are not configured.');
        }
        if (
            substr(PAYSTACK_SECRET_KEY, 3, 4) === 'live' &&
            parse_url(APP_BASE_URL, PHP_URL_SCHEME) !== 'https'
        ) {
            throw new RuntimeException(
                'Live Paystack payments require an HTTPS application URL.'
            );
        }
        if (!function_exists('curl_init')) {
            throw new RuntimeException('The PHP cURL extension is required for Paystack.');
        }

        $handle = curl_init($url);
        if ($handle === false) {
            throw new RuntimeException('Unable to initialize the Paystack request.');
        }

        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT => 25,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . PAYSTACK_SECRET_KEY,
                'Cache-Control: no-cache',
                'Accept: application/json',
                'Content-Type: application/json'
            ],
            CURLOPT_CUSTOMREQUEST => $method
        ];
        if ($payload !== null) {
            $json = json_encode($payload, JSON_THROW_ON_ERROR);
            $options[CURLOPT_POSTFIELDS] = $json;
        }

        try {
            if (!curl_setopt_array($handle, $options)) {
                throw new RuntimeException('Unable to configure the Paystack request.');
            }

            $body = curl_exec($handle);
            if ($body === false) {
                throw new RuntimeException(
                    'Paystack could not be reached: ' . curl_error($handle)
                );
            }

            $statusCode = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
            $response = json_decode($body, true);
            if (
                $statusCode < 200 || $statusCode >= 300 ||
                !is_array($response) ||
                ($response['status'] ?? false) !== true
            ) {
                throw new RuntimeException(
                    'Paystack rejected the request (HTTP ' . $statusCode . ').'
                );
            }

            return $response;
        } finally {
            curl_close($handle);
        }
    }
}
