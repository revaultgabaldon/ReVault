<?php
if (isset($_GET['file'])) {
    $filename = basename($_GET['file']); // sanitize the input
    $filepath = 'database/uploads/' . $filename; // adjust this path if needed

    if (file_exists($filepath)) {
        // Set headers
        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header("Content-Disposition: attachment; filename=\"$filename\"");
        header('Content-Length: ' . filesize($filepath));
        readfile($filepath);
        exit;
    } else {
        echo "File not found at: " . $filepath;
    }
} else {
    echo "No file specified.";
}
?>
