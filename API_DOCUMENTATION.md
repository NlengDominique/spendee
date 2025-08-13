# Task Management API Documentation

A comprehensive REST API for task management with user authentication and multi-factor authentication (MFA) support.

## Features

- User registration with email verification
- Secure login with optional MFA
- Complete task management (CRUD operations)
- Task filtering and sorting
- Task completion tracking
- Priority levels (low, medium, high)
- Due date management

## Authentication

### Register a New User

```http
POST /api/register
Content-Type: application/json

{
    "name": "John Doe",
    "email": "john@example.com",
    "password": "password123",
    "password_confirmation": "password123"
}
```

**Response:**
```json
{
    "message": "Registration successful. Please check your email to verify your account.",
    "user": {
        "id": 1,
        "name": "John Doe",
        "email": "john@example.com"
    }
}
```

### Login

```http
POST /api/login
Content-Type: application/json

{
    "email": "john@example.com",
    "password": "password123",
    "mfa_code": "123456"  // Optional, required if MFA is enabled
}
```

**Response:**
```json
{
    "user": {
        "id": 1,
        "name": "John Doe",
        "email": "john@example.com",
        "mfa_enabled": false
    },
    "token": "1|abc123..."
}
```

### Logout

```http
POST /api/logout
Authorization: Bearer {token}
```

## Multi-Factor Authentication (MFA)

### Enable MFA

```http
POST /api/mfa/enable
Authorization: Bearer {token}
```

**Response:**
```json
{
    "secret": "JBSWY3DPEHPK3PXP",
    "qr_code_url": "https://chart.googleapis.com/chart?chs=200x200&chld=M|0&cht=qr&chl=otpauth://totp/...",
    "message": "Scan the QR code with your authenticator app and verify with a code to enable MFA"
}
```

### Verify MFA Setup

```http
POST /api/mfa/verify
Authorization: Bearer {token}
Content-Type: application/json

{
    "mfa_code": "123456"
}
```

### Disable MFA

```http
POST /api/mfa/disable
Authorization: Bearer {token}
Content-Type: application/json

{
    "mfa_code": "123456"
}
```

## Task Management

All task endpoints require authentication via Bearer token.

### Create a Task

```http
POST /api/tasks
Authorization: Bearer {token}
Content-Type: application/json

{
    "title": "Complete project documentation",
    "description": "Write comprehensive API documentation",
    "due_date": "2025-08-20",
    "priority": "high"
}
```

**Response:**
```json
{
    "message": "Task created successfully",
    "task": {
        "id": 1,
        "title": "Complete project documentation",
        "description": "Write comprehensive API documentation",
        "due_date": "2025-08-20",
        "priority": "high",
        "status": "pending",
        "completed_at": null,
        "created_at": "2025-08-12T22:37:35.000000Z",
        "updated_at": "2025-08-12T22:37:35.000000Z"
    }
}
```

### Get All Tasks (with filtering and sorting)

```http
GET /api/tasks?status=pending&priority=high&sort_by=due_date&sort_order=asc&per_page=10
Authorization: Bearer {token}
```

**Query Parameters:**
- `status`: Filter by status (`pending`, `completed`)
- `priority`: Filter by priority (`low`, `medium`, `high`)
- `due_date_from`: Filter tasks due from this date
- `due_date_to`: Filter tasks due until this date
- `sort_by`: Sort by field (`created_at`, `due_date`, `priority`, `title`, `status`)
- `sort_order`: Sort order (`asc`, `desc`)
- `per_page`: Number of items per page (default: 15)

### Get a Specific Task

```http
GET /api/tasks/{id}
Authorization: Bearer {token}
```

### Update a Task

```http
PUT /api/tasks/{id}
Authorization: Bearer {token}
Content-Type: application/json

{
    "title": "Updated task title",
    "description": "Updated description",
    "due_date": "2025-08-25",
    "priority": "medium"
}
```

### Delete a Task

```http
DELETE /api/tasks/{id}
Authorization: Bearer {token}
```

### Mark Task as Complete

```http
POST /api/tasks/{id}/complete
Authorization: Bearer {token}
```

### Mark Task as Incomplete

```http
POST /api/tasks/{id}/incomplete
Authorization: Bearer {token}
```

### Get Completed Tasks

```http
GET /api/tasks/completed/list?per_page=10
Authorization: Bearer {token}
```

## Task Priority Levels

- `low`: Low priority tasks
- `medium`: Medium priority tasks (default)
- `high`: High priority tasks

## Task Status

- `pending`: Task is not completed (default)
- `completed`: Task has been completed

## Error Responses

The API returns appropriate HTTP status codes and error messages:

```json
{
    "message": "Error description",
    "errors": {
        "field": ["Validation error message"]
    }
}
```

## Common HTTP Status Codes

- `200`: Success
- `201`: Created
- `400`: Bad Request
- `401`: Unauthorized
- `403`: Forbidden
- `404`: Not Found
- `422`: Validation Error
- `500`: Internal Server Error

## Getting Started

1. Register a new user account
2. Verify your email address
3. Login to get an authentication token
4. (Optional) Enable MFA for enhanced security
5. Start creating and managing your tasks!

## Security Features

- Password hashing using bcrypt
- API token authentication via Laravel Sanctum
- Email verification required for login
- Optional multi-factor authentication (TOTP)
- User-specific task isolation (users can only access their own tasks)