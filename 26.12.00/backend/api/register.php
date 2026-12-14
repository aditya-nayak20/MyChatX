<?php
declare(strict_types=1);
// Registration creates a pending account and attempts email OTP delivery.
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('Access-Control-Allow-Origin: none');
function reply(int $status, array $body): void {
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    reply(405, ['ok' => false, 'message' => 'Method not allowed']);
}
if (!extension_loaded('pdo_mysql')) reply(503, ['ok' => false, 'message' => 'Service unavailable']);
$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
if (PHP_SAPI !== 'cli' && !$https && !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    reply(403, ['ok' => false, 'message' => 'HTTPS required']);
}
session_name('mychatx_reg');
session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$https,'httponly'=>true,'samesite'=>'Strict']);
session_start();
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (empty($_SESSION['register_csrf'])) $_SESSION['register_csrf'] = bin2hex(random_bytes(32));
    reply(200, ['ok'=>true,'csrf_token'=>$_SESSION['register_csrf']]);
}
if (strlen(file_get_contents('php://input', false, null, 0, 16385)) > 16384) reply(413, ['ok'=>false,'message'=>'Request too large']);
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$host = $_SERVER['HTTP_HOST'] ?? '';
if ($origin !== '') {
    $parts = parse_url($origin);
    if (!$parts || !in_array($parts['scheme'] ?? '', ['http','https'], true) || strcasecmp($parts['host'] ?? '', explode(':', $host)[0]) !== 0 ||
        (isset($parts['port']) && (int)$parts['port'] !== (int)($_SERVER['SERVER_PORT'] ?? 80))) {
        reply(403, ['ok'=>false,'message'=>'Invalid origin']);
    }
}
if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== 0) reply(415, ['ok'=>false,'message'=>'JSON required']);
$payload = json_decode(file_get_contents('php://input'), true);
if (!is_array($payload)) reply(400, ['ok'=>false,'message'=>'Invalid JSON']);
$token = $payload['csrf_token'] ?? '';
if (!is_string($token) || !isset($_SESSION['register_csrf']) || !hash_equals($_SESSION['register_csrf'], $token)) reply(403, ['ok'=>false,'message'=>'Invalid session token; reload page']);
$now = time();
$attempts = array_values(array_filter($_SESSION['register_attempts'] ?? [], static fn($t)=>is_int($t) && $t > time()-3600));
if (count($attempts) >= 5) reply(429, ['ok'=>false,'message'=>'Too many attempts. Try again later']);
$attempts[] = $now;
$_SESSION['register_attempts'] = $attempts;
$name = $payload['name'] ?? null;
$email = $payload['email'] ?? null;
$password = $payload['password'] ?? null;
if (!is_string($name) || !is_string($email) || !is_string($password)) reply(422, ['ok'=>false,'message'=>'Invalid fields']);
$name = trim($name);
$email = strtolower(trim($email));
$nameLength = function_exists('mb_strlen') ? mb_strlen($name, 'UTF-8') : strlen($name);
if (strlen($name) > 360 || $nameLength < 2 || $nameLength > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254 || strlen($password) < 12 || strlen($password) > 1024) {
    reply(422, ['ok'=>false,'message'=>'Check name, email and password (minimum 12 characters)']);
}
if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) reply(422, ['ok'=>false,'message'=>'Password needs letters and numbers']);
try {
    require_once dirname(__DIR__) . '/config/database.php';
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = mychatx_db()->prepare("INSERT INTO users (full_name,email,password_hash,status) VALUES (?, ?, ?, 'pending')");
    $stmt->execute([$name,$email,$hash]);
    require_once dirname(__DIR__) . '/core/verification.php';
    $sent = verification_send(mychatx_db(), (int)mychatx_db()->lastInsertId(), $email);
    unset($_SESSION['register_csrf']);
    reply(201, ['ok'=>true,'verification_email_sent'=>$sent,'message'=>$sent?'Registration saved. Check your email for the verification code.':'Registration saved as pending. Email delivery is unavailable; contact support or retry verification later.']);
} catch (PDOException $e) {
    if ($e->getCode() === '23000') reply(409, ['ok'=>false,'message'=>'This email cannot be registered.']);
    error_log('MyChatX register DB error: ' . $e->getCode());
    reply(503, ['ok'=>false,'message'=>'Registration unavailable']);
} catch (Throwable $e) {
    error_log('MyChatX register error: ' . get_class($e));
    reply(503, ['ok'=>false,'message'=>'Registration unavailable']);
}
