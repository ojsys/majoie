<?php
/**
 * Lightweight page-view tracker.
 * Include at the top of any public-facing page.
 * Silently fails so a DB hiccup never breaks the page.
 */

if (!function_exists('recordPageView')) :

function recordPageView(): void
{
    try {
        $page     = '/' . ltrim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
        $referrer = substr($_SERVER['HTTP_REFERER'] ?? '', 0, 255);
        // Hash IP — never store raw addresses
        $ipHash   = hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . APP_NAME);

        db()->prepare(
            "INSERT INTO page_views (page, referrer, ip_hash) VALUES (?, ?, ?)"
        )->execute([$page, $referrer, $ipHash]);
    } catch (Throwable $e) {
        // Swallow silently
    }
}

endif;

recordPageView();
