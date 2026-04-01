<?php
require_once __DIR__ . '/auth.php';
requireAdmin();
header('Location: ' . APP_URL . '/admin/analytics.php');
exit;
