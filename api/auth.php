<?php
// Endpoint: Autentikasi Login, Logout, dan Cek Sesi Pengguna LOVRA.
require_once __DIR__ . '/config.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$input = [];
if ($method === 'POST') {
    $raw = file_get_contents('php://input');
    $decoded = json_decode($raw, true);
    $input = is_array($decoded) ? $decoded : $_POST;
}

$action = strtolower(trim((string)($_GET['action'] ?? $input['action'] ?? ($method === 'POST' ? 'login' : 'me'))));

if ($action === 'logout') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'] ?? '',
            $params['secure'] ?? false,
            $params['httponly'] ?? true
        );
    }
    session_destroy();
    responseJson(true, 'Berhasil logout dari akun LOVRA.', [
        'authenticated' => false,
        'user' => null
    ]);
}

if ($action === 'me') {
    $user = getSessionUser($conn, $db_connected);
    if ($user) {
        responseJson(true, 'Sesi pengguna aktif.', [
            'authenticated' => true,
            'user' => $user
        ]);
    }

    $_SESSION = [];
    responseJson(true, 'Belum login.', [
        'authenticated' => false,
        'user' => null
    ]);
}

if ($action === 'login' && $method === 'POST') {
    $email = trim((string)($input['email'] ?? ''));
    $password = (string)($input['password'] ?? '');

    if ($email === '' || $password === '') {
        http_response_code(400);
        responseJson(false, 'Email dan password wajib diisi.');
    }

    $user = authenticateLovraUser($conn, $db_connected, $email, $password);
    if (!$user) {
        http_response_code(401);
        responseJson(false, 'Email atau password tidak sesuai.');
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role'] = $user['role'];

    responseJson(true, 'Login berhasil. Selamat datang, ' . $user['name'] . '!', [
        'authenticated' => true,
        'user' => $user
    ]);
}

http_response_code(400);
responseJson(false, 'Aksi autentikasi tidak dikenal.');
