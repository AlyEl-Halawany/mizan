<?php

namespace App\Domain\Webhooks;

use App\Models\Carrier;

class WebhookSigner
{
    /** Signatures older or newer than this many seconds are rejected. */
    public const TOLERANCE_SECONDS = 300;

    public function sign(Carrier $carrier, string $timestamp, string $body): string
    {
        return hash_hmac('sha256', $timestamp.'.'.$body, $carrier->webhook_secret);
    }

    public function verify(Carrier $carrier, ?string $timestamp, ?string $signature, string $body, ?int $now = null): bool
    {
        if ($timestamp === null || $signature === null || ! ctype_digit($timestamp)) {
            return false;
        }

        $now ??= time();

        if (abs($now - (int) $timestamp) > self::TOLERANCE_SECONDS) {
            return false;
        }

        $expected = $this->sign($carrier, $timestamp, $body);

        return hash_equals($expected, $signature);
    }
}
