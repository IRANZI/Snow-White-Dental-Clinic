<?php
/**
 * Audit log: read-only, filterable. Nothing in the application edits or deletes it.
 */
class AuditController extends Controller
{
    public function index()
    {
        $this->authorize('audit');
        $where = ['1 = 1'];
        $params = [];
        foreach (['action' => 'l.action = ?', 'resource' => 'l.resource_type = ?', 'user' => 'l.user_id = ?'] as $k => $sql) {
            if (input($k) !== '') {
                $where[] = $sql;
                $params[] = input($k);
            }
        }
        $from = input('from') ?: date('Y-m-d', strtotime('-7 days'));
        $to = input('to') ?: date('Y-m-d');
        $where[] = 'l.created_at BETWEEN ? AND ?';
        array_push($params, $from, $to . ' 23:59:59');
        if ($q = input('q')) {
            $where[] = 'l.details LIKE ?';
            $params[] = "%$q%";
        }
        $rows = DB::all(
            'SELECT l.*, u.user_names FROM tbl_audit_logs l LEFT JOIN tbl_users u ON u.user_id = l.user_id
             WHERE ' . implode(' AND ', $where) . ' ORDER BY l.log_id DESC LIMIT 1000',
            $params
        );
        $this->view('audit/index', [
            'title' => 'Audit Log', 'rows' => $rows, 'from' => $from, 'to' => $to,
            'actions' => array_column(DB::all('SELECT DISTINCT action FROM tbl_audit_logs ORDER BY action'), 'action'),
            'resources' => array_column(DB::all('SELECT DISTINCT resource_type FROM tbl_audit_logs WHERE resource_type IS NOT NULL ORDER BY resource_type'), 'resource_type'),
            'users' => DB::all("SELECT user_id, user_names FROM tbl_users WHERE role_id <> ? ORDER BY user_names", [Auth::PATIENT]),
        ]);
    }
}
