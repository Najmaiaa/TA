<?php
// Endpoint: pembacaan sensor terbaru, threshold, status valve, dan alert dari database 'lovra'.
require_once __DIR__ . '/config.php';

if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

if (empty($db_connected) || !($conn instanceof mysqli)) {
    http_response_code(503);
    responseJson(false, 'Database LOVRA tidak dapat dihubungi: ' . ($db_error ?? 'Kesalahan koneksi.'), [
        'db_connected' => false,
        'database' => $db_name ?? 'lovra'
    ]);
}

$result = [
    'suhu' => null,
    'ph' => null,
    'tds' => null,
    'status' => 'Belum ada data',
    'recorded_at' => null
];

$thresholds = getLovraThresholds($conn, $db_connected);
$dbAlerts = [];
$isOnline = false;
$lastSeenText = 'Belum ada data';
$latestTimestamp = null;
$hasAbnormalReading = false;
$readingStatuses = [
    'temperature' => null,
    'ph' => null,
    'tds' => null
];

// 1. Ambil pembacaan terbaru dari tabel sensor_readings (atau fallback dari sensor_data jika lebih baru)
$latestRow = null;
if (lovraTableExists($conn, 'sensor_readings')) {
    $res = $conn->query("
        SELECT id, temperature, tds, ph, temperature_status, tds_status, ph_status, recorded_at
        FROM sensor_readings
        ORDER BY recorded_at DESC, id DESC
        LIMIT 1
    ");
    if ($res) {
        $latestRow = $res->fetch_assoc() ?: null;
        $res->free();
    }
}

$latestRawRow = null;
if (lovraTableExists($conn, 'sensor_data')) {
    $resRaw = $conn->query("
        SELECT id, temperature, tds, ph, created_at AS recorded_at
        FROM sensor_data
        ORDER BY created_at DESC, id DESC
        LIMIT 1
    ");
    if ($resRaw) {
        $latestRawRow = $resRaw->fetch_assoc() ?: null;
        $resRaw->free();
    }
}

$useRaw = false;
if ($latestRawRow !== null) {
    if ($latestRow === null) {
        $useRaw = true;
    } else {
        $tsReadings = !empty($latestRow['recorded_at']) ? strtotime($latestRow['recorded_at']) : 0;
        $tsRaw = !empty($latestRawRow['recorded_at']) ? strtotime($latestRawRow['recorded_at']) : 0;
        if ($tsRaw > $tsReadings) {
            $useRaw = true;
        }
    }
}

$activeRow = $useRaw ? $latestRawRow : $latestRow;
if ($activeRow !== null) {
    $result['suhu'] = $activeRow['temperature'] !== null ? (float)$activeRow['temperature'] : null;
    $result['ph'] = $activeRow['ph'] !== null ? (float)$activeRow['ph'] : null;
    $result['tds'] = $activeRow['tds'] !== null ? (float)$activeRow['tds'] : null;
    $result['recorded_at'] = $activeRow['recorded_at'] ?? null;

    if (!$useRaw) {
        $readingStatuses['temperature'] = $activeRow['temperature_status'] ?? null;
        $readingStatuses['ph'] = $activeRow['ph_status'] ?? null;
        $readingStatuses['tds'] = $activeRow['tds_status'] ?? null;
        if (
            ($readingStatuses['temperature'] && $readingStatuses['temperature'] !== 'normal') ||
            ($readingStatuses['ph'] && $readingStatuses['ph'] !== 'normal') ||
            ($readingStatuses['tds'] && $readingStatuses['tds'] !== 'normal')
        ) {
            $hasAbnormalReading = true;
        }
    }

    if (!empty($result['recorded_at'])) {
        $latestTimestamp = strtotime($result['recorded_at']);
    }
}

// 2. Hitung status online & waktu terakhir data masuk (online jika ada data dalam 5 menit terakhir)
$serverEpoch = time();
$secondsAgo = null;
if ($latestTimestamp !== null) {
    $secondsAgo = max(0, $serverEpoch - $latestTimestamp);
    $isOnline = ($secondsAgo <= 300);

    if ($secondsAgo < 60) {
        $lastSeenText = $secondsAgo . ' Detik lalu';
    } elseif ($secondsAgo < 3600) {
        $lastSeenText = floor($secondsAgo / 60) . ' Menit lalu';
    } elseif ($secondsAgo < 86400) {
        $lastSeenText = floor($secondsAgo / 3600) . ' Jam lalu';
    } else {
        $lastSeenText = date('d/m/Y H:i:s', $latestTimestamp);
    }
}

// 3. Ambil status valve terbaru dari tabel valve
$latestValve = null;
if (lovraTableExists($conn, 'valve')) {
    $valveRes = $conn->query("SELECT id, status, timestamp FROM valve ORDER BY id DESC LIMIT 1");
    if ($valveRes) {
        if ($v = $valveRes->fetch_assoc()) {
            $latestValve = [
                'id' => (int)$v['id'],
                'status' => $v['status'],
                'timestamp' => $v['timestamp']
            ];
        }
        $valveRes->free();
    }
}

// 4. Ambil daftar alert terbaru dari tabel alerts
if (lovraTableExists($conn, 'alerts')) {
    $alertRes = $conn->query("
        SELECT id, parameter, status, value, message, created_at
        FROM alerts
        ORDER BY created_at DESC, id DESC
        LIMIT 20
    ");
    if ($alertRes) {
        $paramLabels = [
            'temperature' => ['name' => 'Suhu', 'unit' => '°C'],
            'ph' => ['name' => 'pH', 'unit' => ''],
            'tds' => ['name' => 'TDS', 'unit' => 'ppm']
        ];
        $page = 1;
        while ($a = $alertRes->fetch_assoc()) {
            $param = strtolower(trim((string)$a['parameter']));
            $meta = $paramLabels[$param] ?? ['name' => ucfirst($param), 'unit' => ''];
            $unit = $meta['unit'] !== '' ? (' ' . $meta['unit']) : '';
            $valFormatted = rtrim(rtrim(number_format((float)$a['value'], 2, '.', ''), '0'), '.');
            $typeLabel = ($a['status'] === 'high') ? 'Melebihi batas' : 'Di bawah batas';

            $dbAlerts[] = [
                'page' => $page++,
                'id' => (int)$a['id'],
                'parameter' => $param,
                'title' => $a['message'],
                'subtitle' => $meta['name'] . ' · Nilai ' . $valFormatted . $unit . ' (' . $typeLabel . ') · ' . date('d/m H:i', strtotime($a['created_at'])),
                'message' => $a['message'],
                'alert_type' => $a['status'],
                'status' => $a['status'],
                'parameter_value' => (float)$a['value'],
                'value' => (float)$a['value'],
                'sensor_name' => $meta['name'],
                'sensor_type' => $param,
                'unit' => $meta['unit'],
                'severity' => 'warning',
                'created_at' => $a['created_at']
            ];
        }
        $alertRes->free();
    }
}

// 5. Evaluasi status metrik saat ini berdasarkan parameter_settings
$metricStatus = [
    'suhu' => $result['suhu'] === null
        ? 'Belum ada data'
        : (($result['suhu'] > $thresholds['suhuMax'] || $result['suhu'] < $thresholds['suhuMin']) ? 'Peringatan' : 'Normal'),
    'ph' => $result['ph'] === null
        ? 'Belum ada data'
        : (($result['ph'] > $thresholds['phMax'] || $result['ph'] < $thresholds['phMin']) ? 'Peringatan' : 'Normal'),
    'tds' => $result['tds'] === null
        ? 'Belum ada data'
        : ($result['tds'] > $thresholds['tdsMax'] ? 'Tinggi' : ($result['tds'] < $thresholds['tdsMin'] ? 'Rendah' : 'Normal'))
];

$hasAnyReading = ($result['suhu'] !== null || $result['ph'] !== null || $result['tds'] !== null);
if ($hasAnyReading) {
    $hasWarning = $hasAbnormalReading
        || $metricStatus['suhu'] === 'Peringatan'
        || $metricStatus['ph'] === 'Peringatan'
        || in_array($metricStatus['tds'], ['Tinggi', 'Rendah'], true);
    $result['status'] = $hasWarning ? 'Peringatan' : 'Normal';
}

responseJson(true, "Data sensor terbaru berhasil diambil dari database 'lovra'", $result, [
    'online' => $isOnline,
    'last_update' => $lastSeenText,
    'data_epoch' => $latestTimestamp,
    'server_epoch' => $serverEpoch,
    'seconds_ago' => $secondsAgo,
    'reading_statuses' => $readingStatuses,
    'metric_status' => $metricStatus,
    'thresholds' => $thresholds,
    'valve' => $latestValve,
    'alerts' => $dbAlerts,
    'db_connected' => true,
    'database' => $db_name
]);
