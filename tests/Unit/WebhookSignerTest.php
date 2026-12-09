<?php

namespace Tests\Unit;

use App\Domain\Webhooks\WebhookSigner;
use App\Models\Carrier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebhookSignerTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_accepts_a_fresh_signature_from_the_right_secret(): void
    {
        $carrier = Carrier::factory()->create(['webhook_secret' => 'shh']);
        $signer = new WebhookSigner;
        $timestamp = (string) now()->timestamp;
        $body = '{"event_id":"evt_1"}';

        $signature = $signer->sign($carrier, $timestamp, $body);

        $this->assertTrue($signer->verify($carrier, $timestamp, $signature, $body));
    }

    public function test_it_rejects_a_signature_made_with_another_secret(): void
    {
        $carrier = Carrier::factory()->create(['webhook_secret' => 'shh']);
        $other = Carrier::factory()->create(['webhook_secret' => 'other']);
        $signer = new WebhookSigner;
        $timestamp = (string) now()->timestamp;

        $signature = $signer->sign($other, $timestamp, '{}');

        $this->assertFalse($signer->verify($carrier, $timestamp, $signature, '{}'));
    }

    public function test_it_rejects_a_tampered_body(): void
    {
        $carrier = Carrier::factory()->create(['webhook_secret' => 'shh']);
        $signer = new WebhookSigner;
        $timestamp = (string) now()->timestamp;
        $signature = $signer->sign($carrier, $timestamp, '{"event_id":"evt_1"}');

        $this->assertFalse($signer->verify($carrier, $timestamp, $signature, '{"event_id":"evt_2"}'));
    }

    public function test_it_rejects_stale_timestamps(): void
    {
        $carrier = Carrier::factory()->create(['webhook_secret' => 'shh']);
        $signer = new WebhookSigner;
        $timestamp = (string) now()->subMinutes(10)->timestamp;
        $signature = $signer->sign($carrier, $timestamp, '{}');

        $this->assertFalse($signer->verify($carrier, $timestamp, $signature, '{}'));
    }

    public function test_it_rejects_missing_headers(): void
    {
        $carrier = Carrier::factory()->create(['webhook_secret' => 'shh']);

        $this->assertFalse((new WebhookSigner)->verify($carrier, null, null, '{}'));
    }
}
