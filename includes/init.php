<?php
/**
 * EnrollDesk — shared bootstrap, state, validation and security helpers.
 *
 * Application state is kept in a signed, HTTP-only cookie so the app works on
 * both traditional PHP servers and stateless serverless hosts (PHP on Vercel).
 */

declare(strict_types=1);

const ED_STATE_COOKIE = 'ed_app_state';
const ED_MAX_UPLOAD = 2097152; // 2 MB
const ED_ALLOWED_MIMES = [
    'application/pdf' => 'pdf',
    'image/jpeg'      => 'jpg',
    'image/png'       => 'png',
];

function ed_secret(): string
{
    $env = getenv('APP_SECRET');
    return $env !== false && $env !== '' ? $env : 'bcsl504-enrolldesk-secret-2026';
}

function ed_b64u_encode(string $data): string
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function ed_b64u_decode(string $data): string|false
{
    $data = strtr($data, '-_', '+/');
    $pad = strlen($data) % 4;
    if ($pad) {
        $data .= str_repeat('=', 4 - $pad);
    }
    return base64_decode($data, true);
}

function ed_state(): array
{
    $raw = $_COOKIE[ED_STATE_COOKIE] ?? '';
    if (!is_string($raw) || !str_contains($raw, '.')) {
        return [];
    }
    [$payload, $sig] = explode('.', $raw, 2);
    $expected = ed_b64u_encode(hash_hmac('sha256', $payload, ed_secret(), true));
    if (!hash_equals($expected, $sig)) {
        return [];
    }
    $json = ed_b64u_decode($payload);
    if ($json === false) {
        return [];
    }
    $state = json_decode($json, true);
    return is_array($state) ? $state : [];
}

function ed_save_state(array $state): void
{
    $payload = ed_b64u_encode(json_encode($state, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}');
    $sig = ed_b64u_encode(hash_hmac('sha256', $payload, ed_secret(), true));
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    setcookie(ED_STATE_COOKIE, $payload . '.' . $sig, [
        'expires'  => time() + 86400 * 2,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => $secure,
    ]);
    $_COOKIE[ED_STATE_COOKIE] = $payload . '.' . $sig;
}

function ed_clear_state(): void
{
    setcookie(ED_STATE_COOKIE, '', [
        'expires'  => time() - 3600,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    unset($_COOKIE[ED_STATE_COOKIE]);
}

function ed_csrf_token(): string
{
    $state = ed_state();
    if (empty($state['csrf']) || !is_string($state['csrf'])) {
        $state['csrf'] = bin2hex(random_bytes(16));
        ed_save_state($state);
    }
    return $state['csrf'];
}

function ed_valid_csrf(): bool
{
    $token = (string)($_POST['csrf'] ?? '');
    return $token !== '' && hash_equals(ed_csrf_token(), $token);
}

function ed_esc(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function ed_old(array $source, string $key, string $default = ''): string
{
    $val = $source[$key] ?? $default;
    return is_scalar($val) ? (string)$val : $default;
}

function ed_flash(string $type, string $message): void
{
    $state = ed_state();
    $state['flash'] = ['type' => $type, 'message' => $message];
    ed_save_state($state);
}

function ed_take_flash(): ?array
{
    $state = ed_state();
    if (empty($state['flash'])) {
        return null;
    }
    $flash = $state['flash'];
    unset($state['flash']);
    ed_save_state($state);
    return is_array($flash) ? $flash : null;
}

function ed_human_filesize(int $bytes): string
{
    if ($bytes < 1024) {
        return $bytes . ' B';
    }
    if ($bytes < 1048576) {
        return number_format($bytes / 1024, 1) . ' KB';
    }
    return number_format($bytes / 1048576, 2) . ' MB';
}

function ed_redirect(string $to): never
{
    header('Location: ' . $to);
    exit;
}

function ed_is_post(): bool
{
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function ed_personal_complete(array $state): bool
{
    return !empty($state['personal']['full_name']) && !empty($state['personal']['email']);
}

function ed_academic_complete(array $state): bool
{
    return !empty($state['academic']['course']) && !empty($state['academic']['institution']);
}

function ed_enforce_step(string $required): void
{
    $state = ed_state();
    $ok = $required === 'personal'
        ? ed_personal_complete($state)
        : (ed_personal_complete($state) && ed_academic_complete($state));
    if (!$ok) {
        ed_flash('warning', 'Please complete the earlier step before continuing.');
        ed_redirect($required === 'personal' ? 'personal-details.php' : 'academic-details.php');
    }
}

function ed_reference_id(array $state): string
{
    if (empty($state['reference'])) {
        $state['reference'] = 'ED-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));
        ed_save_state($state);
    }
    return (string)$state['reference'];
}

function ed_render_notice(?array $notice): string
{
    if (!$notice || empty($notice['message'])) {
        return '';
    }
    $type = in_array($notice['type'] ?? '', ['success', 'warning', 'error'], true) ? $notice['type'] : 'success';
    return '<div class="ed-notice ed-notice-' . $type . '" role="status">'
        . ed_esc((string)$notice['message']) . '</div>';
}

function ed_render_progress(int $current): string
{
    $steps = [
        1 => 'Personal Details',
        2 => 'Academic Details',
        3 => 'Confirmation',
    ];
    $html = '<ol class="ed-steps" aria-label="Application progress">';
    foreach ($steps as $num => $label) {
        $class = $num === $current ? 'is-current' : ($num < $current ? 'is-done' : 'is-pending');
        $html .= '<li class="' . $class . '"><span class="ed-step-dot">' . $num . '</span>'
            . '<span>' . ed_esc($label) . '</span></li>';
    }
    return $html . '</ol>';
}

function ed_store_upload(array $file, array &$errors): ?array
{
    if (!isset($file['error']) || !is_int($file['error'])) {
        return null;
    }
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        $errors['document'] = 'Please upload your marks card / academic document.';
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors['document'] = 'Upload failed with error code ' . $file['error'] . '.';
        return null;
    }
    $tmp = (string)($file['tmp_name'] ?? '');
    $size = (int)($file['size'] ?? 0);
    if ($size <= 0 || $size > ED_MAX_UPLOAD) {
        $errors['document'] = 'File must be between 1 byte and 2 MB.';
        return null;
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string)$finfo->file($tmp);
    if (!array_key_exists($mime, ED_ALLOWED_MIMES)) {
        $errors['document'] = 'Only PDF, JPG and PNG files are accepted.';
        return null;
    }
    $original = basename((string)($file['name'] ?? 'document'));
    $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
    if (!in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'], true)) {
        $errors['document'] = 'File extension does not match an authorized document.';
        return null;
    }

    $meta = [
        'original_name' => $original,
        'mime'          => $mime,
        'size_bytes'    => $size,
        'sha256'        => hash_file('sha256', $tmp) ?: '',
        'stored_name'   => null,
    ];

    // Persist the file when the host filesystem is writable (native PHP hosts).
    $dir = __DIR__ . '/../storage/uploads';
    if (is_dir($dir) && is_writable($dir)) {
        $stored = date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . ED_ALLOWED_MIMES[$mime];
        if (move_uploaded_file($tmp, $dir . '/' . $stored)) {
            $meta['stored_name'] = $stored;
        }
    }

    return $meta;
}
