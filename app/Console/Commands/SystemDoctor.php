<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use ReflectionClass;
use Throwable;

/**
 * One-shot health report for a deployment: which tables the app's models
 * expect are missing, which migrations are pending, and whether the
 * database connection is reachable. Run `php artisan leadflow:doctor`.
 */
class SystemDoctor extends Command
{
    protected $signature = 'leadflow:doctor {--json : Output raw JSON}';

    protected $description = 'Check database tables, migrations and storage permissions for common runtime errors';

    public function handle(): int
    {
        $report = ['database' => 'ok', 'pending_migrations' => [], 'missing_tables' => [], 'storage_writable' => false, 'errors' => []];

        try {
            DB::connection()->getPdo();
        } catch (Throwable $e) {
            $report['database'] = 'FAILED: '.$e->getMessage();
            $this->render($report);

            return self::FAILURE;
        }

        try {
            $migrator = app('migrator');
            $files = $migrator->getMigrationFiles($migrator->paths() + [database_path('migrations')]);
            $ran = $migrator->repositoryExists() ? $migrator->getRepository()->getRan() : [];
            $report['pending_migrations'] = array_values(array_diff(
                array_map(fn ($path) => $migrator->getMigrationName($path), $files),
                $ran
            ));
        } catch (Throwable $e) {
            $report['errors'][] = 'Could not read migration status: '.$e->getMessage();
        }

        $expected = $this->expectedTables();
        $existing = Schema::getTableListing();
        $existing = array_map(fn ($t) => Str::afterLast($t, '.'), $existing);

        foreach ($expected as $model => $table) {
            if (! in_array($table, $existing, true)) {
                $report['missing_tables'][] = ['model' => $model, 'table' => $table];
            }
        }
        usort($report['missing_tables'], fn ($a, $b) => strcmp($a['table'], $b['table']));

        $storage = storage_path();
        $report['storage_writable'] = is_writable($storage.'/framework') || is_writable($storage);
        $report['bootstrap_cache_writable'] = is_writable(base_path('bootstrap/cache'));

        $this->render($report);

        $ok = $report['database'] === 'ok' && $report['missing_tables'] === [] && $report['pending_migrations'] === [] && $report['storage_writable'];

        return $ok ? self::SUCCESS : self::FAILURE;
    }

    /** @return array<string, string> model => table */
    protected function expectedTables(): array
    {
        $tables = [];

        foreach (File::allFiles(app_path('Models')) as $file) {
            $class = 'App\\Models\\'.str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname());

            if (! class_exists($class)) {
                continue;
            }

            try {
                $reflection = new ReflectionClass($class);
                if (! $reflection->isSubclassOf(Model::class) || $reflection->isAbstract()) {
                    continue;
                }
                /** @var Model $instance */
                $instance = $reflection->newInstance();
                $tables[$reflection->getShortName()] = $instance->getTable();
            } catch (Throwable $e) {
                $this->components->warn($class.': '.$e->getMessage());
            }
        }

        return $tables;
    }

    protected function render(array $report): void
    {
        if ($this->option('json')) {
            $this->line(json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            return;
        }

        $this->newLine();
        $this->components->twoColumnDetail('<fg=white>Database</>', $report['database'] === 'ok' ? '<fg=green>connected</>' : "<fg=red>{$report['database']}</>");

        $this->components->twoColumnDetail('<fg=white>Pending migrations</>', $report['pending_migrations'] === [] ? '<fg=green>none</>' : '<fg=yellow>'.count($report['pending_migrations']).'</>');
        foreach ($report['pending_migrations'] as $m) {
            $this->line('  - '.$m);
        }

        $this->components->twoColumnDetail('<fg=white>Missing tables</>', $report['missing_tables'] === [] ? '<fg=green>none</>' : '<fg=red>'.count($report['missing_tables']).'</>');
        foreach ($report['missing_tables'] as $missing) {
            $this->line("  - <fg=red>{$missing['table']}</>  ({$missing['model']})");
        }

        $this->components->twoColumnDetail('<fg=white>storage/ writable</>', $report['storage_writable'] ? '<fg=green>yes</>' : '<fg=red>NO — sessions/logs/views will fail</>');
        $this->components->twoColumnDetail('<fg=white>bootstrap/cache writable</>', ($report['bootstrap_cache_writable'] ?? false) ? '<fg=green>yes</>' : '<fg=red>NO — config/route cache will fail</>');

        foreach ($report['errors'] as $error) {
            $this->components->warn($error);
        }

        $this->newLine();
        if ($report['missing_tables'] !== [] || $report['pending_migrations'] !== []) {
            $this->components->info('Run: php artisan migrate  (add missing tables), then php artisan config:clear && php artisan route:clear && php artisan view:clear');
        }
        $this->newLine();
    }
}
