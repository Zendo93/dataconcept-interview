<?php
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

function handleLink($client)
{
    $method = $_SERVER['REQUEST_METHOD'];

    switch ($method) {
        case 'POST':
            $apiKey = $_ENV['API_KEY'] ?? null;
            $input = json_decode(file_get_contents('php://input'), true);
            $city = htmlspecialchars($input['city'] ?? '', ENT_QUOTES, 'UTF-8');
            $date = $input['date'] ?? '';
            $timestamp = getTimestamp($date);
            $geoLoc = getGeoLoc($client, $city, $apiKey);
            $weatherData = getWeatherData($client, $geoLoc ->lat, $geoLoc ->lon, $timestamp, 'sk', $apiKey);
            $spreadsheet = createExcelFile($weatherData);
            $filename = saveExcelFile($spreadsheet);
            $link = createLink($filename);
            echo json_encode((object)[
                "success" => true,
                "link" => $link
            ]);
            break;

        default:
            throw new ApiException("Method not allowed", 405);
    }
}

function getWeatherData($client, $lat, $lon, $timestamp, $lang, $apiKey) {
    $response = $client->get('/data/2.5/forecast', [
        'query' => [
            'lat' => $lat,
            'lon' => $lon,
            'dt' => $timestamp,
            'lang' => $lang,
            'appid' => $apiKey
        ]
    ]);

    $result = json_decode($response->getBody(), false);
    $data = reset($result->list);

    return (object) [
        'city' => $result ->city ->name,
        'date' => date("d.m.Y", $timestamp),
        'temperature' => $data ->main ->temp - 273.15,
        'description' => $data ->weather[0] ->description
    ]; 
}

function saveExcelFile($spreadsheet) {
    $exportDir = $_ENV['EXPORT_DIR'] ?? null;
    $filename = 'report_' . time() . '.xlsx';
    $path = __DIR__ . $exportDir . $filename;

    // Make sure directory exists
    if (!is_dir(__DIR__ . $exportDir)) {
        mkdir(__DIR__ . $exportDir, 0777, true);
    }

    $writer = new Xlsx($spreadsheet);
    $writer->save($path);

    return $filename;
}

function getTimestamp($date) {
    $date = trim($date);
    $dt = new DateTime($date);
    $safeDate = null;

    if ($dt) {
        // valid date
        $safeDate = $dt->getTimestamp();
    } else {
        // invalid date
        throw new ApiException("Invalid date", 400);       
    }

    return $safeDate;
}

function createExcelFile($weatherData) {
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();

    $sheet->setCellValue('A1', 'Mesto');
    $sheet->setCellValue('B1', 'Dátum');
    $sheet->setCellValue('C1', 'Teplota');
    $sheet->setCellValue('D1', 'Počasie (popis)');
    $sheet->setCellValue('A2', $weatherData->city);
    $sheet->setCellValue('B2', $weatherData->date);
    $sheet->setCellValue('C2', $weatherData->temperature);
    $sheet->setCellValue('D2', $weatherData->description);

    return $spreadsheet;
}

function getGeoLoc($client, $city, $apiKey) {
    $response = $client->get('geo/1.0/direct', [
        'query' => [
            'q' => $city,
            'appid' => $apiKey
        ]
    ]);

    $data = json_decode($response->getBody(), false);
    
    return (object) [
        'city' => $data[0] ->name,
        'lat' => $data[0] ->lat,
        'lon' => $data[0] ->lon
    ];
}

function createLink($filename)
{
    return "download?file=$filename";
}