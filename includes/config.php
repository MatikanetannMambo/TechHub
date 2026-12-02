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

    if (preg_match('~\Abuyer/(place-bid|make-trade-offer)\.php\?id=([a-z0-9-]+)\z~', $destination, $matches)) {
        require_once __DIR__ . '/marketplace-data.php';
        $availableItems = $matches[1] === 'place-bid' ? $availableBids : $availableTrades;
        $availableIds = array_column($availableItems, 'id');
        if (in_array($matches[2], $availableIds, true)) {
            return $destination;
        }
    }

    return '';
}
?>