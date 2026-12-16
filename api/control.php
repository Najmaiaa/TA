<?php
// Endpoint: pembacaan dan kontrol status valve (tabel `valve` pada database 'lovra').
require_once __DIR__ . '/config.php';

if (!$db_connected || !$conn) {
    http_response_code(503);
    responseJson(false, 'Database LOVRA tidak terhubung: ' . ($db_error ?? 'Kesalahan koneksi.'), [
        'db_connected' => false,
        'database' => $db_name ?? 'lovra'
    ]);
}

if (!lovraTableExists($conn, 'valve')) {
    http_response_code(500);
    responseJson(false, "Tabel 'valve' tidak ditemukan di database 'lovra'.");
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    requireLovraRole($conn, $db_connected, ['admin', 'operator']);

    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        $input = $_POST;
    }

    $id = isset($input['id']) && (int)$input['id'] > 0 ? (int)$input['id'] : 1;
    $status = isset($input['status']) ? strtoupper(trim((string)$input['status'])) : null;
    $allowedStatuses = ['OPEN', 'CLOSED', 'ON', 'OFF', 'ERROR', 'UNKNOWN'];

    if ($status === null || !in_array($status, $allowedStatuses, true)) {
        http_response_code(400);
        responseJson(false, 'Status valve tidak valid. Gunakan: OPEN, CLOSED, ON, OFF, ERROR, atau UNKNOWN.');
    }

    $exists = false;
    $chkStmt = $conn->prepare("SELECT id FROM valve WHERE id = ? LIMIT 1");
    if ($chkStmt) {
        $chkStmt->bind_param('i', $id);
        if ($chkStmt->execute()) {
            $resChk = $chkStmt->get_result();
            $exists = ($resChk && $resChk->num_rows > 0);
        }
        $chkStmt->close();
    }

    if ($exists) {
        $stmt = $conn->prepare("UPDATE valve SET status = ?, timestamp = NOW() WHERE id = ?");
        if (!$stmt) {
            http_response_code(500);
            responseJson(false, 'Gagal menyiapkan query update valve.');
        }
        $stmt->bind_param('si', $status, $id);
        $stmt->execute();
        $stmt->close();
    } else {
        $stmt = $conn->prepare("INSERT INTO valve (id, status, timestamp) VALUES (?, ?, NOW())");
        if (!$stmt) {
            http_response_code(500);
            responseJson(false, 'Gagal menyiapkan query insert valve.');
        }
        $stmt->bind_param('is', $id, $status);
        $stmt->execute();
        $stmt->close();
    }
}

$valves = [];
$actuators = [];
$res = $conn->query("SELECT id, status, timestamp FROM valve ORDER BY id ASC");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $vId = (int)$row['id'];
        $valves[] = [
            'id' => $vId,
            'status' => $row['status'],
            'timestamp' => $row['timestamp']
        ];
        $actuators[] = [
            'id' => $vId,
            'actuator_code' => 'VALVE-' . $vId,
            'actuator_name' => $vId === 1 ? 'Valve Utama RAS' : 'Valve #' . $vId,
            'actuator_type' => 'valve',
            'status' => $row['status'],
            'control_mode' => 'manual',
            'updated_at' => $row['timestamp']
        ];
    }
    $res->free();
}

if (empty($valves)) {
    $valves[] = ['id' => 1, 'status' => 'UNKNOWN', 'timestamp' => null];
    $actuators[] = [
        'id' => 1,
        'actuator_code' => 'VALVE-1',
        'actuator_name' => 'Valve Utama RAS',
        'actuator_type' => 'valve',
        'status' => 'UNKNOWN',
        'control_mode' => 'manual',
        'updated_at' => null
    ];
}

responseJson(true, "Status valve berhasil diambil dari database 'lovra'.", [
    'valve' => $valves[0],
    'valves' => $valves,
    'actuators' => $actuators,
    'total' => count($valves),
    'db_connected' => true,
    'database' => $db_name
]);
