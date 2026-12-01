<?php

namespace App\Console\Commands;

use App\Models\MessageTemplate;
use App\Models\WhatsappAccount;
use App\Services\WhatsappApiService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class CheckPendingTemplateStatus extends Command
{
    protected $signature = 'whatsapp:check-template-status
                            {--dry-run : Show what would be updated without saving}';

    protected $description = 'Poll Meta and update status of all pending/submitted templates across all accounts';

    public function handle(WhatsappApiService $whatsappApi): int
    {
        $dryRun = $this->option('dry-run');

        // Find all accounts that have at least one pending/submitted template
        $accountIds = MessageTemplate::whereIn('status', ['pending', 'submitted', 'in_appeal'])
            ->distinct()
            ->pluck('whatsapp_account_id');

        if ($accountIds->isEmpty()) {
            $this->line('No pending templates found. Nothing to check.');
            return Command::SUCCESS;
        }

        $accounts = WhatsappAccount::where('status', 'connected')
            ->whereIn('id', $accountIds)
            ->get();

        if ($accounts->isEmpty()) {
            $this->warn('No connected accounts with pending templates.');
            return Command::SUCCESS;
        }

        $this->info("Checking template status for {$accounts->count()} account(s)...");

        $updated  = 0;
        $failed   = 0;
        $checked  = 0;

        foreach ($accounts as $account) {
            $this->line("  → Account #{$account->id}: {$account->display_name} ({$account->phone_number})");

            $result = $whatsappApi->getTemplates($account);

            if (!$result['success']) {
                $this->error("    ✗ API call failed: " . ($result['error'] ?? 'Unknown error'));
                Log::channel('whatsapp')->error('CheckPendingTemplateStatus: API failed', [
                    'account_id' => $account->id,
                    'error'      => $result['error'] ?? 'Unknown',
                ]);
                $failed++;
                continue;
            }

            // Build a lookup map: name+language => remote template data
            $remoteMap = [];
            foreach ($result['data'] as $remote) {
                $key = ($remote['name'] ?? '') . '::' . ($remote['language'] ?? '');
                $remoteMap[$key] = $remote;
            }

            // Load only pending templates for this account
            $pendingTemplates = MessageTemplate::where('whatsapp_account_id', $account->id)
                ->whereIn('status', ['pending', 'submitted', 'in_appeal'])
                ->get();

            foreach ($pendingTemplates as $template) {
                $checked++;
                $key    = $template->name . '::' . $template->language;
                $remote = $remoteMap[$key] ?? null;

                if (!$remote) {
                    $this->line("    ? Template '{$template->name}' not found on Meta (may still be processing)");
                    continue;
                }

                $newStatus  = strtolower($remote['status'] ?? 'pending');
                $metaId     = $remote['id'] ?? $template->template_id_meta;
                $rejectReason = isset($remote['rejected_reason']) && $remote['rejected_reason'] !== 'NONE'
                    ? $remote['rejected_reason']
                    : null;

                if ($newStatus === $template->status && $metaId === $template->template_id_meta) {
                    continue; // no change
                }

                $this->line("    ↳ '{$template->name}': {$template->status} → {$newStatus}");

                if (!$dryRun) {
                    $template->update([
                        'status'           => $newStatus,
                        'template_id_meta' => $metaId,
                        'rejection_reason' => $rejectReason,
                    ]);
                }

                Log::channel('whatsapp')->info('Template status updated', [
                    'account_id'  => $account->id,
                    'template'    => $template->name,
                    'old_status'  => $template->status,
                    'new_status'  => $newStatus,
                    'dry_run'     => $dryRun,
                ]);

                $updated++;
            }
        }

        $summary = "Done. Checked: {$checked} | Updated: {$updated} | Failed accounts: {$failed}";
        $this->info($summary);

        Log::channel('whatsapp')->info('CheckPendingTemplateStatus complete', [
            'checked' => $checked,
            'updated' => $updated,
            'failed'  => $failed,
        ]);

        return Command::SUCCESS;
    }
}
