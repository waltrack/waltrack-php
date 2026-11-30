<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Waltrack\Client;

$client = new Client(); // reads WALTRACK_API_KEY
try {
    $response = $client->request('GET', '/account');
    if ($response instanceof Waltrack\JsonResponse) {
        print_r($response->data);
    }
} catch (Waltrack\Exception\ApiException $exception) {
    fwrite(STDERR, sprintf("HTTP %d: %s\n", $exception->status, $exception->getMessage()));
}
