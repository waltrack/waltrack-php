# Waltrack PHP SDK

The official PHP SDK for the [Waltrack](https://www.waltrack.dev) Walmart price tracking API.

Track Walmart prices and products with a scheduled watchlist, price history and alerts.

The SDK exposes **9 methods**, one per documented endpoint (with array-shape PHPDoc for static analysis), plus `clearTargetPrice()` and a generic `request()`. It sends requests through any PSR-18 client and uses Guzzle by default.

## Requirements

- PHP 8.1 or newer

## Installation

```sh
composer require waltrack/sdk
```

## Get your API key

[Sign up for Waltrack](https://www.waltrack.dev/signup) or sign in, then copy your API key from the [dashboard](https://www.waltrack.dev/app). The client reads the `WALTRACK_API_KEY` environment variable when no key is passed.

## Quick start

```php
<?php

require 'vendor/autoload.php';

use Waltrack\Client;

$client = new Client(getenv('WALTRACK_API_KEY') ?: null);
$response = $client->searchWalmart(['query' => 'air fryer']);
print_r($response->data);
```

Parameter arrays use the names of the [API reference](https://www.waltrack.dev/docs). Unknown names throw a `SerializationException`; use `request()` for undocumented parameters.

## HTTP methods

Each method uses the HTTP verb of its endpoint. `GET` and `DELETE` send parameters in the query string; `POST` and `PATCH` send them as a JSON body, except `wait` on `/products/{id}/check`, which stays in the query string. Null values are never sent; to remove a product's target price, call `$client->clearTargetPrice($id)`, which sends `PATCH /products/{id}` with `{"target_price": null}`.

`null` values are omitted, `false` and `0` are sent, and lists repeat the parameter name.

## Any endpoint

```php
$response = $client->request('GET', '/account');
```

## Errors

```php
use Waltrack\Exception\ApiException;

try {
    $client->searchWalmart(['query' => 'air fryer']);
} catch (ApiException $exception) {
    echo $exception->status, ': ', $exception->getMessage();
}
```

| Exception | When |
| --- | --- |
| `ConfigurationException` | Missing API key, invalid options or unsupported method. |
| `SerializationException` | A required parameter is missing, unknown or can't be sent. |
| `TransportException` | Network failure or timeout. |
| `ApiException` | Non-2xx status (`status`, `errorCode`, `errorMessage`, `responseBody`, `rawResponse`). |
| `ResponseDecodingException` | A success response could not be decoded. |

`errorCode` is the API's `error.code`, such as `insufficient_credits`, `product_limit` or `not_found` (`null` when the body has none).

All of them extend `Waltrack\Exception\WaltrackException`.

## Retries

Requests are retried up to 3 times after a network error, a `408`, `500`, `502`, `503` or `504`. Other statuses, such as `400`, `401`, `402`, `404` or `429`, and client-side timeouts are not retried: the API's rate limits last until the hour (or the day) is over, and on the free plan every retry would count as a request. The delay starts at 1 second and grows 1.5× per retry (capped at 30 seconds); a `Retry-After` header wins.

```php
$client = new Client(null, ['max_retries' => 5, 'retry_delay' => 0.5]);
$client->searchWalmart(['query' => 'air fryer'], new RequestOptions(maxRetries: 0)); // one request without retries
```

## Batch requests

`batch()` sends several calls with at most 10 requests in flight (`$concurrency`), through Guzzle's connection pool, and returns one `BatchResult` per call in input order. A failing call never stops the others. With a custom PSR-18 client the calls run one after another.

```php
$inputs = ['air fryer', 'wireless earbuds', 'robot vacuum'];
$calls = array_map(static fn(string $value): array => ['searchWalmart', ['query' => $value]], $inputs);

foreach ($client->batch($calls, concurrency: 5) as $result) {
    if ($result->ok()) {
        print_r($result->value->data);
    } else {
        echo $inputs[$result->index], ': ', $result->error->getMessage(), "\n";
    }
}
```

| Constant | Default | Description |
| --- | --- | --- |
| `Client::DEFAULT_CONCURRENCY` | `10` | Tasks run at the same time by batch |
| `Client::DEFAULT_TIMEOUT` | `120.0` | Request timeout (seconds) |
| `Client::MAX_RETRIES` | `3` | Retry attempts after a network error, a 408/5xx |
| `Client::RETRY_BACKOFF_FACTOR` | `1.5` | Exponential backoff multiplier |
| `Client::DEFAULT_RETRY_DELAY` | `1.0` | Delay before the first retry (seconds) |

## Options and custom HTTP clients

```php
$client = new Client(null, [
    'timeout' => 60.0,               // seconds, default 120 (default Guzzle client only)
    'headers' => ['X-Trace' => 'abc'],
    'http_client' => $psr18Client,   // optional: any PSR-18 client
]);
```

## Endpoints

9 methods, generated from the [OpenAPI document](https://www.waltrack.dev/openapi.json).

| Method | HTTP | Description |
| --- | --- | --- |
| `checkProduct()` | POST `/products/{id}/check` | Asks for a check right away (1 credit), at most once per 5 minutes; earlier calls return the product unchanged. A paused product has to be… |
| `deleteProduct()` | DELETE `/products/{id}` | Removes the product and its price history. |
| `getAccount()` | GET `/account` | Your plan, the credits left (monthly allowance and packs), how many products you track and the credits they use per month, the credits each… |
| `getItemHistory()` | GET `/history` | Every price Waltrack read for an item ID on a marketplace over the period, whoever tracks it, oldest first, with the lowest, highest and av… |
| `getProduct()` | GET `/products/{id}` | The product's latest state and every price read of the period, oldest first. The history covers every read of this item ID on this marketpl… |
| `listProducts()` | GET `/products` | Your watchlist, newest first, with each product's latest state and its recent prices (trend). Filter with item_id (and marketplace) to know… |
| `searchWalmart()` | GET `/search` | Walmart search results (sponsored included), to find the item ID of a product. Free, limited to 30 searches per hour. |
| `trackProduct()` | POST `/products` | Adds an item ID, a Walmart link or a short link (walmrt.us) to your watchlist. The first check runs in the background within seconds (check… |
| `updateProduct()` | PATCH `/products/{id}` | Target price, drop alerts, check interval, or pause. Send only what changes. On the free plan, alerts (price drop, back in stock, target pr… |

## All Waltrack SDKs

| SDK | Package | Install |
| --- | --- | --- |
| Node.js | [`@waltrack/sdk`](https://www.npmjs.com/package/@waltrack/sdk) | `npm install @waltrack/sdk` |
| Python | [`waltrack`](https://pypi.org/project/waltrack/) | `pip install waltrack` |
| Go | [`waltrack-go`](https://pkg.go.dev/github.com/waltrack/waltrack-go) | `go get github.com/waltrack/waltrack-go` |
| .NET | [`Waltrack`](https://www.nuget.org/packages/Waltrack) | `dotnet add package Waltrack` |
| Ruby | [`waltrack`](https://rubygems.org/gems/waltrack) | `gem install waltrack` |
| PHP | [`waltrack/sdk`](https://packagist.org/packages/waltrack/sdk) | `composer require waltrack/sdk` |
| Java | [`waltrack-java`](https://github.com/waltrack/waltrack-java) | build from source, see its README |
| CLI | [`@waltrack/cli`](https://www.npmjs.com/package/@waltrack/cli) | `npm install -g @waltrack/cli` |
| MCP server | [`@waltrack/mcp`](https://www.npmjs.com/package/@waltrack/mcp) | `npx -y @waltrack/mcp` |

## Trademarks

Walmart® is a registered trademark of Walmart Apollo, LLC. Waltrack is not affiliated with, endorsed or sponsored by Walmart.

## License

MIT — see [LICENSE](LICENSE).
