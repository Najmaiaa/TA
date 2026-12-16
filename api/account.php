<?php
// Endpoint: data akun pengguna yang sedang login, status valve, dan riwayat alert terbaru dari database 'lovra'.
require_once __DIR__ . '/config.php';

if (!$db_connected || !$conn) {
    http_response_code(503);
    responseJson(false, 'Database LOVRA tidak terhubung: ' . ($db_error ?? 'Kesalahan koneksi.'), [
        'db_connected' => false,
        'database' => $db_name ?? 'lovra'
    ]);
}

$activeUser = getSessionUser($conn, $db_connected);
if (!$activeUser) {
    http_response_code(401);
    responseJson(false, 'Sesi berakhir atau belum login. Silakan login kembali.', [
        'authenticated' => false
    ]);
}

$valves = [];
if (lovraTableExists($conn, 'valve')) {
    $resValve = $conn->query("SELECT id, status, timestamp FROM valve ORDER BY id ASC");
    if ($resValve) {
        while ($row = $resValve->fetch_assoc()) {
            $vId = (int)$row['id'];
            $valves[] = [
                'id' => $vId,
                'name' => $vId === 1 ? 'Valve Utama RAS' : 'Valve #' . $vId,
                'status' => $row['status'],
                'timestamp' => $row['timestamp']
            ];
        }
        $resValve->free();
    }
}

$recentAlerts = [];
if (lovraTableExists($conn, 'alerts')) {
    $resAlerts = $conn->query("
        SELECT id, parameter, status, value, message, created_at
        FROM alerts
        ORDER BY created_at DESC, id DESC
        LIMIT 15
    ");
    if ($resAlerts) {
        while ($row = $resAlerts->fetch_assoc()) {
            $recentAlerts[] = [
                'id' => (int)$row['id'],
                'parameter' => $row['parameter'],
                'status' => $row['status'],
                'value' => (float)$row['value'],
                'message' => $row['message'],
                'created_at' => $row['created_at']
            ];
        }
        $resAlerts->free();
    }
}

responseJson(true, 'Data akun dan sistem berhasil diambil.', [
    'active_user' => $activeUser,
    'valves' => $valves,
    'recent_alerts' => $recentAlerts,
    'db_connected' => true,
    'database' => $db_name
]);
