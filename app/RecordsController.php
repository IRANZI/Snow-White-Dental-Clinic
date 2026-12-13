<?php
/**
 * Dental records: created and corrected by the assigned dentist only. Never deleted.
 */
class RecordsController extends Controller
{
    private function me(): array
    {
        $this->authorize('records');
        $d = Clinical::dentist();
        if (!$d) {
            $this->forbidden();
        }
        return $d;
    }

    /** Records I wrote */
    public function index()
    {
        $me = $this->me();
        $this->view('records/index', [
            'title' => 'Dental Records',
            'rows' => DB::all(
                "SELECT r.*, u.user_names AS patient_name, p.patient_no FROM tbl_dental_records r
                 JOIN tbl_patients p ON p.patient_id = r.patient_id JOIN tbl_users u ON u.user_id = p.user_id
                 WHERE r.dentist_id = ? AND r.is_current = 1 ORDER BY r.record_date DESC, r.record_id DESC LIMIT 300",
                [$me['staff_id']]
            ),
        ]);
    }

    /** New record from an appointment allocated to me */
    public function create($appointmentId = 0)
    {
        $me = $this->me();
        $this->requirePost();
        $a = Appointment::find((int) $appointmentId);
        if (!$a || (int) $a['dentist_id'] !== (int) $me['staff_id'] || !in_array($a['status'], ['confirmed', 'completed'], true)) {
            $this->notFound();
        }
        $d = Clinical::recordInput();
        if ($errors = Clinical::validateRecord($d)) {
            $this->fail('schedule/visit/' . $a['appointment_id'], $errors);
        }
        $id = Clinical::saveRecord($d + ['patient_id' => $a['patient_id'], 'dentist_id' => $me['staff_id'], 'appointment_id' => $a['appointment_id']]);
        $this->afterSave($id, (int) $a['patient_user_id'], $d);
        flash('success', 'Record saved.');
        redirect('schedule/visit/' . $a['appointment_id']);
    }

    /** New record directly for an assigned patient */
    public function add($patientId = 0)
    {
        $me = $this->me();
        $patient = Clinical::patient((int) $patientId);
        if (!$patient || !Clinical::isAssigned((int) $me['staff_id'], (int) $patientId)) {
            $this->notFound();
        }
        if (is_post()) {
            csrf_check();
            $d = Clinical::recordInput();
            if ($errors = Clinical::validateRecord($d)) {
                $this->fail('records/add/' . $patientId, $errors);
            }
            $id = Clinical::saveRecord($d + ['patient_id' => $patient['patient_id'], 'dentist_id' => $me['staff_id']]);
            $this->afterSave($id, (int) $patient['user_id'], $d);
            flash('success', 'Record saved.');
            redirect('mypatients/show/' . $patient['patient_id']);
        }
        $this->view('records/form', ['title' => 'New record', 'patient' => $patient, 'action' => url('records/add/' . $patient['patient_id'])]);
    }

    /** Correction = new version; the old one stays in the history */
    public function edit($id = 0)
    {
        $me = $this->me();
        $r = DB::one('SELECT * FROM tbl_dental_records WHERE record_id = ? AND is_current = 1', [(int) $id]);
        if (!$r || !Clinical::isAssigned((int) $me['staff_id'], (int) $r['patient_id'])) {
            $this->notFound();
        }
        $patient = Clinical::patient((int) $r['patient_id']);
        if (is_post()) {
            csrf_check();
            $d = Clinical::recordInput();
            if ($errors = Clinical::validateRecord($d)) {
                $this->fail('records/edit/' . $r['record_id'], $errors);
            }
            $newId = Clinical::saveRecord($d + ['dentist_id' => $me['staff_id']], $r);
            if ($d['visible_to_patient'] && !$r['visible_to_patient']) {
                $this->afterSave($newId, (int) $patient['user_id'], $d);
            }
            flash('success', 'Correction saved as version ' . ($r['version'] + 1) . '.');
            redirect('mypatients/show/' . $r['patient_id']);
        }
        $versions = DB::all(
            'SELECT r.record_id, r.version, r.created_at, u.user_names FROM tbl_dental_records r JOIN tbl_users u ON u.user_id = r.created_by
             WHERE r.patient_id = ? AND (r.record_id = ? OR r.record_id IN (SELECT x.replaced_record_id FROM tbl_dental_records x WHERE x.patient_id = ?))
             ORDER BY r.version',
            [$r['patient_id'], $r['record_id'], $r['patient_id']]
        );
        $this->view('records/form', [
            'title' => 'Correct record', 'patient' => $patient, 'r' => $r, 'versions' => $versions,
            'action' => url('records/edit/' . $r['record_id']), 'submit' => 'Save as new version',
        ]);
    }

    private function afterSave(int $recordId, int $patientUserId, array $d): void
    {
        if ($d['visible_to_patient']) {
            Notifier::notify($patientUserId, 'New record shared with you', "Your dentist shared \"{$d['title']}\" from " . fmt_date($d['record_date']) . '.', 'portal/records', false);
        }
        if ($d['follow_up_date']) {
            Notifier::admins('Follow-up planned', 'A follow-up is due on ' . fmt_date($d['follow_up_date']) . " (record #$recordId).", 'followups', false);
        }
    }
}
