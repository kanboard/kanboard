<?php

namespace KanboardTests\units;

use Psr\Log\AbstractLogger;
use Psr\Log\LogLevel;

/**
 * Logger that records error messages for test assertions
 */
class RecordingLogger extends AbstractLogger
{
    public array $errors = [];

    public function log($level, string|\Stringable $message, array $context = []): void
    {
        if ($level === LogLevel::ERROR) {
            $this->errors[] = (string) $message;
        }
    }
}
