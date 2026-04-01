<?php
require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once __DIR__ . '/auth.php';
requireAdmin();

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && input('action') === 'update_status') {
    $jobId     = (int) input('job_id');
    $newStatus = input('new_status');
    if ($jobId && in_array($newStatus, ['pending','paid','processing','completed','cancelled'], true)) {
        updateJob($jobId, ['status' => $newStatus]);
    }
    header('Location: ' . APP_URL . '/admin/jobs.php?updated=1');
    exit;
}

// Filters
$filterStatus = input('status');
$filterEmail  = input('email');

$filters = [];
if ($filterStatus) $filters['status'] = $filterStatus;
if ($filterEmail)  $filters['email']  = $filterEmail;

$jobs = getJobs($filters, 200);

// Stats
$stmt   = db()->query("SELECT status, COUNT(*) as cnt FROM jobs GROUP BY status");
$counts = [];
while ($row = $stmt->fetch()) $counts[$row['status']] = $row['cnt'];

$totalRevenue = db()->query("SELECT COALESCE(SUM(price),0) FROM jobs WHERE payment_status='paid'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jobs — <?= h(APP_NAME) ?></title>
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
            <a href="<?= APP_URL ?>">← Site</a>
            <a href="<?= APP_URL ?>/admin/logout.php">Logout</a>
        </nav>
    </div>
</header>

<div class="admin-layout">
    <aside class="admin-sidebar">
        <p class="sidebar-title">Navigation</p>
        <a href="<?= APP_URL ?>/admin/analytics.php">Analytics</a>
        <a href="<?= APP_URL ?>/admin/jobs.php" class="active">Jobs</a>
        <a href="<?= APP_URL ?>/admin/pricing.php">Pricing</a>
        <a href="<?= APP_URL ?>/admin/cms.php">CMS / Content</a>
        <p class="sidebar-title" style="margin-top:1.5rem;">Filter by Status</p>
        <a href="<?= APP_URL ?>/admin/jobs.php?status=pending">Pending</a>
        <a href="<?= APP_URL ?>/admin/jobs.php?status=paid">Paid</a>
        <a href="<?= APP_URL ?>/admin/jobs.php?status=processing">Processing</a>
        <a href="<?= APP_URL ?>/admin/jobs.php?status=completed">Completed</a>
    </aside>

    <div class="admin-main">

        <?php if (isset($_GET['updated'])): ?>
            <div class="alert alert-success">Job status updated.</div>
        <?php endif; ?>
        <?php if (isset($_GET['uploaded'])): ?>
            <div class="alert alert-success">Output file uploaded successfully.</div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-value"><?= array_sum($counts) ?></div>
                <div class="stat-label">Total Jobs</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?= $counts['paid'] ?? 0 ?></div>
                <div class="stat-label">Awaiting Processing</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?= $counts['processing'] ?? 0 ?></div>
                <div class="stat-label">In Progress</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?= $counts['completed'] ?? 0 ?></div>
                <div class="stat-label">Completed</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" style="font-size:1.4rem;"><?= formatPrice((float)$totalRevenue) ?></div>
                <div class="stat-label">Revenue (Paid)</div>
            </div>
        </div>

        <!-- Filter -->
        <div class="card" style="margin-bottom:1.5rem; padding:1rem 1.25rem;">
            <form method="GET" style="display:flex; gap:1rem; align-items:flex-end; flex-wrap:wrap;">
                <div class="form-group" style="margin:0; flex:1; min-width:160px;">
                    <label>Status</label>
                    <select name="status">
                        <option value="">All Statuses</option>
                        <?php foreach (['pending','paid','processing','completed','cancelled'] as $s): ?>
                            <option value="<?= $s ?>" <?= $filterStatus === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group" style="margin:0; flex:2; min-width:200px;">
                    <label>Client Email</label>
                    <input type="email" name="email" value="<?= h($filterEmail) ?>" placeholder="Filter by email…">
                </div>
                <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                <a href="<?= APP_URL ?>/admin/jobs.php" class="btn btn-sm" style="border:1px solid var(--clr-border);">Clear</a>
            </form>
        </div>

        <!-- Jobs Table -->
        <div class="card" style="padding:0; overflow:hidden;">
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Client</th>
                            <th>Service</th>
                            <th>Words</th>
                            <th>Price</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($jobs)): ?>
                            <tr><td colspan="8" style="text-align:center; color:var(--clr-muted); padding:2rem;">No jobs found.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($jobs as $job): ?>
                            <tr>
                                <td>
                                    <a href="<?= APP_URL ?>/admin/job.php?ref=<?= h($job['reference']) ?>" style="font-family:monospace; font-size:.85rem;">
                                        <?= h($job['reference']) ?>
                                    </a>
                                </td>
                                <td style="font-size:.85rem;"><?= h($job['client_email']) ?></td>
                                <td><?= h(ucfirst($job['service_type'])) ?></td>
                                <td><?= $job['word_count'] > 0 ? number_format($job['word_count']) : '—' ?></td>
                                <td><?= formatPrice($job['price']) ?></td>
                                <td>
                                    <span class="badge <?= statusClass($job['status']) ?>">
                                        <?= $job['status'] ?>
                                    </span>
                                </td>
                                <td style="font-size:.8rem; color:var(--clr-muted);">
                                    <?= date('d M Y', strtotime($job['created_at'])) ?>
                                </td>
                                <td>
                                    <a href="<?= APP_URL ?>/admin/job.php?ref=<?= h($job['reference']) ?>"
                                       class="btn btn-primary btn-sm">Manage</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

</body>
</html>
