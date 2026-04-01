<?php
/**
 * Job Tracking Dashboard
 * Users can look up a job by reference or email (no login required for MVP).
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/settings.php';
require_once __DIR__ . '/includes/track.php';

$pageTitle = 'Track Your Job';
$job       = null;
$jobs      = [];
$searched  = false;
$error     = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' || isset($_GET['ref'])) {
    $searched = true;

    $ref   = trim($_POST['reference'] ?? $_GET['ref'] ?? '');
    $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL) ?: '';

    if ($ref) {
        $job = getJob($ref);
        if (!$job) {
            $error = 'No job found with that reference number.';
        }
    } elseif ($email) {
        $jobs = getJobs(['email' => $email]);
        if (empty($jobs)) {
            $error = 'No jobs found for that email address.';
        }
    } else {
        $error = 'Please enter a job reference or email address.';
        $searched = false;
    }
}

include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div class="container">
        <h1>Track Your Job</h1>
        <p>Enter your job reference or email to see the current status.</p>
    </div>
</div>

<div class="container" style="padding-bottom:3rem; max-width:800px;">

    <!-- Search form -->
    <div class="card" style="margin-bottom:1.5rem;">
        <form method="POST">
            <div class="form-row">
                <div class="form-group">
                    <label for="reference">Job Reference</label>
                    <input type="text" name="reference" id="reference"
                           placeholder="e.g. MJ4A3F9B2C1D"
                           value="<?= h($_POST['reference'] ?? $_GET['ref'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="email">— or — Email Address</label>
                    <input type="email" name="email" id="email"
                           placeholder="you@example.com"
                           value="<?= h($_POST['email'] ?? '') ?>">
                </div>
            </div>
            <button type="submit" class="btn btn-primary">Search</button>
        </form>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= h($error) ?></div>
    <?php endif; ?>

    <!-- Single job result -->
    <?php if ($job): ?>
        <div class="card">
            <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:1rem; margin-bottom:1.5rem;">
                <div>
                    <h2 style="font-size:1.25rem;"><?= h($job['reference']) ?></h2>
                    <p style="color:var(--clr-muted); font-size:.9rem;">
                        Submitted <?= date('d M Y H:i', strtotime($job['created_at'])) ?>
                    </p>
                </div>
                <span class="badge <?= statusClass($job['status']) ?>" style="font-size:.85rem;">
                    <?= statusLabel($job['status']) ?>
                </span>
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:1.25rem; margin-bottom:1.5rem;">
                <div>
                    <p class="form-hint">SERVICE</p>
                    <p><strong><?= h(ucfirst($job['service_type'])) ?></strong> — <?= h(ucfirst($job['category'])) ?></p>
                </div>
                <div>
                    <p class="form-hint">LANGUAGES</p>
                    <p><strong>
                        <?= h(LANGUAGES[$job['source_language']] ?? $job['source_language']) ?>
                        → <?= h(LANGUAGES[$job['target_language']] ?? $job['target_language']) ?>
                    </strong></p>
                </div>
                <?php if ($job['word_count'] > 0): ?>
                <div>
                    <p class="form-hint">WORD COUNT</p>
                    <p><strong><?= number_format($job['word_count']) ?> words</strong></p>
                </div>
                <?php endif; ?>
                <div>
                    <p class="form-hint">TOTAL PRICE</p>
                    <p><strong><?= formatPrice($job['price']) ?></strong></p>
                </div>
                <div>
                    <p class="form-hint">PAYMENT</p>
                    <p>
                        <span class="badge <?= $job['payment_status'] === 'paid' ? 'badge-success' : 'badge-warning' ?>">
                            <?= ucfirst($job['payment_status']) ?>
                        </span>
                    </p>
                </div>
                <?php if ($job['original_filename']): ?>
                <div>
                    <p class="form-hint">DOCUMENT</p>
                    <p><strong><?= h($job['original_filename']) ?></strong></p>
                </div>
                <?php endif; ?>
            </div>

            <!-- Action buttons -->
            <div style="display:flex; gap:1rem; flex-wrap:wrap;">
                <?php if ($job['status'] === 'pending' && $job['payment_status'] === 'unpaid'): ?>
                    <form action="<?= APP_URL ?>/api/paystack.php" method="POST">
                        <input type="hidden" name="action"  value="initialize">
                        <input type="hidden" name="job_ref" value="<?= h($job['reference']) ?>">
                        <input type="hidden" name="email"   value="<?= h($job['client_email']) ?>">
                        <input type="hidden" name="amount"  value="<?= $job['price'] ?>">
                        <button type="submit" class="btn btn-success">Pay Now — <?= formatPrice($job['price']) ?></button>
                    </form>
                <?php endif; ?>

                <?php if ($job['status'] === 'completed' && $job['output_path']): ?>
                    <a href="<?= APP_URL ?>/api/download.php?ref=<?= h($job['reference']) ?>&type=output"
                       class="btn btn-success">
                        Download Translation
                    </a>
                <?php endif; ?>
            </div>

            <!-- Status timeline -->
            <div style="margin-top:2rem; border-top:1px solid var(--clr-border); padding-top:1.5rem;">
                <p style="font-weight:600; margin-bottom:1rem;">Progress</p>
                <?php
                $stages = ['pending' => 'Submitted', 'paid' => 'Payment Confirmed',
                           'processing' => 'In Progress', 'completed' => 'Completed'];
                $statusOrder = array_keys($stages);
                $currentIdx  = array_search($job['status'], $statusOrder);
                ?>
                <div style="display:flex; gap:0; align-items:center;">
                    <?php foreach ($stages as $s => $label): ?>
                        <?php $idx = array_search($s, $statusOrder); ?>
                        <div style="flex:1; text-align:center;">
                            <div style="width:32px; height:32px; border-radius:50%; margin:0 auto .4rem;
                                        display:flex; align-items:center; justify-content:center;
                                        font-size:.8rem; font-weight:700;
                                        background:<?= $idx <= $currentIdx ? 'var(--clr-primary)' : 'var(--clr-border)' ?>;
                                        color:<?= $idx <= $currentIdx ? '#fff' : 'var(--clr-muted)' ?>;">
                                <?= $idx < $currentIdx ? '✓' : ($idx + 1) ?>
                            </div>
                            <p style="font-size:.75rem; color:<?= $idx <= $currentIdx ? 'var(--clr-primary)' : 'var(--clr-muted)' ?>; font-weight:<?= $idx === $currentIdx ? '700' : '400' ?>;">
                                <?= h($label) ?>
                            </p>
                        </div>
                        <?php if ($idx < count($stages) - 1): ?>
                            <div style="height:2px; flex:1; background:<?= $idx < $currentIdx ? 'var(--clr-primary)' : 'var(--clr-border)' ?>;"></div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

    <!-- Multiple jobs by email -->
    <?php elseif (!empty($jobs)): ?>
        <div class="card">
            <h2 style="margin-bottom:1rem;">Jobs for <?= h($_POST['email']) ?></h2>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Service</th>
                            <th>Price</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($jobs as $j): ?>
                            <tr>
                                <td><code><?= h($j['reference']) ?></code></td>
                                <td><?= h(ucfirst($j['service_type'])) ?></td>
                                <td><?= formatPrice($j['price']) ?></td>
                                <td><span class="badge <?= statusClass($j['status']) ?>"><?= statusLabel($j['status']) ?></span></td>
                                <td><?= date('d M Y', strtotime($j['created_at'])) ?></td>
                                <td>
                                    <a href="?ref=<?= h($j['reference']) ?>" class="btn btn-primary btn-sm">View</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php elseif (!$searched): ?>
        <div class="alert alert-info">
            Enter your <strong>job reference</strong> (e.g., <code>MJ4A3F9B2C1D</code>) or the <strong>email address</strong>
            you used when submitting the job.
        </div>
    <?php endif; ?>

</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
