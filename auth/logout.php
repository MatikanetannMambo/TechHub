<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';

if (!is_post()) {
    header('Allow: POST');
    redirect('index.php');
}

if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('Invalid security token.');
}

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
if (($_POST['logout_scope'] ?? '') === 'all') {
    logout_all_accounts();
} else {
    logout_user(true);
}
redirect('index.php?logged_out=1');
