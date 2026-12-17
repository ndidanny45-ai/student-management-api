<<<<<<< HEAD
# Student Management System API

PHP 8.2 + MySQL/MariaDB REST API for the ITLAD701 practical assessment.

## Run locally (XAMPP)

1. Start MySQL in XAMPP.
2. Create the database by importing `database/schema.sql` in phpMyAdmin, or run:
   `C:\xampp\mysql\bin\mysql.exe -u root < database/schema.sql`
3. Seed demo accounts: `php database/seed.php`
4. Start the API from this folder: `php -S localhost:8000 -t public`
5. Health check: `GET http://localhost:8000/health`

### Keep the API running after closing the terminal (Windows)

Run PowerShell once from this folder:

```powershell
powershell -ExecutionPolicy Bypass -File .\start-server.ps1
```

The script starts PHP as a hidden background process and leaves it running after
the terminal is closed. Open Swagger at `http://localhost:8000/swagger.html`.
Server output is saved in `logs/php-server.out.log` and errors in
`logs/php-server.err.log`. To stop it later, run:

```powershell
powershell -ExecutionPolicy Bypass -File .\stop-server.ps1
```

To start the API automatically whenever the current Windows user signs in, run
once:

```powershell
powershell -ExecutionPolicy Bypass -File .\install-startup-task.ps1
```

Demo accounts:

- Administrator: `admin@student.local` / `Admin@123`
- Teacher: `teacher@student.local` / `Teacher@123`

## Main endpoints

`POST /auth/register`, `POST /auth/login`, `GET /me`, `GET|POST|PUT|DELETE /students`,
`GET|POST|PUT|DELETE /courses`, `GET|POST /enrollments`, `GET|POST|PUT /grades`.

Send login's token on protected requests as `Authorization: Bearer TOKEN`.
All responses are JSON and use standard status codes: 200, 201, 401, 403, 404, 409 and 422.

## Assessment evidence

The implementation includes password hashing, PDO prepared statements, server-side role checks,
unique enrollment constraints, grade validation, a database schema and a health endpoint.
Use Postman to capture actual request/response screenshots for submission.
=======
# student-management-api
Student Management System API using PHP and MySQL
>>>>>>> ca7e79e38f7d8b8be1d68ede8e57bfeb7502e575
