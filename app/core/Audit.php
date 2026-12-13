<?php
/**
 * Audit log writer. Rows are only ever inserted: no screen edits or deletes them.
 */
class Audit
{
    public static function log(string $action, ?string $type = null, ?int $id = null, ?string $details = null, ?int $userId = null): void
    {
        DB::insert('tbl_audit_logs', [
            'user_id'       => $userId ?? Auth::id(),
            'action'        => $action,
            'resource_type' => $type,
            'resource_id'   => $id,
            'details'       => $details,
            'ip_address'    => $_SERVER['REMOTE_ADDR'] ?? 'cli',
            'user_agent'    => substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
            'created_at'    => date('Y-m-d H:i:s'),
        ]);
    }
}
