COMPANY SYSTEM (PHP 8 + MySQL) - INSTALL ON INFINITYFREE

ALREADY INSTALLED AN OLDER VERSION? UPDATE IT (do not run install.php again)
 1. Back up first (see BACKUP below).
 2. Upload the new files over the old ones, including the .htaccess files and the
    uploads/private folder. KEEP your config.php and uploads folder.
    Do not upload install.php (delete it if it is there).
 3. Wait a few seconds, then open the website. The database updates itself on the first visit.
    Your old updates and projects stay. Open Boss > Edit website to arrange them.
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
    https://YOUR-DOMAIN/uploads/private/.htaccess

E. FIRST SETUP (in this order)
 1. Developer: create a SECOND developer account as a spare, and one account for each
    boss (People > Create an account). Inventory counts stock for each boss.
 2. Boss > Edit website: logo, company name, contacts, social links, pictures, posts.
 3. Boss > Attendance: regular hours per day and break.
 4. Boss > Payroll: salary grades (optional).
 5. Crew sign up on the website > Boss approves (People) > promote 4man.
 6. Boss > People > Open: salary (with its start date) and weekly deductions.
 7. Boss > Teams > "+ Create new team" (a popup opens: name, site, 4man, crew).

PUBLIC WEBSITE
 The home page fits the screen. A side menu chooses the section and numbers at the
 bottom turn the pages. "Details" opens the full text and all pictures. Web links in a
 text can be clicked. The sun / moon button changes day and night.
 A phone held sideways may scroll so nothing is cut off.

EDIT WEBSITE (boss)
 Click a text to change it; it saves by itself. Drag the dots to reorder menu sections,
 cards and pictures. Drop pictures on a box (up to 10 at a time, 20 per card).
 "Pin on top" puts a project or post on the first page. Nothing pinned = newest project.
 Social links: Edit website > Contact. Logo and colors: Edit website > New project.

DOUBLE AND TRIPLE PAY (boss)
 In the sheet, pick 1 x2 or 1 x3 in a day box. To do it for everyone, use the small
 "pay" box under the date. Then press Save sheet.
 Only the DAY pay is doubled or tripled. OT, PLUS and 13th month are not.
 "Save as image" under the sheet downloads the week as a PNG picture.

PROJECT TRACKING
 Boss > Projects: team, stage, progress, target date, materials. The 4man of that team
 posts progress reports with pictures. Reports are private; stage, progress and the
 materials show on the website.

INVENTORY (4man and boss)
 Stock       items with pictures; a quantity for each boss and the total of all bosses.
             Sort or filter by boss. Every change is recorded in History.
 Requests    the 4man asks per project, the boss approves, then "Mark as delivered"
             and choose whose stock it comes from.
 Receipts    picture, date, amount, project, who paid. Only the boss can delete.
             "Download for audit (CSV)" opens in Excel.

DEVELOPER
 System > Hide buttons: tick any button or menu page for crew, 4man or boss.
 System > View the home page.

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
