<?php
/**
 * Company (tbl_company) and its sites (tbl_sites). The clinic runs one site today.
 */
class CompanyController extends Controller
{
    public function index()
    {
        $this->authorize('company');
        $this->view('company/index', [
            'title' => 'Company & Sites',
            'companies' => DB::all('SELECT * FROM tbl_company ORDER BY comp_id'),
            'sites' => DB::all(
                "SELECT s.*, c.comp_name, (SELECT COUNT(*) FROM tbl_users u WHERE u.site_id = s.site_id AND u.status <> 'deleted') AS users
                 FROM tbl_sites s JOIN tbl_company c ON c.comp_id = s.comp_id ORDER BY s.site_id"
            ),
            'editSite' => input('site') ? DB::one('SELECT * FROM tbl_sites WHERE site_id = ?', [(int) input('site')]) : null,
        ]);
    }

    public function company($id = 0)
    {
        $this->authorize('company');
        $this->requirePost();
        $name = strtoupper(input('comp_name'));
        if ($name === '') {
            $this->fail('company', ['Enter the company name.']);
        }
        if ($id) {
            DB::update('tbl_company', ['comp_name' => $name], 'comp_id = ?', [(int) $id]);
        } else {
            $id = DB::insert('tbl_company', ['comp_name' => $name]);
        }
        Audit::log('company_saved', 'company', (int) $id, $name);
        flash('success', 'Company saved.');
        redirect('company');
    }

    public function site($id = 0)
    {
        $this->authorize('company');
        $this->requirePost();
        $d = [
            'comp_id' => (int) input('comp_id'), 'site_name' => input('site_name'),
            'latitude' => input('latitude') !== '' ? (float) input('latitude') : null,
            'longitude' => input('longitude') !== '' ? (float) input('longitude') : null,
        ];
        if ($d['site_name'] === '' || !DB::value('SELECT 1 FROM tbl_company WHERE comp_id = ?', [$d['comp_id']])) {
            $this->fail('company', ['Enter the site name and choose its company.']);
        }
        if ($id) {
            DB::update('tbl_sites', $d, 'site_id = ?', [(int) $id]);
        } else {
            $id = DB::insert('tbl_sites', $d);
        }
        Audit::log('site_saved', 'site', (int) $id, $d['site_name']);
        flash('success', 'Site saved.');
        redirect('company');
    }
}
