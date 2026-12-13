<?php
/**
 * Every stock change goes through here, so tbl_medicines.stock_qty always equals
 * (all tbl_stock_in) - (all tbl_stock_out). Quantities only: no prices.
 */
class Stock
{
    const IN_SOURCES = ['purchase' => 'Purchase / delivery', 'opening' => 'Opening stock', 'adjustment' => 'Count correction (+)', 'return' => 'Returned by patient'];
    const OUT_REASONS = ['dispensed' => 'Given to patient', 'expired' => 'Expired', 'damaged' => 'Damaged / broken', 'lost' => 'Lost / missing',
                         'returned' => 'Returned to supplier', 'adjustment' => 'Count correction (-)'];

    /** Add stock. Call inside or outside a transaction. Returns the tbl_stock_in id. */
    public static function receive(int $medicineId, float $qty, string $source = 'purchase', array $extra = []): int
    {
        if ($qty <= 0) {
            throw new RuntimeException('The quantity must be more than zero.');
        }
        $id = DB::insert('tbl_stock_in', [
            'medicine_id' => $medicineId, 'quantity' => $qty, 'source' => $source,
            'purchase_id' => $extra['purchase_id'] ?? null, 'batch_no' => ($extra['batch_no'] ?? '') ?: null,
            'expiry_date' => ($extra['expiry_date'] ?? '') ?: null, 'note' => ($extra['note'] ?? '') ?: null,
            'received_by' => Auth::id(), 'received_at' => $extra['at'] ?? date('Y-m-d H:i:s'),
        ]);
        DB::run('UPDATE tbl_medicines SET stock_qty = stock_qty + ? WHERE medicine_id = ?', [$qty, $medicineId]);
        Audit::log('stock_in', 'medicine', $medicineId, "+$qty ($source" . (!empty($extra['purchase_id']) ? ', purchase #' . $extra['purchase_id'] : '') . ')');
        return $id;
    }

    /** Remove stock; refuses to go below zero. Returns the tbl_stock_out id. */
    public static function issue(int $medicineId, float $qty, string $reason, array $extra = []): int
    {
        if ($qty <= 0) {
            throw new RuntimeException('The quantity must be more than zero.');
        }
        if (!isset(self::OUT_REASONS[$reason])) {
            throw new RuntimeException('Choose why the stock goes out.');
        }
        // lock the medicine row so two people cannot take the last units at the same time
        $m = DB::one('SELECT medicine_name, stock_qty FROM tbl_medicines WHERE medicine_id = ? FOR UPDATE', [$medicineId]);
        if (!$m) {
            throw new RuntimeException('Medicine not found.');
        }
        if ($qty > (float) $m['stock_qty']) {
            throw new RuntimeException('Only ' . self::qty($m['stock_qty']) . " of {$m['medicine_name']} left in stock.");
        }
        $id = DB::insert('tbl_stock_out', [
            'medicine_id' => $medicineId, 'quantity' => $qty, 'reason' => $reason,
            'assignment_id' => $extra['assignment_id'] ?? null, 'batch_no' => ($extra['batch_no'] ?? '') ?: null,
            'note' => ($extra['note'] ?? '') ?: null, 'recorded_by' => Auth::id(), 'recorded_at' => date('Y-m-d H:i:s'),
        ]);
        DB::run('UPDATE tbl_medicines SET stock_qty = stock_qty - ? WHERE medicine_id = ?', [$qty, $medicineId]);
        Audit::log('stock_out', 'medicine', $medicineId, "-$qty ($reason)" . (!empty($extra['note']) ? ': ' . $extra['note'] : ''));
        return $id;
    }

    /** All movements of one medicine, oldest first, with running balance */
    public static function card(int $medicineId, string $from, string $to): array
    {
        $opening = (float) DB::value(
            'SELECT COALESCE((SELECT SUM(quantity) FROM tbl_stock_in WHERE medicine_id = ? AND received_at < ?), 0)
                  - COALESCE((SELECT SUM(quantity) FROM tbl_stock_out WHERE medicine_id = ? AND recorded_at < ?), 0)',
            [$medicineId, $from, $medicineId, $from]
        );
        $rows = DB::all(
            "SELECT * FROM (
               SELECT si.received_at AS at, 'in' AS dir, si.quantity, si.source AS kind, si.batch_no, si.expiry_date,
                      CONCAT_WS(' · ', sp.supplier_name, NULLIF(pu.reference, ''), si.note) AS detail, u.user_names AS by_user, si.stock_in_id AS id
               FROM tbl_stock_in si JOIN tbl_users u ON u.user_id = si.received_by
               LEFT JOIN tbl_purchases pu ON pu.purchase_id = si.purchase_id LEFT JOIN tbl_suppliers sp ON sp.supplier_id = pu.supplier_id
               WHERE si.medicine_id = ? AND si.received_at BETWEEN ? AND ?
               UNION ALL
               SELECT so.recorded_at, 'out', so.quantity, so.reason, so.batch_no, NULL,
                      CONCAT_WS(' · ', CONCAT(pt.user_names, ' (', p.patient_no, ')'), so.note), u.user_names, so.stock_out_id
               FROM tbl_stock_out so JOIN tbl_users u ON u.user_id = so.recorded_by
               LEFT JOIN tbl_assignment a ON a.assignment_id = so.assignment_id
               LEFT JOIN tbl_patients p ON p.patient_id = a.patient_id LEFT JOIN tbl_users pt ON pt.user_id = p.user_id
               WHERE so.medicine_id = ? AND so.recorded_at BETWEEN ? AND ?
             ) x ORDER BY at, dir, id",
            [$medicineId, $from, $to, $medicineId, $from, $to]
        );
        $balance = $opening;
        foreach ($rows as &$r) {
            $balance += $r['dir'] === 'in' ? (float) $r['quantity'] : -(float) $r['quantity'];
            $r['balance'] = $balance;
            $r['label'] = $r['dir'] === 'in' ? (self::IN_SOURCES[$r['kind']] ?? $r['kind']) : (self::OUT_REASONS[$r['kind']] ?? $r['kind']);
        }
        unset($r);
        return [$opening, $rows, $balance];
    }

    /** 12.50 -> "12.5", 10.00 -> "10" */
    public static function qty($n): string
    {
        return rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.') ?: '0';
    }
}
