<?php
// Konfigurasi koneksi database LOVRA & sesi autentikasi untuk XAMPP / cloud.
date_default_timezone_set('Asia/Jakarta');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

if (!defined('LOVRA_HTML_PAGE')) {
    header('Content-Type: application/json; charset=utf-8');
}
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== '') {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Access-Control-Allow-Credentials: true');
} else {
    header('Access-Control-Allow-Origin: *');
}
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'lovra'; // Sesuai database lovra.

mysqli_report(MYSQLI_REPORT_OFF);
$conn = @new mysqli($db_host, $db_user, $db_pass, $db_name);
$db_connected = false;
$db_error = null;

if ($conn->connect_errno) {
    $db_error = $conn->connect_error;
} else {
    $conn->set_charset('utf8mb4');
    $conn->query("SET time_zone = '+07:00'");
    $db_connected = true;
}

if (!function_exists('responseJson')) {
    function responseJson($success, $message, $data = null, $extra = []) {
        echo json_encode(array_merge([
            'success' => $success,
            'message' => $message,
            'data' => $data,
            'timestamp' => date('Y-m-d H:i:s')
        ], $extra), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }
}

if (!function_exists('lovraTableExists')) {
    function lovraTableExists($conn, $tableName) {
        if (!($conn instanceof mysqli)) {
            return false;
        }
        $safeName = $conn->real_escape_string((string)$tableName);
        $res = @$conn->query("SHOW TABLES LIKE '{$safeName}'");
        if (!$res) {
            return false;
        }
        $exists = $res->num_rows > 0;
        $res->free();
        return $exists;
    }
}

if (!function_exists('getBuiltinAccounts')) {
    /**
     * Akun bawaan aplikasi LOVRA (dipakai saat tabel users tidak tersedia di database).
     */
    function getBuiltinAccounts() {
        return [
            [
                'id' => 1,
                'name' => 'Admin LOVRA',
                'email' => 'admin@lovra.com',
                'password' => 'admin',
                'alt_passwords' => ['dummy_hash_1'],
                'role' => 'admin'
            ],
            [
                'id' => 2,
                'name' => 'Operator 1',
                'email' => 'operator1@lovra.com',
                'password' => 'operator1',
                'alt_passwords' => ['dummy_hash_2'],
                'role' => 'operator'
            ],
            [
                'id' => 3,
                'name' => 'Operator 2',
                'email' => 'operator2@lovra.com',
                'password' => 'operator2',
                'alt_passwords' => ['dummy_hash_3'],
                'role' => 'operator'
            ],
            [
                'id' => 4,
                'name' => 'Viewer 1',
                'email' => 'viewer1@lovra.com',
                'password' => 'viewer1',
                'alt_passwords' => ['dummy_hash_4'],
                'role' => 'viewer'
            ],
            [
                'id' => 5,
                'name' => 'Viewer 2',
                'email' => 'viewer2@lovra.com',
                'password' => 'viewer2',
                'alt_passwords' => ['dummy_hash_5'],
                'role' => 'viewer'
            ]
        ];
    }
}

if (!function_exists('authenticateLovraUser')) {
    function authenticateLovraUser($conn, $db_connected, $email, $password) {
        $normalizedEmail = strtolower(trim((string)$email));
        $rawPassword = (string)$password;

        if ($normalizedEmail === '' || $rawPassword === '') {
            return null;
        }

        if ($db_connected && ($conn instanceof mysqli) && lovraTableExists($conn, 'users')) {
            $stmt = $conn->prepare("
                SELECT id, name, email, password, role, created_at, updated_at
                FROM users
                WHERE LOWER(email) = ?
                LIMIT 1
            ");
            if ($stmt) {
                $stmt->bind_param('s', $normalizedEmail);
                if ($stmt->execute()) {
                    $row = $stmt->get_result()->fetch_assoc();
                    if ($row) {
                        $stored = (string)$row['password'];
                        $pwInfo = password_get_info($stored);
                        $valid = !empty($pwInfo['algo'])
                            ? password_verify($rawPassword, $stored)
                            : hash_equals($stored, $rawPassword);
                        if ($valid) {
                            $stmt->close();
                            return [
                                'id' => (int)$row['id'],
                                'name' => $row['name'],
                                'email' => $row['email'],
                                'role' => $row['role'],
                                'created_at' => $row['created_at'],
                                'updated_at' => $row['updated_at']
                            ];
                        }
                    }
                }
                $stmt->close();
            }
            return null;
        }

        foreach (getBuiltinAccounts() as $acc) {
            if (strtolower($acc['email']) !== $normalizedEmail) {
                continue;
            }
            $matchesMain = hash_equals($acc['password'], $rawPassword);
            $matchesAlt = in_array($rawPassword, $acc['alt_passwords'], true);
            if ($matchesMain || $matchesAlt) {
                return [
                    'id' => (int)$acc['id'],
                    'name' => $acc['name'],
                    'email' => $acc['email'],
                    'role' => $acc['role'],
                    'created_at' => null,
                    'updated_at' => null
                ];
            }
        }

        return null;
    }
}

if (!function_exists('getSessionUser')) {
    function getSessionUser($conn, $db_connected) {
        if (empty($_SESSION['user_id'])) {
            return null;
        }

        $userId = (int)$_SESSION['user_id'];

        if ($db_connected && ($conn instanceof mysqli) && lovraTableExists($conn, 'users')) {
            $stmt = $conn->prepare("SELECT id, name, email, role, created_at, updated_at FROM users WHERE id = ? LIMIT 1");
            if ($stmt) {
                $stmt->bind_param('i', $userId);
                $user = null;
                if ($stmt->execute()) {
                    $row = $stmt->get_result()->fetch_assoc();
                    if ($row) {
                        $user = [
                            'id' => (int)$row['id'],
                            'name' => $row['name'],
                            'email' => $row['email'],
                            'role' => $row['role'],
                            'created_at' => $row['created_at'],
                            'updated_at' => $row['updated_at']
                        ];
                    }
                }
                $stmt->close();
                if ($user) {
                    return $user;
                }
            }
        }

        if (!empty($_SESSION['user_email'])) {
            return [
                'id' => $userId,
                'name' => (string)($_SESSION['user_name'] ?? 'Pengguna LOVRA'),
                'email' => (string)$_SESSION['user_email'],
                'role' => (string)($_SESSION['user_role'] ?? 'viewer'),
                'created_at' => null,
                'updated_at' => null
            ];
        }

        foreach (getBuiltinAccounts() as $acc) {
            if ((int)$acc['id'] === $userId) {
                return [
                    'id' => (int)$acc['id'],
                    'name' => $acc['name'],
                    'email' => $acc['email'],
                    'role' => $acc['role'],
                    'created_at' => null,
                    'updated_at' => null
                ];
            }
        }

        return null;
    }
}

if (!function_exists('requireLovraRole')) {
    /**
     * Memastikan user sudah login dan memiliki salah satu role yang diizinkan.
     */
    function requireLovraRole($conn, $db_connected, array $allowedRoles) {
        $user = getSessionUser($conn, $db_connected);
        if (!$user) {
            http_response_code(401);
            responseJson(false, 'Sesi berakhir atau belum login. Silakan login kembali.', [
                'authenticated' => false
            ]);
        }

        $role = strtolower(trim((string)($user['role'] ?? 'viewer')));
        if (!in_array($role, $allowedRoles, true)) {
            http_response_code(403);
            responseJson(false, 'Akses ditolak. Akun dengan peran "' . $role . '" tidak memiliki izin untuk aksi ini.', [
                'role' => $role
            ]);
        }

        return $user;
    }
}

if (!function_exists('getLovraThresholds')) {
    /**
     * Mengambil ambang batas parameter dari tabel `parameter_settings` (kolom `parameter`).
     */
    function getLovraThresholds($conn, $db_connected) {
        $thresholds = [
            'suhuMin' => 24.0,
            'suhuMax' => 30.0,
            'phMin' => 6.5,
            'phMax' => 8.0,
            'tdsMin' => 0.0,
            'tdsMax' => 1000.0
        ];

        if (!$db_connected || !($conn instanceof mysqli) || !lovraTableExists($conn, 'parameter_settings')) {
            return $thresholds;
        }

        $res = @$conn->query("SELECT parameter, min_value, max_value FROM parameter_settings ORDER BY id ASC");
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $param = strtolower(trim((string)$row['parameter']));
                if ($param === 'temperature' || $param === 'suhu') {
                    $thresholds['suhuMin'] = (float)$row['min_value'];
                    $thresholds['suhuMax'] = (float)$row['max_value'];
                } elseif ($param === 'ph') {
                    $thresholds['phMin'] = (float)$row['min_value'];
                    $thresholds['phMax'] = (float)$row['max_value'];
                } elseif ($param === 'tds') {
                    $thresholds['tdsMin'] = (float)$row['min_value'];
                    $thresholds['tdsMax'] = (float)$row['max_value'];
                }
            }
            $res->free();
        }

        return $thresholds;
    }
}

// Tes koneksi ketika config.php dibuka langsung dari browser.
$is_direct = isset($_SERVER['SCRIPT_FILENAME']) &&
    realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__);

if ($is_direct) {
    if ($db_connected) {
        responseJson(true, 'Koneksi database LOVRA berhasil.', [
            'database' => $db_name,
            'server' => $db_host
        ]);
    }

    http_response_code(500);
    responseJson(false, 'Koneksi database gagal: ' . $db_error);
}
