<?php
/**
 * Reports. Each report is its own sub-menu (reports/{key}) so access is granted per report.
 * Every report filters, prints to PDF (browser print) and exports CSV. No financial reports.
 */
class ReportsController extends Controller
{
    /** key => [title, group, what it shows, filters] */
    const REPORTS = [
        // patients
        'patients'      => ['Patients received', 'Patients', 'Patients who came to the clinic in the period, with gender, age, service and dentist.', ['dates', 'gender', 'age', 'service', 'dentist', 'visit']],
        'newpatients'   => ['New patients registered', 'Patients', 'Patients who registered in the period (online or at the front desk).', ['dates', 'gender', 'age']],
        'demographics'  => ['Patients by age and gender', 'Patients', 'All registered patients grouped by age group and gender (aggregate only).', ['gender']],
        // appointments
        'appointments'  => ['Appointment list', 'Appointments', 'Every appointment in the period with its status, service and dentist.', ['dates', 'status', 'service', 'dentist', 'gender']],
        'requests'      => ['Requests by status', 'Appointments', 'Requests received, confirmed, declined, cancelled, completed and no-show per day, week or month.', ['dates', 'group']],
        'services'      => ['Appointments by service', 'Appointments', 'How many requests and visits each service had.', ['dates', 'gender']],
        'workload'      => ['Dentist workload', 'Appointments', 'Appointments and booked minutes per dentist and per day.', ['dates', 'dentist']],
        'allocation'    => ['Time to allocation', 'Appointments', 'How long requests waited before a dentist was allocated (average and longest).', ['dates', 'service']],
        'rates'         => ['No-show & cancellation rate', 'Appointments', 'Share of visits missed or cancelled, per service.', ['dates']],
        'cancellations' => ['Cancellations & no-shows', 'Appointments', 'Each cancelled or missed appointment with the reason and who cancelled.', ['dates', 'cancel', 'gender']],
        // clinical
        'followups'     => ['Pending follow-ups', 'Clinical', 'Every open follow-up reminder: overdue, due this week, or later.', []],
        'records'       => ['Dental records written', 'Clinical', 'Number of records per dentist and record type (no clinical content).', ['dates', 'dentist']],
        // medicines
        'stock'         => ['Stock level', 'Medicines', 'Current stock of every medicine against its reorder level.', ['category', 'level']],
        'movements'     => ['Stock movement summary', 'Medicines', 'Per medicine for the period: opening, received, given to patients, other out, closing.', ['dates', 'category']],
        'stockin'       => ['Stock received', 'Medicines', 'Medicines received in the period: purchases with supplier, batch and expiry, opening stock, count corrections.', ['dates', 'category']],
        'stockout'      => ['Stock out', 'Medicines', 'Every quantity that left the stock: given to patients, expired, damaged, lost, returned.', ['dates', 'reason', 'category']],
        'expiry'        => ['Expiring batches', 'Medicines', 'Batches whose expiry date falls within the chosen number of days (or already passed).', ['days', 'category']],
        'dispensing'    => ['Medicines given to patients', 'Medicines', 'Every medicine given, to whom, how much and by whom.', ['dates', 'gender', 'category', 'dentist']],
        'medicines'     => ['Medicine usage summary', 'Medicines', 'Total quantity given per medicine in the period, with stock left.', ['dates', 'category']],
    ];

    const AGE_GROUPS = ['0-12' => [0, 12], '13-17' => [13, 17], '18-35' => [18, 35], '36-59' => [36, 59], '60+' => [60, 200], 'unknown' => null];

    /** Overview: every report this user may open */
    public function index()
    {
        $this->authorize('reports');
        $groups = [];
        foreach (self::REPORTS as $key => $r) {
            if (Auth::can('reports/' . $key)) {
                $groups[$r[1]][$key] = $r;
            }
        }
        $this->view('reports/index', ['title' => 'Reports', 'groups' => $groups]);
    }

    /** One report: /reports/{key} */
    public function show($key = '')
    {
        if (!isset(self::REPORTS[$key])) {
            $this->notFound();
        }
        $this->authorize('reports/' . $key);
        $def = self::REPORTS[$key];
        $f = [
            'from' => input('from') ?: date('Y-m-01'),
            'to' => input('to') ?: date('Y-m-d'),
            'gender' => in_array(input('gender'), ['female', 'male', 'other', 'unknown'], true) ? input('gender') : '',
            'age' => array_key_exists(input('age'), self::AGE_GROUPS) ? input('age') : '',
            'service' => (int) input('service'),
            'dentist' => (int) input('dentist'),
            'status' => isset(Appointment::TRANSITIONS[input('status')]) ? input('status') : '',
            'visit' => in_array(input('visit'), ['completed', 'booked', 'all'], true) ? input('visit') : 'completed',
            'cancel' => in_array(input('cancel'), ['cancelled', 'no_show'], true) ? input('cancel') : '',
            'group' => in_array(input('group'), ['day', 'week', 'month'], true) ? input('group') : 'day',
            'category' => (int) input('category'),
            'level' => in_array(input('level'), ['low', 'out', 'ok'], true) ? input('level') : '',
            'days' => in_array((int) input('days'), [30, 60, 90, 180, 365], true) ? (int) input('days') : 90,
            'reason' => isset(Stock::OUT_REASONS[input('reason')]) ? input('reason') : '',
        ];
        [$columns, $rows, $summary] = $this->build($key, $f);
        // 15.00 -> 15, 2.50 -> 2.5 (quantities are stored with two decimals)
        foreach ($rows as &$r) {
            foreach ($r as $k => $v) {
                if (is_string($v) && preg_match('/^-?\d+\.\d+$/', $v)) {
                    $r[$k] = Stock::qty($v);
                }
            }
        }
        unset($r);

        if (input('export') === 'csv') {
            Audit::log('report_exported', 'report', null, "$key {$f['from']}..{$f['to']} csv");
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $key . '_' . date('Ymd') . '.csv"');
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [clinic_name() . ' - ' . $def[0]]);
            fputcsv($out, [$this->filterText($def[3], $f)]);
            foreach ((array) $summary as $l => $v) {
                fputcsv($out, [$l, $v]);
            }
            fputcsv($out, array_values($columns));
            foreach ($rows as $r) {
                fputcsv($out, array_map(fn($k) => $r[$k] ?? '', array_keys($columns)));
            }
            fclose($out);
            exit;
        }
        if (input('export') === 'pdf') {
            $pdf = new Pdf($def[0], $this->filterText($def[3], $f), count($columns) > 5 ? 'L' : 'P');
            $pdf->summary($summary);
            $pdf->table($columns, $rows, [self::class, 'rowColor']);
            $pdf->send($key . '_' . date('Ymd'));
        }
        Audit::log('report_viewed', 'report', null, "$key {$f['from']}..{$f['to']}");
        $this->view('reports/show', [
            'title' => $def[0], 'key' => $key, 'def' => $def, 'f' => $f,
            'columns' => $columns, 'rows' => $rows, 'summary' => $summary,
            'filterText' => $this->filterText($def[3], $f),
            'services' => DB::all('SELECT service_id, service_name FROM tbl_services ORDER BY display_order'),
            'dentists' => AppointmentsController::dentists(),
            'categories' => DB::all('SELECT * FROM tbl_categories ORDER BY category_name'),
        ]);
    }

    /* ---------------- SQL helpers ---------------- */

    /** WHERE pieces for the patient filters (p = tbl_patients) */
    private function patientWhere(array $f, array &$where, array &$params): void
    {
        if ($f['gender'] === 'unknown') {
            $where[] = 'p.gender IS NULL';
        } elseif ($f['gender']) {
            $where[] = 'p.gender = ?';
            $params[] = $f['gender'];
        }
        if ($f['age'] === 'unknown') {
            $where[] = 'p.date_of_birth IS NULL';
        } elseif ($f['age']) {
            [$min, $max] = self::AGE_GROUPS[$f['age']];
            $where[] = 'TIMESTAMPDIFF(YEAR, p.date_of_birth, CURDATE()) BETWEEN ? AND ?';
            array_push($params, $min, $max);
        }
    }

    private function genderSummary(array $rows, string $label = 'Records'): array
    {
        $g = array_count_values(array_map(fn($r) => $r['gender'] ?: 'Not given', $rows));
        return [$label => count($rows), 'Female' => $g['Female'] ?? 0, 'Male' => $g['Male'] ?? 0,
            'Other / not given' => ($g['Other'] ?? 0) + ($g['Not given'] ?? 0)];
    }

    const AGE_SQL = 'TIMESTAMPDIFF(YEAR, p.date_of_birth, CURDATE())';
    const GENDER_SQL = "CONCAT(UPPER(LEFT(COALESCE(p.gender, ''), 1)), SUBSTRING(COALESCE(p.gender, ''), 2))";

    private function build(string $key, array $f): array
    {
        $from = $f['from'];
        $to = $f['to'];
        $range = [$from, $to . ' 23:59:59'];
        $where = [];
        $params = [];

        switch ($key) {
            case 'patients':
                $where[] = 'a.appointment_date BETWEEN ? AND ?';
                array_push($params, $from, $to);
                $where[] = $f['visit'] === 'completed' ? "a.status = 'completed'"
                    : ($f['visit'] === 'booked' ? "a.status IN ('confirmed','completed','no_show')" : "a.status <> 'pending'");
                $this->patientWhere($f, $where, $params);
                if ($f['service']) { $where[] = 'a.service_id = ?'; $params[] = $f['service']; }
                if ($f['dentist']) { $where[] = 'a.dentist_id = ?'; $params[] = $f['dentist']; }
                $rows = DB::all(
                    'SELECT a.appointment_date, TIME_FORMAT(a.appointment_time, "%H:%i") AS time, p.patient_no, u.user_names AS patient,
                            ' . self::GENDER_SQL . ' AS gender, ' . self::AGE_SQL . ' AS age, u.user_phone AS phone,
                            s.service_name, du.user_names AS dentist, a.for_dependant_name AS dependant, a.status
                     FROM tbl_appointments a JOIN tbl_patients p ON p.patient_id = a.patient_id JOIN tbl_users u ON u.user_id = p.user_id
                     JOIN tbl_services s ON s.service_id = a.service_id
                     LEFT JOIN tbl_staff st ON st.staff_id = a.dentist_id LEFT JOIN tbl_users du ON du.user_id = st.user_id
                     WHERE ' . implode(' AND ', $where) . ' ORDER BY a.appointment_date, a.appointment_time',
                    $params
                );
                foreach ($rows as &$r) { $r['status'] = status_label($r['status']); } unset($r);
                $summary = $this->genderSummary($rows, 'Visits') + ['Different patients' => count(array_unique(array_column($rows, 'patient_no')))];
                return [['appointment_date' => 'Date', 'time' => 'Time', 'patient_no' => 'No.', 'patient' => 'Patient', 'gender' => 'Gender', 'age' => 'Age',
                    'phone' => 'Phone', 'service_name' => 'Service', 'dentist' => 'Dentist', 'dependant' => 'Visit for (child)', 'status' => 'Status'], $rows, $summary];

            case 'newpatients':
                $where[] = 'p.created_at BETWEEN ? AND ?';
                array_push($params, ...$range);
                $this->patientWhere($f, $where, $params);
                $rows = DB::all(
                    'SELECT DATE(p.created_at) AS registered, p.patient_no, u.user_names AS patient, ' . self::GENDER_SQL . ' AS gender,
                            ' . self::AGE_SQL . ' AS age, u.user_phone AS phone, p.city,
                            IF(u.email_verified, "Yes", "No") AS verified,
                            (SELECT COUNT(*) FROM tbl_appointments a WHERE a.patient_id = p.patient_id) AS requests
                     FROM tbl_patients p JOIN tbl_users u ON u.user_id = p.user_id
                     WHERE u.status <> "deleted" AND ' . implode(' AND ', $where) . ' ORDER BY p.created_at',
                    $params
                );
                return [['registered' => 'Registered', 'patient_no' => 'No.', 'patient' => 'Patient', 'gender' => 'Gender', 'age' => 'Age',
                    'phone' => 'Phone', 'city' => 'City', 'verified' => 'Email confirmed', 'requests' => 'Requests'], $rows, $this->genderSummary($rows, 'New patients')];

            case 'demographics':
                $this->patientWhere($f, $where, $params);
                $rows = DB::all(
                    "SELECT CASE WHEN p.date_of_birth IS NULL THEN 'Unknown'
                                 WHEN " . self::AGE_SQL . " < 13 THEN '0-12' WHEN " . self::AGE_SQL . " < 18 THEN '13-17'
                                 WHEN " . self::AGE_SQL . " < 36 THEN '18-35' WHEN " . self::AGE_SQL . " < 60 THEN '36-59' ELSE '60+' END AS age_group,
                            SUM(p.gender = 'female') AS female, SUM(p.gender = 'male') AS male,
                            SUM(p.gender = 'other' OR p.gender IS NULL) AS other, COUNT(*) AS total
                     FROM tbl_patients p JOIN tbl_users u ON u.user_id = p.user_id
                     WHERE u.status <> 'deleted'" . ($where ? ' AND ' . implode(' AND ', $where) : '') . "
                     GROUP BY age_group ORDER BY FIELD(age_group, '0-12', '13-17', '18-35', '36-59', '60+', 'Unknown')",
                    $params
                );
                $summary = ['Patients' => array_sum(array_column($rows, 'total')), 'Female' => array_sum(array_column($rows, 'female')),
                    'Male' => array_sum(array_column($rows, 'male')), 'Other / not given' => array_sum(array_column($rows, 'other'))];
                return [['age_group' => 'Age group', 'female' => 'Female', 'male' => 'Male', 'other' => 'Other / not given', 'total' => 'Total'], $rows, $summary];

            case 'appointments':
                $where[] = 'COALESCE(a.appointment_date, a.requested_date) BETWEEN ? AND ?';
                array_push($params, $from, $to);
                $this->patientWhere($f, $where, $params);
                if ($f['status']) { $where[] = 'a.status = ?'; $params[] = $f['status']; }
                if ($f['service']) { $where[] = 'a.service_id = ?'; $params[] = $f['service']; }
                if ($f['dentist']) { $where[] = 'a.dentist_id = ?'; $params[] = $f['dentist']; }
                $rows = DB::all(
                    'SELECT a.appointment_id, COALESCE(a.appointment_date, a.requested_date) AS day, TIME_FORMAT(a.appointment_time, "%H:%i") AS time,
                            u.user_names AS patient, ' . self::GENDER_SQL . ' AS gender, s.service_name, du.user_names AS dentist, a.status,
                            DATE(a.created_at) AS requested_on
                     FROM tbl_appointments a JOIN tbl_patients p ON p.patient_id = a.patient_id JOIN tbl_users u ON u.user_id = p.user_id
                     JOIN tbl_services s ON s.service_id = a.service_id
                     LEFT JOIN tbl_staff st ON st.staff_id = a.dentist_id LEFT JOIN tbl_users du ON du.user_id = st.user_id
                     WHERE ' . implode(' AND ', $where) . ' ORDER BY day, a.appointment_time',
                    $params
                );
                $byStatus = array_count_values(array_column($rows, 'status'));
                foreach ($rows as &$r) { $r['status'] = status_label($r['status']); } unset($r);
                $summary = ['Appointments' => count($rows)];
                foreach ($byStatus as $s => $n) { $summary[status_label($s)] = $n; }
                return [['appointment_id' => '#', 'day' => 'Date', 'time' => 'Time', 'patient' => 'Patient', 'gender' => 'Gender',
                    'service_name' => 'Service', 'dentist' => 'Dentist', 'status' => 'Status', 'requested_on' => 'Requested on'], $rows, $summary];

            case 'requests':
                $fmt = ['day' => '%Y-%m-%d', 'week' => '%x-W%v', 'month' => '%Y-%m'][$f['group']];
                $rows = DB::all(
                    "SELECT DATE_FORMAT(a.created_at, '$fmt') AS period, COUNT(*) AS received, SUM(a.confirmed_at IS NOT NULL) AS confirmed,
                            SUM(a.status = 'cancelled' AND a.confirmed_at IS NULL AND a.cancelled_by <> p.user_id) AS declined,
                            SUM(a.status = 'cancelled') AS cancelled, SUM(a.status = 'completed') AS completed, SUM(a.status = 'no_show') AS no_show,
                            SUM(a.status = 'pending') AS waiting
                     FROM tbl_appointments a JOIN tbl_patients p ON p.patient_id = a.patient_id
                     WHERE a.created_at BETWEEN ? AND ? GROUP BY period ORDER BY period",
                    $range
                );
                $summary = ['Received' => array_sum(array_column($rows, 'received')), 'Confirmed' => array_sum(array_column($rows, 'confirmed')),
                    'Completed' => array_sum(array_column($rows, 'completed')), 'Still waiting' => array_sum(array_column($rows, 'waiting'))];
                return [['period' => ucfirst($f['group']), 'received' => 'Received', 'confirmed' => 'Confirmed', 'declined' => 'Declined by clinic',
                    'cancelled' => 'Cancelled (all)', 'completed' => 'Completed', 'no_show' => 'No-show', 'waiting' => 'Still awaiting review'], $rows, $summary];

            case 'services':
                $join = 'a.service_id = s.service_id AND a.created_at BETWEEN ? AND ?';
                $params = $range;
                if ($f['gender']) {
                    $join .= $f['gender'] === 'unknown' ? ' AND p.gender IS NULL' : ' AND p.gender = ?';
                    if ($f['gender'] !== 'unknown') $params[] = $f['gender'];
                }
                $rows = DB::all(
                    "SELECT s.service_name, COUNT(a.appointment_id) AS total, SUM(a.status = 'pending') AS pending,
                            SUM(a.status IN ('confirmed','reschedule_requested')) AS upcoming, SUM(a.status = 'completed') AS completed,
                            SUM(a.status IN ('cancelled','no_show')) AS lost, SUM(p.gender = 'female') AS female, SUM(p.gender = 'male') AS male
                     FROM tbl_services s LEFT JOIN (tbl_appointments a JOIN tbl_patients p ON p.patient_id = a.patient_id) ON $join
                     GROUP BY s.service_id ORDER BY s.display_order",
                    $params
                );
                return [['service_name' => 'Service', 'total' => 'Requests', 'pending' => 'Awaiting review', 'upcoming' => 'Confirmed',
                    'completed' => 'Completed', 'lost' => 'Cancelled / no-show', 'female' => 'Female', 'male' => 'Male'], $rows,
                    ['Requests' => array_sum(array_column($rows, 'total')), 'Completed' => array_sum(array_column($rows, 'completed'))]];

            case 'workload':
                $where[] = "a.appointment_date BETWEEN ? AND ? AND a.status IN ('confirmed','completed','no_show')";
                array_push($params, $from, $to);
                if ($f['dentist']) { $where[] = 'a.dentist_id = ?'; $params[] = $f['dentist']; }
                $rows = DB::all(
                    "SELECT u.user_names AS dentist, a.appointment_date AS day, COUNT(*) AS appointments, SUM(a.status = 'completed') AS completed,
                            SUM(a.status = 'no_show') AS no_show, SUM(s.duration_min) AS minutes
                     FROM tbl_appointments a JOIN tbl_staff st ON st.staff_id = a.dentist_id JOIN tbl_users u ON u.user_id = st.user_id
                     JOIN tbl_services s ON s.service_id = a.service_id
                     WHERE " . implode(' AND ', $where) . ' GROUP BY a.dentist_id, a.appointment_date ORDER BY u.user_names, a.appointment_date',
                    $params
                );
                return [['dentist' => 'Dentist', 'day' => 'Day', 'appointments' => 'Appointments', 'completed' => 'Completed', 'no_show' => 'No-show',
                    'minutes' => 'Booked minutes'], $rows, ['Appointments' => array_sum(array_column($rows, 'appointments')),
                    'Booked hours' => round(array_sum(array_column($rows, 'minutes')) / 60, 1)]];

            case 'allocation':
                $where[] = 'a.allocated_at IS NOT NULL AND a.created_at BETWEEN ? AND ?';
                array_push($params, ...$range);
                if ($f['service']) { $where[] = 'a.service_id = ?'; $params[] = $f['service']; }
                $rows = DB::all(
                    'SELECT a.appointment_id, u.user_names AS patient, s.service_name, a.created_at, a.allocated_at,
                            ROUND(TIMESTAMPDIFF(MINUTE, a.created_at, a.allocated_at) / 60, 1) AS hours
                     FROM tbl_appointments a JOIN tbl_patients p ON p.patient_id = a.patient_id JOIN tbl_users u ON u.user_id = p.user_id
                     JOIN tbl_services s ON s.service_id = a.service_id WHERE ' . implode(' AND ', $where) . ' ORDER BY hours DESC',
                    $params
                );
                $h = array_map('floatval', array_column($rows, 'hours'));
                $summary = $h ? ['Allocated requests' => count($h), 'Average (hours)' => round(array_sum($h) / count($h), 1), 'Longest (hours)' => max($h)] : null;
                return [['appointment_id' => '#', 'patient' => 'Patient', 'service_name' => 'Service', 'created_at' => 'Requested', 'allocated_at' => 'Allocated',
                    'hours' => 'Hours waited'], $rows, $summary];

            case 'rates':
                $rows = DB::all(
                    "SELECT s.service_name, COUNT(a.appointment_id) AS total, SUM(a.status IN ('completed','no_show')) AS past,
                            SUM(a.status = 'no_show') AS no_show, SUM(a.status = 'cancelled') AS cancelled
                     FROM tbl_services s LEFT JOIN tbl_appointments a ON a.service_id = s.service_id
                       AND COALESCE(a.appointment_date, a.requested_date) BETWEEN ? AND ?
                     GROUP BY s.service_id ORDER BY s.display_order",
                    [$from, $to]
                );
                $pct = fn($a, $b) => $b ? round($a / $b * 100, 1) . ' %' : '-';
                foreach ($rows as &$r) {
                    $r['no_show_rate'] = $pct($r['no_show'], $r['past']);
                    $r['cancel_rate'] = $pct($r['cancelled'], $r['total']);
                }
                unset($r);
                $t = ['total' => array_sum(array_column($rows, 'total')), 'past' => array_sum(array_column($rows, 'past')),
                    'no_show' => array_sum(array_column($rows, 'no_show')), 'cancelled' => array_sum(array_column($rows, 'cancelled'))];
                return [['service_name' => 'Service', 'total' => 'Appointments', 'no_show' => 'No-shows', 'no_show_rate' => 'No-show rate',
                    'cancelled' => 'Cancelled', 'cancel_rate' => 'Cancellation rate'], $rows,
                    ['Appointments' => $t['total'], 'No-show rate' => $pct($t['no_show'], $t['past']), 'Cancellation rate' => $pct($t['cancelled'], $t['total'])]];

            case 'cancellations':
                $where[] = "COALESCE(a.cancelled_at, a.appointment_date, a.created_at) BETWEEN ? AND ?";
                array_push($params, ...$range);
                $where[] = $f['cancel'] ? 'a.status = ?' : "a.status IN ('cancelled','no_show')";
                if ($f['cancel']) $params[] = $f['cancel'];
                $this->patientWhere($f, $where, $params);
                $rows = DB::all(
                    "SELECT COALESCE(a.appointment_date, a.requested_date) AS day, u.user_names AS patient, " . self::GENDER_SQL . " AS gender,
                            u.user_phone AS phone, s.service_name, du.user_names AS dentist, a.status,
                            CASE WHEN a.status = 'no_show' THEN 'Did not attend' WHEN a.cancelled_by = p.user_id THEN 'Patient' ELSE 'Clinic' END AS by_whom,
                            a.cancel_reason
                     FROM tbl_appointments a JOIN tbl_patients p ON p.patient_id = a.patient_id JOIN tbl_users u ON u.user_id = p.user_id
                     JOIN tbl_services s ON s.service_id = a.service_id
                     LEFT JOIN tbl_staff st ON st.staff_id = a.dentist_id LEFT JOIN tbl_users du ON du.user_id = st.user_id
                     WHERE " . implode(' AND ', $where) . ' ORDER BY day',
                    $params
                );
                $by = array_count_values(array_column($rows, 'by_whom'));
                foreach ($rows as &$r) { $r['status'] = status_label($r['status']); } unset($r);
                return [['day' => 'Date', 'patient' => 'Patient', 'gender' => 'Gender', 'phone' => 'Phone', 'service_name' => 'Service', 'dentist' => 'Dentist',
                    'status' => 'Status', 'by_whom' => 'By', 'cancel_reason' => 'Reason'], $rows,
                    ['Total' => count($rows), 'By patient' => $by['Patient'] ?? 0, 'By clinic' => $by['Clinic'] ?? 0, 'No-shows' => $by['Did not attend'] ?? 0]];

            case 'followups':
                $rows = DB::all(
                    "SELECT f.due_date, u.user_names AS patient, u.user_phone AS phone, r.title, du.user_names AS dentist,
                            CASE WHEN f.due_date < CURDATE() THEN 'Overdue' WHEN f.due_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY) THEN 'Due this week' ELSE 'Later' END AS state
                     FROM tbl_followups f JOIN tbl_patients p ON p.patient_id = f.patient_id JOIN tbl_users u ON u.user_id = p.user_id
                     JOIN tbl_dental_records r ON r.record_id = f.record_id JOIN tbl_staff st ON st.staff_id = r.dentist_id JOIN tbl_users du ON du.user_id = st.user_id
                     WHERE f.status = 'open' ORDER BY f.due_date"
                );
                $over = count(array_filter($rows, fn($r) => $r['state'] === 'Overdue'));
                return [['due_date' => 'Due', 'state' => 'State', 'patient' => 'Patient', 'phone' => 'Phone', 'title' => 'From record', 'dentist' => 'Dentist'],
                    $rows, ['Open follow-ups' => count($rows), 'Overdue' => $over,
                        'Due this week' => count(array_filter($rows, fn($r) => $r['state'] === 'Due this week'))]];

            case 'records':
                $where[] = 'r.record_date BETWEEN ? AND ? AND r.is_current = 1';
                array_push($params, $from, $to);
                if ($f['dentist']) { $where[] = 'r.dentist_id = ?'; $params[] = $f['dentist']; }
                $rows = DB::all(
                    "SELECT u.user_names AS dentist, SUM(r.record_type = 'examination') AS examination, SUM(r.record_type = 'treatment') AS treatment,
                            SUM(r.record_type = 'prescription') AS prescription, SUM(r.record_type = 'xray') AS xray, SUM(r.record_type = 'progress') AS progress,
                            SUM(r.visible_to_patient) AS shared, SUM(r.version > 1) AS corrected, COUNT(*) AS total
                     FROM tbl_dental_records r JOIN tbl_staff st ON st.staff_id = r.dentist_id JOIN tbl_users u ON u.user_id = st.user_id
                     WHERE " . implode(' AND ', $where) . ' GROUP BY r.dentist_id ORDER BY u.user_names',
                    $params
                );
                return [['dentist' => 'Dentist', 'examination' => 'Examinations', 'treatment' => 'Treatments', 'prescription' => 'Prescriptions',
                    'xray' => 'X-rays', 'progress' => 'Progress notes', 'shared' => 'Shared with patient', 'corrected' => 'Corrections', 'total' => 'Total'],
                    $rows, ['Records' => array_sum(array_column($rows, 'total'))]];

            case 'stock':
                $where[] = 'm.is_active = 1';
                if ($f['category']) { $where[] = 'm.category_id = ?'; $params[] = $f['category']; }
                if ($f['level'] === 'out') $where[] = 'm.stock_qty <= 0';
                if ($f['level'] === 'low') $where[] = 'm.stock_qty > 0 AND m.stock_qty <= m.reorder_level';
                if ($f['level'] === 'ok') $where[] = 'm.stock_qty > m.reorder_level';
                $rows = DB::all(
                    "SELECT m.medicine_name, m.strength, c.category_name, un.unit_name, m.stock_qty + 0 AS stock_qty, m.reorder_level + 0 AS reorder_level,
                            CASE WHEN m.stock_qty <= 0 THEN 'Out of stock' WHEN m.stock_qty <= m.reorder_level THEN 'Low - reorder' ELSE 'OK' END AS level,
                            (SELECT DATE(MAX(si.received_at)) FROM tbl_stock_in si WHERE si.medicine_id = m.medicine_id) AS last_received,
                            (SELECT MIN(si.expiry_date) FROM tbl_stock_in si WHERE si.medicine_id = m.medicine_id AND si.expiry_date >= CURDATE()) AS next_expiry,
                            (SELECT COALESCE(SUM(a.quantity), 0) + 0 FROM tbl_assignment a WHERE a.medicine_id = m.medicine_id AND a.assigned_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)) AS used_30d
                     FROM tbl_medicines m JOIN tbl_categories c ON c.category_id = m.category_id JOIN tbl_units un ON un.unit_id = m.unit_id
                     WHERE " . implode(' AND ', $where) . ' ORDER BY (m.stock_qty <= m.reorder_level) DESC, m.medicine_name',
                    $params
                );
                $lv = array_count_values(array_column($rows, 'level'));
                return [['medicine_name' => 'Medicine', 'strength' => 'Strength', 'category_name' => 'Category', 'unit_name' => 'Unit',
                    'stock_qty' => 'In stock', 'reorder_level' => 'Reorder level', 'level' => 'Level', 'used_30d' => 'Given (30 days)',
                    'last_received' => 'Last received', 'next_expiry' => 'Next expiry'], $rows,
                    ['Medicines' => count($rows), 'OK' => $lv['OK'] ?? 0, 'Low - reorder' => $lv['Low - reorder'] ?? 0, 'Out of stock' => $lv['Out of stock'] ?? 0]];

            case 'stockin':
                $where[] = 'si.received_at BETWEEN ? AND ?';
                array_push($params, ...$range);
                if ($f['category']) { $where[] = 'm.category_id = ?'; $params[] = $f['category']; }
                $rows = DB::all(
                    'SELECT DATE(si.received_at) AS received, si.source, sp.supplier_name, pu.reference, m.medicine_name, m.strength, c.category_name,
                            si.quantity + 0 AS quantity, un.unit_abbr, si.batch_no, si.expiry_date, u.user_names AS received_by
                     FROM tbl_stock_in si JOIN tbl_medicines m ON m.medicine_id = si.medicine_id JOIN tbl_categories c ON c.category_id = m.category_id
                     JOIN tbl_units un ON un.unit_id = m.unit_id JOIN tbl_users u ON u.user_id = si.received_by
                     LEFT JOIN tbl_purchases pu ON pu.purchase_id = si.purchase_id LEFT JOIN tbl_suppliers sp ON sp.supplier_id = pu.supplier_id
                     WHERE ' . implode(' AND ', $where) . ' ORDER BY si.received_at',
                    $params
                );
                foreach ($rows as &$r) { $r['source'] = Stock::IN_SOURCES[$r['source']] ?? $r['source']; } unset($r);
                return [['received' => 'Received', 'source' => 'Type', 'supplier_name' => 'Supplier', 'reference' => 'Delivery note', 'medicine_name' => 'Medicine',
                    'strength' => 'Strength', 'category_name' => 'Category', 'quantity' => 'Quantity', 'unit_abbr' => 'Unit', 'batch_no' => 'Batch',
                    'expiry_date' => 'Expiry', 'received_by' => 'Received by'],
                    $rows, ['Lines received' => count($rows), 'Medicines' => count(array_unique(array_column($rows, 'medicine_name'))),
                        'Suppliers' => count(array_unique(array_filter(array_column($rows, 'supplier_name'))))]];

            case 'stockout':
                $where[] = 'so.recorded_at BETWEEN ? AND ?';
                array_push($params, ...$range);
                if ($f['reason']) { $where[] = 'so.reason = ?'; $params[] = $f['reason']; }
                if ($f['category']) { $where[] = 'm.category_id = ?'; $params[] = $f['category']; }
                $rows = DB::all(
                    "SELECT DATE(so.recorded_at) AS day, so.reason, m.medicine_name, m.strength, c.category_name, so.quantity + 0 AS quantity, un.unit_abbr,
                            CONCAT_WS(' ', pu.user_names, CONCAT('(', p.patient_no, ')')) AS patient, so.batch_no, so.note, u.user_names AS recorded_by
                     FROM tbl_stock_out so JOIN tbl_medicines m ON m.medicine_id = so.medicine_id JOIN tbl_categories c ON c.category_id = m.category_id
                     JOIN tbl_units un ON un.unit_id = m.unit_id JOIN tbl_users u ON u.user_id = so.recorded_by
                     LEFT JOIN tbl_assignment a ON a.assignment_id = so.assignment_id
                     LEFT JOIN tbl_patients p ON p.patient_id = a.patient_id LEFT JOIN tbl_users pu ON pu.user_id = p.user_id
                     WHERE " . implode(' AND ', $where) . ' ORDER BY so.recorded_at',
                    $params
                );
                $byReason = [];
                foreach ($rows as &$r) {
                    $label = Stock::OUT_REASONS[$r['reason']] ?? $r['reason'];
                    $byReason[$label] = ($byReason[$label] ?? 0) + 1;
                    $r['reason'] = $label;
                }
                unset($r);
                return [['day' => 'Date', 'reason' => 'Reason', 'medicine_name' => 'Medicine', 'strength' => 'Strength', 'category_name' => 'Category',
                    'quantity' => 'Quantity', 'unit_abbr' => 'Unit', 'patient' => 'Patient', 'batch_no' => 'Batch', 'note' => 'Note', 'recorded_by' => 'By'],
                    $rows, ['Lines out' => count($rows)] + $byReason];

            case 'movements':
                if ($f['category']) { $where[] = 'm.category_id = ?'; $params[] = $f['category']; }
                $start = $from . ' 00:00:00';
                $end = $to . ' 23:59:59';
                $rows = DB::all(
                    "SELECT m.medicine_name, m.strength, un.unit_abbr,
                       COALESCE((SELECT SUM(quantity) FROM tbl_stock_in WHERE medicine_id = m.medicine_id AND received_at < ?), 0)
                         - COALESCE((SELECT SUM(quantity) FROM tbl_stock_out WHERE medicine_id = m.medicine_id AND recorded_at < ?), 0) AS opening,
                       COALESCE((SELECT SUM(quantity) FROM tbl_stock_in WHERE medicine_id = m.medicine_id AND received_at BETWEEN ? AND ?), 0) AS received,
                       COALESCE((SELECT SUM(quantity) FROM tbl_stock_out WHERE medicine_id = m.medicine_id AND reason = 'dispensed' AND recorded_at BETWEEN ? AND ?), 0) AS dispensed,
                       COALESCE((SELECT SUM(quantity) FROM tbl_stock_out WHERE medicine_id = m.medicine_id AND reason <> 'dispensed' AND recorded_at BETWEEN ? AND ?), 0) AS other_out
                     FROM tbl_medicines m JOIN tbl_units un ON un.unit_id = m.unit_id
                     WHERE m.is_active = 1" . ($where ? ' AND ' . implode(' AND ', $where) : '') . ' ORDER BY m.medicine_name',
                    array_merge([$start, $start, $start, $end, $start, $end, $start, $end], $params)
                );
                foreach ($rows as &$r) {
                    $r['closing'] = Stock::qty($r['opening'] + $r['received'] - $r['dispensed'] - $r['other_out']);
                    foreach (['opening', 'received', 'dispensed', 'other_out'] as $k) { $r[$k] = Stock::qty($r[$k]); }
                }
                unset($r);
                return [['medicine_name' => 'Medicine', 'strength' => 'Strength', 'unit_abbr' => 'Unit', 'opening' => 'Opening', 'received' => 'Received',
                    'dispensed' => 'Given to patients', 'other_out' => 'Other out (expired, damaged...)', 'closing' => 'Closing'], $rows,
                    ['Medicines' => count($rows)]];

            case 'expiry':
                $where[] = 'si.expiry_date IS NOT NULL AND si.expiry_date <= DATE_ADD(CURDATE(), INTERVAL ? DAY)';
                $params[] = $f['days'];
                if ($f['category']) { $where[] = 'm.category_id = ?'; $params[] = $f['category']; }
                $rows = DB::all(
                    "SELECT si.expiry_date, DATEDIFF(si.expiry_date, CURDATE()) AS days_left,
                            IF(si.expiry_date < CURDATE(), 'Expired', 'Expiring') AS state, m.medicine_name, m.strength, si.batch_no,
                            si.quantity + 0 AS quantity_received, un.unit_abbr, m.stock_qty + 0 AS stock_now
                     FROM tbl_stock_in si JOIN tbl_medicines m ON m.medicine_id = si.medicine_id JOIN tbl_units un ON un.unit_id = m.unit_id
                     WHERE " . implode(' AND ', $where) . ' ORDER BY si.expiry_date',
                    $params
                );
                $st = array_count_values(array_column($rows, 'state'));
                return [['expiry_date' => 'Expiry', 'days_left' => 'Days left', 'state' => 'State', 'medicine_name' => 'Medicine', 'strength' => 'Strength',
                    'batch_no' => 'Batch', 'quantity_received' => 'Qty received', 'unit_abbr' => 'Unit', 'stock_now' => 'Stock now (all batches)'],
                    $rows, ['Batches' => count($rows), 'Already expired' => $st['Expired'] ?? 0, 'Expiring soon' => $st['Expiring'] ?? 0]];

            case 'dispensing':
                $where[] = 'a.assigned_at BETWEEN ? AND ?';
                array_push($params, ...$range);
                $this->patientWhere($f, $where, $params);
                if ($f['category']) { $where[] = 'm.category_id = ?'; $params[] = $f['category']; }
                if ($f['dentist']) { $where[] = 'a.assigned_by = (SELECT user_id FROM tbl_staff WHERE staff_id = ?)'; $params[] = $f['dentist']; }
                $rows = DB::all(
                    'SELECT DATE(a.assigned_at) AS day, p.patient_no, u.user_names AS patient, ' . self::GENDER_SQL . ' AS gender, ' . self::AGE_SQL . ' AS age,
                            m.medicine_name, m.strength, a.quantity + 0 AS quantity, un.unit_abbr,
                            TRIM(CONCAT(COALESCE(a.dosage, ""), " ", COALESCE(a.frequency, ""))) AS dose, a.duration_days, gu.user_names AS given_by
                     FROM tbl_assignment a JOIN tbl_patients p ON p.patient_id = a.patient_id JOIN tbl_users u ON u.user_id = p.user_id
                     JOIN tbl_medicines m ON m.medicine_id = a.medicine_id JOIN tbl_units un ON un.unit_id = m.unit_id
                     JOIN tbl_users gu ON gu.user_id = a.assigned_by
                     WHERE ' . implode(' AND ', $where) . ' ORDER BY a.assigned_at',
                    $params
                );
                return [['day' => 'Date', 'patient_no' => 'No.', 'patient' => 'Patient', 'gender' => 'Gender', 'age' => 'Age', 'medicine_name' => 'Medicine',
                    'strength' => 'Strength', 'quantity' => 'Qty', 'unit_abbr' => 'Unit', 'dose' => 'Dose', 'duration_days' => 'Days', 'given_by' => 'Given by'],
                    $rows, $this->genderSummary($rows, 'Medicines given') + ['Different patients' => count(array_unique(array_column($rows, 'patient_no')))]];

            case 'medicines':
                $where[] = 'a.assigned_at BETWEEN ? AND ?';
                array_push($params, ...$range);
                if ($f['category']) { $where[] = 'm.category_id = ?'; $params[] = $f['category']; }
                $rows = DB::all(
                    'SELECT m.medicine_name, m.strength, c.category_name, un.unit_name, COUNT(a.assignment_id) AS times,
                            COUNT(DISTINCT a.patient_id) AS patients, SUM(a.quantity) + 0 AS quantity, m.stock_qty + 0 AS stock_qty
                     FROM tbl_assignment a JOIN tbl_medicines m ON m.medicine_id = a.medicine_id JOIN tbl_categories c ON c.category_id = m.category_id
                     JOIN tbl_units un ON un.unit_id = m.unit_id WHERE ' . implode(' AND ', $where) . ' GROUP BY m.medicine_id ORDER BY quantity DESC',
                    $params
                );
                return [['medicine_name' => 'Medicine', 'strength' => 'Strength', 'category_name' => 'Category', 'unit_name' => 'Unit',
                    'times' => 'Times given', 'patients' => 'Patients', 'quantity' => 'Quantity given', 'stock_qty' => 'Stock left'],
                    $rows, ['Medicines used' => count($rows), 'Times given' => array_sum(array_column($rows, 'times'))]];
        }
        return [[], [], null];
    }

    /** PDF row highlight, same meaning as the colours on screen */
    public static function rowColor(array $r): ?array
    {
        $flag = $r['level'] ?? $r['state'] ?? '';
        if (in_array($flag, ['Out of stock', 'Expired', 'Overdue'], true)) {
            return [253, 226, 226];
        }
        if (in_array($flag, ['Low - reorder', 'Expiring', 'Due this week'], true)) {
            return [255, 243, 205];
        }
        return null;
    }

    /** Filters in words, printed on the report and in the CSV */
    private function filterText(array $filters, array $f): string
    {
        $t = [];
        if (in_array('dates', $filters, true)) $t[] = fmt_date($f['from']) . ' - ' . fmt_date($f['to']);
        if ($f['gender'] && in_array('gender', $filters, true)) $t[] = 'Gender: ' . ($f['gender'] === 'unknown' ? 'not given' : ucfirst($f['gender']));
        if ($f['age'] && in_array('age', $filters, true)) $t[] = 'Age: ' . $f['age'];
        if ($f['service'] && array_intersect(['service'], $filters)) $t[] = 'Service: ' . DB::value('SELECT service_name FROM tbl_services WHERE service_id = ?', [$f['service']]);
        if ($f['dentist'] && in_array('dentist', $filters, true)) $t[] = 'Dentist: ' . DB::value('SELECT u.user_names FROM tbl_staff st JOIN tbl_users u ON u.user_id = st.user_id WHERE st.staff_id = ?', [$f['dentist']]);
        if ($f['status'] && in_array('status', $filters, true)) $t[] = 'Status: ' . status_label($f['status']);
        if ($f['category'] && in_array('category', $filters, true)) $t[] = 'Category: ' . DB::value('SELECT category_name FROM tbl_categories WHERE category_id = ?', [$f['category']]);
        if (in_array('days', $filters, true)) $t[] = 'Expiring within ' . $f['days'] . ' days';
        if ($f['reason'] && in_array('reason', $filters, true)) $t[] = 'Reason: ' . Stock::OUT_REASONS[$f['reason']];
        if (in_array('visit', $filters, true)) $t[] = ['completed' => 'Completed visits', 'booked' => 'Booked visits (incl. no-shows)', 'all' => 'All allocated'][$f['visit']];
        return implode(' · ', $t) ?: 'All';
    }
}
