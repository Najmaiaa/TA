<?php
/**
 * LOVRA - API riwayat pembacaan sensor.
 *
 * Parameter:
 *   range=24h|7d|30d
 *
 * Data grafik, statistik, dan tabel diambil dari tabel `sensor_readings`
 * (dengan fallback ke `sensor_data` bila diperlukan) pada database `lovra`.
 */

require_once __DIR__ . '/config.php';

if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if (empty($db_connected) || !($conn instanceof mysqli)) {
    http_response_code(503);
    responseJson(false, 'Database LOVRA tidak dapat dihubungi.', [
        'db_connected' => false,
        'database' => $db_name ?? 'lovra'
    ]);
}

// ------------------------------------------------------------
// 1. Validasi filter periode
// ------------------------------------------------------------
$rangeInput = strtolower(trim((string)($_GET['range'] ?? '24h')));

$rangeAliases = [
    '24h' => '24h',
    '1d' => '24h',
    'hari' => '24h',
    '1hari' => '24h',
    '7d' => '7d',
    '1w' => '7d',
    'minggu' => '7d',
    '1minggu' => '7d',
    'week' => '7d',
    '30d' => '30d',
    '1m' => '30d',
    'bulan' => '30d',
    '1bulan' => '30d',
    'month' => '30d'
];

$range = $rangeAliases[$rangeInput] ?? '24h';

$rangeHours = [
    '24h' => 24,
    '7d' => 168,
    '30d' => 720
];
$hours = $rangeHours[$range];

$hasSensorReadings = lovraTableExists($conn, 'sensor_readings');
$hasSensorData = lovraTableExists($conn, 'sensor_data');

if (!$hasSensorReadings && !$hasSensorData) {
    responseJson(true, 'Tabel riwayat sensor belum tersedia.', [
        'range' => $range,
        'labels' => [],
        'series' => ['suhu' => [], 'ph' => [], 'tds' => []],
        'stats' => [
            'suhu' => ['avg' => '-', 'min' => '-', 'max' => '-', 'range' => '-', 'count' => 0],
            'ph' => ['avg' => '-', 'min' => '-', 'max' => '-', 'range' => '-', 'count' => 0],
            'tds' => ['avg' => '-', 'min' => '-', 'max' => '-', 'range' => '-', 'count' => 0]
        ],
        'logs' => [],
        'total_logs' => 0,
        'db_connected' => true,
        'database' => $db_name
    ]);
}

// Pilih sumber tabel: sensor_readings utama, fallback ke sensor_data jika sensor_readings kosong
$sourceTable = 'sensor_readings';
$timeColumn = 'recorded_at';
if (!$hasSensorReadings && $hasSensorData) {
    $sourceTable = 'sensor_data';
    $timeColumn = 'created_at';
} elseif ($hasSensorReadings && $hasSensorData) {
    $cntRes = $conn->query("SELECT COUNT(*) AS cnt FROM sensor_readings WHERE recorded_at >= DATE_SUB(NOW(), INTERVAL {$hours} HOUR)");
    $cntRow = $cntRes ? $cntRes->fetch_assoc() : null;
    if ($cntRes) $cntRes->free();
    if (!$cntRow || (int)$cntRow['cnt'] === 0) {
        $rawCntRes = $conn->query("SELECT COUNT(*) AS cnt FROM sensor_data WHERE created_at >= DATE_SUB(NOW(), INTERVAL {$hours} HOUR)");
        $rawCntRow = $rawCntRes ? $rawCntRes->fetch_assoc() : null;
        if ($rawCntRes) $rawCntRes->free();
        if ($rawCntRow && (int)$rawCntRow['cnt'] > 0) {
            $sourceTable = 'sensor_data';
            $timeColumn = 'created_at';
        }
    }
}

$dateSql = "{$timeColumn} >= DATE_SUB(NOW(), INTERVAL {$hours} HOUR)
            AND {$timeColumn} <= NOW()";

if ($range === '24h') {
    $bucketExpression = "FROM_UNIXTIME(FLOOR(UNIX_TIMESTAMP({$timeColumn}) / 600) * 600)";
    $labelFormat = 'H:i';
} elseif ($range === '7d') {
    $bucketExpression = "FROM_UNIXTIME(FLOOR(UNIX_TIMESTAMP({$timeColumn}) / 3600) * 3600)";
    $labelFormat = 'd/m H:i';
} else {
    $bucketExpression = "DATE({$timeColumn})";
    $labelFormat = 'd/m';
}

try {
    // --------------------------------------------------------
    // 2. Data grafik
    // --------------------------------------------------------
    $chartSql = "
        SELECT
            {$bucketExpression} AS time_bucket,
            AVG(temperature) AS suhu,
            AVG(ph) AS ph,
            AVG(tds) AS tds
        FROM {$sourceTable}
        WHERE {$dateSql}
        GROUP BY time_bucket
        ORDER BY time_bucket ASC
    ";

    $chartResult = $conn->query($chartSql);
    if (!$chartResult) {
        throw new RuntimeException('Query grafik riwayat gagal dijalankan: ' . $conn->error);
    }

    $labels = [];
    $series = [
        'suhu' => [],
        'ph' => [],
        'tds' => []
    ];

    while ($row = $chartResult->fetch_assoc()) {
        $bucketTime = strtotime($row['time_bucket']);
        $labels[] = date($labelFormat, $bucketTime);

        $series['suhu'][] = $row['suhu'] !== null ? round((float)$row['suhu'], 2) : null;
        $series['ph'][] = $row['ph'] !== null ? round((float)$row['ph'], 2) : null;
        $series['tds'][] = $row['tds'] !== null ? round((float)$row['tds'], 2) : null;
    }
    $chartResult->free();

    // --------------------------------------------------------
    // 3. Statistik dari seluruh pembacaan asli
    // --------------------------------------------------------
    $statsSql = "
        SELECT
            COUNT(*) AS reading_count,
            AVG(temperature) AS avg_suhu,
            MIN(temperature) AS min_suhu,
            MAX(temperature) AS max_suhu,
            AVG(ph) AS avg_ph,
            MIN(ph) AS min_ph,
            MAX(ph) AS max_ph,
            AVG(tds) AS avg_tds,
            MIN(tds) AS min_tds,
            MAX(tds) AS max_tds
        FROM {$sourceTable}
        WHERE {$dateSql}
    ";

    $statsResult = $conn->query($statsSql);
    if (!$statsResult) {
        throw new RuntimeException('Query statistik riwayat gagal dijalankan: ' . $conn->error);
    }

    $stats = [
        'suhu' => ['avg' => '-', 'min' => '-', 'max' => '-', 'range' => '-', 'count' => 0],
        'ph' => ['avg' => '-', 'min' => '-', 'max' => '-', 'range' => '-', 'count' => 0],
        'tds' => ['avg' => '-', 'min' => '-', 'max' => '-', 'range' => '-', 'count' => 0]
    ];

    $sRow = $statsResult->fetch_assoc();
    $statsResult->free();

    $readingCount = $sRow ? (int)$sRow['reading_count'] : 0;
    if ($readingCount > 0) {
        $metricConfig = [
            'suhu' => ['unit' => ' °C', 'decimals' => 1],
            'ph' => ['unit' => '', 'decimals' => 2],
            'tds' => ['unit' => ' ppm', 'decimals' => 0]
        ];
        foreach ($metricConfig as $key => $cfg) {
            $avgVal = $sRow['avg_' . $key];
            $minVal = $sRow['min_' . $key];
            $maxVal = $sRow['max_' . $key];
            if ($avgVal === null) continue;

            $decimals = $cfg['decimals'];
            $unit = $cfg['unit'];
            $fmt = static function ($v) use ($decimals) {
                return number_format((float)$v, $decimals, '.', '');
            };

            $stats[$key] = [
                'avg' => $fmt($avgVal) . $unit,
                'min' => $fmt($minVal) . $unit,
                'max' => $fmt($maxVal) . $unit,
                'range' => $fmt($minVal) . ' - ' . $fmt($maxVal) . $unit,
                'count' => $readingCount
            ];
        }
    }

    // --------------------------------------------------------
    // 4. Tabel log riwayat pembacaan (per menit)
    // --------------------------------------------------------
    $thresholds = getLovraThresholds($conn, $db_connected);
    $warningExpr = ($sourceTable === 'sensor_readings')
        ? "SUM(CASE WHEN temperature_status <> 'normal' OR ph_status <> 'normal' OR tds_status <> 'normal' THEN 1 ELSE 0 END)"
        : "SUM(CASE WHEN temperature < {$thresholds['suhuMin']} OR temperature > {$thresholds['suhuMax']} OR ph < {$thresholds['phMin']} OR ph > {$thresholds['phMax']} OR tds < {$thresholds['tdsMin']} OR tds > {$thresholds['tdsMax']} THEN 1 ELSE 0 END)";

    $logSql = "
        SELECT
            MAX({$timeColumn}) AS recorded_at,
            AVG(temperature) AS suhu,
            AVG(ph) AS ph,
            AVG(tds) AS tds,
            {$warningExpr} AS warning_count
        FROM {$sourceTable}
        WHERE {$dateSql}
        GROUP BY DATE_FORMAT({$timeColumn}, '%Y-%m-%d %H:%i')
        ORDER BY MAX({$timeColumn}) DESC
        LIMIT 100
    ";

    $logResult = $conn->query($logSql);
    if (!$logResult) {
        throw new RuntimeException('Query tabel riwayat gagal dijalankan: ' . $conn->error);
    }

    $logs = [];
    while ($row = $logResult->fetch_assoc()) {
        $status = ((int)$row['warning_count'] > 0) ? 'Peringatan' : 'Normal';

        $logs[] = [
            'time' => date('H:i:s', strtotime($row['recorded_at'])),
            'date' => date('Y-m-d', strtotime($row['recorded_at'])),
            'suhu' => $row['suhu'] !== null ? number_format((float)$row['suhu'], 1) . ' °C' : '-',
            'ph' => $row['ph'] !== null ? number_format((float)$row['ph'], 2) : '-',
            'tds' => $row['tds'] !== null ? number_format((float)$row['tds'], 0) . ' ppm' : '-',
            'status' => $status
        ];
    }
    $logResult->free();

    $parametersList = [
        ['id' => 'temperature', 'sensor_code' => 'TEMP', 'sensor_name' => 'Suhu Air', 'sensor_type' => 'temperature'],
        ['id' => 'ph', 'sensor_code' => 'PH', 'sensor_name' => 'pH Air', 'sensor_type' => 'ph'],
        ['id' => 'tds', 'sensor_code' => 'TDS', 'sensor_name' => 'TDS Air', 'sensor_type' => 'tds']
    ];

    responseJson(true, 'Riwayat sensor berhasil diambil.', [
        'range' => $range,
        'source_table' => $sourceTable,
        'sensors' => $parametersList,
        'labels' => $labels,
        'series' => $series,
        'stats' => $stats,
        'logs' => $logs,
        'total_logs' => count($logs),
        'db_connected' => true,
        'database' => $db_name
    ]);
} catch (Throwable $error) {
    error_log('[LOVRA history.php] ' . $error->getMessage());
    http_response_code(500);
    responseJson(false, 'Terjadi kesalahan saat mengambil data riwayat.', [
        'db_connected' => true,
        'database' => $db_name ?? null
    ]);
}
