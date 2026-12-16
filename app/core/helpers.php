<?php
/**
 * Small global helpers used by controllers and views.
 */

/** Escape for HTML output */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Absolute app URL: url('requests/show/5') -> /clemence/requests/show/5 */
function url(string $path = ''): string
{
    return BASE_URL . ltrim($path, '/');
}

/** Static file URL (css, js, uploads) */
function asset(string $path): string
{
    $path = ltrim($path, '/');
    // encode each folder/file name so photos with spaces in their names still load
    $url = BASE_URL . implode('/', array_map('rawurlencode', explode('/', $path)));
    // cache-busting: the server tells browsers to keep css/js/images for years, so the address carries
    // the file's last-changed time (?v=...). Upload a new version and every browser fetches it at once.
    $file = ROOT . '/' . $path;
    return is_file($file) ? $url . '?v=' . filemtime($file) : $url;
}

function redirect(string $path)
{
    // modal forms are posted with AJAX: answer with JSON so app.js can follow the redirect
    if (is_ajax()) {
        header('Content-Type: application/json');
        echo json_encode(['redirect' => url($path)]);
        exit;
    }
    header('Location: ' . url($path));
    exit;
}

function is_ajax(): bool
{
    return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
}

function is_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

function input(string $key, $default = '')
{
    $v = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $v;
}

/* ---------------- flash messages and old input ---------------- */

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function keep_old(): void
{
    $_SESSION['old'] = $_POST;
    unset($_SESSION['old']['password'], $_SESSION['old']['password_confirm'], $_SESSION['old']['_csrf']);
}

function old(string $key, $default = '')
{
    return $_SESSION['old'][$key] ?? $default;
}

function clear_old(): void
{
    unset($_SESSION['old']);
}

/* ---------------- CSRF ---------------- */

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $sent = $_POST['_csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(419);
        exit('Your session expired. Please go back, reload the page and try again.');
    }
}

/* ---------------- clinic settings ---------------- */

/** Value from tbl_settings (cached per request) */
function setting(string $key, string $default = ''): string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            foreach (DB::all('SELECT setting_key, setting_value FROM tbl_settings') as $r) {
                $cache[$r['setting_key']] = (string) $r['setting_value'];
            }
        } catch (Throwable $e) {
            $cache = [];
        }
    }
    return ($cache[$key] ?? '') !== '' ? $cache[$key] : $default;
}

/** Use the supplied clinic photography when the database still points to the starter illustrations. */
function clinic_image(string $key, string $fallback): string
{
    $path = trim(setting($key));
    $placeholders = [
        'hero_image' => 'uploads/site/hero.svg',
        'about_image' => 'uploads/site/about.svg',
        'location_image' => 'uploads/site/about.svg',
    ];

    $absolutePath = ROOT . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
    if ($path === '' || $path === ($placeholders[$key] ?? null) || strpos($path, 'uploads/') !== 0 || !is_file($absolutePath)) {
        return $fallback;
    }

    return $path;
}

/** Pick a supplied treatment photo for services that do not have their own uploaded image. */
function service_photo(array $service): string
{
    $uploaded = trim((string) ($service['image'] ?? ''));
    // Older service records point at generated SVG illustrations in this folder.
    // They are defaults, not clinic uploads; use the category photo instead.
    $legacyIllustration = str_starts_with($uploaded, 'uploads/services/')
        && strtolower(pathinfo($uploaded, PATHINFO_EXTENSION)) === 'svg';
    if ($uploaded !== '' && $uploaded !== 'uploads/site/about.svg' && !$legacyIllustration) {
        return $uploaded;
    }

    $label = strtolower((string) ($service['service_name'] ?? '') . ' ' . (string) ($service['category'] ?? ''));
    $photos = [
        'pediatric' => ['pediatric', 'paediatric', 'children', 'child', 'kids', 'infant'],
        'orthodontics' => ['orthodont', 'braces', 'aligner'],
        'endodontics' => ['endodont', 'root canal', 'root-canal'],
        'prosthodontics' => ['prosthodont', 'crown', 'bridge', 'denture', 'implant'],
        'periodontics' => ['periodont', 'gum', 'gingiv'],
        'cosmetic' => ['cosmetic', 'whiten', 'veneer'],
        'restorative' => ['restorative', 'filling', 'repair', 'restoration'],
        'conservative' => ['conservative', 'preventive', 'preventative', 'checkup', 'check-up', 'cleaning'],
    ];

    foreach ($photos as $name => $keywords) {
        foreach ($keywords as $keyword) {
            if (str_contains($label, $keyword)) {
                return 'uploads/site/service-' . $name . '.jpg';
            }
        }
    }

    return 'uploads/site/clinic-about.jpg';
}

/** The official clinic name, always in capitals */
function clinic_name(): string
{
    return strtoupper(setting('clinic_name', 'SNOW WHITE DENTAL CLINIC'));
}

/** Phone as tel: link value: 0792282561 -> +250792282561 */
function tel_href(string $phone): string
{
    $digits = preg_replace('/\D+/', '', $phone);
    if (strpos($digits, '0') === 0) {
        $digits = '250' . substr($digits, 1);
    }
    return 'tel:+' . $digits;
}

/** Text Google Maps should show as the place name (clinic name at the saved pin). */
function map_place_query(): string
{
    $name = clinic_name();
    $address = trim((string) setting('address'));
    $lat = setting('latitude', '-1.9539167');
    $lng = setting('longitude', '30.1133056');
    $label = $address !== '' ? $name . ', ' . $address : $name;

    return $label . ' @' . $lat . ',' . $lng;
}

/**
 * Google Maps link to the clinic: the clinic's own Google Maps link (Website Content) when set,
 * else a search that labels the pin with the clinic name. Every address on the website links here.
 */
function map_href(): string
{
    $link = setting('map_link');
    if (preg_match('#^https://#i', $link) && preg_match('#/place/|goo\.gl/maps|maps\.app\.goo\.gl#i', $link)) {
        return $link;
    }
    return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode(map_place_query());
}

/** Directions to the clinic, with the clinic name as the destination. */
function map_directions_href(): string
{
    $link = setting('map_link');
    if (preg_match('#^https://#i', $link) && preg_match('#/place/|goo\.gl/maps|maps\.app\.goo\.gl#i', $link)) {
        return $link;
    }
    return 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode(map_place_query());
}

/** The clinic address as a link that opens Google Maps (new tab) */
function address_link(string $class = ''): string
{
    return '<a href="' . e(map_href()) . '" target="_blank" rel="noopener" class="address-link ' . e($class) . '"'
        . ' title="Open ' . e(clinic_name()) . ' in Google Maps">' . e(setting('address')) . '</a>';
}

/** YouTube video id from a youtube.com / youtu.be link, or '' */
function youtube_id(string $url): string
{
    return preg_match('#(?:youtu\.be/|youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/))([A-Za-z0-9_-]{11})#', $url, $m) ? $m[1] : '';
}

function lines(string $text): array
{
    return array_values(array_filter(array_map('trim', preg_split('/\r\n|\n|\r/', $text))));
}

/* ---------------- formatting ---------------- */

function fmt_date($date, string $format = 'd M Y'): string
{
    return $date ? date($format, strtotime($date)) : '';
}

function fmt_time($time): string
{
    return $time ? date('H:i', strtotime($time)) : '';
}

function fmt_datetime($dt): string
{
    return $dt ? date('d M Y H:i', strtotime($dt)) : '';
}

/** "3 hours ago" style age */
function time_ago($dt): string
{
    $s = time() - strtotime($dt);
    if ($s < 60) return 'just now';
    if ($s < 3600) return floor($s / 60) . ' min ago';
    if ($s < 86400) return floor($s / 3600) . ' h ago';
    return floor($s / 86400) . ' day' . (floor($s / 86400) > 1 ? 's' : '') . ' ago';
}

function age_from($dob): string
{
    return $dob ? (string) (new DateTime($dob))->diff(new DateTime())->y : '';
}

/** Status in plain words (what the patient sees) and the badge colour */
function status_label(string $status, string $audience = 'staff'): string
{
    $patient = [
        'pending' => 'Request received', 'confirmed' => 'Confirmed', 'reschedule_requested' => 'Reschedule requested',
        'completed' => 'Completed', 'cancelled' => 'Cancelled', 'no_show' => 'Missed',
    ];
    $staff = [
        'pending' => 'Awaiting review', 'confirmed' => 'Confirmed', 'reschedule_requested' => 'Reschedule requested',
        'completed' => 'Completed', 'cancelled' => 'Cancelled', 'no_show' => 'No-show',
    ];
    $map = $audience === 'patient' ? $patient : $staff;
    return $map[$status] ?? $status;
}

function status_badge(string $status, string $audience = 'staff'): string
{
    $colors = [
        'pending' => 'warning', 'confirmed' => 'primary', 'reschedule_requested' => 'info',
        'completed' => 'success', 'cancelled' => 'secondary', 'no_show' => 'danger',
    ];
    return '<span class="badge badge-' . ($colors[$status] ?? 'light') . '">' . e(status_label($status, $audience)) . '</span>';
}

function window_label(string $w): string
{
    return ['morning' => 'Morning', 'afternoon' => 'Afternoon', 'any' => 'No preference'][$w] ?? $w;
}

function day_name(int $d): string
{
    return [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'][$d] ?? '';
}

/** Round profile photo or initials */
function avatar(?string $photo, string $name, int $size = 40, string $extra = ''): string
{
    if ($photo) {
        return '<img src="' . e(asset($photo)) . '" alt="" class="avatar-img ' . $extra . '" width="' . $size . '" height="' . $size . '" style="width:' . $size . 'px;height:' . $size . 'px">';
    }
    $parts = preg_split('/\s+/', trim($name));
    $initials = strtoupper(substr($parts[0] ?? '', 0, 1) . substr($parts[1] ?? '', 0, 1));
    return '<span class="avatar-initials ' . $extra . '" style="width:' . $size . 'px;height:' . $size . 'px;font-size:' . round($size * .38) . 'px">' . e($initials) . '</span>';
}

function selected($a, $b): string
{
    return (string) $a === (string) $b ? ' selected' : '';
}

function checked($cond): string
{
    return $cond ? ' checked' : '';
}

/** Render a view file with variables; returns the HTML */
function render_view(string $__view, array $__data = []): string
{
    // odd names so a view variable called $view or $data cannot replace them
    extract($__data, EXTR_SKIP);
    ob_start();
    require APP . '/views/' . $__view . '.php';
    return ob_get_clean();
}
