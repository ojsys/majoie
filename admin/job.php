<?php
/**
 * Admin — Single Job Management Page
 * View details, update status, upload output file, trigger AI translation.
 */

require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once __DIR__ . '/auth.php';

requireAdmin();

$ref = input('ref');
if (!$ref) {
    header('Location: ' . APP_URL . '/admin/jobs.php');
    exit;
}

$job   = getJob($ref);
$error = '';
$info  = '';

if (!$job) {
    $error = 'Job not found.';
}

// ── Handle POST actions ───────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $job) {

    $action = input('action');

    // Update status
    if ($action === 'update_status') {
        $newStatus = input('status');
        if (in_array($newStatus, ['pending','paid','processing','completed','cancelled'], true)) {
            updateJob($job['id'], ['status' => $newStatus]);
            $info = 'Status updated to: ' . $newStatus;
            $job  = getJob($ref); // refresh
        }
    }

    // Upload completed output file
    if ($action === 'upload_output' && !empty($_FILES['output_file']['name'])) {
        $file = $_FILES['output_file'];
        $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, ['pdf', 'docx', 'doc', 'txt'], true)) {
            $error = 'Unsupported file type for output.';
        } elseif ($file['size'] > MAX_FILE_SIZE) {
            $error = 'File too large (max 10 MB).';
        } elseif ($file['error'] !== UPLOAD_ERR_OK) {
            $error = 'Upload error code: ' . $file['error'];
        } else {
            $filename = 'output_' . $job['reference'] . '_' . date('Ymd_His') . '.' . $ext;
            $destPath = OUTPUT_DIR . $filename;

            if (move_uploaded_file($file['tmp_name'], $destPath)) {
                updateJob($job['id'], [
                    'output_path' => 'outputs/' . $filename,
                    'status'      => 'completed',
                ]);
                $info = 'Output file uploaded and job marked as completed.';
                $job  = getJob($ref);
            } else {
                $error = 'Failed to save the output file.';
            }
        }
    }

    // Update word count manually
    if ($action === 'update_words') {
        $words = (int) input('word_count');
        if ($words > 0) {
            $pricing = calculatePrice($job['service_type'], $job['category'], $words, (float)$job['quantity']);
            updateJob($job['id'], [
                'word_count' => $words,
                'rate'       => $pricing['rate'],
                'price'      => $pricing['total'],
            ]);
            $info = "Word count updated to $words. New price: " . formatPrice($pricing['total']);
            $job  = getJob($ref);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Job <?= h($ref) ?> — <?= h(APP_NAME) ?> Admin</title>
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body>

<header class="site-header">
    <div class="container header-inner">
        <a class="logo" href="<?= APP_URL ?>/admin/">
            <span class="logo-icon">M</span>
            <?= h(APP_NAME) ?> Admin
        </a>
        <nav class="site-nav">
            <a href="<?= APP_URL ?>/admin/jobs.php">← All Jobs</a>
            <a href="<?= APP_URL ?>/admin/logout.php">Logout</a>
        </nav>
    </div>
</header>

<div class="admin-main" style="max-width:900px; margin:0 auto;">

    <?php if ($error): ?>
        <div class="alert alert-error"><?= h($error) ?></div>
    <?php endif; ?>
    <?php if ($info): ?>
        <div class="alert alert-success"><?= h($info) ?></div>
    <?php endif; ?>

    <?php if ($job): ?>

    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem; margin-bottom:1.5rem;">
        <div>
            <h1 style="font-size:1.4rem;">Job: <code><?= h($job['reference']) ?></code></h1>
            <p style="color:var(--clr-muted); font-size:.9rem;">
                Submitted <?= date('d M Y H:i', strtotime($job['created_at'])) ?>
                &nbsp;·&nbsp; Last updated <?= date('d M Y H:i', strtotime($job['updated_at'])) ?>
            </p>
        </div>
        <span class="badge <?= statusClass($job['status']) ?>" style="font-size:.9rem; padding:.35rem 1rem;">
            <?= statusLabel($job['status']) ?>
        </span>
    </div>

    <div style="display:grid; grid-template-columns:1fr 1fr; gap:1.5rem; margin-bottom:1.5rem;">

        <!-- Job Details -->
        <div class="card">
            <h3 style="margin-bottom:1rem;">Job Details</h3>
            <table style="font-size:.9rem;">
                <tr><th style="text-align:left; padding:.4rem .6rem; font-size:.75rem;">Service</th><td><?= h(ucfirst($job['service_type'])) ?></td></tr>
                <tr><th style="text-align:left; padding:.4rem .6rem; font-size:.75rem;">Category</th><td><?= h(ucfirst($job['category'])) ?></td></tr>
                <tr><th style="text-align:left; padding:.4rem .6rem; font-size:.75rem;">Languages</th>
                    <td><?= h(LANGUAGES[$job['source_language']] ?? $job['source_language']) ?>
                        → <?= h(LANGUAGES[$job['target_language']] ?? $job['target_language']) ?></td></tr>
                <tr><th style="text-align:left; padding:.4rem .6rem; font-size:.75rem;">Words</th><td><?= number_format($job['word_count']) ?></td></tr>
                <tr><th style="text-align:left; padding:.4rem .6rem; font-size:.75rem;">Rate</th><td><?= formatPrice($job['rate']) ?></td></tr>
                <tr><th style="text-align:left; padding:.4rem .6rem; font-size:.75rem;">Price</th><td><strong><?= formatPrice($job['price']) ?></strong></td></tr>
                <tr><th style="text-align:left; padding:.4rem .6rem; font-size:.75rem;">Payment</th>
                    <td><span class="badge <?= $job['payment_status'] === 'paid' ? 'badge-success' : 'badge-warning' ?>">
                        <?= ucfirst($job['payment_status']) ?></span></td></tr>
                <tr><th style="text-align:left; padding:.4rem .6rem; font-size:.75rem;">Pay Ref</th>
                    <td style="font-size:.8rem;"><?= h($job['payment_ref'] ?? '—') ?></td></tr>
                <tr><th style="text-align:left; padding:.4rem .6rem; font-size:.75rem;">Client</th><td><?= h($job['client_email']) ?></td></tr>
            </table>
        </div>

        <!-- File Actions -->
        <div class="card">
            <h3 style="margin-bottom:1rem;">Files</h3>

            <?php if ($job['file_path']): ?>
                <p style="margin-bottom:.5rem;"><strong>Source document:</strong><br>
                    <span style="font-size:.85rem; color:var(--clr-muted);"><?= h($job['original_filename'] ?? $job['file_path']) ?></span>
                </p>
                <a href="<?= APP_URL ?>/api/download.php?ref=<?= h($job['reference']) ?>&type=source"
                   class="btn btn-primary btn-sm" style="margin-bottom:1rem;">Download Source</a>
            <?php else: ?>
                <p style="color:var(--clr-muted); font-size:.9rem; margin-bottom:1rem;">No source file attached.</p>
            <?php endif; ?>

            <?php if ($job['output_path']): ?>
                <p style="margin-bottom:.5rem;"><strong>Output file:</strong><br>
                    <span style="font-size:.85rem; color:var(--clr-muted);"><?= h($job['output_path']) ?></span>
                </p>
                <a href="<?= APP_URL ?>/api/download.php?ref=<?= h($job['reference']) ?>&type=output"
                   class="btn btn-success btn-sm" style="margin-bottom:1rem;">Download Output</a>
            <?php endif; ?>

            <!-- Upload output -->
            <form method="POST" enctype="multipart/form-data" style="margin-top:1rem; padding-top:1rem; border-top:1px solid var(--clr-border);">
                <input type="hidden" name="action" value="upload_output">
                <label style="font-size:.85rem; font-weight:600;">Upload Completed Translation</label>
                <input type="file" name="output_file" accept=".pdf,.docx,.doc,.txt"
                       style="margin:.5rem 0;" required>
                <button type="submit" class="btn btn-success btn-sm">Upload & Mark Complete</button>
            </form>

            <!-- AI Translate button (calls api/translate.php via JS) -->
            <?php if ($job['file_path'] && in_array($job['status'], ['paid', 'processing'], true)): ?>
                <div style="margin-top:1rem; padding-top:1rem; border-top:1px solid var(--clr-border);">
                    <p style="font-size:.85rem; font-weight:600; margin-bottom:.5rem;">AI Auto-Translation</p>
                    <button onclick="runAiTranslation()" class="btn btn-primary btn-sm" id="aiBtn">
                        Run AI Translation
                    </button>
                    <p id="aiStatus" style="font-size:.8rem; margin-top:.4rem; color:var(--clr-muted);"></p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Update Status -->
    <div class="card" style="margin-bottom:1.5rem;">
        <h3 style="margin-bottom:1rem;">Update Status</h3>
        <form method="POST" style="display:flex; gap:1rem; align-items:flex-end; flex-wrap:wrap;">
            <input type="hidden" name="action" value="update_status">
            <div class="form-group" style="margin:0; flex:1; min-width:200px;">
                <label>New Status</label>
                <select name="status">
                    <?php foreach (['pending','paid','processing','completed','cancelled'] as $s): ?>
                        <option value="<?= $s ?>" <?= $job['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary btn-sm">Update</button>
        </form>
    </div>

    <!-- Manual word count correction -->
    <?php if ($job['service_type'] === 'translation'): ?>
    <div class="card" style="margin-bottom:1.5rem;">
        <h3 style="margin-bottom:1rem;">Correct Word Count / Price</h3>
        <p style="font-size:.9rem; color:var(--clr-muted); margin-bottom:1rem;">
            Use this if auto-extraction was inaccurate (e.g., scanned PDFs). Price will be recalculated automatically.
        </p>
        <form method="POST" style="display:flex; gap:1rem; align-items:flex-end; flex-wrap:wrap;">
            <input type="hidden" name="action" value="update_words">
            <div class="form-group" style="margin:0; flex:1; min-width:160px;">
                <label>Correct Word Count</label>
                <input type="number" name="word_count" value="<?= $job['word_count'] ?>" min="1">
            </div>
            <button type="submit" class="btn btn-primary btn-sm">Recalculate</button>
        </form>
    </div>
    <?php endif; ?>

    <?php if (!empty($job['notes'])): ?>
    <div class="card">
        <h3 style="margin-bottom:.5rem;">Client Notes</h3>
        <p><?= nl2br(h($job['notes'])) ?></p>
    </div>
    <?php endif; ?>

    <?php endif; // job exists ?>
</div>

<script>
function runAiTranslation() {
    var btn    = document.getElementById('aiBtn');
    var status = document.getElementById('aiStatus');
    btn.disabled  = true;
    btn.textContent = 'Translating…';
    status.textContent = 'Sending to AI — this may take a minute…';

    var data = new FormData();
    data.append('job_ref', '<?= h($job['reference'] ?? '') ?>');

    fetch('<?= APP_URL ?>/api/translate.php', { method: 'POST', body: data })
        .then(function(r) { return r.json(); })
        .then(function(j) {
            if (j.ok) {
                status.textContent = '✔ Done! Output saved. Reload the page.';
                status.style.color = 'var(--clr-accent)';
            } else {
                status.textContent = '✖ Error: ' + (j.error || 'Unknown error');
                status.style.color = 'var(--clr-danger)';
                btn.disabled = false;
                btn.textContent = 'Retry';
            }
        })
        .catch(function(e) {
            status.textContent = 'Network error: ' + e.message;
            btn.disabled = false;
            btn.textContent = 'Retry';
        });
}
</script>

</body>
</html>
