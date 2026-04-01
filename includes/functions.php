<?php
/**
 * Core helper functions for Majoie.
 */

require_once __DIR__ . '/db.php';

// ── Security ─────────────────────────────────────────────────────────────────

/** Sanitize a string for safe HTML output. */
function h(string $str): string
{
    return htmlspecialchars($str, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/** Return a sanitized trimmed string from user input. */
function input(string $key, string $default = ''): string
{
    $val = $_POST[$key] ?? $_GET[$key] ?? $default;
    return trim((string)$val);
}

/** Generate a cryptographically random reference code. */
function generateReference(string $prefix = 'MJ'): string
{
    return $prefix . strtoupper(bin2hex(random_bytes(8)));
}

// ── File Upload ───────────────────────────────────────────────────────────────

/**
 * Handle a file upload from $_FILES.
 *
 * @return array{ok: bool, path?: string, original?: string, error?: string}
 */
function handleUpload(array $file): array
{
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors = [
            UPLOAD_ERR_INI_SIZE   => 'File exceeds server upload limit.',
            UPLOAD_ERR_FORM_SIZE  => 'File exceeds form upload limit.',
            UPLOAD_ERR_PARTIAL    => 'File was only partially uploaded.',
            UPLOAD_ERR_NO_FILE    => 'No file was uploaded.',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder.',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
        ];
        return ['ok' => false, 'error' => $errors[$file['error']] ?? 'Unknown upload error.'];
    }

    if ($file['size'] > MAX_FILE_SIZE) {
        return ['ok' => false, 'error' => 'File size exceeds the 10 MB limit.'];
    }

    $originalName = basename($file['name']);
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

    if (!in_array($ext, ALLOWED_TYPES, true)) {
        return ['ok' => false, 'error' => 'Unsupported file type. Allowed: PDF, DOCX, DOC, TXT.'];
    }

    // Verify MIME type from file content (not just extension)
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    $allowedMimes = [
        'application/pdf',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/msword',
        'text/plain',
    ];
    if (!in_array($mime, $allowedMimes, true)) {
        return ['ok' => false, 'error' => 'File content does not match the allowed types.'];
    }

    // Build a unique filename to avoid collisions and path traversal
    $safeName  = preg_replace('/[^a-zA-Z0-9._-]/', '_', $originalName);
    $filename  = date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '_' . $safeName;
    $destPath  = UPLOAD_DIR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        return ['ok' => false, 'error' => 'Failed to save the uploaded file.'];
    }

    return [
        'ok'       => true,
        'path'     => 'uploads/' . $filename,     // relative, stored in DB
        'original' => $originalName,
    ];
}

// ── Text Extraction ───────────────────────────────────────────────────────────

/**
 * Extract plain text from an uploaded file.
 * Full-fidelity extraction requires libraries (e.g., php-docx, pdftotext).
 * This implementation handles TXT natively; PDF/DOCX uses best-effort parsing.
 */
function extractText(string $absolutePath, string $ext): string
{
    switch ($ext) {
        case 'txt':
            return file_get_contents($absolutePath) ?: '';

        case 'pdf':
            // Attempt to extract readable strings from PDF binary
            $content = file_get_contents($absolutePath);
            if ($content === false) return '';
            // Pull text between BT (Begin Text) markers
            preg_match_all('/BT\s+(.*?)\s+ET/s', $content, $matches);
            $text = '';
            foreach ($matches[1] as $block) {
                preg_match_all('/\(([^)]*)\)/', $block, $strings);
                $text .= implode(' ', $strings[1]) . ' ';
            }
            // Also extract plain readable ASCII
            preg_match_all('/[\x20-\x7E]{4,}/', $content, $ascii);
            $text .= implode(' ', $ascii[0]);
            return $text;

        case 'docx':
        case 'doc':
            // DOCX is a ZIP archive; word/document.xml holds the text
            if (!class_exists('ZipArchive')) {
                return '';
            }
            $zip = new ZipArchive();
            if ($zip->open($absolutePath) !== true) return '';
            $xml = $zip->getFromName('word/document.xml');
            $zip->close();
            if ($xml === false) return '';
            // Strip XML tags, decode entities
            $text = strip_tags($xml);
            $text = html_entity_decode($text, ENT_QUOTES | ENT_XML1, 'UTF-8');
            return $text;

        default:
            return '';
    }
}

// ── Word Count ────────────────────────────────────────────────────────────────

/** Count words in a string (handles Unicode). */
function countWords(string $text): int
{
    $text = preg_replace('/\s+/', ' ', trim($text));
    if ($text === '') return 0;
    return str_word_count($text);
}

// ── Pricing Engine ────────────────────────────────────────────────────────────

/**
 * Look up a rate entry, preferring DB-stored values over the PRICING constant.
 * DB keys: price_{service}_{category}_{field}
 */
function getRateEntry(string $serviceType, string $category): ?array
{
    $base = PRICING[$serviceType][$category] ?? null;
    if (!$base) return null;

    $prefix = "price_{$serviceType}_{$category}_";

    // Overlay any DB-stored overrides (returns empty string '' if not set)
    $get = function(string $field) use ($prefix, $base): ?float {
        $raw = setting($prefix . $field, '');
        return ($raw !== '') ? (float)$raw : null;
    };

    if (($v = $get('usd_min')) !== null) $base['usd_min'] = $v;
    if (($v = $get('usd_max')) !== null) $base['usd_max'] = $v;
    if (($v = $get('ngn_min')) !== null) $base['ngn_min'] = (int)$v;
    if (($v = $get('ngn_max')) !== null) $base['ngn_max'] = (int)$v;

    return $base;
}

/**
 * Calculate the price range for a job.
 *
 * All services now use range pricing (usd_min / usd_max).
 * The minimum is stored as the initial invoice amount; admin confirms final price.
 *
 * @return array{
 *   word_count: int,
 *   quantity: float,
 *   rate_min: float,
 *   rate_max: float,
 *   total_min: float,
 *   total_max: float,
 *   ngn_min: int,
 *   ngn_max: int,
 *   unit: string,
 *   breakdown: string,
 *   range_label: string,
 * }
 */
function calculatePrice(
    string $serviceType,
    string $category,
    int    $wordCount,
    float  $quantity
): array {
    $entry = getRateEntry($serviceType, $category);

    if (!$entry) {
        // Fallback to first entry of the service
        $entries = PRICING[$serviceType] ?? [];
        $entry   = reset($entries) ?: ['usd_min' => 0, 'usd_max' => 0, 'unit' => 'project', 'label' => ''];
        $category = array_key_first(PRICING[$serviceType] ?? []) ?: $category;
    }

    $rateMin = (float)($entry['usd_min'] ?? 0);
    $rateMax = (float)($entry['usd_max'] ?? $rateMin);
    $ngnMin  = (int)($entry['ngn_min']  ?? 0);
    $ngnMax  = (int)($entry['ngn_max']  ?? 0);
    $unit    = $entry['unit'] ?? 'project';
    $plus    = !empty($entry['plus']);      // e.g. "$2,400+"
    $label   = $entry['label'] ?? ucfirst("$serviceType / $category");

    switch ($unit) {
        case 'word':
            $totalMin = max($wordCount * $rateMin, 30.00); // floor $30
            $totalMax = max($wordCount * $rateMax, 30.00);
            $breakdown = sprintf('%d words × %s%.2f–%.2f/word', $wordCount, CURRENCY_SYMBOL, $rateMin, $rateMax);
            if ($ngnMin) $breakdown .= sprintf(' (₦%s–₦%s/word)', number_format($ngnMin), number_format($ngnMax));
            break;

        case 'hour':
            $totalMin = $quantity * $rateMin;
            $totalMax = $quantity * $rateMax;
            $breakdown = sprintf('%.1f hr × %s%s–%s%s/hr', $quantity, CURRENCY_SYMBOL, number_format($rateMin), CURRENCY_SYMBOL, number_format($rateMax));
            if ($ngnMin) $breakdown .= sprintf(' (₦%s–₦%s/hr)', number_format($ngnMin), number_format($ngnMax));
            break;

        case 'day':
            $totalMin = $quantity * $rateMin;
            $totalMax = $quantity * $rateMax;
            $breakdown = sprintf('%.1f day(s) × %s%s–%s%s/day', $quantity, CURRENCY_SYMBOL, number_format($rateMin), CURRENCY_SYMBOL, number_format($rateMax));
            if ($ngnMin) $breakdown .= sprintf(' (₦%s–₦%s/day)', number_format($ngnMin), number_format($ngnMax));
            break;

        default: // project
            $totalMin  = $rateMin;
            $totalMax  = $rateMax;
            $breakdown = sprintf('Flat project rate: %s%s–%s%s', CURRENCY_SYMBOL, number_format($rateMin), CURRENCY_SYMBOL, number_format($rateMax));
            break;
    }

    $rangeLabel = CURRENCY_SYMBOL . number_format($totalMin, 2)
                . ' – '
                . CURRENCY_SYMBOL . number_format($totalMax, 2)
                . ($plus ? '+' : '');

    return [
        'word_count' => $wordCount,
        'quantity'   => $quantity,
        'rate_min'   => $rateMin,
        'rate_max'   => $rateMax,
        'total_min'  => round($totalMin, 2),
        'total_max'  => round($totalMax, 2),
        'ngn_min'    => $ngnMin,
        'ngn_max'    => $ngnMax,
        'unit'       => $unit,
        'breakdown'  => $breakdown,
        'range_label'=> $rangeLabel,
        'plus'       => $plus,
        'label'      => $label,
    ];
}

/** Format a price range for display (e.g. "$120.00 – $300.00"). */
function formatPriceRange(float $min, float $max, bool $plus = false): string
{
    if ($min === $max) return formatPrice($min);
    return formatPrice($min) . ' – ' . formatPrice($max) . ($plus ? '+' : '');
}

// ── Jobs ──────────────────────────────────────────────────────────────────────

/** Insert a new job record and return the inserted ID. */
function createJob(array $data): int
{
    $sql = "INSERT INTO jobs
                (reference, service_type, category, source_language, target_language,
                 word_count, quantity, rate, price, price_max, client_email, file_path, original_filename, notes)
            VALUES
                (:reference, :service_type, :category, :source_language, :target_language,
                 :word_count, :quantity, :rate, :price, :price_max, :client_email, :file_path, :original_filename, :notes)";

    $stmt = db()->prepare($sql);
    $stmt->execute([
        ':reference'        => $data['reference'],
        ':service_type'     => $data['service_type'],
        ':category'         => $data['category']         ?? 'general',
        ':source_language'  => $data['source_language']  ?? 'en',
        ':target_language'  => $data['target_language']  ?? 'fr',
        ':word_count'       => $data['word_count']        ?? 0,
        ':quantity'         => $data['quantity']          ?? 1,
        ':rate'             => $data['rate']              ?? 0,
        ':price'            => $data['price']             ?? 0,
        ':price_max'        => $data['price_max']         ?? 0,
        ':client_email'     => $data['client_email'],
        ':file_path'        => $data['file_path']         ?? null,
        ':original_filename'=> $data['original_filename'] ?? null,
        ':notes'            => $data['notes']             ?? null,
    ]);

    return (int) db()->lastInsertId();
}

/** Fetch a single job by reference or numeric ID. */
function getJob(string $identifier): ?array
{
    if (is_numeric($identifier)) {
        $stmt = db()->prepare("SELECT * FROM jobs WHERE id = ?");
    } else {
        $stmt = db()->prepare("SELECT * FROM jobs WHERE reference = ?");
    }
    $stmt->execute([$identifier]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/** Update specific columns on a job row. */
function updateJob(int $id, array $fields): bool
{
    // Always stamp updated_at (SQLite has no ON UPDATE trigger)
    $fields['updated_at'] = date('Y-m-d H:i:s');

    $setParts = [];
    $params   = [':id' => $id];
    foreach ($fields as $col => $val) {
        $setParts[] = "\"$col\" = :$col";
        $params[":$col"] = $val;
    }
    $sql  = 'UPDATE jobs SET ' . implode(', ', $setParts) . ' WHERE id = :id';
    $stmt = db()->prepare($sql);
    return $stmt->execute($params);
}

/** Fetch all jobs with optional filters. */
function getJobs(array $filters = [], int $limit = 100, int $offset = 0): array
{
    $where  = [];
    $params = [];

    if (!empty($filters['status'])) {
        $where[]              = 'status = :status';
        $params[':status']    = $filters['status'];
    }
    if (!empty($filters['email'])) {
        $where[]              = 'client_email = :email';
        $params[':email']     = $filters['email'];
    }

    $sql = 'SELECT * FROM jobs';
    if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
    $sql .= ' ORDER BY created_at DESC LIMIT :limit OFFSET :offset';

    $stmt = db()->prepare($sql);
    foreach ($params as $k => $v) $stmt->bindValue($k, $v);
    $stmt->bindValue(':limit',  $limit,  PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}

// ── Misc ──────────────────────────────────────────────────────────────────────

/** Format a price for display. */
function formatPrice(float $amount): string
{
    return CURRENCY_SYMBOL . number_format($amount, 2);
}

/** Friendly status badge text. */
function statusLabel(string $status): string
{
    return match($status) {
        'pending'    => 'Pending Payment',
        'paid'       => 'Paid — Awaiting Processing',
        'processing' => 'In Progress',
        'completed'  => 'Completed',
        'cancelled'  => 'Cancelled',
        default      => ucfirst($status),
    };
}

/** CSS class for status badge. */
function statusClass(string $status): string
{
    return match($status) {
        'pending'    => 'badge-warning',
        'paid'       => 'badge-info',
        'processing' => 'badge-primary',
        'completed'  => 'badge-success',
        'cancelled'  => 'badge-danger',
        default      => 'badge-secondary',
    };
}
