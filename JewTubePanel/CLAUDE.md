# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

JewTubePanel is a Laravel-based admin panel application with Firebase integration and Stripe payment processing. It provides web and API interfaces for managing categories, courses, episodes, and users. The application uses Vite for frontend asset bundling with Tailwind CSS.

## Development Commands

### Starting the Development Environment

Both Laravel and Vite servers must be running:

```bash
# Start Laravel development server on port 8081
php artisan serve --port=8081

# In another terminal, start Vite dev server
npm run dev
```

Or use the provided shell scripts:
- `./start.sh` - Starts Laravel server
- `./start\ vite.sh` - Starts Vite dev server

### Running All Services Together

```bash
composer dev
```
This runs Laravel server, queue listener, logs (pail), and Vite concurrently.

### Common Artisan Commands

```bash
# Run database migrations
php artisan migrate

# Clear application cache
php artisan cache:clear

# Generate application key
php artisan key:generate

# Run queue worker
php artisan queue:listen --tries=1

# View logs with Pail
php artisan pail

# Fetch latest YouTube videos
php artisan youtube:fetch-latest

# Fetch latest TorahAnytime content
php artisan torahanytime:fetch-latest
```

### Testing

```bash
# Run Pest tests
php artisan test
# or
./vendor/bin/pest
```

### Code Quality

```bash
# Format code with Laravel Pint
./vendor/bin/pint
```

### Building for Production

```bash
# Build frontend assets
npm run build

# Optimize composer autoloader
composer install --optimize-autoloader --no-dev

# Cache configuration
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## Architecture Overview

### MVC Structure

The application follows Laravel's MVC pattern with clear separation:

- **Models** (`app/Models/`): Firebase-integrated models extending `FirebaseModel` base class
  - `User`, `NormalUser` - User management
  - `Category`, `Course`, `Episode`, `Lecture` - Content hierarchy
  - `YoutubeVideo` - YouTube integration
  - `Setting` - Application settings

- **Controllers** (`app/Http/Controllers/`):
  - `Web/` - Server-side rendered views
  - `Api/` - JSON API endpoints for frontend interactions

- **Services** (`app/Services/`):
  - `AuthService` - Authentication logic
  - `Api/` and `Web/` subdirectories for domain-specific services

### Firebase Integration

The application uses Firebase Firestore as its primary database through the `kreait/laravel-firebase` package. Configuration is in `config/firebase.php`. Models extend `FirebaseModel` which provides Firebase CRUD operations.

### Authentication System

Custom authentication system implemented in `AuthService.php` with login functionality through both web and API routes. Sessions are managed through Laravel's session system.

### Frontend Architecture

- **Vite** handles asset bundling with Laravel Vite Plugin
- **Tailwind CSS** for styling
- Resources organized in `resources/`:
  - `css/` - Stylesheets (util.css, main.css, app.css)
  - `js/` - JavaScript files (main.js, app.js)
  - `views/` - Blade templates

### API Structure

RESTful API routes in `routes/api.php`:
- `/api/login`, `/api/logout` - Authentication
- `/api/categories/*` - Category CRUD
- `/api/courses/*` - Course management with file uploads
- `/api/episodes/*` - Episode operations
- `/api/users/*` - User management
- `/api/payments/*` - Stripe payment processing
- `/api/settings/*` - Application settings

### Storage & Media Handling

- AWS S3 integration for file storage (configured in `config/filesystems.php`)
- PHP-FFmpeg for video processing
- File upload endpoints for thumbnails and trailers

### Background Jobs

Two custom console commands for content fetching:
- `TorahAnytimeFetchLatest` - Fetches content from TorahAnytime
- `YoutubeFetchLatest` - Fetches latest YouTube videos

Queue system configured for background processing.

## Environment Configuration

Key environment variables required:
- Database/Firebase credentials
- AWS S3 credentials for media storage
- Stripe API keys for payment processing
- Queue connection settings

Copy `.env.example` to `.env` and configure appropriately.

## Important Notes

- The application serves on port 8081 by default (not the standard 8000)
- HMR is configured for `mercadoprotest.bluemango.com.mx` domain
- Cookies file for YouTube fetching is gitignored at `app/Console/Commands/cookies.txt`
- Both web and API routes use web middleware for session handling