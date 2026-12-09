<?php
namespace Venne;

use DateTimeImmutable;

final class VenneApiClient
{
    private string $clientId;
    private string $clientSecret;
    private string $baseUrl;
    private ?string $token = null;
    private ?DateTimeImmutable $tokenExpiry = null;
    private \Venne\OpenAPI\Resource\Api $api;

    public function __construct(array $opts)
    {
        if (empty($opts['client_id'])) {
            throw new \InvalidArgumentException('client_id is required');
        }
        if (empty($opts['client_secret'])) {
            throw new \InvalidArgumentException('client_secret is required');
        }

        $this->clientId = (string) $opts['client_id'];
        $this->clientSecret = (string) $opts['client_secret'];
        $this->baseUrl = isset($opts['base_url'])
            ? rtrim((string) $opts['base_url'], '/')
            : 'https://app.vouchsafe.id/api/v2';

        $this->api = new \Venne\OpenAPI\Resource\Api(fn () => $this->authedClient());
    }

    public function __get(string $name): mixed
    {
        return $this->api->$name;
    }

    private function authedClient(): \Venne\OpenAPI\Client
    {
        $this->ensureToken();
        return OpenApiClientFactory::make($this->baseUrl, $this->token);
    }

    private function ensureToken(): void
    {
        $buffer = 300;
        if ($this->token && $this->tokenExpiry && time() < $this->tokenExpiry->getTimestamp() - $buffer) {
            return;
        }

        $http = new \GuzzleHttp\Client(['http_errors' => false]);
        $response = $http->post($this->baseUrl . '/authenticate', [
            'json' => ['client_id' => $this->clientId, 'client_secret' => $this->clientSecret],
        ]);

        $status = $response->getStatusCode();
        $json = json_decode((string) $response->getBody(), true);

        if ($status < 200 || $status >= 300) {
            throw new VenneApiError(
                $status,
                $json,
                $json['message'] ?? 'Authentication failed'
            );
        }

        $this->token = $json['access_token'] ?? throw new \RuntimeException('Missing access_token in authentication response');
        $expiresAt = $json['expires_at'] ?? throw new \RuntimeException('Missing expires_at in authentication response');
        $this->tokenExpiry = new DateTimeImmutable($expiresAt);
    }
}
