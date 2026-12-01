<?php

namespace App\Services;

class WhatsappFlowMetaValidator
{
    public function validate(array $screens): array
    {
        $errors = [];

        if (empty($screens)) {
            return ['At least one compiled screen is required.'];
        }

        $screenIds = [];
        $hasTerminal = false;
        $hasSuccessTerminal = false;

        foreach ($screens as $screenIndex => $screen) {
            $screenNo = $screenIndex + 1;

            if (empty($screen['id'])) {
                $errors[] = "Compiled screen {$screenNo}: Missing id.";
            } else {
                if (in_array($screen['id'], $screenIds)) {
                    $errors[] = "Compiled screen {$screenNo}: Duplicate id '{$screen['id']}'.";
                }
                $screenIds[] = $screen['id'];
            }

            if (empty($screen['title'])) {
                $errors[] = "Compiled screen {$screenNo}: Missing title.";
            }

            if (!isset($screen['layout']) || ($screen['layout']['type'] ?? null) !== 'SingleColumnLayout') {
                $errors[] = "Compiled screen {$screenNo}: Layout must be SingleColumnLayout.";
                continue;
            }

            $children = $screen['layout']['children'] ?? [];
            if (empty($children)) {
                $errors[] = "Compiled screen {$screenNo}: Layout must contain children.";
                continue;
            }

            $form = collect($children)->firstWhere('type', 'Form');
            if (!$form) {
                $errors[] = "Compiled screen {$screenNo}: A Form child is required.";
                continue;
            }

            if (empty($form['name'])) {
                $errors[] = "Compiled screen {$screenNo}: Form name is required.";
            }

            $formChildren = $form['children'] ?? [];
            if (empty($formChildren)) {
                $errors[] = "Compiled screen {$screenNo}: Form must contain children.";
            }

            $hasFooter = false;
            $fieldNames = [];

            foreach ($formChildren as $fieldIndex => $field) {
                $type = $field['type'] ?? null;
                if (!$type) {
                    $errors[] = "Compiled screen {$screenNo}, field " . ($fieldIndex + 1) . ": type missing.";
                    continue;
                }

                if ($type === 'Footer') {
                    $hasFooter = true;

                    $actionName = $field['on-click-action']['name'] ?? null;
                    if (!in_array($actionName, ['complete', 'navigate'])) {
                        $errors[] = "Compiled screen {$screenNo}: Footer action must be complete or navigate.";
                    }
                    continue;
                }

                if (in_array($type, ['TextInput', 'TextArea', 'DatePicker', 'OptIn', 'Dropdown', 'CheckboxGroup'])) {
                    if (empty($field['name'])) {
                        $errors[] = "Compiled screen {$screenNo}, field " . ($fieldIndex + 1) . ": name missing.";
                    } else {
                        if (in_array($field['name'], $fieldNames)) {
                            $errors[] = "Compiled screen {$screenNo}: duplicate field name '{$field['name']}'.";
                        }
                        $fieldNames[] = $field['name'];
                    }

                    if (empty($field['label'])) {
                        $errors[] = "Compiled screen {$screenNo}, field " . ($fieldIndex + 1) . ": label missing.";
                    }
                }

                if (in_array($type, ['Dropdown', 'CheckboxGroup'])) {
                    $items = $field['data-source'] ?? [];
                    if (!is_array($items) || count($items) < 1) {
                        $errors[] = "Compiled screen {$screenNo}, field " . ($fieldIndex + 1) . ": data-source must contain items.";
                    }
                }
            }

            if (!$hasFooter) {
                $errors[] = "Compiled screen {$screenNo}: Footer is required.";
            }

            $terminal = (bool)($screen['terminal'] ?? false);
            $success = (bool)($screen['success'] ?? false);

            if ($terminal) {
                $hasTerminal = true;
            }

            if ($terminal && $success) {
                $hasSuccessTerminal = true;
            }

            if ($hasFooter) {
                if (!$terminal) {
                    $errors[] = "Compiled screen {$screenNo}: Footer screen must be terminal=true.";
                }
                if (!$success) {
                    $errors[] = "Compiled screen {$screenNo}: Terminal footer screen must have success=true.";
                }
            }
        }

        if (!$hasTerminal) {
            $errors[] = 'At least one terminal screen is required.';
        }

        if (!$hasSuccessTerminal) {
            $errors[] = 'At least one terminal screen must have success=true.';
        }

        return $errors;
    }
}