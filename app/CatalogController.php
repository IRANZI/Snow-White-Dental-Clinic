<?php
/**
 * Services management: add, edit, deactivate, reorder, photo, description, duration. No prices.
 * (Named "catalog" so its address does not clash with the public /services page.)
 */
class CatalogController extends Controller
{
    public function index()
    {
        $this->authorize('catalog');
        $this->view('catalog/index', [
            'title' => 'Services',
            'rows' => DB::all(
                'SELECT s.*, (SELECT COUNT(*) FROM tbl_dentist_services ds WHERE ds.service_id = s.service_id) AS dentists,
                        (SELECT COUNT(*) FROM tbl_service_cases c WHERE c.service_id = s.service_id) AS cases
                 FROM tbl_services s ORDER BY s.display_order, s.service_id'
            ),
        ]);
    }

    public function create()
    {
        $this->authorize('catalog');
        $this->form(null);
    }

    public function edit($id = 0)
    {
        $this->authorize('catalog');
        $this->form(DB::one('SELECT * FROM tbl_services WHERE service_id = ?', [(int) $id]) ?: $this->notFound());
    }

    private function form(?array $s)
    {
        if (is_post()) {
            csrf_check();
            $back = $s ? 'catalog/edit/' . $s['service_id'] : 'catalog/create';
            $d = [
                'service_name' => input('service_name'), 'category' => input('category') ?: input('service_name'),
                'description' => input('description'), 'duration_min' => (int) input('duration_min'),
                'is_pediatric' => input('is_pediatric') ? 1 : 0, 'is_active' => input('is_active', '1') ? 1 : 0,
            ];
            $errors = [];
            if ($d['service_name'] === '') $errors[] = 'The service name is required.';
            if ($d['duration_min'] < 5 || $d['duration_min'] > 480) $errors[] = 'The duration must be between 5 and 480 minutes.';
            try {
                if ($img = Upload::image('image', 'services')) {
                    $d['image'] = $img;
                }
            } catch (RuntimeException $e) {
                $errors[] = $e->getMessage();
            }
            if ($errors) {
                $this->fail($back, $errors);
            }
            if ($s) {
                DB::update('tbl_services', $d, 'service_id = ?', [$s['service_id']]);
                $id = (int) $s['service_id'];
            } else {
                $d['display_order'] = (int) DB::value('SELECT COALESCE(MAX(display_order), 0) + 1 FROM tbl_services');
                $id = DB::insert('tbl_services', $d);
            }
            Audit::log($s ? 'service_updated' : 'service_created', 'service', $id, $d['service_name']);
            flash('success', 'Service saved.');
            redirect('catalog');
        }
        $this->view('catalog/form', ['title' => $s ? 'Edit service' : 'New service', 's' => $s]);
    }

    /** Move a service up or down; display_order is renumbered 1..n */
    public function move($id = 0, $dir = 'up')
    {
        $this->authorize('catalog');
        $this->requirePost();
        $ids = array_map('intval', array_column(DB::all('SELECT service_id FROM tbl_services ORDER BY display_order, service_id'), 'service_id'));
        $i = array_search((int) $id, $ids, true);
        $j = $dir === 'up' ? $i - 1 : $i + 1;
        if ($i !== false && isset($ids[$j])) {
            [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
            foreach ($ids as $pos => $sid) {
                DB::update('tbl_services', ['display_order' => $pos + 1], 'service_id = ?', [$sid]);
            }
            Audit::log('service_reordered', 'service', (int) $id, $dir);
        }
        redirect('catalog');
    }

    public function toggle($id = 0)
    {
        $this->authorize('catalog');
        $this->requirePost();
        DB::run('UPDATE tbl_services SET is_active = 1 - is_active WHERE service_id = ?', [(int) $id]);
        Audit::log('service_toggled', 'service', (int) $id);
        redirect('catalog');
    }

    /**
     * Cases the clinic treated for one service (before / after photos and a short story).
     * Active ones show on the service page and next to the booking form when that service is chosen.
     */
    public function cases($id = 0)
    {
        $this->authorize('catalog');
        $s = DB::one('SELECT * FROM tbl_services WHERE service_id = ?', [(int) $id]) ?: $this->notFound();
        if (is_post()) {
            csrf_check();
            $back = 'catalog/cases/' . $s['service_id'];
            $d = [
                'service_id' => $s['service_id'], 'title' => input('title'), 'description' => input('description'),
                'photo_consent' => input('photo_consent') === '1' ? 1 : 0, 'created_at' => date('Y-m-d H:i:s'),
            ];
            $errors = [];
            if ($d['title'] === '') $errors[] = 'The case title is required.';
            $hasPhotos = false;
            foreach (['before_image', 'after_image'] as $field) {
                $hasPhotos = $hasPhotos || (isset($_FILES[$field]) && ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE);
            }
            if ($hasPhotos && !$d['photo_consent']) {
                $errors[] = 'Confirm the patient has consented to share these photos before uploading them.';
            }
            if ($errors) {
                $this->fail($back, $errors);
            }
            $savedImages = [];
            try {
                foreach (['before_image', 'after_image'] as $field) {
                    if ($img = Upload::image($field, 'cases')) {
                        $d[$field] = $img;
                        $savedImages[] = $img;
                    }
                }
            } catch (RuntimeException $e) {
                foreach ($savedImages as $img) {
                    if (is_file(ROOT . '/' . $img)) unlink(ROOT . '/' . $img);
                }
                $errors[] = $e->getMessage();
            }
            if ($errors) {
                $this->fail($back, $errors);
            }
            $caseId = DB::insert('tbl_service_cases', $d);
            Audit::log('case_created', 'service_case', $caseId, $s['service_name'] . ': ' . $d['title']);
            flash('success', 'Case added. It now shows on the ' . $s['service_name'] . ' page and booking form.');
            redirect($back);
        }
        $this->view('catalog/cases', [
            'title' => 'Cases: ' . $s['service_name'], 's' => $s,
            'rows' => DB::all('SELECT * FROM tbl_service_cases WHERE service_id = ? ORDER BY case_id DESC', [$s['service_id']]),
        ]);
    }

    public function editcase($id = 0)
    {
        $this->authorize('catalog');
        $this->requirePost();
        $c = DB::one('SELECT * FROM tbl_service_cases WHERE case_id = ?', [(int) $id]) ?: $this->notFound();
        $back = 'catalog/cases/' . $c['service_id'];
        $data = [
            'title' => input('title'),
            'description' => input('description'),
            'photo_consent' => input('photo_consent') === '1' ? 1 : 0,
        ];
        $errors = [];
        if ($data['title'] === '') $errors[] = 'The case title is required.';
        $hasNewPhotos = false;
        foreach (['before_image', 'after_image'] as $field) {
            $hasNewPhotos = $hasNewPhotos || (isset($_FILES[$field]) && ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE);
        }
        if ($hasNewPhotos && !$data['photo_consent']) {
            $errors[] = 'Confirm the patient has consented to share these photos before uploading them.';
        }
        if ($errors) {
            $this->fail($back, $errors);
        }

        $savedImages = [];
        $oldImages = [];
        try {
            foreach (['before_image', 'after_image'] as $field) {
                if ($img = Upload::image($field, 'cases')) {
                    $data[$field] = $img;
                    $savedImages[] = $img;
                    if ($c[$field]) $oldImages[] = $c[$field];
                } elseif (input('remove_' . $field) === '1') {
                    $data[$field] = null;
                    if ($c[$field]) $oldImages[] = $c[$field];
                }
            }
        } catch (RuntimeException $e) {
            foreach ($savedImages as $img) {
                if (is_file(ROOT . '/' . $img)) unlink(ROOT . '/' . $img);
            }
            $this->fail($back, [$e->getMessage()]);
        }

        DB::update('tbl_service_cases', $data, 'case_id = ?', [$c['case_id']]);
        foreach ($oldImages as $img) {
            if (strpos($img, 'uploads/cases/') === 0 && is_file(ROOT . '/' . $img)) {
                unlink(ROOT . '/' . $img);
            }
        }
        Audit::log('case_updated', 'service_case', (int) $c['case_id'], $data['title']);
        flash('success', 'Case updated.');
        redirect($back);
    }

    public function togglecase($id = 0)
    {
        $this->authorize('catalog');
        $this->requirePost();
        $c = DB::one('SELECT * FROM tbl_service_cases WHERE case_id = ?', [(int) $id]) ?: $this->notFound();
        DB::run('UPDATE tbl_service_cases SET is_active = 1 - is_active WHERE case_id = ?', [$c['case_id']]);
        Audit::log('case_toggled', 'service_case', (int) $c['case_id']);
        redirect('catalog/cases/' . $c['service_id']);
    }

    public function removecase($id = 0)
    {
        $this->authorize('catalog');
        $this->requirePost();
        $c = DB::one('SELECT * FROM tbl_service_cases WHERE case_id = ?', [(int) $id]) ?: $this->notFound();
        DB::run('DELETE FROM tbl_service_cases WHERE case_id = ?', [$c['case_id']]);
        foreach (['before_image', 'after_image'] as $f) {
            if ($c[$f] && strpos($c[$f], 'uploads/cases/') === 0 && is_file(ROOT . '/' . $c[$f])) {
                unlink(ROOT . '/' . $c[$f]);
            }
        }
        Audit::log('case_deleted', 'service_case', (int) $c['case_id'], $c['title']);
        flash('success', 'Case deleted.');
        redirect('catalog/cases/' . $c['service_id']);
    }
}
