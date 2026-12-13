<?php
/**
 * In-app notifications (the bell). Every signed-in user sees only their own.
 */
class NotificationsController extends Controller
{
    public function index()
    {
        $user = $this->requireLogin();
        $this->view('notifications/index', [
            'title' => 'Notifications',
            'rows' => DB::all('SELECT * FROM tbl_notifications WHERE user_id = ? ORDER BY notification_id DESC LIMIT 200', [$user['user_id']]),
        ]);
    }

    /** Mark as read and follow the link */
    public function open($id = 0)
    {
        $user = $this->requireLogin();
        $n = DB::one('SELECT * FROM tbl_notifications WHERE notification_id = ? AND user_id = ?', [(int) $id, $user['user_id']]) ?: $this->notFound();
        DB::run('UPDATE tbl_notifications SET is_read = 1 WHERE notification_id = ?', [$n['notification_id']]);
        redirect($n['link'] ?: 'notifications');
    }

    public function readall()
    {
        $user = $this->requireLogin();
        $this->requirePost();
        DB::run('UPDATE tbl_notifications SET is_read = 1 WHERE user_id = ?', [$user['user_id']]);
        redirect('notifications');
    }
}
