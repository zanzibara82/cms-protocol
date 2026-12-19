<?php

declare(strict_types=1);

// Поля записи: вид поля определяет разметку, но имя формы всегда fields[ключ] — домен читает именно
// его. При отказе обработчик подставляет введённые значения обратно, поэтому человек видит то, что
// набирал, а не пустую карточку. Разметка собирается в $content и печатается один раз под пометкой:
// все значения внутри уже прошли e()/partial()/adminCheckbox().

/** @var list<array<string, mixed>> $fields */
/** @var array<string, string|list<string>> $data */
/** @var array<string, list<string>> $relationIds */
/** @var array<string, string> $errors */

$input = 'mt-1.5 w-full rounded-lg border border-ink/20 bg-white px-3 py-2 text-sm';
$content = '';
$previousGroup = '';

foreach ($fields as $field) {
    $key = (string) $field['field_key'];
    $kind = (string) $field['kind'];
    $label = (string) $field['label'];
    $hint = (string) $field['hint'];
    $rawValue = $data[$key] ?? '';
    $rows = is_array($rawValue) ? array_values($rawValue) : [];
    $value = is_string($rawValue) ? $rawValue : '';
    $required = (int) $field['required'] === 1;
    $error = (string) ($errors[$key] ?? '');
    $name = 'fields[' . $key . ']';
    $requiredMark = $required ? ' <span class="text-bad">*</span>' : '';
    $star = $required ? ' required' : '';

    $condition = contentFieldOptions($field);
    if ($condition['group'] !== '' && $condition['group'] !== $previousGroup) {
        $content .= '<h3 class="mt-2 text-sm font-semibold text-ink/70">' . e($condition['group']) . '</h3>';
    }
    $previousGroup = $condition['group'];

    $attributes = ' data-field-key="' . e($key) . '"';
    if ($condition['conditionField'] !== '') {
        $attributes .= ' data-condition-field="' . e($condition['conditionField']) . '"'
            . ' data-condition-value="' . e($condition['conditionValue']) . '"';
    }

    $content .= '<div class="min-w-0 rounded-lg border border-ink/10 bg-cream/40 p-3"' . $attributes . '>';

    if (contentFieldOptions($field)['repeatable']) {
        $choices = contentFieldOptions($field)['choices'];
        if ($rows === []) {
            $rows = [''];
        }
        $rows = array_slice($rows, 0, CONTENT_REPEAT_ROWS);

        $content .= '<div class="min-w-0" data-repeat-editor="' . e($key) . '" data-repeat-limit="' . CONTENT_REPEAT_ROWS . '">'
            . '<span class="block text-sm font-medium">' . e($label) . $requiredMark . '</span>';

        foreach ($rows as $row) {
            $row = is_scalar($row) ? (string) $row : '';
            $control = '<input class="min-h-[44px] ' . e($input) . '" type="text"'
                . ' name="fields[' . e($key) . '][]" value="' . e($row) . '">';

            if ($kind === CONTENT_FIELD_DATE) {
                $control = '<input class="min-h-[44px] ' . e($input) . '" type="date"'
                    . ' name="fields[' . e($key) . '][]" value="' . e($row) . '">';
            } elseif ($kind === CONTENT_FIELD_SELECT) {
                $control = '<select class="min-h-[44px] ' . e($input) . '" name="fields[' . e($key) . '][]">'
                    . '<option value="">— выберите —</option>';
                foreach ($choices as $choice) {
                    $control .= '<option value="' . e($choice) . '"' . ($choice === $row ? ' selected' : '') . '>'
                        . e($choice) . '</option>';
                }
                $control .= '</select>';
            }

            $content .= '<div class="mt-1.5 flex items-start gap-2" data-repeat-row>' . $control . '</div>';
        }

        $content .= '<button class="inline-flex min-h-[44px] items-center rounded-lg border border-ink/20 px-3 py-1.5 text-sm hover:bg-ink/5"'
            . ' type="button" data-repeat-add>Добавить строку</button>'
            . ($hint !== '' ? '<span class="mt-1.5 block text-ink/70">' . e($hint) . '</span>' : '')
            . '</div>';
    } elseif ($kind === CONTENT_FIELD_CHECKBOX) {
        $content .= adminCheckbox($name, $label . ($required ? ' *' : ''), '1', $value === '1');
    } elseif ($kind === CONTENT_FIELD_IMAGE) {
        $content .= partial('partials/file-picker', [
            'name' => $name,
            'fileKey' => 'field_files[' . $key . ']',
            'value' => $value,
            'label' => e($label) . $requiredMark,
            'hint' => e($hint),
            'preview' => adminImagePreview($value, $label),
            'inputClass' => $input,
            'maxLength' => CONTENT_FIELD_LIMITS[CONTENT_FIELD_IMAGE],
        ]);
    } else {
        $content .= '<label class="block text-sm"><span class="block font-medium">' . e($label) . $requiredMark . '</span>';

        if ($kind === CONTENT_FIELD_TEXTAREA || $kind === CONTENT_FIELD_RICHTEXT) {
            $editorFormat = $kind === CONTENT_FIELD_RICHTEXT ? 'rich' : 'html';
            $content .= '<textarea class="min-h-[44px] ' . e($input) . '" rows="' . ($kind === CONTENT_FIELD_RICHTEXT ? '8' : '4') . '"'
                . ' data-text-editor="' . $editorFormat . '" name="' . e($name) . '"' . $star . '>' . e($value) . '</textarea>';
        } elseif ($kind === CONTENT_FIELD_SELECT) {
            $content .= '<select class="min-h-[44px] ' . e($input) . '" name="' . e($name) . '"' . $star . '>';
            $choices = contentFieldChoices($field);

            if ($value !== '' && !in_array($value, $choices, true)) {
                $content .= '<option value="' . e($value) . '" selected>' . e($value) . ' (вариант исчез)</option>';
            }

            foreach ($choices as $choice) {
                $selected = $choice === $value ? ' selected' : '';
                $content .= '<option value="' . e($choice) . '"' . $selected . '>' . e($choice) . '</option>';
            }
            $content .= '</select>';
        } elseif ($kind === CONTENT_FIELD_RELATION) {
            $selectedIds = $relationIds[$key] ?? [];
            $candidates = contentRelationCandidates($field);
            $content .= '<select class="min-h-[44px] ' . e($input) . '" multiple size="5" name="' . e($name) . '[]"' . $star . '>';

            foreach ($candidates as $candidate) {
                $candidateId = (string) $candidate['id'];
                $selected = in_array($candidateId, $selectedIds, true) ? ' selected' : '';
                $content .= '<option value="' . e($candidateId) . '"' . $selected . '>'
                    . e((string) $candidate['title']) . ' — ' . e((string) $candidate['type_name'])
                    . ' (' . e(CONTENT_STATUS_LABELS[(string) $candidate['status']] ?? (string) $candidate['status']) . ')</option>';
            }
            $content .= '</select>';
        } elseif ($kind === CONTENT_FIELD_DATE) {
            $content .= '<input class="min-h-[44px] ' . e($input) . '" type="date" name="' . e($name) . '" value="' . e($value) . '"' . $star . '>';
        } else {
            $type = $kind === CONTENT_FIELD_NUMBER ? 'text' : ($kind === CONTENT_FIELD_URL ? 'url' : 'text');
            $mode = $kind === CONTENT_FIELD_NUMBER ? ' inputmode="decimal"' : '';
            $content .= '<input class="min-h-[44px] ' . e($input) . '" type="' . e($type) . '"' . $mode
                . ' name="' . e($name) . '" value="' . e($value) . '"' . $star . '>';
        }

        if ($hint !== '') {
            $content .= '<span class="mt-1.5 block text-ink/70">' . e($hint) . '</span>';
        }
        $content .= '</label>';
    }

    if ($kind === CONTENT_FIELD_RICHTEXT) {
        $content .= '<p class="mt-1.5 text-xs text-ink/70">Абзацы разделяйте пустой строкой, выделение — кнопками B/I в редакторе или **звёздочками** в исходном тексте.</p>';
    }

    if ($error !== '') {
        $content .= '<p class="mt-1.5 text-sm text-bad" role="alert">' . e($error) . '</p>';
    }

    $content .= '</div>';
}

/* @safe html */ echo $content;
