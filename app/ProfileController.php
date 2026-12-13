<?php
/**
 * My profile: personal details, health information (patients), photo, language, password.
 */
class ProfileController extends Controller
{
    public function index()
    {
        $user = $this->requireLogin();
        $patient = Auth::patient();
        if (is_post()) {
            csrf_check();
            $email = strtolower(input('user_email'));
            $errors = [];
            if (mb_strlen(input('user_names')) < 3) $errors[] = 'Enter your full name.';
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email.';
            elseif (DB::value('SELECT 1 FROM tbl_users WHERE user_email = ? AND user_id <> ?', [$email, $user['user_id']])) $errors[] = 'Another account already uses this email.';
            if (!in_array(input('language'), ['en', 'rw', 'fr'], true)) $errors[] = 'Choose a language.';
            try {
                $photo = Upload::image('photo', 'avatars');
            } catch (RuntimeException $e) {
                $errors[] = $e->getMessage();
            }
            if ($errors) {
                $this->fail('profile', $errors);
            }
            $u = ['user_names' => input('user_names'), 'user_phone' => input('user_phone'), 'user_email' => $email, 'language' => input('language')];
            if ($photo) {
                $u['user_photo'] = $photo;
            }
            $emailChanged = $email !== $user['user_email'];
            if ($emailChanged) {
                $u['email_verified'] = 0;     // re-verification
            }
            if (input('user_phone') !== (string) $user['user_phone']) {
                $u['phone_verified'] = 0;
            }
            DB::update('tbl_users', $u, 'user_id = ?', [$user['user_id']]);
            if ($patient) {
                DB::update('tbl_patients', [
                    'date_of_birth' => input('date_of_birth') ?: null,
                    'gender' => in_array(input('gender'), ['male', 'female', 'other'], true) ? input('gender') : null,
                    'address' => input('address'), 'city' => input('city'),
                    'emergency_name' => input('emergency_name'), 'emergency_phone' => input('emergency_phone'),
                    'medical_conditions' => input('medical_conditions'), 'allergies' => input('allergies'),
                ], 'patient_id = ?', [$patient['patient_id']]);
            }
            Audit::log('profile_updated', 'user', (int) $user['user_id']);
            if ($emailChanged) {
                AuthController::sendVerification((int) $user['user_id'], $email);
                flash('warning', 'Your email changed: please confirm the new address with the link we sent to ' . $email . '.');
            }
            flash('success', 'Your profile was saved.');
            redirect('profile');
        }
        $this->view('profile/index', ['title' => 'My profile', 'user' => $user, 'patient' => $patient]);
    }

    public function password()
    {
        $user = $this->requireLogin();
        $this->requirePost();
        if (!password_verify($_POST['current'] ?? '', $user['password'])) {
            $this->fail('profile', ['Your current password is not correct.']);
        }
        if (strlen($_POST['password'] ?? '') < 8 || $_POST['password'] !== ($_POST['password_confirm'] ?? '')) {
            $this->fail('profile', ['The new password must have at least 8 characters and both entries must match.']);
        }
        DB::update('tbl_users', ['password' => password_hash($_POST['password'], PASSWORD_DEFAULT)], 'user_id = ?', [$user['user_id']]);
        Audit::log('password_changed', 'user', (int) $user['user_id']);
        flash('success', 'Your password was changed.');
        redirect('profile');
    }
}
