<?php
$scriptDirectory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
$baseDirectory = preg_replace('~/(public|buyer|seller|admin|auth)$~', '', $scriptDirectory);
define('BASE_URL', rtrim($baseDirectory, '/') . '/');

function is_valid_tab_id($value): bool
{
    return is_string($value) && preg_match('/\A[a-f0-9]{16,64}\z/', $value) === 1;
}

function current_tab_id(?string $override = null): string
{
    static $resolved = null;
    if ($override !== null) {
        $resolved = is_valid_tab_id($override) ? $override : '';
        return $resolved;
    }

    if ($resolved !== null) {
        return $resolved;
    }

    $candidate = $_POST['_tab'] ?? $_GET['_tab'] ?? '';
    $resolved = is_valid_tab_id($candidate) ? $candidate : '';
    return $resolved;
}

function append_tab_to_url(string $resolvedUrl, string $tabId): string
{
    if ($tabId === '') {
        return $resolvedUrl;
    }

    $pathOnly = (string) (parse_url($resolvedUrl, PHP_URL_PATH) ?? '');
    $ext = strtolower(pathinfo($pathOnly, PATHINFO_EXTENSION));
    if ($ext !== '' && $ext !== 'php') {
        return $resolvedUrl;
    }

    if (preg_match('/([?&])_tab=/', $resolvedUrl) === 1) {
        return $resolvedUrl;
    }

    $fragment = '';
    $hashPos = strpos($resolvedUrl, '#');
    if ($hashPos !== false) {
        $fragment = substr($resolvedUrl, $hashPos);
        $resolvedUrl = substr($resolvedUrl, 0, $hashPos);
    }

    $separator = strpos($resolvedUrl, '?') !== false ? '&' : '?';
    return $resolvedUrl . $separator . '_tab=' . rawurlencode($tabId) . $fragment;
}

function url($path) {
    $assetPath = __DIR__ . '/' . basename($path);
    if (in_array($path, ['includes/buyer-header.css', 'includes/admin-layout.css', 'includes/seller-layout.css', 'includes/site-typography.css', 'includes/interaction.css', 'includes/interaction.js', 'includes/cart.js'], true) && is_file($assetPath)) {
        return BASE_URL . $path . '?v=' . filemtime($assetPath);
    }

    return append_tab_to_url(BASE_URL . $path, current_tab_id());
}

function buyer_destination($destination) {
    if (!is_string($destination)) {
        return '';
    }

    $allowedDestinations = [
        'buyer/home.php',
        'buyer/cart.php',
        'buyer/manage-bidding.php',
        'buyer/manage-trading.php',
    ];
    if (in_array($destination, $allowedDestinations, true)) {
        return $destination;
    }

    if (preg_match('~\Abuyer/(place-bid|make-trade-offer)\.php\?id=(\d+)\z~', $destination, $matches)) {
        $entityId = (int) $matches[2];
        if ($entityId <= 0 || !function_exists('db')) {
            return '';
        }

        try {
            if ($matches[1] === 'place-bid') {
                $stmt = db()->prepare("SELECT 1 FROM auctions WHERE id = :id AND status = 'active' AND ends_at > NOW() LIMIT 1");
            } else {
                $stmt = db()->prepare("SELECT 1 FROM trade_listings WHERE id = :id AND status = 'open' LIMIT 1");
            }
            $stmt->execute([':id' => $entityId]);
            if ($stmt->fetchColumn()) {
                return $destination;
            }
        } catch (Throwable $e) {
            error_log('[TechHub Destination] ' . $e->getMessage());
        }
    }

    return '';
}
require_once __DIR__ . '/functions.php';
?>