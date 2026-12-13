<?php
/**
 * Dentists' working days, hours and slot interval; blocked days (leave); clinic opening hours.
 */
class SchedulesController extends Controller
{
    public function index()
    {
        $this->authorize('schedules');
        $dentists = DB::all(
            "SELECT st.staff_id, st.staff_status, u.user_names FROM tbl_staff st JOIN tbl_users u ON u.user_id = st.user_id
             WHERE st.is_dentist = 1 AND u.status <> 'deleted' ORDER BY u.user_names"
        );
        $hours = [];
        foreach (DB::all('SELECT * FROM tbl_schedules') as $h) {
            $hours[$h['staff_id']][$h['day_of_week']] = $h;
        }
        $this->view('schedules/index', [
            'title' => 'Schedules', 'dentists' => $dentists, 'hours' => $hours,
            'clinic' => DB::all('SELECT * FROM tbl_clinic_hours ORDER BY day_of_week'),
            'blocked' => DB::all(
                'SELECT b.*, u.user_names FROM tbl_blocked_days b JOIN tbl_staff st ON st.staff_id = b.staff_id JOIN tbl_users u ON u.user_id = st.user_id
                 WHERE b.block_date >= CURDATE() ORDER BY b.block_date'
            ),
        ]);
    }

    public function edit($id = 0)
    {
        $this->authorize('schedules');
        $d = DB::one('SELECT st.*, u.user_names FROM tbl_staff st JOIN tbl_users u ON u.user_id = st.user_id WHERE st.staff_id = ? AND st.is_dentist = 1', [(int) $id]) ?: $this->notFound();
        if (is_post()) {
            csrf_check();
            $errors = [];
            $rows = [];
            for ($day = 1; $day <= 7; $day++) {
                if (empty($_POST['works'][$day])) {
                    continue;
                }
                $start = $_POST['start'][$day] ?? '';
                $end = $_POST['end'][$day] ?? '';
                $slot = max(5, (int) ($_POST['slot'][$day] ?? 15));
                if (!preg_match('/^\d{2}:\d{2}$/', $start) || !preg_match('/^\d{2}:\d{2}$/', $end) || $start >= $end) {
                    $errors[] = day_name($day) . ': the start time must be before the end time.';
                    continue;
                }
                $rows[] = [$day, $start . ':00', $end . ':00', $slot];
            }
            if ($errors) {
                $this->fail('schedules/edit/' . $d['staff_id'], $errors);
            }
            DB::transaction(function () use ($d, $rows) {
                DB::run('DELETE FROM tbl_schedules WHERE staff_id = ?', [$d['staff_id']]);
                foreach ($rows as [$day, $s, $e, $slot]) {
                    DB::insert('tbl_schedules', ['staff_id' => $d['staff_id'], 'day_of_week' => $day, 'start_time' => $s, 'end_time' => $e, 'slot_interval' => $slot]);
                }
            });
            Audit::log('schedule_updated', 'staff', (int) $d['staff_id'], count($rows) . ' working days');
            flash('success', 'Schedule saved for ' . $d['user_names'] . '.');
            redirect('schedules');
        }
        $hours = [];
        foreach (DB::all('SELECT * FROM tbl_schedules WHERE staff_id = ?', [$d['staff_id']]) as $h) {
            $hours[$h['day_of_week']] = $h;
        }
        $this->view('schedules/edit', [
            'title' => 'Schedule of ' . $d['user_names'], 'd' => $d, 'hours' => $hours,
            'blocked' => DB::all('SELECT * FROM tbl_blocked_days WHERE staff_id = ? AND block_date >= CURDATE() ORDER BY block_date', [$d['staff_id']]),
        ]);
    }

    /** Block one day or a range (leave, training...) */
    public function block($id = 0)
    {
        $this->authorize('schedules');
        $this->requirePost();
        $from = input('from');
        $to = input('to') ?: $from;
        if (!$from || $to < $from) {
            $this->fail('schedules/edit/' . (int) $id, ['Choose the first and last blocked day.']);
        }
        $n = 0;
        for ($t = strtotime($from); $t <= strtotime($to) && $n < 120; $t = strtotime('+1 day', $t), $n++) {
            DB::run('INSERT IGNORE INTO tbl_blocked_days (staff_id, block_date, reason) VALUES (?, ?, ?)', [(int) $id, date('Y-m-d', $t), input('reason')]);
        }
        $clash = (int) DB::value(
            "SELECT COUNT(*) FROM tbl_appointments WHERE dentist_id = ? AND status = 'confirmed' AND appointment_date BETWEEN ? AND ?",
            [(int) $id, $from, $to]
        );
        Audit::log('days_blocked', 'staff', (int) $id, "$from to $to: " . input('reason'));
        flash($clash ? 'warning' : 'success', "$n day(s) blocked." . ($clash ? " $clash confirmed appointment(s) fall in this period: reassign them from Appointments." : ''));
        redirect('schedules/edit/' . (int) $id);
    }

    public function unblock($id = 0)
    {
        $this->authorize('schedules');
        $this->requirePost();
        $b = DB::one('SELECT * FROM tbl_blocked_days WHERE block_id = ?', [(int) $id]) ?: $this->notFound();
        DB::run('DELETE FROM tbl_blocked_days WHERE block_id = ?', [$b['block_id']]);
        Audit::log('day_unblocked', 'staff', (int) $b['staff_id'], $b['block_date']);
        redirect('schedules/edit/' . $b['staff_id']);
    }

    /** Clinic opening hours */
    public function clinic()
    {
        $this->authorize('schedules');
        $this->requirePost();
        for ($day = 1; $day <= 7; $day++) {
            $closed = empty($_POST['open'][$day]);
            $o = $_POST['open_time'][$day] ?? '';
            $c = $_POST['close_time'][$day] ?? '';
            if (!$closed && (!preg_match('/^\d{2}:\d{2}$/', $o) || !preg_match('/^\d{2}:\d{2}$/', $c) || $o >= $c)) {
                $this->fail('schedules', [day_name($day) . ': opening must be before closing.']);
            }
            DB::run(
                'REPLACE INTO tbl_clinic_hours (day_of_week, open_time, close_time, is_closed) VALUES (?, ?, ?, ?)',
                [$day, $closed ? null : "$o:00", $closed ? null : "$c:00", $closed ? 1 : 0]
            );
        }
        Audit::log('clinic_hours_updated', 'clinic', null);
        flash('success', 'Clinic opening hours saved. Remember to update the hours text under Website Content.');
        redirect('schedules');
    }
}
