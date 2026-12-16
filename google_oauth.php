<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

function google_oauth_redirect(string $message, string $mode = 'login'): never
{
    $_SESSION['google_oauth_notice'] = $message;
    header('Location: /login.php?mode=' . rawurlencode($mode), true, 303);
    exit;
}

function google_http(string $url, ?string $postBody = null): array
{
    $headers = "Accept: application/json\r\n";
    if ($postBody !== null) $headers .= "Content-Type: application/x-www-form-urlencoded\r\n";
    $context = stream_context_create(['http' => [
        'method' => $postBody === null ? 'GET' : 'POST',
        'header' => $headers,
        'content' => $postBody ?? '',
        'timeout' => 12,
        'ignore_errors' => true,
    ], 'ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
    $body = @file_get_contents($url, false, $context);
    $status = 0;
    foreach (($http_response_header ?? []) as $header) {
        if (preg_match('~^HTTP/\S+\s+(\d{3})~', $header, $m)) $status = (int)$m[1];
    }
    if ($body === false || $status < 200 || $status >= 300) throw new RuntimeException('Google endpoint request failed');
    $decoded = json_decode($body, true);
    if (!is_array($decoded)) throw new RuntimeException('Invalid Google JSON response');
    return $decoded;
}

function google_b64url_decode(string $input): string|false
{
    $input = strtr($input, '-_', '+/');
    return base64_decode($input . str_repeat('=', (4 - strlen($input) % 4) % 4), true);
}

function google_verify_id_token(string $jwt, string $clientId, string $expectedNonce): array
{
    $parts = explode('.', $jwt);
    if (count($parts) !== 3) throw new RuntimeException('Malformed Google ID token');
    $header = json_decode((string)google_b64url_decode($parts[0]), true);
    $claims = json_decode((string)google_b64url_decode($parts[1]), true);
    $signature = google_b64url_decode($parts[2]);
    if (!is_array($header) || !is_array($claims) || $signature === false || ($header['alg'] ?? '') !== 'RS256' || empty($header['kid'])) {
        throw new RuntimeException('Invalid Google ID token fields');
    }
    $certificates = google_http('https://www.googleapis.com/oauth2/v1/certs');
    $pem = $certificates[$header['kid']] ?? null;
    if (!is_string($pem)) throw new RuntimeException('Google signing certificate not found');
    $key = openssl_pkey_get_public($pem);
    if ($key === false || openssl_verify($parts[0] . '.' . $parts[1], $signature, $key, OPENSSL_ALGO_SHA256) !== 1) {
        throw new RuntimeException('Google ID token signature failed');
    }
    $issuer = (string)($claims['iss'] ?? '');
    $audience = $claims['aud'] ?? null;
    $audiences = is_array($audience) ? $audience : [$audience];
    if (!in_array($issuer, ['https://accounts.google.com', 'accounts.google.com'], true)
        || !in_array($clientId, $audiences, true)
        || (count($audiences) > 1 && ($claims['azp'] ?? null) !== $clientId)
        || (isset($claims['azp']) && $claims['azp'] !== $clientId)
        || (int)($claims['exp'] ?? 0) <= time()
        || (int)($claims['iat'] ?? 0) > time() + 60
        || !hash_equals($expectedNonce, (string)($claims['nonce'] ?? ''))
        || empty($claims['sub']) || strlen((string)$claims['sub']) > 255
        || empty($claims['email']) || !filter_var($claims['email'], FILTER_VALIDATE_EMAIL)
        || !in_array($claims['email_verified'] ?? false, [true, 'true', 1, '1'], true)) {
        throw new RuntimeException('Google ID token claims rejected');
    }
    return $claims;
}

$clientId = (string)($hosting_config['GOOGLE_CLIENT_ID'] ?? getenv('GOOGLE_CLIENT_ID') ?: '');
$clientSecret = (string)($hosting_config['GOOGLE_CLIENT_SECRET'] ?? getenv('GOOGLE_CLIENT_SECRET') ?: '');
$baseUrl = rtrim((string)($hosting_config['APP_URL'] ?? getenv('APP_URL') ?: ''), '/');
$action = (string)($_GET['action'] ?? 'login');
if (!in_array($action, ['login', 'link'], true)) google_oauth_redirect('طلب تسجيل Google غير صالح.');
if ($clientId === '' || $clientSecret === '' || $baseUrl === '' || !str_starts_with($baseUrl, 'https://')) {
    google_oauth_redirect('تسجيل Google غير مهيأ بعد.');
}
$redirectUri = $baseUrl . '/google_oauth.php';

if (!isset($_GET['code']) && !isset($_GET['error'])) {
    if ($action === 'link' && (empty($_SESSION['logged_in']) || empty($_SESSION['user_id']))) {
        google_oauth_redirect('سجّل الدخول إلى حساب SEAWORK أولاً لربطه.', 'login');
    }
    $state = bin2hex(random_bytes(32));
    $nonce = bin2hex(random_bytes(32));
    $verifier = rtrim(strtr(base64_encode(random_bytes(48)), '+/', '-_'), '=');
    $_SESSION['google_oauth'] = [
        'state' => $state,
        'nonce' => $nonce,
        'verifier' => $verifier,
        'action' => $action,
        'user_id' => $action === 'link' ? (int)$_SESSION['user_id'] : 0,
        'created' => time(),
    ];
    $params = [
        'client_id' => $clientId,
        'redirect_uri' => $redirectUri,
        'response_type' => 'code',
        'scope' => 'openid email profile',
        'state' => $state,
        'nonce' => $nonce,
        'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
        'code_challenge_method' => 'S256',
        'prompt' => 'select_account',
    ];
    header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986), true, 302);
    exit;
}

$flow = $_SESSION['google_oauth'] ?? null;
unset($_SESSION['google_oauth']);
if (isset($_GET['error'])) google_oauth_redirect('لم يكتمل تسجيل الدخول عبر Google.');
if (!is_array($flow) || time() - (int)($flow['created'] ?? 0) > 600 || !hash_equals((string)$flow['state'], (string)($_GET['state'] ?? '')) || empty($_GET['code'])) {
    google_oauth_redirect('انتهت صلاحية محاولة تسجيل Google أو تعذر التحقق منها. أعد المحاولة.');
}
if (($flow['action'] ?? '') === 'link' && (empty($_SESSION['logged_in']) || (int)$_SESSION['user_id'] !== (int)$flow['user_id'])) {
    google_oauth_redirect('انتهت جلسة حساب SEAWORK؛ سجّل الدخول ثم أعد الربط.');
}

try {
    $token = google_http('https://oauth2.googleapis.com/token', http_build_query([
        'code' => (string)$_GET['code'],
        'client_id' => $clientId,
        'client_secret' => $clientSecret,
        'redirect_uri' => $redirectUri,
        'grant_type' => 'authorization_code',
        'code_verifier' => (string)$flow['verifier'],
    ], '', '&', PHP_QUERY_RFC3986));
    if (empty($token['id_token'])) throw new RuntimeException('No ID token');
    $identity = google_verify_id_token((string)$token['id_token'], $clientId, (string)$flow['nonce']);
    $googleSub = (string)$identity['sub'];
    $email = strtolower(trim((string)$identity['email']));
    $name = trim((string)($identity['name'] ?? $identity['given_name'] ?? 'مستخدم Google'));

    $lookup = $conn->prepare('SELECT user_id FROM google_identities WHERE provider = ? AND subject = ? LIMIT 1');
    if (!$lookup) throw new RuntimeException('Google identity table unavailable');
    $provider = 'google';
    $lookup->bind_param('ss', $provider, $googleSub);
    if (!$lookup->execute()) throw new RuntimeException('Identity lookup failed');
    $lookup->store_result();
    $linkedUserId = 0;
    $lookup->bind_result($linkedUserId);
    $exists = $lookup->fetch();
    $lookup->close();

    if (($flow['action'] ?? 'login') === 'link') {
        $userId = (int)$flow['user_id'];
        if ($exists && (int)$linkedUserId !== $userId) google_oauth_redirect('حساب Google هذا مربوط مسبقاً بحساب SEAWORK آخر.');
        if (!$exists) {
            $insert = $conn->prepare('INSERT INTO google_identities (user_id, provider, subject, email) VALUES (?, ?, ?, ?)');
            if (!$insert) throw new RuntimeException('Cannot prepare Google link');
            $insert->bind_param('isss', $userId, $provider, $googleSub, $email);
            if (!$insert->execute()) {
                $insert->close();
                google_oauth_redirect('تعذر ربط الحساب؛ قد يكون حساب Google مربوطاً بحساب آخر.');
            }
            $insert->close();
        }
        google_oauth_redirect('تم ربط حساب Google بحسابك في SEAWORK بنجاح.');
    }

    if ($exists) {
        $userId = (int)$linkedUserId;
    } else {
        $check = $conn->prepare('SELECT user_id FROM iuesrs WHERE email = ? LIMIT 1');
        if (!$check) throw new RuntimeException('Cannot check account email');
        $check->bind_param('s', $email);
        $check->execute();
        $check->store_result();
        $emailExists = $check->num_rows > 0;
        $check->close();
        if ($emailExists) google_oauth_redirect('هذا البريد مرتبط بحساب قائم. سجّل الدخول بكلمة مرور SEAWORK أولاً، ثم اختر «ربط Google» من صفحة الحساب.');

        $baseName = preg_replace('/[^A-Za-z0-9_.-]+/', '', (string)strstr($email, '@', true)) ?: 'google_user';
        $username = substr($baseName, 0, 20) . '_' . bin2hex(random_bytes(4));
        $randomPasswordHash = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);
        if ($randomPasswordHash === false) throw new RuntimeException('Cannot create local credential');
        $gender = 'unspecified';
        $age = '0';
        $cv = '';
        $conn->begin_transaction();
        try {
            $create = $conn->prepare('INSERT INTO iuesrs (username, email, password, gender, age, cv) VALUES (?, ?, ?, ?, ?, ?)');
            if (!$create) throw new RuntimeException('Cannot prepare Google account');
            $create->bind_param('ssssss', $username, $email, $randomPasswordHash, $gender, $age, $cv);
            if (!$create->execute()) throw new RuntimeException('Cannot create Google account');
            $userId = (int)$conn->insert_id;
            $create->close();
            $link = $conn->prepare('INSERT INTO google_identities (user_id, provider, subject, email) VALUES (?, ?, ?, ?)');
            if (!$link) throw new RuntimeException('Cannot prepare identity link');
            $link->bind_param('isss', $userId, $provider, $googleSub, $email);
            if (!$link->execute()) throw new RuntimeException('Cannot save Google identity');
            $link->close();
            $conn->commit();
        } catch (Throwable $exception) {
            $conn->rollback();
            throw $exception;
        }
    }

    $user = $conn->prepare('SELECT username, email FROM iuesrs WHERE user_id = ? LIMIT 1');
    if (!$user) throw new RuntimeException('Cannot load local account');
    $user->bind_param('i', $userId);
    $user->execute();
    $user->bind_result($localUsername, $localEmail);
    if (!$user->fetch()) throw new RuntimeException('Local account missing');
    $user->close();
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
    $_SESSION['username'] = $localUsername;
    $_SESSION['email'] = $localEmail;
    $_SESSION['logged_in'] = true;
    header('Location: /main.php', true, 303);
    exit;
} catch (Throwable $exception) {
    error_log('SEAWORK Google OAuth error: ' . $exception->getMessage());
    google_oauth_redirect('تعذر إكمال مصادقة Google حالياً. تحقق من إعداد الخدمة وحاول مرة أخرى.');
}
