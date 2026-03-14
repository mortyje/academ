<?php

namespace App\Http\Controllers\OAuth\Yandex\Services;

use Exception;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Facades\Log;

class YandexOAuthService
{
    private Client $client;

    public function __construct()
    {
        $this->client = new Client();
    }

    /**
     * @throws Exception
     */
    public function getAccessToken(string $code): string
    {
        try {
            $response = $this->client->post('https://oauth.yandex.ru/token', [
                'form_params' => [
                    'grant_type' => 'authorization_code',
                    'code' => $code,
                    'client_id' => env('YANDEX_CLIENT_ID'),
                    'client_secret' => env('YANDEX_CLIENT_SECRET'),
                ]
            ]);

            $data = json_decode($response->getBody(), true);

            if (!isset($data['access_token'])) {
                throw new Exception('Failed to get access token from Yandex: ' . json_encode($data));
            }

            return $data['access_token'];

        } catch (GuzzleException $e) {
            Log::error('Guzzle error in getAccessToken:', [
                'message' => $e->getMessage(),
                'code' => $e->getCode(),
                'response' => method_exists($e, 'getResponse') ? $e->getResponse()?->getBody() : null,
            ]);

            throw new Exception('Failed to get access token: ' . $e->getMessage());

        } catch (Exception $e) {
            Log::error('Unexpected error in getAccessToken:', [
                'message' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * @throws Exception
     */
    public function getUserData(string $accessToken): array
    {
        try {
            $response = $this->client->get('https://login.yandex.ru/info', [
                'headers' => [
                    'Authorization' => 'OAuth ' . $accessToken,
                ]
            ]);

            return json_decode($response->getBody(), true);

        } catch (GuzzleException $e) {
            Log::error('Guzzle error in getUserData:', [
                'message' => $e->getMessage(),
                'response' => method_exists($e, 'getResponse') ? $e->getResponse()?->getBody() : null,
            ]);

            throw new Exception('Failed to get user data: ' . $e->getMessage());

        } catch (Exception $e) {
            Log::error('Unexpected error in getUserData:', [
                'message' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}
