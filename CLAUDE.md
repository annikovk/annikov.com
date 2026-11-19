# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

This is a personal website for Konstantin Annikov (annikov.com) consisting of static HTML pages with a contact landing page and a bilingual (EN/RU) resume/CV page. The site is deployed via JetBrains IDE auto-upload to a web server.

## Architecture

### Page Structure

- **index.html** - Main landing page with contact information and social links
  - Self-contained with inline CSS
  - Profile card design with gradient background
  - Links to external profiles (Telegram, LinkedIn, email) and CV page

- **cv.html** - Resume/CV page with bilingual support (EN/RU)
  - Uses external stylesheet: `assets/css/style.css`
  - Two-column layout: sidebar (contact, skills, education) and main content (experience, about)
  - Client-side language switching via JavaScript with URL parameter persistence (`?lang=ru`)
  - All translations embedded in inline JavaScript (EN and RU objects)
  - Print-optimized layout with `@media print` styles

### Styling System

- **assets/css/style.css** - Shared stylesheet for cv.html
  - CSS custom properties for theming (supports light/dark mode via `prefers-color-scheme`)
  - Responsive grid layout that collapses to single column on mobile
  - Print-specific styles that preserve colors and two-column layout
  - Component styles: job blocks, skill tiles, chips, profile cards

### Assets

- **assets/images/** - Icons (SVG) and profile photos (PNG)
  - Social media icons: telegram.svg, linkedin.svg, mail.svg, message.svg, location.svg, cv-icon.svg
  - Company logos: jetbrains-logo.png, Parallels_Logo.png
  - Profile photos: me.png, me2.png, me3.png, me4.png

## Deployment

The project uses JetBrains IDE (see `.idea/deployment.xml`) with auto-upload configured:
- Server name: annikov.com
- Local files are automatically uploaded to `/httpdocs` on save
- No build step required - static HTML files are served directly
- Manual upload: the SSH user has no write access to `httpdocs` (`/var/www/vhosts/annikov.com/httpdocs`); copy via `sudo` and keep the original owner/permissions

## Development Workflow

This is a static site with no build process. To make changes:

1. Edit HTML files directly in the root directory
2. For CV styling changes, edit `assets/css/style.css`
3. Files are automatically deployed on save via IDE configuration

### Making CV Content Changes

To update resume content, search for `<!-- EDIT:` comments in cv.html which mark editable fields (name, contact info, etc.).

For bilingual content updates, modify both:
- The HTML content directly (English version)
- The corresponding `RU` JavaScript object in the inline script (Russian version)

### Testing Language Switching

- Default: English (`?lang=en` or no parameter)
- Russian: Add `?lang=ru` to URL or click the RU/EN toggle button

## Backend Services

### Yandex Music Controller Action Tracker

Location: `/apps/yandex-music-controller/`

A PHP-based action tracking system that collects analytics from the Yandex Music Controller plugin (browser extension or desktop app). This is the first backend functionality on the site.

**Key Components:**
- **count-action.php** - Public REST API endpoint for tracking actions
  - URL: `https://annikov.com/apps/yandex-music-controller/count-action?id=<action_name>`
  - Returns: JSON with success status and total count
  - CORS enabled for cross-origin requests from plugin
  - Rate limited: 100 requests/hour per IP

- **lib/** - Core PHP classes
  - Database.php: Singleton PDO wrapper for MySQL (apps_tracker database)
  - ActionTracker.php: Core tracking logic and statistics
  - RateLimiter.php: Sliding window rate limiting

- **dashboard/** - Admin statistics interface
  - URL: `https://annikov.com/apps/yandex-music-controller/dashboard/`
  - Protected by HTTP Basic Auth (username: admin)
  - Shows total/unique actions, time-based stats, top actions, recent activity
  - CSV export functionality
  - Auto-refresh every 30 seconds

**Database:**
- MySQL database: `apps_tracker`
- Tables: `actions`, `rate_limits`, `installations`, `errors` (action stats are aggregated on the fly from `actions`)
- Credentials stored in `config.php`
- Tables auto-initialize on first use

**Security Features:**
- Input validation: alphanumeric, underscore, hyphen only (max 64 chars)
- SQL injection prevention via prepared statements
- Rate limiting to prevent abuse
- HTTP Basic Auth on dashboard
- Error details never exposed to clients

**Maintenance:**
- Configuration: `config.php` (rate limits, CORS, validation rules)
- Setup instructions: See `apps/yandex-music-controller/README.md`

**Development Notes:**
- PHP 7.4+ code with type hints and PSR-12 style
- Follows Single Responsibility Principle
- All database queries use prepared statements
- No build process - deploys via JetBrains auto-upload like HTML files

### finist.club Alert Relay

Location: `/apps/finist-alert/`

- **notify.php** - POST endpoint that relays Telegram alerts for finist.club when its RU server can't reach the Telegram API (JSON body: `secret`, `message`, optional `thread`)
- **config.php** - secret, bot token, chat/topic IDs; gitignored, lives only locally and on the server
- Rate limited: 10 requests/hour (temp-file sliding window)

## Important Notes

- The CV page has all Russian translations embedded in JavaScript - keep EN HTML and RU JS object in sync
- Profile photos use `me2.png` on both pages - other variants (me.png, me3.png, me4.png) are available
- LinkedIn icons have CSS filter inversions for light/dark mode compatibility
- Print styles maintain the visual design and colors when printing the CV
- Backend code lives only under `apps/` (action tracker, finist-alert relay) - rest of site is static HTML/CSS/JS
