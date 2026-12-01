<?php

namespace App\Services;

class WhatsappFlowCompiler
{
    public function compile(array $builderData): array
    {
        $screens = $builderData['screens'] ?? [];

        $compiled = collect($screens)->map(function ($screen) {
            $fields = collect($screen['fields'] ?? []);

            $compiledFields = $fields
                ->map(fn($field) => $this->compileField($field))
                ->filter()
                ->toArray();

            $payload = $this->buildCompletePayload($compiledFields);
            $payloadTypes = $this->buildPayloadTypes($compiledFields);

            $children = collect($compiledFields)
                ->map(function ($component) use ($payload) {
                    if (($component['type'] ?? null) === 'Footer'
                        && in_array($component['on-click-action']['name'] ?? null, ['complete', 'navigate'], true)) {
                        $component['on-click-action']['payload'] = $payload;
                    }

                    return $component;
                })
                // Meta requires Footer to be the last component in the Form, regardless of build order.
                ->sortBy(fn($component) => ($component['type'] ?? null) === 'Footer' ? 1 : 0)
                ->values()
                ->toArray();

            $navigateFooter = collect($children)->first(function ($component) {
                return ($component['type'] ?? null) === 'Footer'
                    && ($component['on-click-action']['name'] ?? null) === 'navigate';
            });

            return [
                'id' => $screen['id'] ?? 'FIRST_ENTRY_SCREEN',
                'title' => $screen['title'] ?? 'Untitled Screen',
                'terminal' => (bool)($screen['terminal'] ?? false),
                'form_name' => $screen['form_name'] ?? 'form_' . strtolower($screen['id'] ?? 'screen'),
                'children' => $children,
                'navigate_target' => $navigateFooter['on-click-action']['next']['name'] ?? null,
                'outgoing_payload_types' => $payloadTypes,
            ];
        })->values();

        // A screen's data model must declare every field passed into it via a
        // preceding screen's navigate payload, or Meta rejects publishing with
        // "missing in the next screen's data model".
        $incomingDataTypes = [];
        foreach ($compiled as $screen) {
            if ($screen['navigate_target'] && !empty($screen['outgoing_payload_types'])) {
                $incomingDataTypes[$screen['navigate_target']] = array_merge(
                    $incomingDataTypes[$screen['navigate_target']] ?? [],
                    $screen['outgoing_payload_types']
                );
            }
        }

        return $compiled->map(function ($screen) use ($incomingDataTypes) {
            $incoming = $incomingDataTypes[$screen['id']] ?? [];

            $data = empty($incoming)
                ? new \stdClass()
                : collect($incoming)->map(fn($meta) => [
                    'type' => $meta['type'],
                    '__example__' => $meta['example'],
                ])->toArray();

            return [
                'id' => $screen['id'],
                'title' => $screen['title'],
                'data' => $data,
                'terminal' => $screen['terminal'],
                'layout' => [
                    'type' => 'SingleColumnLayout',
                    'children' => [
                        [
                            'type' => 'Form',
                            'name' => $screen['form_name'],
                            'children' => $screen['children'],
                        ],
                    ],
                ],
            ];
        })->values()->toArray();
    }

    protected function compileField(array $field): ?array
    {
        $type = $field['type'] ?? 'text_input';

        return match ($type) {
            'text_input' => [
                'type' => 'TextInput',
                'name' => $field['name'] ?? 'field_' . uniqid(),
                'label' => $field['label'] ?? 'Field',
                'required' => (bool)($field['required'] ?? false),
            ],

            'text_area' => [
                'type' => 'TextArea',
                'name' => $field['name'] ?? 'textarea_' . uniqid(),
                'label' => $field['label'] ?? 'Details',
                'required' => (bool)($field['required'] ?? false),
            ],

            'date_picker' => [
                'type' => 'DatePicker',
                'name' => $field['name'] ?? 'date_' . uniqid(),
                'label' => $field['label'] ?? 'Select Date',
                'required' => (bool)($field['required'] ?? false),
            ],

            'opt_in' => [
                'type' => 'OptIn',
                'name' => $field['name'] ?? 'optin_' . uniqid(),
                'label' => $field['label'] ?? 'I agree',
                'required' => (bool)($field['required'] ?? false),
            ],

            'dropdown' => [
                'type' => 'Dropdown',
                'name' => $field['name'] ?? 'dropdown_' . uniqid(),
                'label' => $field['label'] ?? 'Select Option',
                'required' => (bool)($field['required'] ?? false),
                'data-source' => $this->compileDataSource($field['options'] ?? []),
            ],

            'radio_buttons' => [
                'type' => 'RadioButtonsGroup',
                'name' => $field['name'] ?? 'radio_' . uniqid(),
                'label' => $field['label'] ?? 'Choose One',
                'required' => (bool)($field['required'] ?? false),
                'data-source' => $this->compileDataSource($field['options'] ?? []),
            ],

            'checkbox_group' => [
                'type' => 'CheckboxGroup',
                'name' => $field['name'] ?? 'checkbox_' . uniqid(),
                'label' => $field['label'] ?? 'Choose Options',
                'required' => (bool)($field['required'] ?? false),
                'data-source' => $this->compileDataSource($field['options'] ?? []),
            ],

            'footer' => $this->compileFooter($field),

            'text_heading' => [
                'type' => 'TextHeading',
                'text' => $field['text'] ?? 'Heading',
            ],

            'text_subheading' => [
                'type' => 'TextSubheading',
                'text' => $field['text'] ?? 'Subheading',
            ],

            'text_body' => $this->compileMarkdownText('TextBody', $field, 'Body text'),

            'text_caption' => $this->compileMarkdownText('TextCaption', $field, 'Caption text'),

            'rich_text' => [
                'type' => 'RichText',
                'text' => $this->splitRichTextLines($field['text'] ?? 'Rich text'),
            ],

            default => null,
        };
    }

    protected function compileDataSource(array $options): array
    {
        return collect($options)->map(function ($option) {
            return [
                'id' => $option['id'] ?? strtolower(str_replace(' ', '_', $option['title'] ?? 'option')),
                'title' => $option['title'] ?? 'Option',
            ];
        })->values()->toArray();
    }

    protected function compileFooter(array $field): array
    {
        $action = $field['action'] ?? 'complete';

        if ($action === 'navigate' && !empty($field['next_screen'])) {
            return [
                'type' => 'Footer',
                'label' => $field['label'] ?? 'Continue',
                'on-click-action' => [
                    'name' => 'navigate',
                    'next' => [
                        'type' => 'screen',
                        'name' => $field['next_screen'],
                    ],
                    'payload' => new \stdClass(),
                ],
            ];
        }

        return [
            'type' => 'Footer',
            'label' => $field['label'] ?? 'Submit',
            'on-click-action' => [
                'name' => 'complete',
                'payload' => new \stdClass(),
            ],
        ];
    }

    protected function compileMarkdownText(string $type, array $field, string $default): array
    {
        $component = [
            'type' => $type,
            'text' => $field['text'] ?? $default,
        ];

        if (!empty($field['markdown'])) {
            $component['markdown'] = true;
        }

        return $component;
    }

    protected function splitRichTextLines(string $text): array
    {
        $lines = collect(preg_split('/\r\n|\r|\n/', $text))
            ->map(fn($line) => trim($line))
            ->filter(fn($line) => $line !== '')
            ->values()
            ->toArray();

        return $lines ?: ['Rich text'];
    }

    protected function buildCompletePayload(array $compiledFields): array|\stdClass
    {
        $payload = [];

        foreach ($compiledFields as $component) {
            $type = $component['type'] ?? null;
            $name = $component['name'] ?? null;

            if (!$name) {
                continue;
            }

            if ($type === 'Footer') {
                continue;
            }

            $payload[$name] = '${form.' . $name . '}';
        }

        return $payload ?: new \stdClass();
    }

    protected function buildPayloadTypes(array $compiledFields): array
    {
        $types = [];

        foreach ($compiledFields as $component) {
            $type = $component['type'] ?? null;
            $name = $component['name'] ?? null;

            if (!$name || $type === 'Footer') {
                continue;
            }

            $firstOptionId = $component['data-source'][0]['id'] ?? 'option_1';

            $types[$name] = match ($type) {
                'OptIn' => ['type' => 'boolean', 'example' => true],
                'CheckboxGroup' => ['type' => 'array', 'example' => [$firstOptionId]],
                'Dropdown', 'RadioButtonsGroup' => ['type' => 'string', 'example' => $firstOptionId],
                default => ['type' => 'string', 'example' => 'Example'],
            };
        }

        return $types;
    }

    public function validateForSubmission(array $screens): array
    {
        $errors = [];

        if (empty($screens)) {
            return ['Flow must contain at least one screen.'];
        }

        $allScreenIds = collect($screens)->pluck('id')->filter()->values()->toArray();

        $screenIds = [];
        $terminalCount = 0;

        foreach ($screens as $index => $screen) {
            $humanIndex = $index + 1;
            $screenId = $screen['id'] ?? "screen_{$humanIndex}";

            if (empty($screen['id']) || !is_string($screen['id'])) {
                $errors[] = "Screen #{$humanIndex} is missing a valid id.";
            } elseif (!preg_match('/^[A-Za-z_]+$/', $screen['id'])) {
                $errors[] = "Screen id '{$screen['id']}' is invalid — Meta only allows letters and underscores (no numbers or other characters).";
            } elseif (in_array($screen['id'], $screenIds, true)) {
                $errors[] = "Duplicate screen id '{$screen['id']}' detected.";
            } else {
                $screenIds[] = $screen['id'];
            }

            if (($screen['id'] ?? null) === 'SUCCESS') {
                $errors[] = "Screen id 'SUCCESS' is reserved by Meta and cannot be used.";
            }

            if (empty($screen['layout']) || !is_array($screen['layout'])) {
                $errors[] = "Screen '{$screenId}' is missing layout.";
                continue;
            }

            if (($screen['layout']['type'] ?? null) !== 'SingleColumnLayout') {
                $errors[] = "Screen '{$screenId}' must use SingleColumnLayout.";
            }

            $form = $screen['layout']['children'][0] ?? null;

            if (!is_array($form) || ($form['type'] ?? null) !== 'Form') {
                $errors[] = "Screen '{$screenId}' must contain a Form as the first layout child.";
                continue;
            }

            $children = $form['children'] ?? [];
            if (!is_array($children) || empty($children)) {
                $errors[] = "Screen '{$screenId}' must contain at least one form component.";
            }

            $isTerminal = (bool)($screen['terminal'] ?? false);
            if ($isTerminal) {
                $terminalCount++;

                $hasCompleteFooter = collect($children)->contains(function ($component) {
                    return ($component['type'] ?? null) === 'Footer'
                        && (($component['on-click-action']['name'] ?? null) === 'complete');
                });

                if (!$hasCompleteFooter) {
                    $errors[] = "Terminal screen '{$screenId}' must include a Footer with complete action.";
                }
            } else {
                $navigateFooter = collect($children)->first(function ($component) {
                    return ($component['type'] ?? null) === 'Footer'
                        && (($component['on-click-action']['name'] ?? null) === 'navigate');
                });

                if ($navigateFooter) {
                    $target = $navigateFooter['on-click-action']['next']['name'] ?? null;

                    if (!$target) {
                        $errors[] = "Screen '{$screenId}' has a Navigate Footer with no target screen selected.";
                    } elseif (!in_array($target, $allScreenIds, true)) {
                        $errors[] = "Screen '{$screenId}' navigates to unknown screen '{$target}'.";
                    }
                }
            }
        }

        if ($terminalCount === 0) {
            $errors[] = 'Flow must have at least one terminal screen.';
        }

        return $errors;
    }
}