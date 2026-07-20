<?php
header("Content-Type: application/json");

// Get printer names
$output = shell_exec('powershell -NoProfile -Command "Get-Printer | Select-Object -ExpandProperty Name"');

$printers = [];

if ($output) {

    // Split on any type of line ending (Windows/Unix)
    $lines = preg_split("/\r\n|\n|\r/", trim($output));

    foreach ($lines as $line) {

        $line = trim($line);

        if ($line !== "") {
            $printers[] = $line;
        }
    }
}

echo json_encode($printers);
?>