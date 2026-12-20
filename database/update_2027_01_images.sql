-- SNOW WHITE DENTAL CLINIC - home page images (January 2027)
-- Sets the hero, about, and CTA background to the clinic's own photos.
-- Run once in phpMyAdmin (SQL tab). Safe to run again.

SET NAMES utf8mb4;

REPLACE INTO tbl_settings (setting_key, setting_value) VALUES
  ('hero_image',     'uploads/site/clinic-hero.jpg'),
  ('about_image',    'uploads/site/clinic-about.jpg'),
  ('location_image', 'uploads/site/clinic-exterior.jpg');
