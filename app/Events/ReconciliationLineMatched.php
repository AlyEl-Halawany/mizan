<?php

namespace App\Events;

use App\Models\RemittanceLine;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Streams each remittance line result to the reconciliation workbench while a
 * statement is being matched.
 */
class ReconciliationLineMatched implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public readonly RemittanceLine $line) {}

    /** @return array<int, PrivateChannel> */
    public function broadcastOn(): array
    {
        return [new PrivateChannel('merchants.'.$this->line->remittance->merchant_id.'.reconciliation')];
    }

    public function broadcastAs(): string
    {
        return 'reconciliation.line';
    }

    /** @return array<string, mixed> */
    public function broadcastWith(): array
    {
        return [
            'remittance_id' => $this->line->remittance_id,
            'line_id' => $this->line->id,
            'shipment_reference' => $this->line->shipment_reference,
            'match_status' => $this->line->match_status->value,
            'label' => $this->line->match_status->label(),
            'tone' => $this->line->match_status->tone(),
            'variance_piastres' => $this->line->variance_piastres,
        ];
    }
}
