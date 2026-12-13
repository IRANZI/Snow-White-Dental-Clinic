<?php
/**
 * Medicine categories (tbl_categories).
 */
class CategoriesController extends Controller
{
    public function index()
    {
        $this->authorize('categories');
        $this->view('medicines/lookup', [
            'title' => 'Medicine Categories', 'route' => 'categories', 'edit' => null,
            'columns' => ['category_name' => 'Category', 'description' => 'Description'],
            'rows' => DB::all(
                'SELECT c.*, c.category_id AS id, (SELECT COUNT(*) FROM tbl_medicines m WHERE m.category_id = c.category_id) AS used
                 FROM tbl_categories c ORDER BY c.category_name'
            ),
        ]);
    }

    public function edit($id = 0)
    {
        $this->authorize('categories');
        $row = DB::one('SELECT *, category_id AS id FROM tbl_categories WHERE category_id = ?', [(int) $id]) ?: $this->notFound();
        $this->view('medicines/lookup', [
            'title' => 'Medicine Categories', 'route' => 'categories', 'edit' => $row,
            'columns' => ['category_name' => 'Category', 'description' => 'Description'],
            'rows' => DB::all('SELECT c.*, c.category_id AS id, (SELECT COUNT(*) FROM tbl_medicines m WHERE m.category_id = c.category_id) AS used FROM tbl_categories c ORDER BY c.category_name'),
        ]);
    }

    public function save($id = 0)
    {
        $this->authorize('categories');
        $this->requirePost();
        $name = input('category_name');
        if ($name === '') {
            $this->fail('categories', ['The category name is required.']);
        }
        if (DB::value('SELECT 1 FROM tbl_categories WHERE category_name = ? AND category_id <> ?', [$name, (int) $id])) {
            $this->fail('categories', ['This category already exists.']);
        }
        $data = ['category_name' => $name, 'description' => input('description')];
        if ($id) {
            DB::update('tbl_categories', $data, 'category_id = ?', [(int) $id]);
        } else {
            $id = DB::insert('tbl_categories', $data);
        }
        Audit::log('category_saved', 'category', (int) $id, $name);
        flash('success', 'Category saved.');
        redirect('categories');
    }

    public function delete($id = 0)
    {
        $this->authorize('categories');
        $this->requirePost();
        if (DB::value('SELECT COUNT(*) FROM tbl_medicines WHERE category_id = ?', [(int) $id])) {
            $this->fail('categories', ['This category is used by medicines and cannot be deleted.']);
        }
        DB::run('DELETE FROM tbl_categories WHERE category_id = ?', [(int) $id]);
        Audit::log('category_deleted', 'category', (int) $id);
        flash('success', 'Category deleted.');
        redirect('categories');
    }
}
