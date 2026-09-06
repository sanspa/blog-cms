# Blog CMS

A lightweight blog content management system built with vanilla PHP, MySQL, and PHPUnit, following a from-scratch MVC architecture.

## Features

- MVC architecture built from scratch (no framework)
- PDO database layer with prepared statements
- Environment-based configuration (`.env`) via `APP_ENV` / `APP_DEBUG`
- PSR-4 autoloading
- PHPUnit test suite (unit + integration)

### Authentication & Security
- User registration with bcrypt password hashing
- Input validation (username, email, password rules)
- Duplicate detection (email & username uniqueness)
- Login/logout with secure session management
- Session fixation prevention (regenerate ID after login)
- Session flash messages with PRG pattern
- `AuthMiddleware` for route protection
- CSRF token protection on all forms (logout restricted to POST)
- Secure cookie configuration (`httponly`, `samesite`, `secure` in production)
- Global error handler (`App\Core\ErrorHandler`) with dev/prod modes + file logging
- XSS prevention via output escaping on all user-facing output

### Blog Posts
- Blog post CRUD (create, read, update, delete)
- Slug auto-generation from title with uniqueness guarantee
- Featured image upload with MIME type validation (2 MB limit, server-generated filenames)
- Post status management (draft/published) with `published_at` flow
- Ownership-based authorization (`AuthorMiddleware`)
- Auto-generated excerpt from post body

### Public Blog
- Public post list (published only, ordered by `published_at DESC`)
- Single post page by slug
- Pagination (10 posts per page) with explicit `page` validation
- Reading time estimation
- SEO meta tags (title, description)
- Draft preview for post owners
- Dashboard statistic (total / published / draft / recent posts)

## Requirements

- PHP 8.1+
- MySQL 8.0+ or MariaDB 10.5+
- Composer

## Setup

1. Clone the repository
2. Run `composer install`
3. Copy `.env.example` to `.env` and configure your database credentials
   - Set `APP_ENV=local` for development or `APP_ENV=production` for production
4. Create the databases:
   ```sql
   CREATE DATABASE blog_cms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE DATABASE blog_cms_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
5. Run the migrations:
   ```bash
   mysql -u root -p blog_cms < database/migrations/001_create_users_table.sql
   mysql -u root -p blog_cms_test < database/migrations/001_create_users_table.sql
   mysql -u root -p blog_cms < database/migrations/002_create_posts_table.sql
   mysql -u root -p blog_cms_test < database/migrations/002_create_posts_table.sql
   mysql -u root -p blog_cms < database/migrations/003_add_published_at_to_posts.sql
   mysql -u root -p blog_cms_test < database/migrations/003_add_published_at_to_posts.sql
   ```
6. Run the test suite:
   ```bash
   ./vendor/bin/phpunit
   ```

## Project Structure

```
app/
├── Core/           # Framework core (App router, Database, SessionHelper, ErrorHandler)
├── Controllers/    # AuthController, PostController
├── Models/         # UserModel, PostModel
├── Middleware/     # AuthMiddleware, AuthorMiddleware
└── Views/          # Layout, dashboard, and post views
routes/web.php      # Route definitions
database/migrations/ # Schema migrations
tests/              # PHPUnit unit + integration tests
```

## Tests

The suite runs via PHPUnit with a dedicated `blog_cms_test` database and transaction rollback isolation in `Tests\TestCase`. Current status: **91 tests, 210 assertions, all green** (end of Sprint 5).

## Development Roadmap

- [x] Sprint 1: Project Foundation
- [x] Sprint 2: User Model & Registration
- [x] Sprint 3: Login, Session Management & Middleware
- [x] Sprint 4: CRUD Posts
- [x] Sprint 5: Public Blog, Pagination & Stabilization
- [ ] Sprint 6: Security Hardening & Error Handling *(current)*
- [ ] Sprint 7: Testing, Documentation & Polish

## License

This project is for educational / portfolio purposes.
