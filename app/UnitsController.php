<?php
/**
 * Medicine units (tbl_units): tablet, capsule, bottle, ml...
 */
class UnitsController extends Controller
{
    private function rows(): array
    {
        return DB::all('SELECT u.*, u.unit_id AS id, (SELECT COUNT(*) FROM tbl_medicines m WHERE m.unit_id = u.unit_id) AS used FROM tbl_units u ORDER BY u.unit_name');
    }

    public function index()
    {
        $this->authorize('units');
        $this->view('medicines/lookup', [
            'title' => 'Medicine Units', 'route' => 'units', 'edit' => null,
            'columns' => ['unit_name' => 'Unit', 'unit_abbr' => 'Abbreviation'], 'rows' => $this->rows(),
        ]);
    }

    public function edit($id = 0)
    {
        $this->authorize('units');
        $row = DB::one('SELECT *, unit_id AS id FROM tbl_units WHERE unit_id = ?', [(int) $id]) ?: $this->notFound();
        $this->view('medicines/lookup', [
            'title' => 'Medicine Units', 'route' => 'units', 'edit' => $row,
            'columns' => ['unit_name' => 'Unit', 'unit_abbr' => 'Abbreviation'], 'rows' => $this->rows(),
        ]);
    }

    public function save($id = 0)
    {
        $this->authorize('units');
        $this->requirePost();
        $name = input('unit_name');
        if ($name === '') {
            $this->fail('units', ['The unit name is required.']);
        }
        if (DB::value('SELECT 1 FROM tbl_units WHERE unit_name = ? AND unit_id <> ?', [$name, (int) $id])) {
            $this->fail('units', ['This unit already exists.']);
        }
        $data = ['unit_name' => $name, 'unit_abbr' => input('unit_abbr')];
        if ($id) {
            DB::update('tbl_units', $data, 'unit_id = ?', [(int) $id]);
        } else {
            $id = DB::insert('tbl_units', $data);
        }
        Audit::log('unit_saved', 'unit', (int) $id, $name);
        flash('success', 'Unit saved.');
        redirect('units');
    }

    public function delete($id = 0)
    {
        $this->authorize('units');
        $this->requirePost();
        if (DB::value('SELECT COUNT(*) FROM tbl_medicines WHERE unit_id = ?', [(int) $id])) {
            $this->fail('units', ['This unit is used by medicines and cannot be deleted.']);
        }
        DB::run('DELETE FROM tbl_units WHERE unit_id = ?', [(int) $id]);
        Audit::log('unit_deleted', 'unit', (int) $id);
        flash('success', 'Unit deleted.');
        redirect('units');
    }
}
