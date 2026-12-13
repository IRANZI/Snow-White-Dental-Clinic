<?php
/**
 * Appointment request queue and the review & allocate screen (Section 8.2 - 8.4).
 * Nothing becomes Confirmed without passing through here.
 */
class RequestsController extends Controller
{
    /** Queue: oldest first, with filters */
    public function index()
    {
        $this->authorize('requests');
        $status = input('status', 'open');
        $where = [];
        $params = [];
        if ($status === 'open') {
            $where[] = "a.status IN ('pending','reschedule_requested')";
        } elseif (isset(Appointment::TRANSITIONS[$status])) {
            $where[] = 'a.status = ?';
            $params[] = $status;
        }
        if ($sid = (int) input('service')) {
            $where[] = 'a.service_id = ?';
            $params[] = $sid;
        }
        if ($from = input('from')) {
            $where[] = 'a.requested_date >= ?';
            $params[] = $from;
        }
        if ($to = input('to')) {
            $where[] = 'a.requested_date <= ?';
            $params[] = $to;
        }
        if ($q = input('q')) {
            $where[] = '(u.user_names LIKE ? OR p.patient_no LIKE ? OR u.user_phone LIKE ?)';
            array_push($params, "%$q%", "%$q%", "%$q%");
        }
        $rows = DB::all(
            "SELECT a.*, s.service_name, u.user_names AS patient_name, p.patient_no
             FROM tbl_appointments a JOIN tbl_services s ON s.service_id = a.service_id
             JOIN tbl_patients p ON p.patient_id = a.patient_id JOIN tbl_users u ON u.user_id = p.user_id"
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY a.created_at LIMIT 500',
            $params
        );
        $this->view('requests/index', [
            'title' => 'Appointment Requests', 'rows' => $rows, 'status' => $status,
            'services' => DB::all('SELECT service_id, service_name FROM tbl_services ORDER BY display_order'),
        ]);
    }

    /** Review one request / appointment */
    public function show($id = 0)
    {
        $this->authorizeAny();
        $a = Appointment::find((int) $id) ?: $this->notFound();

        if (!$a['reviewed_at'] && Auth::can('requests')) {
            DB::update('tbl_appointments', ['reviewed_by' => Auth::id(), 'reviewed_at' => date('Y-m-d H:i:s')], 'appointment_id = ?', [$a['appointment_id']]);
        }
        Audit::log('view_request', 'appointment', (int) $a['appointment_id']);

        // the date the Administrator is looking at (defaults to the allocated or requested date)
        $date = input('date') ?: ($a['proposed_date'] ?: ($a['appointment_date'] ?: $a['requested_date']));
        if ($date < date('Y-m-d')) {
            $date = date('Y-m-d');
        }
        $dentists = Appointment::dentistsFor((int) $a['service_id'], $date);
        foreach ($dentists as &$d) {
            $d['day'] = Appointment::bookingsOf((int) $d['staff_id'], $date, (int) $a['appointment_id']);
        }
        unset($d);

        $this->view('appointments/show', [
            'title' => 'Appointment #' . $a['appointment_id'],
            'a' => $a,
            'date' => $date,
            'dentists' => $dentists,
            'slots' => in_array($a['status'], ['pending', 'reschedule_requested', 'confirmed'], true) ? Appointment::nextFreeSlots($a, $date) : [],
            'hours' => Appointment::clinicHours($date),
            'history' => DB::all(
                "SELECT a.appointment_id, a.appointment_date, a.requested_date, a.status, s.service_name, u.user_names AS dentist_name
                 FROM tbl_appointments a JOIN tbl_services s ON s.service_id = a.service_id
                 LEFT JOIN tbl_staff st ON st.staff_id = a.dentist_id LEFT JOIN tbl_users u ON u.user_id = st.user_id
                 WHERE a.patient_id = ? AND a.appointment_id <> ? ORDER BY COALESCE(a.appointment_date, a.requested_date) DESC LIMIT 10",
                [$a['patient_id'], $a['appointment_id']]
            ),
            // the Administrator only sees a summary of clinical records (date, title, dentist)
            'records' => DB::all(
                "SELECT r.record_date, r.title, u.user_names AS dentist_name FROM tbl_dental_records r
                 JOIN tbl_staff st ON st.staff_id = r.dentist_id JOIN tbl_users u ON u.user_id = st.user_id
                 WHERE r.patient_id = ? AND r.is_current = 1 ORDER BY r.record_date DESC LIMIT 10",
                [$a['patient_id']]
            ),
            'canAllocate' => Auth::can('requests'),
            'canManage' => Auth::can('appointments'),
        ]);
    }

    /** Confirm and allocate (also used to reassign or reschedule a confirmed visit) */
    public function allocate($id = 0)
    {
        $this->authorize('requests');
        $this->requirePost();
        $a = Appointment::find((int) $id) ?: $this->notFound();
        $staffId = (int) input('dentist_id');
        $date = input('appointment_date');
        $time = input('appointment_time');
        $override = input('override_reason');
        $back = 'requests/show/' . $a['appointment_id'] . '?date=' . urlencode($date);

        if (!in_array($a['status'], ['pending', 'reschedule_requested', 'confirmed'], true)) {
            $this->fail($back, ['This appointment is ' . status_label($a['status']) . ' and cannot be allocated.']);
        }
        $check = Appointment::check($a, $staffId, $date, $time);
        if ($check['errors']) {
            $this->fail($back, $check['errors']);
        }
        if ($check['warnings'] && $override === '') {
            $this->fail($back, array_merge($check['warnings'], ['To allocate anyway, write the reason in "Override reason".']));
        }

        $wasConfirmed = $a['status'] === 'confirmed';
        $previousDentist = $a['dentist_user_id'];
        $now = date('Y-m-d H:i:s');
        Appointment::transition($a, 'confirmed', [
            'dentist_id' => $staffId,
            'appointment_date' => $date,
            'appointment_time' => $time,
            'end_time' => $check['end_time'],
            'admin_note' => input('admin_note') ?: $a['admin_note'],
            'override_reason' => $check['warnings'] ? $override : $a['override_reason'],
            'allocated_by' => Auth::id(),
            'allocated_at' => $now,
            'reviewed_by' => $a['reviewed_by'] ?: Auth::id(),
            'reviewed_at' => $a['reviewed_at'] ?: $now,
            'proposed_date' => null, 'proposed_time' => null, 'reschedule_by' => null,
        ], $check['warnings'] ? 'override: ' . $override : '');

        $a = Appointment::find((int) $a['appointment_id']);
        Audit::log($wasConfirmed ? 'reassigned' : 'allocated', 'appointment', (int) $a['appointment_id'],
            "dentist: {$a['dentist_name']}, $date $time" . ($check['warnings'] ? ' | warnings overridden: ' . implode(' ', $check['warnings']) . " | reason: $override" : ''));

        $when = fmt_date($date, 'l d M Y') . ' at ' . fmt_time($time);
        $who = $a['for_dependant_name'] ? "{$a['for_dependant_name']} (via {$a['patient_name']})" : $a['patient_name'];
        Notifier::notify((int) $a['patient_user_id'], $wasConfirmed ? 'Appointment changed' : 'Appointment confirmed',
            "Your {$a['service_name']} visit is " . ($wasConfirmed ? 'now' : 'confirmed') . " with {$a['dentist_name']} on $when." . (input('admin_note') ? "\nNote from the clinic: " . input('admin_note') : ''),
            'portal/appointments');
        Notifier::notify((int) $a['dentist_user_id'], 'New appointment allocated', "$who - {$a['service_name']} on $when.", 'schedule/visit/' . $a['appointment_id']);
        if ($wasConfirmed && $previousDentist && (int) $previousDentist !== (int) $a['dentist_user_id']) {
            Notifier::notify((int) $previousDentist, 'Appointment reassigned', "{$a['patient_name']} ({$a['service_name']}) was moved to another dentist.", 'schedule');
        }
        flash('success', "Confirmed: {$a['patient_name']} with {$a['dentist_name']} on $when. Patient and dentist notified.");
        redirect('requests');
    }

    /** Offer another date/time; the patient accepts or answers */
    public function propose($id = 0)
    {
        $this->authorize('requests');
        $this->requirePost();
        $a = Appointment::find((int) $id) ?: $this->notFound();
        $staffId = (int) input('dentist_id');
        $date = input('proposed_date');
        $time = input('proposed_time');
        $message = input('message');
        $back = 'requests/show/' . $a['appointment_id'];

        $check = Appointment::check($a, $staffId, $date, $time);
        if ($check['errors']) {
            $this->fail($back, $check['errors']);
        }
        if ($a['status'] === 'reschedule_requested') {
            // a new proposal on an open reschedule: no status change
            DB::update('tbl_appointments', [
                'dentist_id' => $staffId, 'proposed_date' => $date, 'proposed_time' => $time,
                'reschedule_by' => 'admin', 'reschedule_reason' => $message,
            ], 'appointment_id = ?', [$a['appointment_id']]);
            Audit::log('time_proposed', 'appointment', (int) $a['appointment_id'], "$date $time");
        } else {
            try {
                Appointment::transition($a, 'reschedule_requested', [
                    'dentist_id' => $staffId, 'proposed_date' => $date, 'proposed_time' => $time,
                    'reschedule_by' => 'admin', 'reschedule_reason' => $message,
                    'reviewed_by' => $a['reviewed_by'] ?: Auth::id(), 'reviewed_at' => $a['reviewed_at'] ?: date('Y-m-d H:i:s'),
                ], "proposed $date $time" . ($message ? ": $message" : ''));
            } catch (RuntimeException $e) {
                $this->fail($back, [$e->getMessage()]);
            }
        }
        Notifier::notify((int) $a['patient_user_id'], 'New time proposed',
            "For your {$a['service_name']} visit the clinic proposes " . fmt_date($date, 'l d M Y') . ' at ' . fmt_time($time) . '.'
            . ($message ? "\n$message" : '') . "\nPlease accept it or suggest another time.", 'portal/appointments');
        flash('success', 'The new time was proposed to the patient.');
        redirect('requests');
    }

    /** Decline / cancel with a mandatory reason shown to the patient */
    public function decline($id = 0)
    {
        $this->authorizeAny();
        $this->requirePost();
        $a = Appointment::find((int) $id) ?: $this->notFound();
        $reason = input('reason');
        if ($reason === '') {
            $this->fail('requests/show/' . $a['appointment_id'], ['A reason is required; it is shown to the patient.']);
        }
        try {
            Appointment::transition($a, 'cancelled', ['cancel_reason' => $reason], $reason);
        } catch (RuntimeException $e) {
            $this->fail('requests/show/' . $a['appointment_id'], [$e->getMessage()]);
        }
        Notifier::notify((int) $a['patient_user_id'], $a['status'] === 'pending' ? 'Request declined' : 'Appointment cancelled',
            "Your {$a['service_name']} " . ($a['status'] === 'pending' ? 'request' : 'appointment') . " was cancelled by the clinic.\nReason: $reason", 'portal/appointments');
        if ($a['dentist_user_id'] && $a['status'] !== 'pending') {
            Notifier::notify((int) $a['dentist_user_id'], 'Appointment cancelled', "{$a['patient_name']} - {$a['service_name']} on " . fmt_date($a['appointment_date']) . ' was cancelled.', 'schedule');
        }
        flash('success', 'Cancelled. The patient was notified with your reason.');
        redirect('requests');
    }

    /** Ask the patient for information; the status does not change */
    public function ask($id = 0)
    {
        $this->authorize('requests');
        $this->requirePost();
        $a = Appointment::find((int) $id) ?: $this->notFound();
        $text = input('message');
        if ($text === '') {
            $this->fail('requests/show/' . $a['appointment_id'], ['Write your question for the patient.']);
        }
        DB::insert('tbl_messages', [
            'patient_id' => $a['patient_id'], 'sender_id' => Auth::id(), 'from_clinic' => 1,
            'body' => "About your {$a['service_name']} request: $text", 'created_at' => date('Y-m-d H:i:s'),
        ]);
        Notifier::notify((int) $a['patient_user_id'], 'The clinic has a question', $text, 'messages');
        Audit::log('info_requested', 'appointment', (int) $a['appointment_id'], $text);
        flash('success', 'Your question was sent to the patient (Messages).');
        redirect('requests/show/' . $a['appointment_id']);
    }

    /** Detail page is open to the queue and to the appointments list */
    private function authorizeAny(): void
    {
        $this->requireLogin();
        if (!Auth::can('requests') && !Auth::can('appointments')) {
            $this->forbidden();
        }
    }
}
