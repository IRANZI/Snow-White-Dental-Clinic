<?php
/**
 * Dentist: the patients allocated to me, and one patient's clinical file.
 */
class MypatientsController extends Controller
{
    private function me(): array
    {
        $this->authorize('mypatients');
        $d = Clinical::dentist();
        if (!$d) {
            $this->forbidden();
        }
        return $d;
    }

    public function index()
    {
        $me = $this->me();
        $q = input('q');
        $this->view('mypatients/index', [
            'title' => 'My Patients',
            'rows' => DB::all(
                "SELECT p.patient_id, p.patient_no, p.allergies, p.medical_conditions, p.date_of_birth, u.user_names, u.user_phone,
                        MAX(a.appointment_date) AS last_visit, COUNT(a.appointment_id) AS visits
                 FROM tbl_appointments a JOIN tbl_patients p ON p.patient_id = a.patient_id JOIN tbl_users u ON u.user_id = p.user_id
                 WHERE a.dentist_id = ? AND a.status <> 'pending'" . ($q ? ' AND (u.user_names LIKE ? OR p.patient_no LIKE ?)' : '') . "
                 GROUP BY p.patient_id ORDER BY last_visit DESC",
                $q ? [$me['staff_id'], "%$q%", "%$q%"] : [$me['staff_id']]
            ),
        ]);
    }

    public function show($id = 0)
    {
        $me = $this->me();
        $patient = Clinical::patient((int) $id);
        if (!$patient || !Clinical::isAssigned((int) $me['staff_id'], (int) $id)) {
            $this->notFound();
        }
        Audit::log('view_patient_record', 'patient', (int) $id);
        $this->view('mypatients/show', [
            'title' => $patient['user_names'],
            'patient' => $patient,
            'records' => Clinical::records((int) $id),
            'documents' => array_filter(Clinical::documents((int) $id), fn($d) => $d['access_level'] !== 'private' || (int) $d['uploaded_by'] === Auth::id()),
            'medicines' => Clinical::medicines((int) $id),
            'catalog' => DB::all("SELECT m.*, un.unit_abbr FROM tbl_medicines m JOIN tbl_units un ON un.unit_id = m.unit_id WHERE m.is_active = 1 ORDER BY m.medicine_name"),
            'appointments' => DB::all(
                "SELECT a.*, s.service_name FROM tbl_appointments a JOIN tbl_services s ON s.service_id = a.service_id
                 WHERE a.patient_id = ? AND a.dentist_id = ? ORDER BY a.appointment_date DESC",
                [$id, $me['staff_id']]
            ),
        ]);
    }
}
