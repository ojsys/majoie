<?php
/**
 * CMS Settings helpers.
 * Provides setting(), getSettingsByGroup(), saveSetting(), and seedDefaultSettings().
 */

if (!function_exists('setting')) :

/**
 * Read a single setting value by key, with an in-request static cache.
 * Falls back to $default if the key is missing or empty.
 */
function setting(string $key, string $default = ''): string
{
    static $cache = [];
    static $loaded = false;

    // Load all settings into cache once per request
    if (!$loaded) {
        try {
            $rows = db()->query("SELECT key, value FROM settings")->fetchAll();
            foreach ($rows as $row) {
                $cache[$row['key']] = $row['value'];
            }
        } catch (Exception $e) {
            // Table may not exist yet during first boot
        }
        $loaded = true;
    }

    $val = $cache[$key] ?? '';
    return ($val !== '') ? $val : $default;
}

/** Return all settings rows for a given group, ordered by key. */
function getSettingsByGroup(string $group): array
{
    try {
        $stmt = db()->prepare("SELECT * FROM settings WHERE group_name = ? ORDER BY key");
        $stmt->execute([$group]);
        return $stmt->fetchAll();
    } catch (Exception $e) {
        return [];
    }
}

/** Return all settings rows as group_name => [rows] */
function getAllSettingsGrouped(): array
{
    try {
        $rows = db()->query("SELECT * FROM settings ORDER BY group_name, key")->fetchAll();
        $grouped = [];
        foreach ($rows as $row) {
            $grouped[$row['group_name']][] = $row;
        }
        return $grouped;
    } catch (Exception $e) {
        return [];
    }
}

/** Upsert a single setting value. Works on both SQLite and MySQL. */
function saveSetting(string $key, string $value): void
{
    if (DB_DRIVER === 'sqlite') {
        $sql = "INSERT INTO settings(key, value) VALUES(:key, :value)
                ON CONFLICT(key) DO UPDATE SET value = excluded.value";
    } else {
        $sql = "INSERT INTO settings(key, value) VALUES(:key, :value)
                ON DUPLICATE KEY UPDATE value = VALUES(value)";
    }
    db()->prepare($sql)->execute([':key' => $key, ':value' => $value]);
}

/** Insert default settings rows on first DB creation (skips existing keys). */
function seedDefaultSettings(PDO $pdo): void
{
    $sql  = "INSERT OR IGNORE INTO settings(key, value, label, group_name, type) VALUES(?,?,?,?,?)";
    $stmt = $pdo->prepare($sql);

    foreach (defaultSettings() as $row) {
        $stmt->execute($row);
    }

    seedDefaultPricing($pdo);
}

/** Seed pricing rows from the PRICING constant (skips existing keys). */
function seedDefaultPricing(PDO $pdo): void
{
    $sql  = "INSERT OR IGNORE INTO settings(key, value, label, group_name, type) VALUES(?,?,?,?,?)";
    $stmt = $pdo->prepare($sql);

    foreach (defaultPricingSettings() as $row) {
        $stmt->execute($row);
    }
}

/** Returns flat settings rows for every price field in the PRICING constant. */
function defaultPricingSettings(): array
{
    $rows = [];
    foreach (PRICING as $service => $categories) {
        $group = 'pricing_' . $service;
        foreach ($categories as $cat => $entry) {
            $label = $entry['label'] ?? ucfirst("$service / $cat");
            $unit  = $entry['unit']  ?? 'project';
            $pfx   = "price_{$service}_{$cat}";
            $hasNgn = isset($entry['ngn_min']);

            $rows[] = ["{$pfx}_usd_min", (string)$entry['usd_min'], "{$label} — USD min (/{$unit})", $group, 'number'];
            $rows[] = ["{$pfx}_usd_max", (string)$entry['usd_max'], "{$label} — USD max (/{$unit})", $group, 'number'];
            if ($hasNgn) {
                $rows[] = ["{$pfx}_ngn_min", (string)$entry['ngn_min'], "{$label} — NGN min (/{$unit})", $group, 'number'];
                $rows[] = ["{$pfx}_ngn_max", (string)$entry['ngn_max'], "{$label} — NGN max (/{$unit})", $group, 'number'];
            }
        }
    }
    return $rows;
}

/**
 * The canonical list of all editable content keys.
 * Each entry: [key, value, label, group_name, type]
 * type: 'text' | 'textarea'
 */
function defaultSettings(): array
{
    return [
        // ── Hero ──────────────────────────────────────────────────────────────
        ['hero_badge',        '⭐⭐⭐⭐⭐  5-Star Rated · 10+ Years of Experience',    'Hero Badge Text',        'hero', 'text'],
        ['hero_title',        "Expert Interpretation, Translation\n& Language Coaching", 'Hero Main Heading',  'hero', 'textarea'],
        ['hero_subtitle',     'Accurate, fast, and confidential language services in over 10 languages. Trusted by businesses, institutions, and individuals across Nigeria and beyond.', 'Hero Subtitle', 'hero', 'textarea'],
        ['hero_cta_primary',  'Get a Free Quote',                                         'Primary CTA Label',  'hero', 'text'],
        ['hero_cta_secondary','Call Us',                                                  'Secondary CTA Label','hero', 'text'],

        // ── About ─────────────────────────────────────────────────────────────
        ['about_eyebrow', 'About MultiLingual Majoie',                              'Section Eyebrow',    'about', 'text'],
        ['about_title',   'Unmatched Language Solutions, Built on Trust',            'Section Heading',    'about', 'textarea'],
        ['about_body_1',  'With over a decade of experience in the language industry, MultiLingual Majoie specialises in providing accurate and reliable translation and interpretation services. Our team of expert linguists ensures your content is understood worldwide — maintaining the highest standards of confidentiality and precision.', 'Body Paragraph 1', 'about', 'textarea'],
        ['about_body_2',  'Founded with a vision to bridge language barriers and enhance global communication, we recognise the rising demand for comprehensive language solutions and deliver them through cutting-edge technology and expert partnerships.', 'Body Paragraph 2', 'about', 'textarea'],

        // ── Stats / Social Proof ──────────────────────────────────────────────
        ['stat_experience', '10+', 'Years of Experience',   'stats', 'text'],
        ['stat_languages',  '10+', 'Languages Covered',     'stats', 'text'],
        ['stat_clients',    '500+','Satisfied Clients',      'stats', 'text'],
        ['stat_rating',     '5★',  'Client Rating',          'stats', 'text'],

        // ── CTA Banner ────────────────────────────────────────────────────────
        ['cta_title',    'Start Your Translation or Interpretation Today',                    'CTA Heading',  'cta', 'text'],
        ['cta_subtitle', 'Get a free, no-obligation quote in minutes. Our team is ready to help.', 'CTA Subtitle', 'cta', 'textarea'],

        // ── Testimonials ──────────────────────────────────────────────────────
        ['testimonial_1_text',     '"Incredible accuracy and fast turnaround! MultiLingual Majoie exceeded our expectations at every step. We\'ll definitely use them again."', 'Testimonial 1 — Quote', 'testimonials', 'textarea'],
        ['testimonial_1_author',   'Michael Johnson',    'Testimonial 1 — Name',    'testimonials', 'text'],
        ['testimonial_1_role',     'Business Client',    'Testimonial 1 — Role',    'testimonials', 'text'],
        ['testimonial_1_initials', 'MJ',                 'Testimonial 1 — Initials','testimonials', 'text'],

        ['testimonial_2_text',     '"Professional and confidential service from start to finish. Highly recommend MultiLingual Majoie for all your business translation needs."', 'Testimonial 2 — Quote', 'testimonials', 'textarea'],
        ['testimonial_2_author',   'Emily White',        'Testimonial 2 — Name',    'testimonials', 'text'],
        ['testimonial_2_role',     'Corporate Client',   'Testimonial 2 — Role',    'testimonials', 'text'],
        ['testimonial_2_initials', 'EW',                 'Testimonial 2 — Initials','testimonials', 'text'],

        ['testimonial_3_text',     '"The language coaching programme transformed my French completely. Structured, patient, and genuinely effective. Worth every naira."', 'Testimonial 3 — Quote', 'testimonials', 'textarea'],
        ['testimonial_3_author',   'Adaeze Okonkwo',     'Testimonial 3 — Name',    'testimonials', 'text'],
        ['testimonial_3_role',     'Language Coaching Student', 'Testimonial 3 — Role', 'testimonials', 'text'],
        ['testimonial_3_initials', 'AO',                 'Testimonial 3 — Initials','testimonials', 'text'],

        // ── Branding ──────────────────────────────────────────────────────────
        ['site_logo_path',    '', 'Logo Image (uploaded)',   'branding', 'image'],
        ['site_favicon_path', '', 'Favicon (uploaded)',      'branding', 'image'],

        // ── Hero Slides ───────────────────────────────────────────────────────
        ['hero_slide_1', '', 'Hero Slide 1 Image (uploaded)', 'hero_slides', 'image'],
        ['hero_slide_2', '', 'Hero Slide 2 Image (uploaded)', 'hero_slides', 'image'],
        ['hero_slide_3', '', 'Hero Slide 3 Image (uploaded)', 'hero_slides', 'image'],

        // ── Contact ───────────────────────────────────────────────────────────
        ['contact_phone',   CONTACT_PHONE,   'Phone Number', 'contact', 'text'],
        ['contact_email',   CONTACT_EMAIL,   'Email Address','contact', 'text'],
        ['contact_address', CONTACT_ADDRESS, 'Office Address','contact','text'],

        // ── Section Headings ─────────────────────────────────────────────────
        ['section_how_title',      'How It Works',                                    'How It Works — Heading',    'sections', 'text'],
        ['section_how_sub',        'From submission to delivery in four simple steps','How It Works — Subheading', 'sections', 'text'],
        ['section_services_title', 'Our Dynamic Service Range',                       'Services — Heading',        'sections', 'text'],
        ['section_services_sub',   'Professional language solutions tailored to your every need', 'Services — Subheading', 'sections', 'text'],
        ['section_about_usp',      'Unmatched Language Solutions',                    'About USPs — Heading',      'sections', 'text'],
        ['section_testimonials_title','Happy Clients Speak',                          'Testimonials — Heading',    'sections', 'text'],
        ['section_testimonials_sub',  'What our clients say about working with us',   'Testimonials — Subheading', 'sections', 'text'],
        ['section_languages_title',   'Languages We Work With',                       'Languages — Heading',       'sections', 'text'],
        ['section_languages_sub',     'Covering 10+ languages and growing',           'Languages — Subheading',    'sections', 'text'],

        // ── How It Works — Steps ──────────────────────────────────────────────
        ['step_1_title', 'Upload',                             'Step 1 — Title', 'steps', 'text'],
        ['step_1_desc',  'Submit your document (PDF, DOCX, TXT)', 'Step 1 — Description', 'steps', 'text'],
        ['step_2_title', 'Quote',                              'Step 2 — Title', 'steps', 'text'],
        ['step_2_desc',  'Receive an instant price breakdown', 'Step 2 — Description', 'steps', 'text'],
        ['step_3_title', 'Pay',                                'Step 3 — Title', 'steps', 'text'],
        ['step_3_desc',  'Secure online payment via Paystack', 'Step 3 — Description', 'steps', 'text'],
        ['step_4_title', 'Receive',                            'Step 4 — Title', 'steps', 'text'],
        ['step_4_desc',  'Download your completed work',       'Step 4 — Description', 'steps', 'text'],

        // ── Core Values (About section) ──────────────────────────────────────
        ['value_1_icon',  '🏆',              'Value 1 — Icon',  'values', 'text'],
        ['value_1_title', 'Quality',         'Value 1 — Title', 'values', 'text'],
        ['value_1_text',  'Excellence in every document, session, and interaction.', 'Value 1 — Description', 'values', 'textarea'],

        ['value_2_icon',  '🌍',              'Value 2 — Icon',  'values', 'text'],
        ['value_2_title', 'Diversity',       'Value 2 — Title', 'values', 'text'],
        ['value_2_text',  'Embracing languages and cultures to foster global understanding.', 'Value 2 — Description', 'values', 'textarea'],

        ['value_3_icon',  '🤝',              'Value 3 — Icon',  'values', 'text'],
        ['value_3_title', 'Customer-Centric','Value 3 — Title', 'values', 'text'],
        ['value_3_text',  'Personalised solutions designed around your specific needs.', 'Value 3 — Description', 'values', 'textarea'],

        // ── USP Cards (About section) ────────────────────────────────────────
        ['usp_1_icon',  '🎯',                'USP 1 — Icon',  'usp', 'text'],
        ['usp_1_title', 'Tailored Translations', 'USP 1 — Title', 'usp', 'text'],
        ['usp_1_text',  'Customised solutions to meet your individual language and communication goals.', 'USP 1 — Description', 'usp', 'textarea'],

        ['usp_2_icon',  '⚡',                'USP 2 — Icon',  'usp', 'text'],
        ['usp_2_title', 'Cutting-Edge Technology', 'USP 2 — Title', 'usp', 'text'],
        ['usp_2_text',  'Advanced technology integration for seamless, efficient communication experiences.', 'USP 2 — Description', 'usp', 'textarea'],

        ['usp_3_icon',  '🌐',                'USP 3 — Icon',  'usp', 'text'],
        ['usp_3_title', 'Global Expert Network', 'USP 3 — Title', 'usp', 'text'],
        ['usp_3_text',  'Partnering with language experts worldwide for unparalleled linguistic support.', 'USP 3 — Description', 'usp', 'textarea'],

        ['usp_4_icon',  '🔒',                'USP 4 — Icon',  'usp', 'text'],
        ['usp_4_title', '100% Confidential', 'USP 4 — Title', 'usp', 'text'],
        ['usp_4_text',  'Your documents and conversations are handled with the strictest confidentiality.', 'USP 4 — Description', 'usp', 'textarea'],
    ];
}

endif;
