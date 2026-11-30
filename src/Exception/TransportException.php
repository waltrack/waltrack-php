<?php

declare(strict_types=1);

namespace Waltrack\Exception;

/**
 * The request failed before a complete HTTP response was received.
 */
final class TransportException extends WaltrackException
{
    public function __construct(string $message, \Throwable $previous)
    {
        parent::__construct($message . ' ' . $previous->getMessage(), 0, $previous);
    }
}
