<?php
/**
 * Public website: home, services, our clinic, dentists, contact, and the Book button.
 */
class HomeController extends Controller
{
    private function activeServices(): array
    {
        return DB::all("SELECT * FROM tbl_services WHERE is_active = 1 ORDER BY display_order, service_id");
    }

    private function publishedFeedback(int $limit): array
    {
        return DB::all(
            "SELECT f.full_name, f.rating, f.message, f.created_at, s.service_name FROM tbl_feedback f
             LEFT JOIN tbl_services s ON s.service_id = f.service_id
             WHERE f.status = 'published' ORDER BY f.reviewed_at DESC, f.feedback_id DESC LIMIT " . (int) $limit
        );
    }

    public function index()
    {
        $now = date('Y-m-d H:i:s');
        $this->publicView('public/home', [
            'page' => '',
            'services' => $this->activeServices(),
            'posts' => DB::all(
                'SELECT * FROM tbl_posts WHERE is_published = 1 AND COALESCE(published_at, created_at) <= ?
                 ORDER BY COALESCE(published_at, created_at) DESC, post_id DESC LIMIT 3',
                [$now]
            ),
            'testimonials' => $this->publishedFeedback(6),
        ]);
    }

    /** /news and /news/{id}: announcements */
    public function news($id = null)
    {
        $now = date('Y-m-d H:i:s');
        if ($id !== null) {
            $post = DB::one(
                'SELECT * FROM tbl_posts WHERE post_id = ? AND is_published = 1 AND COALESCE(published_at, created_at) <= ?',
                [(int) $id, $now]
            ) ?: $this->notFound();
            $this->publicView('public/news', ['page' => 'news', 'title' => $post['title'], 'post' => $post, 'posts' => []]);
        }
        $this->publicView('public/news', [
            'page' => 'news', 'title' => 'News & Announcements', 'post' => null,
            'posts' => DB::all(
                'SELECT * FROM tbl_posts WHERE is_published = 1 AND COALESCE(published_at, created_at) <= ?
                 ORDER BY COALESCE(published_at, created_at) DESC, post_id DESC LIMIT 50',
                [$now]
            ),
        ]);
    }

    /** /testimonials: published feedback, and the form to send new feedback */
    public function testimonials()
    {
        $services = $this->activeServices();
        if (is_post()) {
            csrf_check();
            $user = Auth::user();
            $data = [
                'full_name' => input('full_name'), 'email' => input('email') ?: null,
                'service_id' => (int) input('service_id') ?: null, 'rating' => (int) input('rating') ?: null,
                'message' => input('message'), 'user_id' => $user['user_id'] ?? null,
            ];
            $errors = [];
            if ($data['full_name'] === '') $errors[] = 'Please enter your name.';
            if ($data['email'] !== null && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address, or leave it empty.';
            if ($data['rating'] !== null && ($data['rating'] < 1 || $data['rating'] > 5)) $errors[] = 'Please choose from 1 to 5 stars.';
            if ($data['service_id'] && !in_array($data['service_id'], array_map('intval', array_column($services, 'service_id')), true)) $data['service_id'] = null;
            if (mb_strlen($data['message']) < 5) $errors[] = 'Please write your feedback.';
            if (input('website') !== '') $errors[] = 'Message rejected.';      // hidden honeypot field
            if ($errors) {
                $this->fail('testimonials#feedback', $errors);
            }
            $id = DB::insert('tbl_feedback', $data + ['created_at' => date('Y-m-d H:i:s')]);
            Notifier::admins('New feedback from the website', "{$data['full_name']} wrote:\n{$data['message']}", 'feedback', false);
            Audit::log('feedback_received', 'feedback', $id, null, null);
            flash('success', 'Thank you for your feedback! The clinic reads every message.');
            redirect('testimonials');
        }
        $this->publicView('public/testimonials', [
            'page' => 'testimonials', 'title' => 'Testimonials', 'services' => $services,
            'testimonials' => $this->publishedFeedback(60), 'me' => Auth::user(),
        ]);
    }

    /** Footer form: subscribe to announcements by email */
    public function subscribe()
    {
        $this->requirePost();
        $email = strtolower(input('email'));
        $back = trim((string) input('back'), '/');
        $back = preg_match('#^[a-z0-9/_-]*$#i', $back) ? $back : '';
        if (input('website') !== '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('danger', 'Please enter a valid email address to subscribe.');
            redirect($back . '#subscribe');
        }
        $row = DB::one('SELECT * FROM tbl_subscribers WHERE email = ?', [$email]);
        if (!$row) {
            $id = DB::insert('tbl_subscribers', ['email' => $email, 'token' => bin2hex(random_bytes(16)), 'created_at' => date('Y-m-d H:i:s')]);
            Audit::log('subscribed', 'subscriber', $id, null, null);
        } elseif ($row['status'] !== 'active') {
            DB::update('tbl_subscribers', ['status' => 'active'], 'subscriber_id = ?', [$row['subscriber_id']]);
        }
        flash('success', 'Thank you! You will receive our announcements and updates by email.');
        redirect($back . '#subscribe');
    }

    /** Link at the bottom of every announcement email */
    public function unsubscribe($token = '')
    {
        $row = preg_match('/^[a-f0-9]{32}$/', (string) $token)
            ? DB::one('SELECT * FROM tbl_subscribers WHERE token = ?', [$token]) : null;
        if ($row && $row['status'] === 'active') {
            DB::update('tbl_subscribers', ['status' => 'unsubscribed'], 'subscriber_id = ?', [$row['subscriber_id']]);
            Audit::log('unsubscribed', 'subscriber', (int) $row['subscriber_id'], null, null);
        }
        flash($row ? 'success' : 'danger', $row ? 'You are unsubscribed: you will not receive clinic announcements any more.' : 'This unsubscribe link is not valid.');
        redirect('');
    }

    /** /services and /services/{id} */
    public function services($id = null)
    {
        if ($id !== null) {
            $service = DB::one('SELECT * FROM tbl_services WHERE service_id = ? AND is_active = 1', [(int) $id]);
            if (!$service) {
                $this->notFound();
            }
            $dentists = DB::all(
                "SELECT u.user_names, u.user_photo, st.specialisation FROM tbl_dentist_services ds
                 JOIN tbl_staff st ON st.staff_id = ds.staff_id AND st.is_dentist = 1 AND st.show_public = 1 AND st.staff_status <> 'inactive'
                 JOIN tbl_users u ON u.user_id = st.user_id AND u.status = 'active'
                 WHERE ds.service_id = ? ORDER BY u.user_names",
                [$service['service_id']]
            );
            $this->publicView('public/service', [
                'page' => 'services', 'title' => $service['service_name'], 'service' => $service,
                'dentists' => $dentists, 'bookService' => $service['service_id'],
                'cases' => DB::all(
                    'SELECT * FROM tbl_service_cases WHERE service_id = ? AND is_active = 1
                     AND ((before_image IS NULL AND after_image IS NULL) OR photo_consent = 1)
                     ORDER BY case_id DESC',
                    [$service['service_id']]
                ),
            ]);
        }
        $this->publicView('public/services', ['page' => 'services', 'title' => 'Our Services', 'services' => $this->activeServices()]);
    }

    public function clinic()
    {
        $this->publicView('public/clinic', [
            'page' => 'clinic', 'title' => 'Our Clinic',
            'gallery' => DB::all('SELECT * FROM tbl_gallery ORDER BY display_order, gallery_id'),
        ]);
    }

    public function dentists()
    {
        $dentists = DB::all(
            "SELECT st.*, u.user_names, u.user_photo,
                    (SELECT GROUP_CONCAT(s.service_name ORDER BY s.display_order SEPARATOR ', ')
                       FROM tbl_dentist_services ds JOIN tbl_services s ON s.service_id = ds.service_id AND s.is_active = 1
                      WHERE ds.staff_id = st.staff_id) AS services
             FROM tbl_staff st JOIN tbl_users u ON u.user_id = st.user_id AND u.status = 'active'
             WHERE st.is_dentist = 1 AND st.show_public = 1 AND st.staff_status <> 'inactive'
             ORDER BY u.user_names"
        );
        $this->publicView('public/dentists', ['page' => 'dentists', 'title' => 'Our Dentists', 'dentists' => $dentists]);
    }

    public function contact()
    {
        if (is_post()) {
            csrf_check();
            $data = [
                'full_name' => input('full_name'), 'email' => input('email'),
                'phone' => input('phone'), 'message' => input('message'),
            ];
            $errors = [];
            if ($data['full_name'] === '') $errors[] = 'Please enter your name.';
            if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
            if (mb_strlen($data['message']) < 5) $errors[] = 'Please write your message.';
            if (input('website') !== '') $errors[] = 'Message rejected.';      // hidden honeypot field
            if ($errors) {
                $this->fail('contact', $errors);
            }
            $id = DB::insert('tbl_enquiries', $data + ['created_at' => date('Y-m-d H:i:s')]);
            Notifier::admins('New website enquiry', "{$data['full_name']} ({$data['email']}) wrote:\n{$data['message']}", 'enquiries', false);
            Audit::log('enquiry_received', 'enquiry', $id, null, null);
            flash('success', 'Thank you. Your message was sent to the clinic; we will reply by email or phone.');
            redirect('contact');
        }
        $this->publicView('public/contact', ['page' => 'contact', 'title' => 'Contact Us']);
    }

    /** Signed-in patients use the full request form; visitors can request a callback without an account. */
    public function book($serviceId = null)
    {
        $target = 'portal/book' . ($serviceId ? '/' . (int) $serviceId : '');
        $user = Auth::user();
        if (!$user) {
            $service = null;
            if ($serviceId !== null) {
                $service = DB::one(
                    'SELECT service_id, service_name FROM tbl_services WHERE service_id = ? AND is_active = 1',
                    [(int) $serviceId]
                ) ?: $this->notFound();
            }
            $bookPath = 'book' . ($serviceId !== null ? '/' . (int) $serviceId : '');
            if (is_post()) {
                $this->requirePost();
                $data = [
                    'full_name' => input('full_name'),
                    'email' => input('email'),
                    'phone' => input('phone'),
                ];
                $errors = [];
                if ($data['full_name'] === '' || mb_strlen($data['full_name']) > 150) {
                    $errors[] = 'Please enter your name (150 characters or fewer).';
                }
                if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($data['email']) > 150) {
                    $errors[] = 'Please enter a valid email address (150 characters or fewer).';
                }
                $phoneDigits = preg_replace('/\D+/', '', $data['phone']);
                if (!preg_match('/\A[0-9+().\s-]{7,30}\z/', $data['phone'])
                    || strlen($phoneDigits) < 7 || strlen($phoneDigits) > 15) {
                    $errors[] = 'Please enter a valid telephone number.';
                }
                if (input('website') !== '') {
                    $errors[] = 'Request rejected.';
                }
                if ($errors) {
                    $this->fail($bookPath, $errors);
                }

                $serviceNote = $service ? ' for ' . $service['service_name'] : '';
                $message = "Appointment request{$serviceNote}. Please contact the visitor to arrange a service and appointment time. No appointment has been confirmed.";
                $id = DB::insert('tbl_enquiries', $data + [
                    'message' => $message,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
                Notifier::admins(
                    'New appointment request from website',
                    "{$data['full_name']} ({$data['email']}, {$data['phone']}) requested an appointment{$serviceNote}. Please contact them to arrange a date and time.",
                    'enquiries',
                    false
                );
                // Confirmation email to the visitor
                $guestBody = "Hello {$data['full_name']},\n\n"
                    . "Thank you for your appointment request" . ($service ? " for {$service['service_name']}" : '') . ".\n\n"
                    . "We have received your details and will contact you at {$data['email']} or {$data['phone']} to confirm a date and time.\n\n"
                    . "Please note: this is not yet a confirmed appointment. The clinic will be in touch shortly.";
                Notifier::mail($data['email'], 'Appointment request received', $guestBody);
                Audit::log('appointment_enquiry_received', 'enquiry', $id, null, null);
                flash('success', 'Thank you. Your request was sent. The clinic will contact you to arrange a date and time; this is not yet a confirmed appointment.');
                redirect($bookPath);
            }
            $this->publicView('public/book', [
                'page' => null,
                'title' => 'Request an Appointment',
                'service' => $service,
            ]);
        }
        if (Auth::can('portal/book')) {
            redirect($target);
        }
        if (Auth::can('appointments')) {
            redirect('appointments/create' . ($serviceId ? '?service=' . (int) $serviceId : ''));
        }
        redirect('dashboard');
    }
}
