<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Waltrack\Client;

$client = new Client(); // reads WALTRACK_API_KEY
$response = $client->searchWalmart(['query' => 'air fryer']);
echo json_encode($response->data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), "\n";
