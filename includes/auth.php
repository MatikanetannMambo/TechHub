<?php
/**
 * Authentication and session identity service.
 */

function normalize_email(string $email): string
{
    return strtolower(trim($email));
}

function find_user_by_email(string $email): ?array
{
    $stmt = db()->prepare(
        'SELECT id, full_name, email, password_hash, role, status, phone, address, last_login_at
         FROM users
         WHERE email = :email
         LIMIT 1'
    );
    $stmt->execute([':email' => normalize_email($email)]);
    $user = $stmt->fetch();

    return $user ?: null;
}

function find_user_by_id(int $id): ?array
{
    $stmt = db()->prepare(
        'SELECT id, full_name, email, role, status, phone, address, last_login_at
         FROM users
         WHERE id = :id
         LIMIT 1'
    );
    $stmt->execute([':id' => $id]);
    $user = $stmt->fetch();

    return $user ?: null;
}

function current_user(): ?array
{
    static $cached = false;
    static $cachedUser = null;

    if ($cached) {
        return $cachedUser;
    }

    ensure_session_started();
    $userId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;
    if ($userId <= 0) {
        $cached = true;
        $cachedUser = null;
        return null;
    }

    $user = find_user_by_id($userId);
    if (!$user || $user['status'] !== 'active') {
        clear_auth_session();
        $cached = true;
        $cachedUser = null;
        return null;
    }

    $_SESSION['user_role'] = $user['role'];
    $_SESSION['user_name'] = $user['full_name'];
    $cached = true;
    $cachedUser = $user;
    return $user;
}

function clear_auth_session(): void
{
    ensure_session_started();
    unset($_SESSION['user_id'], $_SESSION['user_role'], $_SESSION['user_name']);
}

function login_user(array $user): void
{
    ensure_session_started();
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['user_role'] = (string) $user['role'];
    $_SESSION['user_name'] = (string) $user['full_name'];
    $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));

    $stmt = db()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id');
    $stmt->execute([':id' => (int) $user['id']]);
}

function logout_user(): void
{
    ensure_session_started();
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'] ?? '/',
            $params['domain'] ?? '',
            (bool) ($params['secure'] ?? false),
            (bool) ($params['httponly'] ?? true)
        );
    }

    session_destroy();
}

function role_dashboard_path(string $role, string $buyerNext = ''): string
{
    if ($role === 'admin') {
        return 'admin/dashboard.php';
    }
    if ($role === 'seller') {
        return 'seller/dashboard.php';
    }
    return $buyerNext !== '' ? $buyerNext : 'buyer/home.php';
}

function attempt_login(string $email, string $password): array
{
    ensure_session_started();

    $now = time();
    $windowSeconds = 900; // 15 minutes
    $maxAttempts = 5;
    $attempts = $_SESSION['_login_attempts'] ?? [];
    $attempts = array_values(array_filter($attempts, static fn($ts) => is_int($ts) && ($now - $ts) < $windowSeconds));

    if (count($attempts) >= $maxAttempts) {
        $_SESSION['_login_attempts'] = $attempts;
        return ['ok' => false, 'error' => 'Too many sign-in attempts. Please wait a few minutes and try again.', 'user' => null];
    }

    $normalizedEmail = normalize_email($email);
    if ($normalizedEmail === '' || $password === '') {
        return ['ok' => false, 'error' => 'Invalid email or password.', 'user' => null];
    }

    $user = find_user_by_email($normalizedEmail);
    if (!$user || !password_verify($password, (string) $user['password_hash'])) {
        $attempts[] = $now;
        $_SESSION['_login_attempts'] = $attempts;
        return ['ok' => false, 'error' => 'Invalid email or password.', 'user' => null];
    }

    if ($user['status'] !== 'active') {
        return ['ok' => false, 'error' => 'Your account is not active. Please contact support.', 'user' => null];
    }

    unset($_SESSION['_login_attempts']);
    login_user($user);

    return ['ok' => true, 'error' => '', 'user' => $user];
}

function register_buyer(string $fullName, string $email, string $password): array
{
    $name = trim($fullName);
    $normalizedEmail = normalize_email($email);

    if ($name === '' || !filter_var($normalizedEmail, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'Enter your name and a valid email address.', 'user' => null];
    }

    if (strlen($password) < 8) {
        return ['ok' => false, 'error' => 'Password must be at least 8 characters long.', 'user' => null];
    }

    if (find_user_by_email($normalizedEmail) !== null) {
        return ['ok' => false, 'error' => 'An account with that email address already exists.', 'user' => null];
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    try {
        $stmt = db()->prepare(
            "INSERT INTO users (full_name, email, password_hash, role, status)
             VALUES (:full_name, :email, :password_hash, 'buyer', 'active')"
        );
        $stmt->execute([
            ':full_name' => $name,
            ':email' => $normalizedEmail,
            ':password_hash' => $passwordHash,
        ]);

        $userId = (int) db()->lastInsertId();
    } catch (PDOException $e) {
        error_log('[TechHub Auth] Register failed: ' . $e->getMessage());
        $msg = $e->getCode() === '23000'
            ? 'An account with that email address already exists.'
            : 'Unable to create account right now. Please try again.';
        return ['ok' => false, 'error' => $msg, 'user' => null];
    }

    $user = find_user_by_id($userId);
    if ($user) {
        login_user($user);
    }

    return ['ok' => true, 'error' => '', 'user' => $user];
}

function get_seller_profile(int $userId): ?array
{
    $stmt = db()->prepare('SELECT user_id, shop_name, description, contact_phone FROM seller_profiles WHERE user_id = :uid LIMIT 1');
    $stmt->execute([':uid' => $userId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function update_buyer_account(int $userId, string $fullName, string $email, string $phone, string $address): array
{
    $name = trim($fullName);
    $normEmail = normalize_email($email);
    $cleanPhone = trim($phone);
    $cleanAddress = trim($address);
    if ($name === '' || mb_strlen($name) > 120 || !filter_var($normEmail, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'Enter a valid name (up to 120 characters) and email address.'];
    }
    if ($cleanPhone !== '' && !preg_match('/^[0-9+\-\s()]{7,40}$/', $cleanPhone)) {
        return ['ok' => false, 'error' => 'Enter a valid phone number (7 to 40 characters) or leave it blank.'];
    }
    if (mb_strlen($cleanAddress) > 1000) {
        return ['ok' => false, 'error' => 'Address must be 1000 characters or fewer.'];
    }
    $existing = find_user_by_email($normEmail);
    if ($existing && (int) $existing['id'] !== $userId) {
        return ['ok' => false, 'error' => 'That email address is already in use.'];
    }
    try {
        $stmt = db()->prepare(
            'UPDATE users SET full_name = :name, email = :email, phone = :phone, address = :address WHERE id = :id'
        );
        $stmt->execute([
            ':name' => $name,
            ':email' => $normEmail,
            ':phone' => $cleanPhone !== '' ? $cleanPhone : null,
            ':address' => $cleanAddress !== '' ? $cleanAddress : null,
            ':id' => $userId,
        ]);
        return ['ok' => true, 'error' => ''];
    } catch (PDOException $e) {
        error_log('[TechHub Auth] Buyer profile update failed: ' . $e->getMessage());
        return ['ok' => false, 'error' => 'Unable to save profile changes right now.'];
    }
}

function update_seller_account(int $userId, string $shopName, string $email, string $contactPhone, string $description): array
{
    $shop = trim($shopName);
    $normEmail = normalize_email($email);
    $cleanPhone = trim($contactPhone);
    $cleanDesc = trim($description);
    if ($shop === '' || mb_strlen($shop) > 150 || !filter_var($normEmail, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'Enter a valid shop name (up to 150 characters) and email address.'];
    }
    if ($cleanPhone !== '' && !preg_match('/^[0-9+\-\s()]{7,40}$/', $cleanPhone)) {
        return ['ok' => false, 'error' => 'Enter a valid contact phone number (7 to 40 characters) or leave it blank.'];
    }
    if (mb_strlen($cleanDesc) > 2000) {
        return ['ok' => false, 'error' => 'Shop description must be 2000 characters or fewer.'];
    }
    $existing = find_user_by_email($normEmail);
    if ($existing && (int) $existing['id'] !== $userId) {
        return ['ok' => false, 'error' => 'That email address is already in use.'];
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $pdo->prepare('UPDATE users SET email = :email, phone = :phone WHERE id = :id')
            ->execute([':email' => $normEmail, ':phone' => trim($contactPhone) ?: null, ':id' => $userId]);

        $pdo->prepare(
            'INSERT INTO seller_profiles (user_id, shop_name, description, contact_phone)
             VALUES (:uid, :shop, :desc, :phone)
             ON DUPLICATE KEY UPDATE shop_name = VALUES(shop_name), description = VALUES(description), contact_phone = VALUES(contact_phone)'
        )->execute([
            ':uid' => $userId,
            ':shop' => $shop,
            ':desc' => trim($description) ?: null,
            ':phone' => trim($contactPhone) ?: null,
        ]);
        $pdo->commit();
        return ['ok' => true, 'error' => ''];
    } catch (Throwable $e) {
        $pdo->rollBack();
        return ['ok' => false, 'error' => 'Unable to save shop profile (shop name may already be taken).'];
    }
}
