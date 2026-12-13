<?php
/**
 * Medicine assignment (tbl_assignment): a medicine given to a patient, taken from stock.
 * Dentists give medicines to their assigned patients; the Administrator to any patient.
 */
class AssignmentController extends Controller
{
    public function index()
    {
        $this->authorize('assignment');
        $dentist = Clinical::dentist();
        $where = ['1 = 1'];
        $params = [];
        if (Auth::is(Auth::DENTIST)) {
            $where[] = 'a.assigned_by = ?';     // a dentist sees what they gave
            $params[] = Auth::id();
        }
        if ($q = input('q')) {
            $where[] = '(pu.user_names LIKE ? OR p.patient_no LIKE ? OR m.medicine_name LIKE ?)';
            array_push($params, "%$q%", "%$q%", "%$q%");
        }
        if ($from = input('from')) {
            $where[] = 'a.assigned_at >= ?';
            $params[] = $from . ' 00:00:00';
        }
        if ($to = input('to')) {
            $where[] = 'a.assigned_at <= ?';
            $params[] = $to . ' 23:59:59';
        }
        $this->view('assignment/index', [
            'title' => 'Medicine Assignment',
            'rows' => DB::all(
                'SELECT a.*, m.medicine_name, m.strength, un.unit_abbr, pu.user_names AS patient_name, p.patient_no, gu.user_names AS given_by
                 FROM tbl_assignment a JOIN tbl_medicines m ON m.medicine_id = a.medicine_id JOIN tbl_units un ON un.unit_id = m.unit_id
                 JOIN tbl_patients p ON p.patient_id = a.patient_id JOIN tbl_users pu ON pu.user_id = p.user_id
                 JOIN tbl_users gu ON gu.user_id = a.assigned_by
                 WHERE ' . implode(' AND ', $where) . ' ORDER BY a.assigned_at DESC LIMIT 500',
                $params
            ),
            'canCreate' => !Auth::is(Auth::DENTIST),
            'isDentist' => (bool) $dentist,
        ]);
    }

    /** Administrator form: choose patient and medicine */
    public function create()
    {
        $this->authorize('assignment');
        if (Auth::is(Auth::DENTIST)) {
            redirect('mypatients');    // dentists give medicines from the patient's file
        }
        $this->view('assignment/create', [
            'title' => 'Give a medicine',
            'patients' => DB::all("SELECT p.patient_id, p.patient_no, u.user_names FROM tbl_patients p JOIN tbl_users u ON u.user_id = p.user_id WHERE u.status = 'active' ORDER BY u.user_names"),
            'catalog' => DB::all('SELECT m.*, un.unit_abbr FROM tbl_medicines m JOIN tbl_units un ON un.unit_id = m.unit_id WHERE m.is_active = 1 ORDER BY m.medicine_name'),
        ]);
    }

    public function give($patientId = 0)
    {
        $this->authorize('assignment');
        $this->requirePost();
        $patientId = (int) ($patientId ?: input('patient_id'));
        $patient = Clinical::patient($patientId) ?: $this->notFound();
        $dentist = Clinical::dentist();
        if (Auth::is(Auth::DENTIST) && (!$dentist || !Clinical::isAssigned((int) $dentist['staff_id'], $patientId))) {
            $this->forbidden();
        }
        $appointmentId = (int) input('appointment_id') ?: null;
        if ($appointmentId && !DB::value('SELECT 1 FROM tbl_appointments WHERE appointment_id = ? AND patient_id = ?', [$appointmentId, $patientId])) {
            $appointmentId = null;
        }
        $back = $appointmentId && Auth::can('schedule') ? 'schedule/visit/' . $appointmentId
            : (Auth::is(Auth::DENTIST) ? 'mypatients/show/' . $patientId : 'assignment');

        $m = DB::one('SELECT * FROM tbl_medicines WHERE medicine_id = ? AND is_active = 1', [(int) input('medicine_id')]);
        $qty = (float) input('quantity');
        if (!$m || $qty <= 0) {
            $this->fail($back, ['Choose the medicine and the quantity.']);
        }
        if ($qty > (float) $m['stock_qty']) {
            $this->fail($back, ["Only {$m['stock_qty']} of {$m['medicine_name']} left in stock."]);
        }
        try {
            DB::transaction(function () use ($m, $qty, $patientId, $appointmentId, $patient) {
                $id = DB::insert('tbl_assignment', [
                    'medicine_id' => $m['medicine_id'], 'patient_id' => $patientId, 'appointment_id' => $appointmentId,
                    'assigned_by' => Auth::id(), 'quantity' => $qty, 'dosage' => input('dosage'), 'frequency' => input('frequency'),
                    'duration_days' => (int) input('duration_days') ?: null, 'instructions' => input('instructions'),
                    'assigned_at' => date('Y-m-d H:i:s'),
                ]);
                // the stock goes out with the reason "given to patient", linked to this assignment
                Stock::issue((int) $m['medicine_id'], $qty, 'dispensed', ['assignment_id' => $id, 'note' => 'Given to patient']);
                Audit::log('medicine_assigned', 'assignment', $id, "{$m['medicine_name']} x $qty to patient #$patientId");
            });
        } catch (RuntimeException $e) {
            $this->fail($back, [$e->getMessage()]);
        }
        Notifier::notify((int) $patient['user_id'], 'Medicine given', "{$m['medicine_name']} {$m['strength']}: " . trim(input('dosage') . ' ' . input('frequency')) . '. See My Dental History for the instructions.', 'portal/records', false);
        flash('success', "{$m['medicine_name']} given to {$patient['user_names']}.");
        redirect($back);
    }
}
