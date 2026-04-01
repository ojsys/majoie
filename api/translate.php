<?php
/**
 * AI Translation Endpoint
 *
 * Called internally (by admin or a cron job) to translate job documents.
 * POST /api/translate.php
 *   job_ref  — job reference
 *   (admin session required)
 */

require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/admin/auth.php';

// Must be admin
requireAdmin();

header('Content-Type: application/json');

$jobRef = input('job_ref');
if (!$jobRef) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Missing job_ref']);
    exit;
}

$job = getJob($jobRef);
if (!$job) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'Job not found']);
    exit;
}

if (empty($job['file_path'])) {
    echo json_encode(['ok' => false, 'error' => 'No source file attached to this job.']);
    exit;
}

// Extract text from the uploaded document
$absPath = dirname(__DIR__) . '/' . $job['file_path'];
$ext     = strtolower(pathinfo($absPath, PATHINFO_EXTENSION));
$text    = extractText($absPath, $ext);

if (empty(trim($text))) {
    echo json_encode(['ok' => false, 'error' => 'Could not extract text from the document.']);
    exit;
}

// ── Translate ────────────────────────────────────────────────────────────────
$translatedText = '';

if (AI_PROVIDER === 'openai') {
    $translatedText = translateWithOpenAI($text, $job['source_language'], $job['target_language']);
} elseif (AI_PROVIDER === 'google') {
    $translatedText = translateWithGoogle($text, $job['source_language'], $job['target_language']);
} else {
    echo json_encode(['ok' => false, 'error' => 'Unknown AI provider in config.']);
    exit;
}

if (empty($translatedText)) {
    echo json_encode(['ok' => false, 'error' => 'Translation API returned empty result.']);
    exit;
}

// ── Save translated file ─────────────────────────────────────────────────────
$outputFilename = 'translated_' . $job['reference'] . '.txt';
$outputPath     = OUTPUT_DIR . $outputFilename;

if (file_put_contents($outputPath, $translatedText) === false) {
    echo json_encode(['ok' => false, 'error' => 'Failed to write output file.']);
    exit;
}

// Update job record
updateJob($job['id'], [
    'output_path' => 'outputs/' . $outputFilename,
    'status'      => 'completed',
]);

echo json_encode([
    'ok'          => true,
    'output_file' => 'outputs/' . $outputFilename,
    'word_count'  => str_word_count($translatedText),
]);

// ── OpenAI Translation ────────────────────────────────────────────────────────
function translateWithOpenAI(string $text, string $from, string $to): string
{
    $languages = LANGUAGES;
    $fromName  = $languages[$from] ?? $from;
    $toName    = $languages[$to]   ?? $to;

    // Chunk text to stay within token limits (~3000 words per request)
    $chunks = chunkText($text, 3000);
    $result = '';

    foreach ($chunks as $chunk) {
        $payload = [
            'model'    => 'gpt-3.5-turbo',
            'messages' => [
                [
                    'role'    => 'system',
                    'content' => "You are a professional translator. Translate the following text from $fromName to $toName. "
                               . "Preserve formatting, meaning, and tone. Output only the translated text.",
                ],
                [
                    'role'    => 'user',
                    'content' => $chunk,
                ],
            ],
            'temperature' => 0.3,
        ];

        $ch = curl_init('https://api.openai.com/v1/chat/completions');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . OPENAI_API_KEY,
            ],
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $response = curl_exec($ch);
        curl_close($ch);

        $data = json_decode($response, true);
        $result .= $data['choices'][0]['message']['content'] ?? '';
        $result .= "\n\n";
    }

    return trim($result);
}

// ── Google Translate ──────────────────────────────────────────────────────────
function translateWithGoogle(string $text, string $from, string $to): string
{
    // Google Translate API v2 supports up to 5000 chars per request
    $chunks = chunkText($text, 1000); // words; rough char estimate
    $result = '';

    foreach ($chunks as $chunk) {
        $url = 'https://translation.googleapis.com/language/translate/v2?' . http_build_query([
            'key'    => GOOGLE_TRANSLATE_API_KEY,
            'source' => $from,
            'target' => $to,
            'format' => 'text',
        ]);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode(['q' => $chunk]),
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $response = curl_exec($ch);
        curl_close($ch);

        $data    = json_decode($response, true);
        $result .= $data['data']['translations'][0]['translatedText'] ?? '';
        $result .= "\n\n";
    }

    return trim($result);
}

// ── Chunk helper ──────────────────────────────────────────────────────────────
function chunkText(string $text, int $maxWords = 3000): array
{
    $words  = preg_split('/\s+/', trim($text));
    $chunks = [];
    $offset = 0;

    while ($offset < count($words)) {
        $slice    = array_slice($words, $offset, $maxWords);
        $chunks[] = implode(' ', $slice);
        $offset  += $maxWords;
    }

    return $chunks ?: [$text];
}
