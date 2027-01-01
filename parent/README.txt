ImmuniCare - Parent Module (Developer 1)

1. Copy the "parent" folder into C:\xampp\htdocs\ImmuniCare\
2. Start Apache and MySQL in XAMPP.
3. Open localhost/phpmyadmin > Import > parent/database.sql
4. Open http://localhost/ImmuniCare/parent/register.php

Test: register > add child > view schedule > find ward > book > cancel.
To test "Completed": in phpMyAdmin set an appointment's status to Completed.

Merging with the Admin/Ward side:
- Use one database. Set its name in includes/config.php.
- Both sides must agree on table/column names for wards, vaccines, appointments.
- Status values used here: Pending, Approved, Rejected, Completed, Cancelled.
- The parent login uses $_SESSION['pid'].
