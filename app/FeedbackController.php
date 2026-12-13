<?php
/**
 * Feedback sent from the public Testimonials page. Nothing is public until the
 * Administrator publishes it; published feedback shows on the home and Testimonials pages.
 */
class FeedbackController extends Controller
{
    const STATUSES = ['pending' => 'Waiting for review', 'published' => 'Published', 'hidden' => 'Not published'];

    public function index()
    {
        $this->authorize('feedback');
        $status = array_key_exists(input('status'), self::STATUSES) ? input('status') : 'pending';
        $this->view('feedback/index', [
            'title' => 'Patient Feedback', 'status' => $status,
            'counts' => array_column(DB::all('SELECT status, COUNT(*) AS n FROM tbl_feedback GROUP BY status'), 'n', 'status'),
            'rows' => DB::all(
                'SELECT f.*, s.service_name FROM tbl_feedback f LEFT JOIN tbl_services s ON s.service_id = f.service_id
                 WHERE f.status = ? ORDER BY f.feedback_id DESC LIMIT 300',
                [$status]
            ),
        ]);
    }

    public function publish($id = 0)
    {
        $this->setStatus((int) $id, 'published');
    }

    public function hide($id = 0)
    {
        $this->setStatus((int) $id, 'hidden');
    }

    public function delete($id = 0)
    {
        $this->authorize('feedback');
        $this->requirePost();
        $f = DB::one('SELECT * FROM tbl_feedback WHERE feedback_id = ?', [(int) $id]) ?: $this->notFound();
        DB::run('DELETE FROM tbl_feedback WHERE feedback_id = ?', [$f['feedback_id']]);
        Audit::log('feedback_deleted', 'feedback', (int) $f['feedback_id'], $f['full_name']);
        flash('success', 'Feedback deleted.');
        redirect('feedback?status=' . $f['status']);
    }

    private function setStatus(int $id, string $status): void
    {
        $this->authorize('feedback');
        $this->requirePost();
        $f = DB::one('SELECT * FROM tbl_feedback WHERE feedback_id = ?', [$id]) ?: $this->notFound();
        DB::update('tbl_feedback', ['status' => $status, 'reviewed_at' => date('Y-m-d H:i:s')], 'feedback_id = ?', [$id]);
        Audit::log('feedback_' . $status, 'feedback', $id, $f['full_name']);
        flash('success', $status === 'published' ? 'Published: it now shows on the website.' : 'Hidden from the website.');
        redirect('feedback?status=' . $f['status']);
    }
}
