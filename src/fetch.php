<?php

require_once __DIR__ . '/common.php';

echo "Fetching weather data... " . date('H:i:s') . "\n";

$conn = get_db_connection();

// 1. Load Locations
$locResult = $conn->query("SELECT * FROM locations");
$locations = $locResult->fetch_all(MYSQLI_ASSOC);

// 2. Load APIs
$apiResult = $conn->query("SELECT * FROM apis");
$apis = $apiResult->fetch_all(MYSQLI_ASSOC);
//unset($api);

if (empty($locations)) {
    echo "  No locations found in DB.\n";
}

foreach ($locations as $loc) {
    echo "  Processing {$loc['name']} ({$loc['lat']}, {$loc['lon']})...\n";

    foreach ($apis as $api) {
        echo "    Source: {$api['name']}...\n";

        // Template Replacement
        $url = str_replace(
            ['{lat}', '{lon}', '{key}'],
            [$loc['lat'], $loc['lon'], $api['api_key']],
            $api['url_template']
        );

        $data = @file_get_contents($url);
        if (!$data) {
            echo "      Failed to fetch URL.\n";
            continue;
        }

        $json = json_decode($data, true);
        if (!$json) {
            echo "      Invalid JSON.\n";
            continue;
        }

        $readings = parse_generic_response($api['name'], $json);

        foreach ($readings as $day) {
            $stmt = $conn->prepare("
                INSERT INTO weather_readings (location, source, date, temperature_avg, precipitation_total)
                VALUES (?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE 
                    temperature_avg = VALUES(temperature_avg), 
                    precipitation_total = VALUES(precipitation_total)
            ");

            if ($stmt) {
                $stmt->bind_param(
                    "sssdd",
                    $loc['name'],
                    $api['name'],
                    $day['date'],
                    $day['temp'],
                    $day['precip']
                );
                $stmt->execute();
                $stmt->close();
            }
        }
        echo "      Saved " . count($readings) . " readings.\n";
    }
}

$conn->close();
echo "Done.\n";
