<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';

ed_enforce_step('academic');
$state = ed_state();
$name = basename((string)($_GET['file'] ?? ''));
$stored = $state['document']['stored_name'] ?? '';

if ($name === '' || $name !== $stored || !preg_match('/^[A-Za-z0-9_.-]+$/', $name)) {
    http_response_code(404);
    exit('Document not found.');
}

$path = __DIR__ . '/storage/uploads/' . $name;
if (!is_file($path)) {
    http_response_code(404);
    exit('Document not found.');
}

$original = basename((string)($state['document']['original_name'] ?? $name));
header('Content-Type: ' . (string)($state['document']['mime'] ?? 'application/octet-stream'));
header('Content-Disposition: attachment; filename="' . str_replace('"', '', $original) . '"');
header('Content-Length: ' . (string)filesize($path));
readfile($path);
exit;
