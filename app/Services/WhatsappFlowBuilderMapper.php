<?php

namespace App\Services;

use Illuminate\Support\Str;

class WhatsappFlowBuilderMapper
{
    /**
     * Accepts the correct flat data-source array, or the legacy
     * {type, items} wrapped shape that older compiled flows stored.
     */
    protected function mapDataSourceOptions(array $dataSource): array
    {
        $items = array_is_list($dataSource) ? $dataSource : ($dataSource['items'] ?? []);

        return collect($items)->map(fn($item) => [
            'uid' => 'uid_' . Str::random(8),
            'id' => $item['id'] ?? '',
            'title' => $item['title'] ?? '',
        ])->toArray();
    }

    public function mapScreensToBuilder(array $screens): array
    {
        $warnings = [];
        $editable = true;

        $mappedScreens = collect($screens)->map(function ($screen) use (&$warnings, &$editable) {
            $form = $screen['layout']['children'][0] ?? null;

            if (!$form || ($form['type'] ?? null) !== 'Form') {
                $editable = false;
                $warnings[] = "Screen '{$screen['id']}' does not use a standard Form layout.";
                return null;
            }

            $fields = collect($form['children'] ?? [])->map(function ($field) use (&$warnings, &$editable) {
                $type = $field['type'] ?? '';

                return match ($type) {
                    'TextInput' => [
                        'uid' => 'uid_' . Str::random(8),
                        'type' => 'text_input',
                        'name' => $field['name'] ?? '',
                        'label' => $field['label'] ?? '',
                        'required' => $field['required'] ?? false,
                    ],

                    'TextArea' => [
                        'uid' => 'uid_' . Str::random(8),
                        'type' => 'text_area',
                        'name' => $field['name'] ?? '',
                        'label' => $field['label'] ?? '',
                        'required' => $field['required'] ?? false,
                    ],

                    'DatePicker' => [
                        'uid' => 'uid_' . Str::random(8),
                        'type' => 'date_picker',
                        'name' => $field['name'] ?? '',
                        'label' => $field['label'] ?? '',
                        'required' => $field['required'] ?? false,
                    ],

                    'OptIn' => [
                        'uid' => 'uid_' . Str::random(8),
                        'type' => 'opt_in',
                        'name' => $field['name'] ?? '',
                        'label' => $field['label'] ?? '',
                        'required' => $field['required'] ?? false,
                    ],

                    'Dropdown' => [
                        'uid' => 'uid_' . Str::random(8),
                        'type' => 'dropdown',
                        'name' => $field['name'] ?? '',
                        'label' => $field['label'] ?? '',
                        'required' => $field['required'] ?? false,
                        'options' => $this->mapDataSourceOptions($field['data-source'] ?? []),
                    ],

                    'RadioButtonsGroup' => [
                        'uid' => 'uid_' . Str::random(8),
                        'type' => 'radio_buttons',
                        'name' => $field['name'] ?? '',
                        'label' => $field['label'] ?? '',
                        'required' => $field['required'] ?? false,
                        'options' => $this->mapDataSourceOptions($field['data-source'] ?? []),
                    ],

                    'CheckboxGroup' => [
                        'uid' => 'uid_' . Str::random(8),
                        'type' => 'checkbox_group',
                        'name' => $field['name'] ?? '',
                        'label' => $field['label'] ?? '',
                        'required' => $field['required'] ?? false,
                        'options' => $this->mapDataSourceOptions($field['data-source'] ?? []),
                    ],

                    'Footer' => [
                        'uid' => 'uid_' . Str::random(8),
                        'type' => 'footer',
                        'label' => $field['label'] ?? 'Submit',
                        'action' => ($field['on-click-action']['name'] ?? 'complete') === 'navigate' ? 'navigate' : 'complete',
                        'next_screen' => $field['on-click-action']['next']['name'] ?? '',
                    ],

                    'TextHeading' => [
                        'uid' => 'uid_' . Str::random(8),
                        'type' => 'text_heading',
                        'text' => $field['text'] ?? '',
                    ],

                    'TextSubheading' => [
                        'uid' => 'uid_' . Str::random(8),
                        'type' => 'text_subheading',
                        'text' => $field['text'] ?? '',
                    ],

                    'TextBody' => [
                        'uid' => 'uid_' . Str::random(8),
                        'type' => 'text_body',
                        'text' => $field['text'] ?? '',
                        'markdown' => $field['markdown'] ?? false,
                    ],

                    'TextCaption' => [
                        'uid' => 'uid_' . Str::random(8),
                        'type' => 'text_caption',
                        'text' => $field['text'] ?? '',
                        'markdown' => $field['markdown'] ?? false,
                    ],

                    'RichText' => [
                        'uid' => 'uid_' . Str::random(8),
                        'type' => 'rich_text',
                        'text' => implode("\n", (array)($field['text'] ?? [])),
                    ],

                    default => function () use (&$warnings, &$editable, $field, $type) {
                        $editable = false;
                        $warnings[] = "Unsupported field type detected: {$type}";
                        return [
                            'uid' => 'uid_' . Str::random(8),
                            'type' => 'unsupported',
                            'original_type' => $type,
                            'raw' => $field,
                        ];
                    },
                };
            })->values()->toArray();

            return [
                'uid' => 'uid_' . Str::random(8),
                'id' => $screen['id'] ?? 'FIRST_ENTRY_SCREEN',
                'title' => $screen['title'] ?? 'Untitled',
                'terminal' => $screen['terminal'] ?? false,
                'form_name' => $form['name'] ?? 'form_1',
                'fields' => $fields,
            ];
        })->filter()->values()->toArray();

        return [
            'builder_data' => ['screens' => $mappedScreens],
            'editable' => $editable,
            'warning' => !empty($warnings) ? implode(' ', $warnings) : null,
        ];
    }
}