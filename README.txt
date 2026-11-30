Campus Check-in Monitoring System (CCMS) - PHP Version

For XAMPP / Visual Studio Code

Quick Setup
-----------

1. Copy files to XAMPP htdocs
   Copy all files to: C:/xampp/htdocs/ccms/

2. Start XAMPP
   - Open XAMPP Control Panel
   - Start Apache
   - Start MySQL

3. Create Database
   - Open browser: http://localhost/ccms/setup.php
   - This creates the database and tables automatically
   - Default users and sample students will be inserted

4. Access the System
   - http://localhost/ccms/
   - Login with: admin / admin123

Default Accounts
----------------
| Role    | Username  | Password    |
|---------|-----------|-------------|
| Admin   | admin     | admin123    |
| Teacher | teacher1  | teacher123  |
| Guard   | guard1    | guard123    |
| Parent  | parent1   | parent123   |

Demo Student IDs (for scanning)
-------------------------------
- 2026-0001 to 2026-0008

File Structure
--------------
ccms/
  config.php              - Database connection
  auth.php                - Authentication & session
  setup.php               - Database setup (run once)
  header.php              - Page header template
  footer.php              - Page footer template
  index.php               - Landing page
  login.php               - Login page
  logout.php              - Logout handler
  dashboard.php           - Main dashboard
  scan.php                - QR Scanner (CORE)
  students.php            - Student list
  student_form.php        - Add student
  qr_view.php             - View/print QR
  attendance.php          - Live attendance log
  api_live_attendance.php - Live data API
  reports.php             - Analytics & reports
  parent_view.php         - Parent portal
  users.php               - User management
  user_form.php           - Add user
  images/                 - QR code images
  css/                    - Stylesheets

System Objectives Achieved
--------------------------
1. QR Scanning < 5 seconds
2. Alerts < 3 seconds
3. Live Digital Log
4. Attendance < 1 minute
5. Parent Satisfaction 90%
6. Failure Recovery (lost QR, no internet, forgotten ID)

Team
----
- Bea Antonia S. Lacson - Project Manager
- Quin Ann M. Salomeo - System Analyst
- Nicole M. Tabanao - System Designer
