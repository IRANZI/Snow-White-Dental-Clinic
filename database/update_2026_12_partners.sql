-- SNOW WHITE DENTAL CLINIC - partners & insurances shown above the website footer (December 2026)
-- Run once in phpMyAdmin (SQL tab), after update_2026_11_website.sql.
-- The logos must be uploaded to uploads/partners/ (britam.jpg, eden.jpg, rssb.jpg).
-- Safe to run again: a partner that already exists (same name) is not added twice.

SET NAMES utf8mb4;

INSERT INTO tbl_partners (partner_name, partner_type, logo, website, is_active, display_order)
SELECT * FROM (
  SELECT 'RSSB' AS partner_name, 'Insurance' AS partner_type, 'uploads/partners/rssb.jpg' AS logo, NULL AS website, 1 AS is_active, 1 AS display_order
  UNION ALL SELECT 'Britam', 'Insurance', 'uploads/partners/britam.jpg', NULL, 1, 2
  UNION ALL SELECT 'Eden Care', 'Insurance', 'uploads/partners/eden.jpg', NULL, 1, 3
) AS p
WHERE NOT EXISTS (SELECT 1 FROM tbl_partners t WHERE t.partner_name = p.partner_name);
