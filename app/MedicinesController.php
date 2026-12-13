<?php
/**
 * Medicine register: name, category, unit, strength, stock and reorder level. No prices.
 */
class MedicinesController extends Controller
{
    public function index()
    {
        $this->authorize('medicines');
        $where = ['1 = 1'];
        $params = [];
        if ($q = input('q')) {
            $where[] = 'm.medicine_name LIKE ?';
            $params[] = "%$q%";
        }
        if ($c = (int) input('category')) {
            $where[] = 'm.category_id = ?';
            $params[] = $c;
        }
        if (input('low')) {
            $where[] = 'm.is_active = 1 AND m.stock_qty <= m.reorder_level';
        }
        $this->view('medicines/index', [
            'title' => 'Medicines',
            'rows' => DB::all(
                'SELECT m.*, c.category_name, u.unit_name, u.unit_abbr FROM tbl_medicines m
                 JOIN tbl_categories c ON c.category_id = m.category_id JOIN tbl_units u ON u.unit_id = m.unit_id
                 WHERE ' . implode(' AND ', $where) . ' ORDER BY m.is_active DESC, m.medicine_name',
                $params
            ),
            'categories' => DB::all('SELECT * FROM tbl_categories ORDER BY category_name'),
        ]);
    }

    public function create()
    {
        $this->form(null);
    }

    public function edit($id = 0)
    {
        $this->authorize('medicines');
        $m = DB::one('SELECT * FROM tbl_medicines WHERE medicine_id = ?', [(int) $id]) ?: $this->notFound();
        $this->form($m);
    }

    private function form(?array $m)
    {
        $this->authorize('medicines');
        if (is_post()) {
            csrf_check();
            $d = [
                'medicine_name' => input('medicine_name'), 'category_id' => (int) input('category_id'), 'unit_id' => (int) input('unit_id'),
                'strength' => input('strength'), 'description' => input('description'),
                'reorder_level' => (float) input('reorder_level', 0), 'is_active' => input('is_active', '1') ? 1 : 0,
            ];
            $errors = [];
            if ($d['medicine_name'] === '') $errors[] = 'The medicine name is required.';
            if (!DB::value('SELECT 1 FROM tbl_categories WHERE category_id = ?', [$d['category_id']])) $errors[] = 'Choose a category.';
            if (!DB::value('SELECT 1 FROM tbl_units WHERE unit_id = ?', [$d['unit_id']])) $errors[] = 'Choose a unit.';
            if ($errors) {
                $this->fail($m ? 'medicines/edit/' . $m['medicine_id'] : 'medicines/create', $errors);
            }
            if ($m) {
                DB::update('tbl_medicines', $d, 'medicine_id = ?', [$m['medicine_id']]);
                $id = (int) $m['medicine_id'];
            } else {
                $d['stock_qty'] = 0;
                $d['created_at'] = date('Y-m-d H:i:s');
                $id = DB::transaction(function () use ($d) {
                    $id = DB::insert('tbl_medicines', $d);
                    if ((float) input('opening_stock') > 0) {
                        Stock::receive($id, (float) input('opening_stock'), 'opening', [
                            'note' => 'Opening stock', 'batch_no' => input('batch_no'), 'expiry_date' => input('expiry_date'),
                        ]);
                    }
                    return $id;
                });
            }
            Audit::log($m ? 'medicine_updated' : 'medicine_created', 'medicine', $id, $d['medicine_name']);
            flash('success', 'Medicine saved.');
            redirect('medicines');
        }
        $this->view('medicines/form', [
            'title' => $m ? 'Edit medicine' : 'Register medicine', 'm' => $m,
            'categories' => DB::all('SELECT * FROM tbl_categories ORDER BY category_name'),
            'units' => DB::all('SELECT * FROM tbl_units ORDER BY unit_name'),
            // last movements, in and out (stock is changed only from the Stock screens)
            'moves' => $m ? array_reverse(array_slice(Stock::card((int) $m['medicine_id'], '2000-01-01', date('Y-m-d 23:59:59'))[1], -10)) : [],
        ]);
    }
}
