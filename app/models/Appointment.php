<?php
/**
 * Appointment lifecycle and the allocation rules (Sections 8.3 and 10).
 */
class Appointment
{
    /** Allowed status changes: from => [to...] */
    const TRANSITIONS = [
        'pending'              => ['confirmed', 'cancelled', 'reschedule_requested'],
        'confirmed'            => ['reschedule_requested', 'completed', 'no_show', 'cancelled', 'confirmed'],
        'reschedule_requested' => ['confirmed', 'cancelled'],
        'completed'            => [],
        'cancelled'            => [],
        'no_show'              => [],
    ];

    /** One appointment with patient, service and dentist names */
    public static function find(int $id): ?array
    {
        return DB::one(
            "SELECT a.*, s.service_name, s.duration_min, s.is_pediatric,
                    p.patient_no, p.user_id AS patient_user_id, p.date_of_birth, p.gender, p.allergies,
                    p.medical_conditions, p.emergency_name, p.emergency_phone,
                    pu.user_names AS patient_name, pu.user_email AS patient_email, pu.user_phone AS patient_phone,
                    du.user_names AS dentist_name, d.user_id AS dentist_user_id
             FROM tbl_appointments a
             JOIN tbl_services s ON s.service_id = a.service_id
             JOIN tbl_patients p ON p.patient_id = a.patient_id
             JOIN tbl_users pu ON pu.user_id = p.user_id
             LEFT JOIN tbl_staff d ON d.staff_id = a.dentist_id
             LEFT JOIN tbl_users du ON du.user_id = d.user_id
             WHERE a.appointment_id = ?",
            [$id]
        );
    }

    /** Clinic opening hours for a date: the clinic works every day, 24/24 */
    public static function clinicHours(string $date): ?array
    {
        return ['day_of_week' => (int) date('N', strtotime($date)), 'open_time' => '00:00:00', 'close_time' => '23:59:59', 'is_closed' => 0];
    }

    /**
     * Dentists linked to the service, with their working hours and bookings that day,
     * so the Administrator can balance the workload.
     */
    public static function dentistsFor(int $serviceId, string $date): array
    {
        $dow = (int) date('N', strtotime($date));
        return DB::all(
            "SELECT st.staff_id, u.user_names, st.specialisation, st.staff_status,
                    sc.start_time, sc.end_time, sc.slot_interval,
                    (SELECT COUNT(*) FROM tbl_blocked_days b WHERE b.staff_id = st.staff_id AND b.block_date = ?) AS blocked,
                    (SELECT COUNT(*) FROM tbl_appointments a WHERE a.dentist_id = st.staff_id AND a.appointment_date = ?
                       AND a.status IN ('confirmed','completed','reschedule_requested')) AS bookings
             FROM tbl_staff st
             JOIN tbl_users u ON u.user_id = st.user_id AND u.status = 'active'
             JOIN tbl_dentist_services ds ON ds.staff_id = st.staff_id AND ds.service_id = ?
             LEFT JOIN tbl_schedules sc ON sc.staff_id = st.staff_id AND sc.day_of_week = ?
             WHERE st.is_dentist = 1 AND st.staff_status = 'active'
             ORDER BY bookings, u.user_names",
            [$date, $date, $serviceId, $dow]
        );
    }

    /** Booked visits of a dentist on a date (for the overlap check and the day list) */
    public static function bookingsOf(int $staffId, string $date, int $exceptId = 0): array
    {
        return DB::all(
            "SELECT a.appointment_id, a.appointment_time, a.end_time, s.service_name, u.user_names AS patient_name
             FROM tbl_appointments a
             JOIN tbl_services s ON s.service_id = a.service_id
             JOIN tbl_patients p ON p.patient_id = a.patient_id
             JOIN tbl_users u ON u.user_id = p.user_id
             WHERE a.dentist_id = ? AND a.appointment_date = ? AND a.appointment_id <> ?
               AND a.status IN ('confirmed','completed')
             ORDER BY a.appointment_time",
            [$staffId, $date, $exceptId]
        );
    }

    /**
     * Check an allocation. Returns ['errors' => [...], 'warnings' => [...]]:
     * errors always block; warnings block unless the Administrator writes an override reason.
     */
    public static function check(array $appt, int $staffId, string $date, string $time): array
    {
        $errors = [];
        $warnings = [];
        $duration = (int) $appt['duration_min'];
        $start = strtotime("$date $time");
        $end = $start + $duration * 60;
        $endTime = date('H:i:s', $end);

        if (!$date || !$time || $start === false) {
            return ['errors' => ['Choose a date and time.'], 'warnings' => []];
        }
        if ($start < time()) {
            $errors[] = 'The date and time are in the past.';
        }

        // dentist linked to the service and active (pediatric requests only go to pediatric-linked dentists)
        $dentist = DB::one(
            "SELECT st.*, u.user_names, u.status AS user_status,
                    (SELECT COUNT(*) FROM tbl_dentist_services ds WHERE ds.staff_id = st.staff_id AND ds.service_id = ?) AS linked
             FROM tbl_staff st JOIN tbl_users u ON u.user_id = st.user_id WHERE st.staff_id = ? AND st.is_dentist = 1",
            [$appt['service_id'], $staffId]
        );
        if (!$dentist) {
            return ['errors' => ['Choose a dentist.'], 'warnings' => []];
        }
        if (!$dentist['linked']) {
            $errors[] = $dentist['user_names'] . ' is not linked to ' . $appt['service_name'] . '.';
        }
        if ($dentist['staff_status'] !== 'active' || $dentist['user_status'] !== 'active') {
            $errors[] = $dentist['user_names'] . ' is ' . str_replace('_', ' ', $dentist['staff_status']) . ' and cannot be allocated.';
        }

        // no overlap with another visit of the same dentist (business rule 4)
        foreach (self::bookingsOf($staffId, $date, (int) ($appt['appointment_id'] ?? 0)) as $b) {
            $bs = strtotime("$date {$b['appointment_time']}");
            $be = strtotime("$date {$b['end_time']}");
            if ($start < $be && $end > $bs) {
                $errors[] = $dentist['user_names'] . ' already has ' . $b['patient_name'] . ' (' . $b['service_name'] . ') from '
                    . fmt_time($b['appointment_time']) . ' to ' . fmt_time($b['end_time']) . '.';
            }
        }

        // the clinic works 24/24 every day, so only a blocked day (leave) needs an override reason
        if (DB::value('SELECT 1 FROM tbl_blocked_days WHERE staff_id = ? AND block_date = ?', [$staffId, $date])) {
            $warnings[] = $dentist['user_names'] . ' has this day blocked (leave or other).';
        }

        return ['errors' => $errors, 'warnings' => $warnings, 'end_time' => $endTime];
    }

    /** Next free slots for a service across all linked dentists, starting at $fromDate */
    public static function nextFreeSlots(array $appt, string $fromDate, int $limit = 6): array
    {
        $slots = [];
        $day = max(strtotime($fromDate), strtotime('today'));
        for ($i = 0; $i < 21 && count($slots) < $limit; $i++, $day = strtotime('+1 day', $day)) {
            $date = date('Y-m-d', $day);
            foreach (self::dentistsFor((int) $appt['service_id'], $date) as $d) {
                if ($d['blocked']) {
                    continue;
                }
                // no schedule set means the whole day is available
                $d['start_time'] = $d['start_time'] ?: '00:00:00';
                $d['end_time'] = $d['end_time'] ?: '23:59:59';
                $d['slot_interval'] = $d['slot_interval'] ?: 15;
                $step = max(5, (int) $d['slot_interval']) * 60;
                for ($t = strtotime("$date {$d['start_time']}"); $t + $appt['duration_min'] * 60 <= strtotime("$date {$d['end_time']}"); $t += $step) {
                    $c = self::check($appt, (int) $d['staff_id'], $date, date('H:i:s', $t));
                    if (!$c['errors'] && !$c['warnings'] && self::inWindow($appt['preferred_window'] ?? 'any', $t)) {
                        $slots[] = ['staff_id' => $d['staff_id'], 'dentist' => $d['user_names'], 'date' => $date, 'time' => date('H:i', $t)];
                        break;  // one slot per dentist per day keeps the list varied
                    }
                }
                if (count($slots) >= $limit) {
                    break;
                }
            }
        }
        return $slots;
    }

    private static function inWindow(string $window, int $t): bool
    {
        $h = (int) date('G', $t);
        return $window === 'morning' ? $h < 12 : ($window === 'afternoon' ? $h >= 12 : true);
    }

    /**
     * Change status. Checks the allowed transition, sets the timestamp, writes the audit log.
     * $data holds the other columns to update.
     */
    public static function transition(array $appt, string $to, array $data = [], string $reason = ''): void
    {
        $from = $appt['status'];
        if (!in_array($to, self::TRANSITIONS[$from] ?? [], true)) {
            throw new RuntimeException('An appointment that is "' . status_label($from) . '" cannot become "' . status_label($to) . '".');
        }
        $now = date('Y-m-d H:i:s');
        $data['status'] = $to;
        if ($to === 'confirmed') {
            $data['confirmed_at'] = $now;
        } elseif ($to === 'completed') {
            $data['completed_at'] = $now;
        } elseif ($to === 'cancelled') {
            $data['cancelled_at'] = $now;
            $data['cancelled_by'] = Auth::id();
        }
        DB::update('tbl_appointments', $data, 'appointment_id = ?', [$appt['appointment_id']]);
        Audit::log(
            'status_change',
            'appointment',
            (int) $appt['appointment_id'],
            "$from -> $to" . ($reason !== '' ? " | reason: $reason" : '')
        );
    }

    /** Patient may still cancel a confirmed visit by themselves (cancellation window) */
    public static function patientCanCancel(array $a): bool
    {
        if (in_array($a['status'], ['pending', 'reschedule_requested'], true)) {
            return true;
        }
        if ($a['status'] !== 'confirmed') {
            return false;
        }
        return strtotime($a['appointment_date'] . ' ' . $a['appointment_time']) - time() >= CANCEL_WINDOW_HOURS * 3600;
    }
}
