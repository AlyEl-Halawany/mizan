<?php

namespace App\Exceptions;

class InvalidTransition extends DomainRuleViolation
{
    public static function between(string $from, string $to, string $reason = ''): self
    {
        $message = "A shipment cannot move from [{$from}] to [{$to}].";

        if ($reason !== '') {
            $message .= ' '.$reason;
        }

        return new self($message);
    }
}
