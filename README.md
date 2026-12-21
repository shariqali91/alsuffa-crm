# Al-Suffa Islamic Academy — Online Academy CRM (PHP / Laravel edition)

The academy app for **portal.alsuffaislamic.com**, built to run on standard **cPanel shared hosting** (PHP 8.2+ and MySQL / MariaDB). No Node.js, SSH or terminal is needed on the server.

- **Hosting setup:** see [DEPLOY.md](DEPLOY.md).
- **Stack:** Laravel 12, Blade, Tailwind CSS 4 (built in advance), Alpine.js, Chart.js, DomPDF, MySQL.
- **Roles:** Super Admin, Admin, Teacher, Student, Parent. English and Urdu (right-to-left).

## Features
- **Enrolment and onboarding:** student and teacher applications, approval (teacher pay set per hour or as a monthly salary), and free trials with fair teacher matching.
- **Classes:** one-off and weekly scheduling with clash checks; Google Meet links on the academy account (alsuffaislamic92@gmail.com); join rules with recording consent; reschedule, cancel and make-up classes.
- **Teaching records:** attendance (manual or automatic from Meet), lesson reports (Sabaq, Sabqi, Manzil), progress charts, monthly PDF reports and a WhatsApp report link for parents.
- **Money:**
  - Fees in each family's own currency, monthly invoices, sibling discounts and scholarships.
  - Receipts and verification, JazzCash.
  - Payroll and the Super Admin finance (CFO) view.
- **Quality and communication:**
  - Class audits with flags and "tell the teacher".
  - Announcements, messages and notifications.
  - Activity log, CSV exports and branded PDFs.

## Local development
The app was developed with Docker (PHP 8.2 + MariaDB 10.6):
```
composer install && npm install && npm run build
cp .env.example .env && php artisan key:generate   # set DB_* for your local MySQL
php artisan migrate --seed                         # demo data (wipes the database)
php artisan serve
```
Demo sign-ins after seeding (password in brackets): admin@alsuffa.academy (Admin@123), qari.abdullah@alsuffa.academy / maryam@alsuffa.academy (Teacher@123), student@alsuffa.academy (Student@123), parent@alsuffa.academy (Parent@123).
