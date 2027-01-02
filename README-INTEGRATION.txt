IMMUNICARE INTEGRATED PROJECT

Folder layout
- dev1/parent/ : parent registration, login, child management, schedule and booking
- dev2/admin/  : administrator pages
- dev2/ward/   : ward pages
- dev2/config/database.php : shared database connection (immunicare)
- database/integrate_parent_portal.sql : schema updates and parent-data migration

SETUP (XAMPP)
1. Copy the ImmuniCare_Integrated folder into C:\xampp\htdocs\
2. Start Apache and MySQL in XAMPP.
3. Export/backup BOTH existing databases: immunicare and immunicare_parent.
4. Make sure `immunicare` already contains Dev2's tables and data.
5. Run database/integrate_parent_portal.sql in phpMyAdmin.
6. Parent portal: http://localhost/ImmuniCare_Integrated/dev1/parent/
7. Admin: http://localhost/ImmuniCare_Integrated/dev2/admin/
8. Ward: http://localhost/ImmuniCare_Integrated/dev2/ward/

IMPORTANT CHECKS
- The migration assumes ward and vaccine IDs refer to matching records in both
  databases. Compare these catalogs before importing parent appointments.
- The SQL expects Dev2's users table to contain id, name, email and password;
  it adds phone if missing and expands email to 150 characters.
- The original immunicare_parent database is left untouched.
- Dev2's user portal files were empty in the uploaded ZIP. The working user-facing
  portal in this package is Dev1's parent portal.
- The SQL has not been run against your live XAMPP database. Back up first and
  verify the database structure before running it.
