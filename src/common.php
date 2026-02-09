<?php
function get_db_connection(): mysqli
{
    $host = getenv('DB_HOST');
    $user = getenv('DB_USER');
    $pass = getenv('DB_PASS');
    $db = getenv('DB_NAME');

    $conn = new mysqli($host, $user, $pass, $db);
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    return $conn;
}

function geocode_city(string $city): ?array
{
    $url = "https://geocoding-api.open-meteo.com/v1/search?name=" . urlencode($city) . "&count=1&language=en&format=json";
    $data = @file_get_contents($url);
    if (!$data)
        return null;

    $json = json_decode($data, true);
    if (isset($json['results'][0])) {
        return [
            'lat' => $json['results'][0]['latitude'],
            'lon' => $json['results'][0]['longitude']
        ];
    }
    return null;
}

/**
 * Parses weather data trying to find daily temp/precip.
 * This is a "best effort" generic parser for the exercise.
 */
function parse_generic_response(string $apiName, array $json): array
{
    $results = [];

    // 1. Open-Meteo Structure
    if (isset($json['daily']['time'])) {
        foreach ($json['daily']['time'] as $i => $date) {
            $results[] = [
                'date' => $date,
                'temp' => $json['daily']['temperature_2m_mean'][$i] ?? null,
                'precip' => $json['daily']['precipitation_sum'][$i] ?? 0,
            ];
        }
        return $results;
    }

    // 2. WeatherAPI Structure
    if (isset($json['forecast']['forecastday'])) {
        foreach ($json['forecast']['forecastday'] as $day) {
            $results[] = [
                'date' => $day['date'],
                'temp' => $day['day']['avgtemp_c'] ?? null,
                'precip' => $day['day']['totalprecip_mm'] ?? 0,
            ];
        }
        return $results;
    }

    // Capture fallback if possible (simple structure) - not implemented for safety.
    return [];
}
