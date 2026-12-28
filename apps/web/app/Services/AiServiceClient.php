<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class AiServiceClient
{
    public function isReady(): bool
    {
        $url = config('services.researchmate_ai.url');
        $token = config('services.researchmate_ai.token');

        if (! is_string($token) || preg_match('/\A[A-Za-z0-9_-]{32,128}\z/', $token) !== 1
            || ! is_string($url) || filter_var($url, FILTER_VALIDATE_URL) === false
            || ! in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true)
            || parse_url($url, PHP_URL_USER) !== null || parse_url($url, PHP_URL_QUERY) !== null
            || parse_url($url, PHP_URL_FRAGMENT) !== null) {
            return false;
        }

        try {
            $response = Http::acceptJson()
                ->withToken($token)
                ->connectTimeout(1)
                ->timeout(3)
                ->withoutRedirecting()
                ->get(rtrim($url, '/').'/internal/ready');

            return $response->ok() && $response->json('status') === 'ok';
        } catch (ConnectionException) {
            return false;
        }
    }
}
