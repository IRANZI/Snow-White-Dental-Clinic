<?php
/**
 * Partners and insurances listed in the website footer. The Administrator enables or
 * disables each one; only enabled ones are shown to the public.
 */
class PartnersController extends Controller
{
    public function index()
    {
        $this->authorize('partners');
        $this->view('partners/index', [
            'title' => 'Partners & Insurances', 'p' => null,
            'rows' => DB::all('SELECT * FROM tbl_partners ORDER BY display_order, partner_id'),
        ]);
    }

    public function create()
    {
        $this->authorize('partners');
        $this->save(null);
    }

    public function edit($id = 0)
    {
        $this->authorize('partners');
        $p = DB::one('SELECT * FROM tbl_partners WHERE partner_id = ?', [(int) $id]) ?: $this->notFound();
        if (!is_post()) {
            $this->view('partners/index', [
                'title' => 'Edit partner', 'p' => $p,
                'rows' => DB::all('SELECT * FROM tbl_partners ORDER BY display_order, partner_id'),
            ]);
        }
        $this->save($p);
    }

    private function save(?array $p): void
    {
        $this->requirePost();
        $back = $p ? 'partners/edit/' . $p['partner_id'] : 'partners';
        $d = [
            'partner_name' => input('partner_name'), 'partner_type' => input('partner_type') ?: 'Insurance',
            'website' => input('website'), 'is_active' => input('is_active', '1') ? 1 : 0,
        ];
        $errors = [];
        if ($d['partner_name'] === '') $errors[] = 'The name is required.';
        if ($d['website'] !== '' && !preg_match('#^https?://#i', $d['website'])) $errors[] = 'The website must start with https://';
        try {
            if ($logo = Upload::image('logo', 'partners')) {
                $d['logo'] = $logo;
            }
        } catch (RuntimeException $e) {
            $errors[] = $e->getMessage();
        }
        if ($errors) {
            $this->fail($back, $errors);
        }
        if ($p) {
            DB::update('tbl_partners', $d, 'partner_id = ?', [$p['partner_id']]);
            $id = (int) $p['partner_id'];
        } else {
            $d['display_order'] = (int) DB::value('SELECT COALESCE(MAX(display_order), 0) + 1 FROM tbl_partners');
            $id = DB::insert('tbl_partners', $d);
        }
        Audit::log($p ? 'partner_updated' : 'partner_created', 'partner', $id, $d['partner_name']);
        flash('success', 'Partner saved.');
        redirect('partners');
    }

    /** Enable / disable on the public website */
    public function toggle($id = 0)
    {
        $this->authorize('partners');
        $this->requirePost();
        DB::run('UPDATE tbl_partners SET is_active = 1 - is_active WHERE partner_id = ?', [(int) $id]);
        Audit::log('partner_toggled', 'partner', (int) $id);
        redirect('partners');
    }

    public function move($id = 0, $dir = 'up')
    {
        $this->authorize('partners');
        $this->requirePost();
        $ids = array_map('intval', array_column(DB::all('SELECT partner_id FROM tbl_partners ORDER BY display_order, partner_id'), 'partner_id'));
        $i = array_search((int) $id, $ids, true);
        $j = $dir === 'up' ? $i - 1 : $i + 1;
        if ($i !== false && isset($ids[$j])) {
            [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
            foreach ($ids as $pos => $pid) {
                DB::update('tbl_partners', ['display_order' => $pos + 1], 'partner_id = ?', [$pid]);
            }
        }
        redirect('partners');
    }

    public function delete($id = 0)
    {
        $this->authorize('partners');
        $this->requirePost();
        $p = DB::one('SELECT * FROM tbl_partners WHERE partner_id = ?', [(int) $id]) ?: $this->notFound();
        DB::run('DELETE FROM tbl_partners WHERE partner_id = ?', [$p['partner_id']]);
        if ($p['logo'] && strpos($p['logo'], 'uploads/partners/') === 0 && is_file(ROOT . '/' . $p['logo'])) {
            unlink(ROOT . '/' . $p['logo']);
        }
        Audit::log('partner_deleted', 'partner', (int) $p['partner_id'], $p['partner_name']);
        flash('success', 'Partner deleted.');
        redirect('partners');
    }
}
