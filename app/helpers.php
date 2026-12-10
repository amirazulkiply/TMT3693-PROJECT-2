<?php
declare(strict_types=1);

/** Escape any value for safe output in HTML (XSS protection). Use it on EVERY printed value. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Render one labelled form field with its error message.
 * $form makes element ids unique when two forms share a page (e.g. login dialog + register page).
 */
function field(string $form, string $name, string $label, string $type, string $rule, array $old, array $errors, array $attrs = []): string
{
    $id    = $form . '-' . $name;
    $value = ($type === 'password') ? '' : (string) ($old[$name] ?? '');
    $error = (string) ($errors[$name] ?? '');
    $extra = '';
    foreach ($attrs as $k => $v) {
        $extra .= ' ' . e($k) . '="' . e($v) . '"';
    }
    $invalid = $error !== '' ? ' aria-invalid="true"' : '';
    return '<div class="field"><label for="' . e($id) . '">' . e($label) . '</label>'
        . '<input id="' . e($id) . '" name="' . e($name) . '" type="' . e($type) . '" value="' . e($value)
        . '" data-rule="' . e($rule) . '" aria-describedby="' . e($id) . '-err"' . $invalid . $extra . '>'
        . '<p class="error" id="' . e($id) . '-err" role="alert">' . e($error) . '</p></div>';
}
