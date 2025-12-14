<?php
// DB credentials
$host = 'localhost';
$user = 'root';
$password = ''; // MySQL password
$database = 'japansolarfinal';

// Custom backup directory
$backupDir = 'D:/InventoryBackups';
if (!file_exists($backupDir)) {
    mkdir($backupDir, 0777, true); // create folder if it doesn't exist
}

// Timestamped filenames
$timestamp = date('Y-m-d_H-i-s');
$sqlFile = "$backupDir/backup_$timestamp.sql";
$zipFile = "$backupDir/backup_$timestamp.zip";

// Full path to mysqldump.exe (adjust if needed)
// Full path to mysqldump.exe (adjust if needed)
// Detected mysqldump in the repo's bundled mysql folder — adjust if your XAMPP/MariaDB is elsewhere
$mysqldumpPath = 'D:\\Clients_work\\BarkiBatteries\\Japan_solar_and_battery_system\\Barki_Batteries\\desktop_dist\\mysql\\bin\\mysqldump.exe';
// Portable detection for mysqldump.exe:
// - Prefer a bundled mysqldump in the repo (`www/mysql/bin/mysqldump.exe`).
// - Fall back to common install locations and finally to `mysqldump` on PATH.
$scriptDir = __DIR__; // www/include
$candidates = [
    $scriptDir . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'mysql' . DIRECTORY_SEPARATOR . 'bin' . DIRECTORY_SEPARATOR . 'mysqldump.exe',
    $scriptDir . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'mysql' . DIRECTORY_SEPARATOR . 'bin' . DIRECTORY_SEPARATOR . 'mysqldump.exe',
    'C:' . DIRECTORY_SEPARATOR . 'xampp' . DIRECTORY_SEPARATOR . 'mysql' . DIRECTORY_SEPARATOR . 'bin' . DIRECTORY_SEPARATOR . 'mysqldump.exe',
    'C:' . DIRECTORY_SEPARATOR . 'Program Files' . DIRECTORY_SEPARATOR . 'MySQL' . DIRECTORY_SEPARATOR . 'MySQL Server 8.0' . DIRECTORY_SEPARATOR . 'bin' . DIRECTORY_SEPARATOR . 'mysqldump.exe',
    'mysqldump'
];

$mysqldumpPath = null;
foreach ($candidates as $cand) {
    // If candidate is simple command 'mysqldump', check PATH via `where` on Windows or `which` on *nix
    if ($cand === 'mysqldump') {
        $found = null;
        if (stripos(PHP_OS, 'WIN') === 0) {
            @exec('where mysqldump 2>&1', $out, $rc);
            if ($rc === 0 && !empty($out)) {
                $found = $out[0];
            }
        } else {
            @exec('which mysqldump 2>&1', $out, $rc);
            if ($rc === 0 && !empty($out)) {
                $found = $out[0];
            }
        }
        if ($found && file_exists($found)) {
            $mysqldumpPath = $found;
            break;
        }
        // else try next candidate
        continue;
    }

    // normalize and check file existence for absolute/relative candidates
    $candReal = $cand;
    // If the candidate contains .. or ., try realpath
    $rp = realpath($candReal);
    if ($rp !== false && file_exists($rp)) {
        $mysqldumpPath = $rp;
        break;
    }
    // direct exists check (sometimes realpath fails for non-existing paths)
    if (file_exists($candReal)) {
        $mysqldumpPath = $candReal;
        break;
    }
}

// If still not detected, leave the original user-provided path as last resort (legacy configs may set it below)
if ($mysqldumpPath === null) {
    // Keep previous hardcoded path if present (older installs). This keeps backward compatibility.
    $legacy = 'D:\\Clients_work\\BarkiBatteries\\Japan_solar_and_battery_system\\Barki_Batteries\\desktop_dist\\mysql\\bin\\mysqldump.exe';
    if (file_exists($legacy)) {
        $mysqldumpPath = $legacy;
    }
}

// Final fallback: set to 'mysqldump' which will rely on PATH (may still fail if not installed)
if ($mysqldumpPath === null) {
    $mysqldumpPath = 'mysqldump';
}

// Build and run command in a safer way; capture output for diagnostics
$mysqldumpPathEsc = escapeshellarg($mysqldumpPath);
$hostEsc = escapeshellarg($host);
$userEsc = escapeshellarg($user);
$dbEsc = escapeshellarg($database);
$sqlFileEsc = escapeshellarg($sqlFile);

// Use --result-file to avoid relying on shell redirection and append stderr to stdout
// Try host/port variants to handle phpdesktop bundled MySQL vs system MySQL (try common ports)
$attempts = [];
$hostsToTry = [ $host, '127.0.0.1' ];
$portsToTry = [3306, 3307]; // 3307 is sometimes used by php-desktop bundles

foreach ($hostsToTry as $tryHost) {
    foreach ($portsToTry as $port) {
        $hostEsc = escapeshellarg($tryHost);
        $pwdPart = '';
        if (!empty($password)) {
            $pwdEsc = escapeshellarg($password);
            $pwdPart = " --password=$pwdEsc";
        }
        // Build command. Use --result-file so we don't rely on shell redirection.
        $attemptCmd = "$mysqldumpPathEsc --host=$hostEsc --port=$port --user=$userEsc$pwdPart --result-file=$sqlFileEsc --databases $dbEsc 2>&1";
        $output = [];
        $resultCode = 1;
        exec($attemptCmd, $output, $resultCode);

        $attempts[] = ['cmd' => $attemptCmd, 'rc' => $resultCode, 'out' => $output, 'host' => $tryHost, 'port' => $port];

        // if dump file created and size is reasonable, stop trying
        if (file_exists($sqlFile) && filesize($sqlFile) > 10 && $resultCode === 0) {
            break 2; // break out of both loops
        }
    }
}

// Write diagnostic log to backup dir
$logFile = $backupDir . DIRECTORY_SEPARATOR . 'backup_log.txt';
$now = date('Y-m-d H:i:s');
foreach ($attempts as $a) {
    file_put_contents($logFile, "[$now] CMD: " . $a['cmd'] . "\n", FILE_APPEND);
    file_put_contents($logFile, "[$now] RC: " . $a['rc'] . "\n", FILE_APPEND);
    if (!empty($a['out'])) {
        file_put_contents($logFile, "[$now] OUT:\n" . implode("\n", $a['out']) . "\n", FILE_APPEND);
    }
}

// Ensure .sql file exists and has some bytes
if (!file_exists($sqlFile) || filesize($sqlFile) < 10) {
    echo "❌ Failed to create SQL dump file. MySQL connection failed or mysqldump could not run.\n";
    echo "Check MySQL is running (start the bundled mysqld.exe in `mysql\\bin`) and that `mysqldump` path is correct.\n";
    echo "Diagnostics written to: " . htmlspecialchars($logFile);
    exit;
}

// Now zip it
$zip = new ZipArchive();
if ($zip->open($zipFile, ZipArchive::CREATE) === TRUE) {
    $zip->addFile($sqlFile, basename($sqlFile));
    $zip->close();
    unlink($sqlFile); // delete raw .sql file

   echo "✅ Backup created successfully: <b>$zipFile</b><script>window.history.back();</script>";

} else {
    echo "❌ Failed to create ZIP file.";
}
?>
