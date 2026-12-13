<?php
/**
 * Users (tbl_users): create, edit, change role and site, suspend, delete (soft), reset password.
 */
class UsersController extends Controller
{
    public function index()
    {
        $this->authorize('users');
        $where = ["u.status <> 'deleted'"];
        $params = [];
        if (input('status') === 'deleted') {
            $where = ["u.status = 'deleted'"];
        }
        if ($r = (int) input('role')) {
            $where[] = 'u.role_id = ?';
            $params[] = $r;
        }
        if ($q = input('q')) {
            $where[] = '(u.user_names LIKE ? OR u.user_email LIKE ? OR u.user_phone LIKE ?)';
            array_push($params, "%$q%", "%$q%", "%$q%");
        }
        $this->view('users/index', [
            'title' => 'Users',
            'rows' => DB::all(
                'SELECT u.*, r.role_name, s.site_name FROM tbl_users u JOIN tbl_role r ON r.role_id = u.role_id
                 JOIN tbl_sites s ON s.site_id = u.site_id WHERE ' . implode(' AND ', $where) . ' ORDER BY u.user_id DESC LIMIT 500',
                $params
            ),
            'roles' => DB::all('SELECT * FROM tbl_role ORDER BY role_id'),
        ]);
    }

    public function create()
    {
        $this->authorize('users');
        $this->form(null);
    }

    public function edit($id = 0)
    {
        $this->authorize('users');
        $this->form(DB::one('SELECT * FROM tbl_users WHERE user_id = ?', [(int) $id]) ?: $this->notFound());
    }

    private function form(?array $u)
    {
        $roles = DB::all('SELECT * FROM tbl_role ORDER BY role_id');
        $sites = DB::all('SELECT * FROM tbl_sites ORDER BY site_name');
        if (is_post()) {
            csrf_check();
            $back = $u ? 'users/edit/' . $u['user_id'] : 'users/create';
            $email = strtolower(input('user_email'));
            $roleId = (int) input('role_id');
            $status = input('status');
            $errors = [];
            if (mb_strlen(input('user_names')) < 3) $errors[] = 'Enter the full name.';
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email.';
            elseif (DB::value('SELECT 1 FROM tbl_users WHERE user_email = ? AND user_id <> ?', [$email, $u['user_id'] ?? 0])) $errors[] = 'Another account already uses this email.';
            if (!DB::value('SELECT 1 FROM tbl_role WHERE role_id = ?', [$roleId])) $errors[] = 'Choose a role.';
            if (!DB::value('SELECT 1 FROM tbl_sites WHERE site_id = ?', [(int) input('site_id')])) $errors[] = 'Choose a site.';
            if (!in_array($status, ['active', 'inactive', 'deleted'], true)) $errors[] = 'Choose a status.';
            if (!$u && strlen($_POST['password'] ?? '') < 8) $errors[] = 'Set a starting password of at least 8 characters.';
            if ($u && (int) $u['user_id'] === Auth::id() && ($status !== 'active' || $roleId !== (int) $u['role_id'])) {
                $errors[] = 'You cannot change your own role or status.';
            }
            if ($errors) {
                $this->fail($back, $errors);
            }
            $data = [
                'user_names' => input('user_names'), 'user_email' => $email, 'user_phone' => input('user_phone'),
                'role_id' => $roleId, 'site_id' => (int) input('site_id'), 'status' => $status,
            ];
            $id = DB::transaction(function () use ($u, $data, $roleId) {
                if ($u) {
                    DB::update('tbl_users', $data, 'user_id = ?', [$u['user_id']]);
                    $id = (int) $u['user_id'];
                } else {
                    $id = DB::insert('tbl_users', $data + ['password' => password_hash($_POST['password'], PASSWORD_DEFAULT), 'email_verified' => 1]);
                }
                // every account has the profile its role needs
                if ($roleId === Auth::PATIENT && !DB::value('SELECT 1 FROM tbl_patients WHERE user_id = ?', [$id])) {
                    $pid = DB::insert('tbl_patients', ['user_id' => $id, 'patient_no' => 'TMP-' . $id, 'consent_at' => date('Y-m-d H:i:s')]);
                    DB::update('tbl_patients', ['patient_no' => sprintf('PAT-%04d', $pid)], 'patient_id = ?', [$pid]);
                }
                if ($roleId !== Auth::PATIENT && !DB::value('SELECT 1 FROM tbl_staff WHERE user_id = ?', [$id])) {
                    DB::insert('tbl_staff', ['user_id' => $id, 'is_dentist' => $roleId === Auth::DENTIST ? 1 : 0, 'job_title' => DB::value('SELECT role_name FROM tbl_role WHERE role_id = ?', [$roleId])]);
                }
                return $id;
            });
            Audit::log($u ? 'user_updated' : 'user_created', 'user', $id,
                "role #$roleId, status $status" . ($u && (int) $u['role_id'] !== $roleId ? " (role changed from #{$u['role_id']})" : ''));
            flash('success', 'User saved.' . (!$u && $roleId === Auth::DENTIST ? ' Complete the dentist profile and services under Dentists & Staff.' : ''));
            redirect('users');
        }
        $this->view('users/form', ['title' => $u ? 'Edit user' : 'New user', 'u' => $u, 'roles' => $roles, 'sites' => $sites]);
    }

    /** Send a one-time reset link (shown on screen in development mode) */
    public function reset($id = 0)
    {
        $this->authorize('users');
        $this->requirePost();
        $u = DB::one('SELECT * FROM tbl_users WHERE user_id = ?', [(int) $id]) ?: $this->notFound();
        $token = bin2hex(random_bytes(32));
        DB::insert('tbl_tokens', ['user_id' => $u['user_id'], 'purpose' => 'reset', 'token_hash' => hash('sha256', $token), 'expires_at' => date('Y-m-d H:i:s', time() + 86400)]);
        $link = Notifier::absolute('auth/reset/' . $token);
        $sent = Notifier::mail($u['user_email'], 'Set your password',
            "Hello {$u['user_names']},\n\nThe clinic has reset the password of your account. Use the button below within 24 hours to choose your new password.",
            ['Choose my password', $link]);
        DB::run('DELETE FROM tbl_login_attempts WHERE email = ?', [$u['user_email']]);
        Audit::log('password_reset_by_admin', 'user', (int) $u['user_id'], $sent ? 'email sent' : 'email FAILED');
        if ($sent) {
            flash('success', 'A reset link was emailed to ' . $u['user_email'] . '.');
        } else {
            flash('warning', 'The email to ' . $u['user_email'] . ' could not be sent (see storage/mail.log). Give the user this link: ' . $link);
        }
        redirect('users');
    }
}
