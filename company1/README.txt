COMPANY SYSTEM (PHP 8 + MySQL) - INSTALL ON INFINITYFREE

ALREADY INSTALLED AN OLDER VERSION? UPDATE IT (do not run install.php again)
 1. Back up first (see BACKUP below).
 2. Upload the new files over the old ones. KEEP your config.php and uploads folder.
    Do not upload install.php (delete it if it is there).
 3. Wait a few seconds, then open the website. The database updates itself on the first visit.
 4. Check Boss > Website for the company name, and check one week in Boss > Attendance.
    The week now runs Sunday to Saturday; released payslips move to the Sunday start.
 For a new install, follow A to E.

A. PREPARE
 1. Unzip this folder on your computer.
 2. In InfinityFree, create a hosting account and domain, then open its Control Panel.
 3. "MySQL Databases": create a database. Note the MySQL HOST NAME (like sqlXXX.infinityfree.com),
    DATABASE NAME, USERNAME and PASSWORD shown in the panel. The host is NOT "localhost".
 4. Install the free SSL certificate for your domain and wait until https:// works.
    Do not collect real data over plain http://.

B. UPLOAD
 1. Connect with FileZilla using the FTP details from InfinityFree.
 2. Open the "htdocs" folder and delete the default placeholder page (for example index2.html).
 3. Upload the CONTENTS of the company folder into htdocs, so that htdocs/index.php exists.
    Include the .htaccess files (in htdocs, app and uploads). In FileZilla turn on
    Server > Force showing hidden files, and check they arrived.

C. INSTALL
 1. Visit https://YOUR-DOMAIN/install.php   (do this right after uploading)
 2. Enter the database details and choose the developer and boss passwords.
 3. DELETE install.php from htdocs.
 4. Download config.php and keep a private copy.

D. SAFETY CHECK (must show "Forbidden" or an error page, never any text from the file)
    https://YOUR-DOMAIN/app/core.php      https://YOUR-DOMAIN/config.php

E. FIRST SETUP (in this order)
 1. Developer: create a SECOND developer account as a spare.
 2. Boss > Website: company name, phone, email, address, projects.
 3. Boss > Attendance: regular hours per day and break.
 4. Boss > Payroll: salary grades (optional).
 5. Crew sign up on the website > Boss approves (People) > promote 4man.
 6. Boss > People > Open: salary (with its start date) and weekly deductions.
 7. Boss > Teams > "+ Create new team" (a popup opens: name, site, 4man, crew).

ATTENDANCE SHEET (like your Excel file)
 Where       Boss > Attendance. The 4man has it on the "Crew" page. Everyone sees their
             own row on their Pay page.
 View        "Per week" or "Per month". Choose a team to see only that team.
 Day boxes   1 = whole day, 0.5 = half day, X = absent. The OT box is OT hours.
             Press "Save sheet". Totals change after saving.
 PLUS        Not automatic for everyone. Set "PLUS per full day" (for example 50) in
             People > Open, or type the week's PLUS in the sheet.
 Deduction   Can be typed for each week in the sheet.
 4man edits  Show in yellow and count only after the boss approves them. The 4man sees
             salary only for the crew of their own team and for themselves.
 PDF         Button below the sheet.
 Your old Excel records are not imported; type them in if you need them.

NAMES AND PASSWORDS
 Change name      Profile > "My name". Crew names need approval by the boss or a 4man;
                  4man names need the boss. Boss and developer change at once.
 Forgot password  Developer > People > Open > Reset password. The boss can also do this
                  for crew and 4man.
 Edit user info   Developer > People > Open > "Account (developer)".

HOW PAY IS CALCULATED
 Basic pay  = daily rate x regular hours / regular hours per day
 OT pay     = OT rate x OT hours (OT counts only when entered or approved)
              If OT rate is left empty: daily rate / 9 (600 gives 66.6)
 PLUS       = PLUS per full day x full days, or the amount typed for that week
 Net pay    = basic + OT + PLUS - the deduction (never below 0). The deduction is the
              weekly deductions of the person, or the amount typed for that week.
 13th month = basic pay earned from January to December / 12 (OT and PLUS not included)
 Week       = Sunday to Saturday. Release payslips from Saturday; this locks that week.
 Break      = taken off only when a shift is longer than 5 hours.
 NOT calculated: holiday pay, rest day pay, night differential, automatic SSS/PhilHealth/
 Pag-IBIG/tax tables. Have your accountant check the rules before real payroll.

WHO CAN DO WHAT
 Crew       own attendance, weekly pay, payslips, salary history, 13th month, benefit
            numbers, photo, requests (salary increase, OT, attendance recheck)
 4man       everything crew can, plus crew attendance (boss approves changes), approve
            crew name changes, equipment requests, updates to boss, salary sheet and PDF
            of the crew in own teams
 Boss       approvals, accounts, promote, teams, salaries, attendance, payroll, messages,
            inquiries, landing page, history
 Developer  everything, including all users, "Log in as", functions on/off, colors, lock

BACKUP (every week, and before any change)
 1. phpMyAdmin in the InfinityFree panel > your database > Export > SQL.
 2. Keep copies of config.php and the uploads folder.
 Without config.php the SSS, Pag-IBIG, TIN and PhilHealth numbers cannot be read.

IF SOMETHING GOES WRONG
 Download app/error.log with FileZilla. It records the real error.
