<?php

namespace App\Http\Controllers;

use App\Models\PipelineStage;
use App\Services\LeadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeadImportController extends Controller
{
    public function __construct(
        protected LeadService $leadService
    ) {}

    /**
     * Show import form
     */
    public function show(): View
    {
        return view('leads.import');
    }

    /**
     * Process CSV import
     */
    public function process(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => 'required|mimes:csv,txt|max:5120',
        ]);

        $orgId = $this->organizationId();
        $userId = auth()->id();

        $file = $request->file('file');
        $path = $file->getRealPath();

        $handle = fopen($path, 'r');
        if (!$handle) {
            return back()->withErrors(['file' => 'Could not read the file.']);
        }

        // Read header
        $header = fgetcsv($handle);
        if (!$header) {
            fclose($handle);
            return back()->withErrors(['file' => 'File is empty.']);
        }

        // Normalize headers
        $header = array_map(function ($h) {
            return strtolower(trim(str_replace([' ', '-'], '_', $h)));
        }, $header);

        // Map columns
        $columnMap = $this->mapColumns($header);

        $imported = 0;
        $skipped = 0;
        $errors = [];

        $defaultStage = PipelineStage::where('organization_id', $orgId)
            ->where('is_default', true)
            ->first();

        $lineNumber = 1;
        while (($row = fgetcsv($handle)) !== false) {
            $lineNumber++;

            try {
                $data = $this->mapRowToData($row, $header, $columnMap);

                if (empty($data['name']) && empty($data['phone']) && empty($data['email'])) {
                    $skipped++;
                    continue;
                }

                if (empty($data['name'])) {
                    $data['name'] = $data['email'] ?? $data['phone'] ?? 'Unknown';
                }

                $data['source'] = 'import';
                $data['pipeline_stage_id'] = $defaultStage?->id;

                $this->leadService->createLead($orgId, $data, $userId, [
                    'skip_side_effects' => true,
                ]);
                $imported++;
            } catch (\Exception $e) {
                $skipped++;

                if (count($errors) < 10) {
                    $errors[] = "Line {$lineNumber}: " . $e->getMessage();
                }
            }
        }

        fclose($handle);

        $message = "{$imported} leads imported successfully.";
        if ($skipped > 0) {
            $message .= " {$skipped} rows skipped.";
        }

        if (!empty($errors)) {
            return redirect()->route('leads.index')
                ->with('success', $message)
                ->with('import_errors', $errors);
        }

        return redirect()->route('leads.index')
            ->with('success', $message);
    }

    /**
     * Download sample CSV template
     */
    public function downloadTemplate()
    {
        $filename = 'leadflow_import_template.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () {
            $file = fopen('php://output', 'w');

            fputcsv($file, ['Name', 'Phone', 'Email', 'City', 'Deal Value', 'Priority', 'Tags', 'Notes']);
            fputcsv($file, ['Rajesh Kumar', '9876543210', 'rajesh@example.com', 'Mumbai', '50000', 'hot', 'facebook,interested', 'Interested in 2BHK']);
            fputcsv($file, ['Priya Sharma', '8765432109', 'priya@example.com', 'Delhi', '75000', 'warm', 'website', 'Called once']);

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Map CSV columns to lead fields
     */
    protected function mapColumns(array $headers): array
    {
        $map = [];

        $fieldMappings = [
            'name' => ['name', 'full_name', 'fullname', 'lead_name', 'contact_name', 'customer_name'],
            'phone' => ['phone', 'mobile', 'phone_number', 'mobile_number', 'contact_number', 'tel', 'telephone'],
            'email' => ['email', 'email_address', 'e_mail', 'mail'],
            'city' => ['city', 'location', 'place'],
            'state' => ['state', 'province', 'region'],
            'deal_value' => ['deal_value', 'amount', 'value', 'budget', 'deal_amount', 'revenue'],
            'priority' => ['priority', 'lead_priority', 'status'],
            'tags' => ['tags', 'labels', 'categories'],
            'notes' => ['notes', 'note', 'comment', 'comments', 'description', 'message', 'remarks'],
            'source' => ['source', 'lead_source', 'channel'],
        ];

        foreach ($fieldMappings as $field => $possibleNames) {
            foreach ($headers as $index => $header) {
                if (in_array($header, $possibleNames)) {
                    $map[$field] = $index;
                    break;
                }
            }
        }

        return $map;
    }

    /**
     * Map a CSV row to lead data array
     */
    protected function mapRowToData(array $row, array $headers, array $columnMap): array
    {
        $data = [];

        foreach ($columnMap as $field => $index) {
            if (isset($row[$index]) && trim($row[$index]) !== '') {
                $value = trim($row[$index]);

                if ($field === 'tags') {
                    $data[$field] = array_map('trim', explode(',', $value));
                } elseif ($field === 'deal_value') {
                    $data[$field] = (float) preg_replace('/[^0-9.]/', '', $value);
                } elseif ($field === 'priority') {
                    $value = strtolower($value);
                    $data[$field] = in_array($value, ['hot', 'warm', 'cold', 'normal']) ? $value : 'normal';
                } else {
                    $data[$field] = $value;
                }
            }
        }

        return $data;
    }
}