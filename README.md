# Task Management API

A comprehensive REST API for task management built with Laravel 12, featuring user authentication, multi-factor authentication (MFA), and complete task CRUD operations.

## Features

### User Authentication & Security
- ✅ User registration with email verification
- ✅ Secure login with bcrypt password hashing
- ✅ Multi-factor authentication (TOTP) support
- ✅ API token authentication via Laravel Sanctum
- ✅ Email verification requirement for login
- ✅ Password reset functionality

### Task Management
- ✅ Create, read, update, and delete tasks
- ✅ Task filtering by status, priority, and due date
- ✅ Task sorting by multiple criteria
- ✅ Mark tasks as complete/incomplete
- ✅ Priority levels (low, medium, high)
- ✅ Due date management
- ✅ Task completion tracking with timestamps
- ✅ User-specific task isolation

### Additional Features
- ✅ Comprehensive test coverage
- ✅ API documentation
- ✅ Postman collection for easy testing
- ✅ Database seeding for sample data
- ✅ Factory classes for testing
- ✅ Input validation and error handling

## Quick Start

1. **Clone and setup:**
   ```bash
   git clone <repository-url>
   cd task-management-api
   composer install
   cp .env.example .env
   php artisan key:generate
   ```

2. **Run migrations and seed data:**
   ```bash
   php artisan migrate
   php artisan db:seed --class=TaskSeeder
   ```

3. **Start the development server:**
   ```bash
   php artisan serve
   ```

4. **Run tests:**
   ```bash
   php artisan test
   ```

## Documentation

- **[Quick Start Guide](QUICK_START.md)** - Get up and running quickly
- **[API Documentation](API_DOCUMENTATION.md)** - Complete API reference
- **[Postman Collection](Task_Management_API.postman_collection.json)** - Import into Postman for testing

## API Endpoints

### Authentication
- `POST /api/register` - Register a new user
- `POST /api/login` - Login user
- `POST /api/logout` - Logout user

### Multi-Factor Authentication
- `POST /api/mfa/enable` - Enable MFA
- `POST /api/mfa/verify` - Verify MFA setup
- `POST /api/mfa/disable` - Disable MFA

### Task Management
- `GET /api/tasks` - Get all tasks (with filtering/sorting)
- `POST /api/tasks` - Create a new task
- `GET /api/tasks/{id}` - Get a specific task
- `PUT /api/tasks/{id}` - Update a task
- `DELETE /api/tasks/{id}` - Delete a task
- `POST /api/tasks/{id}/complete` - Mark task as complete
- `POST /api/tasks/{id}/incomplete` - Mark task as incomplete
- `GET /api/tasks/completed/list` - Get completed tasks

## Technology Stack

- **Framework:** Laravel 12
- **Authentication:** Laravel Sanctum
- **Database:** SQLite (configurable)
- **MFA:** Google2FA
- **Testing:** Pest/PHPUnit
- **PHP Version:** 8.2+

## Security Features

- Password hashing using bcrypt
- API token authentication
- Email verification requirement
- Optional multi-factor authentication (TOTP)
- User data isolation
- Input validation and sanitization
- CSRF protection
- Rate limiting on sensitive endpoints

## Testing

The project includes comprehensive test coverage:

```bash
# Run all tests
php artisan test

# Run specific test suites
php artisan test --filter=TaskApiTest
php artisan test --filter=AuthApiTest
```

## Sample Usage

### Register and Login
```bash
# Register
curl -X POST http://localhost:8000/api/register \
  -H "Content-Type: application/json" \
  -d '{"name":"John Doe","email":"john@example.com","password":"password123","password_confirmation":"password123"}'

# Login (after email verification)
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email":"john@example.com","password":"password123"}'
```

### Create and Manage Tasks
```bash
# Create a task
curl -X POST http://localhost:8000/api/tasks \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -d '{"title":"Complete documentation","description":"Write API docs","due_date":"2025-08-20","priority":"high"}'

# Get tasks with filtering
curl -X GET "http://localhost:8000/api/tasks?status=pending&priority=high" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

## Database Schema

### Users Table
- `id`, `name`, `email`, `password`
- `email_verified_at`, `mfa_enabled`, `mfa_secret`
- `created_at`, `updated_at`

### Tasks Table
- `id`, `user_id`, `title`, `description`
- `due_date`, `priority`, `status`, `completed_at`
- `created_at`, `updated_at`

## Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Add tests for new functionality
5. Ensure all tests pass
6. Submit a pull request

## License

This project is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
