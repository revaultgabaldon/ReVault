<?php
session_start();
include "database/DB_connection.php";
include "database/app/Model/Documents.php";

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    http_response_code(400);
    exit("Invalid document ID.");
}

$id = intval($_GET['id']);
$task = get_document_from_any_table($conn, $id);

if (!$task || empty($task['files'])) {
    http_response_code(404);
    exit("Document or file not found.");
}

$file_path_from_db = $task['files'];
$base_dir = 'database/uploads/';
$file_path = $base_dir . $file_path_from_db; // Prepend the base directory

// Basic security check: ensure the file path is within the allowed uploads directory
// This check is now redundant if $file_path is always constructed with $base_dir,
// but keeping it for robustness against unexpected $file_path_from_db values.
if (strpos($file_path, $base_dir) !== 0) {
    http_response_code(403);
    exit("Access denied: Invalid file path prefix.");
}

// Further sanitize and validate the file path to prevent directory traversal
$real_file_path = realpath($file_path);
$real_base_dir = realpath($base_dir);

if ($real_file_path === false || strpos($real_file_path, $real_base_dir) !== 0) {
    http_response_code(403);
    exit("Access denied: Directory traversal attempt detected.");
}

$file_path = $real_file_path;

if (!file_exists($file_path)) {
    http_response_code(404);
    exit("File not found.");
}
$ext = strtolower(pathinfo($file_path, PATHINFO_EXTENSION));
switch ($ext) {
    case 'pdf':
        $mime = 'application/pdf';
        break;
    case 'jpg':
    case 'jpeg':
        $mime = 'image/jpeg';
        break;
    case 'png':
        $mime = 'image/png';
        break;
    case 'docx':
    case 'doc':
        // You can't display these inline in browser normally
        // Could force download or redirect to viewer
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($file_path) . '"');
        readfile($file_path);
        exit;
    default:
        $mime = 'application/octet-stream';
}

// Serve file inline (assumes PDFs)


header('Content-Type: ' . $mime);
header('Content-Disposition: inline; filename="' . basename($file_path) . '"');
header('Content-Length: ' . filesize($file_path));
readfile($file_path);

exit;

?>
