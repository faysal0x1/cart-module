# Cart Module

Provides cart services, API endpoints, and migrations for Laravel applications using [nwidart/laravel-modules](https://github.com/nWidart/laravel-modules).

## Installation

```
composer require nwidart/laravel-modules
composer require joshbrw/laravel-module-installer
composer require faysal0x1/cart-module
php artisan module:enable Cart
php artisan migrate
php artisan optimize:clear
```

## Features
- Cart service binding (`modules.cart.service`)
- API routes in `routes/api.php`
- Database tables for cart sessions/items

## License
MIT
