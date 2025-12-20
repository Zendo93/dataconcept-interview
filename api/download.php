<?php

$exportDir = $_ENV['EXPORT_DIR'] ?? null;

// Folder where files are stored (outside public_html if possible)
$baseDir = __DIR__ . $exportDir;

// Get filename safely
$filename = basename($_GET['file'] ?? '');
$filePath = $baseDir . $filename;
// Validate file
if (!$filename || !file_exists($filePath)) {
    throw new ApiException("File not found", 404);
}

// Optional: restrict allowed extensions
$allowed = ['xlsx'];
$ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

if (!in_array($ext, $allowed)) {
    throw new ApiException("Forbidden file type", 403);
}

// Send download headers
header('Content-Description: File Transfer');
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . filesize($filePath));
header('Cache-Control: no-cache');

// Output file
readfile($filePath);
exit;
