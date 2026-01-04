# Laravel 12 Enterprise API Starter Kit

A professional, secure, and highly maintainable modular API starter kit built on **Laravel 12**, designed for organizations of all sizes.

## 🚀 Features

### Core Architecture
- **Modular Design** - Self-contained modules with their own controllers, services, repositories, models, and migrations
- **Clean Architecture** - Repository pattern, service layer, DTOs for separation of concerns
- **API Versioning** - Built-in support for /api/v1/, /api/v2/ versioning
- **UUID Primary Keys** - Secure, non-sequential identifiers

### Security
- **Multi-Layer Security Stack** - Rate limiting, security headers, request tracking
- **Sanctum Authentication** - Token-based API authentication with abilities/scopes
- **RBAC** - Role-based access control with Spatie Permission
- **Strong Password Policy** - Enforced password complexity requirements
- **Two-Factor Authentication Ready** - 2FA infrastructure built-in
- **Security Headers** - XSS, CSRF, clickjacking protection
- **Activity Logging** - Complete audit trail with Spatie ActivityLog

### Developer Experience
- **Module Generator** - `php artisan make:module` command
- **Standardized Responses** - Consistent JSON API responses
- **Auto API Documentation** - Scramble for OpenAPI/Swagger docs
- **Comprehensive Logging** - Separate channels for API, security, and general logs

## 📦 Modules

| Module | Description |
|--------|-------------|
| **Core** | Base abstractions (Controller, Service, Repository, Request, Resource) |
| **Auth** | Authentication (login, register, password reset, logout) |
| **User** | User management with CRUD operations |
| **Role** | Role and permission management (RBAC) |
| **Audit** | Activity logging and audit trails |

## 🛠️ Installation

### Prerequisites
- PHP 8.2+
- Composer
- MySQL 8.0+ or PostgreSQL 14+
- Redis (optional, for caching)

### Setup

```bash
# Clone the repository
git clone <your-repo-url> api-starter
cd api-starter

# Install dependencies
composer install

# Copy environment file
cp .env.example .env

# Generate application key
php artisan key:generate

# Configure your database in .env, then run migrations
php artisan migrate

# Seed roles, permissions, and admin users
php artisan db:seed

# Start the development server
php artisan serve
```

## 🔐 Default Users

After seeding, you'll have these test accounts:

| Email | Password | Role |
|-------|----------|------|
| superadmin@example.com | Password123! | super-admin |
| admin@example.com | Password123! | admin |
| manager@example.com | Password123! | manager |
| user@example.com | Password123! | user |

> ⚠️ **Change these passwords in production!**

## 📡 API Endpoints

### Authentication
```
POST   /api/v1/auth/register        # Register new user
POST   /api/v1/auth/login           # Login
POST   /api/v1/auth/logout          # Logout (requires auth)
POST   /api/v1/auth/logout-all      # Logout all devices
POST   /api/v1/auth/refresh         # Refresh token
GET    /api/v1/auth/me              # Get current user
POST   /api/v1/auth/forgot-password # Request password reset
POST   /api/v1/auth/reset-password  # Reset password
```

### Users (requires auth)
```
GET    /api/v1/users                # List users
POST   /api/v1/users                # Create user
GET    /api/v1/users/{id}           # Get user
PUT    /api/v1/users/{id}           # Update user
DELETE /api/v1/users/{id}           # Delete user
POST   /api/v1/users/{id}/deactivate
POST   /api/v1/users/{id}/activate
PUT    /api/v1/users/{id}/roles     # Sync user roles
```

### Roles & Permissions (requires auth)
```
GET    /api/v1/roles                # List roles
POST   /api/v1/roles                # Create role
GET    /api/v1/roles/{id}           # Get role
PUT    /api/v1/roles/{id}           # Update role
DELETE /api/v1/roles/{id}           # Delete role
PUT    /api/v1/roles/{id}/permissions

GET    /api/v1/permissions          # List permissions
GET    /api/v1/permissions/grouped  # Permissions by module
POST   /api/v1/permissions          # Create permission
DELETE /api/v1/permissions/{id}     # Delete permission
```

### Audit Logs (requires auth)
```
GET    /api/v1/audit-logs           # List audit logs
GET    /api/v1/audit-logs/{id}      # Get specific log
GET    /api/v1/audit-logs/user/{id} # Logs for user
GET    /api/v1/audit-logs/model     # Logs for model
GET    /api/v1/audit-logs/statistics
GET    /api/v1/audit-logs/timeline
POST   /api/v1/audit-logs/export
```

### Health Check
```
GET    /api/health                  # System health check
GET    /api                         # API info
```

## 📁 Project Structure

```
api-starter/
├── app/
│   ├── Console/Commands/
│   │   └── MakeModuleCommand.php   # Module generator
│   ├── Http/Middleware/
│   │   ├── ForceJsonResponse.php
│   │   ├── SecurityHeaders.php
│   │   └── TrackApiUsage.php
│   ├── Models/
│   │   └── User.php
│   └── Providers/
│       └── AppServiceProvider.php
├── modules/
│   ├── Core/
│   │   ├── Abstracts/
│   │   │   ├── BaseController.php
│   │   │   ├── BaseRepository.php
│   │   │   ├── BaseResource.php
│   │   │   ├── BaseRequest.php
│   │   │   └── BaseService.php
│   │   ├── Contracts/
│   │   ├── Config/
│   │   └── Traits/
│   ├── Auth/
│   │   ├── Controllers/
│   │   ├── Services/
│   │   ├── Requests/
│   │   ├── Resources/
│   │   ├── Routes/
│   │   ├── Config/
│   │   └── Database/Migrations/
│   ├── User/
│   │   ├── Controllers/
│   │   ├── Services/
│   │   ├── Repositories/
│   │   ├── Requests/
│   │   ├── Resources/
│   │   ├── Routes/
│   │   └── Database/Migrations/
│   ├── Role/
│   │   └── ...
│   └── Audit/
│       └── ...
├── config/
│   ├── api.php                     # API configuration
│   └── modules.php                 # Module configuration
├── database/
│   └── seeders/
│       ├── RoleAndPermissionSeeder.php
│       └── AdminUserSeeder.php
└── routes/
    └── api.php                     # Base API routes
```

## 🧩 Creating New Modules

Use the built-in Artisan command to scaffold new modules:

```bash
# Create a basic module
php artisan make:module Product

# Create a full module with all components
php artisan make:module Product --full

# Create a module with migration
php artisan make:module Order --full --migration

# Create with specific model name
php artisan make:module Inventory --model=StockItem --full --migration
```

After creating a module, register it in `app/Providers/AppServiceProvider.php`:

```php
protected array $moduleProviders = [
    // ... existing providers
    \Modules\Product\ProductServiceProvider::class,
];
```

## ⚙️ Configuration

### Environment Variables

```env
# API Settings
API_VERSION=v1
API_PER_PAGE=15
API_RATE_LIMIT=60
API_AUTH_RATE_LIMIT=5
API_TOKEN_EXPIRATION_DAYS=7

# Auth Settings
AUTH_REGISTRATION_ENABLED=true
AUTH_REQUIRE_EMAIL_VERIFICATION=true
AUTH_TWO_FACTOR_ENABLED=false

# Audit Settings
AUDIT_RETENTION_DAYS=90
AUDIT_CLEANUP_ENABLED=true

# Logging
LOG_API_DAYS=30
LOG_SECURITY_DAYS=90
```

## 🔒 Security Best Practices

1. **Always use HTTPS in production**
2. **Change default admin passwords immediately**
3. **Configure proper CORS settings**
4. **Enable rate limiting**
5. **Review and customize permissions**
6. **Set up log monitoring**
7. **Keep dependencies updated**

## 📚 API Response Format

### Success Response
```json
{
    "success": true,
    "message": "User created successfully",
    "data": { ... },
    "meta": {
        "timestamp": "2026-01-04T11:30:00Z",
        "version": "v1"
    }
}
```

### Paginated Response
```json
{
    "success": true,
    "message": "Success",
    "data": [...],
    "meta": {
        "current_page": 1,
        "last_page": 10,
        "per_page": 15,
        "total": 150
    },
    "links": { ... }
}
```

### Error Response
```json
{
    "success": false,
    "message": "Validation failed",
    "errors": {
        "email": ["The email field is required."]
    },
    "meta": {
        "timestamp": "2026-01-04T11:30:00Z",
        "error_code": "VALIDATION_ERROR"
    }
}
```

## 🧪 Testing

```bash
# Run all tests
php artisan test

# Run with coverage
php artisan test --coverage

# Run specific module tests
php artisan test --filter=AuthTest
```

## 📖 API Documentation

API documentation is automatically generated using Scramble. Access it at:

```
GET /docs/api
```

## 🤝 Contributing

1. Fork the repository
2. Create a feature branch
3. Commit your changes
4. Push to the branch
5. Create a Pull Request

## 📄 License

This project is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
