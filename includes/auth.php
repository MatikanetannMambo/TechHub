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

const TECHHUB_REMEMBER_PREFIX = 'techhub_rem_';
const TECHHUB_REMEMBER_TTL = 2592000; // 30 days
const TECHHUB_REMEMBER_MAX = 5;

function mask_email(string $email): string
{
    $parts = explode('@', $email, 2);
    if (count($parts) !== 2) {
        return $email;
    }
    [$local, $domain] = $parts;
    $len = mb_strlen($local);
    if ($len <= 2) {
        return mb_substr($local, 0, 1) . '***@' . $domain;
    }
    return mb_substr($local, 0, 2) . str_repeat('*', min(4, $len - 2)) . '@' . $domain;
}

function set_remember_cookie(string $selector, string $validator, int $expiresAtTs): void
{
    if (PHP_SAPI === 'cli' || headers_sent()) {
        return;
    }
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    setcookie(TECHHUB_REMEMBER_PREFIX . $selector, $validator, [
        'expires' => $expiresAtTs,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    $_COOKIE[TECHHUB_REMEMBER_PREFIX . $selector] = $validator;
}

function clear_remember_cookie(string $selector): void
{
    if (PHP_SAPI !== 'cli' && !headers_sent()) {
        $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        setcookie(TECHHUB_REMEMBER_PREFIX . $selector, '', [
            'expires' => time() - 42000,
            'path' => '/',
            'domain' => '',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
    unset($_COOKIE[TECHHUB_REMEMBER_PREFIX . $selector]);
}

function parse_remembered_cookies(): array
{
    $result = [];
    foreach ($_COOKIE as $name => $value) {
        if (!is_string($name) || !is_string($value)) {
            continue;
        }
        if (preg_match('/\Atechhub_rem_([a-f0-9]{24})\z/', $name, $m) === 1
            && preg_match('/\A[a-f0-9]{64}\z/', $value) === 1) {
            $result[$m[1]] = $value;
        }
    }
    return $result;
}

function revoke_remembered_selector(string $selector): void
{
    db()->prepare('UPDATE remembered_logins SET revoked_at = NOW() WHERE selector = :sel AND revoked_at IS NULL')
        ->execute([':sel' => $selector]);
    clear_remember_cookie($selector);
}

function revoke_all_user_remembered_logins(int $userId): void
{
    db()->prepare('UPDATE remembered_logins SET revoked_at = NOW() WHERE user_id = :uid AND revoked_at IS NULL')
        ->execute([':uid' => $userId]);
}

function revoke_browser_remembered_login_for_user(int $userId): void
{
    $cookies = parse_remembered_cookies();
    if (!$cookies) {
        return;
    }
    $selectors = array_keys($cookies);
    $placeholders = implode(',', array_fill(0, count($selectors), '?'));
    $stmt = db()->prepare("SELECT selector FROM remembered_logins WHERE user_id = ? AND selector IN ($placeholders) AND revoked_at IS NULL");
    $stmt->execute(array_merge([$userId], $selectors));
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $sel) {
        revoke_remembered_selector((string) $sel);
    }
}

function get_valid_remembered_accounts(): array
{
    $cookies = parse_remembered_cookies();
    if (!$cookies) {
        return [];
    }

    $selectors = array_keys($cookies);
    $placeholders = implode(',', array_fill(0, count($selectors), '?'));
    $stmt = db()->prepare(
        "SELECT rl.id, rl.user_id, rl.selector, rl.validator_hash, rl.expires_at, rl.last_used_at, rl.created_at,
                u.full_name, u.email, u.role, u.status, sp.shop_name
         FROM remembered_logins rl
         INNER JOIN users u ON u.id = rl.user_id
         LEFT JOIN seller_profiles sp ON sp.user_id = u.id
         WHERE rl.selector IN ($placeholders)
           AND rl.revoked_at IS NULL
           AND rl.expires_at > NOW()
         ORDER BY COALESCE(rl.last_used_at, rl.created_at) DESC, rl.id DESC"
    );
    $stmt->execute($selectors);
    $rows = $stmt->fetchAll();

    $foundSelectors = [];
    $accounts = [];
    $seenUserIds = [];
    foreach ($rows as $row) {
        $sel = (string) $row['selector'];
        $foundSelectors[$sel] = true;
        $validator = $cookies[$sel] ?? '';
        if ($validator === '' || !hash_equals((string) $row['validator_hash'], hash('sha256', $validator))) {
            revoke_remembered_selector($sel);
            continue;
        }
        if ($row['status'] !== 'active') {
            revoke_remembered_selector($sel);
            continue;
        }
        $uid = (int) $row['user_id'];
        if (isset($seenUserIds[$uid])) {
            revoke_remembered_selector($sel);
            continue;
        }
        $seenUserIds[$uid] = true;
        $accounts[] = [
            'selector' => $sel,
            'user_id' => $uid,
            'full_name' => (string) $row['full_name'],
            'shop_name' => $row['shop_name'] !== null ? (string) $row['shop_name'] : '',
            'display_name' => $row['role'] === 'seller' && !empty($row['shop_name'])
                ? (string) $row['shop_name']
                : (string) $row['full_name'],
            'email' => (string) $row['email'],
            'masked_email' => mask_email((string) $row['email']),
            'role' => (string) $row['role'],
            'requires_password' => $row['role'] === 'admin',
            'expires_at' => (string) $row['expires_at'],
        ];
    }

    foreach ($selectors as $sel) {
        if (!isset($foundSelectors[$sel])) {
            clear_remember_cookie($sel);
        }
    }

    return $accounts;
}

function issue_remembered_login(int $userId): void
{
    revoke_browser_remembered_login_for_user($userId);

    $existing = get_valid_remembered_accounts();
    while (count($existing) >= TECHHUB_REMEMBER_MAX) {
        $oldest = array_pop($existing);
        if ($oldest && !empty($oldest['selector'])) {
            revoke_remembered_selector((string) $oldest['selector']);
        }
    }

    $selector = bin2hex(random_bytes(12));
    $validator = bin2hex(random_bytes(32));
    $validatorHash = hash('sha256', $validator);
    $expiresTs = time() + TECHHUB_REMEMBER_TTL;

    db()->prepare(
        'INSERT INTO remembered_logins (user_id, selector, validator_hash, expires_at)
         VALUES (:uid, :sel, :vhash, DATE_ADD(NOW(), INTERVAL 30 DAY))'
    )->execute([
        ':uid' => $userId,
        ':sel' => $selector,
        ':vhash' => $validatorHash,
    ]);

    set_remember_cookie($selector, $validator, $expiresTs);
}

function restore_remembered_account_by_selector(string $selector): array
{
    $cookies = parse_remembered_cookies();
    if (!isset($cookies[$selector])) {
        return ['ok' => false, 'requires_password' => false, 'email' => '', 'error' => 'Saved account session is missing or expired.'];
    }

    $stmt = db()->prepare(
        'SELECT rl.id, rl.user_id, rl.selector, rl.validator_hash, rl.expires_at, rl.revoked_at,
                u.id AS u_id, u.full_name, u.email, u.role, u.status
         FROM remembered_logins rl
         INNER JOIN users u ON u.id = rl.user_id
         WHERE rl.selector = :sel
         LIMIT 1'
    );
    $stmt->execute([':sel' => $selector]);
    $row = $stmt->fetch();

    if (!$row || $row['revoked_at'] !== null || strtotime((string) $row['expires_at']) <= time()) {
        revoke_remembered_selector($selector);
        return ['ok' => false, 'requires_password' => false, 'email' => '', 'error' => 'Saved login has expired. Please sign in again.'];
    }

    if (!hash_equals((string) $row['validator_hash'], hash('sha256', $cookies[$selector]))) {
        revoke_remembered_selector($selector);
        return ['ok' => false, 'requires_password' => false, 'email' => '', 'error' => 'Saved login could not be verified. Please sign in again.'];
    }

    if ($row['status'] !== 'active') {
        revoke_remembered_selector($selector);
        return ['ok' => false, 'requires_password' => false, 'email' => '', 'error' => 'This account is not active.'];
    }

    if ($row['role'] === 'admin') {
        return [
            'ok' => false,
            'requires_password' => true,
            'email' => (string) $row['email'],
            'error' => 'Administrator accounts require password re-entry to switch.',
        ];
    }

    $newValidator = bin2hex(random_bytes(32));
    $newHash = hash('sha256', $newValidator);
    db()->prepare(
        'UPDATE remembered_logins
         SET validator_hash = :vhash, last_used_at = NOW(), expires_at = DATE_ADD(NOW(), INTERVAL 30 DAY)
         WHERE id = :id'
    )->execute([
        ':vhash' => $newHash,
        ':id' => (int) $row['id'],
    ]);
    set_remember_cookie($selector, $newValidator, time() + TECHHUB_REMEMBER_TTL);

    $user = [
        'id' => (int) $row['u_id'],
        'full_name' => (string) $row['full_name'],
        'email' => (string) $row['email'],
        'role' => (string) $row['role'],
        'status' => (string) $row['status'],
    ];
    login_user($user, false);

    return ['ok' => true, 'requires_password' => false, 'email' => (string) $user['email'], 'user' => $user, 'error' => ''];
}

function remove_saved_account_by_selector(string $selector): void
{
    $cookies = parse_remembered_cookies();
    if (isset($cookies[$selector])) {
        revoke_remembered_selector($selector);
    }
}

function logout_all_accounts(): void
{
    foreach (array_keys(parse_remembered_cookies()) as $selector) {
        revoke_remembered_selector($selector);
    }
    logout_user(false);
}

function current_user(): ?array
{
    static $cached = false;
    static $cachedTabId = null;
    static $cachedGen = null;
    static $cachedUser = null;

    ensure_session_started();
    $tabId = current_tab_id();
    $userId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;
    $authGen = isset($_SESSION['auth_generation']) ? (int) $_SESSION['auth_generation'] : 0;

    if ($cached && $cachedTabId === $tabId && $cachedGen === $authGen) {
        return $cachedUser;
    }

    if ($userId <= 0 || $authGen <= 0) {
        $cached = true;
        $cachedTabId = $tabId;
        $cachedGen = $authGen;
        $cachedUser = null;
        return null;
    }

    if ($tabId === '' || !isset($_SESSION['tab_generations'][$tabId]) || (int) $_SESSION['tab_generations'][$tabId] !== $authGen) {
        if ($tabId !== '' && isset($_SESSION['tab_generations'][$tabId])) {
            unset($_SESSION['tab_generations'][$tabId]);
        }
        $cached = true;
        $cachedTabId = $tabId;
        $cachedGen = $authGen;
        $cachedUser = null;
        return null;
    }

    $user = find_user_by_id($userId);
    if (!$user || $user['status'] !== 'active') {
        clear_auth_session();
        $cached = true;
        $cachedTabId = $tabId;
        $cachedGen = $authGen;
        $cachedUser = null;
        return null;
    }

    $_SESSION['user_role'] = $user['role'];
    $_SESSION['user_name'] = $user['full_name'];
    $cached = true;
    $cachedTabId = $tabId;
    $cachedGen = $authGen;
    $cachedUser = $user;
    return $user;
}

function clear_auth_session(): void
{
    ensure_session_started();
    $_SESSION['auth_generation'] = ((int) ($_SESSION['auth_generation'] ?? 0)) + 1;
    unset($_SESSION['user_id'], $_SESSION['user_role'], $_SESSION['user_name'], $_SESSION['tab_generations']);
}

function login_user(array $user, bool $rememberMe = false): void
{
    ensure_session_started();
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }

    $tabId = current_tab_id();
    if ($tabId === '') {
        $tabId = bin2hex(random_bytes(16));
        current_tab_id($tabId);
        if (PHP_SAPI !== 'cli' && !headers_sent()) {
            $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
            setcookie('techhub_adopt_tab', $tabId, [
                'expires' => time() + 15,
                'path' => '/',
                'domain' => '',
                'secure' => $isHttps,
                'httponly' => false,
                'samesite' => 'Lax',
            ]);
        }
    }

    $newGen = ((int) ($_SESSION['auth_generation'] ?? 0)) + 1;
    $_SESSION['auth_generation'] = $newGen;
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['user_role'] = (string) $user['role'];
    $_SESSION['user_name'] = (string) $user['full_name'];
    $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    $_SESSION['tab_generations'] = [$tabId => $newGen];

    $stmt = db()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id');
    $stmt->execute([':id' => (int) $user['id']]);

    if ($rememberMe) {
        issue_remembered_login((int) $user['id']);
    }
}

function logout_user(bool $revokeActiveRemembered = true): void
{
    ensure_session_started();
    $activeUserId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;
    if ($revokeActiveRemembered && $activeUserId > 0) {
        revoke_browser_remembered_login_for_user($activeUserId);
    }

    clear_auth_session();
    current_tab_id('');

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

function attempt_login(string $email, string $password, bool $rememberMe = false): array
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
    login_user($user, $rememberMe);

    return ['ok' => true, 'error' => '', 'user' => $user];
}

function register_buyer(string $fullName, string $email, string $password, bool $rememberMe = false): array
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
        login_user($user, $rememberMe);
    }

    return ['ok' => true, 'error' => '', 'user' => $user];
}

function create_seller_account(
    string $fullName,
    string $shopName,
    string $email,
    string $password,
    string $contactPhone = '',
    string $status = 'active',
    bool $autoLogin = false,
    bool $rememberMe = false
): array {
    $name = trim($fullName);
    $shop = trim($shopName);
    $normalizedEmail = normalize_email($email);
    $cleanPhone = trim($contactPhone);

    if ($name === '' || mb_strlen($name) > 120) {
        return ['ok' => false, 'error' => 'Enter a valid full name (up to 120 characters).', 'user' => null];
    }

    if ($shop === '' || mb_strlen($shop) > 150) {
        return ['ok' => false, 'error' => 'Enter a valid shop name (up to 150 characters).', 'user' => null];
    }

    if (!filter_var($normalizedEmail, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'Enter a valid email address.', 'user' => null];
    }

    if (strlen($password) < 8) {
        return ['ok' => false, 'error' => 'Password must be at least 8 characters long.', 'user' => null];
    }

    if ($cleanPhone !== '' && !preg_match('/^[0-9+\-\s()]{7,40}$/', $cleanPhone)) {
        return ['ok' => false, 'error' => 'Enter a valid contact phone number (7 to 40 characters) or leave it blank.', 'user' => null];
    }

    if (!in_array($status, ['active', 'pending', 'suspended'], true)) {
        return ['ok' => false, 'error' => 'Invalid account status.', 'user' => null];
    }

    if (find_user_by_email($normalizedEmail) !== null) {
        return ['ok' => false, 'error' => 'An account with that email address already exists.', 'user' => null];
    }

    $shopStmt = db()->prepare('SELECT user_id FROM seller_profiles WHERE shop_name = :shop LIMIT 1');
    $shopStmt->execute([':shop' => $shop]);
    if ($shopStmt->fetchColumn()) {
        return ['ok' => false, 'error' => 'That shop name is already taken.', 'user' => null];
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            "INSERT INTO users (full_name, email, password_hash, role, status, phone)
             VALUES (:full_name, :email, :password_hash, 'seller', :status, :phone)"
        );
        $stmt->execute([
            ':full_name' => $name,
            ':email' => $normalizedEmail,
            ':password_hash' => $passwordHash,
            ':status' => $status,
            ':phone' => $cleanPhone !== '' ? $cleanPhone : null,
        ]);

        $userId = (int) $pdo->lastInsertId();

        $profileStmt = $pdo->prepare(
            'INSERT INTO seller_profiles (user_id, shop_name, contact_phone)
             VALUES (:user_id, :shop_name, :contact_phone)'
        );
        $profileStmt->execute([
            ':user_id' => $userId,
            ':shop_name' => $shop,
            ':contact_phone' => $cleanPhone !== '' ? $cleanPhone : null,
        ]);

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        error_log('[TechHub Auth] Seller creation failed: ' . $e->getMessage());
        return ['ok' => false, 'error' => 'Unable to create seller account (email or shop name may already exist).', 'user' => null];
    }

    $user = find_user_by_id($userId);
    if ($autoLogin && $user && $user['status'] === 'active') {
        login_user($user, $rememberMe);
    }

    return ['ok' => true, 'error' => '', 'user' => $user];
}

function register_seller(string $fullName, string $shopName, string $email, string $password, bool $rememberMe = false): array
{
    return create_seller_account($fullName, $shopName, $email, $password, '', 'active', true, $rememberMe);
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
