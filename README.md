# Campus Online Help Desk Management System

Final year B.Sc. Computer Science project, University of Ibadan.
Somnazu, Chukwuebuka Amos. Matriculation number 236362.
Supervised by Mr I.O. Ayetuoma.

This is the system described in Chapters Three and Four of the report. It is a
plain PHP and MySQL application: no build step, no package manager, nothing to
compile. Copy it into XAMPP, import one SQL file, and it runs.

---

## 1. What you need

XAMPP 8.1 or later, from <https://www.apachefriends.org>. That gives you Apache,
PHP and MariaDB together. Nothing else is required: Bootstrap is bundled in
`public/assets/`, so the system works with no internet connection at all.

If your XAMPP is older than 8.1, update it. The code uses enumerations and the
`match` expression, which earlier versions do not have.

---

## 2. Setting it up

**Step 1. Put the folder in place.**
Copy the `helpdesk` folder into the XAMPP `htdocs` directory:

- Windows: `C:\xampp\htdocs\helpdesk`
- macOS: `/Applications/XAMPP/htdocs/helpdesk`

**Step 2. Start Apache and MySQL** from the XAMPP control panel. Both lights
should go green.

**Step 3. Create the database.**
Open <http://localhost/phpmyadmin>, choose the **Import** tab and import
`sql/database.sql`. That is the whole thing in one file and it is all most
people need.

If you would rather take it in two parts, the same content is also kept as two
files, imported in this order:

1. `schema.sql` creates the database, its thirteen tables, the three roles
   with their permissions, the five support units and the categories that
   route to them
2. `seed.sql` adds the demonstration people, knowledge base articles and
   example tickets

Importing `schema.sql` alone already gives you a working system you can
register on and log tickets with. `seed.sql` is what adds the officers, the
articles and the history to demonstrate against. `database.sql` is simply the
two run one after the other.

`schema.sql` creates the database itself, so you do not need to create one
first. It also drops any existing help desk tables before rebuilding them,
which means **importing it again is always safe and always leaves the database
in the right state**, but it also means **it erases existing help desk data**.
On a fresh installation there is nothing to lose. If you prefer the command
line:

```
cd C:\xampp\mysql\bin
mysql -u root < C:\xampp\htdocs\helpdesk\sql\database.sql
```

**Step 4. Open it.** Go to <http://localhost/helpdesk/>. You should land on the
sign in page.

That is the whole installation. `config/config.php` already holds the XAMPP
defaults (user `root`, no password), so there is nothing to edit unless your
MySQL is set up differently.

---

## 3. Accounts to sign in with

Every demonstration account uses the password **`Password@2026`**.

| Role | E-mail | What they see |
|---|---|---|
| Student | `chukwuebuka@student.ui.edu.ng` | Their own tickets, the logging form, the knowledge base |
| Student | `aisha.m@student.ui.edu.ng` | A second student, useful for showing that one cannot see the other's tickets |
| Support officer | `tadeyemi@ui.edu.ng` | The ICT Unit queue |
| Support officer | `hibrahim@ui.edu.ng` | The Bursary queue |
| Administrator | `admin@ui.edu.ng` | Overview, analytics, departments, staff accounts |

Change every one of these before putting the system anywhere other than your
own machine.

### Making your own accounts

A student creates their own account from the sign in page: **Create a student
account**, no code needed. That is FR-01.

Staff accounts are different. An account that can see every student's
complaint, or that can create and deactivate other accounts, is not something
anybody should be able to give themselves, so there are two ways to make one
and both need an authority behind them:

1. **An administrator creates it** on the Staff accounts screen. This is the
   normal route and the one FR-01 describes.
2. **Staff registration**, at <http://localhost/helpdesk/register/staff>, using
   the code in `config/config.php` under `staff_signup_code`. It ships as
   `UI-HELPDESK-2026`. **Change it.**

The second route exists for the case the first one cannot cover: the very
first administrator on a new installation, and a replacement if the last
administrator account is lost. Five wrong codes in a row from one computer
lock the page for fifteen minutes, in the same way failed sign ins are
throttled.

To switch staff registration off altogether, set `staff_signup_code` to an
empty string. Both of its addresses then answer 404, the link disappears from
the sign in page, and staff accounts can only be created by an administrator.

---

## 4. Your own account

Every signed-in person reaches **My profile**, from the Account group in the
side navigation or by clicking their own name in the top bar. There they can
change their full name, change the e-mail address notifications go to, and
change their password. Each of those asks for the current password first,
because an unattended signed-in screen is the commonest way an account is
taken over and changing the address on it is how the taking is made permanent.

What the page deliberately will **not** change is the matriculation or staff
number, the role, the unit and whether the account is active. Those are
institutional facts rather than personal ones: an administrator changes them
on the Staff accounts screen. Posting those fields by hand does nothing, which
is test case PR-06.

---

## 5. Telling the three workspaces apart

A student, a support officer and an administrator share one set of templates
but should never be in doubt about which account they are signed in as. The
role is written onto the page and the stylesheet does the rest:

| Role | Top bar | Band under it | Subtitle |
|---|---|---|---|
| Student | Deep green | Ochre | Student portal |
| Support officer | Navy | Blue | Officer workspace |
| Administrator | Graphite | Ochre | Administration |

The side navigation already differs by role; the colour is what makes the
difference visible on a telephone, where the navigation is collapsed behind
the Menu button and the heading has usually been scrolled past.

---

## 6. Access control, in one place

Every action the system can perform has a name, and every role holds a set of
those names. A controller asks for the name of the thing it is about to do,
not for a role:

```php
Auth::requirePermission('queue.status');
```

The answer comes from the `role_permissions` table. That has three
consequences worth knowing about:

1. **An administrator can change the policy** on the **Roles and permissions**
   screen, and it takes effect on the next request, including for people
   already signed in. Nothing is redeployed.
2. **The navigation is built from the same rows,** so nobody is shown a link
   that would refuse them. This is a courtesy, not a control: every route
   checks again on arrival, because the address bar is still there.
3. **A refusal says which permission was missing,** so an officer who is
   stopped can tell an administrator exactly what to grant.

Eleven of the grants are marked fixed and cannot be removed from that screen:
the ones without which a role would have nothing to sign in for, and the three
that keep the administration reachable at all. Without them somebody could, in
two clicks, leave the installation with nobody able to administer it.

Entitlement to a particular record is a separate question and is answered
separately, against the row. A support officer may open a queue, which is the
first question; only the queue of their own unit, which is the second. Changing
a ticket number in the address bar still returns a refusal.

---

## 7. Showing it off in a defence

A sequence that demonstrates each objective in about four minutes:

1. **Sign in as the student.** Point at the dashboard: every ticket has a
   reference, a state and a last activity time. None of that existed in the
   arrangement this replaces.
2. **Log a ticket.** Type `transcript` into the subject and wait a moment:
   matching articles appear underneath before you have submitted anything.
   That is Objective (i) and FR-03, the deflection mechanism.
3. **Submit it.** The tracking code appears immediately, and so does the
   officer it was routed to. Nobody chose that officer.
4. **Sign in as `tadeyemi@ui.edu.ng`.** The ticket is in his queue, ordered by
   priority and then by age. Reply to it, then mark it Resolved. Notice there
   is no Close button: closure belongs to the student.
5. **Back as the student.** Close the ticket, or send it back.
6. **Sign in as the administrator.** Notice the shell has changed colour and
   the subtitle now reads Administration: the same templates, a different
   workspace. The analytics page: volume by category and by unit, and
   resolution time per officer. Officers who handled nothing still appear with
   a zero. That is Objective (v).
7. **Open My profile.** Change the name and save it; the top bar follows. Then
   point out what the page refuses to change, and why: the matriculation or
   staff number, the role and the unit are the institution's facts, not the
   account holder's.

To show the routing rule balancing, submit two ICT tickets in a row: they go to
different officers, because the first changes the workload the second is
measured against.

To show the entitlement check, sign in as one student and change the ticket
number in the address bar to another student's ticket. You get a refusal, not
their complaint.

---

## 8. How it is laid out

```
helpdesk/
  public/          the only directory the web server exposes
    index.php      every request in the system arrives here
    assets/        Bootstrap 5.3.2, the stylesheet and the script
  app/
    core/          router, database, authentication, validation, upload, mail
    models/        one class per relation: User, Department, Ticket,
                   TicketComment, Attachment, FaqArticle
    controllers/   Auth, Profile, Notification, Ticket, Queue, Faq, Admin, Home
    models/        User, Role, Permission, Department, TicketCategory,
                   Ticket, TicketComment, Assignment, Attachment,
                   Notification, FaqArticle
    views/         layouts, public, auth, profile, notifications,
                   student, agent, admin, faq, errors
  config/
    config.php     database credentials, limits and the staff signup code
  storage/
    attachments/   uploaded files, deliberately outside the web root
    logs/          error, mail and throttle logs
  sql/
    schema.sql     the thirteen tables, their constraints and indexes,
                   the roles, the permissions and the categories
    seed.sql       demonstration data
    make_seed.php  regenerates seed.sql
```

The application code, the configuration file holding the database password and
the uploaded attachments all sit **above** the document root, so no URL reaches
them. Attachments are served only through a PHP route that repeats the
entitlement check used for the ticket itself.

Where to look for the parts the report discusses:

| What | Where |
|---|---|
| The routing engine (Objective iv) | `app/controllers/QueueController.php` |
| The ticket lifecycle and tracking code | `app/models/Ticket.php` |
| Role and record entitlement | `app/core/Auth.php` |
| The transaction around ticket creation | `app/controllers/TicketController.php` |
| Knowledge base search | `app/controllers/FaqController.php` |
| Analytics aggregation | `app/controllers/AdminController.php` |
| The category to department map | `ticket_categories` rows, edited on the Ticket categories screen |
| Role based access control | `app/core/Auth.php` and `app/models/Role.php` |
| The permission matrix screen | `app/controllers/AdminController.php::roles` |
| In application notifications | `app/core/Notifier.php`, `app/models/Notification.php` |
| The audit log | `app/core/Audit.php` |
| Assignment history | `app/models/Assignment.php` |
| A person's own account | `app/controllers/ProfileController.php` |
| Staff registration and its code | `app/controllers/AuthController.php` |
| The public pages | `app/controllers/HomeController.php`, `app/views/public/` |

---

## 9. Notifications

Every event reaches the person it concerns twice.

**In the system.** A bell in the top bar carries the number of unread items,
and the **Notifications** screen lists them. Opening one marks it read and
takes you to the ticket. The count refreshes on the same interval as the
dashboard.

**By electronic mail.** Out of the box these are **written to
`storage/logs/mail.log`** rather than sent. That is deliberate: it lets the
system be demonstrated on a laptop with no mail server, and the log is evidence
that FR-10 fired. Open that file after logging a ticket and you will see the
message the student would have received and the one sent to the assigned
officer.

To send mail for real, install PHPMailer (`composer require
phpmailer/phpmailer`), then in `config/config.php` set `mail_enabled` to `true`
and fill in the SMTP block.

---

## 10. Adding or moving a category

Sign in as an administrator and open **Ticket categories**. There you can:

- add a category, choosing the unit it routes to and the priority the form
  offers for it before the student changes it;
- move a category to a different unit, which changes where the next ticket
  raised under it goes and leaves the ones already with an officer alone;
- withdraw a category, which stops it being offered without touching the
  tickets raised under it or the reporting that counts them.

This used to be a PHP file, `config/categories.php`, which only somebody with
access to the server could edit. Section 4.2.4 of the report named that as the
weakest decision in the implementation and Section 5.4.5 recommended fixing it
first. These rows are that fix: the mapping is now inside the backup, inside
the foreign key constraints, and editable by the person responsible for it.

Create the unit on the **Departments** screen first, so the category has
somewhere to route to.

---

## 11. Putting it on a live server later

1. Point the document root at `public/`, not at the project folder.
2. Set `debug` to `false` in `config/config.php`, so a PHP error goes to the
   log rather than to the screen.
3. Change every password in the database, starting with the demonstration
   accounts above, and give MySQL a real user instead of `root`.
   Change `staff_signup_code` too, or empty it once the first administrator
   account exists.
4. Set the credentials through environment variables rather than editing the
   file: `CHD_DB_HOST`, `CHD_DB_PORT`, `CHD_DB_NAME`, `CHD_DB_USER`,
   `CHD_DB_PASS`. The file falls back to its defaults when they are not set.
5. Obtain a TLS certificate and force HTTPS. Session cookies mark themselves
   secure automatically once the site is served over HTTPS.
6. Make sure `storage/` is writable by the web server, and that it is not
   reachable by URL. The `.htaccess` files refuse it, but check.
7. Schedule a database backup. Chapter Five recommends daily, with a weekly
   copy held off the server. The backup now carries the access policy and the
   category routing as well as the tickets, because both are tables.
8. Read the **Audit log** screen occasionally. It records who changed the
   configuration of the system and when, which is the first thing anybody
   asks after something unexpected.

---

## 12. Known limits

These are stated in the report and repeated here so nobody is surprised.

- The routing rule is "the category decides the unit, and within the unit the
  officer holding least work gets it". It takes no account of who is on leave,
  of specialism, or of working hours. Section 5.4 discusses what a richer rule
  would need.
- Notifications are polled once a minute rather than pushed, for the same
  reason as the dashboard.
- The dashboard refreshes by polling once a minute rather than by a connection
  held open, because shared hosting does not support one. The interval is the
  `poll_seconds` setting.
- There is no SMS channel. Section 1.4.2 excluded it on cost grounds.
- The system depends on power and a network. The physical help desk does not,
  which is why Chapter Five recommends running both in parallel for a session.

---

## 13. If something goes wrong

**A blank page, or "The service is temporarily unavailable".**
MySQL is not running, or the database was not imported. Check the XAMPP control
panel, then look at `storage/logs/php-error.log`.

**"Access denied for user 'root'".**
Your MySQL has a root password. Put it in `config/config.php` under `db_pass`.

**A page saying "PHP is missing an extension".**
It names the one that is missing. In XAMPP, open the control panel, click
**Config** beside Apache, choose **PHP (php.ini)**, find the line
`;extension=mbstring` (or whichever was named), delete the leading semicolon,
save, and restart Apache. The page also prints which `php.ini` is actually in
use, which saves editing the wrong one.

**The page loads but has no styling, or every link gives a 404.**
`mod_rewrite` is off. In the XAMPP control panel click **Config** beside
Apache, choose **httpd.conf**, find `#LoadModule rewrite_module modules/mod_rewrite.so`,
remove the `#`, save, and restart Apache. As a check, <http://localhost/helpdesk/public/>
works even without it.

**Uploads fail.**
`storage/attachments/` must be writable. On Linux or macOS:
`chmod -R 775 storage`.

**A page saying "The database does not match the application".**
A table or column is missing, which happens when the database was built from an
older script or an import stopped partway. Import `sql/schema.sql` and then
`sql/seed.sql` again. The schema script rebuilds every table, so it fixes this
whatever state the database was left in. It erases existing help desk data, so
take a backup first if you have anything worth keeping.

**Errors like "Unknown column" or "Table doesn't exist" in phpMyAdmin.**
Same cause, same fix: re-import both SQL files in order.

**The Category list on the ticket form is empty.**
A category is only offered when both it and its unit are active, so the list
is empty when no category qualifies. Import `sql/schema.sql`, which creates
the five units and their categories, or add them yourself as an administrator
on the Departments and Ticket categories screens.

**A page says "The database does not match the application" and mentions
permissions.**
The policy tables were not imported. `roles`, `permissions` and
`role_permissions` decide what every account may do, so an empty one refuses
everything. Import `sql/schema.sql` again.

**The staff registration page says "Not found".**
`staff_signup_code` in `config/config.php` is empty, which switches that page
off on purpose. Put a code back in it, or create the account from the Staff
accounts screen as an administrator.

**"That staff registration code is not correct" when it is.**
The comparison is exact, including case and spacing, so check for a trailing
space picked up by copying. After five wrong attempts the page refuses
everything from that computer for fifteen minutes; deleting the
`storage/logs/throttle-*.json` files clears it immediately.

**Resetting the demonstration data.**
Import `sql/seed.sql` again. It empties the tables before refilling them, so it
is safe to run repeatedly. To reset the structure as well, import
`sql/schema.sql` first.
