<?php
require './vendor/autoload.php';
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Dotenv\Dotenv;

function handleLink($client)
{
    $dotenv = Dotenv::createImmutable(__DIR__);
    $dotenv->load();
    $method = $_SERVER['REQUEST_METHOD'];

    switch ($method) {
        case 'POST':
            $apiKey = $_ENV['API_KEY'] ?? null;
            $city = htmlspecialchars($_POST['city'] ?? '', ENT_QUOTES, 'UTF-8');
            $date = $_POST['date'] ?? '';
            $timestamp = getTimestamp($date);
            $geoLoc = getGeoLoc($client, $city, $apiKey);
            $weatherData = getWeatherData($client, $geoLoc ->lat, $geoLoc ->lon, $timestamp, 'sk', $apiKey);
            $spreadsheet = createExcelFile($weatherData);
            $filename = saveExcelFile($spreadsheet);
            $link = createLink($filename);
            echo json_encode((object)[
                "link" => $link
            ]);
            break;

        default:
            http_response_code(405);
            echo json_encode(["error" => "Method not allowed"]);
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
    $filename = 'report_' . time() . '.xlsx';
    $path = __DIR__ . '/exports/' . $filename;

    // Make sure directory exists
    if (!is_dir(__DIR__ . '/exports')) {
        mkdir(__DIR__ . '/exports', 0777, true);
    }

    $writer = new Xlsx($spreadsheet);
    $writer->save($path);

    return $filename;
}

function getTimestamp($date) {
    $date = trim($date);
    $date = preg_replace('/[^\d]/', '.', $date);
    $dt = new DateTime($date);
    $safeDate = null;

    if ($dt) {
        // valid date
        $safeDate = $dt->getTimestamp();
    } else {
        // invalid date
        error_log("invalid date");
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
    return "download.php?file=$filename";
}