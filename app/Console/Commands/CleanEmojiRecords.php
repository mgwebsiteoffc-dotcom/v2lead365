<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * One-time cleanup: records saved before the no-emoji update still carry emojis
 * (notification icons, widget headlines, automation messages, activity notes...).
 * New records are written without emojis; this makes old ones match.
 */
class CleanEmojiRecords extends Command
{
    protected $signature = 'data:clean-emojis {--dry-run : Show what would change without saving}';

    protected $description = 'Remove emojis from existing records (notifications, widgets, automations, activity notes, announcements, stage names, greetings)';

    private const TEXT_COLUMNS = [
        'widgets' => ['name'],
        'automations' => ['name', 'description'],
        'activities' => ['content'],
        'announcements' => ['title', 'content'],
        'pipeline_stages' => ['name'],
        'greetings' => ['title', 'message'],
    ];

    private const JSON_COLUMNS = [
        'notifications' => ['data'],
        'widgets' => ['config', 'trigger_settings'],
        'automations' => ['trigger_conditions', 'actions'],
        'automation_steps' => ['config', 'branches'],
    ];

    /** Keys whose value is only an icon: the emoji becomes the matching SVG icon name. */
    private const ICON_KEYS = ['source_icon', 'icon', 'type_icon', 'status_icon'];

    private const ICON_MAP = [
        "\u{1F514}" => 'bell',
        "\u{23F0}" => 'clock',
        "\u{1F4DE}" => 'phone',
        "\u{1F4AC}" => 'message-circle',
        "\u{1F4E7}" => 'mail',
        "\u{1F4DD}" => 'edit',
        "\u{1F4E5}" => 'download',
        "\u{1F465}" => 'users',
        "\u{1F3AF}" => 'target',
        "\u{1F4CA}" => 'chart',
        "\u{1F680}" => 'rocket',
        "\u{2705}" => 'check-circle',
        "\u{274C}" => 'x-circle',
        "\u{26A0}" => 'alert-triangle',
        "\u{1F389}" => 'sparkles',
        "\u{1F4BC}" => 'briefcase',
        "\u{1F464}" => 'user',
        "\u{1F91D}" => 'user-check',
        "\u{1F4C5}" => 'calendar',
        "\u{2B50}" => 'star',
        "\u{1F534}" => 'circle',
        "\u{1F7E2}" => 'circle',
        "\u{1F4D8}" => 'facebook',
        "\u{1F4CB}" => 'file-text',
        "\u{1F517}" => 'link',
        "\u{1F511}" => 'key',
        "\u{1F4B3}" => 'credit-card',
        "\u{1F4B0}" => 'wallet',
        "\u{1F4E3}" => 'megaphone',
    ];

    private const EMOJI = '/[\x{1F300}-\x{1FAFF}\x{1F000}-\x{1F2FF}\x{2600}-\x{27BF}\x{1F900}-\x{1F9FF}\x{2300}-\x{23FF}\x{2B00}-\x{2BFF}\x{219A}-\x{21FF}\x{FE0F}\x{200D}]+/u';

    private int $changedRows = 0;

    private int $changedFields = 0;

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        foreach (['text' => self::TEXT_COLUMNS, 'json' => self::JSON_COLUMNS] as $kind => $tables) {
            foreach ($tables as $table => $columns) {
                if (!Schema::hasTable($table)) {
                    $this->components->twoColumnDetail($table, '<fg=yellow>table not found, skipped</fg>');
                    continue;
                }

                $columns = array_values(array_filter($columns, fn ($column) => Schema::hasColumn($table, $column)));
                if ($columns === []) {
                    continue;
                }

                $before = $this->changedRows;
                $this->cleanTable($table, $columns, $kind === 'json', $dryRun);
                $this->components->twoColumnDetail($table . ' (' . implode(', ', $columns) . ')', $this->changedRows - $before . ' rows' . ($dryRun ? ' (dry run)' : ''));
            }
        }

        $this->newLine();
        $this->info(($dryRun ? 'Would update ' : 'Updated ') . $this->changedRows . ' row(s), ' . $this->changedFields . ' field(s).');

        return self::SUCCESS;
    }

    private function cleanTable(string $table, array $columns, bool $json, bool $dryRun): void
    {
        DB::table($table)
            ->select(array_merge(['id'], $columns))
            ->orderBy('id')
            ->chunkById(500, function ($rows) use ($table, $columns, $json, $dryRun) {
                foreach ($rows as $row) {
                    $updates = [];
                    foreach ($columns as $column) {
                        $value = $row->{$column};
                        if ($value === null || $value === '') {
                            continue;
                        }
                        $clean = $json ? $this->cleanJson($value) : $this->cleanText((string) $value);
                        if ($clean !== null && $clean !== $value) {
                            $updates[$column] = $clean;
                        }
                    }

                    if ($updates === []) {
                        continue;
                    }

                    $this->changedRows++;
                    $this->changedFields += count($updates);
                    if (!$dryRun) {
                        try {
                            DB::table($table)->where('id', $row->id)->update($updates);
                        } catch (Throwable $e) {
                            $this->error("Could not update {$table} #{$row->id}: " . $e->getMessage());
                        }
                    }
                }
            });
    }

    private function cleanText(string $value): string
    {
        $clean = preg_replace(self::EMOJI, '', $value) ?? $value;
        $clean = preg_replace("/[ \t]{2,}/", ' ', $clean) ?? $clean;
        $clean = preg_replace("/[ \t]+\n/", "\n", $clean) ?? $clean;

        return trim($clean);
    }

    /** @return string|null cleaned JSON, or null when nothing changed / the value is not JSON */
    private function cleanJson(string $value): ?string
    {
        $decoded = json_decode($value, true);
        if (!is_array($decoded)) {
            return null;
        }

        $cleaned = $this->walk($decoded);
        if ($cleaned === $decoded) {
            return null;
        }

        return json_encode($cleaned, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function walk(mixed $value): mixed
    {
        if (is_array($value)) {
            $out = [];
            foreach ($value as $key => $item) {
                $item = is_string($item) && in_array((string) $key, self::ICON_KEYS, true)
                    ? $this->cleanIcon($item)
                    : $this->walk($item);
                $out[$key] = $item;
            }

            return $out;
        }

        return is_string($value) ? $this->cleanText($value) : $value;
    }

    /** An icon field: a known emoji becomes its icon name; anything else with emojis becomes empty. */
    private function cleanIcon(string $value): string
    {
        $trimmed = preg_replace('/[\x{FE0F}\x{200D}]/u', '', trim($value)) ?? trim($value);
        if (isset(self::ICON_MAP[$trimmed])) {
            return self::ICON_MAP[$trimmed];
        }

        $clean = preg_replace(self::EMOJI, '', $trimmed) ?? $trimmed;

        return trim($clean);
    }
}
