<?php
declare(strict_types=1);
namespace OpiCalc;

final class ApiException extends \RuntimeException
{
    public function __construct(
        public readonly int $status,
        string $message,
        public readonly ?string $apiCode = null,
        public readonly ?string $requestId = null,
        public readonly ?string $retryAfter = null
    ) {
        parent::__construct($message, $status);
    }
}
