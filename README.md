# GUVI Internship - Full Stack Authentication System

**Developer:** Suman Panigrahi  
**GitHub:** suman1406  
**Portfolio:** sumanpanigrahi.vercel.app

---

## Project Overview

A complete authentication and profile management system built for the GUVI internship evaluation. The application implements a secure Register → Login → Profile flow with proper separation of concerns across frontend and backend, utilizing multiple database technologies.

**Live Deployment:** Deployed on AWS EC2 (IP redacted for security)

---

## Features

### Authentication
- ✅ User registration with email and password
- ✅ Password hashing using `password_hash()` with PASSWORD_DEFAULT algorithm
- ✅ Duplicate email validation before registration
- ✅ Secure login with `password_verify()`
- ✅ Session token generation using `random_bytes(32)`
- ✅ Redis-backed session storage with 1-hour TTL

### Frontend
- ✅ jQuery AJAX for all backend interactions (no form submission)
- ✅ Browser localStorage for session token (no PHP sessions or cookies)
- ✅ Bootstrap 5 responsive design (mobile, tablet, desktop)
- ✅ Frontend validation (email, password, phone, age, DOB, URL)
- ✅ Loading spinners and user feedback messages

### Profile Management
- ✅ Fetch user profile from MongoDB
- ✅ Update profile with validation
- ✅ Fields: Full Name, Age, DOB, Contact, Address, Bio, Photo URL
- ✅ Protected endpoints (require session token)
- ✅ Auto-hide developer placeholder when real data is saved

### Security
- ✅ Prepared statements only (no SQL injection)
- ✅ Password hashing (never stored in plain text)
- ✅ Session validation on every request
- ✅ Proper HTTP status codes (200, 201, 401, 409, 422, 500)
- ✅ JSON responses only (no plain text output)
- ✅ Synchronous auth redirect to prevent unauthorized page render

---

## Tech Stack

### Frontend
- **HTML5** - Semantic markup
- **CSS3** - Responsive styling
- **Bootstrap 5** - Grid system and components
- **JavaScript (Vanilla)** - DOM manipulation
- **jQuery 3.7.1** - AJAX requests

### Backend
- **PHP 8.5** - Server logic
- **MySQL 8.4** - User authentication
- **MongoDB 8.0** - Profile storage
- **Redis 8.0** - Session management

### Infrastructure
- **Apache 2.4** - Web server
- **Ubuntu 26.04 (Resolute)** - Operating system
- **AWS EC2** - Cloud hosting

---

## Architecture & Data Flow

### Registration Flow
```
1. User fills registration form (Full Name, Email, Password)
2. Frontend validates inputs
3. jQuery AJAX POST to /php/register.php
4. Backend validates inputs again
5. Check for duplicate email in MySQL
6. Hash password with password_hash()
7. Insert user record in MySQL
8. Return success message
9. User redirected to login page
```

### Login Flow
```
1. User enters email and password
2. Frontend validates inputs
3. jQuery AJAX POST to /php/login.php
4. Backend validates inputs again
5. Query MySQL for user by email
6. Verify password with password_verify()
7. Generate session token with random_bytes(32)
8. Store token→user_id in Redis with TTL=3600s
9. Return token to frontend
10. Frontend stores token in localStorage
11. Redirect to profile page
```

### Profile Flow
```
1. User accesses profile.html
2. Synchronous session check in page <head>
   - If no token in localStorage → redirect to login
3. Page loads profile form
4. jQuery AJAX GET to /php/get_profile.php with token in header
5. Backend validates token against Redis
6. Query MongoDB for user profile
7. Display existing profile data (or developer placeholder)
8. User updates form and submits
9. jQuery AJAX POST to /php/update_profile.php with token
10. Backend validates inputs and token
11. MongoDB upsert profile document
12. Hide developer placeholder badge
13. Show success message
```

### Session Validation Flow
```
1. Frontend sends X-Session-Token header
2. Backend auth.php retrieves token from header
3. Query Redis for token key
4. If found → get user_id
5. If not found or expired → return 401 Unauthorized
6. Logout deletes token from Redis
```

---

## Folder Structure

```
project/
├── assets/
│   ├── css/
│   │   └── style.css              # All styling
│   └── js/
│       ├── register.js             # Registration logic
│       ├── login.js                # Login logic
│       └── profile.js              # Profile management
├── php/
│   ├── config.php                  # Environment variables loader
│   ├── db_mysql.php                # MySQL connection & helpers
│   ├── db_mongo.php                # MongoDB connection & helpers
│   ├── redis.php                   # Redis connection & helpers
│   ├── auth.php                    # Session validation middleware
│   ├── register.php                # Registration endpoint
│   ├── login.php                   # Login endpoint
│   ├── get_profile.php             # Profile fetch endpoint
│   ├── update_profile.php          # Profile update endpoint
│   └── logout.php                  # Logout endpoint
├── database/
│   ├── mysql_schema.sql            # MySQL table definitions
│   └── mongodb_sample.json         # MongoDB sample data
├── index.html                      # Landing page
├── register.html                   # Registration page
├── login.html                      # Login page
├── profile.html                    # Profile/Dashboard page
├── .env.example                    # Environment template
└── README.md                       # This file
```

---

## Installation & Setup

### Prerequisites
- PHP 8.5+ with extensions: pdo_mysql, redis, mongodb
- MySQL 8.0+
- MongoDB 8.0+
- Redis 8.0+
- Apache with mod_rewrite

### Local Development Setup

#### 1. Clone Repository
```bash
git clone https://github.com/suman1406/guvi-auth-system.git
cd guvi-auth-system/project
```

#### 2. Configure Environment
```bash
cp .env.example .env
```

Edit `.env`:
```
APP_ENV=development
APP_BASE_URL=http://localhost/guvi-auth

MYSQL_HOST=127.0.0.1
MYSQL_PORT=3306
MYSQL_DATABASE=guvi_auth
MYSQL_USERNAME=guvi_user
MYSQL_PASSWORD=your_password
MYSQL_CHARSET=utf8mb4

MONGODB_URI=mongodb://127.0.0.1:27017
MONGODB_DATABASE=guvi_profiles
MONGODB_PROFILE_COLLECTION=user_profiles

REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_PASSWORD=
REDIS_DATABASE=0
SESSION_TOKEN_TTL=3600
```

#### 3. MySQL Setup
```bash
# Create database and user
mysql -u root -p <<EOF
CREATE DATABASE guvi_auth CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'guvi_user'@'localhost' IDENTIFIED BY 'your_password';
GRANT ALL PRIVILEGES ON guvi_auth.* TO 'guvi_user'@'localhost';
FLUSH PRIVILEGES;
EOF

# Import schema
mysql -u guvi_user -p guvi_auth < database/mysql_schema.sql
```

#### 4. MongoDB Setup
```bash
# Create database and index
mongosh <<EOF
use guvi_profiles
db.user_profiles.createIndex({ user_id: 1 }, { unique: true, name: "user_profiles_user_id_unique" })
EOF
```

#### 5. Redis Setup
```bash
# Start Redis server
redis-server
```

#### 6. Apache Setup
Create virtual host configuration:
```apache
<VirtualHost *:80>
    ServerName localhost
    DocumentRoot /var/www/html
    
    <Directory /var/www/html>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Enable mod_rewrite:
```bash
a2enmod rewrite
systemctl reload apache2
```

---

## Database Schemas

### MySQL: users Table
```sql
CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### MongoDB: user_profiles Collection
```javascript
{
    "_id": ObjectId,
    "user_id": 1,                    // Unique index
    "full_name": "Suman Panigrahi",
    "age": 25,
    "date_of_birth": "2001-01-15",
    "contact_number": "9876543210",
    "address": "123 Main St, City",
    "bio": "Full stack developer...",
    "profile_photo_url": "https://...",
    "created_at": ISODate(),
    "updated_at": ISODate()
}
```

### Redis: Session Storage
```
Key: session_token:<32-byte-hex-token>
Value: <user_id>
TTL: 3600 seconds (1 hour)

Example:
Key: session_token:e4af9c2b1d8e7f3a9c5b2e1d8f7a3c9e
Value: 1
```

---

## API Endpoints

### Public Endpoints

#### Register User
```
POST /php/register.php
Content-Type: application/json

{
    "full_name": "John Doe",
    "email": "john@example.com",
    "password": "SecurePass123"
}

Response 201:
{
    "success": true,
    "message": "Registration successful."
}

Response 409:
{
    "success": false,
    "message": "Email already exists."
}
```

#### Login User
```
POST /php/login.php
Content-Type: application/json

{
    "email": "john@example.com",
    "password": "SecurePass123"
}

Response 200:
{
    "success": true,
    "message": "Login successful.",
    "token": "e4af9c2b1d8e7f3a9c5b2e1d8f7a3c9e",
    "user": {
        "id": 1,
        "full_name": "John Doe",
        "email": "john@example.com"
    }
}

Response 401:
{
    "success": false,
    "message": "Invalid email or password."
}
```

### Protected Endpoints (Require X-Session-Token Header)

#### Get Profile
```
GET /php/get_profile.php
Header: X-Session-Token: <token>

Response 200:
{
    "success": true,
    "profile": {
        "full_name": "John Doe",
        "age": 25,
        "date_of_birth": "2001-01-15",
        "contact_number": "9876543210",
        "address": "123 Main St, City",
        "bio": "Full stack developer",
        "profile_photo_url": "https://..."
    }
}

Response 401:
{
    "success": false,
    "message": "Unauthorized"
}
```

#### Update Profile
```
POST /php/update_profile.php
Header: X-Session-Token: <token>
Content-Type: application/json

{
    "full_name": "John Doe",
    "age": 25,
    "date_of_birth": "2001-01-15",
    "contact_number": "9876543210",
    "address": "123 Main St, City",
    "bio": "Full stack developer",
    "profile_photo_url": "https://..."
}

Response 200:
{
    "success": true,
    "message": "Profile updated successfully."
}

Response 422:
{
    "success": false,
    "message": "Validation error message"
}
```

#### Logout
```
POST /php/logout.php
Header: X-Session-Token: <token>

Response 200:
{
    "success": true,
    "message": "Logout successful."
}
```

---

## Deployment (AWS EC2)

### Environment: Ubuntu 26.04 LTS
- **Instance Type:** EC2 t3.micro or larger
- **Storage:** 20GB EBS
- **Network:** Public IP with HTTP (port 80) allowed

### Automated Deployment

1. **Create deployment package:**
```bash
# Compress project and deploy scripts
Compress-Archive -Path .\project, .\deploy -DestinationPath guvi-auth-deploy.zip
```

2. **Upload to EC2:**
```bash
scp -i key.pem guvi-auth-deploy.zip ubuntu@<EC2_IP>:/tmp/
```

3. **SSH and execute installer:**
```bash
ssh -i key.pem ubuntu@<EC2_IP> "unzip -o /tmp/guvi-auth-deploy.zip -d /tmp/guvi && \
  chmod +x /tmp/guvi/deploy/aws/install-on-ubuntu.sh && \
  sudo APP_SOURCE_DIR=/tmp/guvi/project /tmp/guvi/deploy/aws/install-on-ubuntu.sh"
```

### What the Installer Does
- Updates system packages
- Installs Apache, PHP 8.5, MySQL, Redis, MongoDB
- Loads PHP extensions (pdo_mysql, redis, mongodb)
- Creates MySQL database and user
- Creates MongoDB index
- Copies application to `/var/www/html/guvi-auth/`
- Sets permissions (www-data owner)
- Generates .env with random MySQL password
- Enables Apache mod_rewrite
- Reloads Apache

### Post-Deployment Verification
```bash
# Check services status
systemctl status apache2 mysql redis-server mongod

# Verify PHP extensions
php -m | grep -E 'pdo_mysql|redis|mongodb'

# Test application
curl http://<EC2_IP>/guvi-auth/index.html
```

---

## Security Features

### Password Security
- ✅ Uses `password_hash($password, PASSWORD_DEFAULT)`
- ✅ PASSWORD_DEFAULT uses bcrypt with cost factor 10
- ✅ `password_verify()` used for login validation
- ✅ Never stores or logs plain text passwords

### Database Security
- ✅ All MySQL queries use prepared statements
- ✅ Parameter binding prevents SQL injection
- ✅ No raw SQL string interpolation
- ✅ MongoDB driver handles escaping

### Session Security
- ✅ 32-byte random token (256-bit entropy)
- ✅ Stored only in Redis (not on disk)
- ✅ 1-hour TTL automatic expiration
- ✅ No PHP sessions or cookies
- ✅ Frontend stores token in localStorage only
- ✅ Token sent in X-Session-Token header (not URL)

### Frontend Security
- ✅ Input validation before submission
- ✅ Synchronous auth check prevents unauthorized render
- ✅ XSS protection through jQuery methods
- ✅ CSRF protection not needed (stateless API)

### Validation
- ✅ Frontend: HTML5 validation + JavaScript checks
- ✅ Backend: Server-side validation on every request
- ✅ Email format validation
- ✅ Password minimum 8 characters
- ✅ Phone number: 10 digits, starts with 6-9 (Indian format)
- ✅ Age: 1-120 range
- ✅ DOB: Not in future
- ✅ URL: Valid URL format

---

## Code Quality

### Standards
- ✅ Meaningful variable names (`$userEmail`, `$hashedPassword`, `$sessionToken`)
- ✅ No TODOs or placeholder code
- ✅ No hardcoded credentials
- ✅ Proper separation of concerns
- ✅ DRY principle (no duplicate logic)
- ✅ Reusable helper functions
- ✅ Production-quality code

### File Organization
- ✅ HTML separate from CSS/JS/PHP
- ✅ CSS in single file (`assets/css/style.css`)
- ✅ JavaScript in separate files per page
- ✅ PHP logic separated by responsibility
- ✅ Configuration in `config.php`
- ✅ Database functions in respective files
- ✅ Auth logic centralized in `auth.php`

### Error Handling
- ✅ Try-catch for database operations
- ✅ Proper exception logging
- ✅ User-friendly error messages
- ✅ HTTP status codes for every scenario
- ✅ JSON error responses

---

## Testing

### Manual Testing Checklist

#### Registration
- [ ] Valid registration creates user in MySQL
- [ ] Duplicate email rejected with 409
- [ ] Password is hashed (not plain text)
- [ ] Validation errors return 422
- [ ] Success redirects to login

#### Login
- [ ] Valid credentials return token
- [ ] Invalid credentials return 401
- [ ] Token stored in localStorage
- [ ] Token format is 64-char hex
- [ ] Redirect to profile on success

#### Profile
- [ ] Unauthorized access redirects immediately
- [ ] Authorized users see profile form
- [ ] Developer placeholder badge shown when empty
- [ ] Update saves to MongoDB
- [ ] Badge hides after real data saved
- [ ] Logout clears token from Redis

#### Validation
- [ ] Email validation works
- [ ] Password minimum 8 chars
- [ ] Phone number pattern enforced
- [ ] Age range 1-120 enforced
- [ ] DOB cannot be in future
- [ ] URL validation works

---

## Known Issues & Resolutions

### Issue 1: Profile Page Rendering Before Auth Check ✅ FIXED
**Problem:** Unauthorized users saw developer placeholder before redirect
**Solution:** Added synchronous session check in page `<head>`
**Status:** Deployed and verified

### Issue 2: .local/ Directory Not Ignored ✅ FIXED
**Problem:** SSH key files were in git tracking
**Solution:** Fixed .gitignore pattern from `./local/*` to `.local/`
**Status:** Committed and verified

---

## Future Improvements

- [ ] Add email verification on registration
- [ ] Implement password reset via email
- [ ] Add profile photo upload to cloud storage (S3)
- [ ] Implement refresh token for extended sessions
- [ ] Add two-factor authentication
- [ ] Rate limiting on login attempts
- [ ] User activity logging
- [ ] Admin dashboard for user management
- [ ] Advanced profile search
- [ ] Social login (Google, GitHub)

---

## Support & Contact

**Developer:** Suman Panigrahi  
**GitHub:** suman1406  
**Portfolio:** sumanpanigrahi.vercel.app

For issues, refer to project documentation.

---

## License

This project is built for GUVI internship evaluation. All rights reserved.

---

**Last Updated:** June 29, 2026  
**Status:** Production Ready ✅

## Engineering summary

The evaluation project separates authentication records (MySQL), profile records (MongoDB), and expiring sessions (Redis). It uses PHP/PDO prepared statements and password hashing, jQuery JSON requests, and a responsive Bootstrap interface.

For a local run, start from [project/.env.example](project/.env.example), [project/README.md](project/README.md), and the [deployment guide](DEPLOYMENT_AWS.md). Use a dedicated test database and synthetic profile records. Historic demo deployment details do not imply current service availability. Browser-local token storage and CORS/session handling require review before using the app with real user data.
