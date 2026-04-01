<?php
/**
 * Paystack Payment API Endpoint
 *
 * Actions:
 *   POST ?action=initialize  — Create a payment session and redirect to Paystack
 *   GET  ?action=verify      — Callback URL; verify transaction and update job
 *   POST ?action=webhook     — Paystack server-to-server webhook (recommended)
 */

require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/includes/functions.php';

$action = input('action', 'initialize');

// ── Helper: JSON response ─────────────────────────────────────────────────────
function jsonResponse(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

// ── Helper: cURL to Paystack ──────────────────────────────────────────────────
function paystackRequest(string $endpoint, array $data = [], string $method = 'POST'): array
{
    $url = 'https://api.paystack.co/' . ltrim($endpoint, '/');
    $ch  = curl_init($url);

    $headers = [
        'Authorization: Bearer ' . PAYSTACK_SECRET_KEY,
        'Content-Type: application/json',
        'Cache-Control: no-cache',
    ];

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);

    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    }

    $response = curl_exec($ch);
    $err      = curl_error($ch);
    curl_close($ch);

    if ($err) {
        return ['status' => false, 'message' => 'cURL error: ' . $err];
    }

    return json_decode($response, true) ?? ['status' => false, 'message' => 'Invalid response'];
}

// ── Initialize Payment ────────────────────────────────────────────────────────
if ($action === 'initialize' && $_SERVER['REQUEST_METHOD'] === 'POST') {

    $jobRef = input('job_ref');
    $email  = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
    $amount = (float) input('amount', '0');

    if (!$jobRef || !$email || $amount <= 0) {
        // Redirect back with error
        header('Location: ' . APP_URL . '/quote.php?error=invalid_payment_params');
        exit;
    }

    $job = getJob($jobRef);
    if (!$job) {
        header('Location: ' . APP_URL . '/quote.php?error=job_not_found');
        exit;
    }

    if ($job['payment_status'] === 'paid') {
        header('Location: ' . APP_URL . '/dashboard.php?ref=' . urlencode($jobRef) . '&notice=already_paid');
        exit;
    }

    // Paystack expects amount in kobo (smallest currency unit)
    // For USD we use cents (×100). For NGN it is kobo (×100).
    $amountInKobo = (int) round($job['price'] * 100);

    $payload = [
        'email'        => $email,
        'amount'       => $amountInKobo,
        'reference'    => $jobRef,        // Use job reference as Paystack reference
        'callback_url' => PAYSTACK_CALLBACK_URL,
        'metadata'     => [
            'job_ref'      => $jobRef,
            'service_type' => $job['service_type'],
        ],
    ];

    $response = paystackRequest('transaction/initialize', $payload);

    if (!empty($response['status']) && !empty($response['data']['authorization_url'])) {
        // Update job with payment reference before redirect
        updateJob($job['id'], ['payment_ref' => $response['data']['reference']]);
        header('Location: ' . $response['data']['authorization_url']);
        exit;
    }

    // Initialization failed — go back with message
    $msg = urlencode($response['message'] ?? 'Payment initialization failed.');
    header('Location: ' . APP_URL . '/quote.php?error=' . $msg . '&ref=' . urlencode($jobRef));
    exit;
}

// ── Verify Payment (callback URL) ─────────────────────────────────────────────
if ($action === 'verify' && $_SERVER['REQUEST_METHOD'] === 'GET') {

    $reference = input('reference');
    if (!$reference) {
        header('Location: ' . APP_URL . '/dashboard.php?error=no_reference');
        exit;
    }

    $response = paystackRequest("transaction/verify/$reference", [], 'GET');

    if (!empty($response['status']) && $response['data']['status'] === 'success') {
        $jobRef = $response['data']['reference'];
        $job    = getJob($jobRef);

        if ($job && $job['payment_status'] !== 'paid') {
            updateJob($job['id'], [
                'payment_status' => 'paid',
                'status'         => 'paid',
                'payment_ref'    => $reference,
            ]);
        }

        header('Location: ' . APP_URL . '/dashboard.php?ref=' . urlencode($jobRef) . '&payment=success');
        exit;
    }

    // Payment not successful
    $jobRef = $reference;
    header('Location: ' . APP_URL . '/dashboard.php?ref=' . urlencode($jobRef) . '&payment=failed');
    exit;
}

// ── Webhook (server-to-server confirmation) ───────────────────────────────────
if ($action === 'webhook' && $_SERVER['REQUEST_METHOD'] === 'POST') {

    // Validate that the request is from Paystack
    $body      = file_get_contents('php://input');
    $signature = $_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ?? '';
    $computed  = hash_hmac('sha512', $body, PAYSTACK_SECRET_KEY);

    if (!hash_equals($computed, $signature)) {
        http_response_code(401);
        exit('Unauthorized');
    }

    $event = json_decode($body, true);

    if (isset($event['event']) && $event['event'] === 'charge.success') {
        $reference = $event['data']['reference'] ?? '';
        $job       = getJob($reference);

        if ($job && $job['payment_status'] !== 'paid') {
            updateJob($job['id'], [
                'payment_status' => 'paid',
                'status'         => 'paid',
                'payment_ref'    => $reference,
            ]);
        }
    }

    http_response_code(200);
    echo 'OK';
    exit;
}

// Fallback for invalid requests
http_response_code(400);
echo 'Bad request';
