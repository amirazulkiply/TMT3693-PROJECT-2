<?php
declare(strict_types=1);

/** Escape any value for safe output in HTML (XSS protection). Use it on EVERY printed value. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Link to a file in public/ with "?v=<time the file last changed>" added, already escaped.
 * Every deploy that changes the file changes the link, so browsers load the new copy
 * instead of an old cached one (e.g. an auth.js without the Show/Hide password button).
 */
function asset(string $path): string
{
    $file = dirname(__DIR__) . '/public' . $path;
    $version = is_file($file) ? '?v=' . filemtime($file) : '';
    // Some shared hosts keep a second, stale /assets folder next to /public.
    // Link directly to the deployed files when the whole project is the web root.
    // Either sign is enough: the rewrite to public/index.php, or the document root itself.
    $root = $_SERVER['DOCUMENT_ROOT'] ?? '';
    $viaRoot = str_starts_with((string) ($_SERVER['SCRIPT_NAME'] ?? ''), '/public/')
        || ($root !== '' && realpath($root) === dirname(__DIR__));
    $prefix = $viaRoot ? '/public' : '';
    return e($prefix . $path . $version);
}

/** Seed rows store filenames, while admin uploads store a public path. */
function productImage(array $product): string
{
    $image = ltrim((string) ($product['image_filename'] ?? ''), '/');
    if (preg_match('~^(?:(assets/img|(?:assets/)?uploads/products)/)?([a-z0-9_-]+\.(?:webp|jpe?g|png))$~iD', $image, $parts)) {
        // New management uploads use a kraf-* filename. Keep existing uploads working too.
        $directory = $parts[1] ?: (str_starts_with($parts[2], 'kraf-') ? 'assets/uploads/products' : 'assets/img');
        $path = '/' . $directory . '/' . $parts[2];
        if (is_file(BASE_PATH . '/public' . $path)) {
            return asset($path);
        }
    }

    // Older imports used descriptive filenames for the same twenty crafts.
    $id = (int) $product['product_id'];
    if ($id >= 1 && $id <= 20 && !str_starts_with($image, 'uploads/')) {
        return asset(sprintf('/assets/img/product-%02d.webp', $id));
    }
    return asset('/assets/img/hero.webp');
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
