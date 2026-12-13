<?php
/**
 * All appointments: list, walk-in / phone requests, status changes, daily list per dentist.
 */
class AppointmentsController extends Controller
{
    public function index()
    {
        $this->authorize('appointments');
        $where = [];
        $params = [];
        $date = input('date');
        if ($date) {
            $where[] = 'COALESCE(a.appointment_date, a.requested_date) = ?';
            $params[] = $date;
        } else {
            // default: this week onwards
            $where[] = 'COALESCE(a.appointment_date, a.requested_date) >= ?';
            $params[] = input('from') ?: date('Y-m-d', strtotime('monday this week'));
        }
        if ($s = input('status')) {
            $where[] = 'a.status = ?';
            $params[] = $s;
        }
        if ($d = (int) input('dentist')) {
            $where[] = 'a.dentist_id = ?';
            $params[] = $d;
        }
        if ($sv = (int) input('service')) {
            $where[] = 'a.service_id = ?';
            $params[] = $sv;
        }
        $rows = DB::all(
            "SELECT a.*, s.service_name, pu.user_names AS patient_name, p.patient_no, du.user_names AS dentist_name
             FROM tbl_appointments a JOIN tbl_services s ON s.service_id = a.service_id
             JOIN tbl_patients p ON p.patient_id = a.patient_id JOIN tbl_users pu ON pu.user_id = p.user_id
             LEFT JOIN tbl_staff st ON st.staff_id = a.dentist_id LEFT JOIN tbl_users du ON du.user_id = st.user_id
             WHERE " . implode(' AND ', $where) . '
             ORDER BY COALESCE(a.appointment_date, a.requested_date), a.appointment_time LIMIT 500',
            $params
        );
        $this->view('appointments/index', [
            'title' => 'Appointments', 'rows' => $rows,
            'dentists' => self::dentists(),
            'services' => DB::all('SELECT service_id, service_name FROM tbl_services ORDER BY display_order'),
        ]);
    }

    public static function dentists(): array
    {
        return DB::all(
            "SELECT st.staff_id, u.user_names FROM tbl_staff st JOIN tbl_users u ON u.user_id = st.user_id
             WHERE st.is_dentist = 1 AND u.status <> 'deleted' ORDER BY u.user_names"
        );
    }

    public function show($id = 0)
    {
        redirect('requests/show/' . (int) $id);
    }

    /** Walk-in or phone request on behalf of a patient, then straight to allocation */
    public function create()
    {
        $user = $this->authorize('appointments');
        $services = DB::all('SELECT * FROM tbl_services WHERE is_active = 1 ORDER BY display_order, service_id');
        if (is_post()) {
            csrf_check();
            $patient = DB::one('SELECT * FROM tbl_patients WHERE patient_id = ?', [(int) input('patient_id')]);
            $errors = PortalController::validateRequest($services);
            if (!$patient) {
                array_unshift($errors, 'Choose the patient (register a new patient first if needed).');
            }
            if ($errors) {
                $this->fail('appointments/create', $errors);
            }
            $id = PortalController::createRequest((int) $patient['patient_id'], (int) $user['site_id']);
            flash('success', 'Request created. Now allocate a dentist.');
            redirect('requests/show/' . $id);
        }
        $patients = DB::all(
            "SELECT p.patient_id, p.patient_no, u.user_names, u.user_phone FROM tbl_patients p
             JOIN tbl_users u ON u.user_id = p.user_id WHERE u.status = 'active' ORDER BY u.user_names"
        );
        $chosenPatient = (int) (input('patient') ?: old('patient_id'));
        $picker = '<div class="form-group"><label for="r-patient">Patient *</label><select id="r-patient" name="patient_id" class="form-control" required><option value="">Choose a patient</option>';
        foreach ($patients as $p) {
            $picker .= '<option value="' . (int) $p['patient_id'] . '"' . selected($chosenPatient, $p['patient_id']) . '>'
                . e($p['user_names'] . ' - ' . $p['patient_no'] . ' - ' . $p['user_phone']) . '</option>';
        }
        $picker .= '</select><small><a href="' . url('patients/create') . '">Register a new patient</a></small></div>';

        $this->view('appointments/create', [
            'title' => 'New appointment for a patient', 'services' => $services,
            'chosen' => (int) (input('service') ?: old('service_id', 0)),
            'patientPicker' => $picker, 'action' => url('appointments/create'), 'submitLabel' => 'Create and go to allocation',
        ]);
    }

    public function complete($id = 0)
    {
        $this->authorize('appointments');
        $this->requirePost();
        self::finish((int) $id, 'completed');
        redirect('requests/show/' . (int) $id);
    }

    public function noshow($id = 0)
    {
        $this->authorize('appointments');
        $this->requirePost();
        self::finish((int) $id, 'no_show');
        redirect('requests/show/' . (int) $id);
    }

    /** Completed / no-show, shared with the dentist's schedule */
    public static function finish(int $id, string $to): void
    {
        $a = Appointment::find($id);
        if (!$a) {
            return;
        }
        if ($a['status'] !== 'confirmed') {
            flash('danger', 'Only a confirmed appointment can be marked ' . status_label($to) . '.');
            return;
        }
        if (strtotime($a['appointment_date'] . ' ' . $a['appointment_time']) > time() + 3600) {
            flash('danger', 'This visit has not taken place yet.');
            return;
        }
        Appointment::transition($a, $to);
        if ($to === 'completed') {
            Notifier::notify((int) $a['patient_user_id'], 'Visit completed', "Thank you for visiting us for {$a['service_name']}. Any record your dentist shares will appear under My Dental History.", 'portal/records');
        } else {
            Notifier::notify((int) $a['patient_user_id'], 'Missed appointment', "You were marked as absent for your {$a['service_name']} visit on " . fmt_date($a['appointment_date']) . '. Please book again when convenient.', 'portal/book');
        }
        flash('success', 'Marked ' . status_label($to) . '.');
    }

    /** Correct a final status (Administrator only, reason logged) */
    public function correct($id = 0)
    {
        $this->authorize('appointments');
        $this->requirePost();
        if (!Auth::is(Auth::ADMIN)) {
            $this->forbidden();
        }
        $a = Appointment::find((int) $id) ?: $this->notFound();
        $to = input('status');
        $reason = input('reason');
        if (!in_array($to, ['confirmed', 'completed', 'cancelled', 'no_show'], true) || $reason === '') {
            $this->fail('requests/show/' . $a['appointment_id'], ['Choose the correct status and write the reason.']);
        }
        if ($to === 'confirmed' && (!$a['dentist_id'] || !$a['appointment_date'])) {
            $this->fail('requests/show/' . $a['appointment_id'], ['This request was never allocated; create a new request instead.']);
        }
        DB::update('tbl_appointments', ['status' => $to], 'appointment_id = ?', [$a['appointment_id']]);
        Audit::log('status_corrected', 'appointment', (int) $a['appointment_id'], "{$a['status']} -> $to | reason: $reason");
        flash('success', 'Status corrected and logged.');
        redirect('requests/show/' . $a['appointment_id']);
    }

    /** Printable daily list per dentist */
    public function daily()
    {
        $this->authorize('appointments');
        $date = input('date') ?: date('Y-m-d');
        $rows = DB::all(
            "SELECT a.*, s.service_name, pu.user_names AS patient_name, pu.user_phone, p.patient_no, p.allergies,
                    du.user_names AS dentist_name
             FROM tbl_appointments a JOIN tbl_services s ON s.service_id = a.service_id
             JOIN tbl_patients p ON p.patient_id = a.patient_id JOIN tbl_users pu ON pu.user_id = p.user_id
             JOIN tbl_staff st ON st.staff_id = a.dentist_id JOIN tbl_users du ON du.user_id = st.user_id
             WHERE a.appointment_date = ? AND a.status IN ('confirmed','completed','no_show')
             ORDER BY du.user_names, a.appointment_time",
            [$date]
        );
        $byDentist = [];
        foreach ($rows as $r) {
            $byDentist[$r['dentist_name']][] = $r;
        }
        Audit::log('print_daily_list', 'appointment', null, $date);
        if (input('export') === 'pdf') {
            $pdf = new Pdf('Daily appointment list', fmt_date($date, 'l d F Y') . ' - ' . count($rows) . ' appointment(s)');
            if (!$byDentist) {
                $pdf->table(['x' => ''], [], null, 'No appointment on this day.');
            }
            foreach ($byDentist as $dentist => $list) {
                $pdf->heading($dentist . ' - ' . count($list) . ' visit(s)');
                $pdf->table(
                    ['time' => 'Time', 'patient' => 'Patient', 'no' => 'No.', 'phone' => 'Phone', 'service' => 'Service', 'allergies' => 'Allergies', 'status' => 'Status'],
                    array_map(fn($r) => [
                        'time' => fmt_time($r['appointment_time']) . '-' . fmt_time($r['end_time']),
                        'patient' => $r['patient_name'] . ($r['for_dependant_name'] ? ' (for ' . $r['for_dependant_name'] . ')' : ''),
                        'no' => $r['patient_no'], 'phone' => $r['user_phone'], 'service' => $r['service_name'],
                        'allergies' => $r['allergies'] ?: '-', 'status' => status_label($r['status']),
                    ], $list),
                    fn($r) => $r['allergies'] !== '-' ? [255, 243, 205] : null
                );
            }
            $pdf->send('daily_list_' . $date);
        }
        $this->view('appointments/daily', ['title' => 'Daily list ' . fmt_date($date), 'date' => $date, 'byDentist' => $byDentist]);
    }
}
