<?php
/**
 * Dentist report: own appointments and completed visits only.
 */
class WorkloadController extends Controller
{
    public function index()
    {
        $this->authorize('workload');
        $d = Clinical::dentist() ?: $this->forbidden();
        $from = input('from') ?: date('Y-m-01');
        $to = input('to') ?: date('Y-m-d');
        $rows = DB::all(
            "SELECT a.appointment_date, s.service_name, a.status, COUNT(*) AS n
             FROM tbl_appointments a JOIN tbl_services s ON s.service_id = a.service_id
             WHERE a.dentist_id = ? AND a.appointment_date BETWEEN ? AND ? AND a.status IN ('confirmed','completed','no_show','cancelled')
             GROUP BY a.appointment_date, s.service_name, a.status ORDER BY a.appointment_date",
            [$d['staff_id'], $from, $to]
        );
        $totals = ['confirmed' => 0, 'completed' => 0, 'no_show' => 0, 'cancelled' => 0];
        $byService = [];
        foreach ($rows as $r) {
            $totals[$r['status']] += $r['n'];
            $byService[$r['service_name']] = ($byService[$r['service_name']] ?? 0) + ($r['status'] === 'completed' ? $r['n'] : 0);
        }
        arsort($byService);
        $this->view('workload/index', ['title' => 'My Workload', 'from' => $from, 'to' => $to, 'totals' => $totals, 'byService' => $byService, 'rows' => $rows]);
    }
}
