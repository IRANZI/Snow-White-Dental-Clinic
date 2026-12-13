<?php
/**
 * Stock management, quantities only (no prices):
 *  - Stock In: purchases / deliveries from suppliers (several medicines per delivery)
 *  - Stock Out: expired, damaged, lost, returned to supplier (giving to a patient is done from Medicine Assignment)
 *  - Stock count: enter what is on the shelf; differences are recorded as corrections
 *  - Stock card: every movement of one medicine with the running balance
 *  - Suppliers
 */
class StockController extends Controller
{
    private function medicines(): array
    {
        return DB::all(
            'SELECT m.*, un.unit_abbr, un.unit_name, c.category_name FROM tbl_medicines m
             JOIN tbl_units un ON un.unit_id = m.unit_id JOIN tbl_categories c ON c.category_id = m.category_id
             WHERE m.is_active = 1 ORDER BY m.medicine_name'
        );
    }

    /** Overview: levels, alerts, latest movements */
    public function index()
    {
        $this->authorize('stock');
        $rows = $this->medicines();
        $this->view('stock/index', [
            'title' => 'Stock',
            'rows' => $rows,
            'out' => count(array_filter($rows, fn($m) => $m['stock_qty'] <= 0)),
            'low' => count(array_filter($rows, fn($m) => $m['stock_qty'] > 0 && $m['stock_qty'] <= $m['reorder_level'])),
            'expiring' => (int) DB::value('SELECT COUNT(*) FROM tbl_stock_in WHERE expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 60 DAY)'),
            'recent' => DB::all(
                "SELECT * FROM (
                   SELECT si.received_at AS at, 'in' AS dir, m.medicine_name, si.quantity, si.source AS kind, u.user_names, m.medicine_id
                   FROM tbl_stock_in si JOIN tbl_medicines m ON m.medicine_id = si.medicine_id JOIN tbl_users u ON u.user_id = si.received_by
                   UNION ALL
                   SELECT so.recorded_at, 'out', m.medicine_name, so.quantity, so.reason, u.user_names, m.medicine_id
                   FROM tbl_stock_out so JOIN tbl_medicines m ON m.medicine_id = so.medicine_id JOIN tbl_users u ON u.user_id = so.recorded_by
                 ) x ORDER BY at DESC LIMIT 15"
            ),
        ]);
    }

    /* ---------------- Stock In ---------------- */

    public function receive()
    {
        $this->authorize('stock/receive');
        if (is_post()) {
            csrf_check();
            $lines = $this->lines(['batch_no', 'expiry_date']);
            $supplier = (int) input('supplier_id') ?: null;
            $date = input('purchase_date') ?: date('Y-m-d');
            $errors = [];
            if (!$lines) $errors[] = 'Add at least one medicine with a quantity.';
            if ($supplier && !DB::value('SELECT 1 FROM tbl_suppliers WHERE supplier_id = ?', [$supplier])) $errors[] = 'Choose a supplier.';
            if ($date > date('Y-m-d')) $errors[] = 'The delivery date cannot be in the future.';
            foreach ($lines as $l) {
                if ($l['expiry_date'] && $l['expiry_date'] < date('Y-m-d')) $errors[] = 'An expiry date is already passed: check the batch before receiving it.';
            }
            if ($errors) {
                $this->fail('stock/receive', $errors);
            }
            $at = $date === date('Y-m-d') ? date('Y-m-d H:i:s') : $date . ' 12:00:00';
            $pid = DB::transaction(function () use ($lines, $supplier, $date, $at) {
                $pid = DB::insert('tbl_purchases', [
                    'supplier_id' => $supplier, 'reference' => input('reference'), 'purchase_date' => $date,
                    'note' => input('note'), 'received_by' => Auth::id(), 'created_at' => date('Y-m-d H:i:s'),
                ]);
                foreach ($lines as $l) {
                    Stock::receive($l['medicine_id'], $l['quantity'], 'purchase', $l + ['purchase_id' => $pid, 'at' => $at]);
                }
                return $pid;
            });
            flash('success', 'Delivery #' . $pid . ' received: ' . count($lines) . ' medicine line(s) added to stock.');
            redirect('stock/delivery/' . $pid);
        }
        $this->view('stock/receive', [
            'title' => 'Stock In',
            'medicines' => $this->medicines(),
            'suppliers' => DB::all('SELECT * FROM tbl_suppliers WHERE is_active = 1 ORDER BY supplier_name'),
            'chosen' => (int) input('medicine'),
            'deliveries' => DB::all(
                'SELECT pu.*, sp.supplier_name, u.user_names, COUNT(si.stock_in_id) AS line_count, SUM(si.quantity) AS units
                 FROM tbl_purchases pu LEFT JOIN tbl_suppliers sp ON sp.supplier_id = pu.supplier_id
                 JOIN tbl_users u ON u.user_id = pu.received_by LEFT JOIN tbl_stock_in si ON si.purchase_id = pu.purchase_id
                 GROUP BY pu.purchase_id ORDER BY pu.purchase_id DESC LIMIT 30'
            ),
        ]);
    }

    /** One delivery with its lines (printable delivery note) */
    public function delivery($id = 0)
    {
        $this->authorize('stock/receive');
        $p = DB::one(
            'SELECT pu.*, sp.supplier_name, sp.phone AS supplier_phone, u.user_names FROM tbl_purchases pu
             LEFT JOIN tbl_suppliers sp ON sp.supplier_id = pu.supplier_id JOIN tbl_users u ON u.user_id = pu.received_by WHERE pu.purchase_id = ?',
            [(int) $id]
        ) ?: $this->notFound();
        $lines = DB::all(
            'SELECT si.*, m.medicine_name, m.strength, un.unit_abbr FROM tbl_stock_in si JOIN tbl_medicines m ON m.medicine_id = si.medicine_id
             JOIN tbl_units un ON un.unit_id = m.unit_id WHERE si.purchase_id = ? ORDER BY si.stock_in_id',
            [$p['purchase_id']]
        );
        if (input('export') === 'pdf') {
            $pdf = new Pdf('Goods received note #' . $p['purchase_id'],
                'Supplier: ' . ($p['supplier_name'] ?: 'not recorded') . ($p['supplier_phone'] ? ' (' . $p['supplier_phone'] . ')' : '')
                . ' - Delivery note / order: ' . ($p['reference'] ?: '-') . ' - Date: ' . fmt_date($p['purchase_date'])
                . ($p['note'] ? "\nNote: " . $p['note'] : ''), 'P');
            $rows = [];
            foreach ($lines as $i => $l) {
                $rows[] = ['n' => $i + 1, 'medicine' => $l['medicine_name'] . ' ' . $l['strength'], 'qty' => Stock::qty($l['quantity']),
                    'unit' => $l['unit_abbr'], 'batch' => $l['batch_no'], 'expiry' => fmt_date($l['expiry_date'])];
            }
            $pdf->table(['n' => '#', 'medicine' => 'Medicine', 'qty' => 'Quantity', 'unit' => 'Unit', 'batch' => 'Batch', 'expiry' => 'Expiry'], $rows);
            $pdf->Ln(14);
            $pdf->SetFont('Helvetica', '', 9);
            $pdf->Cell(95, 6, Pdf::t('Received by: ' . $p['user_names'] . '   Signature: ____________'), 0, 0);
            $pdf->Cell(0, 6, Pdf::t('Delivered by: ____________________   Signature: ____________'), 0, 1);
            $pdf->send('delivery_' . $p['purchase_id']);
        }
        $this->view('stock/delivery', ['title' => 'Delivery #' . $p['purchase_id'], 'p' => $p, 'lines' => $lines]);
    }

    /* ---------------- Stock Out ---------------- */

    public function issue()
    {
        $this->authorize('stock/issue');
        $reasons = Stock::OUT_REASONS;
        unset($reasons['dispensed'], $reasons['adjustment']);     // those come from Medicine Assignment and Stock count
        if (is_post()) {
            csrf_check();
            $reason = input('reason');
            $lines = $this->lines(['batch_no']);
            $errors = [];
            if (!isset($reasons[$reason])) $errors[] = 'Choose why the stock goes out.';
            if (!$lines) $errors[] = 'Add at least one medicine with a quantity.';
            if ($reason !== 'expired' && input('note') === '') $errors[] = 'Write a short note (what happened).';
            if ($errors) {
                $this->fail('stock/issue', $errors);
            }
            try {
                DB::transaction(function () use ($lines, $reason) {
                    foreach ($lines as $l) {
                        Stock::issue($l['medicine_id'], $l['quantity'], $reason, $l + ['note' => input('note')]);
                    }
                });
            } catch (RuntimeException $e) {
                $this->fail('stock/issue', [$e->getMessage(), 'Nothing was taken out of stock.']);
            }
            flash('success', count($lines) . ' line(s) taken out of stock (' . strtolower($reasons[$reason]) . ').');
            redirect('stock/issue');
        }
        $this->view('stock/issue', [
            'title' => 'Stock Out', 'reasons' => $reasons,
            'medicines' => $this->medicines(), 'chosen' => (int) input('medicine'),
            'recent' => DB::all(
                "SELECT so.*, m.medicine_name, m.strength, un.unit_abbr, u.user_names,
                        CONCAT(pu.user_names, ' (', p.patient_no, ')') AS patient
                 FROM tbl_stock_out so JOIN tbl_medicines m ON m.medicine_id = so.medicine_id JOIN tbl_units un ON un.unit_id = m.unit_id
                 JOIN tbl_users u ON u.user_id = so.recorded_by
                 LEFT JOIN tbl_assignment a ON a.assignment_id = so.assignment_id
                 LEFT JOIN tbl_patients p ON p.patient_id = a.patient_id LEFT JOIN tbl_users pu ON pu.user_id = p.user_id
                 ORDER BY so.stock_out_id DESC LIMIT 40"
            ),
        ]);
    }

    /* ---------------- Stock count ---------------- */

    public function count()
    {
        $this->authorize('stock/count');
        $medicines = $this->medicines();
        if (is_post()) {
            csrf_check();
            $counted = (array) ($_POST['counted'] ?? []);
            $changes = [];
            foreach ($medicines as $m) {
                $raw = trim((string) ($counted[$m['medicine_id']] ?? ''));
                if ($raw === '') {
                    continue;     // not counted this time
                }
                if (!is_numeric($raw) || (float) $raw < 0) {
                    $this->fail('stock/count', ["The count for {$m['medicine_name']} is not a valid number."]);
                }
                $diff = round((float) $raw - (float) $m['stock_qty'], 2);
                if ($diff != 0) {
                    $changes[] = [$m, $diff];
                }
            }
            if ($changes && input('note') === '') {
                $this->fail('stock/count', ['Some counts differ from the system: write a note (who counted, why it differs).']);
            }
            DB::transaction(function () use ($changes) {
                foreach ($changes as [$m, $diff]) {
                    $note = 'Stock count: ' . input('note');
                    if ($diff > 0) {
                        Stock::receive((int) $m['medicine_id'], $diff, 'adjustment', ['note' => $note]);
                    } else {
                        Stock::issue((int) $m['medicine_id'], -$diff, 'adjustment', ['note' => $note]);
                    }
                }
            });
            Audit::log('stock_count', 'stock', null, count($changes) . ' correction(s)');
            flash('success', $changes ? count($changes) . ' medicine(s) corrected to the counted quantity.' : 'Count saved: everything matches the system.');
            redirect('stock/count');
        }
        if (input('export') === 'pdf') {
            // blank count sheet to fill in by hand on the shelves
            $pdf = new Pdf('Stock count sheet', "Counted by: ______________________   Date: ____ / ____ / ________   Checked by: ______________________", 'P');
            $rows = [];
            foreach ($medicines as $m) {
                $rows[] = ['medicine' => $m['medicine_name'] . ' ' . $m['strength'], 'category' => $m['category_name'], 'unit' => $m['unit_name'],
                    'system' => Stock::qty($m['stock_qty']), 'counted' => '', 'diff' => '', 'remark' => ''];
            }
            $pdf->table(['medicine' => 'Medicine', 'category' => 'Category', 'unit' => 'Unit', 'system' => 'System qty',
                'counted' => 'Counted                ', 'diff' => 'Difference', 'remark' => 'Remark                              '], $rows);
            $pdf->send('stock_count_sheet_' . date('Ymd'));
        }
        $this->view('stock/count', ['title' => 'Stock Count', 'medicines' => $medicines]);
    }

    /* ---------------- Stock card ---------------- */

    public function card($id = 0)
    {
        $this->authorize('stock/card');
        $medicines = $this->medicines();
        $id = (int) ($id ?: input('medicine'));
        $m = $id ? DB::one(
            'SELECT m.*, un.unit_name, un.unit_abbr, c.category_name FROM tbl_medicines m JOIN tbl_units un ON un.unit_id = m.unit_id
             JOIN tbl_categories c ON c.category_id = m.category_id WHERE m.medicine_id = ?',
            [$id]
        ) : null;
        $from = input('from') ?: date('Y-m-01', strtotime('-2 months'));
        $to = input('to') ?: date('Y-m-d');
        [$opening, $moves, $closing] = $m ? Stock::card($id, $from . ' 00:00:00', $to . ' 23:59:59') : [0, [], 0];
        $in = array_sum(array_map(fn($r) => $r['dir'] === 'in' ? (float) $r['quantity'] : 0, $moves));
        if ($m && input('export') === 'pdf') {
            $pdf = new Pdf('Stock card: ' . $m['medicine_name'] . ' ' . $m['strength'],
                $m['category_name'] . ' - unit: ' . $m['unit_name'] . ' - period ' . fmt_date($from) . ' to ' . fmt_date($to));
            $pdf->summary(['Opening balance' => Stock::qty($opening), 'Received (in)' => Stock::qty($in),
                'Issued (out)' => Stock::qty($in - ($closing - $opening)), 'Closing balance' => Stock::qty($closing)]);
            $rows = [['at' => fmt_date($from), 'label' => 'Opening balance', 'detail' => '', 'batch' => '', 'in' => '', 'out' => '', 'balance' => Stock::qty($opening), 'by' => '']];
            foreach ($moves as $r) {
                $rows[] = [
                    'at' => fmt_datetime($r['at']), 'label' => $r['label'], 'detail' => $r['detail'],
                    'batch' => trim($r['batch_no'] . ($r['expiry_date'] ? ' exp ' . fmt_date($r['expiry_date']) : '')),
                    'in' => $r['dir'] === 'in' ? Stock::qty($r['quantity']) : '', 'out' => $r['dir'] === 'out' ? Stock::qty($r['quantity']) : '',
                    'balance' => Stock::qty($r['balance']), 'by' => $r['by_user'],
                ];
            }
            $pdf->table(['at' => 'Date', 'label' => 'Movement', 'detail' => 'Detail', 'batch' => 'Batch', 'in' => 'In', 'out' => 'Out',
                'balance' => 'Balance', 'by' => 'By'], $rows);
            $pdf->send('stock_card_' . $m['medicine_name']);
        }
        $this->view('stock/card', [
            'title' => 'Stock Card', 'medicines' => $medicines, 'm' => $m, 'from' => $from, 'to' => $to,
            'opening' => $opening, 'moves' => $moves, 'closing' => $closing, 'in' => $in, 'out' => $in - ($closing - $opening),
        ]);
    }

    /* ---------------- Suppliers ---------------- */

    public function suppliers()
    {
        $this->authorize('stock/suppliers');
        if (is_post()) {
            csrf_check();
            $id = (int) input('supplier_id');
            $d = [
                'supplier_name' => input('supplier_name'), 'contact_person' => input('contact_person'), 'phone' => input('phone'),
                'email' => input('email'), 'address' => input('address'), 'is_active' => input('is_active', '1') ? 1 : 0,
            ];
            $errors = [];
            if ($d['supplier_name'] === '') $errors[] = 'The supplier name is required.';
            elseif (DB::value('SELECT 1 FROM tbl_suppliers WHERE supplier_name = ? AND supplier_id <> ?', [$d['supplier_name'], $id])) $errors[] = 'This supplier already exists.';
            if ($d['email'] !== '' && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'The email is not valid.';
            if ($errors) {
                $this->fail('stock/suppliers' . ($id ? '?edit=' . $id : ''), $errors);
            }
            if ($id) {
                DB::update('tbl_suppliers', $d, 'supplier_id = ?', [$id]);
            } else {
                $id = DB::insert('tbl_suppliers', $d);
            }
            Audit::log('supplier_saved', 'supplier', $id, $d['supplier_name']);
            flash('success', 'Supplier saved.');
            redirect('stock/suppliers');
        }
        $this->view('stock/suppliers', [
            'title' => 'Suppliers',
            'rows' => DB::all(
                'SELECT s.*, COUNT(p.purchase_id) AS deliveries, MAX(p.purchase_date) AS last_delivery FROM tbl_suppliers s
                 LEFT JOIN tbl_purchases p ON p.supplier_id = s.supplier_id GROUP BY s.supplier_id ORDER BY s.is_active DESC, s.supplier_name'
            ),
            'edit' => input('edit') ? DB::one('SELECT * FROM tbl_suppliers WHERE supplier_id = ?', [(int) input('edit')]) : null,
        ]);
    }

    /** Item rows posted as medicine_id[], quantity[], ...: keeps rows with a medicine and a quantity */
    private function lines(array $extra): array
    {
        $ids = (array) ($_POST['medicine_id'] ?? []);
        $lines = [];
        foreach ($ids as $i => $mid) {
            $qty = (float) ($_POST['quantity'][$i] ?? 0);
            if ((int) $mid && $qty > 0 && DB::value('SELECT 1 FROM tbl_medicines WHERE medicine_id = ?', [(int) $mid])) {
                $line = ['medicine_id' => (int) $mid, 'quantity' => $qty];
                foreach ($extra as $k) {
                    $line[$k] = trim((string) ($_POST[$k][$i] ?? ''));
                }
                $lines[] = $line;
            }
        }
        return $lines;
    }
}
