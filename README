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
- [ ] Sprint 3: Login, Logout & Session Management

**Commit:**

```bash  
git add README.md  
git commit -m "docs: update README with Sprint 2 features and migration instructions"  