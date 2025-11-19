# 🛒 E-Commerce Order Management System (Laravel 10)

A scalable REST API built using **Laravel 10** for managing products,
inventory, and orders with JWT authentication, role-based access, queue
processing, caching, PDF invoice generation, and clean architecture
principles.

## 🚀 Features

### 🔹 Product & Inventory

-   Product CRUD with variants
-   Real-time inventory tracking
-   Low-stock alerts (queue job)
-   Bulk product import using CSV
-   Product search (Full-Text / Elasticsearch optional)

### 🔹 Order Processing

-   Multi-item order creation
-   Order workflow: Pending → Processing → Shipped → Delivered →
    Cancelled
-   Inventory deduction & rollback
-   PDF invoice generation
-   Email notifications

### 🔹 Authentication

-   JWT Access & Refresh Tokens
-   Roles: Admin, Vendor, Customer
-   Protected endpoints

## ⚙️ Installation

``` bash
git clone https://github.com/thbappy/ecommerce-order-management.git
cd ecommerce-order-management
composer install
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
php artisan migrate --seed
php artisan serve
```

## 🔧 Required .env Variables

    APP_NAME="E-Commerce Order Management"
    DB_DATABASE=ecommerce_db
    DB_USERNAME=root
    DB_PASSWORD=
    CACHE_DRIVER=redis
    QUEUE_CONNECTION=redis
    MAIL_MAILER=smtp
    JWT_SECRET=

## 🔐 Authentication Guide (JWT)

-   Register: `POST /api/v1/register`
-   Login: `POST /api/v1/login`
-   Refresh: `POST /api/v1/refresh`
-   Logout: `POST /api/v1/logout`

## Api Documentation

Api: http://127.0.0.1:8000/api/documentation

## 👤 Developer Info

Name: Md. Tanbeer Hasan\
Email: tanbeerhasan7@gmail.com\
GitHub: https://github.com/thbappy

## 📄 License

MIT License
