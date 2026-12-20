-- SNOW WHITE DENTAL CLINIC - updated opening hours (January 2027)
-- Monday–Saturday 08:00–21:00, Sunday 09:00–19:00
-- Run once in phpMyAdmin (SQL tab). Safe to run again.

SET NAMES utf8mb4;

-- Update the opening hours text shown on the home page and clinic page
REPLACE INTO tbl_settings (setting_key, setting_value)
VALUES ('hours_text', 'Monday – Saturday: 8h – 21h\nSunday: 9h – 19h');

-- Update tbl_clinic_hours to match (1 = Monday … 7 = Sunday)
INSERT INTO tbl_clinic_hours (day_of_week, open_time, close_time, is_closed) VALUES
  (1, '08:00:00', '21:00:00', 0),
  (2, '08:00:00', '21:00:00', 0),
  (3, '08:00:00', '21:00:00', 0),
  (4, '08:00:00', '21:00:00', 0),
  (5, '08:00:00', '21:00:00', 0),
  (6, '08:00:00', '21:00:00', 0),
  (7, '09:00:00', '19:00:00', 0)
ON DUPLICATE KEY UPDATE
  open_time  = VALUES(open_time),
  close_time = VALUES(close_time),
  is_closed  = VALUES(is_closed);
