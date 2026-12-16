<?php
// Endpoint: IoT ingest untuk mikrokontroler sensor ke database 'lovra'
require_once __DIR__ . '/config.php';

$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true);

if (!is_array($data)) {
    if (isset($argv[1])) {
        parse_str($argv[1], $cliArgs);
        $_REQUEST = array_merge($_REQUEST, $cliArgs);
    }
    $data = $_REQUEST;
}

if (!$db_connected || !$conn) {
    http_response_code(503);
    responseJson(false, 'Database LOVRA tidak terhubung: ' . ($db_error ?? 'Kesalahan koneksi.'), [
        'db_connected' => false,
        'database' => $db_name ?? 'lovra'
    ]);
}

$rawTemp = $data['temperature'] ?? $data['suhu'] ?? null;
$rawPh = $data['ph'] ?? null;
$rawTds = $data['tds'] ?? null;

$hasTemp = ($rawTemp !== null && $rawTemp !== '' && is_numeric($rawTemp));
$hasPh = ($rawPh !== null && $rawPh !== '' && is_numeric($rawPh));
$hasTds = ($rawTds !== null && $rawTds !== '' && is_numeric($rawTds));

if (!$hasTemp && !$hasPh && !$hasTds) {
    http_response_code(400);
    responseJson(false, 'Kirim setidaknya satu nilai numerik: temperature (atau suhu), ph, atau tds.');
}

// Ambil nilai terakhir untuk melengkapi parameter yang tidak dikirim (karena kolom NOT NULL)
$fallback = ['temperature' => 0.0, 'ph' => 7.0, 'tds' => 0.0];
if (lovraTableExists($conn, 'sensor_readings')) {
    $resPrev = $conn->query("SELECT temperature, ph, tds FROM sensor_readings ORDER BY recorded_at DESC, id DESC LIMIT 1");
    if ($resPrev) {
        if ($prev = $resPrev->fetch_assoc()) {
            $fallback['temperature'] = (float)$prev['temperature'];
            $fallback['ph'] = (float)$prev['ph'];
            $fallback['tds'] = (float)$prev['tds'];
        }
        $resPrev->free();
    }
}

$temperature = $hasTemp ? round((float)$rawTemp, 2) : $fallback['temperature'];
$ph = $hasPh ? round((float)$rawPh, 2) : $fallback['ph'];
$tds = $hasTds ? round((float)$rawTds, 2) : $fallback['tds'];

$thresholds = getLovraThresholds($conn, $db_connected);

$evalStatus = static function ($value, $min, $max) {
    if ($value > $max) return 'high';
    if ($value < $min) return 'low';
    return 'normal';
};

$tempStatus = $evalStatus($temperature, $thresholds['suhuMin'], $thresholds['suhuMax']);
$phStatus = $evalStatus($ph, $thresholds['phMin'], $thresholds['phMax']);
$tdsStatus = $evalStatus($tds, $thresholds['tdsMin'], $thresholds['tdsMax']);

$recordedAt = date('Y-m-d H:i:s');
$readingId = null;
$rawDataId = null;

if (lovraTableExists($conn, 'sensor_readings')) {
    $stmtIns = $conn->prepare("
        INSERT INTO sensor_readings
            (temperature, tds, ph, temperature_status, tds_status, ph_status, recorded_at)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    if (!$stmtIns) {
        http_response_code(500);
        responseJson(false, 'Gagal menyiapkan query insert sensor_readings: ' . $conn->error);
    }
    $stmtIns->bind_param('dddssss', $temperature, $tds, $ph, $tempStatus, $tdsStatus, $phStatus, $recordedAt);
    $stmtIns->execute();
    $readingId = $stmtIns->insert_id;
    $stmtIns->close();
}

if (lovraTableExists($conn, 'sensor_data')) {
    $stmtRaw = $conn->prepare("INSERT INTO sensor_data (temperature, tds, ph) VALUES (?, ?, ?)");
    if ($stmtRaw) {
        $stmtRaw->bind_param('ddd', $temperature, $tds, $ph);
        $stmtRaw->execute();
        $rawDataId = $stmtRaw->insert_id;
        $stmtRaw->close();
    }
}

// Catat alert untuk setiap parameter yang dikirim dan berada di luar batas aman
$createdAlerts = [];
if (lovraTableExists($conn, 'alerts')) {
    $checks = [
        ['sent' => $hasTemp, 'param' => 'temperature', 'label' => 'Temperature', 'val' => $temperature, 'status' => $tempStatus],
        ['sent' => $hasTds, 'param' => 'tds', 'label' => 'TDS', 'val' => $tds, 'status' => $tdsStatus],
        ['sent' => $hasPh, 'param' => 'ph', 'label' => 'pH', 'val' => $ph, 'status' => $phStatus]
    ];

    $stmtAlert = $conn->prepare("
        INSERT INTO alerts (parameter, status, value, message, created_at)
        VALUES (?, ?, ?, ?, ?)
    ");
    if ($stmtAlert) {
        foreach ($checks as $item) {
            if (!$item['sent'] || $item['status'] === 'normal') {
                continue;
            }
            $valFormatted = rtrim(rtrim(number_format($item['val'], 2, '.', ''), '0'), '.');
            $msg = "{$item['label']} {$item['status']}: {$valFormatted}";
            $stmtAlert->bind_param('ssdss', $item['param'], $item['status'], $item['val'], $msg, $recordedAt);
            $stmtAlert->execute();
            $createdAlerts[] = [
                'id' => $stmtAlert->insert_id,
                'parameter' => $item['param'],
                'status' => $item['status'],
                'value' => $item['val'],
                'message' => $msg
            ];
        }
        $stmtAlert->close();
    }
}

responseJson(true, "Data telemetri sensor berhasil disimpan ke database 'lovra'", [
    'reading_id' => $readingId,
    'sensor_data_id' => $rawDataId,
    'recorded_at' => $recordedAt,
    'temperature' => $temperature,
    'tds' => $tds,
    'ph' => $ph,
    'statuses' => [
        'temperature' => $tempStatus,
        'tds' => $tdsStatus,
        'ph' => $phStatus
    ],
    'alerts_created' => $createdAlerts,
    'db_connected' => true,
    'database' => $db_name
]);
