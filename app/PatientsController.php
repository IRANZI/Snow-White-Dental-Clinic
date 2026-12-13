<?php
/**
 * Administrator: patient search, registration, profile and appointment history.
 * Clinical record contents are hidden here: only a summary (date, title, dentist).
 */
class PatientsController extends Controller
{
    public function index()
    {
        $this->authorize('patients');
        $q = input('q');
        $params = [];
        $sql = "SELECT p.*, u.user_names, u.user_email, u.user_phone, u.status, u.email_verified,
                       (SELECT COUNT(*) FROM tbl_appointments a WHERE a.patient_id = p.patient_id) AS visits
                FROM tbl_patients p JOIN tbl_users u ON u.user_id = p.user_id WHERE u.status <> 'deleted'";
        if ($q !== '') {
            $sql .= ' AND (u.user_names LIKE ? OR u.user_phone LIKE ? OR u.user_email LIKE ? OR p.patient_no LIKE ?)';
            $params = array_fill(0, 4, "%$q%");
        }
        $this->view('patients/index', ['title' => 'Patients', 'rows' => DB::all($sql . ' ORDER BY p.patient_id DESC LIMIT 300', $params)]);
    }

    public function create()
    {
        $this->authorize('patients');
        $this->form(null);
    }

    public function edit($id = 0)
    {
        $this->authorize('patients');
        $p = Clinical::patient((int) $id) ?: $this->notFound();
        $this->form($p);
    }

    private function form(?array $p)
    {
        if (is_post()) {
            csrf_check();
            $email = strtolower(input('user_email'));
            $back = $p ? 'patients/edit/' . $p['patient_id'] : 'patients/create';
            $errors = [];
            if (mb_strlen(input('user_names')) < 3) $errors[] = 'Enter the full name.';
            if (!preg_match('/^\+?[0-9 ]{9,15}$/', input('user_phone'))) $errors[] = 'Enter a valid phone number.';
            if ($email === '') {
                // walk-in without email: a placeholder keeps the login unique; the patient can add a real one later
                $email = 'no-email-' . bin2hex(random_bytes(4)) . '@patients.local';
                if ($p) $email = $p['user_email'];
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'The email is not valid.';
            } elseif (DB::value('SELECT 1 FROM tbl_users WHERE user_email = ? AND user_id <> ?', [$email, $p['user_id'] ?? 0])) {
                $errors[] = 'Another account already uses this email.';
            }
            if ($errors) {
                $this->fail($back, $errors);
            }
            $profile = [
                'date_of_birth' => input('date_of_birth') ?: null,
                'gender' => in_array(input('gender'), ['male', 'female', 'other'], true) ? input('gender') : null,
                'address' => input('address'), 'city' => input('city'),
                'emergency_name' => input('emergency_name'), 'emergency_phone' => input('emergency_phone'),
                'medical_conditions' => input('medical_conditions'), 'allergies' => input('allergies'),
            ];
            if ($p) {
                DB::update('tbl_users', ['user_names' => input('user_names'), 'user_phone' => input('user_phone'), 'user_email' => $email], 'user_id = ?', [$p['user_id']]);
                DB::update('tbl_patients', $profile, 'patient_id = ?', [$p['patient_id']]);
                $pid = (int) $p['patient_id'];
                Audit::log('patient_updated', 'patient', $pid);
            } else {
                $pid = DB::transaction(function () use ($email, $profile) {
                    $uid = DB::insert('tbl_users', [
                        'user_names' => input('user_names'), 'user_email' => $email, 'user_phone' => input('user_phone'),
                        'role_id' => Auth::PATIENT, 'site_id' => Auth::user()['site_id'],
                        // random password: the patient uses "Forgot password" to sign in for the first time
                        'password' => password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT),
                        'email_verified' => 1,
                    ]);
                    $pid = DB::insert('tbl_patients', $profile + ['user_id' => $uid, 'patient_no' => 'TMP-' . $uid, 'consent_at' => date('Y-m-d H:i:s')]);
                    DB::update('tbl_patients', ['patient_no' => sprintf('PAT-%04d', $pid)], 'patient_id = ?', [$pid]);
                    return $pid;
                });
                Audit::log('patient_registered_by_staff', 'patient', $pid);
            }
            flash('success', 'Patient saved.');
            redirect('patients/show/' . $pid);
        }
        $this->view('patients/form', ['title' => $p ? 'Edit patient' : 'Register a patient', 'p' => $p]);
    }

    public function show($id = 0)
    {
        $this->authorize('patients');
        $p = Clinical::patient((int) $id) ?: $this->notFound();
        Audit::log('view_patient', 'patient', (int) $id);
        $this->view('patients/show', [
            'title' => $p['user_names'], 'p' => $p,
            'appointments' => DB::all(
                "SELECT a.*, s.service_name, u.user_names AS dentist_name FROM tbl_appointments a JOIN tbl_services s ON s.service_id = a.service_id
                 LEFT JOIN tbl_staff st ON st.staff_id = a.dentist_id LEFT JOIN tbl_users u ON u.user_id = st.user_id
                 WHERE a.patient_id = ? ORDER BY COALESCE(a.appointment_date, a.requested_date) DESC",
                [$id]
            ),
            'records' => DB::all(
                "SELECT r.record_date, r.title, u.user_names AS dentist_name FROM tbl_dental_records r
                 JOIN tbl_staff st ON st.staff_id = r.dentist_id JOIN tbl_users u ON u.user_id = st.user_id
                 WHERE r.patient_id = ? AND r.is_current = 1 ORDER BY r.record_date DESC",
                [$id]
            ),
            'documents' => DB::all('SELECT * FROM tbl_documents WHERE patient_id = ? AND uploaded_by = ? ORDER BY created_at DESC', [$id, Auth::id()]),
        ]);
    }
}
