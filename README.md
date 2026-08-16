# Blog CMS

A lightweight blog content management system built with vanilla PHP, MySQL, and PHPUnit.

## Features

- MVC architecture from scratch
- PDO database layer with prepared statements
- Environment-based configuration (.env)
- PSR-4 autoloading
- PHPUnit test suite
- User registration with bcrypt password hashing
- Input validation (username, email, password rules)
- Duplicate detection (email & username uniqueness)
- Flash messages with PRG pattern
- XSS prevention on all user output
- Login/logout with secure session management
- Session fixation prevention (regenerate ID after login)
- AuthMiddleware for route protection
- CSRF token protection on all forms
- Secure cookie configuration (httponly, samesite)
- Flash messages system
- Blog post CRUD (create, read, update, delete)
- Slug auto-generation from title with uniqueness guarantee
- Featured image upload with MIME type validation
- Post status management (draft/published)
- Pagination for post listing
- Ownership-based authorization (AuthorMiddleware)
- Auto-generated excerpt from post body
- Draft preview for post owners

## Requirements

- PHP 8.1+
- MySQL 8.0+ or MariaDB 10.5+
- Composer

## Setup

1. Clone the repository
2. Run `composer install`
3. Copy `.env.example` to `.env` and configure your database credentials
4. Create the database:
   ```sql  
   CREATE DATABASE blog_cms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;  

    Run migrations:
   ```bash  
   mysql -u root -p blog_cms < database/migrations/001_create_users_table.sql  
   mysql -u root -p blog_cms_test < database/migrations/001_create_users_table.sql  


Development Roadmap:

- [x] Sprint 1: Project Foundation
- [x] Sprint 2: User Model & Registration
- [x] Sprint 3: Login, Session Management & Middleware
- [x] Sprint 4: CRUD Posts

