<?php
/**
 * One message thread per patient. Patients see their own thread; the Administrator all threads;
 * a dentist the threads of patients allocated to them.
 */
class MessagesController extends Controller
{
    public function index()
    {
        $this->authorize('messages');
        if (Auth::is(Auth::PATIENT)) {
            $p = Auth::patient() ?: $this->forbidden();
            $this->thread($p['patient_id']);
        }
        $where = '1 = 1';
        $params = [];
        if ($d = $this->dentistScope()) {
            $where = "EXISTS (SELECT 1 FROM tbl_appointments a WHERE a.patient_id = p.patient_id AND a.dentist_id = ? AND a.status <> 'pending')";
            $params[] = $d;
        }
        $unreadOnly = input('unread') === '1';
        $threads = DB::all(
            "SELECT p.patient_id, p.patient_no, u.user_names, MAX(m.created_at) AS last_at,
                    SUM(m.from_clinic = 0 AND m.is_read = 0) AS unread,
                    SUBSTRING_INDEX(GROUP_CONCAT(m.body ORDER BY m.message_id DESC SEPARATOR '\n--\n'), '\n--\n', 1) AS last_body
             FROM tbl_messages m JOIN tbl_patients p ON p.patient_id = m.patient_id JOIN tbl_users u ON u.user_id = p.user_id
             WHERE $where GROUP BY p.patient_id" . ($unreadOnly ? ' HAVING unread > 0' : '') . ' ORDER BY last_at DESC',
            $params
        );
        $this->view('messages/index', ['title' => 'Messages', 'threads' => $threads, 'unreadOnly' => $unreadOnly]);
    }

    public function thread($patientId = 0)
    {
        $this->authorize('messages');
        $patientId = (int) $patientId;
        $patient = Clinical::patient($patientId) ?: $this->notFound();
        $this->mayOpen($patientId);
        $mineIsClinic = !Auth::is(Auth::PATIENT);

        // mark the other side's messages as read
        DB::run('UPDATE tbl_messages SET is_read = 1 WHERE patient_id = ? AND from_clinic = ? AND is_read = 0', [$patientId, $mineIsClinic ? 0 : 1]);
        $this->view('messages/thread', [
            'title' => $mineIsClinic ? 'Messages · ' . $patient['user_names'] : 'Messages with the clinic',
            'patient' => $patient, 'mineIsClinic' => $mineIsClinic,
            'messages' => DB::all(
                'SELECT m.*, u.user_names FROM tbl_messages m JOIN tbl_users u ON u.user_id = m.sender_id WHERE m.patient_id = ? ORDER BY m.message_id',
                [$patientId]
            ),
        ]);
    }

    public function send($patientId = 0)
    {
        $this->authorize('messages');
        $this->requirePost();
        $patientId = (int) $patientId;
        $patient = Clinical::patient($patientId) ?: $this->notFound();
        $this->mayOpen($patientId);
        $body = input('body');
        if ($body === '') {
            redirect(Auth::is(Auth::PATIENT) ? 'messages' : 'messages/thread/' . $patientId);
        }
        $fromClinic = Auth::is(Auth::PATIENT) ? 0 : 1;
        $id = DB::insert('tbl_messages', [
            'patient_id' => $patientId, 'sender_id' => Auth::id(), 'from_clinic' => $fromClinic,
            'body' => mb_substr($body, 0, 4000), 'created_at' => date('Y-m-d H:i:s'),
        ]);
        if ($fromClinic) {
            Notifier::notify((int) $patient['user_id'], 'New message from the clinic', mb_strimwidth($body, 0, 300, '...'), 'messages');
        } else {
            Notifier::admins('New message from ' . $patient['user_names'], mb_strimwidth($body, 0, 300, '...'), 'messages/thread/' . $patientId);
        }
        Audit::log('message_sent', 'message', $id);
        redirect(Auth::is(Auth::PATIENT) ? 'messages' : 'messages/thread/' . $patientId);
    }

    /** staff_id when the signed-in user is a dentist (limited to assigned patients) */
    private function dentistScope(): ?int
    {
        if (Auth::is(Auth::ADMIN, Auth::SYSADMIN) || Auth::can('patients')) {
            return null;
        }
        $d = Clinical::dentist();
        return $d ? (int) $d['staff_id'] : -1;
    }

    private function mayOpen(int $patientId): void
    {
        if (Auth::is(Auth::PATIENT)) {
            $p = Auth::patient();
            if (!$p || (int) $p['patient_id'] !== $patientId) {
                $this->notFound();
            }
            return;
        }
        $scope = $this->dentistScope();
        if ($scope !== null && !Clinical::isAssigned($scope, $patientId)) {
            $this->notFound();
        }
    }
}
