# Full Stack PHP Authentication System

Developer: Suman Panigrahi  
GitHub: [suman1406](https://github.com/suman1406)  
Portfolio: [sumanpanigrahi.vercel.app](https://sumanpanigrahi.vercel.app)

## Project Overview

This project is a complete authentication and profile management system built for the GUVI internship evaluation. The application follows the required flow:

Register -> Login -> Profile

Authentication data is stored in MySQL, profile data is stored in MongoDB, and active login sessions are stored in Redis. The browser keeps only the secure session token in localStorage. PHP sessions and cookies are not used.

## Features

- User registration with full name, email, and hashed password
- Duplicate email validation
- Login with `password_verify()`
- Secure random session token generation using `random_bytes()`
- Redis-backed session storage with expiration
- Protected profile page
- Profile fetch and update with MongoDB
- Frontend and backend validation
- JSON responses with proper HTTP status codes
- jQuery AJAX for every backend interaction
- Responsive Bootstrap 5 UI
- Logout with Redis session deletion

## Tech Stack

- Frontend: HTML5, Bootstrap 5, CSS, JavaScript, jQuery
- Backend: PHP 8+
- Authentication database: MySQL
- Profile database: MongoDB
- Session store: Redis

## Folder Structure

```text
project/
  assets/
    css/
      style.css
    js/
      register.js
      login.js
      profile.js
  php/
    config.php
    db_mysql.php
    db_mongo.php
    redis.php
    register.php
    login.php
    get_profile.php
    update_profile.php
    logout.php
    auth.php
  index.html
  register.html
  login.html
  profile.html
  README.md
  database/
    mysql_schema.sql
    mongodb_sample.json
  .env.example
```

## Installation

1. Copy `.env.example` to `.env`.
2. Update `.env` with local MySQL, MongoDB, and Redis values.
3. Place the `project` folder inside the Apache document root, such as `xampp/htdocs/guvi/project`.
4. Start Apache, MySQL, MongoDB, and Redis.
5. Open `http://localhost/guvi/project/index.html`.

## MySQL Setup

Import the schema:

```sql
SOURCE C:/Projects_External/Guvi/project/database/mysql_schema.sql;
```

The `users` table stores:

- `full_name`
- `email`
- `password_hash`
- timestamps

All SQL queries in the PHP source use prepared statements through PDO.

## MongoDB Setup

Create the profile database and unique index:

```javascript
use guvi_profiles
db.user_profiles.createIndex({ user_id: 1 }, { unique: true, name: "user_profiles_user_id_unique" })
```

Profile documents contain:

- Full Name
- Age
- Date of Birth
- Contact Number
- Address
- Bio
- Profile Photo URL

The file `database/mongodb_sample.json` documents the collection and a realistic sample document for Suman Panigrahi.

## Redis Setup

Start Redis locally and confirm it is listening on the configured host and port:

```bash
redis-cli ping
```

Expected response:

```text
PONG
```

The application stores sessions as:

```text
session:{sessionToken} -> userId
```

The key expires based on `SESSION_TOKEN_TTL`.

## Apache and XAMPP Setup

1. Install PHP 8+ with PDO MySQL, MongoDB, and Redis extensions enabled.
2. In XAMPP, copy the project folder to `htdocs/guvi/project`.
3. Start Apache and MySQL from the XAMPP control panel.
4. Start MongoDB and Redis from their local services or terminal commands.
5. Confirm PHP extensions are enabled with:

```bash
php -m
```

Required modules include:

- `pdo_mysql`
- `mongodb`
- `redis`

## How To Run

1. Visit `index.html`.
2. Register a new user.
3. Login using the registered email and password.
4. Update profile information on `profile.html`.
5. Logout from the dashboard navbar.

## Deployment

For free hosting, use the AWS EC2 deployment path documented in `../DEPLOYMENT_AWS.md`. The deployment script installs Apache, PHP, MySQL, MongoDB, and Redis on one small EC2 instance and keeps credentials in the generated production `.env` file.

## Screenshots

Capture these screens after running locally:

- Register page
- Login page
- Profile dashboard
- Successful profile update alert

## Security Notes

- Passwords are hashed with `password_hash()`.
- Passwords are validated with `password_verify()`.
- MySQL queries use prepared statements only.
- Redis session tokens are generated with secure random bytes.
- Protected requests require an `X-Session-Token` header.
- Frontend stores only `session_token` in localStorage.
- PHP sessions and cookies are not used.
- JSON responses never echo plain text.
- User-facing text is rendered through safe DOM APIs such as `.text()` and `.val()`.

## Future Improvements

- Add email verification.
- Add password reset using expiring one-time tokens.
- Add profile photo upload to object storage.
- Add audit logs for login and profile update events.
- Add rate limiting for login attempts.

## Final Verification Checklist

- Register works
- Login works
- Password hashing works
- MySQL stores authentication
- MongoDB stores profile
- Redis stores sessions
- localStorage stores token
- AJAX only
- Bootstrap responsive
- Prepared statements only
- Clean folder structure
- No unfinished stubs
- No unresolved task comments
- No fake implementations
- No hardcoded credentials
