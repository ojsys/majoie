<?php
/**
 * Media upload endpoint — logo, favicon, hero slider images.
 * POST: type (logo|favicon|hero_slide_1|hero_slide_2|hero_slide_3), file
 * Only accessible to logged-in admins.
 */

require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/settings.php';
require_once dirname(__DIR__) . '/admin/auth.php';
requireAdmin();

header('Content-Type: application/json');

$allowed_types = ['logo', 'favicon', 'hero_slide_1', 'hero_slide_2', 'hero_slide_3'];
$type = $_POST['type'] ?? '';

if (!in_array($type, $allowed_types, true)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid upload type.']);
    exit;
}

if (empty($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    $errMsg = match($_FILES['file']['error'] ?? -1) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'File too large.',
        UPLOAD_ERR_NO_FILE => 'No file uploaded.',
        default => 'Upload failed.',
    };
    http_response_code(400);
    echo json_encode(['error' => $errMsg]);
    exit;
}

$file     = $_FILES['file'];
$maxBytes = 4 * 1024 * 1024; // 4 MB

if ($file['size'] > $maxBytes) {
    http_response_code(400);
    echo json_encode(['error' => 'File exceeds 4 MB limit.']);
    exit;
}

// Validate MIME type (images only)
$finfo    = new finfo(FILEINFO_MIME_TYPE);
$mime     = $finfo->file($file['tmp_name']);
$allowed_mimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/svg+xml', 'image/x-icon', 'image/vnd.microsoft.icon'];

if (!in_array($mime, $allowed_mimes, true)) {
    http_response_code(400);
    echo json_encode(['error' => 'Only image files are allowed (JPG, PNG, GIF, WebP, SVG, ICO).']);
    exit;
}

$ext_map = [
    'image/jpeg'                   => 'jpg',
    'image/png'                    => 'png',
    'image/gif'                    => 'gif',
    'image/webp'                   => 'webp',
    'image/svg+xml'                => 'svg',
    'image/x-icon'                 => 'ico',
    'image/vnd.microsoft.icon'     => 'ico',
];
$ext      = $ext_map[$mime];
$filename = $type . '.' . $ext;
$dest_dir = dirname(__DIR__) . '/assets/media/';
$dest     = $dest_dir . $filename;

// Remove any old file for this slot (different extension)
foreach (glob($dest_dir . $type . '.*') as $old) {
    @unlink($old);
}

if (!move_uploaded_file($file['tmp_name'], $dest)) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to save file.']);
    exit;
}

// Store relative URL in settings
$url = APP_URL . '/assets/media/' . $filename;
saveSetting($type === 'logo' ? 'site_logo_path' :
           ($type === 'favicon' ? 'site_favicon_path' : $type), $url);

echo json_encode(['success' => true, 'url' => $url]);
