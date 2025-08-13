# Quick Start Guide

This guide will help you get started with the Task Management API quickly.

## Prerequisites

- PHP 8.2+
- Composer
- SQLite (already configured)

## Setup

1. **Install dependencies:**
   ```bash
   composer install
   ```

2. **Set up environment:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. **Run migrations:**
   ```bash
   php artisan migrate
   ```

4. **Seed sample data (optional):**
   ```bash
   php artisan db:seed --class=TaskSeeder
   ```

5. **Start the development server:**
   ```bash
   php artisan serve
   ```

## Testing the API

### 1. Register a New User

```bash
curl -X POST http://localhost:8000/api/register \
  -H "Content-Type: application/json" \
  -d '{
    "name": "John Doe",
    "email": "john@example.com",
    "password": "password123",
    "password_confirmation": "password123"
  }'
```

### 2. Login (after email verification)

For testing purposes, you can manually verify the email in the database:

```bash
# Update user email verification in SQLite
sqlite3 database/database.sqlite "UPDATE users SET email_verified_at = datetime('now') WHERE email = 'john@example.com';"
```

Then login:

```bash
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "john@example.com",
    "password": "password123"
  }'
```

Save the token from the response for subsequent requests.

### 3. Create a Task

```bash
curl -X POST http://localhost:8000/api/tasks \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN_HERE" \
  -d '{
    "title": "Complete project documentation",
    "description": "Write comprehensive API documentation",
    "due_date": "2025-08-20",
    "priority": "high"
  }'
```

### 4. Get All Tasks

```bash
curl -X GET "http://localhost:8000/api/tasks" \
  -H "Authorization: Bearer YOUR_TOKEN_HERE"
```

### 5. Filter Tasks by Status

```bash
curl -X GET "http://localhost:8000/api/tasks?status=pending&priority=high" \
  -H "Authorization: Bearer YOUR_TOKEN_HERE"
```

### 6. Mark Task as Complete

```bash
curl -X POST http://localhost:8000/api/tasks/1/complete \
  -H "Authorization: Bearer YOUR_TOKEN_HERE"
```

### 7. Get Completed Tasks

```bash
curl -X GET http://localhost:8000/api/tasks/completed/list \
  -H "Authorization: Bearer YOUR_TOKEN_HERE"
```

## Using the Seeded Test User

If you ran the seeder, you can use the test user:

```bash
# Login with test user
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "test@example.com",
    "password": "password"
  }'
```

## Multi-Factor Authentication (MFA)

### Enable MFA

```bash
curl -X POST http://localhost:8000/api/mfa/enable \
  -H "Authorization: Bearer YOUR_TOKEN_HERE"
```

This will return a QR code URL and secret. Use an authenticator app like Google Authenticator to scan the QR code.

### Verify MFA Setup

```bash
curl -X POST http://localhost:8000/api/mfa/verify \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN_HERE" \
  -d '{
    "mfa_code": "123456"
  }'
```

### Login with MFA

Once MFA is enabled, include the MFA code in login requests:

```bash
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "john@example.com",
    "password": "password123",
    "mfa_code": "123456"
  }'
```

## Running Tests

```bash
php artisan test
```

## API Documentation

See `API_DOCUMENTATION.md` for complete API reference.

## Features Implemented

✅ User registration with email verification  
✅ Secure login with password hashing  
✅ Multi-factor authentication (TOTP)  
✅ Task CRUD operations  
✅ Task filtering and sorting  
✅ Task completion tracking  
✅ Priority levels (low, medium, high)  
✅ Due date management  
✅ User-specific task isolation  
✅ Comprehensive test coverage  
✅ API token authentication via Laravel Sanctum  

## Security Features

- Bcrypt password hashing
- API token authentication
- Email verification requirement
- Optional multi-factor authentication
- User data isolation
- Input validation and sanitization
- CSRF protection
- Rate limiting on sensitive endpoints