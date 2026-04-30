# BookMyHub - Project Memory Context

## Project Overview
**BookMyHub** is a professional movie ticket booking and auditorium reservation platform built with pure Vanilla PHP and MySQL. It supports dual user roles (Users and Administrators) and provides a comprehensive system for browsing movies, selecting seats via a visual map, and reserving auditoriums on an hourly basis.

## Tech Stack & Architecture
- **Backend:** PHP 7.4+ (Vanilla, no frameworks)
- **Database:** MySQL 5.7+
- **Frontend:** HTML5, CSS3 (Vanilla, utility classes, CSS Variables), Vanilla JS (ES5 compatible for broad support)
- **Architecture:** Custom architecture moving towards an MVC-like pattern. Uses reusable Model classes (`User`, `Movie`, `Booking`) for database operations and centralized utility scripts for shared logic.

## Core Features
1. **Movie Bookings:** Dynamic pricing based on seat classes (Premium, Gold, Silver, Ordinary). Real-time seat availability and cancellation workflows.
2. **Auditorium Bookings:** Hourly rental system with dynamic total calculation and profile validation.
3. **User Accounts:** Authentication, watchlist management, booking history, and notifications.
4. **Admin Dashboard:** Full CRUD for movies, auditoriums, and showtimes, alongside statistical overviews.

## Directory Structure
- `/account/` - User dashboard, booking history, profile settings, and watchlist.
- `/admin/` - Admin panel for managing movies, auditoriums, showtimes, and users.
- `/app/` - Core application files including database connection (`db.php`), common layout (`header.php`, `footer.php`), and object models (`models/`).
- `/auditoriums/` - Logic and views for browsing and booking auditoriums.
- `/auth/` - Authentication logic (login, registration, logout).
- `/home/` - Landing page and entry views.
- `/movies/` - Movie browsing, seat selection, and booking processing.
- `/public/` - Static assets (`/assets/`) and user-uploaded media (`/uploads/`).
- `/shared/` - Reusable utility classes (`Validation.php`, `FileUpload.php`, `RateLimiter.php`, `helpers.php`).
- `config.php` - Centralized application configuration.

## Key Configurations (`config.php`)
- **Environment:** Managed via `APP_ENV` ('development' or 'production').
- **Dynamic URLs:** URL generation uses `appUrl()`, `assetUrl()`, and `uploadUrl()` which automatically detect the server environment (avoids hardcoded localhost paths).
- **Seat Pricing:** Pricing is dynamically calculated using base prices and class add-ons defined as constants (`PREMIUM_CLASS_ADDON`, `GOLD_CLASS_ADDON`, etc.).
- **Security Defaults:** 5 max login attempts, 15-minute lockout, bcrypt for passwords.

## Recent Code Improvements (v2.0)
- **Security:** Fully migrated from MD5 to **bcrypt**. Implemented IP and email-based rate limiting to prevent brute-force attacks. Added robust input validation and secure file upload verification (MIME types, path traversal prevention).
- **Performance:** Resolved N+1 query problems in the seat booking engine (`seats_book.php`) by utilizing batch queries, turning O(n) operations into O(1).
- **Maintainability:** Abstracted database queries into Model classes (`app/models/`). Removed all inline CSS styles in favor of reusable CSS utility classes. Added comprehensive PHPDoc comments across utilities.

## Setup & Deployment Notes
1. **Database Initialization:** The application is designed to automatically create the database and necessary tables on the first run via `app/db.php`. No manual SQL imports are necessary.
2. **Admin Creation:** To set up an administrator, a user must sign up normally through the application, and their role must be manually updated to `'admin'` directly in the database (`tableuser`).
3. **Timezone:** Defaults to `Asia/Kolkata` (can be changed in `config.php`).
4. **Error Handling:** Automatically toggles between detailed errors (development) and silent logging (production) based on `APP_ENV`. Logs are stored in the `/logs/` directory.
