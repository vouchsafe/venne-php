<?php
namespace Venne;

final class OpenApiClientFactory
{
    public static function make(string $baseUri, ?string $bearerToken = null): \Venne\OpenAPI\Client
    {
        $plugins = [];

        $uri = \Http\Discovery\Psr17FactoryDiscovery::findUriFactory()->createUri($baseUri);
        $plugins[] = new \Http\Client\Common\Plugin\AddHostPlugin($uri, ['replace' => true]);
        $plugins[] = new \Http\Client\Common\Plugin\BaseUriPlugin($uri, ['replace' => true]);

        if ($bearerToken !== null) {
            $plugins[] = new \Http\Client\Common\Plugin\HeaderAppendPlugin([
                'Authorization' => 'Bearer ' . $bearerToken,
            ]);
        }

        return \Venne\OpenAPI\Client::create(null, $plugins);
    }
}
