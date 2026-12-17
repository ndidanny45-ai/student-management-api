# Student Management System API

## Final Technical Report

**Module:** API Development (ITLAD701)  
**Institution:** Rwanda Polytechnic - Kigali College  
**Project type:** Individual practical project  
**Technology:** PHP 8.2, MySQL/MariaDB, PDO, REST, Swagger/OpenAPI  
**Student:** ______________________________  
**Registration number:** __________________  
**Submission date:** _______________________

---

## 1. Executive summary

The Student Management System API is a RESTful backend for managing student
profiles, courses, enrolments and grades. The system uses PHP 8.2 and MySQL,
returns JSON responses, documents its endpoints with Swagger/OpenAPI and applies
authentication and server-side role-based authorization.

The implemented system supports three roles:

- **Administrator:** manages students and courses and can view system records.
- **Teacher:** views permitted academic records and records grades.
- **Student:** views only the student's own profile, enrolments and grades.

The API was tested locally through Swagger UI at
`http://localhost:8000/swagger.html`. The database health check, login, access
control, student listing, enrolment uniqueness and grade validation were tested
with actual requests.

## 2. Problem statement

Managing academic information in spreadsheets or disconnected records can cause
duplicate student records, slow retrieval, inconsistent updates and difficulty
tracking enrolments and grades. This project provides a central relational
database and a controlled REST API so that authorized users can access consistent
academic information.

## 3. Objectives

### 3.1 Main objective

To design, develop, secure, document and test a RESTful Student Management
System API using PHP and MySQL.

### 3.2 Specific objectives

1. Create and maintain student records.
2. Create and maintain course records.
3. Enrol students in courses.
4. Record and retrieve grades.
5. Authenticate users and enforce role-based access control.
6. Validate incoming data and return meaningful HTTP status codes.
7. Document and demonstrate the API through Swagger/OpenAPI.

## 4. System scope

The implemented scope covers users, students, courses, enrolments and grades.
It does not cover finance, attendance, timetabling, learning management or
external institutional integrations.

## 5. Technology stack

| Technology | Use |
|---|---|
| PHP 8.2 | Backend language and HTTP routing |
| MySQL/MariaDB | Relational data storage |
| PDO | Prepared database access |
| JSON | API request and response format |
| Swagger UI/OpenAPI | Interactive API documentation and testing |
| XAMPP/local PHP server | Local execution environment |
| PowerShell | Server startup and maintenance scripts |

## 6. Functional requirements and implementation

| Requirement | Implementation status |
|---|---|
| User login | Implemented through `POST /auth/login` |
| Student creation and listing | Implemented; creation restricted to administrators |
| Student update and deactivation | Implemented through `PUT` and `DELETE /students/{id}` |
| Course management | Implemented through `/courses` |
| Course enrolment | Implemented through `/enrollments` |
| Duplicate enrolment prevention | Implemented using a database unique constraint |
| Grade creation and update | Implemented through `/grades` |
| Grade range validation | Scores must be between 0 and 100 |
| Student data privacy | Students receive only their permitted records |
| JSON API responses | Implemented consistently through the API response helper |
| API documentation | Implemented with Swagger UI and OpenAPI |

## 7. Database design

The database is named `student_management_api` and contains the following
tables:

| Table | Purpose | Important constraints |
|---|---|---|
| `users` | Login accounts and roles | Unique email; controlled role values |
| `students` | Student academic profiles | Unique user and student number; user foreign key |
| `courses` | Course catalogue | Unique course code; credits between 1 and 30 |
| `enrollments` | Student-course registrations | Foreign keys; unique student/course pair |
| `grades` | Results for enrolments | One grade per enrolment; score between 0 and 100 |
| `api_tokens` | Active bearer tokens | Hashed token; expiry time; user foreign key |

### 7.1 Relationships

- One user can have one student profile.
- One student can have many enrolments.
- One course can have many enrolments.
- One enrolment belongs to one student and one course.
- One enrolment can have one current grade.

The executable schema is available in [database/schema.sql](database/schema.sql).

## 8. REST API design

Base URL: `http://localhost:8000`

| Method | Endpoint | Purpose | Access |
|---|---|---|---|
| POST | `/auth/login` | Authenticate a user and issue a token | Public |
| POST | `/auth/register` | Create a user account | Controlled |
| GET | `/me` | View the authenticated user | Authenticated |
| GET | `/students` | List permitted students | Authenticated |
| POST | `/students` | Create a student | Administrator |
| PUT | `/students/{id}` | Update a student | Administrator |
| DELETE | `/students/{id}` | Deactivate a student | Administrator |
| GET | `/courses` | List or view courses | Authenticated |
| POST | `/courses` | Create a course | Administrator |
| PUT | `/courses/{id}` | Update a course | Administrator |
| DELETE | `/courses/{id}` | Delete a course | Administrator |
| GET | `/enrollments` | List permitted enrolments | Authenticated |
| POST | `/enrollments` | Enrol a student | Administrator/Teacher |
| GET | `/grades` | List permitted grades | Authenticated |
| POST | `/grades` | Create or save a grade | Administrator/Teacher |
| PUT | `/grades/{id}` | Update a grade | Administrator/Teacher |
| GET | `/health` | Check API and database status | Public |

## 9. Authentication and authorization

The login endpoint returns a bearer token. Protected requests use:

```text
Authorization: Bearer TOKEN
```

Passwords are stored using PHP `password_hash()` and checked using
`password_verify()`. Tokens are stored as SHA-256 hashes with expiry times.
Every protected request is checked on the server; hiding a Swagger or dashboard
button is not used as authorization.

### Demo accounts

| Role | Email | Password |
|---|---|---|
| Administrator | `admin@student.local` | `Admin@123` |
| Teacher | `teacher@student.local` | `Teacher@123` |
| Student | `student01@student.local` | `Student@123` |

## 10. Swagger/OpenAPI documentation

Swagger UI is available at:

`http://localhost:8000/swagger.html`

The OpenAPI specification is served from:

`http://localhost:8000/openapi.yaml`

Request examples are pre-filled for login, student creation, course creation,
enrolment and grade creation. The Swagger page is configured so the user can
click **Execute** directly. Protected endpoints require the token returned by
`POST /auth/login`; in the Authorize box, paste only the value of `data.token`.

## 11. Testing and evidence

Tests were executed against the running local API. The following results are
actual observed results.

| Test | Request/action | Expected result | Observed result |
|---|---|---|---|
| Health | `GET /health` | API and database available | **200**, database connected |
| Admin login | Valid administrator credentials | Token returned | **200**, token returned |
| Student login | Valid student credentials | Student token returned | **200**, role `student` |
| Protected route without token | `GET /students` | Authentication required | **401** |
| Student list | Admin `GET /students` | Student records returned | **200**, 11 records |
| Student creates student | Student token + `POST /students` | Permission denied | **403** |
| Teacher enrolment | Teacher `POST /enrollments` | Enrolment created | **201** |
| Duplicate enrolment | Same student and course again | Conflict rejected | **409** |
| Invalid grade | `score: 120` | Validation rejected | **422** |
| Valid grade | `score: 85` | Grade saved | **201** |
| Student grade access | Student `GET /grades` | Own permitted grade returned | **200**, one grade returned |

### 11.1 Example successful login request

```json
{
  "email": "student01@student.local",
  "password": "Student@123"
}
```

### 11.2 Example student creation request

```json
{
  "full_name": "Daniel Kambanda",
  "email": "student123@student.local",
  "password": "Student@123",
  "student_number": "STU-012",
  "department": "Information Technology",
  "level": "Level 7"
}
```

### 11.3 Representative error responses

Unauthenticated request:

```json
{
  "success": false,
  "message": "Authentication required.",
  "data": null
}
```

Insufficient permission:

```json
{
  "success": false,
  "message": "You are not allowed to perform this action.",
  "data": null
}
```

### 11.4 Evidence to attach

The final submission should include screenshots of:

1. Swagger UI and the `/health` response.
2. Successful administrator login showing a token.
3. Successful student listing.
4. Successful student creation using an administrator token.
5. A `401` response without authentication.
6. A `403` response using a student token for an administrator action.
7. A `409` duplicate enrolment response.
8. A `422` invalid grade response.
9. A successful grade response.
10. The database tables in phpMyAdmin or another database tool.

## 12. Security and quality evidence

- Passwords are hashed and never returned in API responses.
- PDO prepared statements are used for user-supplied database values.
- Role checks are performed server-side.
- Email, required fields, role values and score ranges are validated.
- Foreign keys and unique constraints protect database integrity.
- Technical exceptions are logged while clients receive a generic 500 message.
- CORS and HTTP method headers are configured for the local demonstration.

## 13. Deployment and operation

The current deployment is a local demonstration deployment. The API runs with
PHP's local server and uses MySQL/MariaDB.

To start the API in the background on Windows:

```powershell
powershell -ExecutionPolicy Bypass -File .\start-server.ps1
```

The startup task `StudentManagementApi` is configured to start the API when the
current Windows user signs in. Swagger can then be opened at
`http://localhost:8000/swagger.html`.

Production deployment still requires HTTPS, restricted CORS, a restricted
database user, environment-based secrets, backups and a real public deployment
URL. No public deployment URL is claimed in this report.

## 14. Demonstration sequence for the teacher

1. Explain the problem and objectives.
2. Show the database schema and relationships.
3. Open Swagger UI and run `/health`.
4. Login as administrator and explain the bearer token.
5. Use the administrator token to list and create a student.
6. Login as teacher and demonstrate enrolment and grade creation.
7. Attempt an administrator action using a student token and show `403`.
8. Repeat an enrolment and show `409` duplicate protection.
9. Submit a score above 100 and show `422` validation.
10. Login as a student and show that only the student's permitted records are visible.
11. Explain password hashing, prepared statements and database constraints.
12. Conclude with Swagger documentation and the local operation procedure.

## 15. Conclusion

The implemented Student Management System API meets the main practical
requirements for a PHP/MySQL REST API: relational data management,
authentication, role-based authorization, validation, database integrity,
documentation and tested JSON responses. The actual test evidence demonstrates
both successful operations and representative security and validation failures.

Before submission, the student should add their name and registration number,
insert screenshots in the evidence section, and confirm any teacher-specific
formatting or marking requirements.

