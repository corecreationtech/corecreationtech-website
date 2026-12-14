<?php
declare(strict_types=1);
namespace App\Core;

/**
 * Safe image uploads → uploads/<folder>/ + a row in `media`.
 * Checks the real file type (not the name), size and dimensions, re-encodes through GD when
 * available (drops anything hidden in the file) and uses random file names. uploads/.htaccess
 * blocks script execution.
 */
final class Upload
{
    private const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];

    /** returns [mediaRow|null, error|null] */
    public static function image(array $file, string $folder = 'general', int $minW = 200, int $minH = 150, ?int $replaceId = null): array
    {
        $folder = preg_replace('/[^a-z0-9_-]/', '', strtolower($folder)) ?: 'general';
        $maxBytes = (int)Config::get('uploads.max_mb', 4) * 1024 * 1024;
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) return [null, 'Upload failed (file too big or interrupted).'];
        if (!is_uploaded_file($file['tmp_name']) && !defined('CCT_TESTING')) return [null, 'Upload failed.'];
        if ($file['size'] > $maxBytes) return [null, 'Image must be ' . ($maxBytes / 1048576) . ' MB or smaller.'];
        $info = @getimagesize($file['tmp_name']);
        if (!$info || !isset(self::TYPES[$info['mime']])) return [null, 'Only JPG, PNG, WEBP or GIF images are allowed.'];
        if ($info[0] < $minW || $info[1] < $minH) return [null, "Image is too small — at least {$minW} × {$minH} px."];
        $dir = CCT_UPLOADS . '/' . $folder;
        if (!is_dir($dir) && !@mkdir($dir, 0755, true)) return [null, 'Upload folder is not writable.'];
        $ext = self::TYPES[$info['mime']]; $mime = $info['mime'];
        $name = date('Ymd') . '-' . bin2hex(random_bytes(6));
        [$w, $h] = [$info[0], $info[1]];
        $ok = false;
        if ($ext !== 'gif' && function_exists('imagecreatefromstring') && ($im = @imagecreatefromstring((string)file_get_contents($file['tmp_name'])))) {
            if (max($w, $h) > 2000) { $k = 2000 / max($w, $h); $im2 = imagescale($im, (int)round($w * $k), (int)round($h * $k)); if ($im2) { imagedestroy($im); $im = $im2; $w = imagesx($im); $h = imagesy($im); } }
            if ($ext === 'png') { imagesavealpha($im, true); $ok = imagepng($im, "$dir/$name.png", 7); }
            elseif ($ext === 'webp' && function_exists('imagewebp')) $ok = imagewebp($im, "$dir/$name.webp", 82);
            else { $ext = 'jpg'; $mime = 'image/jpeg'; $ok = imagejpeg($im, "$dir/$name.jpg", 84); }
            // smaller WebP copy served to browsers that support it (<picture> on the website)
            if ($ok && $ext !== 'webp' && function_exists('imagewebp')) { if ($ext === 'png') imagesavealpha($im, true); @imagewebp($im, "$dir/$name.$ext.webp", 80); }
            imagedestroy($im);
        }
        if (!$ok) $ok = defined('CCT_TESTING') ? copy($file['tmp_name'], "$dir/$name.$ext") : move_uploaded_file($file['tmp_name'], "$dir/$name.$ext");
        if (!$ok) return [null, 'Could not save the image.'];
        return [self::record($folder, "$name.$ext", (string)($file['name'] ?? ''), $mime, 'image', (int)$w, (int)$h, $replaceId), null];
    }

    /** any allowed file (image, video, audio, document). Images go through image() for checks + re-encoding. */
    private const OTHER = [
        'video'    => ['video/mp4' => 'mp4', 'video/webm' => 'webm'],
        'audio'    => ['audio/mpeg' => 'mp3', 'audio/mp3' => 'mp3', 'audio/ogg' => 'ogg', 'audio/wav' => 'wav', 'audio/x-wav' => 'wav', 'audio/mp4' => 'm4a', 'audio/x-m4a' => 'm4a'],
        'document' => ['application/pdf' => 'pdf', 'text/plain' => 'txt', 'text/csv' => 'csv',
                       'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
                       'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
                       'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx'],
    ];
    private const MAX_MB = ['video' => 50, 'audio' => 15, 'document' => 15];
    private const BLOCKED_EXT = '/\.(php\d?|phtml|phar|pl|py|cgi|sh|bat|exe|js|html?|svg|htaccess)$/i';

    /** returns [mediaRow|null, error|null] */
    public static function file(array $file, string $folder = 'general', ?int $replaceId = null): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) return [null, 'Upload failed (file too big or interrupted).'];
        $orig = (string)($file['name'] ?? '');
        if (preg_match(self::BLOCKED_EXT, $orig) || preg_match('/\.(php\d?|phtml|phar)\./i', $orig)) return [null, 'This file type is not allowed.'];
        $mime = function_exists('finfo_open') ? (string)finfo_file(finfo_open(FILEINFO_MIME_TYPE), $file['tmp_name']) : (string)($file['type'] ?? '');
        if (str_starts_with($mime, 'image/')) return self::image($file, $folder, 16, 16, $replaceId);
        $kind = null; $ext = null;
        foreach (self::OTHER as $k => $types) if (isset($types[$mime])) { $kind = $k; $ext = $types[$mime]; }
        if (!$kind) return [null, 'Allowed: images (JPG, PNG, WEBP, GIF), video (MP4, WEBM), audio (MP3, OGG, WAV, M4A), documents (PDF, DOCX, XLSX, PPTX, TXT, CSV).'];
        if ($file['size'] > self::MAX_MB[$kind] * 1048576) return [null, ucfirst($kind) . ' files must be ' . self::MAX_MB[$kind] . ' MB or smaller.'];
        if (!is_uploaded_file($file['tmp_name']) && !defined('CCT_TESTING')) return [null, 'Upload failed.'];
        $folder = preg_replace('/[^a-z0-9_-]/', '', strtolower($folder)) ?: 'general';
        $dir = CCT_UPLOADS . '/' . $folder;
        if (!is_dir($dir) && !@mkdir($dir, 0755, true)) return [null, 'Upload folder is not writable.'];
        $name = date('Ymd') . '-' . bin2hex(random_bytes(6)) . '.' . $ext;
        $ok = defined('CCT_TESTING') ? copy($file['tmp_name'], "$dir/$name") : move_uploaded_file($file['tmp_name'], "$dir/$name");
        if (!$ok) return [null, 'Could not save the file.'];
        return [self::record($folder, $name, $orig, $mime, $kind, null, null, $replaceId), null];
    }

    private static function record(string $folder, string $name, string $orig, string $mime, string $kind, ?int $w, ?int $h, ?int $replaceId): array
    {
        $row = ['folder' => $folder, 'file_name' => $name, 'original_name' => clean_line($orig, 190), 'mime_type' => $mime, 'kind' => $kind,
                'size_bytes' => (int)filesize(CCT_UPLOADS . "/$folder/$name"), 'width' => $w, 'height' => $h, 'updated_at' => now()];
        if ($replaceId && ($old = Database::one('SELECT * FROM `media` WHERE `id` = ?', [$replaceId]))) {
            @unlink(CCT_UPLOADS . '/' . basename($old['folder']) . '/' . basename($old['file_name']));
            @unlink(CCT_UPLOADS . '/' . basename($old['folder']) . '/' . basename($old['file_name']) . '.webp');
            Database::update('media', $row, '`id` = ?', [$replaceId]);
            Activity::log('replace', 'media', (string)$replaceId, $name);
            return Database::one('SELECT * FROM `media` WHERE `id` = ?', [$replaceId]);
        }
        $id = Database::insert('media', $row + ['uploaded_by' => Auth::id(), 'created_at' => now()]);
        Activity::log('upload', 'media', (string)$id, $name);
        return Database::one('SELECT * FROM `media` WHERE `id` = ?', [$id]);
    }

    /** where a media item is used (to stop accidental deletion) → list of "Projects: Royal Hotel" */
    public static function usage(int $id): array
    {
        $checks = [['services', 'image_id', 'title', 'Service'], ['services', 'banner_media_id', 'title', 'Service'], ['projects', 'cover_media_id', 'title', 'Project'],
                   ['pages', 'banner_media_id', 'title', 'Page'], ['pages', 'featured_media_id', 'title', 'Page'], ['blog_posts', 'cover_media_id', 'title', 'Blog'],
                   ['team_members', 'photo_id', 'name', 'Team'], ['testimonials', 'photo_id', 'author_name', 'Testimonial'], ['clients', 'logo_id', 'name', 'Client'],
                   ['page_sections', 'media_id', 'section_key', 'Section'], ['seo_meta', 'og_image_id', 'entity_type', 'SEO']];
        $used = [];
        foreach ($checks as [$t, $c, $label, $what]) {
            $soft = in_array($t, ['services', 'projects', 'pages', 'blog_posts', 'team_members', 'testimonials', 'clients'], true) ? ' AND `deleted_at` IS NULL' : '';
            foreach (Database::all("SELECT `$label` AS l FROM `$t` WHERE `$c` = ?$soft", [$id]) as $r) $used[] = "$what: {$r['l']}";
        }
        foreach (Database::all('SELECT p.`title` FROM `project_media` pm JOIN `projects` p ON p.`id` = pm.`project_id` WHERE pm.`media_id` = ? AND p.`deleted_at` IS NULL', [$id]) as $r) $used[] = "Gallery: {$r['title']}";
        $f = Database::one('SELECT `folder`, `file_name` FROM `media` WHERE `id` = ?', [$id]);
        if ($f) {
            $path = 'uploads/' . $f['folder'] . '/' . $f['file_name'];
            foreach (['page_sections' => 'settings', 'settings' => 'value'] as $t => $c) if (Database::value("SELECT 1 FROM `$t` WHERE `$c` LIKE ? LIMIT 1", ['%' . $path . '%'])) $used[] = ucfirst(str_replace('_', ' ', $t));
        }
        return array_values(array_unique($used));
    }

    public static function url(?array $media): string
    {
        return $media ? 'uploads/' . rawurlencode($media['folder']) . '/' . rawurlencode($media['file_name']) : '';
    }

    /** remove the file and the row (hard delete) */
    public static function destroy(int $mediaId): void
    {
        $m = Database::one('SELECT * FROM `media` WHERE `id` = ?', [$mediaId]); if (!$m) return;
        @unlink(CCT_UPLOADS . '/' . basename($m['folder']) . '/' . basename($m['file_name']));
        @unlink(CCT_UPLOADS . '/' . basename($m['folder']) . '/' . basename($m['file_name']) . '.webp');
        Database::run('DELETE FROM `media` WHERE `id` = ?', [$mediaId]);
    }
}
