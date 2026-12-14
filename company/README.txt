COMPANY SYSTEM (PHP 8 + MySQL) - INSTALL ON INFINITYFREE

ALREADY INSTALLED AN OLDER VERSION? UPDATE IT (do not run install.php again)
 1. Back up first (see BACKUP below).
 2. Upload the new files over the old ones, including the .htaccess files and the
    uploads/private folder. KEEP your config.php and uploads folder.
    Do not upload install.php (delete it if it is there).
 3. Wait a few seconds, then open the website. The database updates itself on the first visit.
    Your old data stays.
 4. IMPORTANT: benefit amounts (SSS, PhilHealth, Pag-IBIG, tax, other) are now PER MONTH.
    Open Boss > People > Open for each person and type the MONTHLY amounts.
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
 6. Boss > People > Open: salary (with its start date) and monthly benefits.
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

CASH ADVANCE
 Sheet        Boss > Attendance (Per week): type the amount in the CASH ADVANCE box of
              the person and press Save sheet. Each boss types their own; the
              developer has a box for each boss.
 Or           "+ Add cash advance" under the sheet (with date and note).
 Ask          Crew and 4man can ask a chosen boss on Profile or Requests. Only that boss
              (or the developer) can approve, and may change the amount.
 Deduction    Comes out of that week's salary by itself, up to what the pay allows. A week
              with no attendance has no pay, so nothing is taken yet. What is left goes to
              the next week. To take less, type the amount in CASH ADVANCE DEDUCTION.
 Balance      Goes down as soon as there is pay. RELEASE (Payroll) locks the week.
 Per boss     Each boss has a separate balance. Crew and 4man see it on Profile.
 Delete       Only the boss who gave it (or the developer), and not after part of it
              was deducted in a released payslip.
 Developer can switch cash advance REQUESTS off in System.

BENEFITS (monthly)
 Type each person's monthly amounts in People > Open. They are split over the pay weeks
 of the month. A week belongs to the month of its Saturday, so a month has 4 or 5 weeks
 and the parts add up to the monthly amount. A week with no pay takes nothing.
 The BENEFITS box in the sheet still replaces the total for one week only.

CROPPING PICTURES
 Every picture you choose or drop (website, logo, profile, items, receipts, reports)
 opens a crop box: pick a shape, drag, zoom, then "Use this picture". "Whole picture"
 keeps all of it. With several pictures, "Keep the rest as they are" skips the others.

GCASH
 Everyone adds a GCash number and name on Profile. The boss sees it in Payroll and
 People; it also shows on the payslip.

PAYSLIP
 Pay > Payslip breakdown: "Previous week" and "Next week" show other weeks.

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
 BENEFITS    Can be typed for each week in the sheet.
 4man edits  The 4man changes attendance like the boss (days, OT, double and triple pay)
             on the Crew page, for crew and for themselves. It saves at once, with no
             approval, and is written in History. The 4man cannot change PLUS, benefits
             or cash advance. Developer > System can switch this off.
 PDF         Button below the sheet.
 Your old Excel records are not imported; type them in if you need them.

IMPORT USERS FROM EXCEL (developer)
 People > "Import users from Excel". One row per person:
     name/username    password    role (crew or 4man)    salary (per day, may be empty)
 .xlsx or .csv. "Download the example file" shows the layout. A name with spaces gets a
 username with a dot: Juan Cruz logs in as juan.cruz. If one row is wrong, nothing is
 imported and the message names the row. Up to 150 people at a time.
 Delete the file afterwards, and tell people to change short passwords.

NAMES AND PASSWORDS
 Change name      Profile > "My name". Crew names need approval by the boss or a 4man;
                  4man names need the boss. Boss and developer change at once.
 Forgot password  Developer > People > Open > Reset password. The boss can also do this
                  for crew and 4man.
 Edit user info   Developer > People > Open > "Account (developer)".
 Change username  Developer > People > "Change" beside the username. The person logs in
                  with the new one; the password stays the same.
 Profile photo    Profile > choose a picture, drag and zoom it, "Use this picture", then
                  "Upload photo".

HOW PAY IS CALCULATED
 Basic pay  = daily rate x regular hours / regular hours per day
 OT pay     = OT rate x OT hours (OT counts only when entered or approved)
              If OT rate is left empty: daily rate / 9 (600 gives 66.6)
 PLUS       = PLUS per full day x full days, or the amount typed for that week
 Net pay    = basic + OT + PLUS - benefits - cash advance deduction (never below 0).
              Benefits = this week's part of the monthly amounts, or the amount typed
              for that week.
 13th month = basic pay earned from January to December / 12 (OT and PLUS not included)
 Week       = Sunday to Saturday. Release payslips from Saturday; this locks that week.
 Break      = taken off only when a shift is longer than 5 hours.
 NOT calculated: holiday pay, rest day pay, night differential, automatic SSS/PhilHealth/
 Pag-IBIG/tax tables. Have your accountant check the rules before real payroll.

WHO CAN DO WHAT
 Crew       own attendance, weekly pay, payslips, salary history, 13th month, benefit
            numbers, photo, own cash advance, requests (cash advance, salary increase, OT,
            attendance recheck)
 4man       everything crew can, plus crew and own attendance (saves at once), approve
            crew name changes, equipment requests, updates to boss, salary sheet and PDF
            of the crew in own teams
 Boss       approvals, accounts, promote, teams, salaries, attendance, cash advance,
            payroll, messages, inquiries, landing page, history
 Developer  everything, including all users, "Log in as", functions on/off, colors, lock

BACKUP (every week, and before any change)
 1. phpMyAdmin in the InfinityFree panel > your database > Export > SQL.
 2. Keep copies of config.php and the uploads folder.
 Without config.php the SSS, Pag-IBIG, TIN and PhilHealth numbers cannot be read.

IF SOMETHING GOES WRONG
 Download app/error.log with FileZilla. It records the real error.
