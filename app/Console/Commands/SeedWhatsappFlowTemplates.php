<?php

namespace App\Console\Commands;

use App\Support\WhatsappFlowTemplateLibrary;
use Illuminate\Console\Command;

/** (Re)seed the starter WhatsApp Flow library — run after deploying new templates. */
class SeedWhatsappFlowTemplates extends Command
{
    protected $signature = 'whatsapp:flow-templates';

    protected $description = 'Compile and upsert the starter WhatsApp Flow templates (EMI calculator, visit booking, price configurator…)';

    public function handle(): int
    {
        $count = WhatsappFlowTemplateLibrary::seed();

        $this->info("{$count} WhatsApp Flow template(s) are up to date.");

        return self::SUCCESS;
    }
}
