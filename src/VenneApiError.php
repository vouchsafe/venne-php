<?php
namespace Venne;

final class VenneApiError extends \RuntimeException
{
    public int $statusCode;
    public mixed $responseBody;

    public function __construct(int $statusCode, mixed $responseBody, string $message)
    {
        parent::__construct($message, $statusCode);
        $this->statusCode = $statusCode;
        $this->responseBody = $responseBody;
    }
}
