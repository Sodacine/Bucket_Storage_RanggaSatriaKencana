<?php
declare(strict_types=1);

header('X-Content-Type-Options: nosniff');

define('STORAGE_ROOT', __DIR__ . DIRECTORY_SEPARATOR . 'storage');
define('ALLOWED_EXTENSIONS', ['pdf', 'docx', 'xlsx', 'jpg', 'jpeg', 'png']);

/**
 * Ensure storage root and default seeded buckets/folders exist.
 */
function ensureSeededStorage(): void
{
    if (!is_dir(STORAGE_ROOT)) {
        mkdir(STORAGE_ROOT, 0775, true);
    }

    // Pre-seed 5 required buckets only if storage has no buckets yet
    $existing = array_filter(scandir(STORAGE_ROOT) ?: [], static function ($item) {
        return $item !== '.' && $item !== '..' && is_dir(STORAGE_ROOT . DIRECTORY_SEPARATOR . $item);
    });

    if (count($existing) === 0) {
        $seed = [
            'bucket-akademik' => ['Data_Mahasiswa', 'Data Nilai', 'Kartu_Rencana_Studi', 'Transkrip_Nilai'],
            'bucket-dosen' => ['Data_Dosen', 'RPS', 'Materi_Pengajaran'],
            'bucket-materi' => ['Slide_Kuliah', 'Modul_Praktikum'],
            'bucket-administrasi' => ['Surat_Edaran', 'Laporan_Keuangan'],
            'bucket-arsip' => ['Arsip_2025', 'Arsip_2026'],
        ];

        foreach ($seed as $bucket => $folders) {
            $bucketPath = STORAGE_ROOT . DIRECTORY_SEPARATOR . $bucket;
            if (!is_dir($bucketPath)) {
                mkdir($bucketPath, 0775, true);
            }
            foreach ($folders as $folder) {
                $folderPath = $bucketPath . DIRECTORY_SEPARATOR . $folder;
                if (!is_dir($folderPath)) {
                    mkdir($folderPath, 0775, true);
                }
            }
        }
    }
}

/**
 * Send JSON response and exit.
 */
function jsonResponse(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Sanitize a single segment (bucket name, folder name, or file name).
 * Prevents path traversal (..), slashes, null bytes, and control chars.
 */
function sanitizeSegment(string $name, bool $isFile = false): ?string
{
    $name = trim($name);
    if ($name === '' || $name === '.' || $name === '..') {
        return null;
    }
    if (str_contains($name, '..') || str_contains($name, '/') || str_contains($name, '\\') || str_contains($name, "\0")) {
        return null;
    }
    // Allow alphanumeric, spaces, underscore, dash, and dot (dot only for files or normal names, not leading dot)
    if (str_starts_with($name, '.')) {
        return null;
    }
    $pattern = $isFile ? '/^[a-zA-Z0-9 _\-\.\(\)]+$/' : '/^[a-zA-Z0-9 _\-]+$/';
    if (!preg_match($pattern, $name)) {
        return null;
    }
    return $name;
}

/**
 * Sanitize a relative subpath (e.g. "Data_Mahasiswa/2025") inside a bucket.
 */
function sanitizeSubpath(string $path): ?string
{
    $path = trim($path, " \t\n\r\0\x0B/\\");
    if ($path === '') {
        return '';
    }
    $parts = preg_split('/[\/\\\\]+/', $path);
    if ($parts === false) {
        return null;
    }
    $clean = [];
    foreach ($parts as $part) {
        $seg = sanitizeSegment($part, false);
        if ($seg === null) {
            return null;
        }
        $clean[] = $seg;
    }
    return implode(DIRECTORY_SEPARATOR, $clean);
}

/**
 * Resolve and verify a path stays strictly inside STORAGE_ROOT.
 */
function resolveSafePath(string $bucket, string $subpath = '', ?string $file = null): ?string
{
    $cleanBucket = sanitizeSegment($bucket, false);
    if ($cleanBucket === null) {
        return null;
    }
    $cleanSub = sanitizeSubpath($subpath);
    if ($cleanSub === null) {
        return null;
    }

    $target = STORAGE_ROOT . DIRECTORY_SEPARATOR . $cleanBucket;
    if ($cleanSub !== '') {
        $target .= DIRECTORY_SEPARATOR . $cleanSub;
    }
    if ($file !== null) {
        $cleanFile = sanitizeSegment($file, true);
        if ($cleanFile === null) {
            return null;
        }
        $target .= DIRECTORY_SEPARATOR . $cleanFile;
    }

    $realRoot = realpath(STORAGE_ROOT);
    if ($realRoot === false) {
        return null;
    }
    // If target exists, verify realpath is inside realRoot
    if (file_exists($target)) {
        $realTarget = realpath($target);
        if ($realTarget === false) {
            return null;
        }
        if ($realTarget !== $realRoot && !str_starts_with($realTarget, $realRoot . DIRECTORY_SEPARATOR)) {
            return null;
        }
    }

    return $target;
}

/**
 * Recursively calculate file count and total size in bytes for a directory.
 */
function getDirectoryStats(string $dir): array
{
    $files = 0;
    $bytes = 0;
    if (!is_dir($dir)) {
        return ['files' => 0, 'bytes' => 0];
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($iterator as $item) {
        if ($item->isFile()) {
            $files++;
            $bytes += $item->getSize();
        }
    }
    return ['files' => $files, 'bytes' => $bytes];
}

/**
 * Recursively delete a directory and all its contents.
 */
function deleteDirectoryRecursive(string $dir): bool
{
    if (!is_dir($dir)) {
        return false;
    }
    $items = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($items as $item) {
        if ($item->isDir()) {
            rmdir($item->getRealPath());
        } else {
            unlink($item->getRealPath());
        }
    }
    return rmdir($dir);
}

/**
 * Format bytes to human-readable B, KB, MB, GB.
 */
function formatBytes(int $bytes): string
{
    if ($bytes < 1024) {
        return $bytes . ' B';
    }
    $units = ['KB', 'MB', 'GB', 'TB'];
    $value = $bytes / 1024;
    $i = 0;
    while ($value >= 1024 && $i < count($units) - 1) {
        $value /= 1024;
        $i++;
    }
    return round($value, 2) . ' ' . $units[$i];
}

ensureSeededStorage();

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'list_buckets':
        $buckets = [];
        $totalBytes = 0;
        $items = scandir(STORAGE_ROOT) ?: [];
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = STORAGE_ROOT . DIRECTORY_SEPARATOR . $item;
            if (is_dir($path)) {
                $stats = getDirectoryStats($path);
                $totalBytes += $stats['bytes'];
                $buckets[] = [
                    'name' => $item,
                    'file_count' => $stats['files'],
                    'size_bytes' => $stats['bytes'],
                    'size_formatted' => formatBytes($stats['bytes']),
                ];
            }
        }
        usort($buckets, static fn($a, $b) => strnatcasecmp($a['name'], $b['name']));
        jsonResponse([
            'ok' => true,
            'buckets' => $buckets,
            'total_buckets' => count($buckets),
            'total_bytes' => $totalBytes,
            'total_formatted' => formatBytes($totalBytes),
        ]);

    case 'create_bucket':
        $input = json_decode(file_get_contents('php://input') ?: '{}', true) ?: $_POST;
        $name = sanitizeSegment((string)($input['name'] ?? ''), false);
        if ($name === null) {
            jsonResponse(['ok' => false, 'error' => 'Nama bucket tidak valid. Gunakan huruf, angka, spasi, - atau _.'], 400);
        }
        $path = STORAGE_ROOT . DIRECTORY_SEPARATOR . $name;
        if (is_dir($path)) {
            jsonResponse(['ok' => false, 'error' => 'Bucket sudah ada.'], 409);
        }
        if (!mkdir($path, 0775, true)) {
            jsonResponse(['ok' => false, 'error' => 'Gagal membuat bucket.'], 500);
        }
        jsonResponse(['ok' => true, 'bucket' => $name]);

    case 'delete_bucket':
        $input = json_decode(file_get_contents('php://input') ?: '{}', true) ?: $_POST;
        $bucket = (string)($input['bucket'] ?? '');
        $path = resolveSafePath($bucket);
        if ($path === null || !is_dir($path)) {
            jsonResponse(['ok' => false, 'error' => 'Bucket tidak ditemukan.'], 404);
        }
        if (!deleteDirectoryRecursive($path)) {
            jsonResponse(['ok' => false, 'error' => 'Gagal menghapus bucket.'], 500);
        }
        jsonResponse(['ok' => true]);

    case 'list_contents':
        $bucket = (string)($_GET['bucket'] ?? '');
        $subpath = (string)($_GET['path'] ?? '');
        $target = resolveSafePath($bucket, $subpath);
        if ($target === null || !is_dir($target)) {
            jsonResponse(['ok' => false, 'error' => 'Folder atau bucket tidak ditemukan.'], 404);
        }

        $folders = [];
        $files = [];
        $items = scandir($target) ?: [];
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $full = $target . DIRECTORY_SEPARATOR . $item;
            if (is_dir($full)) {
                $stats = getDirectoryStats($full);
                $folders[] = [
                    'name' => $item,
                    'file_count' => $stats['files'],
                    'modified' => date('d M Y H:i', filemtime($full) ?: time()),
                ];
            } elseif (is_file($full)) {
                $ext = strtolower(pathinfo($item, PATHINFO_EXTENSION));
                $size = filesize($full) ?: 0;
                $files[] = [
                    'name' => $item,
                    'type' => strtoupper($ext ?: 'FILE'),
                    'size_bytes' => $size,
                    'size_formatted' => formatBytes($size),
                    'uploaded_at' => date('d M Y H:i', filemtime($full) ?: time()),
                    'folder_path' => str_replace('\\', '/', $subpath),
                ];
            }
        }
        usort($folders, static fn($a, $b) => strnatcasecmp($a['name'], $b['name']));
        usort($files, static fn($a, $b) => strnatcasecmp($a['name'], $b['name']));

        jsonResponse([
            'ok' => true,
            'bucket' => $bucket,
            'path' => str_replace('\\', '/', sanitizeSubpath($subpath) ?? ''),
            'folders' => $folders,
            'files' => $files,
        ]);

    case 'create_folder':
        $input = json_decode(file_get_contents('php://input') ?: '{}', true) ?: $_POST;
        $bucket = (string)($input['bucket'] ?? '');
        $subpath = (string)($input['path'] ?? '');
        $folderName = sanitizeSegment((string)($input['name'] ?? ''), false);
        if ($folderName === null) {
            jsonResponse(['ok' => false, 'error' => 'Nama folder tidak valid.'], 400);
        }
        $parent = resolveSafePath($bucket, $subpath);
        if ($parent === null || !is_dir($parent)) {
            jsonResponse(['ok' => false, 'error' => 'Lokasi induk tidak ditemukan.'], 404);
        }
        $newDir = $parent . DIRECTORY_SEPARATOR . $folderName;
        if (is_dir($newDir)) {
            jsonResponse(['ok' => false, 'error' => 'Folder sudah ada.'], 409);
        }
        if (!mkdir($newDir, 0775, true)) {
            jsonResponse(['ok' => false, 'error' => 'Gagal membuat folder.'], 500);
        }
        jsonResponse(['ok' => true, 'folder' => $folderName]);

    case 'delete_folder':
        $input = json_decode(file_get_contents('php://input') ?: '{}', true) ?: $_POST;
        $bucket = (string)($input['bucket'] ?? '');
        $subpath = (string)($input['path'] ?? '');
        $folderName = sanitizeSegment((string)($input['name'] ?? ''), false);
        if ($folderName === null) {
            jsonResponse(['ok' => false, 'error' => 'Nama folder tidak valid.'], 400);
        }
        $parent = resolveSafePath($bucket, $subpath);
        if ($parent === null) {
            jsonResponse(['ok' => false, 'error' => 'Lokasi tidak valid.'], 400);
        }
        $target = $parent . DIRECTORY_SEPARATOR . $folderName;
        if (!is_dir($target)) {
            jsonResponse(['ok' => false, 'error' => 'Folder tidak ditemukan.'], 404);
        }
        if (!deleteDirectoryRecursive($target)) {
            jsonResponse(['ok' => false, 'error' => 'Gagal menghapus folder.'], 500);
        }
        jsonResponse(['ok' => true]);

    case 'upload':
        $bucket = (string)($_POST['bucket'] ?? '');
        $subpath = (string)($_POST['path'] ?? '');
        $targetDir = resolveSafePath($bucket, $subpath);
        if ($targetDir === null || !is_dir($targetDir)) {
            jsonResponse(['ok' => false, 'error' => 'Bucket atau folder tujuan tidak ditemukan.'], 404);
        }

        if (!isset($_FILES['files'])) {
            jsonResponse(['ok' => false, 'error' => 'Tidak ada file yang diunggah.'], 400);
        }

        $uploaded = [];
        $errors = [];
        $fileInput = $_FILES['files'];
        $names = is_array($fileInput['name']) ? $fileInput['name'] : [$fileInput['name']];
        $tmpNames = is_array($fileInput['tmp_name']) ? $fileInput['tmp_name'] : [$fileInput['tmp_name']];
        $errCodes = is_array($fileInput['error']) ? $fileInput['error'] : [$fileInput['error']];

        foreach ($names as $idx => $rawName) {
            if ($errCodes[$idx] !== UPLOAD_ERR_OK) {
                $errors[] = "$rawName: gagal diunggah (kode {$errCodes[$idx]}).";
                continue;
            }
            $baseName = basename((string)$rawName);
            $safeName = sanitizeSegment($baseName, true);
            if ($safeName === null) {
                $errors[] = "$baseName: nama file tidak valid.";
                continue;
            }
            $ext = strtolower(pathinfo($safeName, PATHINFO_EXTENSION));
            if (!in_array($ext, ALLOWED_EXTENSIONS, true)) {
                $errors[] = "$safeName: ekstensi .$ext tidak diizinkan (hanya PDF, DOCX, XLSX, JPG, JPEG, PNG).";
                continue;
            }

            $dest = $targetDir . DIRECTORY_SEPARATOR . $safeName;
            if (move_uploaded_file($tmpNames[$idx], $dest)) {
                $uploaded[] = $safeName;
            } else {
                $errors[] = "$safeName: gagal menyimpan file ke server.";
            }
        }

        jsonResponse([
            'ok' => count($uploaded) > 0,
            'uploaded' => $uploaded,
            'errors' => $errors,
        ], count($uploaded) > 0 ? 200 : 400);

    case 'delete_file':
        $input = json_decode(file_get_contents('php://input') ?: '{}', true) ?: $_POST;
        $bucket = (string)($input['bucket'] ?? '');
        $subpath = (string)($input['path'] ?? '');
        $file = (string)($input['file'] ?? '');
        $target = resolveSafePath($bucket, $subpath, $file);
        if ($target === null || !is_file($target)) {
            jsonResponse(['ok' => false, 'error' => 'File tidak ditemukan.'], 404);
        }
        if (!unlink($target)) {
            jsonResponse(['ok' => false, 'error' => 'Gagal menghapus file.'], 500);
        }
        jsonResponse(['ok' => true]);

    case 'download':
        $bucket = (string)($_GET['bucket'] ?? '');
        $subpath = (string)($_GET['path'] ?? '');
        $file = (string)($_GET['file'] ?? '');
        $inline = ($_GET['inline'] ?? '0') === '1';
        $target = resolveSafePath($bucket, $subpath, $file);
        if ($target === null || !is_file($target)) {
            http_response_code(404);
            exit('File tidak ditemukan.');
        }

        $mime = mime_content_type($target) ?: 'application/octet-stream';
        $disposition = $inline ? 'inline' : 'attachment';
        header('Content-Type: ' . $mime);
        header('Content-Disposition: ' . $disposition . '; filename="' . basename($target) . '"');
        header('Content-Length: ' . filesize($target));
        readfile($target);
        exit;

    case 'search':
        $bucket = (string)($_GET['bucket'] ?? '');
        $query = trim((string)($_GET['q'] ?? ''));
        $bucketPath = resolveSafePath($bucket);
        if ($bucketPath === null || !is_dir($bucketPath)) {
            jsonResponse(['ok' => false, 'error' => 'Bucket tidak ditemukan.'], 404);
        }
        if ($query === '') {
            jsonResponse(['ok' => true, 'results' => []]);
        }

        $results = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($bucketPath, FilesystemIterator::SKIP_DOTS)
        );
        foreach ($iterator as $item) {
            if ($item->isFile()) {
                $fileName = $item->getFilename();
                if (stripos($fileName, $query) !== false) {
                    $relDir = trim(str_replace($bucketPath, '', $item->getPath()), DIRECTORY_SEPARATOR);
                    $relDir = str_replace('\\', '/', $relDir);
                    $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                    $size = $item->getSize();
                    $results[] = [
                        'name' => $fileName,
                        'type' => strtoupper($ext ?: 'FILE'),
                        'size_bytes' => $size,
                        'size_formatted' => formatBytes($size),
                        'uploaded_at' => date('d M Y H:i', $item->getMTime() ?: time()),
                        'folder_path' => $relDir,
                    ];
                }
            }
        }
        usort($results, static fn($a, $b) => strnatcasecmp($a['name'], $b['name']));
        jsonResponse(['ok' => true, 'results' => $results]);

    default:
        jsonResponse(['ok' => false, 'error' => 'Aksi tidak dikenali.'], 400);
}
