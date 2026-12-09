<?php

namespace App\Console\Commands;

use App\Jobs\SendOutboxMessage;
use App\Models\OutboxMessage;
use Illuminate\Console\Command;

class WorkOutbox extends Command
{
    protected $signature = 'outbox:work {--limit=50}';

    protected $description = 'Dispatch pending outbox messages to their queue.';

    public function handle(): int
    {
        $messages = OutboxMessage::query()
            ->whereNull('processed_at')
            ->where('available_at', '<=', now())
            ->where('attempts', '<', 8)
            ->orderBy('id')
            ->limit((int) $this->option('limit'))
            ->get();

        foreach ($messages as $message) {
            SendOutboxMessage::dispatch($message->id);
        }

        $this->info("Dispatched {$messages->count()} outbox message(s).");

        return self::SUCCESS;
    }
}
