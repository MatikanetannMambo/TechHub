<?php
/**
 * Authentication and role-based access control guards.
 */

require_once __DIR__ . '/auth.php';

function require_login(?string $next = null): array
{
    $user = current_user();
    if ($user !== null) {
        if (!headers_sent()) {
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');
        }
        return $user;
    }

    $loginPath = 'index.php';
    if ($next !== null) {
        $safeNext = buyer_destination($next);
        if ($safeNext !== '') {
            $loginPath .= '?next=' . rawurlencode($safeNext);
        }
    }

    header('Location: ' . url($loginPath));
    exit;
}

function require_role(string ...$roles): array
{
    $user = require_login();
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        header('Content-Type: text/html; charset=UTF-8');
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>403 Forbidden</title></head>'
            . '<body style="font-family:Arial,Helvetica,sans-serif;background:#f5f3ef;color:#222;padding:40px;">'
            . '<div style="max-width:520px;margin:40px auto;background:#fff;padding:28px;border-radius:8px;box-shadow:0 1px 3px rgba(0,0,0,.08);">'
            . '<h1 style="font-size:22px;margin:0 0 10px;">Access denied</h1>'
            . '<p style="font-size:14px;color:#555;margin:0 0 18px;">You do not have permission to view this page.</p>'
            . '<a href="' . e(url(role_dashboard_path($user['role']))) . '" style="display:inline-block;background:#1f3d2b;color:#fff;padding:10px 16px;border-radius:4px;text-decoration:none;font-size:13px;font-weight:bold;">Return to your dashboard</a>'
            . '</div></body></html>';
        exit;
    }

    return $user;
}
