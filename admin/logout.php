<?php
require_once dirname(__DIR__) . '/config.php';
require_once __DIR__ . '/auth.php';

adminLogout();
header('Location: ' . APP_URL . '/admin/login.php');
exit;
