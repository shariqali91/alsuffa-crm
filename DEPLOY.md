# Putting the academy app on your cPanel hosting

The app runs at **https://portal.alsuffaislamic.com**. Your WordPress site at alsuffaislamic.com and your email stay exactly as they are.

What you need: the package **alsuffa-portal.zip** (in the `deploy` folder of this project) and about 20 minutes. Nothing needs to be installed on the server: the package already contains everything. You don't need SSH or a terminal.

---

## 1. Create the subdomain

cPanel → **Domains** → **Create A New Domain**

- Domain: `portal.alsuffaislamic.com`
- Untick "Share document root"
- Document root: `portal/public`. **The `/public` at the end matters.**

Press **Submit**.

## 2. Choose the PHP version

cPanel → **MultiPHP Manager** → tick `portal.alsuffaislamic.com` → choose **PHP 8.2** (or 8.3) → **Apply**.

Then cPanel → **MultiPHP INI Editor** → choose `portal.alsuffaislamic.com` and set:

| Setting | Value |
|---|---|
| `upload_max_filesize` | `8M` |
| `post_max_size` | `10M` |
| `memory_limit` | `256M` |

## 3. Create the database

cPanel → **Database Wizard**

1. Database name: `portal`. cPanel turns it into `alsuffa2_portal`.
2. User name: `portal` (becomes `alsuffa2_portal`). Use **Password Generator** and **copy the password somewhere safe**.
3. Tick **ALL PRIVILEGES** → **Next Step**.

## 4. Upload the app

cPanel → **File Manager** → open your home folder (`/home/alsuffa2`, not `public_html`).

1. **Upload** `alsuffa-portal.zip`.
2. Right-click it → **Extract**. This creates the folder `portal`.
3. Delete the zip.

## 5. Fill in the passwords

In File Manager, click **Settings** (top right) → tick **Show Hidden Files** → open `portal/.env` → **Edit**.

Change only these lines:

- `DB_PASSWORD=`: the database password from step 3. If cPanel gave the database or user a different name, also change `DB_DATABASE` and `DB_USERNAME`.
- `MAIL_PASSWORD=`: the password of the **info@alsuffaislamic.com** mailbox. If you don't know it, reset it in cPanel → **Email Accounts**.

Save. Everything else (secret keys, the installer key) is already filled in.

## 6. Turn on HTTPS

cPanel → **SSL/TLS Status** → tick `portal.alsuffaislamic.com` → **Run AutoSSL**. This is usually done automatically within a few minutes.

## 7. Run the installer

Open the address on the `INSTALL_KEY` line in `.env`. It looks like this:

`https://portal.alsuffaislamic.com/install?key=…`

- All the checks at the top should show a **green tick**. If one is red, the line says what to change (usually step 2).
- Enter your name, email and a strong password (10+ characters) → **Install**.

This creates the database tables, the 8 courses with fee plans in all 8 currencies, and your super admin account. Then sign in at **https://portal.alsuffaislamic.com/login**.

## 8. Daily automatic jobs

cPanel → **Cron Jobs** → **Add New Cron Job**

- Common setting: **Once Per Five Minutes** (`*/5 * * * *`)
- Command:

```
/usr/local/bin/php /home/alsuffa2/portal/artisan schedule:run >/dev/null 2>&1
```

If your host says that `php` path doesn't exist, use `/opt/cpanel/ea-php82/root/usr/bin/php` instead.

This one line runs two jobs:
- **Every day at 01:00 UTC:** monthly invoices on the 1st, overdue marking, payment reminders, Meet links for new classes, and class reminders.
- **Every 15 minutes:** "class starts soon" messages.

## 9. Google Meet links (alsuffaislamic92@gmail.com)

1. Go to https://console.cloud.google.com and sign in with **alsuffaislamic92@gmail.com**. Create a project, for example "Al-Suffa Portal".
2. **APIs & Services → Library**: enable **Google Calendar API** and **Google Meet API**.
3. **OAuth consent screen**:
   - Choose **External**. App name "Al-Suffa Islamic Academy", support email alsuffaislamic92@gmail.com.
   - Then **Publish app**. Otherwise Google disconnects it every 7 days.
4. **Credentials → Create credentials → OAuth client ID → Web application**. Add both **Authorised redirect URIs**:
   - `https://portal.alsuffaislamic.com/settings/google/callback`
   - `https://portal.alsuffaislamic.com/auth/google/callback`
5. Copy the **Client ID** and **Client secret** into `.env` (`GOOGLE_CLIENT_ID=`, `GOOGLE_CLIENT_SECRET=`).
6. In the app: **Settings → Google → Connect alsuffaislamic92@gmail.com**, and sign in with that account.

Every class then gets its Meet link and calendar invites from the academy account. Only that account is accepted.

Free Gmail accounts don't get automatic recording, transcripts or Gemini notes. Those need a paid Google Workspace plan.

---

## Updating the app later

1. Upload the new `alsuffa-portal.zip` to `/home/alsuffa2` and extract it over the `portal` folder. **Keep your `.env`**: don't overwrite it.
2. Open your installer address (`/install?key=…`) and press **Run updates**.

## Backups

cPanel → **Backup** → download a **MySQL Database** backup (`alsuffa2_portal`) regularly. Uploaded receipts and CVs are stored inside the database, so that one file holds everything.

## If something goes wrong

- **"Back soon" page:** the installer hasn't run yet (step 7).
- **"Page expired":** the page was open too long. Refresh and try again.
- **Error details:** look in `portal/storage/logs/` in File Manager. Each day has its own log file.
- **Emails not arriving:** check `MAIL_PASSWORD` in `.env` and that the info@ mailbox exists. In the app, Settings → Integrations shows whether email is set up.
