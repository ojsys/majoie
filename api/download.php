<?php
/**
 * Secure file download endpoint.
 * Validates job reference before serving files.
 *
 * GET /api/download.php?ref=MJ...&type=output|source
 */

require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/includes/functions.php';

$ref  = input('ref');
$type = input('type', 'output'); // 'output' or 'source'

if (!$ref) {
    http_response_code(400);
    exit('Missing reference.');
}

$job = getJob($ref);

if (!$job) {
    http_response_code(404);
    exit('Job not found.');
}

// Only allow output downloads when the job is completed
if ($type === 'output') {
    if ($job['status'] !== 'completed' || empty($job['output_path'])) {
        http_response_code(403);
        exit('Translation not yet available.');
    }
    $relativePath = $job['output_path'];
    $downloadName = 'translated_' . $job['reference'] . '_' . ($job['target_language'] ?? '') . '.txt';
} elseif ($type === 'source') {
    // Source file — admin only in a real system; for MVP allow with valid ref
    if (empty($job['file_path'])) {
        http_response_code(404);
        exit('No source file found.');
    }
    $relativePath = $job['file_path'];
    $downloadName = $job['original_filename'] ?? 'source_' . $job['reference'];
} else {
    http_response_code(400);
    exit('Invalid type.');
}

$absPath = dirname(__DIR__) . '/' . $relativePath;

// Prevent directory traversal
$realPath    = realpath($absPath);
$uploadsDir  = realpath(dirname(__DIR__) . '/uploads/');
$outputsDir  = realpath(dirname(__DIR__) . '/outputs/');

if (!$realPath || (!str_starts_with($realPath, $uploadsDir) && !str_starts_with($realPath, $outputsDir))) {
    http_response_code(403);
    exit('Access denied.');
}

if (!is_file($realPath)) {
    http_response_code(404);
    exit('File not found on disk.');
}

// Serve the file
$finfo    = new finfo(FILEINFO_MIME_TYPE);
$mimeType = $finfo->file($realPath) ?: 'application/octet-stream';

header('Content-Type: ' . $mimeType);
header('Content-Disposition: attachment; filename="' . addslashes($downloadName) . '"');
header('Content-Length: ' . filesize($realPath));
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

readfile($realPath);
exit;
