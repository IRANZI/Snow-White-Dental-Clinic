<?php
/**
 * Reminders, run every hour by Windows Task Scheduler (or cron on Linux):
 *   C:\xampp\php\php.exe C:\xampp\htdocs\clemence\database\reminders.php
 * - email the patient and the dentist about visits in the next 24 hours (once)
 * - remind the Administrator of follow-ups due within 3 days (in-app)
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
define('ROOT', dirname(__DIR__));
define('APP', ROOT . '/app');
require APP . '/config/config.php';
require APP . '/core/helpers.php';
spl_autoload_register(function ($class) {
    foreach (['core', 'models'] as $dir) {
        if (is_file($f = APP . "/$dir/$class.php")) {
            require $f;
        }
    }
});

$due = DB::all(
    "SELECT appointment_id FROM tbl_appointments
     WHERE status = 'confirmed' AND reminder_sent_at IS NULL
       AND TIMESTAMP(appointment_date, appointment_time) BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 24 HOUR)"
);
foreach ($due as $row) {
    $a = Appointment::find((int) $row['appointment_id']);
    $when = fmt_date($a['appointment_date'], 'l d M Y') . ' at ' . fmt_time($a['appointment_time']);
    Notifier::notify((int) $a['patient_user_id'], 'Reminder: your visit tomorrow',
        "This is a reminder of your {$a['service_name']} visit with {$a['dentist_name']} on $when.\nIf you cannot come, please call " . setting('phone') . '.', 'portal/appointments');
    Notifier::notify((int) $a['dentist_user_id'], 'Reminder: upcoming visit', "{$a['patient_name']} - {$a['service_name']} on $when.", 'schedule/visit/' . $a['appointment_id']);
    DB::update('tbl_appointments', ['reminder_sent_at' => date('Y-m-d H:i:s')], 'appointment_id = ?', [$a['appointment_id']]);
}

// follow-ups: one in-app reminder per follow-up when it comes within 3 days
$fu = DB::all(
    "SELECT f.followup_id, f.due_date, u.user_names FROM tbl_followups f JOIN tbl_patients p ON p.patient_id = f.patient_id
     JOIN tbl_users u ON u.user_id = p.user_id
     WHERE f.status = 'open' AND f.due_date <= DATE_ADD(CURDATE(), INTERVAL 3 DAY)
       AND NOT EXISTS (SELECT 1 FROM tbl_notifications n WHERE n.link = CONCAT('followups#f', f.followup_id))"
);
foreach ($fu as $f) {
    Notifier::admins('Follow-up approaching', "{$f['user_names']}: follow-up due " . fmt_date($f['due_date']) . '.', 'followups#f' . $f['followup_id'], false);
}

$announcements = Announcement::emailDuePublications();
echo date('Y-m-d H:i') . ': ' . count($due) . ' visit reminder(s), ' . count($fu)
    . ' follow-up reminder(s), ' . $announcements . " due announcement email(s) processed\n";
