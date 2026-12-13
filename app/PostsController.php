<?php
/**
 * Announcements / news: shown in the "Latest updates" box on the home page and on /news,
 * and emailed to everyone who subscribed on the website.
 */
class PostsController extends Controller
{
    public function index()
    {
        $this->authorize('posts');
        $this->view('posts/index', [
            'title' => 'Announcements',
            'rows' => DB::all('SELECT * FROM tbl_posts ORDER BY post_id DESC LIMIT 200'),
            'subscribers' => DB::all("SELECT * FROM tbl_subscribers ORDER BY status, subscriber_id DESC LIMIT 500"),
            'active' => (int) DB::value("SELECT COUNT(*) FROM tbl_subscribers WHERE status = 'active'"),
        ]);
    }

    public function create()
    {
        $this->authorize('posts');
        $this->form(null);
    }

    public function edit($id = 0)
    {
        $this->authorize('posts');
        $this->form(DB::one('SELECT * FROM tbl_posts WHERE post_id = ?', [(int) $id]) ?: $this->notFound());
    }

    private function form(?array $p)
    {
        $user = Auth::user();
        if (is_post()) {
            csrf_check();
            $back = $p ? 'posts/edit/' . $p['post_id'] : 'posts/create';
            $d = ['title' => input('title'), 'body' => input('body'), 'is_published' => input('is_published', '1') ? 1 : 0];
            $errors = [];
            if ($d['title'] === '') $errors[] = 'The title is required.';
            if (mb_strlen($d['body']) < 5) $errors[] = 'Write the announcement text.';
            $publishInput = input('published_at');
            $publishDate = null;
            if ($publishInput === '' && $d['is_published']) {
                $publishDate = date('Y-m-d H:i:s');
            } elseif ($publishInput !== '') {
                $parsed = DateTime::createFromFormat('Y-m-d\TH:i', $publishInput);
                $dateErrors = DateTime::getLastErrors();
                if (!$parsed || ($dateErrors && ($dateErrors['warning_count'] || $dateErrors['error_count']))) {
                    $errors[] = 'Enter a valid publication date and time.';
                } else {
                    $publishDate = $parsed->format('Y-m-d H:i:s');
                }
            }
            $d['published_at'] = $publishDate;
            try {
                if ($img = Upload::image('image', 'posts')) {
                    $d['image'] = $img;
                }
            } catch (RuntimeException $e) {
                $errors[] = $e->getMessage();
            }
            if ($errors) {
                $this->fail($back, $errors);
            }
            if ($p) {
                DB::update('tbl_posts', $d, 'post_id = ?', [$p['post_id']]);
                $id = (int) $p['post_id'];
            } else {
                $id = DB::insert('tbl_posts', $d + ['created_by' => $user['user_id'], 'created_at' => date('Y-m-d H:i:s')]);
            }
            Audit::log($p ? 'post_updated' : 'post_created', 'post', $id, $d['title']);
            if ($d['is_published'] && strtotime($d['published_at']) <= time()
                && (!$p || !(int) $p['is_published'] || empty($p['emailed_at']))) {
                $this->sendToSubscribers($id);
            }
            flash('success', 'Announcement saved.');
            redirect('posts');
        }
        $this->view('posts/form', [
            'title' => $p ? 'Edit announcement' : 'New announcement', 'p' => $p,
            'active' => (int) DB::value("SELECT COUNT(*) FROM tbl_subscribers WHERE status = 'active'"),
        ]);
    }

    /** Email a published announcement to every active subscriber */
    public function send($id = 0)
    {
        $this->authorize('posts');
        $this->requirePost();
        $this->sendToSubscribers((int) $id);
        redirect('posts');
    }

    private function sendToSubscribers(int $id): void
    {
        $result = Announcement::emailSubscribers($id);
        if (!$result['eligible']) {
            flash('danger', 'Publish the announcement and wait until its publication time before emailing subscribers.');
            return;
        }
        if (!$result['total']) {
            flash('info', 'Nobody has subscribed yet, so no email was sent.');
            return;
        }
        $type = $result['sent'] === $result['total'] ? 'success' : 'danger';
        flash($type, "Emailed to {$result['sent']} of {$result['total']} subscriber(s).");
    }

    public function delete($id = 0)
    {
        $this->authorize('posts');
        $this->requirePost();
        $p = DB::one('SELECT * FROM tbl_posts WHERE post_id = ?', [(int) $id]) ?: $this->notFound();
        DB::run('DELETE FROM tbl_posts WHERE post_id = ?', [$p['post_id']]);
        if ($p['image'] && strpos($p['image'], 'uploads/posts/') === 0 && is_file(ROOT . '/' . $p['image'])) {
            unlink(ROOT . '/' . $p['image']);
        }
        Audit::log('post_deleted', 'post', (int) $p['post_id'], $p['title']);
        flash('success', 'Announcement deleted.');
        redirect('posts');
    }

    public function removesubscriber($id = 0)
    {
        $this->authorize('posts');
        $this->requirePost();
        DB::run('DELETE FROM tbl_subscribers WHERE subscriber_id = ?', [(int) $id]);
        Audit::log('subscriber_removed', 'subscriber', (int) $id);
        redirect('posts#subscribers');
    }
}
