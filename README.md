# venne-php

Official PHP SDK for the [Venne v2 API](https://docs.vouchsafe.id/api/v2) — real-time fraud intelligence.

## Install

```bash
composer require venne-tech/venne-php
```

Requires PHP 8.4+.

## Signing in

```php
$venne = new \Venne\VenneApiClient([
    'client_id'     => 'your-client-id',
    'client_secret' => 'your-client-secret',
]);
```

The client fetches and caches its access token automatically, refreshing it 5 minutes before it expires.

## Examples

### Accounts

```php
use Venne\OpenAPI\Model\CreateAccountRequest;

$account = $venne->accounts->create(
    (new CreateAccountRequest())
        ->setFirstName('Jane')
        ->setLastName('Doe')
        ->setDateOfBirth('1990-04-12')
        ->setEmail('jane.doe@example.com')
);

echo $account->getId(); // acc_…
```

### Risk checks

```php
use Venne\OpenAPI\Model\CheckRiskRequest;

$check = $venne->risk->checks->create(
    (new CheckRiskRequest())
        ->setFirstName('Jane')
        ->setLastName('Doe')
        ->setDateOfBirth('1990-04-12')
        ->setEmail('jane.doe@example.com')
);

echo $check->getRecommendation(); // CLEAR | REVIEW | REJECT
```

Retrieve, list, share, report, or erase a check:

```php
$check  = $venne->risk->checks->get($id);
$page   = $venne->risk->checks->list();
$link   = $venne->risk->checks->share($id, (new ShareRiskCheckRequest())->setExpiresIn(300));
        $venne->risk->checks->report($id);
        $venne->risk->checks->erase($id);
```

### Risk check batches

```php
$batch = $venne->risk->checkBatches->create(...);
$items = $venne->risk->checkBatches->listItems($batchId);
```

### Verify digital ID

```php
use Venne\OpenAPI\Model\DigitalIdRequest;

$result = $venne->verify->digitalId(
    (new DigitalIdRequest())
        ->setShareCode('ABC123456')
        ->setDateOfBirth('1990-04-12')
);
```

### Artefacts

```php
$artefact = $venne->artefacts->get($artefactKey);
```

### Alerts

```php
$alerts = $venne->alerts->list();
$alert  = $venne->alerts->get($id);
```

### Postcodes

```php
$addresses = $venne->postcodes->search('SW1A 2AA');
```

## Errors

Non-2xx responses throw `\Venne\VenneApiError`:

```php
try {
    $check = $venne->risk->checks->get($id);
} catch (\Venne\VenneApiError $e) {
    echo $e->statusCode;    // e.g. 404
    echo $e->getMessage();  // the API's message
    var_dump($e->responseBody); // the full parsed response body
}
```

Individual endpoints also throw typed Jane exceptions (e.g. `\Venne\OpenAPI\Exception\GetRiskCheckNotFoundException`) which you can catch specifically.

## Local testing with `base_url`

Point the client at a local server:

```php
$venne = new \Venne\VenneApiClient([
    'client_id'     => 'sandbox-id',
    'client_secret' => 'sandbox-secret',
    'base_url'      => 'https://localhost:3000/api/v2',
]);
```

The local server typically uses a self-signed certificate from [mkcert](https://github.com/FiloSottile/mkcert). Tell PHP to trust it:

```bash
php -dcurl.cainfo=$(mkcert -CAROOT)/rootCA.pem \
    -dopenssl.cafile=$(mkcert -CAROOT)/rootCA.pem \
    your-script.php
```

## Local generation against the internal spec

```bash
make generate-local SPEC=/path/to/openapi/internal/swagger-v2.json
```

This generates all v2 resources into `src-local/` (gitignored) without touching the committed `src/`. Then in your test script:

```php
$loader = require 'vendor/autoload.php';
$loader->setPsr4('Venne\\OpenAPI\\', __DIR__ . '/src-local/openapi/src/');

$venne = new \Venne\VenneApiClient([
    'client_id'     => 'sandbox-id',
    'client_secret' => 'sandbox-secret',
    'base_url'      => 'https://localhost:3000/api/v2',
]);
```

## Releases

Releases follow prod deploys to [app.vouchsafe.id](https://app.vouchsafe.id). After each deploy, the main repo's `venne-sdk.yml` sends a `venne-api-deployed` dispatch to this repo carrying the new version from `fern-venne/fern/sdk-config.yml`. The `generate.yml` workflow then runs `make generate`, commits any changes, and tags the release. Packagist picks up the tag automatically via webhook.

Bump `sdkVersion` in `fern-venne/fern/sdk-config.yml` to release both SDKs at once.
