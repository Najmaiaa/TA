<?php
// Endpoint: get & update threshold settings in Lovra database (`parameter_settings` per `parameter`)
require_once __DIR__ . '/config.php';

$settingsFile = __DIR__ . '/settings_store.json';

$defaultSettings = [
    'suhuMin' => 24.0,
    'suhuMax' => 30.0,
    'phMin' => 6.5,
    'phMax' => 8.0,
    'tdsMin' => 0.0,
    'tdsMax' => 1000.0
];

function loadParameterSettingsFromDb($conn, $defaults) {
    $summary = $defaults;
    $parameters = [];

    $metaMap = [
        'temperature' => ['label' => 'Suhu Air', 'unit' => '°C'],
        'ph' => ['label' => 'pH Air', 'unit' => 'pH'],
        'tds' => ['label' => 'TDS Air', 'unit' => 'ppm']
    ];

    if (!lovraTableExists($conn, 'parameter_settings')) {
        return [$summary, $parameters];
    }

    $res = $conn->query("
        SELECT id, parameter, min_value, max_value, updated_at
        FROM parameter_settings
        ORDER BY id ASC
    ");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $param = strtolower(trim((string)$row['parameter']));
            $minVal = (float)$row['min_value'];
            $maxVal = (float)$row['max_value'];
            $meta = $metaMap[$param] ?? ['label' => ucfirst($param), 'unit' => ''];

            $parameters[] = [
                'id' => (int)$row['id'],
                'parameter' => $param,
                'label' => $meta['label'],
                'unit' => $meta['unit'],
                'min_value' => $minVal,
                'max_value' => $maxVal,
                'updated_at' => $row['updated_at']
            ];

            if ($param === 'temperature' || $param === 'suhu') {
                $summary['suhuMin'] = $minVal;
                $summary['suhuMax'] = $maxVal;
            } elseif ($param === 'ph') {
                $summary['phMin'] = $minVal;
                $summary['phMax'] = $maxVal;
            } elseif ($param === 'tds') {
                $summary['tdsMin'] = $minVal;
                $summary['tdsMax'] = $maxVal;
            }
        }
        $res->free();
    }

    return [$summary, $parameters];
}

$parameterSettings = [];
if ($db_connected && $conn) {
    [$defaultSettings, $parameterSettings] = loadParameterSettingsFromDb($conn, $defaultSettings);
} elseif (file_exists($settingsFile)) {
    $saved = json_decode(file_get_contents($settingsFile), true);
    if (is_array($saved)) {
        $defaultSettings = array_merge($defaultSettings, $saved);
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    requireLovraRole($conn, $db_connected, ['admin']);

    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        $input = $_POST;
    }

    if (!$db_connected || !$conn) {
        http_response_code(503);
        responseJson(false, 'Database LOVRA tidak terhubung: ' . ($db_error ?? 'Kesalahan koneksi.'), null, [
            'db_connected' => false,
            'database' => $db_name ?? 'lovra'
        ]);
    }

    $upsertStmt = $conn->prepare("
        INSERT INTO parameter_settings (parameter, min_value, max_value)
        VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE
            min_value = VALUES(min_value),
            max_value = VALUES(max_value)
    ");

    if (!$upsertStmt) {
        http_response_code(500);
        responseJson(false, 'Gagal menyiapkan query pengaturan: ' . $conn->error);
    }

    $normalizeParam = static function ($rawParam) {
        $p = strtolower(trim((string)$rawParam));
        if ($p === 'suhu') return 'temperature';
        return $p;
    };

    // Mode 1: Update satu parameter spesifik (berdasarkan `parameter` atau `id`)
    if ((isset($input['parameter']) || isset($input['id'])) && isset($input['min_value']) && isset($input['max_value'])) {
        $paramName = isset($input['parameter']) ? $normalizeParam($input['parameter']) : '';
        if ($paramName === '' && isset($input['id'])) {
            $idLookup = (int)$input['id'];
            $stmtFind = $conn->prepare("SELECT parameter FROM parameter_settings WHERE id = ? LIMIT 1");
            if ($stmtFind) {
                $stmtFind->bind_param('i', $idLookup);
                if ($stmtFind->execute() && ($rowFind = $stmtFind->get_result()->fetch_assoc())) {
                    $paramName = $normalizeParam($rowFind['parameter']);
                }
                $stmtFind->close();
            }
        }

        $minVal = (float)$input['min_value'];
        $maxVal = (float)$input['max_value'];

        if (!in_array($paramName, ['temperature', 'ph', 'tds'], true) || $minVal >= $maxVal) {
            $upsertStmt->close();
            http_response_code(400);
            responseJson(false, 'Parameter tidak valid atau nilai minimum harus lebih kecil dari maksimum.');
        }

        $upsertStmt->bind_param('sdd', $paramName, $minVal, $maxVal);
        $upsertStmt->execute();
    }
    // Mode 2: Batch array per parameter
    elseif (isset($input['parameter_settings']) && is_array($input['parameter_settings'])) {
        foreach ($input['parameter_settings'] as $item) {
            $paramName = $normalizeParam($item['parameter'] ?? '');
            $minVal = (float)($item['min_value'] ?? 0);
            $maxVal = (float)($item['max_value'] ?? 0);
            if (in_array($paramName, ['temperature', 'ph', 'tds'], true) && $minVal < $maxVal) {
                $upsertStmt->bind_param('sdd', $paramName, $minVal, $maxVal);
                $upsertStmt->execute();
            }
        }
    }
    // Mode 3: Global (suhuMin/Max, phMin/Max, tdsMin/Max)
    else {
        if (isset($input['suhuMin'])) $defaultSettings['suhuMin'] = (float)$input['suhuMin'];
        if (isset($input['suhuMax'])) $defaultSettings['suhuMax'] = (float)$input['suhuMax'];
        if (isset($input['phMin'])) $defaultSettings['phMin'] = (float)$input['phMin'];
        if (isset($input['phMax'])) $defaultSettings['phMax'] = (float)$input['phMax'];
        if (isset($input['tdsMin'])) $defaultSettings['tdsMin'] = (float)$input['tdsMin'];
        if (isset($input['tdsMax'])) $defaultSettings['tdsMax'] = (float)$input['tdsMax'];

        if ($defaultSettings['suhuMin'] >= $defaultSettings['suhuMax'] ||
            $defaultSettings['phMin'] >= $defaultSettings['phMax'] ||
            $defaultSettings['tdsMin'] >= $defaultSettings['tdsMax']) {
            $upsertStmt->close();
            http_response_code(400);
            responseJson(false, 'Nilai batas minimum harus lebih kecil dari nilai maksimum.');
        }

        $typeRanges = [
            'temperature' => [$defaultSettings['suhuMin'], $defaultSettings['suhuMax']],
            'ph' => [$defaultSettings['phMin'], $defaultSettings['phMax']],
            'tds' => [$defaultSettings['tdsMin'], $defaultSettings['tdsMax']]
        ];

        foreach ($typeRanges as $paramName => [$minVal, $maxVal]) {
            $upsertStmt->bind_param('sdd', $paramName, $minVal, $maxVal);
            $upsertStmt->execute();
        }
    }

    $upsertStmt->close();

    [$defaultSettings, $parameterSettings] = loadParameterSettingsFromDb($conn, $defaultSettings);
    @file_put_contents($settingsFile, json_encode($defaultSettings, JSON_PRETTY_PRINT));

    responseJson(true, "Pengaturan ambang batas berhasil disimpan ke database 'lovra'", $defaultSettings, [
        'parameters' => $parameterSettings,
        'sensors' => $parameterSettings,
        'db_connected' => true,
        'database' => $db_name
    ]);
} else {
    responseJson(true, "Pengaturan ambang batas berhasil diambil dari database 'lovra'", $defaultSettings, [
        'parameters' => $parameterSettings,
        'sensors' => $parameterSettings,
        'db_connected' => $db_connected,
        'database' => $db_name
    ]);
}
