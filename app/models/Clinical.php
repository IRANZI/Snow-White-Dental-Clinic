<?php
/**
 * Clinical access rules: a dentist only sees patients allocated to them.
 */
class Clinical
{
    /** Staff row of the signed-in dentist, or null */
    public static function dentist(): ?array
    {
        $s = Auth::staff();
        return ($s && $s['is_dentist']) ? $s : null;
    }

    /** Has this patient ever been allocated to this dentist? */
    public static function isAssigned(int $staffId, int $patientId): bool
    {
        return (bool) DB::value(
            "SELECT 1 FROM tbl_appointments WHERE dentist_id = ? AND patient_id = ? AND status <> 'pending' LIMIT 1",
            [$staffId, $patientId]
        );
    }

    public static function patient(int $patientId): ?array
    {
        return DB::one(
            'SELECT p.*, u.user_names, u.user_email, u.user_phone, u.user_photo FROM tbl_patients p
             JOIN tbl_users u ON u.user_id = p.user_id WHERE p.patient_id = ?',
            [$patientId]
        );
    }

    /** Current versions of a patient's records, newest first */
    public static function records(int $patientId): array
    {
        return DB::all(
            "SELECT r.*, u.user_names AS dentist_name FROM tbl_dental_records r
             JOIN tbl_staff st ON st.staff_id = r.dentist_id JOIN tbl_users u ON u.user_id = st.user_id
             WHERE r.patient_id = ? AND r.is_current = 1 ORDER BY r.record_date DESC, r.record_id DESC",
            [$patientId]
        );
    }

    public static function documents(int $patientId): array
    {
        return DB::all('SELECT * FROM tbl_documents WHERE patient_id = ? ORDER BY created_at DESC', [$patientId]);
    }

    public static function medicines(int $patientId): array
    {
        return DB::all(
            "SELECT a.*, m.medicine_name, m.strength, un.unit_abbr, u.user_names AS given_by FROM tbl_assignment a
             JOIN tbl_medicines m ON m.medicine_id = a.medicine_id JOIN tbl_units un ON un.unit_id = m.unit_id
             JOIN tbl_users u ON u.user_id = a.assigned_by
             WHERE a.patient_id = ? ORDER BY a.assigned_at DESC",
            [$patientId]
        );
    }

    /** Save a record (new, or a correction that replaces $previous); returns the new id */
    public static function saveRecord(array $data, ?array $previous = null): int
    {
        return DB::transaction(function () use ($data, $previous) {
            if ($previous) {
                DB::update('tbl_dental_records', ['is_current' => 0], 'record_id = ?', [$previous['record_id']]);
                $data['version'] = (int) $previous['version'] + 1;
                $data['replaced_record_id'] = $previous['record_id'];
                $data['patient_id'] = $previous['patient_id'];
                $data['appointment_id'] = $previous['appointment_id'];
            }
            $data['created_by'] = Auth::id();
            $data['created_at'] = date('Y-m-d H:i:s');
            $id = DB::insert('tbl_dental_records', $data);

            // follow-up reminder for the Administrator
            DB::run("UPDATE tbl_followups SET status = 'done', note = 'replaced by a corrected record', done_at = NOW() WHERE record_id = ? AND status = 'open'", [$previous['record_id'] ?? 0]);
            if (!empty($data['follow_up_date'])) {
                DB::insert('tbl_followups', ['patient_id' => $data['patient_id'], 'record_id' => $id, 'due_date' => $data['follow_up_date']]);
            }
            Audit::log($previous ? 'record_corrected' : 'record_created', 'dental_record', $id,
                $previous ? 'replaces record #' . $previous['record_id'] . ' (v' . $previous['version'] . ')' : $data['title']);
            return $id;
        });
    }

    /** Record fields from the form */
    public static function recordInput(): array
    {
        return [
            'record_type' => input('record_type'),
            'title' => mb_substr(input('title'), 0, 200),
            'findings' => input('findings'),
            'diagnosis' => input('diagnosis'),
            'treatment_plan' => input('treatment_plan'),
            'prescription' => input('prescription'),
            'teeth' => input('teeth'),
            'follow_up_date' => input('follow_up_date') ?: null,
            'record_date' => input('record_date') ?: date('Y-m-d'),
            'visible_to_patient' => input('visible_to_patient') ? 1 : 0,
        ];
    }

    public static function validateRecord(array $d): array
    {
        $errors = [];
        if (!in_array($d['record_type'], ['examination', 'treatment', 'prescription', 'xray', 'progress'], true)) $errors[] = 'Choose the record type.';
        if ($d['title'] === '') $errors[] = 'The title is required.';
        if (strtotime($d['record_date']) === false) $errors[] = 'The record date is not valid.';
        if ($d['follow_up_date'] && $d['follow_up_date'] < date('Y-m-d')) $errors[] = 'The follow-up date must be in the future.';
        return $errors;
    }
}
