<?php
/**
 * Follow-up reminders created from dental records; the Administrator contacts the patient.
 */
class FollowupsController extends Controller
{
    public function index()
    {
        $this->authorize('followups');
        $status = input('status', 'open') === 'done' ? 'done' : 'open';
        $this->view('followups/index', [
            'title' => 'Follow-ups', 'status' => $status,
            'rows' => DB::all(
                "SELECT f.*, p.patient_no, u.user_names, u.user_phone, r.title, r.record_date, du.user_names AS dentist_name
                 FROM tbl_followups f JOIN tbl_patients p ON p.patient_id = f.patient_id JOIN tbl_users u ON u.user_id = p.user_id
                 JOIN tbl_dental_records r ON r.record_id = f.record_id
                 JOIN tbl_staff st ON st.staff_id = r.dentist_id JOIN tbl_users du ON du.user_id = st.user_id
                 WHERE f.status = ? ORDER BY f.due_date" . ($status === 'done' ? ' DESC LIMIT 200' : ''),
                [$status]
            ),
        ]);
    }

    public function done($id = 0)
    {
        $this->authorize('followups');
        $this->requirePost();
        DB::update('tbl_followups', ['status' => 'done', 'note' => input('note'), 'done_by' => Auth::id(), 'done_at' => date('Y-m-d H:i:s')], 'followup_id = ?', [(int) $id]);
        Audit::log('followup_done', 'followup', (int) $id, input('note'));
        flash('success', 'Follow-up marked as handled.');
        redirect('followups');
    }
}
