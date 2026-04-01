<?php
require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once __DIR__ . '/auth.php';
requireAdmin();

$db = db();

// ── KPI Cards ─────────────────────────────────────────────────────────────────
$totalJobs     = (int) $db->query("SELECT COUNT(*) FROM jobs")->fetchColumn();
$totalRevenue  = (float) $db->query("SELECT COALESCE(SUM(price),0) FROM jobs WHERE payment_status='paid'")->fetchColumn();
$paidJobs      = (int) $db->query("SELECT COUNT(*) FROM jobs WHERE payment_status='paid'")->fetchColumn();
$completedJobs = (int) $db->query("SELECT COUNT(*) FROM jobs WHERE status='completed'")->fetchColumn();
$pendingJobs   = (int) $db->query("SELECT COUNT(*) FROM jobs WHERE status='pending'")->fetchColumn();

// Conversion rate = completed / (total - cancelled)
$cancelledJobs   = (int) $db->query("SELECT COUNT(*) FROM jobs WHERE status='cancelled'")->fetchColumn();
$conversionDenom = max(1, $totalJobs - $cancelledJobs);
$conversionRate  = round(($completedJobs / $conversionDenom) * 100, 1);

// Avg job value (paid jobs only)
$avgValue = $paidJobs > 0 ? round($totalRevenue / $paidJobs, 2) : 0;

// ── Jobs by Status (for bar chart) ───────────────────────────────────────────
$statusRows = $db->query(
    "SELECT status, COUNT(*) as cnt FROM jobs GROUP BY status ORDER BY cnt DESC"
)->fetchAll();
$maxStatusCnt = $statusRows ? max(1, ...array_column($statusRows, 'cnt')) : 1;

// ── Jobs by Service ───────────────────────────────────────────────────────────
$serviceRows = $db->query(
    "SELECT service_type, COUNT(*) as cnt FROM jobs GROUP BY service_type ORDER BY cnt DESC"
)->fetchAll();
$maxServiceCnt = max(1, ...array_column($serviceRows ?: [['cnt'=>1]], 'cnt'));

// ── Revenue last 30 days (daily) ─────────────────────────────────────────────
$revRows = $db->query(
    "SELECT date(created_at) as day, COALESCE(SUM(price),0) as total
     FROM jobs
     WHERE payment_status='paid' AND created_at >= date('now','-29 days')
     GROUP BY day ORDER BY day"
)->fetchAll();

// Build full 30-day array (fill missing days with 0)
$revByDay = [];
for ($i = 29; $i >= 0; $i--) {
    $day = date('Y-m-d', strtotime("-$i days"));
    $revByDay[$day] = 0;
}
foreach ($revRows as $r) $revByDay[$r['day']] = (float)$r['total'];
$maxRev = max(1, ...array_values($revByDay));

// ── Page Views last 7 days ───────────────────────────────────────────────────
$pvRows = $db->query(
    "SELECT date(created_at) as day, COUNT(*) as cnt
     FROM page_views
     WHERE created_at >= date('now','-6 days')
     GROUP BY day ORDER BY day"
)->fetchAll();

$pvByDay = [];
for ($i = 6; $i >= 0; $i--) {
    $day = date('Y-m-d', strtotime("-$i days"));
    $pvByDay[$day] = 0;
}
foreach ($pvRows as $r) $pvByDay[$r['day']] = (int)$r['cnt'];
$maxPv = max(1, ...array_values($pvByDay));

$totalPageViews = (int) $db->query("SELECT COUNT(*) FROM page_views")->fetchColumn();

// ── Top pages ────────────────────────────────────────────────────────────────
$topPages = $db->query(
    "SELECT page, COUNT(*) as cnt FROM page_views GROUP BY page ORDER BY cnt DESC LIMIT 6"
)->fetchAll();
$maxPageCnt = max(1, ...array_column($topPages ?: [['cnt'=>1]], 'cnt'));

// ── Recent jobs ───────────────────────────────────────────────────────────────
$recentJobs = getJobs([], 10);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics — <?= h(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body>

<header class="site-header">
    <div class="container header-inner">
        <a class="logo" href="<?= APP_URL ?>/admin/">
            <span class="logo-icon">M</span><?= h(APP_NAME) ?> Admin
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
        <a href="<?= APP_URL ?>/admin/analytics.php" class="active">Analytics</a>
        <a href="<?= APP_URL ?>/admin/jobs.php">Jobs</a>
        <a href="<?= APP_URL ?>/admin/pricing.php">Pricing</a>
        <a href="<?= APP_URL ?>/admin/cms.php">CMS / Content</a>
        <p class="sidebar-title" style="margin-top:1.5rem;">Filter Jobs</p>
        <a href="<?= APP_URL ?>/admin/?status=pending">Pending</a>
        <a href="<?= APP_URL ?>/admin/?status=paid">Paid</a>
        <a href="<?= APP_URL ?>/admin/?status=processing">Processing</a>
        <a href="<?= APP_URL ?>/admin/?status=completed">Completed</a>
    </aside>

    <div class="admin-main">
        <div style="margin-bottom:1.75rem;">
            <h1 style="font-size:1.5rem; font-weight:800;">Analytics</h1>
            <p style="color:var(--clr-muted); font-size:.9rem; margin-top:.25rem;">Overview of jobs, revenue, and site traffic.</p>
        </div>

        <!-- ── KPIs ─────────────────────────────────────────────────── -->
        <div class="analytics-grid">
            <div class="analytics-kpi">
                <div class="kpi-value"><?= $totalJobs ?></div>
                <div class="kpi-label">Total Jobs</div>
            </div>
            <div class="analytics-kpi" style="border-left-color:var(--clr-success);">
                <div class="kpi-value" style="color:var(--clr-success);"><?= formatPrice($totalRevenue) ?></div>
                <div class="kpi-label">Total Revenue (Paid)</div>
            </div>
            <div class="analytics-kpi">
                <div class="kpi-value"><?= $paidJobs ?></div>
                <div class="kpi-label">Paid Jobs</div>
                <div class="kpi-sub"><?= $pendingJobs ?> pending payment</div>
            </div>
            <div class="analytics-kpi">
                <div class="kpi-value"><?= $conversionRate ?>%</div>
                <div class="kpi-label">Completion Rate</div>
                <div class="kpi-sub"><?= $completedJobs ?> completed</div>
            </div>
            <div class="analytics-kpi">
                <div class="kpi-value"><?= formatPrice($avgValue) ?></div>
                <div class="kpi-label">Avg. Job Value</div>
                <div class="kpi-sub">Paid jobs only</div>
            </div>
            <div class="analytics-kpi" style="border-left-color:#2563eb;">
                <div class="kpi-value" style="color:#2563eb;"><?= number_format($totalPageViews) ?></div>
                <div class="kpi-label">Total Page Views</div>
            </div>
        </div>

        <!-- ── Charts row ───────────────────────────────────────────── -->
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:1.25rem; margin-bottom:1.25rem;">

            <!-- Revenue last 30 days -->
            <div class="chart-card">
                <h3>💰 Revenue — Last 30 Days</h3>
                <div class="vchart">
                    <?php foreach ($revByDay as $day => $amt): ?>
                        <?php $pct = $maxRev > 0 ? round(($amt / $maxRev) * 100) : 0; ?>
                        <div class="vchart-col" title="<?= date('d M', strtotime($day)) ?>: <?= formatPrice($amt) ?>">
                            <div class="vchart-bar gold" style="--h:<?= max(2,$pct) ?>%;"></div>
                            <?php if (date('d', strtotime($day)) % 5 === 0 || date('d', strtotime($day)) === '01'): ?>
                                <div class="vchart-label"><?= date('d', strtotime($day)) ?></div>
                            <?php else: ?>
                                <div class="vchart-label">&nbsp;</div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                <p style="font-size:.78rem; color:var(--clr-muted); margin-top:.75rem;">
                    Total: <strong><?= formatPrice(array_sum($revByDay)) ?></strong> over last 30 days
                </p>
            </div>

            <!-- Page views last 7 days -->
            <div class="chart-card">
                <h3>👁 Page Views — Last 7 Days</h3>
                <div class="vchart" style="height:80px;">
                    <?php foreach ($pvByDay as $day => $cnt): ?>
                        <?php $pct = $maxPv > 0 ? round(($cnt / $maxPv) * 100) : 0; ?>
                        <div class="vchart-col" title="<?= date('D d M', strtotime($day)) ?>: <?= $cnt ?> views">
                            <div class="vchart-bar" style="--h:<?= max(2,$pct) ?>%;"></div>
                            <div class="vchart-label"><?= date('D', strtotime($day)) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <p style="font-size:.78rem; color:var(--clr-muted); margin-top:.75rem;">
                    Total: <strong><?= number_format(array_sum($pvByDay)) ?></strong> views this week
                </p>
            </div>
        </div>

        <!-- ── Bar charts row ───────────────────────────────────────── -->
        <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:1.25rem; margin-bottom:1.25rem;">

            <!-- Jobs by status -->
            <div class="chart-card">
                <h3>📋 Jobs by Status</h3>
                <div class="hbar-chart">
                    <?php
                    $statusColors = ['pending'=>'gold','paid'=>'navy','processing'=>'navy','completed'=>'green','cancelled'=>'red'];
                    foreach ($statusRows as $row):
                        $pct = round(($row['cnt'] / $maxStatusCnt) * 100);
                        $clr = $statusColors[$row['status']] ?? 'navy';
                    ?>
                    <div class="hbar-row">
                        <div class="hbar-label"><?= ucfirst(h($row['status'])) ?></div>
                        <div class="hbar-track">
                            <div class="hbar-fill <?= $clr ?>" style="--pct:<?= $pct ?>%;"></div>
                        </div>
                        <div class="hbar-count"><?= $row['cnt'] ?></div>
                    </div>
                    <?php endforeach; ?>
                    <?php if (empty($statusRows)): ?>
                        <p style="color:var(--clr-muted);font-size:.85rem;">No jobs yet.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Jobs by service -->
            <div class="chart-card">
                <h3>🛠 Jobs by Service</h3>
                <div class="hbar-chart">
                    <?php foreach ($serviceRows as $row):
                        $pct = round(($row['cnt'] / $maxServiceCnt) * 100);
                    ?>
                    <div class="hbar-row">
                        <div class="hbar-label"><?= ucfirst(h($row['service_type'])) ?></div>
                        <div class="hbar-track">
                            <div class="hbar-fill gold" style="--pct:<?= $pct ?>%;"></div>
                        </div>
                        <div class="hbar-count"><?= $row['cnt'] ?></div>
                    </div>
                    <?php endforeach; ?>
                    <?php if (empty($serviceRows)): ?>
                        <p style="color:var(--clr-muted);font-size:.85rem;">No jobs yet.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Top pages -->
            <div class="chart-card">
                <h3>📄 Top Pages</h3>
                <div class="hbar-chart">
                    <?php foreach ($topPages as $row):
                        $pct = round(($row['cnt'] / $maxPageCnt) * 100);
                    ?>
                    <div class="hbar-row">
                        <div class="hbar-label"><?= h($row['page']) ?></div>
                        <div class="hbar-track">
                            <div class="hbar-fill navy" style="--pct:<?= $pct ?>%;"></div>
                        </div>
                        <div class="hbar-count"><?= $row['cnt'] ?></div>
                    </div>
                    <?php endforeach; ?>
                    <?php if (empty($topPages)): ?>
                        <p style="color:var(--clr-muted);font-size:.85rem;">No views yet.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- ── Recent Jobs table ─────────────────────────────────────── -->
        <div class="chart-card" style="padding:0; overflow:hidden;">
            <div style="padding:1.25rem 1.5rem; border-bottom:1px solid var(--clr-border);">
                <h3 style="margin:0;">🕐 Recent Jobs</h3>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Reference</th><th>Client</th><th>Service</th>
                            <th>Price</th><th>Status</th><th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentJobs)): ?>
                            <tr><td colspan="6" style="text-align:center;color:var(--clr-muted);padding:2rem;">No jobs yet.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($recentJobs as $job): ?>
                            <tr>
                                <td><a href="<?= APP_URL ?>/admin/job.php?ref=<?= h($job['reference']) ?>" style="font-family:monospace;font-size:.8rem;"><?= h($job['reference']) ?></a></td>
                                <td style="font-size:.85rem;"><?= h($job['client_email']) ?></td>
                                <td><?= h(ucfirst($job['service_type'])) ?></td>
                                <td><?= formatPrice($job['price']) ?></td>
                                <td><span class="badge <?= statusClass($job['status']) ?>"><?= $job['status'] ?></span></td>
                                <td style="font-size:.8rem;color:var(--clr-muted);"><?= date('d M Y', strtotime($job['created_at'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div><!-- /admin-main -->
</div><!-- /admin-layout -->

</body>
</html>
