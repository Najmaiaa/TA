<?php
// Endpoint: daftar peringatan (`alerts`) dan penghapusan alert dari database 'lovra'.
require_once __DIR__ . '/config.php';

if (!$db_connected || !$conn) {
    http_response_code(503);
    responseJson(false, 'Database LOVRA tidak terhubung: ' . ($db_error ?? 'Kesalahan koneksi.'), [
        'db_connected' => false,
        'database' => $db_name ?? 'lovra'
    ]);
}

if (!lovraTableExists($conn, 'alerts')) {
    responseJson(true, "Tabel 'alerts' belum tersedia.", [
        'alerts' => [],
        'total' => 0,
        'db_connected' => true,
        'database' => $db_name
    ]);
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    requireLovraRole($conn, $db_connected, ['admin', 'operator']);

    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        $input = $_POST;
    }

    $action = strtolower(trim((string)($input['action'] ?? 'resolve')));
    $alertId = (int)($input['alert_id'] ?? $input['id'] ?? 0);

    if (in_array($action, ['resolve', 'delete', 'dismiss'], true) && $alertId > 0) {
        $stmt = $conn->prepare("DELETE FROM alerts WHERE id = ?");
        if (!$stmt) {
            http_response_code(500);
            responseJson(false, 'Gagal menyiapkan query hapus alert.');
        }
        $stmt->bind_param('i', $alertId);
        $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();

        responseJson(true, 'Peringatan berhasil diselesaikan dan dihapus.', [
            'alert_id' => $alertId,
            'deleted' => $affected > 0
        ]);
    }

    if ($action === 'clear') {
        $conn->query("DELETE FROM alerts");
        responseJson(true, 'Seluruh peringatan berhasil dibersihkan.', [
            'cleared' => true
        ]);
    }

    http_response_code(400);
    responseJson(false, 'Permintaan tidak valid. Kirim action=resolve|delete dengan alert_id, atau action=clear.');
}

$statusFilter = strtolower(trim((string)($_GET['status'] ?? 'all')));
$paramFilter = strtolower(trim((string)($_GET['parameter'] ?? 'all')));

$conditions = [];
$types = '';
$params = [];

if (in_array($statusFilter, ['high', 'low'], true)) {
    $conditions[] = 'status = ?';
    $types .= 's';
    $params[] = $statusFilter;
}
if (in_array($paramFilter, ['temperature', 'tds', 'ph'], true)) {
    $conditions[] = 'parameter = ?';
    $types .= 's';
    $params[] = $paramFilter;
}

$whereSql = $conditions ? ('WHERE ' . implode(' AND ', $conditions)) : '';
$sql = "
    SELECT id, parameter, status, value, message, created_at
    FROM alerts
    {$whereSql}
    ORDER BY created_at DESC, id DESC
    LIMIT 50
";

$alerts = [];
$stmt = $conn->prepare($sql);
if ($stmt) {
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    if ($stmt->execute()) {
        $res = $stmt->get_result();
        $paramLabels = [
            'temperature' => ['name' => 'Suhu', 'unit' => '°C'],
            'ph' => ['name' => 'pH', 'unit' => ''],
            'tds' => ['name' => 'TDS', 'unit' => 'ppm']
        ];
        while ($row = $res->fetch_assoc()) {
            $param = strtolower(trim((string)$row['parameter']));
            $meta = $paramLabels[$param] ?? ['name' => ucfirst($param), 'unit' => ''];
            $alerts[] = [
                'id' => (int)$row['id'],
                'parameter' => $param,
                'sensor_name' => $meta['name'],
                'sensor_type' => $param,
                'unit' => $meta['unit'],
                'status' => $row['status'],
                'alert_type' => $row['status'],
                'value' => (float)$row['value'],
                'parameter_value' => (float)$row['value'],
                'message' => $row['message'],
                'created_at' => $row['created_at']
            ];
        }
        $res->free();
    }
    $stmt->close();
}

responseJson(true, 'Data alert berhasil diambil.', [
    'alerts' => $alerts,
    'total' => count($alerts),
    'db_connected' => true,
    'database' => $db_name
]);
