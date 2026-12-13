<?php
/**
 * Dentist: my schedule (day / week), the visit screen and its status buttons.
 */
class ScheduleController extends Controller
{
    private function me(): array
    {
        $this->authorize('schedule');
        $d = Clinical::dentist();
        if (!$d) {
            flash('warning', 'Your account has no dentist profile. Ask the Administrator to mark you as a dentist.');
            redirect('dashboard');
        }
        return $d;
    }

    public function index()
    {
        $me = $this->me();
        $view = input('view') === 'day' ? 'day' : 'week';
        $date = input('date') ?: date('Y-m-d');
        $start = $view === 'day' ? $date : date('Y-m-d', strtotime('monday this week', strtotime($date)));
        $end = $view === 'day' ? $date : date('Y-m-d', strtotime($start . ' +5 days'));
        $rows = DB::all(
            "SELECT a.*, s.service_name, u.user_names AS patient_name, p.allergies, p.medical_conditions
             FROM tbl_appointments a JOIN tbl_services s ON s.service_id = a.service_id
             JOIN tbl_patients p ON p.patient_id = a.patient_id JOIN tbl_users u ON u.user_id = p.user_id
             WHERE a.dentist_id = ? AND a.appointment_date BETWEEN ? AND ?
               AND a.status IN ('confirmed','completed','no_show','reschedule_requested')
             ORDER BY a.appointment_date, a.appointment_time",
            [$me['staff_id'], $start, $end]
        );
        $days = [];
        for ($t = strtotime($start); $t <= strtotime($end); $t = strtotime('+1 day', $t)) {
            $days[date('Y-m-d', $t)] = [];
        }
        foreach ($rows as $r) {
            $days[$r['appointment_date']][] = $r;
        }
        $this->view('schedule/index', [
            'title' => 'My Schedule', 'days' => $days, 'view' => $view, 'date' => $date, 'start' => $start,
            'hours' => DB::all('SELECT * FROM tbl_schedules WHERE staff_id = ? ORDER BY day_of_week', [$me['staff_id']]),
        ]);
    }

    /** One allocated visit: patient summary on top, records, documents, medicines */
    public function visit($id = 0)
    {
        $me = $this->me();
        $a = Appointment::find((int) $id);
        if (!$a || (int) $a['dentist_id'] !== (int) $me['staff_id']) {
            $this->notFound();
        }
        Audit::log('view_patient_record', 'patient', (int) $a['patient_id'], 'from appointment #' . $a['appointment_id']);
        $this->view('schedule/visit', [
            'title' => 'Visit #' . $a['appointment_id'],
            'a' => $a,
            'patient' => Clinical::patient((int) $a['patient_id']),
            'records' => Clinical::records((int) $a['patient_id']),
            'documents' => array_filter(Clinical::documents((int) $a['patient_id']), fn($d) => $d['access_level'] !== 'private' || (int) $d['uploaded_by'] === Auth::id()),
            'medicines' => Clinical::medicines((int) $a['patient_id']),
            'catalog' => DB::all(
                "SELECT m.*, un.unit_abbr FROM tbl_medicines m JOIN tbl_units un ON un.unit_id = m.unit_id WHERE m.is_active = 1 ORDER BY m.medicine_name"
            ),
        ]);
    }

    public function start($id = 0)
    {
        $me = $this->me();
        $this->requirePost();
        $a = $this->mine((int) $id, $me);
        if ($a['status'] === 'confirmed' && !$a['started_at']) {
            DB::update('tbl_appointments', ['started_at' => date('Y-m-d H:i:s')], 'appointment_id = ?', [$a['appointment_id']]);
            Audit::log('visit_started', 'appointment', (int) $a['appointment_id']);
        }
        redirect('schedule/visit/' . $a['appointment_id']);
    }

    public function complete($id = 0)
    {
        $me = $this->me();
        $this->requirePost();
        $a = $this->mine((int) $id, $me);
        AppointmentsController::finish((int) $a['appointment_id'], 'completed');
        redirect('schedule/visit/' . $a['appointment_id']);
    }

    public function noshow($id = 0)
    {
        $me = $this->me();
        $this->requirePost();
        $a = $this->mine((int) $id, $me);
        AppointmentsController::finish((int) $a['appointment_id'], 'no_show');
        redirect('schedule/visit/' . $a['appointment_id']);
    }

    /** The dentist cannot attend: send back to the Administrator with a reason */
    public function sendback($id = 0)
    {
        $me = $this->me();
        $this->requirePost();
        $a = $this->mine((int) $id, $me);
        $reason = input('reason');
        if ($reason === '' || $a['status'] !== 'confirmed') {
            $this->fail('schedule/visit/' . $a['appointment_id'], ['Write the reason; only a confirmed visit can be sent back.']);
        }
        Appointment::transition($a, 'reschedule_requested', [
            'reschedule_by' => 'dentist', 'reschedule_reason' => $reason, 'proposed_date' => null, 'proposed_time' => null,
        ], $reason);
        Notifier::admins('Dentist asks to reschedule', "{$a['dentist_name']} cannot see {$a['patient_name']} ({$a['service_name']}) on "
            . fmt_date($a['appointment_date']) . ' ' . fmt_time($a['appointment_time']) . ": $reason", 'requests/show/' . $a['appointment_id']);
        Notifier::notify((int) $a['patient_user_id'], 'Your appointment needs a new time',
            "Your {$a['service_name']} visit on " . fmt_date($a['appointment_date']) . ' must be moved. The clinic will propose a new time shortly.', 'portal/appointments');
        flash('success', 'Sent back to the Administrator for rescheduling.');
        redirect('schedule');
    }

    private function mine(int $id, array $me): array
    {
        $a = Appointment::find($id);
        if (!$a || (int) $a['dentist_id'] !== (int) $me['staff_id']) {
            $this->notFound();
        }
        return $a;
    }
}
