<?php

namespace App\Exceptions;

class RemittanceRejected extends DomainRuleViolation
{
    /** @param array<int, string> $errors */
    public function __construct(string $message, public readonly array $errors = [])
    {
        parent::__construct($message);
    }
}
