<?php
require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/settings.php';
require_once __DIR__ . '/auth.php';
requireAdmin();

$saved  = false;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fields    = $_POST['pricing'] ?? [];
    $validKeys = array_column(defaultPricingSettings(), 0);

    if (is_array($fields)) {
        foreach ($fields as $key => $value) {
            if (!in_array($key, $validKeys, true)) continue;
            $value = trim($value);
            // Must be a positive number or empty
            if ($value !== '' && (!is_numeric($value) || (float)$value < 0)) {
                $errors[] = "Invalid value for <code>$key</code>.";
                continue;
            }
            saveSetting($key, $value);
        }
    }

    if (empty($errors)) {
        $saved = true;
        // Bust the static settings cache by reloading the page
        header('Location: ' . APP_URL . '/admin/pricing.php?saved=1');
        exit;
    }
}

// Group pricing rows by service
$pricingGroups = [];
foreach (defaultPricingSettings() as [$key, $default, $label, $group]) {
    $pricingGroups[$group][] = [
        'key'     => $key,
        'label'   => $label,
        'current' => setting($key, $default),
        'default' => $default,
    ];
}

$serviceLabels = [
    'pricing_translation'    => ['icon' => '📄', 'label' => 'Translation',               'note' => 'Per word'],
    'pricing_interpretation' => ['icon' => '🎙️', 'label' => 'Interpretation',             'note' => 'Per interpreter / day'],
    'pricing_coaching'       => ['icon' => '📚', 'label' => 'Language Coaching',          'note' => 'Per hour'],
    'pricing_voiceover'      => ['icon' => '🎤', 'label' => 'Voice Over',                 'note' => 'Per project or hour'],
    'pricing_equipment'      => ['icon' => '🎛️', 'label' => 'Equipment Rental',           'note' => 'Per day'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pricing — <?= h(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
    <style>
        .pricing-service { background: var(--clr-surface); border: 1px solid var(--clr-border); border-radius: var(--radius); margin-bottom: 1.75rem; overflow: hidden; }
        .pricing-service-header { background: var(--clr-primary); color: #fff; padding: .8rem 1.25rem; display: flex; align-items: center; justify-content: space-between; }
        .pricing-service-header h3 { font-size: .95rem; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; display: flex; align-items: center; gap: .5rem; }
        .pricing-service-header .note { font-size: .78rem; opacity: .75; }
        .pricing-category { border-bottom: 1px solid var(--clr-border); }
        .pricing-category:last-child { border-bottom: none; }
        .pricing-cat-title { padding: .65rem 1.25rem; font-size: .8rem; font-weight: 700; text-transform: uppercase; letter-spacing: .07em; color: var(--clr-muted); background: #faf9fc; border-bottom: 1px solid var(--clr-border); }
        .pricing-fields { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 0; }
        .pricing-field { padding: .85rem 1.25rem; border-right: 1px solid var(--clr-border); }
        .pricing-field:last-child { border-right: none; }
        .pricing-field label { font-size: .75rem; font-weight: 700; color: var(--clr-muted); text-transform: uppercase; letter-spacing: .05em; margin-bottom: .35rem; display: block; }
        .pricing-field .currency-wrap { display: flex; align-items: center; gap: 0; }
        .currency-prefix { background: var(--clr-bg); border: 1px solid var(--clr-border); border-right: none; border-radius: var(--radius) 0 0 var(--radius); padding: .55rem .7rem; font-size: .85rem; font-weight: 700; color: var(--clr-muted); white-space: nowrap; }
        .currency-wrap input { border-radius: 0 var(--radius) var(--radius) 0 !important; flex: 1; min-width: 0; }
        .pricing-field .default-hint { font-size: .72rem; color: var(--clr-muted); margin-top: .2rem; }
        @media (max-width: 600px) { .pricing-fields { grid-template-columns: 1fr 1fr; } }
    </style>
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
        <a href="<?= APP_URL ?>/admin/jobs.php">Jobs</a>
        <a href="<?= APP_URL ?>/admin/pricing.php" class="active">Pricing</a>
        <a href="<?= APP_URL ?>/admin/cms.php">CMS / Content</a>
        <p class="sidebar-title" style="margin-top:1.5rem;">Services</p>
        <?php foreach ($serviceLabels as $group => $meta): ?>
            <a href="#<?= $group ?>"><?= $meta['icon'] ?> <?= h($meta['label']) ?></a>
        <?php endforeach; ?>
    </aside>

    <div class="admin-main">

        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem; margin-bottom:1.75rem;">
            <div>
                <h1 style="font-size:1.5rem; font-weight:800;">Pricing</h1>
                <p style="color:var(--clr-muted); font-size:.9rem; margin-top:.25rem;">
                    Update service rates. All prices are ranges (min–max). Changes take effect immediately.
                </p>
            </div>
            <a href="<?= APP_URL ?>/quote.php" target="_blank" class="btn btn-primary btn-sm">
                👁 Preview Quote Page
            </a>
        </div>

        <?php if (isset($_GET['saved'])): ?>
            <div class="alert alert-success">✅ Pricing updated successfully.</div>
        <?php endif; ?>

        <?php foreach ($errors as $e): ?>
            <div class="alert alert-error"><?= $e ?></div>
        <?php endforeach; ?>

        <form method="POST">

        <?php foreach ($serviceLabels as $groupKey => $meta):
            $rows = $pricingGroups[$groupKey] ?? [];
            if (empty($rows)) continue;

            // Re-group by category
            $byCategory = [];
            foreach ($rows as $row) {
                // key pattern: price_{service}_{category}_{field}
                preg_match('/^price_[^_]+_([^_]+)_([^_]+(?:_[^_]+)?)$/', $row['key'], $m);
                $catKey = $m[1] ?? 'general';
                $field  = $m[2] ?? $row['key'];
                $byCategory[$catKey][] = array_merge($row, ['field' => $field]);
            }
        ?>
            <div class="pricing-service" id="<?= $groupKey ?>">
                <div class="pricing-service-header">
                    <h3><?= $meta['icon'] ?> <?= h($meta['label']) ?></h3>
                    <span class="note"><?= h($meta['note']) ?></span>
                </div>

                <?php foreach ($byCategory as $catKey => $fields): ?>
                    <?php
                    // Get the label from the PRICING constant
                    $serviceKey = str_replace('pricing_', '', $groupKey);
                    $catLabel   = PRICING[$serviceKey][$catKey]['label'] ?? ucfirst(str_replace('_', ' ', $catKey));
                    $hasNgn     = isset(PRICING[$serviceKey][$catKey]['ngn_min']);
                    ?>
                    <div class="pricing-category">
                        <div class="pricing-cat-title"><?= h($catLabel) ?></div>
                        <div class="pricing-fields">
                            <?php foreach ($fields as $f):
                                $isNgn  = str_contains($f['field'], 'ngn');
                                $isMin  = str_ends_with($f['field'], 'min');
                                $symbol = $isNgn ? '₦' : '$';
                                $colLabel = ($isNgn ? 'NGN ' : 'USD ') . ($isMin ? 'Minimum' : 'Maximum');
                            ?>
                            <div class="pricing-field">
                                <label><?= h($colLabel) ?></label>
                                <div class="currency-wrap">
                                    <span class="currency-prefix"><?= $symbol ?></span>
                                    <input type="number"
                                           name="pricing[<?= h($f['key']) ?>]"
                                           value="<?= h($f['current']) ?>"
                                           min="0"
                                           step="<?= $isNgn ? '1' : '0.01' ?>"
                                           placeholder="<?= h($f['default']) ?>">
                                </div>
                                <p class="default-hint">Default: <?= $symbol ?><?= h(number_format((float)$f['default'], $isNgn ? 0 : 2)) ?></p>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>

            <div style="position:sticky; bottom:0; background:var(--clr-bg); padding:1rem 0; border-top:1px solid var(--clr-border); display:flex; gap:1rem; align-items:center;">
                <button type="submit" class="btn btn-gold" style="font-size:1rem; padding:.8rem 2.5rem;">
                    💾 Save All Prices
                </button>
                <a href="<?= APP_URL ?>/quote.php" target="_blank"
                   class="btn btn-primary" style="background:transparent; border:2px solid var(--clr-primary); color:var(--clr-primary);">
                    Preview Quote Page →
                </a>
                <span style="font-size:.82rem; color:var(--clr-muted);">Changes are live immediately after saving.</span>
            </div>

        </form>
    </div>
</div>

</body>
</html>
