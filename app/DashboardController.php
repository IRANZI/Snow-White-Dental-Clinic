<?php
/**
 * Landing page after sign-in; its content depends on the role.
 */
class DashboardController extends Controller
{
    public function index()
    {
        $user = $this->authorize('dashboard');

        if (Auth::is(Auth::PATIENT)) {
            $patient = Auth::patient();
            $this->view('dashboard/patient', [
                'title' => 'My dashboard',
                'user' => $user,
                'patient' => $patient,
                'upcoming' => DB::all(
                    "SELECT a.*, s.service_name, u.user_names AS dentist_name FROM tbl_appointments a
                     JOIN tbl_services s ON s.service_id = a.service_id
                     LEFT JOIN tbl_staff st ON st.staff_id = a.dentist_id LEFT JOIN tbl_users u ON u.user_id = st.user_id
                     WHERE a.patient_id = ? AND a.status IN ('pending','confirmed','reschedule_requested')
                     ORDER BY COALESCE(a.appointment_date, a.requested_date)",
                    [$patient['patient_id']]
                ),
            ]);
        }

        if (Auth::is(Auth::DENTIST)) {
            $staff = Auth::staff();
            $sid = (int) ($staff['staff_id'] ?? 0);
            $this->view('dashboard/dentist', [
                'title' => 'Dashboard',
                'today' => DB::all(
                    "SELECT a.*, s.service_name, u.user_names AS patient_name, p.allergies, p.medical_conditions
                     FROM tbl_appointments a JOIN tbl_services s ON s.service_id = a.service_id
                     JOIN tbl_patients p ON p.patient_id = a.patient_id JOIN tbl_users u ON u.user_id = p.user_id
                     WHERE a.dentist_id = ? AND a.appointment_date = CURDATE() AND a.status IN ('confirmed','completed','no_show')
                     ORDER BY a.appointment_time",
                    [$sid]
                ),
                'week' => (int) DB::value("SELECT COUNT(*) FROM tbl_appointments WHERE dentist_id = ? AND status = 'confirmed' AND YEARWEEK(appointment_date, 1) = YEARWEEK(CURDATE(), 1)", [$sid]),
                'month' => (int) DB::value("SELECT COUNT(*) FROM tbl_appointments WHERE dentist_id = ? AND status = 'completed' AND DATE_FORMAT(appointment_date, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')", [$sid]),
                'sentBack' => (int) DB::value("SELECT COUNT(*) FROM tbl_appointments WHERE dentist_id = ? AND status = 'reschedule_requested'", [$sid]),
            ]);
        }

        // Administrator and other staff (Section 8.1)
        $stats = [
            'pending'    => (int) DB::value("SELECT COUNT(*) FROM tbl_appointments WHERE status = 'pending'"),
            'overdue'    => (int) DB::value("SELECT COUNT(*) FROM tbl_appointments WHERE status = 'pending' AND created_at < ?", [$this->oneWorkingDayAgo()]),
            'today'      => (int) DB::value("SELECT COUNT(*) FROM tbl_appointments WHERE status = 'confirmed' AND appointment_date = CURDATE()"),
            'reschedule' => (int) DB::value("SELECT COUNT(*) FROM tbl_appointments WHERE status = 'reschedule_requested'"),
            'messages'   => (int) DB::value('SELECT COUNT(*) FROM tbl_messages WHERE from_clinic = 0 AND is_read = 0'),
            'week'       => (int) DB::value("SELECT COUNT(*) FROM tbl_appointments WHERE status IN ('confirmed','completed') AND YEARWEEK(appointment_date, 1) = YEARWEEK(CURDATE(), 1)"),
            'followups'  => (int) DB::value("SELECT COUNT(*) FROM tbl_followups WHERE status = 'open' AND due_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)"),
            'lowstock'   => (int) DB::value('SELECT COUNT(*) FROM tbl_medicines WHERE is_active = 1 AND stock_qty <= reorder_level'),
        ];
        $idle = DB::all(
            "SELECT u.user_names FROM tbl_staff st JOIN tbl_users u ON u.user_id = st.user_id AND u.status = 'active'
             WHERE st.is_dentist = 1 AND st.staff_status = 'active'
               AND NOT EXISTS (SELECT 1 FROM tbl_appointments a WHERE a.dentist_id = st.staff_id AND a.appointment_date = CURDATE() AND a.status IN ('confirmed','completed'))
             ORDER BY u.user_names"
        );
        $queue = DB::all(
            "SELECT a.appointment_id, a.requested_date, a.preferred_window, a.created_at, s.service_name, u.user_names AS patient_name
             FROM tbl_appointments a JOIN tbl_services s ON s.service_id = a.service_id
             JOIN tbl_patients p ON p.patient_id = a.patient_id JOIN tbl_users u ON u.user_id = p.user_id
             WHERE a.status = 'pending' ORDER BY a.created_at LIMIT 8"
        );
        $this->view('dashboard/admin', [
            'title' => 'Dashboard', 'stats' => $stats, 'idle' => $idle, 'queue' => $queue,
            'overdueSince' => $this->oneWorkingDayAgo(),
            'd' => $this->templateCharts(),
            'scripts' => ['vendors/chart.js/Chart.min.js', 'vendors/progressbar.js/progressbar.min.js', 'js/clinic-dashboard.js'],
        ]);
    }

    /** Real data for the template's dashboard cards (same card types as the CelestialUI dashboard) */
    private function templateCharts(): array
    {
        // days helper: Y-m-d => label, for the last $n days
        $days = function (int $n): array {
            $out = [];
            for ($i = $n - 1; $i >= 0; $i--) {
                $out[date('Y-m-d', strtotime("-$i days"))] = date('d M', strtotime("-$i days"));
            }
            return $out;
        };
        $fill = function (array $keys, array $rows, string $col = 'n'): array {
            $map = array_column($rows, $col, 'k');
            return array_map(fn($k) => (int) ($map[$k] ?? 0), $keys);
        };

        // 1. requests handled in the last 30 days (progress circle + legend)
        $status = array_column(DB::all(
            "SELECT status, COUNT(*) AS n FROM tbl_appointments WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) GROUP BY status"
        ), 'n', 'status');
        $total30 = array_sum($status);

        // 2. requests per day, last 14 days (template "Events" chart)
        $d14 = $days(14);
        $k14 = array_keys($d14);
        $received = DB::all("SELECT DATE(created_at) AS k, COUNT(*) AS n FROM tbl_appointments WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY) GROUP BY k");
        $confirmed = DB::all("SELECT DATE(confirmed_at) AS k, COUNT(*) AS n FROM tbl_appointments WHERE confirmed_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY) GROUP BY k");
        $cancelled = DB::all("SELECT DATE(cancelled_at) AS k, COUNT(*) AS n FROM tbl_appointments WHERE cancelled_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY) GROUP BY k");

        // 3. today (template "Device stats")
        $today = DB::one(
            "SELECT SUM(status IN ('confirmed','completed','no_show')) AS booked, SUM(status = 'completed') AS completed,
                    SUM(status = 'no_show') AS no_show, SUM(status = 'confirmed') AS waiting
             FROM tbl_appointments WHERE appointment_date = CURDATE()"
        );
        $working = (int) DB::value(
            "SELECT COUNT(*) FROM tbl_staff st JOIN tbl_schedules sc ON sc.staff_id = st.staff_id AND sc.day_of_week = ?
             WHERE st.is_dentist = 1 AND st.staff_status = 'active'
               AND NOT EXISTS (SELECT 1 FROM tbl_blocked_days b WHERE b.staff_id = st.staff_id AND b.block_date = CURDATE())",
            [(int) date('N')]
        );

        // 4. dentist workload this month (template employee list)
        $workload = DB::all(
            "SELECT u.user_names AS dentist, SUM(a.status = 'completed') AS completed,
                    SUM(a.status IN ('confirmed','completed','no_show')) AS booked
             FROM tbl_staff st JOIN tbl_users u ON u.user_id = st.user_id AND u.status = 'active'
             LEFT JOIN tbl_appointments a ON a.dentist_id = st.staff_id AND DATE_FORMAT(a.appointment_date, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')
             WHERE st.is_dentist = 1 GROUP BY st.staff_id, u.user_names ORDER BY booked DESC, u.user_names"
        );

        // 5. last 6 months (template "Sales Analytics" lines) and new patients (stacked bars)
        $months = [];
        for ($i = 5; $i >= 0; $i--) {
            $months[date('Y-m', strtotime("first day of -$i month"))] = date('M Y', strtotime("first day of -$i month"));
        }
        $km = array_keys($months);
        $since = $km[0] . '-01';
        $m = DB::all(
            "SELECT DATE_FORMAT(created_at, '%Y-%m') AS k, COUNT(*) AS n, SUM(status = 'completed') AS completed,
                    SUM(status IN ('cancelled','no_show')) AS lost
             FROM tbl_appointments WHERE created_at >= ? GROUP BY k",
            [$since]
        );
        $np = DB::all(
            "SELECT DATE_FORMAT(created_at, '%Y-%m') AS k, SUM(gender = 'female') AS female, SUM(gender = 'male') AS male,
                    SUM(gender IS NULL OR gender = 'other') AS other
             FROM tbl_patients WHERE created_at >= ? GROUP BY k",
            [$since]
        );

        // 6. booked vs completed visits, last 30 days (template "E-Commerce Analytics")
        $d30 = $days(30);
        $k30 = array_keys($d30);
        $req30 = $fill($k30, DB::all("SELECT DATE(created_at) AS k, COUNT(*) AS n FROM tbl_appointments WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 29 DAY) GROUP BY k"));
        $vis30 = $fill($k30, DB::all("SELECT appointment_date AS k, COUNT(*) AS n FROM tbl_appointments WHERE status = 'completed' AND appointment_date >= DATE_SUB(CURDATE(), INTERVAL 29 DAY) GROUP BY k"));

        // 7. services in the last 90 days (template progress bars) and new sign-ups (gradient chart)
        $services = DB::all(
            "SELECT s.service_name, COUNT(a.appointment_id) AS n FROM tbl_services s
             LEFT JOIN tbl_appointments a ON a.service_id = s.service_id AND a.created_at >= DATE_SUB(CURDATE(), INTERVAL 90 DAY)
             WHERE s.is_active = 1 GROUP BY s.service_id ORDER BY s.display_order"
        );
        $signups = $fill($k30, DB::all("SELECT DATE(created_at) AS k, COUNT(*) AS n FROM tbl_patients WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 29 DAY) GROUP BY k"));

        return [
            'status' => $status,
            'total30' => $total30,
            'handled' => $total30 ? round(($total30 - (int) ($status['pending'] ?? 0)) / $total30, 2) : 0,
            'events' => ['labels' => array_values($d14), 'received' => $fill($k14, $received), 'confirmed' => $fill($k14, $confirmed), 'cancelled' => $fill($k14, $cancelled)],
            'today' => array_map('intval', $today ?: []) + ['working' => $working],
            'workload' => $workload,
            'months' => [
                'labels' => array_values($months),
                'requests' => $fill($km, $m), 'completed' => $fill($km, $m, 'completed'), 'lost' => $fill($km, $m, 'lost'),
                'female' => $fill($km, $np, 'female'), 'male' => $fill($km, $np, 'male'), 'other' => $fill($km, $np, 'other'),
            ],
            'patients' => (int) DB::value("SELECT COUNT(*) FROM tbl_patients p JOIN tbl_users u ON u.user_id = p.user_id WHERE u.status <> 'deleted'"),
            'newMonth' => (int) DB::value("SELECT COUNT(*) FROM tbl_patients WHERE DATE_FORMAT(created_at, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')"),
            'days30' => ['labels' => array_values($d30), 'requests' => $req30, 'visits' => $vis30],
            'services' => $services,
            'servicesTotal' => array_sum(array_column($services, 'n')),
            'signups' => $signups,
        ];
    }

    /** Requests older than one working day are highlighted (the clinic works every day, 24 hours) */
    private function oneWorkingDayAgo(): string
    {
        return date('Y-m-d H:i:s', strtotime('-1 day'));
    }
}
