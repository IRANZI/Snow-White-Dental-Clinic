<?php
/**
 * Patient portal: request an appointment, follow it, see shared dental records.
 * A patient only ever sees their own data.
 */
class PortalController extends Controller
{
    public function index()
    {
        redirect('portal/appointments');
    }

    /** Request form; the patient does not choose a dentist */
    public function book($serviceId = null)
    {
        $user = $this->authorize('portal/book');
        $patient = Auth::patient();
        if (!$patient) {
            $this->forbidden();
        }
        $services = DB::all('SELECT * FROM tbl_services WHERE is_active = 1 ORDER BY display_order, service_id');
        $open = (int) DB::value("SELECT COUNT(*) FROM tbl_appointments WHERE patient_id = ? AND status IN ('pending','confirmed','reschedule_requested')", [$patient['patient_id']]);

        if (!is_post()) {
            $cases = [];
            foreach (DB::all(
                'SELECT * FROM tbl_service_cases WHERE is_active = 1
                 AND ((before_image IS NULL AND after_image IS NULL) OR photo_consent = 1)
                 ORDER BY case_id DESC'
            ) as $c) {
                $cases[(int) $c['service_id']][] = $c;
            }
            $this->view('portal/book', [
                'title' => 'Book Appointment', 'services' => $services, 'chosen' => (int) ($serviceId ?? old('service_id', 0)),
                'user' => $user, 'open' => $open, 'cases' => $cases,
            ]);
        }
        csrf_check();

        $errors = self::validateRequest($services);
        if (!$user['email_verified']) {
            $errors[] = 'Please confirm your email address first (see the link we sent you).';
        }
        if ($open >= MAX_OPEN_REQUESTS) {
            $errors[] = 'You already have ' . $open . ' open requests or appointments. Please wait until one is completed, or contact the clinic.';
        }
        if ($errors) {
            $this->fail('portal/book' . ($serviceId ? '/' . (int) $serviceId : ''), $errors);
        }

        $id = self::createRequest((int) $patient['patient_id'], (int) $user['site_id']);
        flash('success', 'Your request was received. The clinic will review it and notify you with your dentist, date and time.');
        redirect('portal/appointments#a' . $id);
    }

    /** Shared by the patient form and the Administrator's "on behalf of a patient" form */
    public static function validateRequest(array $services): array
    {
        $errors = [];
        if (!in_array((int) input('service_id'), array_map('intval', array_column($services, 'service_id')), true)) {
            $errors[] = 'Please choose a service.';
        }
        $date = input('requested_date');
        if (!$date || strtotime($date) === false) {
            $errors[] = 'Please choose your preferred date.';
        } elseif ($date < date('Y-m-d')) {
            $errors[] = 'The preferred date cannot be in the past.';
        } elseif (!Appointment::clinicHours($date)) {
            $errors[] = 'The clinic is closed on ' . date('l', strtotime($date)) . 's. Please choose another day.';
        }
        $alt = input('alternative_date');
        if ($alt !== '' && ($alt < date('Y-m-d') || !Appointment::clinicHours($alt))) {
            $errors[] = 'The alternative date must be a future day when the clinic is open.';
        }
        if (!in_array(input('preferred_window'), ['morning', 'afternoon', 'any'], true)) {
            $errors[] = 'Please choose a preferred time.';
        }
        if (input('for_whom') === 'dependant') {
            if (input('for_dependant_name') === '') $errors[] = 'Please give the name of the child or dependant.';
            $age = input('for_dependant_age');
            if ($age === '' || !ctype_digit($age) || (int) $age > 120) $errors[] = 'Please give the age of the child or dependant.';
        }
        return $errors;
    }

    public static function createRequest(int $patientId, int $siteId): int
    {
        $dependant = input('for_whom') === 'dependant';
        $id = DB::insert('tbl_appointments', [
            'site_id' => $siteId ?: (int) DB::value('SELECT MIN(site_id) FROM tbl_sites'),
            'patient_id' => $patientId,
            'service_id' => (int) input('service_id'),
            'requested_date' => input('requested_date'),
            'preferred_window' => input('preferred_window'),
            'alternative_date' => input('alternative_date') ?: null,
            'reason' => input('reason'),
            'for_dependant_name' => $dependant ? input('for_dependant_name') : null,
            'for_dependant_age' => $dependant ? (int) input('for_dependant_age') : null,
            'status' => 'pending',
            'created_by' => Auth::id(),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        Audit::log('request_created', 'appointment', $id);

        $a = Appointment::find($id);
        $when = fmt_date($a['requested_date'], 'l d M Y') . ' (' . window_label($a['preferred_window']) . ')';
        Notifier::notify((int) $a['patient_user_id'], 'Request received: ' . $a['service_name'],
            "We received your request for {$a['service_name']} on $when. The clinic will review it and notify you with your dentist, date and time.",
            'portal/appointments');
        Notifier::admins('New appointment request', "{$a['patient_name']} ({$a['patient_no']}) asked for {$a['service_name']} on $when.", 'requests/show/' . $id);
        return $id;
    }

    public function appointments()
    {
        $this->authorize('portal/appointments');
        $patient = Auth::patient() ?: $this->forbidden();
        $this->view('portal/appointments', [
            'title' => 'My Appointments',
            'rows' => DB::all(
                "SELECT a.*, s.service_name, u.user_names AS dentist_name FROM tbl_appointments a
                 JOIN tbl_services s ON s.service_id = a.service_id
                 LEFT JOIN tbl_staff st ON st.staff_id = a.dentist_id LEFT JOIN tbl_users u ON u.user_id = st.user_id
                 WHERE a.patient_id = ? ORDER BY COALESCE(a.appointment_date, a.requested_date) DESC, a.appointment_id DESC",
                [$patient['patient_id']]
            ),
        ]);
    }

    /** Load one of the signed-in patient's own appointments, or stop */
    private function own($id): array
    {
        $patient = Auth::patient();
        $a = Appointment::find((int) $id);
        if (!$patient || !$a || (int) $a['patient_id'] !== (int) $patient['patient_id']) {
            $this->notFound();
        }
        return $a;
    }

    public function cancel($id = 0)
    {
        $this->authorize('portal/appointments');
        $this->requirePost();
        $a = $this->own($id);
        if (!Appointment::patientCanCancel($a)) {
            flash('danger', 'This visit is less than ' . CANCEL_WINDOW_HOURS . ' hours away. Please call the clinic to cancel.');
            redirect('portal/appointments');
        }
        $reason = input('reason') ?: 'Cancelled by the patient';
        Appointment::transition($a, 'cancelled', ['cancel_reason' => $reason], $reason);
        Notifier::notify((int) $a['patient_user_id'], 'Appointment cancelled', "Your {$a['service_name']} request/appointment was cancelled.", 'portal/appointments');
        Notifier::admins('Patient cancelled', "{$a['patient_name']} cancelled {$a['service_name']}" . ($a['appointment_date'] ? ' on ' . fmt_date($a['appointment_date']) : '') . ". Reason: $reason", 'appointments/show/' . $a['appointment_id']);
        if ($a['dentist_user_id']) {
            Notifier::notify((int) $a['dentist_user_id'], 'Appointment cancelled', "{$a['patient_name']} cancelled {$a['service_name']} on " . fmt_date($a['appointment_date']) . ' ' . fmt_time($a['appointment_time']) . '.', 'schedule');
        }
        flash('success', 'Your appointment was cancelled.');
        redirect('portal/appointments');
    }

    /** Ask to move a confirmed visit */
    public function reschedule($id = 0)
    {
        $this->authorize('portal/appointments');
        $this->requirePost();
        $a = $this->own($id);
        $reason = input('reason');
        if ($a['status'] !== 'confirmed' || $reason === '') {
            flash('danger', 'Please tell the clinic why and when you would prefer to come.');
            redirect('portal/appointments');
        }
        Appointment::transition($a, 'reschedule_requested', [
            'reschedule_by' => 'patient', 'reschedule_reason' => $reason, 'proposed_date' => null, 'proposed_time' => null,
        ], $reason);
        Notifier::admins('Reschedule requested by patient', "{$a['patient_name']} asks to move {$a['service_name']} (" . fmt_date($a['appointment_date']) . ' ' . fmt_time($a['appointment_time']) . "): $reason", 'requests/show/' . $a['appointment_id']);
        flash('success', 'Your request to reschedule was sent. The clinic will propose a new time.');
        redirect('portal/appointments');
    }

    /** Accept the time the clinic proposed */
    public function accept($id = 0)
    {
        $this->authorize('portal/appointments');
        $this->requirePost();
        $a = $this->own($id);
        if ($a['status'] !== 'reschedule_requested' || !$a['proposed_date'] || !$a['dentist_id']) {
            flash('danger', 'There is no proposed time to accept.');
            redirect('portal/appointments');
        }
        $check = Appointment::check($a, (int) $a['dentist_id'], $a['proposed_date'], $a['proposed_time']);
        if ($check['errors']) {
            flash('danger', 'Sorry, this time is no longer available. The clinic has been told and will propose another time.');
            Notifier::admins('Proposed time no longer free', "{$a['patient_name']} tried to accept " . fmt_date($a['proposed_date']) . ' ' . fmt_time($a['proposed_time']) . ': ' . implode(' ', $check['errors']), 'requests/show/' . $a['appointment_id']);
            redirect('portal/appointments');
        }
        Appointment::transition($a, 'confirmed', [
            'appointment_date' => $a['proposed_date'], 'appointment_time' => $a['proposed_time'], 'end_time' => $check['end_time'],
            'proposed_date' => null, 'proposed_time' => null, 'reschedule_by' => null,
        ], 'patient accepted proposed time');
        $when = fmt_date($a['proposed_date'], 'l d M Y') . ' at ' . fmt_time($a['proposed_time']);
        Notifier::notify((int) $a['patient_user_id'], 'Appointment confirmed', "Your {$a['service_name']} visit is confirmed with {$a['dentist_name']} on $when.", 'portal/appointments');
        Notifier::notify((int) $a['dentist_user_id'], 'Appointment confirmed', "{$a['patient_name']} - {$a['service_name']} on $when.", 'schedule/visit/' . $a['appointment_id']);
        Notifier::admins('Patient accepted the proposed time', "{$a['patient_name']}: {$a['service_name']} on $when.", 'appointments/show/' . $a['appointment_id'], false);
        flash('success', 'Thank you, your appointment is confirmed for ' . $when . '.');
        redirect('portal/appointments');
    }

    /** Records the dentist shared, documents marked for the patient, medicines given */
    public function records()
    {
        $this->authorize('portal/records');
        $patient = Auth::patient() ?: $this->forbidden();
        $pid = $patient['patient_id'];
        $this->view('portal/records', [
            'title' => 'My Dental History',
            'records' => DB::all(
                "SELECT r.*, u.user_names AS dentist_name FROM tbl_dental_records r
                 JOIN tbl_staff st ON st.staff_id = r.dentist_id JOIN tbl_users u ON u.user_id = st.user_id
                 WHERE r.patient_id = ? AND r.is_current = 1 AND r.visible_to_patient = 1 ORDER BY r.record_date DESC, r.record_id DESC",
                [$pid]
            ),
            'documents' => DB::all("SELECT * FROM tbl_documents WHERE patient_id = ? AND access_level = 'patient' ORDER BY created_at DESC", [$pid]),
            'medicines' => DB::all(
                "SELECT a.*, m.medicine_name, m.strength, un.unit_abbr FROM tbl_assignment a
                 JOIN tbl_medicines m ON m.medicine_id = a.medicine_id JOIN tbl_units un ON un.unit_id = m.unit_id
                 WHERE a.patient_id = ? ORDER BY a.assigned_at DESC",
                [$pid]
            ),
        ]);
    }
}
