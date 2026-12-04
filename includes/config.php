<?php
$scriptDirectory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
$baseDirectory = preg_replace('~/(public|buyer|seller|admin|auth)$~', '', $scriptDirectory);
define('BASE_URL', rtrim($baseDirectory, '/') . '/');

function url($path) {
    $assetPath = __DIR__ . '/' . basename($path);
    if (in_array($path, ['includes/buyer-header.css', 'includes/admin-layout.css', 'includes/seller-layout.css', 'includes/site-typography.css', 'includes/cart.js'], true) && is_file($assetPath)) {
        return BASE_URL . $path . '?v=' . filemtime($assetPath);
    }

    return BASE_URL . $path;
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