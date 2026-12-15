<?php
/**
 * One-time installer. Run from the command line only:
 *   C:\xampp\php\php.exe database\install.php
 * Creates the database, the tables and the starting data. Safe to run again:
 * existing rows are kept. Web access to /database is blocked by .htaccess.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Run this installer from the command line.');
}

define('ROOT', dirname(__DIR__));
define('APP', ROOT . '/app');
require APP . '/config/config.php';
require APP . '/core/helpers.php';
spl_autoload_register(function ($class) {
    foreach (['core', 'models', 'controllers', ''] as $dir) {
        if (is_file($f = APP . "/$dir/$class.php")) {
            require $f;
        }
    }
});

if (filter_var(getenv('DB_CREATE_DATABASE') ?: 'true', FILTER_VALIDATE_BOOLEAN)) {
    $server = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=utf8mb4', DB_USER, DB_PASS, database_pdo_options());
    $server->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    echo "Database " . DB_NAME . " ready\n";
} else {
    echo "Using pre-created database " . DB_NAME . "\n";
}

$pdo = DB::pdo();
foreach (array_filter(array_map('trim', explode(";\n", file_get_contents(__DIR__ . '/schema.sql')))) as $sql) {
    if (preg_match('/^\s*(--[^\n]*\n\s*)*$/', $sql)) {
        continue;
    }
    $pdo->exec($sql);
}
echo "Tables created\n";

if (!DB::value("SHOW COLUMNS FROM tbl_posts LIKE 'published_at'")) {
    DB::run('ALTER TABLE tbl_posts ADD COLUMN published_at DATETIME NULL AFTER created_at');
    DB::run('UPDATE tbl_posts SET published_at = created_at WHERE published_at IS NULL');
    DB::run("UPDATE tbl_posts SET emailed_at = NOW() WHERE is_published = 1 AND emailed_at IS NULL");
}
if (!DB::value("SHOW COLUMNS FROM tbl_service_cases LIKE 'photo_consent'")) {
    DB::run('ALTER TABLE tbl_service_cases ADD COLUMN photo_consent TINYINT(1) NOT NULL DEFAULT 0 AFTER after_image');
}

// gallery videos (databases installed before media_type existed)
if (!DB::value("SHOW COLUMNS FROM tbl_gallery LIKE 'media_type'")) {
    DB::run("ALTER TABLE tbl_gallery ADD COLUMN media_type VARCHAR(10) NOT NULL DEFAULT 'image' AFTER file_path");
}

// stock movement columns for databases installed before purchase tracking was added
foreach ([
    'purchase_id' => 'INT NULL AFTER medicine_id',
    'source' => "ENUM('purchase','opening','adjustment','return') NOT NULL DEFAULT 'purchase' AFTER expiry_date",
    'note' => 'VARCHAR(255) NULL AFTER source',
] as $column => $definition) {
    if (!DB::value("SHOW COLUMNS FROM tbl_stock_in LIKE '$column'")) {
        DB::run("ALTER TABLE tbl_stock_in ADD COLUMN $column $definition");
    }
}

// stock movements for data entered before tbl_stock_out existed (safe to run again)
DB::run("UPDATE tbl_stock_in SET source = 'opening', note = 'Opening stock', batch_no = NULL WHERE batch_no = 'opening stock'");
$n = DB::run(
    "INSERT INTO tbl_stock_out (medicine_id, quantity, reason, assignment_id, note, recorded_by, recorded_at)
     SELECT a.medicine_id, a.quantity, 'dispensed', a.assignment_id, 'Given to patient', a.assigned_by, a.assigned_at
     FROM tbl_assignment a WHERE NOT EXISTS (SELECT 1 FROM tbl_stock_out o WHERE o.assignment_id = a.assignment_id)"
)->rowCount();
if ($n) {
    echo "$n earlier medicine assignment(s) recorded as stock out\n";
}

// ---------- company, site ----------
if (!DB::value('SELECT COUNT(*) FROM tbl_company')) {
    $comp = DB::insert('tbl_company', ['comp_name' => 'SNOW WHITE DENTAL CLINIC']);
    DB::insert('tbl_sites', ['comp_id' => $comp, 'site_name' => 'Remera - KG 17 Ave', 'latitude' => -1.9539167, 'longitude' => 30.1133056]);
}
$siteId = (int) DB::value('SELECT MIN(site_id) FROM tbl_sites');

// ---------- roles (ids are fixed: see Auth constants) ----------
$roles = [1 => 'Administrator', 2 => 'Dentist', 3 => 'Patient', 4 => 'System Admin',
          5 => 'Receptionist', 6 => 'Clinic Manager', 7 => 'Dental Assistant', 8 => 'Customer Support'];
foreach ($roles as $id => $name) {
    DB::run('INSERT IGNORE INTO tbl_role (role_id, role_name) VALUES (?, ?)', [$id, $name]);
}
Menu::seedDefaults();
echo "Roles and menus ready (Administrator holds every staff menu)\n";

// ---------- website settings ----------
$settings = [
    'clinic_name'   => 'SNOW WHITE DENTAL CLINIC',
    'tagline'       => 'CREATE YOUR CONFIDENCE',
    'address'       => 'Remera, Nyabisindu, Rugarama, KG 17 Ave, Gasabo, Kigali',
    'phone'         => '0792282561',
    'whatsapp'      => '250792282561',
    'email'         => 'snowwhitedentalclinic66@gmail.com',
    'hours_text'    => "Open 24 hours, 7 days a week\nMonday to Sunday, day and night (including public holidays)",
    'latitude'      => '-1.9539167',
    'longitude'     => '30.1133056',
    'hero_title'    => 'Gentle, modern dental care in Kigali',
    'hero_text'     => 'Request your visit online. Our team reviews every request and books you with the dentist best suited to your needs.',
    'hero_image'    => 'uploads/site/clinic-hero.jpg',
    'about_title'   => 'About our clinic',
    'about_text'    => 'SNOW WHITE DENTAL CLINIC in Remera offers complete dental care for adults and children: from check-ups and fillings to root canal treatment, orthodontics, crowns and gum care. Every visit is planned around you.',
    'about_image'   => 'uploads/site/clinic-about.jpg',
    'location_image' => 'uploads/site/clinic-about.jpg',
    'mission'       => 'To provide accessible, high-quality, and compassionate dental care that helps every patient achieve a healthy, confident smile.',
    'vision'        => 'To be a trusted leading dental clinic known for excellent care, modern treatment, and beautiful, healthy smiles.',
    'values'        => "Excellence: We provide high-quality dental care.\nCompassion: We treat every patient with kindness and respect.\nIntegrity: We are honest, professional, and trustworthy.\nPatient-Centered Care: Your comfort, needs, and safety come first.\nInnovation: We embrace modern dental technology and techniques.",
    'why_choose_us' => "Experienced, licensed dentists|Each request is reviewed and matched to the right dentist for your treatment.\nCare for the whole family|Gentle pediatric dentistry for children and complete care for adults.\nModern, sterile equipment|Strict hygiene and safety standards in every treatment room.\nClear communication|You are notified at every step: request received, confirmed, and after your visit.",
    'facebook'      => '',
    'instagram'     => '',
    'x'             => '',
    'youtube'       => '',
    'tiktok'        => '',
];
foreach ($settings as $k => $v) {
    DB::run('INSERT IGNORE INTO tbl_settings (setting_key, setting_value) VALUES (?, ?)', [$k, $v]);
}

// ---------- clinic hours: open 24 hours, every day ----------
for ($d = 1; $d <= 7; $d++) {
    DB::run(
        'INSERT IGNORE INTO tbl_clinic_hours (day_of_week, open_time, close_time, is_closed) VALUES (?, ?, ?, ?)',
        [$d, '00:00:00', '23:59:00', 0]
    );
}

// ---------- the eight services, in the clinic's order ----------
$services = [
    ['Restorative dentistry', 'Restorative', 'Repair and restore damaged or decayed teeth.', 45, 'restorative-dentistry', 0],
    ['Conservative dentistry', 'Conservative', 'Minimally invasive tooth preservation and preventive restoration.', 45, 'conservative-dentistry', 0],
    ['Pediatric dentistry', 'Pediatric', 'Gentle dental care and oral health support for children.', 30, 'pediatric-dentistry', 1],
    ['Cosmetic dentistry', 'Cosmetic', 'Smile enhancement and aesthetic dental care.', 60, 'cosmetic-dentistry', 0],
    ['Orthodontics', 'Orthodontics', 'Teeth alignment and bite correction.', 60, 'orthodontics', 0],
    ['Endodontics', 'Endodontics', 'Root canal therapy and advanced tooth pulp treatment.', 60, 'endodontics', 0],
    ['Prosthodontics', 'Prosthodontics', 'Crowns, bridges and dentures.', 75, 'prosthodontics', 0],
    ['Periodontics', 'Periodontics', 'Gum disease treatment and periodontal health management.', 45, 'periodontics', 0],
];
if (!DB::value('SELECT COUNT(*) FROM tbl_services')) {
    foreach ($services as $i => $s) {
        DB::insert('tbl_services', [
            'service_name' => $s[0], 'category' => $s[1], 'description' => $s[2], 'duration_min' => $s[3],
            'image' => 'uploads/services/' . str_replace('-', '', $s[4]) . '.svg', 'display_order' => $i + 1, 'is_pediatric' => $s[5],
        ]);
    }
    echo "Eight services added\n";
}

// ---------- medicine lookups ----------
foreach ([['Analgesics', 'Pain relief'], ['Antibiotics', 'Treatment of infection'], ['Anti-inflammatory', 'Swelling and inflammation'],
          ['Local anaesthetics', 'Used during procedures'], ['Antiseptic mouthwash', 'Oral hygiene and healing'], ['Fluoride products', 'Prevention of decay']] as $c) {
    DB::run('INSERT IGNORE INTO tbl_categories (category_name, description) VALUES (?, ?)', $c);
}
foreach ([['Tablet', 'tab'], ['Capsule', 'cap'], ['Bottle', 'btl'], ['Millilitre', 'ml'], ['Cartridge', 'ctg'], ['Tube', 'tube'], ['Sachet', 'sct']] as $u) {
    DB::run('INSERT IGNORE INTO tbl_units (unit_name, unit_abbr) VALUES (?, ?)', $u);
}

// ---------- first Administrator and System Admin ----------
if (!DB::value('SELECT COUNT(*) FROM tbl_users WHERE role_id = ?', [Auth::ADMIN])) {
    $adminPass = (string) (getenv('INITIAL_ADMIN_PASSWORD') ?: '');
    if (strlen($adminPass) < 12) {
        throw new RuntimeException('Set INITIAL_ADMIN_PASSWORD to a unique password of at least 12 characters before creating the first administrator.');
    }
    $uid = DB::insert('tbl_users', [
        'user_names' => 'Clinic Administrator', 'user_email' => 'admin@snowwhitedental.rw', 'user_phone' => '0792282561',
        'role_id' => Auth::ADMIN, 'site_id' => $siteId, 'password' => password_hash($adminPass, PASSWORD_DEFAULT),
        'email_verified' => 1, 'status' => 'active',
    ]);
    DB::insert('tbl_staff', ['user_id' => $uid, 'employee_no' => 'EMP-0001', 'job_title' => 'Administrator', 'hire_date' => date('Y-m-d')]);
    echo "Administrator created: admin@snowwhitedental.rw\n";
}
$sysadminPass = (string) (getenv('INITIAL_SYSADMIN_PASSWORD') ?: '');
if ($sysadminPass !== '' && !DB::value('SELECT COUNT(*) FROM tbl_users WHERE role_id = ?', [Auth::SYSADMIN])) {
    $uid = DB::insert('tbl_users', [
        'user_names' => 'System Administrator', 'user_email' => 'sysadmin@snowwhitedental.rw',
        'role_id' => Auth::SYSADMIN, 'site_id' => $siteId, 'password' => password_hash($sysadminPass, PASSWORD_DEFAULT),
        'email_verified' => 1, 'status' => 'active',
    ]);
    DB::insert('tbl_staff', ['user_id' => $uid, 'employee_no' => 'EMP-0002', 'job_title' => 'System Administrator', 'hire_date' => date('Y-m-d')]);
    echo "System administrator created: sysadmin@snowwhitedental.rw\n";
}

// ---------- optional demo dentists: php database/install.php --demo ----------
if (in_array('--demo', $argv, true) && !DB::value('SELECT COUNT(*) FROM tbl_staff WHERE is_dentist = 1')) {
    $demoDentistPass = (string) (getenv('DEMO_DENTIST_PASSWORD') ?: '');
    if (strlen($demoDentistPass) < 12) {
        throw new RuntimeException('Set DEMO_DENTIST_PASSWORD to a unique password of at least 12 characters before adding demo dentists.');
    }
    $demo = [
        ['Demo Dentist One', 'dentist1@snowwhitedental.rw', 'General & restorative dentistry', [1, 2, 3, 4, 8]],
        ['Demo Dentist Two', 'dentist2@snowwhitedental.rw', 'Orthodontics & endodontics', [1, 4, 5, 6, 7]],
    ];
    foreach ($demo as $i => $d) {
        $uid = DB::insert('tbl_users', [
            'user_names' => $d[0], 'user_email' => $d[1], 'role_id' => Auth::DENTIST, 'site_id' => $siteId,
            'password' => password_hash($demoDentistPass, PASSWORD_DEFAULT), 'email_verified' => 1,
        ]);
        $sid = DB::insert('tbl_staff', [
            'user_id' => $uid, 'employee_no' => sprintf('EMP-%04d', 10 + $i), 'job_title' => 'Dentist', 'hire_date' => date('Y-m-d'),
            'is_dentist' => 1, 'specialisation' => $d[2], 'licence_no' => 'DEMO-' . ($i + 1), 'show_public' => 0,
        ]);
        foreach ($d[3] as $order) {
            DB::run('INSERT IGNORE INTO tbl_dentist_services (staff_id, service_id) SELECT ?, service_id FROM tbl_services WHERE display_order = ?', [$sid, $order]);
        }
        for ($day = 1; $day <= 6; $day++) {
            DB::insert('tbl_schedules', ['staff_id' => $sid, 'day_of_week' => $day, 'start_time' => '08:00:00', 'end_time' => '17:00:00', 'slot_interval' => 15]);
        }
        echo "Demo dentist created: {$d[1]} (remove before launch)\n";
    }
}

echo "Done. Open " . BASE_URL . " in the browser.\n";
