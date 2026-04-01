<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/settings.php';
require_once __DIR__ . '/includes/track.php';

$pageTitle = 'Get a Free Quote';
$errors    = [];
$success   = null;
$job       = null;

$preService = in_array($_GET['service'] ?? '', ['translation','interpretation','coaching','voiceover','equipment'])
              ? $_GET['service'] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $serviceType = input('service_type');
    $category    = input('category');
    $sourceLang  = input('source_language', 'en');
    $targetLang  = input('target_language', 'fr');
    $clientEmail = filter_input(INPUT_POST, 'client_email', FILTER_VALIDATE_EMAIL);
    $quantityRaw = input('quantity', '1');
    $notes       = input('notes');

    $validServices = array_keys(PRICING);
    if (!in_array($serviceType, $validServices, true)) {
        $errors[] = 'Please select a valid service type.';
    }

    // Validate category exists for this service
    $validCategories = array_keys(PRICING[$serviceType] ?? []);
    if (!in_array($category, $validCategories, true)) {
        $category = $validCategories[0] ?? 'general';
    }

    if (!$clientEmail) {
        $errors[] = 'Please enter a valid email address.';
    }

    $quantity = max(0.5, (float)$quantityRaw);

    // File upload (translation only)
    $uploadResult = null;
    $wordCount    = 0;

    if ($serviceType === 'translation') {
        if (empty($_FILES['document']['name'])) {
            $errors[] = 'Please upload your document for translation.';
        } else {
            $uploadResult = handleUpload($_FILES['document']);
            if (!$uploadResult['ok']) {
                $errors[] = $uploadResult['error'];
            } else {
                $absPath   = __DIR__ . '/' . $uploadResult['path'];
                $ext       = strtolower(pathinfo($absPath, PATHINFO_EXTENSION));
                $wordCount = countWords(extractText($absPath, $ext));
            }
        }
    }

    if (empty($errors)) {
        $quote     = calculatePrice($serviceType, $category, $wordCount, $quantity);
        $reference = generateReference();

        $jobId = createJob([
            'reference'         => $reference,
            'service_type'      => $serviceType,
            'category'          => $category,
            'source_language'   => $sourceLang,
            'target_language'   => $targetLang,
            'word_count'        => $quote['word_count'],
            'quantity'          => $quote['quantity'],
            'rate'              => $quote['rate_min'],
            'price'             => $quote['total_min'],
            'price_max'         => $quote['total_max'],
            'client_email'      => $clientEmail,
            'file_path'         => $uploadResult['path']      ?? null,
            'original_filename' => $uploadResult['original']  ?? null,
            'notes'             => $notes,
        ]);

        $job   = getJob((string)$jobId);
        $quote_saved = $quote; // keep for display
        if (!$job) $errors[] = 'Failed to save your request. Please try again.';
        else        $success = true;
    }
}

// Build a JS-safe pricing map for live range updates
$pricingJs = [];
foreach (PRICING as $svc => $cats) {
    foreach ($cats as $catKey => $entry) {
        $pricingJs[$svc][$catKey] = [
            'usd_min' => $entry['usd_min'],
            'usd_max' => $entry['usd_max'],
            'ngn_min' => $entry['ngn_min'] ?? 0,
            'ngn_max' => $entry['ngn_max'] ?? 0,
            'unit'    => $entry['unit'],
            'label'   => $entry['label'],
            'plus'    => !empty($entry['plus']),
        ];
    }
}

include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div class="container">
        <h1>Get a Free Quote</h1>
        <p>Select your service, fill in the details, and get an instant price range — no obligation.</p>
    </div>
</div>

<div class="container quote-layout">

    <!-- ── Form / Result ─────────────────────────────────────────────────── -->
    <div class="quote-main">

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <strong>Please fix the following:</strong>
                <ul style="margin:.5rem 0 0 1.2rem;">
                    <?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($success && $job && isset($quote_saved)): ?>
        <!-- ── Quote Result ───────────────────────────────────────────── -->
        <div class="alert alert-success">
            Your quote has been saved. Our team will review and confirm the final price shortly.
        </div>

        <div class="card result-card">
            <div class="result-header">
                <div>
                    <h2><?= h($quote_saved['label']) ?></h2>
                    <p class="ref-number">Reference: <strong><?= h($job['reference']) ?></strong></p>
                </div>
                <span class="badge badge-warning">Pending Confirmation</span>
            </div>

            <div class="result-grid">
                <div>
                    <p class="form-hint">SERVICE</p>
                    <p><strong><?= h(ucfirst($job['service_type'])) ?></strong></p>
                </div>
                <div>
                    <p class="form-hint">TYPE</p>
                    <p><strong><?= h($quote_saved['label']) ?></strong></p>
                </div>
                <?php if ($job['service_type'] === 'translation'): ?>
                <div>
                    <p class="form-hint">WORD COUNT</p>
                    <p><strong><?= $job['word_count'] > 0 ? number_format($job['word_count']) . ' words' : 'Awaiting manual count' ?></strong></p>
                </div>
                <?php endif; ?>
                <?php if (!in_array($job['service_type'], ['voiceover','equipment'])): ?>
                <div>
                    <p class="form-hint">LANGUAGES</p>
                    <p><strong>
                        <?= h(LANGUAGES[$job['source_language']] ?? $job['source_language']) ?>
                        → <?= h(LANGUAGES[$job['target_language']] ?? $job['target_language']) ?>
                    </strong></p>
                </div>
                <?php endif; ?>
                <div>
                    <p class="form-hint">RATE</p>
                    <p><strong><?= h(formatPriceRange($quote_saved['rate_min'], $quote_saved['rate_max'], $quote_saved['plus'])) ?>/<?= h($quote_saved['unit']) ?></strong></p>
                </div>
                <div style="grid-column: 1 / -1;">
                    <p class="form-hint">ESTIMATED PRICE RANGE</p>
                    <p class="quote-total"><?= h($quote_saved['range_label']) ?></p>
                    <p style="font-size:.85rem; color:var(--clr-muted); margin-top:.3rem;">
                        <?= h($quote_saved['breakdown']) ?>
                    </p>
                </div>
            </div>

            <div class="alert alert-info" style="margin-bottom:1.25rem;">
                💡 <strong>Next step:</strong> Our team will review your request and send you a confirmed invoice
                to <strong><?= h($job['client_email']) ?></strong> within a few hours.
                You can also track your job status below.
            </div>

            <div class="result-actions">
                <a href="<?= APP_URL ?>/dashboard.php?ref=<?= h($job['reference']) ?>" class="btn btn-primary">
                    Track This Job
                </a>
                <a href="tel:<?= CONTACT_PHONE ?>" class="btn btn-success">
                    📞 Call to Confirm Now
                </a>
                <a href="<?= APP_URL ?>/quote.php" class="btn btn-outline" style="border:2px solid var(--clr-border); color:var(--clr-text);">
                    New Quote
                </a>
            </div>

            <p class="ref-reminder">
                Save your reference: <strong><?= h($job['reference']) ?></strong> — use it to track your order at any time.
            </p>
        </div>

        <?php else: ?>
        <!-- ── Quote Form ─────────────────────────────────────────────── -->
        <div class="card">
            <form method="POST" enctype="multipart/form-data" id="quoteForm">

                <!-- Step 1: Service -->
                <div class="form-group">
                    <label>1. What service do you need? *</label>
                    <div class="service-tabs" id="serviceTabs">
                        <?php
                        $tabMeta = [
                            'translation'    => ['📄', 'Translation'],
                            'interpretation' => ['🎙️', 'Interpretation'],
                            'coaching'       => ['📚', 'Language Coaching'],
                            'voiceover'      => ['🎤', 'Voice Over'],
                            'equipment'      => ['🎛️', 'Equipment'],
                        ];
                        $selectedSvc = input('service_type') ?: $preService ?: 'translation';
                        ?>
                        <?php foreach ($tabMeta as $val => [$icon, $label]): ?>
                            <label class="service-tab <?= $selectedSvc === $val ? 'active' : '' ?>">
                                <input type="radio" name="service_type" value="<?= $val ?>"
                                       <?= $selectedSvc === $val ? 'checked' : '' ?>
                                       onchange="onServiceChange()">
                                <span class="tab-icon"><?= $icon ?></span>
                                <span><?= $label ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Step 2: Sub-type (dynamic per service) -->
                <div class="form-group">
                    <label for="category">2. Specify the type *</label>
                    <select name="category" id="category" onchange="updateLiveEstimate()">
                        <?php
                        // Render all options grouped; JS will show/hide per service
                        foreach (PRICING as $svc => $cats):
                            foreach ($cats as $catKey => $entry):
                        ?>
                            <option value="<?= h($catKey) ?>"
                                    data-service="<?= h($svc) ?>"
                                    <?= (input('category') === $catKey && input('service_type') === $svc) ? 'selected' : '' ?>>
                                <?= h($entry['label']) ?>
                            </option>
                        <?php endforeach; endforeach; ?>
                    </select>
                </div>

                <!-- Translation-specific -->
                <div id="f-translation">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="source_language">Translate From *</label>
                            <select name="source_language" id="source_language">
                                <?php foreach (LANGUAGES as $code => $name): ?>
                                    <option value="<?= h($code) ?>" <?= $code === 'en' ? 'selected' : '' ?>><?= h($name) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="target_language">Translate To *</label>
                            <select name="target_language" id="target_language">
                                <?php foreach (LANGUAGES as $code => $name): ?>
                                    <option value="<?= h($code) ?>" <?= $code === 'fr' ? 'selected' : '' ?>><?= h($name) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Upload Document *</label>
                        <div class="file-input-wrap" style="position:relative; overflow:hidden;">
                            <span class="file-icon">📁</span>
                            <p><strong>Click to choose a file</strong> or drag &amp; drop</p>
                            <p class="form-hint">PDF, DOCX, DOC, TXT — max 10 MB</p>
                            <input type="file" name="document" id="document"
                                   accept=".pdf,.docx,.doc,.txt"
                                   onchange="showFileName(this)"
                                   style="position:absolute;inset:0;opacity:0;cursor:pointer;width:100%;height:100%;">
                        </div>
                        <p id="fileName" style="margin-top:.4rem;font-size:.85rem;"></p>
                    </div>
                </div>

                <!-- Interpretation -->
                <div id="f-interpretation" style="display:none;">
                    <div class="form-row">
                        <div class="form-group">
                            <label>From Language</label>
                            <select name="source_language" id="sl_i">
                                <?php foreach (LANGUAGES as $code => $name): ?>
                                    <option value="<?= h($code) ?>" <?= $code === 'en' ? 'selected' : '' ?>><?= h($name) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>To Language</label>
                            <select name="target_language" id="tl_i">
                                <?php foreach (LANGUAGES as $code => $name): ?>
                                    <option value="<?= h($code) ?>" <?= $code === 'fr' ? 'selected' : '' ?>><?= h($name) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="qty_i">Number of Days *</label>
                        <input type="number" name="quantity" id="qty_i" min="0.5" step="0.5" value="1" oninput="updateLiveEstimate()">
                    </div>
                </div>

                <!-- Coaching -->
                <div id="f-coaching" style="display:none;">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Your Native Language</label>
                            <select name="source_language" id="sl_c">
                                <?php foreach (LANGUAGES as $code => $name): ?>
                                    <option value="<?= h($code) ?>" <?= $code === 'en' ? 'selected' : '' ?>><?= h($name) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Language to Learn</label>
                            <select name="target_language" id="tl_c">
                                <?php foreach (LANGUAGES as $code => $name): ?>
                                    <option value="<?= h($code) ?>" <?= $code === 'fr' ? 'selected' : '' ?>><?= h($name) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="qty_c">Number of Hours *</label>
                        <input type="number" name="quantity" id="qty_c" min="1" step="1" value="1" oninput="updateLiveEstimate()">
                    </div>
                </div>

                <!-- Voice Over -->
                <div id="f-voiceover" style="display:none;">
                    <div class="alert alert-info">
                        🎤 Voice over rates are per finished hour or per project. Our team will confirm the final
                        rate based on your script length and requirements.
                    </div>
                    <div class="form-group" id="vo-qty-wrap">
                        <label for="qty_v" id="qty_v_label">Quantity *</label>
                        <input type="number" name="quantity" id="qty_v" min="1" step="0.5" value="1" oninput="updateLiveEstimate()">
                        <p class="form-hint" id="qty_v_hint">Enter number of finished hours or leave as 1 for per-project services.</p>
                    </div>
                </div>

                <!-- Equipment -->
                <div id="f-equipment" style="display:none;">
                    <div class="alert alert-info">
                        🎛️ Full set: Interpretation Booths, DCN-IDESK, DCN-CCU2, ITN-TXOB 32-Channel Transmitter,
                        Radiators, Receivers &amp; Microphones.
                    </div>
                    <div class="form-group">
                        <label for="qty_e">Number of Rental Days *</label>
                        <input type="number" name="quantity" id="qty_e" min="1" step="1" value="1" oninput="updateLiveEstimate()">
                    </div>
                </div>

                <!-- Live estimate box -->
                <div class="live-estimate" id="liveEstimate" style="display:none;">
                    <div class="live-estimate-inner">
                        <span class="le-label">Estimated Range</span>
                        <span class="le-price" id="lePriceRange">—</span>
                        <span class="le-note" id="leNote"></span>
                    </div>
                </div>

                <hr style="margin:1.5rem 0;border-color:var(--clr-border);">

                <div class="form-group">
                    <label for="client_email">Your Email Address *</label>
                    <input type="email" name="client_email" id="client_email"
                           placeholder="you@example.com"
                           value="<?= h(input('client_email')) ?>" required>
                    <p class="form-hint">Quote confirmation and updates will be sent here.</p>
                </div>

                <div class="form-group">
                    <label for="notes">Additional Notes or Requirements</label>
                    <textarea name="notes" id="notes" rows="3"
                              placeholder="Deadline, subject matter, special requirements, questions…"><?= h(input('notes')) ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary" style="width:100%;font-size:1.05rem;padding:.9rem;">
                    Submit Quote Request →
                </button>
                <p style="text-align:center;font-size:.8rem;color:var(--clr-muted);margin-top:.75rem;">
                    Free · No obligation · Team responds within a few hours
                </p>

            </form>
        </div>
        <?php endif; ?>
    </div><!-- /quote-main -->

    <!-- ── Sidebar ────────────────────────────────────────────────────────── -->
    <aside class="quote-sidebar">

        <div class="card sidebar-card">
            <h3>Official Price List</h3>

            <p class="sidebar-section-title">📄 Translation (per word)</p>
            <?php foreach (PRICING['translation'] as $k => $r): ?>
            <div class="price-row">
                <span><?= h($r['label']) ?></span>
                <span><?= CURRENCY_SYMBOL ?><?= $r['usd_min'] ?>–<?= CURRENCY_SYMBOL ?><?= $r['usd_max'] ?></span>
            </div>
            <?php endforeach; ?>

            <p class="sidebar-section-title">🎙️ Interpretation (per day)</p>
            <?php foreach (PRICING['interpretation'] as $k => $r): ?>
            <div class="price-row">
                <span><?= h($r['label']) ?></span>
                <span><?= CURRENCY_SYMBOL ?><?= number_format($r['usd_min']) ?>–<?= CURRENCY_SYMBOL ?><?= number_format($r['usd_max']) ?></span>
            </div>
            <?php endforeach; ?>

            <p class="sidebar-section-title">📚 Language Coaching (per hour)</p>
            <?php foreach (PRICING['coaching'] as $k => $r): ?>
            <div class="price-row">
                <span><?= h($r['label']) ?></span>
                <span><?= CURRENCY_SYMBOL ?><?= $r['usd_min'] ?>–<?= CURRENCY_SYMBOL ?><?= $r['usd_max'] ?></span>
            </div>
            <?php endforeach; ?>

            <p class="sidebar-section-title">🎤 Voice Over</p>
            <?php foreach (PRICING['voiceover'] as $k => $r): ?>
            <div class="price-row">
                <span><?= h($r['label']) ?></span>
                <span><?= CURRENCY_SYMBOL ?><?= number_format($r['usd_min']) ?>–<?= CURRENCY_SYMBOL ?><?= number_format($r['usd_max']) ?><?= !empty($r['plus']) ? '+' : '' ?></span>
            </div>
            <?php endforeach; ?>

            <p class="sidebar-section-title">🎛️ Equipment Rental (per day)</p>
            <div class="price-row">
                <span>Full Interpretation Set</span>
                <span><?= CURRENCY_SYMBOL ?>900</span>
            </div>

            <p style="font-size:.75rem;color:var(--clr-muted);margin-top:1rem;line-height:1.5;">
                * NGN rates available on request. All prices subject to confirmation based on
                project complexity and deadline.
            </p>
        </div>

        <div class="card sidebar-card">
            <h3>Need Help Choosing?</h3>
            <p style="font-size:.875rem;color:var(--clr-muted);margin-bottom:1rem;">
                Not sure which option fits your project? Call us — we're happy to advise.
            </p>
            <a href="tel:<?= CONTACT_PHONE ?>" class="btn btn-success" style="width:100%;margin-bottom:.75rem;">
                📞 <?= h(CONTACT_PHONE) ?>
            </a>
            <a href="mailto:<?= CONTACT_EMAIL ?>" class="btn btn-primary" style="width:100%;background:transparent;border:2px solid var(--clr-primary);color:var(--clr-primary);">
                ✉ Email Us
            </a>
        </div>

        <div class="card sidebar-card trust-card">
            <div class="trust-item">✅ 10+ Years Experience</div>
            <div class="trust-item">✅ NGN &amp; USD Accepted</div>
            <div class="trust-item">✅ 100% Confidential</div>
            <div class="trust-item">✅ Fast Turnaround</div>
            <div class="trust-item">✅ Secure Payments</div>
        </div>

    </aside>

</div>

<script>
var PRICING_DATA = <?= json_encode($pricingJs, JSON_UNESCAPED_UNICODE) ?>;

function onServiceChange() {
    var svc = document.querySelector('input[name="service_type"]:checked')?.value || 'translation';

    // Update tab styles
    document.querySelectorAll('.service-tab').forEach(function(tab) {
        tab.classList.toggle('active', tab.querySelector('input').value === svc);
    });

    // Show/hide service-specific fields
    ['translation','interpretation','coaching','voiceover','equipment'].forEach(function(s) {
        var el = document.getElementById('f-' + s);
        if (el) el.style.display = (s === svc) ? '' : 'none';
    });

    // Rebuild category dropdown for this service
    var catSel = document.getElementById('category');
    var allOpts = catSel.querySelectorAll('option');
    var firstMatch = null;
    allOpts.forEach(function(opt) {
        var show = opt.dataset.service === svc;
        opt.style.display = show ? '' : 'none';
        if (show && !firstMatch) firstMatch = opt;
    });
    if (firstMatch) catSel.value = firstMatch.value;

    // Update voice over quantity label
    if (svc === 'voiceover') updateVoiceoverHint();

    // File required only for translation
    var docInput = document.getElementById('document');
    if (docInput) docInput.required = (svc === 'translation');

    updateLiveEstimate();
}

function updateVoiceoverHint() {
    var catSel = document.getElementById('category');
    var catKey = catSel.value;
    var entry  = (PRICING_DATA['voiceover'] || {})[catKey] || {};
    var label  = document.getElementById('qty_v_label');
    var hint   = document.getElementById('qty_v_hint');
    if (!label) return;
    if (entry.unit === 'hour') {
        label.textContent = 'Finished Hours *';
        hint.textContent  = 'Enter the estimated number of finished audio hours.';
    } else {
        label.textContent = 'Number of Projects *';
        hint.textContent  = 'Usually 1 per project. Increase for bulk orders.';
    }
}

function updateLiveEstimate() {
    var svc    = document.querySelector('input[name="service_type"]:checked')?.value;
    var catKey = document.getElementById('category')?.value;
    if (!svc || !catKey) return;

    var entry = (PRICING_DATA[svc] || {})[catKey];
    if (!entry) { document.getElementById('liveEstimate').style.display = 'none'; return; }

    var qty = 1;
    if (svc === 'interpretation') qty = parseFloat(document.getElementById('qty_i')?.value) || 1;
    else if (svc === 'coaching')  qty = parseFloat(document.getElementById('qty_c')?.value) || 1;
    else if (svc === 'voiceover') qty = parseFloat(document.getElementById('qty_v')?.value) || 1;
    else if (svc === 'equipment') qty = parseFloat(document.getElementById('qty_e')?.value) || 1;

    // Translation: can't estimate without word count — show per-word range only
    var minTotal, maxTotal;
    if (svc === 'translation') {
        document.getElementById('lePriceRange').textContent =
            '$' + entry.usd_min.toFixed(2) + ' – $' + entry.usd_max.toFixed(2) + ' per word';
        document.getElementById('leNote').textContent = 'Final price calculated after word count extraction.';
    } else {
        minTotal = (entry.unit === 'project' ? entry.usd_min : entry.usd_min * qty);
        maxTotal = (entry.unit === 'project' ? entry.usd_max : entry.usd_max * qty);
        var rangeStr = '$' + minTotal.toFixed(2) + ' – $' + maxTotal.toFixed(2) + (entry.plus ? '+' : '');
        document.getElementById('lePriceRange').textContent = rangeStr;
        var ngnStr = entry.ngn_min
            ? ' (₦' + (entry.ngn_min * (entry.unit === 'project' ? 1 : qty)).toLocaleString()
              + ' – ₦' + (entry.ngn_max * (entry.unit === 'project' ? 1 : qty)).toLocaleString() + ')'
            : '';
        document.getElementById('leNote').textContent = 'Estimated range' + ngnStr + '. Confirmed by our team.';
    }

    document.getElementById('liveEstimate').style.display = '';

    if (svc === 'voiceover') updateVoiceoverHint();
}

function showFileName(input) {
    var label = document.getElementById('fileName');
    if (input.files && input.files[0]) {
        label.textContent = '✔ ' + input.files[0].name;
        label.style.color = 'var(--clr-accent)';
    }
}

// Init on page load
onServiceChange();
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
