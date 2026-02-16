# Laravel Blog CMS

A comprehensive blog and content management system built with Laravel.

## Features

- User authentication and authorization
- Post management with categories and tags
- Comment system with moderation
- Admin panel
- SEO-friendly URLs

## Installation

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

## API Endpoints

- POST /api/register - Register new user
- POST /api/login - Login user
- GET /api/posts - Get all posts
- POST /api/posts - Create post (Auth)
- GET /api/categories - Get all categories
- POST /api/comments - Create comment (Auth)
