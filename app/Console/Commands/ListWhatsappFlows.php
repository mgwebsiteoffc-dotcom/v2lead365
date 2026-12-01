<?php

namespace App\Console\Commands;

use App\Models\WhatsappFlow;
use Illuminate\Console\Command;

class ListWhatsappFlows extends Command
{
    protected $signature = 'whatsapp:list-flows';
    protected $description = 'List local WhatsApp flows';

    public function handle(): int
    {
        $flows = WhatsappFlow::with('whatsappAccount:id,display_name,phone_number')->get();

        if ($flows->isEmpty()) {
            $this->warn('No flows found.');
            return self::SUCCESS;
        }

        foreach ($flows as $flow) {
            $this->line("ID: {$flow->id}");
            $this->line("Name: {$flow->name}");
            $this->line("Meta Flow ID: {$flow->flow_id_meta}");
            $this->line("Status: {$flow->status}");
            $this->line("Account: " . ($flow->whatsappAccount?->display_name ?? $flow->whatsappAccount?->phone_number ?? 'N/A'));
            $this->line(str_repeat('-', 40));
        }

        return self::SUCCESS;
    }
}