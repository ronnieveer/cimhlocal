<?php

// Reset database using PDO
try {
    $pdo = new PDO('mysql:host=127.0.0.1', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec('DROP DATABASE IF EXISTS cimhdb1');
    $pdo->exec('CREATE DATABASE cimhdb1');
    $pdo = null;
    echo "Database reset.\n";
} catch (PDOException $e) {
    echo 'Reset error: '.$e->getMessage()."\n";
    exit(1);
}

// Reconnect to new database
$pdo = new PDO('mysql:host=127.0.0.1;dbname=cimhdb1', 'root', '');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Import backup SQL - proper DELIMITER handling
$sql = file_get_contents('db backup/cimhdb1.sql');
$currentDelimiter = ';';
$statements = [];
$current = '';
$inDelimiter = false;

foreach (explode("\n", $sql) as $line) {
    $trimmed = trim($line);

    // Check for DELIMITER command
    if (preg_match('/^\s*DELIMITER\s+(\S+)/i', $trimmed, $m)) {
        $currentDelimiter = $m[1];

        continue;
    }

    // Skip blank lines
    if ($trimmed === '') {
        continue;
    }

    $current .= $line."\n";

    // Check if line ends with the current delimiter (possibly followed by whitespace/newline)
    // Delimiter like $$ or // or ;
    if (preg_match('/\s*'.preg_quote($currentDelimiter).'\s*$/', $trimmed)) {
        // Remove the trailing delimiter
        $content = preg_replace('/\s*'.preg_quote($currentDelimiter).'\s*$/', '', $current);
        $content = trim($content);
        if ($content !== '') {
            $statements[] = $content;
        }
        $current = '';
    }
}

// Any remaining content
if (trim($current) !== '') {
    $stmt = trim(preg_replace('/\s*'.preg_quote($currentDelimiter).'\s*$/', '', $current));
    if ($stmt !== '') {
        $statements[] = $stmt;
    }
}

echo 'Found '.count($statements)." statements.\n";

$executed = 0;
$errors = 0;
foreach ($statements as $i => $stmt) {
    try {
        $pdo->exec($stmt);
        $executed++;
    } catch (PDOException $e) {
        $errors++;
        $msg = $e->getMessage();
        // Skip known non-critical errors
        if (strpos($msg, '1050') !== false) {
            continue;
        } // table exists
        if (strpos($msg, '121') !== false && strpos($msg, 'Duplicate') !== false) {
            continue;
        } // duplicate
        if (strpos($msg, '1826') !== false) {
            continue;
        } // duplicate FK constraint
        if (strpos($msg, '1062') !== false) {
            continue;
        } // duplicate entry
        if (strpos($msg, '1068') !== false) {
            continue;
        } // multiple primary key
        if (strpos($msg, '1046') !== false) {
            continue;
        } // no database
        echo "Error on stmt $i: ".substr($msg, 0, 120)."\n";
    }
}
echo "Executed: $executed, Skipped: $errors\n";
echo "Import complete.\n";
$pdo = null;
