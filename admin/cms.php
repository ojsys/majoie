<?php
require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/settings.php';
require_once __DIR__ . '/auth.php';
requireAdmin();

$saved  = false;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fields = $_POST['settings'] ?? [];
    if (is_array($fields)) {
        foreach ($fields as $key => $value) {
            // Whitelist: only allow keys that exist in defaultSettings()
            $validKeys = array_column(defaultSettings(), 0);
            if (in_array($key, $validKeys, true)) {
                saveSetting($key, trim($value));
            }
        }
        $saved = true;
    }
}

$grouped = getAllSettingsGrouped();

// Group display metadata
$groupMeta = [
    'branding'     => ['icon' => '🎨', 'label' => 'Branding — Logo & Favicon'],
    'hero_slides'  => ['icon' => '🖼️', 'label' => 'Hero Background Slides'],
    'hero'         => ['icon' => '🦸', 'label' => 'Hero Section'],
    'stats'        => ['icon' => '📊', 'label' => 'Stats / Social Proof'],
    'about'        => ['icon' => 'ℹ️',  'label' => 'About Section'],
    'cta'          => ['icon' => '📣', 'label' => 'Call-to-Action Banner'],
    'testimonials' => ['icon' => '💬', 'label' => 'Testimonials'],
    'contact'      => ['icon' => '📞', 'label' => 'Contact Information'],
    'sections'     => ['icon' => '📋', 'label' => 'Section Headings'],
    'steps'        => ['icon' => '🔢', 'label' => 'How It Works — Steps'],
    'values'       => ['icon' => '🏅', 'label' => 'Core Values'],
    'usp'          => ['icon' => '✨', 'label' => 'USP Cards'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CMS / Content — <?= h(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body>

<header class="site-header">
    <div class="container header-inner">
        <a class="logo" href="<?= APP_URL ?>/admin/">
            <span class="logo-icon">M</span><?= h(APP_NAME) ?> Admin
        </a>
        <nav class="site-nav">
            <a href="<?= APP_URL ?>" target="_blank">← View Site</a>
            <a href="<?= APP_URL ?>/admin/logout.php">Logout</a>
        </nav>
    </div>
</header>

<div class="admin-layout">
    <aside class="admin-sidebar">
        <p class="sidebar-title">Navigation</p>
        <a href="<?= APP_URL ?>/admin/analytics.php">Analytics</a>
        <a href="<?= APP_URL ?>/admin/jobs.php">Jobs</a>
        <a href="<?= APP_URL ?>/admin/pricing.php">Pricing</a>
        <a href="<?= APP_URL ?>/admin/cms.php" class="active">CMS / Content</a>
        <p class="sidebar-title" style="margin-top:1.5rem;">Jump to Section</p>
        <?php foreach ($groupMeta as $key => $meta): ?>
            <a href="#group-<?= $key ?>"><?= $meta['icon'] ?> <?= h($meta['label']) ?></a>
        <?php endforeach; ?>
    </aside>

    <div class="admin-main">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem; margin-bottom:1.75rem;">
            <div>
                <h1 style="font-size:1.5rem; font-weight:800;">CMS — Website Content</h1>
                <p style="color:var(--clr-muted); font-size:.9rem; margin-top:.25rem;">
                    Edit the text that appears on your website. Changes take effect immediately after saving.
                </p>
            </div>
            <a href="<?= APP_URL ?>" target="_blank" class="btn btn-primary btn-sm">
                👁 Preview Site
            </a>
        </div>

        <?php if ($saved): ?>
            <div class="alert alert-success">✅ Content saved successfully. <a href="<?= APP_URL ?>" target="_blank">View the site →</a></div>
        <?php endif; ?>

        <form method="POST">

            <?php foreach ($groupMeta as $groupKey => $meta): ?>
                <?php $rows = $grouped[$groupKey] ?? []; ?>
                <?php if (empty($rows)) continue; ?>

                <div class="cms-group" id="group-<?= $groupKey ?>">
                    <div class="cms-group-header">
                        <span class="group-icon"><?= $meta['icon'] ?></span>
                        <?= h($meta['label']) ?>
                    </div>

                    <?php foreach ($rows as $row): ?>
                        <div class="cms-field">
                            <label for="cms_<?= h($row['key']) ?>"><?= h($row['label']) ?></label>
                            <?php if ($row['type'] === 'image'): ?>
                                <div class="cms-image-field" id="wrap_<?= h($row['key']) ?>">
                                    <?php if ($row['value']): ?>
                                        <div class="cms-img-preview" style="margin-bottom:.6rem;">
                                            <img src="<?= h($row['value']) ?>" alt="current"
                                                 style="max-height:80px; max-width:200px; border-radius:6px; border:1px solid var(--clr-border);">
                                        </div>
                                    <?php endif; ?>
                                    <div style="display:flex; align-items:center; gap:.75rem; flex-wrap:wrap;">
                                        <label class="btn btn-sm btn-primary" style="cursor:pointer; font-size:.8rem; margin:0;">
                                            📁 Choose Image
                                            <input type="file" accept="image/*"
                                                   data-key="<?= h($row['key']) ?>"
                                                   class="cms-image-input"
                                                   style="display:none;">
                                        </label>
                                        <span class="cms-upload-status" id="status_<?= h($row['key']) ?>"
                                              style="font-size:.8rem; color:var(--clr-muted);">
                                            <?= $row['value'] ? 'Image set' : 'No image uploaded' ?>
                                        </span>
                                    </div>
                                </div>
                            <?php elseif ($row['type'] === 'textarea'): ?>
                                <textarea
                                    id="cms_<?= h($row['key']) ?>"
                                    name="settings[<?= h($row['key']) ?>]"
                                    rows="<?= substr_count($row['value'], "\n") + 3 ?>"
                                ><?= h($row['value']) ?></textarea>
                            <?php else: ?>
                                <input
                                    type="text"
                                    id="cms_<?= h($row['key']) ?>"
                                    name="settings[<?= h($row['key']) ?>]"
                                    value="<?= h($row['value']) ?>"
                                >
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>

            <?php endforeach; ?>

            <div style="position:sticky; bottom:0; background:var(--clr-bg); padding:1rem 0; border-top:1px solid var(--clr-border); display:flex; gap:1rem; align-items:center;">
                <button type="submit" class="btn btn-gold" style="font-size:1rem; padding:.8rem 2.5rem;">
                    💾 Save All Changes
                </button>
                <a href="<?= APP_URL ?>" target="_blank" class="btn btn-primary" style="background:transparent; border:2px solid var(--clr-primary); color:var(--clr-primary);">
                    Preview Site →
                </a>
                <span style="font-size:.82rem; color:var(--clr-muted);">Changes are live immediately after saving.</span>
            </div>

        </form>
    </div>
</div>

<script>
document.querySelectorAll('.cms-image-input').forEach(function(input) {
    input.addEventListener('change', function() {
        var key    = this.dataset.key;
        var status = document.getElementById('status_' + key);
        var wrap   = document.getElementById('wrap_' + key);
        var file   = this.files[0];
        if (!file) return;

        status.textContent = 'Uploading…';
        status.style.color = 'var(--clr-muted)';

        var fd = new FormData();
        fd.append('type', key === 'site_logo_path' ? 'logo' :
                          key === 'site_favicon_path' ? 'favicon' : key);
        fd.append('file', file);

        fetch('<?= APP_URL ?>/api/upload_media.php', { method: 'POST', body: fd })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.success) {
                    status.textContent = 'Uploaded!';
                    status.style.color = '#15803d';
                    // Update preview
                    var preview = wrap.querySelector('.cms-img-preview');
                    if (!preview) {
                        preview = document.createElement('div');
                        preview.className = 'cms-img-preview';
                        preview.style.marginBottom = '.6rem';
                        wrap.insertBefore(preview, wrap.firstChild);
                    }
                    preview.innerHTML = '<img src="' + data.url + '" alt="uploaded" style="max-height:80px;max-width:200px;border-radius:6px;border:1px solid var(--clr-border);">';
                } else {
                    status.textContent = 'Error: ' + (data.error || 'Upload failed');
                    status.style.color = '#c0392b';
                }
            })
            .catch(function() {
                status.textContent = 'Network error — try again.';
                status.style.color = '#c0392b';
            });
    });
});
</script>
</body>
</html>
