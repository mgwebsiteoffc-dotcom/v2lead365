<?php

namespace App\Console\Commands;

use App\Events\CallSignalUpdated;
use App\Models\Call;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Broadcast;
use Pusher\Pusher;
use Throwable;

class DiagnoseBroadcast extends Command
{
    protected $signature = 'diagnose:broadcast';

    protected $description = 'Diagnose why real-time call signaling (Pusher) is not reaching the browser';

    public function handle(): int
    {
        $ok = true;

        $this->info('=== 1. Effective config ===');
        $default = config('broadcasting.default');
        $this->line("config('broadcasting.default') = {$default}");
        $this->line("env('BROADCAST_CONNECTION')     = " . var_export(env('BROADCAST_CONNECTION'), true));
        $this->line("env('BROADCAST_DRIVER')         = " . var_export(env('BROADCAST_DRIVER'), true));

        if ($default !== 'pusher') {
            $ok = false;
            $this->error("FAIL: effective broadcast driver is '{$default}', not 'pusher'. This alone explains events never reaching the browser.");
        } else {
            $this->info("OK: effective driver resolves to 'pusher'.");
        }

        $pusherConfig = config('broadcasting.connections.pusher.key')
            . '/' . config('broadcasting.connections.pusher.options.cluster');
        $this->line("pusher key/cluster = {$pusherConfig}");

        $this->newLine();
        $this->info('=== 2. Stale config cache check ===');
        $cachePath = base_path('bootstrap/cache/config.php');
        if (file_exists($cachePath)) {
            $ok = false;
            $this->error("FAIL: {$cachePath} exists — Laravel is serving a CACHED config snapshot, not live .env values.");
            $cached = include $cachePath;
            $cachedDefault = $cached['broadcasting']['default'] ?? '(missing)';
            $this->line("Cached broadcasting.default inside that file = {$cachedDefault}");
            if ($cachedDefault !== $default) {
                $this->error('MISMATCH: the cached value differs from what config() resolves to right now in this process — the cache is definitely stale.');
            }
            $this->warn('Fix: run `php artisan config:clear` on this server, then re-test. If your deploy script runs `config:cache`, make sure it runs AFTER .env has the correct BROADCAST_CONNECTION/PUSHER_* values, and re-deploy.');
        } else {
            $this->info('OK: no cached config file found — config is read live from .env.');
        }

        $this->newLine();
        $this->info('=== 3. Resolved broadcaster class ===');
        try {
            $driver = Broadcast::connection();
            $this->line('Broadcast::connection() resolved to: ' . get_class($driver));
            if (!str_contains(get_class($driver), 'Pusher')) {
                $ok = false;
                $this->error('FAIL: the resolved broadcaster is not the Pusher broadcaster.');
            } else {
                $this->info('OK: resolved broadcaster is the Pusher broadcaster.');
            }
        } catch (Throwable $e) {
            $ok = false;
            $this->error('FAIL: could not resolve broadcaster — ' . $e->getMessage());
        }

        $this->newLine();
        $this->info('=== 4. Raw Pusher API reachability + credentials (bypasses Laravel config resolution entirely) ===');
        try {
            $pusher = new Pusher(
                config('broadcasting.connections.pusher.key'),
                config('broadcasting.connections.pusher.secret'),
                config('broadcasting.connections.pusher.app_id'),
                config('broadcasting.connections.pusher.options', [])
            );
            $response = $pusher->trigger('diagnose-test-channel', 'diagnose-test-event', [
                'message' => 'diagnose:broadcast test at ' . now()->toDateTimeString(),
            ]);
            $this->info('OK: raw Pusher trigger() succeeded. Response: ' . json_encode($response));
            $this->line('If you have the Pusher dashboard debug console open for this app, you should see this event arrive right now on channel "diagnose-test-channel".');
        } catch (Throwable $e) {
            $ok = false;
            $this->error('FAIL: raw Pusher trigger() threw an exception — credentials, network/firewall, or cluster mismatch: ' . $e->getMessage());
        }

        $this->newLine();
        $this->info('=== 5. Full app event dispatch (App\\Events\\CallSignalUpdated) with a throwaway Call ===');
        try {
            $fakeCall = new Call([
                'status' => 'connected',
                'conversation_id' => 0,
            ]);
            $fakeCall->id = 0;

            event(new CallSignalUpdated(
                (int) (auth()->id() ?? 1),
                $fakeCall,
                'status',
                ['status' => 'diagnose-test']
            ));
            $this->info('OK: event(new CallSignalUpdated(...)) dispatched without throwing. Check above output/logs for which broadcaster actually handled it (look for a "Broadcasting [call.signal]" log line — if you see one from THIS run in storage/logs, the log driver is still being used).');
        } catch (Throwable $e) {
            $ok = false;
            $this->error('FAIL: dispatching CallSignalUpdated threw — ' . $e->getMessage());
        }

        $this->newLine();
        if ($ok) {
            $this->info('=== RESULT: All checks passed. Pusher broadcasting appears to be working correctly on this server. ===');
        } else {
            $this->error('=== RESULT: One or more checks FAILED — see above for the specific fix. ===');
        }

        return $ok ? Command::SUCCESS : Command::FAILURE;
    }
}
