<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/db.php';

/**
 * HTML-escape output safely against XSS.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Build an internal app URL respecting BASE_URL.
 */
function url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    if ($clean === '') {
        return BASE_URL === '' ? '/' : BASE_URL . '/';
    }
    return (BASE_URL === '' ? '' : BASE_URL) . '/' . $clean;
}

/**
 * Build a cache-busted asset URL.
 */
function asset_url(string $path): string
{
    $clean = ltrim($path, '/');
    $fullFile = APP_ROOT . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $clean);
    $v = is_file($fullFile) ? ('?v=' . filemtime($fullFile)) : '';
    return url($clean) . $v;
}

/**
 * Resolve either a local upload path (uploads/...) or an external https:// URL.
 */
function media_url(?string $path): ?string
{
    if ($path === null || trim($path) === '') {
        return null;
    }
    $trimmed = trim($path);
    if (preg_match('#^https?://#i', $trimmed) === 1) {
        return $trimmed;
    }
    return asset_url($trimmed);
}

/**
 * Validate a safe external or internal link URL.
 */
function sanitize_url(?string $raw): ?string
{
    if ($raw === null) {
        return null;
    }
    $raw = trim($raw);
    if ($raw === '') {
        return null;
    }
    if (preg_match('#^(https?://|mailto:|/)#i', $raw) === 1) {
        return $raw;
    }
    return null;
}

/**
 * Redirect cleanly and halt execution.
 */
function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

/**
 * Generate a URL-friendly slug.
 */
function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = (string) preg_replace('/[^a-z0-9]+/', '-', $text);
    $text = trim($text, '-');
    return $text !== '' ? substr($text, 0, 140) : 'item-' . time();
}

/**
 * Ensure a slug is unique in a given table (projects or posts).
 */
function unique_slug(string $table, string $baseSlug, ?int $excludeId = null): string
{
    if (!in_array($table, ['projects'], true)) {
        throw new InvalidArgumentException('Invalid table for slug uniqueness.');
    }

    $slug = slugify($baseSlug);
    $candidate = $slug;
    $counter = 2;

    while (true) {
        $sql = "SELECT id FROM `{$table}` WHERE slug = :slug";
        $params = [':slug' => $candidate];
        if ($excludeId !== null) {
            $sql .= ' AND id != :exclude_id';
            $params[':exclude_id'] = $excludeId;
        }
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        if (!$stmt->fetch()) {
            return $candidate;
        }
        $candidate = $slug . '-' . $counter;
        $counter++;
    }
}

/**
 * Estimate reading time in minutes from Markdown/plain text.
 */
function estimate_reading_time(string $content): int
{
    $words = str_word_count(strip_tags($content));
    return max(1, (int) ceil($words / 200));
}

/**
 * Parse comma-separated tags into clean unique items.
 * @return string[]
 */
function parse_tags(?string $raw): array
{
    if ($raw === null || trim($raw) === '') {
        return [];
    }
    $parts = array_map('trim', explode(',', $raw));
    $parts = array_filter($parts, static fn(string $t): bool => $t !== '');
    return array_values(array_unique($parts));
}

/**
 * Extract 2-letter initials from a full name.
 */
function name_initials(string $fullName): string
{
    $words = preg_split('/\s+/', trim($fullName)) ?: [];
    if (count($words) === 0) {
        return 'JR';
    }
    $first = strtoupper(substr($words[0], 0, 1));
    $last = count($words) > 1 ? strtoupper(substr($words[count($words) - 1], 0, 1)) : '';
    return $first . $last;
}

/**
 * Format a MySQL datetime nicely.
 */
function format_date(?string $dateStr): string
{
    if (!$dateStr) {
        return '';
    }
    $ts = strtotime($dateStr);
    return $ts ? date('M j, Y', $ts) : $dateStr;
}

/**
 * Validate hex color (#rrggbb).
 */
function sanitize_hex_color(?string $color, string $fallback = '#6366f1'): string
{
    $color = trim((string) $color);
    if (preg_match('/^#[0-9a-fA-F]{6}$/', $color) === 1) {
        return strtolower($color);
    }
    return $fallback;
}

/**
 * Convert #rrggbb to "r, g, b" string for rgba() CSS rules.
 */
function hex_to_rgb_string(string $hex): string
{
    $hex = ltrim(sanitize_hex_color($hex), '#');
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));
    return "{$r}, {$g}, {$b}";
}

/**
 * Flash message helpers (stored in $_SESSION).
 */
function set_flash(string $type, string $message): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        start_secure_session();
    }
    $_SESSION['_flashes'][] = ['type' => $type, 'message' => $message];
}

/**
 * @return array<int, array{type: string, message: string}>
 */
function get_flashes(): array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        start_secure_session();
    }
    $flashes = $_SESSION['_flashes'] ?? [];
    unset($_SESSION['_flashes']);
    return is_array($flashes) ? $flashes : [];
}

/**
 * Fetch the singleton profile_settings row (cached per request).
 * @return array<string, mixed>
 */
function get_profile(bool $fresh = false): array
{
    static $cache = null;
    if ($cache !== null && !$fresh) {
        return $cache;
    }

    $stmt = db()->query('SELECT * FROM profile_settings WHERE id = 1 LIMIT 1');
    $row = $stmt->fetch();
    if (!$row) {
        $row = [
            'id'                => 1,
            'full_name'         => 'John Roziller T. Gomisong',
            'headline'          => 'CS Student & Software Engineer / Full-Stack Web Developer',
            'tagline'           => 'Building clean, database-driven software.',
            'bio'               => '',
            'location'          => 'Zamboanga City, Philippines',
            'email'             => 'johnrozillergomisong@gmail.com',
            'availability_text' => 'Open to collaborations',
            'is_available'      => 1,
            'avatar_path'       => null,
            'resume_path'       => null,
            'resume_filename'   => null,
            'default_theme'     => 'dark',
            'accent_color'      => '#6366f1',
        ];
    }

    $cache = $row;
    return $cache;
}

/**
 * Fetch visible social links ordered by sort_order.
 * @return array<int, array<string, mixed>>
 */
function get_social_links(bool $onlyVisible = true): array
{
    $sql = $onlyVisible
        ? 'SELECT * FROM social_links WHERE is_visible = 1 ORDER BY sort_order ASC, id ASC'
        : 'SELECT * FROM social_links ORDER BY sort_order ASC, id ASC';
    return db()->query($sql)->fetchAll();
}
