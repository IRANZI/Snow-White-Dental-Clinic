<?php
/**
 * Messages and appointment requests sent by visitors through the public website.
 */
class EnquiriesController extends Controller
{
    public function index()
    {
        $this->authorize('enquiries');
        $this->view('enquiries/index', [
            'title' => 'Website Enquiries',
            'rows' => DB::all('SELECT * FROM tbl_enquiries ORDER BY is_read, enquiry_id DESC LIMIT 300'),
        ]);
    }

    public function read($id = 0)
    {
        $this->authorize('enquiries');
        $this->requirePost();
        DB::run('UPDATE tbl_enquiries SET is_read = 1 WHERE enquiry_id = ?', [(int) $id]);
        redirect('enquiries');
    }
}
