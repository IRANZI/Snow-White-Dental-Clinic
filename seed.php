<?php
/**
 * Startup seeder – runs on every container start before Apache.
 * Seeds tbl_settings with the clinic's images, hours and any other
 * defaults that must exist for the site to look correct.
 * Uses REPLACE INTO so re-running is always safe.
 */
$host  = getenv('DB_HOST');
$port  = getenv('DB_PORT') ?: '3306';
$name  = getenv('DB_NAME');
$user  = getenv('DB_USER');
$pass  = getenv('DB_PASS');
$sslCa = getenv('DB_SSL_CA') ?: '/etc/ssl/certs/ca-certificates.crt';

if (!$host || !$name || !$user) {
    echo "Skipping seeder: DB environment variables not set.\n";
    exit(0);
}

try {
    $options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];
    if ($sslCa && is_file($sslCa)) {
        $options[PDO::MYSQL_ATTR_SSL_CA]              = $sslCa;
        $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
    }
    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4",
        $user, $pass, $options
    );

    // ---- site images and opening hours ----
    $settings = [
        'hero_image'     => 'uploads/site/clinic-hero.jpg',
        'about_image'    => 'uploads/site/clinic-about.jpg',
        'location_image' => 'uploads/site/clinic-exterior.jpg',
        'hours_text'     => "Monday \xe2\x80\x93 Saturday: 8h \xe2\x80\x93 21h\nSunday: 9h \xe2\x80\x93 19h",
    ];
    $stmt = $pdo->prepare('REPLACE INTO tbl_settings (setting_key, setting_value) VALUES (?, ?)');
    foreach ($settings as $key => $value) {
        $stmt->execute([$key, $value]);
        echo "  seeded setting: $key\n";
    }

    // ---- admin account: real clinic email + new password ----
    $adminEmail = 'snowwhitedentalclinic66@gmail.com';
    $adminHash  = password_hash('Snow$White#26', PASSWORD_DEFAULT);
    $pdo->prepare(
        "UPDATE tbl_users SET user_email = ?, password = ?, email_verified = 1
         WHERE role_id = 1 LIMIT 1"
    )->execute([$adminEmail, $adminHash]);
    echo "  admin credentials updated: $adminEmail\n";

    echo "Seeder complete.\n";
} catch (Throwable $e) {
    // Never block Apache from starting because of a seed failure
    echo "Seeder warning: " . $e->getMessage() . "\n";
}
