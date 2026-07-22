<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';
require_once app_path('includes/forum.php');
require_auth();
require_post();
verify_csrf_or_fail();
$uploadLimit = rate_limit_consume('avatar.upload', (string) current_user_id(), 10, 3600, 3600);
if (!$uploadLimit['allowed']) {
    avatar_finish(false, rate_limit_message($uploadLimit['retry_after']));
}

function avatar_finish(bool $success, string $message, string $avatarUrl = ''): never
{
    if (wants_json_response()) {
        $success ? json_success(['avatar_url' => $avatarUrl], $message) : json_error($message, 422);
    }
    $_SESSION[$success ? 'success' : 'error'] = $message;
    redirect('/pages/account_settings.php#settings-appearance');
}

if (!isset($_FILES['avatar']) || !is_array($_FILES['avatar'])) avatar_finish(false, 'Выберите изображение.');
$file = $_FILES['avatar'];
if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) avatar_finish(false, 'Не удалось получить файл. Проверьте ограничение размера на хостинге.');
if ((int)($file['size'] ?? 0) < 1 || (int)$file['size'] > 5 * 1024 * 1024) avatar_finish(false, 'Размер аватара должен быть не более 5 МБ.');

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = (string)($finfo->file((string)$file['tmp_name']) ?: '');
$extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
if (!isset($extensions[$mime])) avatar_finish(false, 'Разрешены JPG, PNG, GIF и WebP.');
$info = @getimagesize((string)$file['tmp_name']);
if (!$info) avatar_finish(false, 'Файл не является корректным изображением.');
[$width, $height] = [(int)$info[0], (int)$info[1]];
if ($width < 64 || $height < 64) avatar_finish(false, 'Минимальный размер аватара — 64×64 пикселя.');
if ($width > 4096 || $height > 4096 || $width * $height > 12_000_000) avatar_finish(false, 'Максимальное разрешение аватара — 4096 пикселей по стороне и 12 мегапикселей.');
if (!db_column_exists('users', 'avatar')) avatar_finish(false, 'Обновите структуру базы данных: отсутствует поле avatar.');

$dir = app_path('uploads/avatars');
if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) avatar_finish(false, 'Не удалось создать папку аватаров.');
$name = 'avatar_' . (int)current_user_id() . '_' . bin2hex(random_bytes(10)) . '.' . $extensions[$mime];
$target = $dir . '/' . $name;

$processed = false;
// Анимированные GIF сохраняются без преобразования. Остальные изображения обрезаются по центру до квадрата 512×512, если доступен GD.
if ($mime !== 'image/gif' && function_exists('imagecreatetruecolor')) {
    $loader = match ($mime) {
        'image/jpeg' => function_exists('imagecreatefromjpeg') ? 'imagecreatefromjpeg' : null,
        'image/png' => function_exists('imagecreatefrompng') ? 'imagecreatefrompng' : null,
        'image/webp' => function_exists('imagecreatefromwebp') ? 'imagecreatefromwebp' : null,
        default => null,
    };
    if ($loader) {
        $source = @$loader((string)$file['tmp_name']);
        if ($source) {
            $size = min($width, $height);
            $sourceX = (int)(($width - $size) / 2);
            $sourceY = (int)(($height - $size) / 2);
            $canvas = imagecreatetruecolor(512, 512);
            if ($mime !== 'image/jpeg') {
                imagealphablending($canvas, false);
                imagesavealpha($canvas, true);
                $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
                imagefilledrectangle($canvas, 0, 0, 512, 512, $transparent);
            }
            imagecopyresampled($canvas, $source, 0, 0, $sourceX, $sourceY, 512, 512, $size, $size);
            $processed = match ($mime) {
                'image/jpeg' => imagejpeg($canvas, $target, 88),
                'image/png' => imagepng($canvas, $target, 7),
                'image/webp' => imagewebp($canvas, $target, 88),
                default => false,
            };
            imagedestroy($canvas);
            imagedestroy($source);
        }
    }
}
if (!$processed && !move_uploaded_file((string) $file['tmp_name'], $target)) avatar_finish(false, 'Не удалось сохранить аватар.');
@chmod($target, 0644);

try {
    $stmt = db()->prepare('SELECT avatar FROM users WHERE id=?');
    $stmt->execute([current_user_id()]);
    $old = (string)($stmt->fetchColumn() ?: '');
    $path = '/uploads/avatars/' . $name;
    db()->prepare('UPDATE users SET avatar=? WHERE id=?')->execute([$path, current_user_id()]);
    $_SESSION['avatar'] = $path;
    if ($old !== '' && str_starts_with($old, '/uploads/avatars/') && basename($old) !== 'default-avatar.png') @unlink(app_path(ltrim($old, '/')));
    user_log_activity(current_user_id(), 'avatar_upload', 'Обновлён аватар');
    if (forum_account_link((int) current_user_id()) !== null) {
        forum_record_sync_job('avatar_updated', ['avatar_url' => APP_URL . $path], (int) current_user_id());
    }
    avatar_finish(true, 'Аватар успешно обновлён.', $path);
} catch (Throwable $e) {
    @unlink($target);
    error_log('Avatar upload: ' . $e->getMessage());
    avatar_finish(false, 'Не удалось обновить аватар.');
}
