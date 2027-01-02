-- ImmuniCare shared-database integration
-- Run this against the existing `immunicare` database AFTER backing up both
-- `immunicare` and `immunicare_parent` in phpMyAdmin.
-- This script expects the Dev2 tables: users, children, appointments,
-- wards, vaccines, admins and vaccination_records.
USE immunicare;

-- Extend the Dev2 schema for the parent portal's fields.
ALTER TABLE users
  MODIFY email VARCHAR(150) NOT NULL,
  ADD COLUMN IF NOT EXISTS phone VARCHAR(20) NULL;
ALTER TABLE children
  ADD COLUMN IF NOT EXISTS user_id INT(11) NULL,
  ADD COLUMN IF NOT EXISTS date_of_birth DATE NULL,
  ADD COLUMN IF NOT EXISTS gender VARCHAR(10) NULL,
  ADD COLUMN IF NOT EXISTS legacy_parent_child_id INT(11) NULL;
ALTER TABLE children ADD UNIQUE KEY uq_children_legacy_parent_child (legacy_parent_child_id);
ALTER TABLE appointments
  ADD COLUMN IF NOT EXISTS user_id INT(11) NULL,
  ADD COLUMN IF NOT EXISTS appointment_date DATE NULL;
ALTER TABLE appointments
  MODIFY status ENUM('Pending','Approved','Rejected','Completed','Cancelled') NOT NULL DEFAULT 'Pending';
ALTER TABLE vaccines
  ADD COLUMN IF NOT EXISTS due_after VARCHAR(20) NOT NULL DEFAULT '+0 days',
  ADD COLUMN IF NOT EXISTS girls_only TINYINT(1) NOT NULL DEFAULT 0;

-- Import parent accounts, reusing existing users with matching email.
INSERT INTO users (name, email, phone, password)
SELECT p.name, p.email, p.phone, p.password
FROM immunicare_parent.parents AS p
LEFT JOIN users AS u ON u.email = p.email
WHERE u.id IS NULL;

-- Import parent children and preserve source child IDs for appointment mapping.
INSERT INTO children (user_id, name, date_of_birth, gender, legacy_parent_child_id)
SELECT u.id, c.name, c.dob, c.gender, c.id
FROM immunicare_parent.children AS c
JOIN immunicare_parent.parents AS p ON p.id = c.parent_id
JOIN users AS u ON u.email = p.email
LEFT JOIN children AS already_imported ON already_imported.legacy_parent_child_id = c.id
WHERE already_imported.id IS NULL;

-- Import appointments. Ward/vaccine IDs must be confirmed to match in both DBs.
INSERT INTO appointments (user_id, child_id, ward_id, vaccine_id, appointment_date, status)
SELECT u.id, new_child.id, old_a.ward_id, old_a.vaccine_id, old_a.appt_date, old_a.status
FROM immunicare_parent.appointments AS old_a
JOIN immunicare_parent.children AS old_child ON old_child.id = old_a.child_id
JOIN immunicare_parent.parents AS p ON p.id = old_child.parent_id
JOIN users AS u ON u.email = p.email
JOIN children AS new_child ON new_child.legacy_parent_child_id = old_child.id
LEFT JOIN appointments AS existing_a
  ON existing_a.user_id = u.id
 AND existing_a.child_id = new_child.id
 AND existing_a.ward_id = old_a.ward_id
 AND existing_a.vaccine_id = old_a.vaccine_id
 AND existing_a.appointment_date <=> old_a.appt_date
WHERE existing_a.id IS NULL;

-- After verifying imported children/appointments, optionally remove the marker:
-- ALTER TABLE children DROP INDEX uq_children_legacy_parent_child, DROP COLUMN legacy_parent_child_id;
-- The original immunicare_parent database is not modified by this script.
