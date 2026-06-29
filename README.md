GlowNest — Beauty Services Marketplace
A full-stack beauty marketplace built with HTML, CSS, JavaScript, and PHP/MySQL running on LAMPP.

Quick Start
1. Start LAMPP
sudo /opt/lampp/lampp start
2. Create the Database
Open phpMyAdmin at http://localhost/phpmyadmin and create a database named glownest_db, or run:
CREATE DATABASE glownest_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
3. Copy the Project
Copy (or symlink) this folder to your LAMPP web root:
sudo cp -r /home/daniel/Documents/Projects/glownest /opt/lampp/htdocs/glownest
# OR create a symlink:
sudo ln -s /home/<computerName>/Documents/Projects/glownest /opt/lampp/htdocs/glownest
4. Initialise Tables & Seed Data
Visit in your browser — run once only:
http://localhost/glownest/php/init_db.php
This creates all 11 database tables and seeds services, products, and provider accounts.
5. Open the Site
http://localhost/glownest/index.html

Default Credentials
Role	Email	Password
Provider (demo)	amara@glownest.co	provider123
Provider (demo)	zainab@glownest.co	provider123

Create your own user account via the Sign Up page.

Project Structure
glownest/
├── index.html          — Homepage with hero, categories, featured items
├── login.html          — User sign-in
├── register.html       — User registration (max 8-char password)
├── dashboard.html      — Protected: full service/product catalog
├── category.html       — Category detail page (?cat=&type=)
├── cart.html           — Shopping cart with checkout
├── messages.html       — Messaging & notifications
├── account.html        — Orders, reviews, refund requests
├── providers.html      — Browse & filter beauty providers
├── css/
│   └── style.css       — Complete design system (CSS variables, responsive)
├── js/
│   └── app.js          — Shared JS: fetch helpers, card renderers, toast
├── php/
│   ├── db.php          — PDO connection singleton
│   ├── init_db.php     — One-time DB setup & seed
│   ├── register.php    — POST: create user
│   ├── login.php       — POST: authenticate, start session
│   ├── logout.php      — Destroy session
│   ├── check_session.php — GET: validate session
│   ├── get_services.php  — GET: services (filter by category/search)
│   ├── get_products.php  — GET: products (filter by category/search)
│   ├── get_providers.php — GET: providers (filter by specialty/gender)
│   ├── cart_add.php    — POST: add item to cart
│   ├── cart_get.php    — GET: fetch user cart
│   ├── cart_remove.php — POST: remove cart item
│   ├── cart_update.php — POST: update cart item quantity
│   ├── order_create.php — POST: checkout (cart → order)
│   ├── orders_get.php  — GET: user orders (filter by status)
│   ├── review_submit.php — POST: submit provider review
│   ├── refund_request.php — POST: request order refund
│   ├── messages_get.php — GET: fetch messages
│   ├── message_send.php — POST: send message to provider
│   └── notifications_get.php — GET: fetch & mark notifications
└── assets/
    └── logo.svg

Tech Stack
Layer	Technology
Frontend	HTML5, CSS3 (custom properties), Vanilla JS
Backend	PHP 8+ with PDO
Database	MySQL 8 via LAMPP
Fonts	Google Fonts — Poppins + Inter
Images	Unsplash (remote URLs)

Security Notes
    • All passwords hashed with password_hash() (bcrypt)
    • All DB queries use PDO prepared statements
    • Sessions validated on every protected endpoint
    • Client-side redirects to login.html on unauthenticated response
