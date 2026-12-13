<?php
/**
 * Documents and X-rays: stored in /storage/documents (not reachable from the web)
 * and served only through download(), after the access check.
 */
class DocumentsController extends Controller
{
    public function upload($patientId = 0)
    {
        $this->requireLogin();
        $this->requirePost();
        $patientId = (int) $patientId;
        $dentist = Clinical::dentist();
        $isDentist = $dentist && Auth::can('records') && Clinical::isAssigned((int) $dentist['staff_id'], $patientId);
        $isAdmin = Auth::can('patients');   // administrative documents
        if (!$isDentist && !$isAdmin) {
            $this->forbidden();
        }
        $back = input('appointment_id') ? 'schedule/visit/' . (int) input('appointment_id')
            : ($isDentist ? 'mypatients/show/' . $patientId : 'patients/show/' . $patientId);

        $recordId = (int) input('record_id') ?: null;
        if ($recordId && !DB::value('SELECT 1 FROM tbl_dental_records WHERE record_id = ? AND patient_id = ?', [$recordId, $patientId])) {
            $recordId = null;
        }
        $level = in_array(input('access_level'), ['private', 'clinic', 'patient'], true) ? input('access_level') : 'clinic';
        try {
            $saved = Upload::save('file', STORAGE . '/documents', Upload::DOC_TYPES, 10 * 1048576);
        } catch (RuntimeException $e) {
            $this->fail($back, [$e->getMessage()]);
        }
        if (!$saved) {
            $this->fail($back, ['Choose a file to upload.']);
        }
        [$stored, $mime, $size, $original] = $saved;
        $id = DB::insert('tbl_documents', [
            'patient_id' => $patientId, 'record_id' => $recordId, 'uploaded_by' => Auth::id(),
            'original_name' => mb_substr($original, 0, 255), 'stored_name' => $stored, 'mime_type' => $mime,
            'file_size' => $size, 'access_level' => $level, 'created_at' => date('Y-m-d H:i:s'),
        ]);
        Audit::log('document_uploaded', 'document', $id, $original);
        if ($level === 'patient') {
            $uid = (int) DB::value('SELECT user_id FROM tbl_patients WHERE patient_id = ?', [$patientId]);
            Notifier::notify($uid, 'New document shared with you', "\"$original\" is available under My Dental History.", 'portal/records', false);
        }
        flash('success', 'Document uploaded.');
        redirect($back);
    }

    public function download($id = 0)
    {
        $user = $this->requireLogin();
        $d = DB::one('SELECT * FROM tbl_documents WHERE document_id = ?', [(int) $id]);
        if (!$d || !$this->mayDownload($d)) {
            Audit::log('document_denied', 'document', (int) $id);
            $this->notFound();
        }
        $path = STORAGE . '/documents/' . basename($d['stored_name']);
        if (!is_file($path)) {
            $this->notFound();
        }
        Audit::log('document_downloaded', 'document', (int) $d['document_id'], $d['original_name']);
        header('Content-Type: ' . $d['mime_type']);
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: inline; filename="' . str_replace(['"', "\r", "\n"], '', $d['original_name']) . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($path);
        exit;
    }

    private function mayDownload(array $d): bool
    {
        if ((int) $d['uploaded_by'] === Auth::id()) {
            return true;
        }
        if (Auth::is(Auth::PATIENT)) {
            $p = Auth::patient();
            return $p && (int) $p['patient_id'] === (int) $d['patient_id'] && $d['access_level'] === 'patient';
        }
        $dentist = Clinical::dentist();
        if ($dentist && Clinical::isAssigned((int) $dentist['staff_id'], (int) $d['patient_id'])) {
            return $d['access_level'] !== 'private';
        }
        return false;
    }
}
