<?php
declare(strict_types=1);

/**
 * Force-download launcher binaries with correct headers.
 * Usage: /api/launcher/download.php?file=deepworld-launcher-1.1.0-linux-x64
 */
require_once __DIR__ . '/../../config/bootstrap.php';

$file = basename(trim((string) ($_GET['file'] ?? '')));
if ($file === '' || !preg_match('/^deepworld-launcher-[A-Za-z0-9._+-]+(?:\.(?:exe|msi|AppImage|appimage|deb|rpm|dmg))?$/', $file)) {
    http_response_code(400);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Некорректное имя файла.';
    exit;
}

$dir = app_path('assets/launcher');
$path = $dir . DIRECTORY_SEPARATOR . $file;
$realDir = realpath($dir);
$realPath = realpath($path);
if ($realDir === false || $realPath === false || !str_starts_with($realPath, $realDir . DIRECTORY_SEPARATOR) || !is_file($realPath) || !is_readable($realPath)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Файл ещё не опубликован.';
    exit;
}

$size = filesize($realPath);
if ($size === false) {
    http_response_code(500);
    exit;
}

// Only treat known installer/package suffixes as real extensions (avoid "1.1.0-linux-x64").
$knownExt = null;
if (preg_match('/\.(exe|msi|dmg|deb|rpm|AppImage|appimage)$/i', $file, $m)) {
    $knownExt = strtolower($m[1]);
}

$mime = match ($knownExt) {
    'exe' => 'application/vnd.microsoft.portable-executable',
    'appimage' => 'application/vnd.appimage',
    default => 'application/octet-stream',
};

$downloadName = str_replace('deepworld-launcher-', 'DeepWorld-Launcher-', $file);
if ($knownExt === 'appimage') {
    // Keep .AppImage casing so file managers recognize it and show the icon.
    $downloadName = preg_replace('/\.appimage$/i', '.AppImage', $downloadName) ?? $downloadName;
} elseif ($knownExt === null) {
    $downloadName .= '.bin';
}

header('Content-Description: File Transfer');
header('Content-Type: ' . $mime);
header('Content-Disposition: attachment; filename="' . $downloadName . '"');
header('Content-Transfer-Encoding: binary');
header('Content-Length: ' . $size);
header('Cache-Control: private, max-age=3600');
header('X-Content-Type-Options: nosniff');

while (ob_get_level() > 0) {
    ob_end_clean();
}

$handle = fopen($realPath, 'rb');
if ($handle === false) {
    http_response_code(500);
    exit;
}
fpassthru($handle);
fclose($handle);
exit;
