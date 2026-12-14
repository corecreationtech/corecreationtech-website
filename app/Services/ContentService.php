<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Database;
use App\Core\Settings;
use App\Core\Upload;

/** Read-only, published content for the public website (single source: MySQL). */
final class ContentService
{
    public static function services(): array
    {
        $rows = Database::all("SELECT s.`id`, s.`title`, s.`slug`, s.`short_description`, s.`icon`, c.`name` AS category, c.`slug` AS category_slug
                               FROM `services` s LEFT JOIN `service_categories` c ON c.`id` = s.`category_id` AND c.`deleted_at` IS NULL
                               WHERE s.`status` = 'published' AND s.`deleted_at` IS NULL ORDER BY s.`sort_order`, s.`id`");
        if (!$rows) return [];
        $tags = [];
        $in = implode(',', array_map('intval', array_column($rows, 'id')));
        foreach (Database::all("SELECT `service_id`, `title` FROM `service_items` WHERE `type` = 'tag' AND `service_id` IN ($in) ORDER BY `sort_order`, `id`") as $t) $tags[$t['service_id']][] = $t['title'];
        return array_map(fn($s) => ['title' => $s['title'], 'slug' => $s['slug'], 'desc' => (string)$s['short_description'], 'category' => $s['category'],
            'chips' => $tags[$s['id']] ?? [], 'icon' => icon_svg((string)$s['icon'])], $rows);
    }

    public static function projects(?int $limit = null): array
    {
        $sql = "SELECT p.`title`, p.`slug`, p.`subtitle`, p.`summary`, p.`external_url`, p.`mock_html`, m.`folder`, m.`file_name`, c.`name` AS category
                FROM `projects` p LEFT JOIN `media` m ON m.`id` = p.`cover_media_id` AND m.`deleted_at` IS NULL
                LEFT JOIN `project_categories` c ON c.`id` = p.`category_id`
                WHERE p.`status` = 'published' AND p.`deleted_at` IS NULL ORDER BY p.`sort_order`, p.`id`" . ($limit ? ' LIMIT ' . max(1, $limit) : '');
        return array_map(function ($p) {
            $img = $p['file_name'] ? Upload::url(['folder' => $p['folder'], 'file_name' => $p['file_name']]) : '';
            return ['title' => $p['title'], 'slug' => $p['slug'], 'subtitle' => (string)$p['subtitle'], 'summary' => (string)$p['summary'], 'category' => $p['category'],
                    'image' => $img, 'link' => (string)$p['external_url'], 'mock' => $img === '' ? (string)$p['mock_html'] : ''];
        }, Database::all($sql));
    }

    public static function page(string $slug): ?array
    {
        $p = Database::one("SELECT `id`, `title`, `slug`, `template`, `excerpt` FROM `pages` WHERE `slug` = ? AND `status` = 'published' AND `deleted_at` IS NULL", [$slug]);
        if (!$p) return null;
        $p['sections'] = [];
        foreach (Database::all('SELECT `section_key`, `type`, `eyebrow`, `title`, `subtitle`, `body`, `settings` FROM `page_sections` WHERE `page_id` = ? AND `is_active` = 1 ORDER BY `sort_order`', [(int)$p['id']]) as $s) {
            $s['settings'] = $s['settings'] ? json_decode($s['settings'], true) : null;
            $p['sections'][$s['section_key']] = $s;
        }
        $p['seo'] = Database::one("SELECT `meta_title`, `meta_description`, `canonical_url`, `robots`, `og_title`, `og_description` FROM `seo_meta` WHERE `entity_type` = 'page' AND `entity_id` = ?", [(int)$p['id']]);
        return $p;
    }

    public static function menu(string $location): array
    {
        return Database::all('SELECT i.`label`, i.`url`, i.`target` FROM `menu_items` i JOIN `menus` m ON m.`id` = i.`menu_id`
                              WHERE m.`location` = ? AND i.`is_active` = 1 AND i.`parent_id` IS NULL ORDER BY i.`sort_order`', [$location]);
    }

    /** everything the home page script needs, in one request */
    public static function home(): array
    {
        return ['services' => self::services(), 'work' => self::projects(), 'settings' => Settings::public()];
    }
}
