<?php
// API: pembacaan parameter sensor terbaru & status valve pada database 'lovra'.
require_once __DIR__ . '/config.php';

if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

if (!$db_connected || !$conn) {
    http_response_code(503);
    responseJson(false, 'Database LOVRA tidak terhubung: ' . ($db_error ?? 'Kesalahan koneksi.'), [
        'db_connected' => false,
        'database' => $db_name ?? 'lovra'
    ]);
}

$thresholds = getLovraThresholds($conn, $db_connected);

// Ambil pembacaan terbaru dari sensor_readings (atau sensor_data jika kosong/lebih baru)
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
        $ts1 = !empty($latestRow['recorded_at']) ? strtotime($latestRow['recorded_at']) : 0;
        $ts2 = !empty($latestRawRow['recorded_at']) ? strtotime($latestRawRow['recorded_at']) : 0;
        if ($ts2 > $ts1) {
            $useRaw = true;
        }
    }
}

$activeRow = $useRaw ? $latestRawRow : $latestRow;
$recordedAt = $activeRow['recorded_at'] ?? null;
$isOnline = ($recordedAt !== null && (time() - strtotime($recordedAt)) <= 300);

$paramConfigs = [
    [
        'id' => 1,
        'code' => 'SENS-TEMP',
        'name' => 'Sensor Suhu Air',
        'type' => 'temperature',
        'unit' => '°C',
        'col' => 'temperature',
        'status_col' => 'temperature_status',
        'min' => $thresholds['suhuMin'],
        'max' => $thresholds['suhuMax']
    ],
    [
        'id' => 2,
        'code' => 'SENS-PH',
        'name' => 'Sensor pH Air',
        'type' => 'ph',
        'unit' => 'pH',
        'col' => 'ph',
        'status_col' => 'ph_status',
        'min' => $thresholds['phMin'],
        'max' => $thresholds['phMax']
    ],
    [
        'id' => 3,
        'code' => 'SENS-TDS',
        'name' => 'Sensor TDS Air',
        'type' => 'tds',
        'unit' => 'ppm',
        'col' => 'tds',
        'status_col' => 'tds_status',
        'min' => $thresholds['tdsMin'],
        'max' => $thresholds['tdsMax']
    ]
];

$sensors = [];
foreach ($paramConfigs as $cfg) {
    $hasValue = ($activeRow !== null && $activeRow[$cfg['col']] !== null);
    $value = $hasValue ? (float)$activeRow[$cfg['col']] : null;
    $readingStatus = (!$useRaw && $activeRow !== null && isset($activeRow[$cfg['status_col']]))
        ? strtolower((string)$activeRow[$cfg['status_col']])
        : null;

    if (!$hasValue) {
        $displayStatus = 'Belum ada data';
    } elseif (
        ($readingStatus !== null && $readingStatus !== 'normal') ||
        $value < $cfg['min'] ||
        $value > $cfg['max']
    ) {
        $displayStatus = 'Peringatan';
    } else {
        $displayStatus = 'Normal';
    }

    $sensors[] = [
        'sensor_id' => $cfg['id'],
        'sensor_code' => $cfg['code'],
        'sensor_name' => $cfg['name'],
        'sensor_type' => $cfg['type'],
        'unit' => $cfg['unit'],
        'sensor_status' => 'active',
        'device_code' => 'LOVRA-RAS',
        'device_name' => 'Sistem RAS LOVRA',
        'device_status' => $isOnline ? 'online' : 'offline',
        'value' => $value,
        'reading_status' => $readingStatus ?? 'normal',
        'min_value' => $cfg['min'],
        'max_value' => $cfg['max'],
        'recorded_at' => $recordedAt,
        'status' => $displayStatus
    ];
}

// Ambil daftar valve dari tabel valve
$actuators = [];
if (lovraTableExists($conn, 'valve')) {
    $valveRes = $conn->query("SELECT id, status, timestamp FROM valve ORDER BY id ASC");
    if ($valveRes) {
        while ($v = $valveRes->fetch_assoc()) {
            $vId = (int)$v['id'];
            $actuators[] = [
                'id' => $vId,
                'actuator_code' => 'VALVE-' . $vId,
                'actuator_name' => $vId === 1 ? 'Valve Utama RAS' : 'Valve #' . $vId,
                'actuator_type' => 'valve',
                'status' => $v['status'],
                'control_mode' => 'manual',
                'updated_at' => $v['timestamp']
            ];
        }
        $valveRes->free();
    }
}

if (empty($actuators)) {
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

responseJson(true, 'Data monitoring berhasil diambil.', [
    'sensors' => $sensors,
    'total_sensors' => count($sensors),
    'actuators' => $actuators,
    'db_connected' => true,
    'database' => $db_name
]);
