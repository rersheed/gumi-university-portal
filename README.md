# Sheikh Abubakar Gumi University: website and portals (demonstration)

One Laravel 12 + React (Inertia) application by Harfasoft Academy Limited.

| Part | Address |
|---|---|
| University website | `/` |
| All portals | `/portals` |
| Admissions | `/apply` |
| Student portal | `/student` |
| Staff portal | `/staff` |
| Examinations | `/exams` |

## Run it on your computer

Needs PHP 8.2+, Composer and Node 20+.

```bash
composer install
npm install
cp .env.example .env
```

In `.env`, set `DB_CONNECTION=sqlite`, put `#` in front of the other `DB_` lines, and set `MAIL_MAILER=log`. Then:

```bash
touch database/database.sqlite      # on Windows: type nul > database\database.sqlite
php artisan key:generate
php artisan migrate --seed
npm run build
php artisan serve
```

Open http://localhost:8000. Docker also works: see `docker-compose.yml`.

## Demo sign-ins (password for all: `Demo@2026`)

| Who | Page | Sign in with |
|---|---|---|
| Student with results | `/student` | student@gumiuniversity.example |
| New student who has not paid | `/student` | newstudent@gumiuniversity.example |
| Super administrator | `/staff` | admin@gumiuniversity.example |
| Admitted applicant | `/apply` | applicant@example.com |

## What is sample and must be replaced

- Faculties, programmes, courses, fees, dates, staff and students: all invented for the demonstration.
- `SAGU` in matric numbers (`SAGU/26/CSC/1001`): a placeholder. Change `MATRIC_PREFIX` in `.env`.
- Email domain `gumiuniversity.example`: a placeholder that cannot receive mail.
- Grading scale and degree classes: `config/university.php` and `app/Services/GradingService.php`.
- The motto is empty in `config/university.php` until the university supplies it.
- `public/images/logo.png` was cut from a photo. Replace it with the original file.

Set `DEMO_MODE=false` only when real data is in place and the university is licensed to admit students.

## Tests

Many tests in `tests/` still describe the earlier postgraduate set-up (levels 700 and 800, pass mark 50) and fail here. Update them before going live.
