<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';
require_auth();
require_post();
verify_csrf_or_fail();
$uploadLimit = rate_limit_consume('skin.upload', (string) current_user_id(), 10, 3600, 3600);
if (!$uploadLimit['allowed']) {
    skin_finish(false, rate_limit_message($uploadLimit['retry_after']));
}

function skin_finish(bool $success, string $message, string $skinUrl = ''): never
{
    if (wants_json_response()) {
        $success ? json_success(['skin_url' => $skinUrl], $message) : json_error($message, 422);
    }
    $_SESSION[$success ? 'success' : 'error'] = $message;
    redirect('/pages/account_settings.php#settings-appearance');
}

/**
 * Re-encode PNG through GD so browsers never get a decompression bomb / broken file.
 */
function skin_normalize_png(string $path, int $width, int $height): bool
{
    if (!function_exists('imagecreatefrompng') || !function_exists('imagepng')) {
        return is_file($path);
    }

    $image = @imagecreatefrompng($path);
    if ($image === false) {
        return false;
    }

    $actualW = imagesx($image);
    $actualH = imagesy($image);
    if ($actualW !== $width || $actualH !== $height) {
        imagedestroy($image);
        return false;
    }

    imagesavealpha($image, true);
    imagealphablending($image, false);
    $ok = imagepng($image, $path, 6);
    imagedestroy($image);
    return $ok !== false;
}

$file = $_FILES['skin'] ?? null;
if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    skin_finish(false, 'Выберите PNG-файл скина.');
}
if ((int) ($file['size'] ?? 0) < 1 || (int) $file['size'] > 3 * 1024 * 1024) {
    skin_finish(false, 'Размер скина должен быть не более 3 МБ.');
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = (string) ($finfo->file((string) $file['tmp_name']) ?: '');
$info = @getimagesize((string) $file['tmp_name']);
if ($mime !== 'image/png' || !$info) {
    skin_finish(false, 'Скин должен быть корректным PNG-изображением.');
}
$width = (int) $info[0];
$height = (int) $info[1];
$allowedSizes = [[64, 64], [64, 32], [128, 128], [128, 64], [256, 256], [256, 128], [512, 512], [512, 256]];
if (!in_array([$width, $height], $allowedSizes, true)) {
    skin_finish(false, 'Поддерживаются 64×64, 64×32 и HD-размеры до 512×512 с теми же пропорциями.');
}
if (!db_column_exists('users', 'skin')) {
    skin_finish(false, 'В таблице users отсутствует поле skin.');
}

$directory = app_path('uploads/skins');
if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
    skin_finish(false, 'Не удалось создать папку скинов.');
}
$name = 'skin_' . (int) current_user_id() . '_' . bin2hex(random_bytes(10)) . '.png';
$target = $directory . '/' . $name;
if (!move_uploaded_file((string) $file['tmp_name'], $target)) {
    skin_finish(false, 'Не удалось сохранить скин.');
}
@chmod($target, 0644);

if (!skin_normalize_png($target, $width, $height)) {
    @unlink($target);
    skin_finish(false, 'Не удалось обработать PNG. Загрузите обычный Minecraft-скин.');
}

try {
    $path = '/uploads/skins/' . $name;
    $pdo = db();
    $pdo->beginTransaction();

    $sets = ['skin=?'];
    $params = [$path];
    if (db_column_exists('users', 'updated_at')) {
        $sets[] = 'updated_at=NOW()';
    }
    $params[] = current_user_id();
    $pdo->prepare('UPDATE users SET ' . implode(',', $sets) . ' WHERE id=?')->execute($params);

    if (db_table_exists('skin_history')) {
        $pdo->prepare('INSERT INTO skin_history(user_id,skin_url,width,height) VALUES(?,?,?,?)')
            ->execute([current_user_id(), $path, $width, $height]);
    }
    $pdo->commit();
    $_SESSION['skin'] = $path;
    user_log_activity(current_user_id(), 'skin_upload', 'Обновлён игровой скин');

    // Keep last 10 skins; delete older files outside the main transaction.
    if (db_table_exists('skin_history')) {
        $stmt = $pdo->prepare('SELECT id,skin_url FROM skin_history WHERE user_id=? ORDER BY uploaded_at DESC,id DESC LIMIT 100 OFFSET 10');
        $stmt->execute([current_user_id()]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $old) {
            $oldUrl = (string) ($old['skin_url'] ?? '');
            if ($oldUrl !== '' && $oldUrl !== $path) {
                user_delete_uploaded_file($oldUrl, 'skins');
            }
            $pdo->prepare('DELETE FROM skin_history WHERE id=?')->execute([(int) $old['id']]);
        }
    }
    skin_finish(true, 'Скин успешно обновлён.', $path);
} catch (Throwable $exception) {
    if (db()->inTransaction()) {
        db()->rollBack();
    }
    @unlink($target);
    error_log('Skin upload [' . request_id() . ']: ' . $exception->getMessage());
    skin_finish(false, 'Не удалось обновить скин.');
}
