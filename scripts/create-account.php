<?php
/**
 * CLI-only account provisioning utility.
 *
 * Usage:
 *   php scripts/create-account.php --role=admin --name="TechHub Admin" --email="admin@techhub.local" --password-stdin
 *   php scripts/create-account.php --role=seller --name="TechnoHub Pro" --email="seller@techhub.local" --shop="TechnoHub Pro" --password-stdin
 *   (Also supports --password-file=path or --password="...", though --password-stdin avoids shell mangling of special characters.)
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This script can only be run from the command line.\n");
}

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';

$options = getopt('', ['role:', 'name:', 'email:', 'password::', 'password-stdin', 'password-file::', 'shop::']);

$role = (string) ($options['role'] ?? '');
$name = trim((string) ($options['name'] ?? ''));
$email = normalize_email((string) ($options['email'] ?? ''));
$password = '';
if (array_key_exists('password-stdin', $options)) {
    $rawStdin = stream_get_contents(STDIN);
    $password = $rawStdin !== false ? rtrim($rawStdin, "\r\n") : '';
} elseif (isset($options['password-file']) && is_string($options['password-file'])) {
    if (!is_file($options['password-file'])) {
        fwrite(STDERR, "Password file not found.\n");
        exit(1);
    }
    $rawFile = file_get_contents($options['password-file']);
    $password = $rawFile !== false ? rtrim($rawFile, "\r\n") : '';
} else {
    $password = (string) ($options['password'] ?? '');
}
$shopName = trim((string) ($options['shop'] ?? $name));

if (!in_array($role, ['buyer', 'seller', 'admin'], true)) {
    fwrite(STDERR, "Invalid --role. Allowed values: buyer, seller, admin.\n");
    exit(1);
}

if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Provide a valid --name and --email.\n");
    exit(1);
}

if (strlen($password) < 8) {
    fwrite(STDERR, "Provide a --password of at least 8 characters.\n");
    exit(1);
}

if ($role === 'seller' && $shopName === '') {
    fwrite(STDERR, "Provide a --shop name for seller accounts.\n");
    exit(1);
}

if (find_user_by_email($email) !== null) {
    fwrite(STDERR, "An account with email {$email} already exists.\n");
    exit(1);
}

$pdo = db();
$pdo->beginTransaction();

try {
    $stmt = $pdo->prepare(
        'INSERT INTO users (full_name, email, password_hash, role, status)
         VALUES (:full_name, :email, :password_hash, :role, :status)'
    );
    $stmt->execute([
        ':full_name' => $name,
        ':email' => $email,
        ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ':role' => $role,
        ':status' => 'active',
    ]);

    $userId = (int) $pdo->lastInsertId();

    if ($role === 'seller') {
        $sellerStmt = $pdo->prepare(
            'INSERT INTO seller_profiles (user_id, shop_name) VALUES (:user_id, :shop_name)'
        );
        $sellerStmt->execute([
            ':user_id' => $userId,
            ':shop_name' => $shopName,
        ]);
    }

    $pdo->commit();
    fwrite(STDOUT, "Created {$role} account #{$userId} ({$email}).\n");
} catch (Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, "Failed to create account: " . $e->getMessage() . "\n");
    exit(1);
}
