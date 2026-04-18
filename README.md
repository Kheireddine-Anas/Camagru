# Camagru

Camagru is a photo sharing web app built with PHP, MySQL, and JavaScript.
Users can capture from webcam or upload images, add stickers, and share creations in a public gallery.

## Features

- User authentication (register, verify email, login, logout, reset password)
- Webcam capture and upload mode
- Sticker placement (move, resize, rotate)
- Public/private image privacy
- Likes and comments
- Responsive UI
- Docker setup (web, db, phpMyAdmin)

## Tech Stack

- PHP 8.2
- MySQL 8.0
- Vanilla JavaScript
- Docker + Docker Compose

## Quick Start (Docker)

```bash
git clone https://github.com/Kheireddine-Anas/Camagru
cd Camagru
cp .env.example .env
docker compose up -d --build
```

Open:

- App: http://localhost:8080
- HTTPS: https://localhost:8443
- phpMyAdmin: http://localhost:8081

## Environment

Create a `.env` file from `.env.example` and fill in these groups:

### Local App Database

- `DB_HOST`
- `DB_PORT`
- `DB_NAME`
- `DB_USER`
- `DB_PASS`

### Docker Database

- `MYSQL_ROOT_PASSWORD`
- `MYSQL_DATABASE`
- `MYSQL_USER`
- `MYSQL_PASSWORD`

### Mail (SMTP)

- `SMTP_HOST`
- `SMTP_PORT`
- `SMTP_USER`
- `SMTP_PASS`
- `SMTP_FROM_EMAIL`
- `SMTP_FROM_NAME`

Example:

```env
# Local app DB
DB_HOST=localhost
DB_PORT=3306
DB_NAME=camagru
DB_USER=your_mysql_username
DB_PASS=your_mysql_password

# Docker DB
MYSQL_ROOT_PASSWORD=your_root_password
MYSQL_DATABASE=camagru
MYSQL_USER=camagru_user
MYSQL_PASSWORD=camagru_password

# SMTP
SMTP_HOST=smtp.gmail.com
SMTP_PORT=587
SMTP_USER=your_email@gmail.com
SMTP_PASS=your_app_password
SMTP_FROM_EMAIL=your_email@gmail.com
SMTP_FROM_NAME=Camagru
```

## Project Structure

```text
.
|-- index.php                 # Public gallery page
|-- studio.php                # Camera/upload studio UI
|-- login.php                 # Login page
|-- register.php              # Registration page
|-- verify.php                # Email verification endpoint page
|-- profile.php               # User profile page
|-- forgot_password.php       # Request password reset
|-- reset_password.php        # Set new password
|-- logout.php                # Session logout
|
|-- api/                      # AJAX/JSON endpoints
|   |-- capture.php           # Webcam capture + sticker compositing
|   |-- upload.php            # Upload image/GIF + sticker compositing
|   |-- gallery.php           # Infinite-scroll gallery data
|   |-- like.php              # Like/unlike actions
|   |-- comment.php           # Add/list/delete comments
|   |-- delete_image.php      # Delete own image
|   |-- get_user_images.php   # Sidebar thumbnails for current user
|   `-- update_privacy.php    # Toggle image public/private status
|
|-- config/                   # App configuration and utilities
|   |-- database.php          # PDO connection + env loading
|   |-- csrf.php              # CSRF token generation/validation
|   |-- Mailer.php            # SMTP mail sender
|   |-- ImageConfig.php       # Output size/quality constants
|   |-- GifProcessor.php      # Animated GIF processing helpers
|   |-- schema.sql            # MySQL schema
|   `-- setup.php             # DB setup helper script
|
|-- models/                   # Data access / domain logic
|   |-- User.php              # Auth, verification, password reset, profile data
|   |-- Image.php             # Image CRUD + gallery queries
|   |-- Comment.php           # Comment CRUD
|   `-- Like.php              # Like state operations
|
|-- public/
|   |-- css/
|   |   `-- style.css          # Main styles
|   |-- js/
|   |   |-- main.js            # General frontend behavior
|   |   |-- modal.js           # Gallery modal interactions
|   |   `-- studio.js          # Studio interactions and API calls
|   |-- stickers/              # Sticker assets used in studio
|   `-- uploads/               # Final generated image files
|
|-- includes/
|   |-- header.php             # Shared HTML head/navbar
|   `-- footer.php             # Shared footer/scripts
|
|-- docker/                    # Container runtime configuration
|   |-- apache-config.conf
|   |-- apache-ssl.conf
|   `-- uploads.ini
|
|-- instructions/              # Project docs and implementation notes
|-- Dockerfile
|-- docker-compose.yml
|-- .env.example
`-- README.md
```

## Author

- GitHub: @Kheireddine-Anas
- 1337 MED School project
