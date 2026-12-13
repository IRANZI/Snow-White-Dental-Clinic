-- SNOW WHITE DENTAL CLINIC - exact map position of the clinic (December 2026)
-- 1°57'14.1"S 30°06'47.9"E, as pinned on Google Maps. Used by every map and address link on the website.
-- Run once in phpMyAdmin (SQL tab). Safe to run again.

UPDATE tbl_settings SET setting_value = '-1.9539167' WHERE setting_key = 'latitude';
UPDATE tbl_settings SET setting_value = '30.1133056' WHERE setting_key = 'longitude';
UPDATE tbl_sites SET latitude = -1.9539167, longitude = 30.1133056 WHERE site_id = (SELECT id FROM (SELECT MIN(site_id) AS id FROM tbl_sites) s);
