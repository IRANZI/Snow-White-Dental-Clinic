<?php
/**
 * Dentists & staff: accounts, role, job details, dentist profile and the services each dentist treats.
 */
class StaffController extends Controller
{
    public function index()
    {
        $this->authorize('staff');
        $this->view('staff/index', [
            'title' => 'Dentists & Staff',
            'rows' => DB::all(
                "SELECT st.*, u.user_names, u.user_email, u.user_phone, u.user_photo, u.status, r.role_name,
                        (SELECT GROUP_CONCAT(s.service_name ORDER BY s.display_order SEPARATOR ', ') FROM tbl_dentist_services ds
                          JOIN tbl_services s ON s.service_id = ds.service_id WHERE ds.staff_id = st.staff_id) AS services
                 FROM tbl_staff st JOIN tbl_users u ON u.user_id = st.user_id JOIN tbl_role r ON r.role_id = u.role_id
                 WHERE u.status <> 'deleted' ORDER BY st.is_dentist DESC, u.user_names"
            ),
        ]);
    }

    public function create()
    {
        $this->authorize('staff');
        $this->form(null);
    }

    public function edit($id = 0)
    {
        $this->authorize('staff');
        $s = DB::one(
            'SELECT st.*, u.user_names, u.user_email, u.user_phone, u.user_photo, u.role_id, u.status, u.site_id
             FROM tbl_staff st JOIN tbl_users u ON u.user_id = st.user_id WHERE st.staff_id = ?',
            [(int) $id]
        ) ?: $this->notFound();
        $this->form($s);
    }

    private function form(?array $s)
    {
        $roles = DB::all('SELECT * FROM tbl_role WHERE role_id <> ? ORDER BY role_id', [Auth::PATIENT]);
        $services = DB::all('SELECT * FROM tbl_services ORDER BY display_order');
        if (is_post()) {
            csrf_check();
            $back = $s ? 'staff/edit/' . $s['staff_id'] : 'staff/create';
            $email = strtolower(input('user_email'));
            $roleId = (int) input('role_id');
            $errors = [];
            if (mb_strlen(input('user_names')) < 3) $errors[] = 'Enter the full name.';
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email.';
            elseif (DB::value('SELECT 1 FROM tbl_users WHERE user_email = ? AND user_id <> ?', [$email, $s['user_id'] ?? 0])) $errors[] = 'Another account already uses this email.';
            if (!in_array($roleId, array_map('intval', array_column($roles, 'role_id')), true)) $errors[] = 'Choose a role.';
            if (!$s && strlen($_POST['password'] ?? '') < 8) $errors[] = 'Set a starting password of at least 8 characters.';
            if (!in_array(input('staff_status'), ['active', 'on_leave', 'inactive'], true)) $errors[] = 'Choose the staff status.';
            try {
                $photo = Upload::image('photo', 'staff');
            } catch (RuntimeException $e) {
                $errors[] = $e->getMessage();
            }
            if ($errors) {
                $this->fail($back, $errors);
            }
            $isDentist = input('is_dentist') ? 1 : 0;
            $user = ['user_names' => input('user_names'), 'user_email' => $email, 'user_phone' => input('user_phone'), 'role_id' => $roleId];
            if ($photo) {
                $user['user_photo'] = $photo;
            }
            $staff = [
                'employee_no' => input('employee_no'), 'job_title' => input('job_title'), 'hire_date' => input('hire_date') ?: null,
                'staff_status' => input('staff_status'), 'is_dentist' => $isDentist,
                'specialisation' => input('specialisation'), 'licence_no' => input('licence_no'), 'bio' => input('bio'),
                'show_public' => input('show_public') ? 1 : 0,
            ];
            $sid = DB::transaction(function () use ($s, $user, $staff, $isDentist) {
                if ($s) {
                    DB::update('tbl_users', $user, 'user_id = ?', [$s['user_id']]);
                    DB::update('tbl_staff', $staff, 'staff_id = ?', [$s['staff_id']]);
                    $sid = (int) $s['staff_id'];
                } else {
                    $uid = DB::insert('tbl_users', $user + [
                        'site_id' => (int) (input('site_id') ?: Auth::user()['site_id']),
                        'password' => password_hash($_POST['password'], PASSWORD_DEFAULT), 'email_verified' => 1,
                    ]);
                    $sid = DB::insert('tbl_staff', $staff + ['user_id' => $uid]);
                }
                DB::run('DELETE FROM tbl_dentist_services WHERE staff_id = ?', [$sid]);
                if ($isDentist) {
                    foreach ((array) ($_POST['services'] ?? []) as $svc) {
                        DB::run('INSERT IGNORE INTO tbl_dentist_services (staff_id, service_id) SELECT ?, service_id FROM tbl_services WHERE service_id = ?', [$sid, (int) $svc]);
                    }
                }
                return $sid;
            });
            Audit::log($s ? 'staff_updated' : 'staff_created', 'staff', $sid,
                "role #$roleId, status {$staff['staff_status']}" . ($isDentist ? ', services: ' . implode(',', array_map('intval', (array) ($_POST['services'] ?? []))) : ''));
            flash('success', 'Saved.' . (!$s && $isDentist ? ' Now set the working days under Schedules.' : ''));
            redirect('staff');
        }
        $linked = $s ? array_map('intval', array_column(DB::all('SELECT service_id FROM tbl_dentist_services WHERE staff_id = ?', [$s['staff_id']]), 'service_id')) : [];
        $this->view('staff/form', [
            'title' => $s ? 'Edit staff member' : 'New staff member', 's' => $s, 'roles' => $roles,
            'services' => $services, 'linked' => $linked, 'sites' => DB::all('SELECT * FROM tbl_sites ORDER BY site_name'),
        ]);
    }
}
