<?php
/**
 * Shared backend bootstrap for future database-backed pages.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/functions.php';

if (PHP_SAPI !== 'cli') {
    if (!headers_sent()) {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
    }

    set_exception_handler(static function (Throwable $exception): void {
        error_log('[TechHub Uncaught] ' . $exception->getMessage() . ' in ' . $exception->getFile() . ':' . $exception->getLine());
        $accept = (string) ($_SERVER['HTTP_ACCEPT'] ?? '');
        $requestedWith = (string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '');
        $wantsJson = stripos($accept, 'application/json') !== false || strcasecmp($requestedWith, 'XMLHttpRequest') === 0;

        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: ' . ($wantsJson ? 'application/json' : 'text/html') . '; charset=UTF-8');
        }

        if ($wantsJson) {
            echo json_encode(['ok' => false, 'error' => 'TechHub is temporarily unable to process your request.']);
            exit;
        }

        echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>TechHub - Service Unavailable</title></head>'
            . '<body style="font-family:Arial,Helvetica,sans-serif;background:#f5f3ef;color:#222;padding:40px;">'
            . '<div style="max-width:520px;margin:40px auto;background:#fff;padding:28px;border-radius:8px;box-shadow:0 1px 3px rgba(0,0,0,.08);">'
            . '<h1 style="font-size:22px;margin:0 0 10px;color:#1f3d2b;">Something went wrong</h1>'
            . '<p style="font-size:14px;color:#555;margin:0 0 18px;line-height:1.5;">TechHub is temporarily unable to process your request. Please try again in a moment.</p>'
            . '<a href="' . e(url('public/home.php')) . '" style="display:inline-block;background:#1f3d2b;color:#fff;padding:10px 16px;border-radius:4px;text-decoration:none;font-size:13px;font-weight:bold;">Return to Home</a>'
            . '</div></body></html>';
        exit;
    });
}

ensure_session_started();
