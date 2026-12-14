<?php
/**
 * Sign Up (patients), Sign In, sign out, email verification and password reset.
 */
class AuthController extends Controller
{
    public function index()
    {
        redirect('auth/signin');
    }

    public function signup()
    {
        if (Auth::user()) {
            redirect($_SESSION['intended'] ?? 'dashboard');
        }
        if (!is_post()) {
            $this->publicView('auth/signup', ['title' => 'Sign Up']);
        }
        csrf_check();

        $d = [
            'name' => input('user_names'), 'email' => strtolower(input('user_email')), 'phone' => input('user_phone'),
            'dob' => input('date_of_birth'), 'gender' => input('gender'),
        ];
        $errors = [];
        if (mb_strlen($d['name']) < 3) $errors[] = 'Please enter your full name.';
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
        elseif (DB::value('SELECT 1 FROM tbl_users WHERE user_email = ?', [$d['email']])) $errors[] = 'An account with this email already exists. Please sign in.';
        if (!preg_match('/^\+?[0-9 ]{9,15}$/', $d['phone'])) $errors[] = 'Please enter a valid phone number.';
        if (strlen($_POST['password'] ?? '') < 8) $errors[] = 'The password must have at least 8 characters.';
        if (($_POST['password'] ?? '') !== ($_POST['password_confirm'] ?? '')) $errors[] = 'The two passwords do not match.';
        if ($d['dob'] && (strtotime($d['dob']) === false || strtotime($d['dob']) > time())) $errors[] = 'The date of birth is not valid.';
        if (!in_array($d['gender'], ['', 'male', 'female', 'other'], true)) $errors[] = 'Please choose a gender.';
        if (empty($_POST['consent'])) $errors[] = 'Please accept the privacy and consent statement.';
        if ($errors) {
            $this->fail('auth/signup', $errors);
        }

        $userId = DB::transaction(function () use ($d) {
            $uid = DB::insert('tbl_users', [
                'user_names' => $d['name'], 'user_email' => $d['email'], 'user_phone' => $d['phone'],
                'role_id' => Auth::PATIENT, 'site_id' => (int) DB::value('SELECT MIN(site_id) FROM tbl_sites'),
                'password' => password_hash($_POST['password'], PASSWORD_DEFAULT), 'status' => 'active',
            ]);
            $pid = DB::insert('tbl_patients', [
                'user_id' => $uid, 'patient_no' => 'TMP-' . $uid,
                'date_of_birth' => $d['dob'] ?: null, 'gender' => $d['gender'] ?: null,
                'address' => input('address'), 'city' => input('city'),
                'emergency_name' => input('emergency_name'), 'emergency_phone' => input('emergency_phone'),
                'medical_conditions' => input('medical_conditions'), 'allergies' => input('allergies'),
                'consent_at' => date('Y-m-d H:i:s'),
            ]);
            DB::update('tbl_patients', ['patient_no' => sprintf('PAT-%04d', $pid)], 'patient_id = ?', [$pid]);
            return $uid;
        });

        Audit::log('patient_registered', 'user', $userId, $d['email'], $userId);
        $verificationSent = self::sendVerification($userId, $d['email']);
        Auth::login(['user_id' => $userId]);
        flash(
            $verificationSent ? 'success' : 'warning',
            $verificationSent
                ? 'Welcome! Your account is ready. You can request an appointment now; confirming your email helps us send updates.'
                : 'Welcome! Your account is ready, but we could not send the confirmation email. You can still request an appointment; please call the clinic if you need an update.'
        );
        $to = $_SESSION['intended'] ?? 'dashboard';
        unset($_SESSION['intended']);
        redirect($to);
    }

    public function signin()
    {
        if (Auth::user()) {
            redirect('dashboard');
        }
        if (!is_post()) {
            $this->publicView('auth/signin', ['title' => 'Sign In']);
        }
        csrf_check();

        $email = strtolower(input('user_email'));
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $recent = (int) DB::value(
            'SELECT COUNT(*) FROM tbl_login_attempts WHERE email = ? AND attempted_at > ?',
            [$email, date('Y-m-d H:i:s', time() - 900)]
        );
        if ($recent >= MAX_LOGIN_ATTEMPTS) {
            Audit::log('login_blocked', 'user', null, $email, null);
            $this->fail('auth/signin', ['Too many failed attempts. Please wait 15 minutes or reset your password.']);
        }

        $user = DB::one('SELECT * FROM tbl_users WHERE user_email = ?', [$email]);
        if (!$user || !password_verify($_POST['password'] ?? '', $user['password'])) {
            DB::insert('tbl_login_attempts', ['email' => $email, 'ip_address' => $ip, 'attempted_at' => date('Y-m-d H:i:s')]);
            Audit::log('login_failed', 'user', $user ? (int) $user['user_id'] : null, $email, null);
            $this->fail('auth/signin', ['The email or password is not correct.']);
        }
        if ($user['status'] !== 'active') {
            $this->fail('auth/signin', ['This account is ' . $user['status'] . '. Please contact the clinic.']);
        }
        if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
            DB::update('tbl_users', ['password' => password_hash($_POST['password'], PASSWORD_DEFAULT)], 'user_id = ?', [$user['user_id']]);
        }
        DB::run('DELETE FROM tbl_login_attempts WHERE email = ?', [$email]);
        Auth::login($user);
        Audit::log('login', 'user', (int) $user['user_id']);
        $to = $_SESSION['intended'] ?? 'dashboard';
        unset($_SESSION['intended']);
        redirect($to);
    }

    public function logout()
    {
        $this->requirePost();
        Audit::log('logout', 'user', Auth::id());
        Auth::logout();
        flash('success', 'You are signed out.');
        redirect('auth/signin');
    }

    /** Link from the verification email */
    public function verify($token = '')
    {
        $row = $this->useToken((string) $token, 'verify');
        if (!$row) {
            flash('danger', 'This verification link is invalid or has expired. Sign in and ask for a new one.');
            redirect('auth/signin');
        }
        DB::update('tbl_users', ['email_verified' => 1], 'user_id = ?', [$row['user_id']]);
        Audit::log('email_verified', 'user', (int) $row['user_id'], null, (int) $row['user_id']);
        flash('success', 'Thank you, your email address is confirmed. You can now request appointments.');
        redirect(Auth::user() ? 'dashboard' : 'auth/signin');
    }

    public function resend()
    {
        $this->requirePost();
        $user = $this->requireLogin();
        if (!$user['email_verified']) {
            $sent = self::sendVerification((int) $user['user_id'], $user['user_email']);
            flash(
                $sent ? 'success' : 'danger',
                $sent
                    ? 'A new confirmation link was sent to ' . $user['user_email'] . '.'
                    : 'We could not send the confirmation email. Please check the address or contact the clinic.'
            );
        }
        redirect('dashboard');
    }

    public function forgot()
    {
        if (!is_post()) {
            $this->publicView('auth/forgot', ['title' => 'Reset password']);
        }
        csrf_check();
        $user = DB::one("SELECT * FROM tbl_users WHERE user_email = ? AND status = 'active'", [strtolower(input('user_email'))]);
        if ($user) {
            $token = self::makeToken((int) $user['user_id'], 'reset', 3600);
            $link = 'auth/reset/' . $token;
            $sent = Notifier::mail($user['user_email'], 'Reset your password',
                "Hello {$user['user_names']},\n\nWe received a request to reset the password of your account. Use the button below within one hour to choose a new password.\n\nIf you did not ask for this, you can ignore this email: your password stays the same.",
                ['Choose a new password', Notifier::absolute($link)]);
            Audit::log('password_reset_requested', 'user', (int) $user['user_id'], $sent ? 'email sent' : 'email FAILED', (int) $user['user_id']);
            if (!$sent && APP_DEBUG) {
                flash('warning', 'The email could not be sent (see storage/mail.log). Development link: ' . Notifier::absolute($link));
            }
        }
        // same answer whether or not the email exists
        flash('success', 'If an account exists for that email, a reset link has been sent.');
        redirect('auth/signin');
    }

    public function reset($token = '')
    {
        $row = DB::one(
            "SELECT * FROM tbl_tokens WHERE token_hash = ? AND purpose = 'reset' AND used_at IS NULL AND expires_at > NOW()",
            [hash('sha256', (string) $token)]
        );
        if (!$row) {
            flash('danger', 'This reset link is invalid or has expired.');
            redirect('auth/forgot');
        }
        if (!is_post()) {
            $this->publicView('auth/reset', ['title' => 'Choose a new password', 'token' => $token]);
        }
        csrf_check();
        if (strlen($_POST['password'] ?? '') < 8 || $_POST['password'] !== ($_POST['password_confirm'] ?? '')) {
            $this->fail('auth/reset/' . $token, ['The password must have at least 8 characters and both entries must match.']);
        }
        $this->useToken((string) $token, 'reset');
        DB::update('tbl_users', ['password' => password_hash($_POST['password'], PASSWORD_DEFAULT)], 'user_id = ?', [$row['user_id']]);
        DB::run('DELETE FROM tbl_login_attempts WHERE email = (SELECT user_email FROM tbl_users WHERE user_id = ?)', [$row['user_id']]);
        Audit::log('password_reset', 'user', (int) $row['user_id'], null, (int) $row['user_id']);
        $u = DB::one('SELECT user_names, user_email FROM tbl_users WHERE user_id = ?', [$row['user_id']]);
        Notifier::mail($u['user_email'], 'Your password was changed',
            "Hello {$u['user_names']},\n\nThe password of your account was changed on " . date('d M Y \a\t H:i') . ".\n\nIf you did not do this, call the clinic immediately on " . setting('phone') . '.',
            ['Sign in', Notifier::absolute('auth/signin')]);
        flash('success', 'Your password was changed. Please sign in.');
        redirect('auth/signin');
    }

    /* ---------------- helpers ---------------- */

    public static function sendVerification(int $userId, string $email): bool
    {
        $token = self::makeToken($userId, 'verify', 72 * 3600);
        $link = 'auth/verify/' . $token;
        $name = DB::value('SELECT user_names FROM tbl_users WHERE user_id = ?', [$userId]);
        $sent = Notifier::mail($email, 'Confirm your email address',
            "Hello $name,\n\nWelcome to " . clinic_name() . ". Your  account is ready.\n\nPlease confirm your email address with the button below. After that you can request appointments online: the clinic reviews each request and books you with the dentist best suited to your treatment.\n\nThe link is valid for 3 days.",
            ['Confirm my email', Notifier::absolute($link)]);
        if (!$sent && APP_DEBUG) {
            flash('warning', 'The confirmation email could not be sent (see storage/mail.log). Development link: ' . Notifier::absolute($link));
        }
        return $sent;
    }

    private static function makeToken(int $userId, string $purpose, int $ttl): string
    {
        $token = bin2hex(random_bytes(32));
        DB::insert('tbl_tokens', [
            'user_id' => $userId, 'purpose' => $purpose, 'token_hash' => hash('sha256', $token),
            'expires_at' => date('Y-m-d H:i:s', time() + $ttl),
        ]);
        return $token;
    }

    private function useToken(string $token, string $purpose): ?array
    {
        $row = DB::one(
            'SELECT * FROM tbl_tokens WHERE token_hash = ? AND purpose = ? AND used_at IS NULL AND expires_at > NOW()',
            [hash('sha256', $token), $purpose]
        );
        if ($row) {
            DB::update('tbl_tokens', ['used_at' => date('Y-m-d H:i:s')], 'token_id = ?', [$row['token_id']]);
        }
        return $row;
    }
}
