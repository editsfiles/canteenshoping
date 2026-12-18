# 🍽 College Canteen Management & Online Ordering System

A full-featured College Canteen Management System built with PHP and MySQL. Includes online food ordering, automated cart and checkout, real-time UPI QR code payments with one-click UPI ID copy, 12-digit UTR confirmation, itemized invoices, kitchen status updates, and a comprehensive admin management portal.

---

## 🌟 Features

### 👨‍🎓 Student / Customer Portal
* **User Authentication**: Secure registration and login with bcrypt password hashing and OTP-based password resets via Gmail SMTP.
* **Interactive Food Menu**: Browse categories, search food items, adjust quantities, and add to cart with real-time price calculations.
* **Checkout & Order Processing**: 3% GST calculation, customer details confirmation, and instant order creation.
* **Dynamic UPI Payments**:
  * Scannable UPI QR code with a 10-minute live countdown timer.
  * Dedicated **Merchant UPI ID / VPA Card** with one-click copy for mobile app payments.
  * High-speed real-time polling to detect bank payment confirmation automatically.
  * **Manual 12-digit UTR / UPI Ref submission** to confirm payment directly from Google Pay, PhonePe, Paytm, or BHIM.
* **Itemized Invoices**: Printable order receipts detailing food items, unit prices, quantities, and GST totals.
* **Order Tracking ("My Orders")**: Track live preparation status (`Preparing`, `Ready`, `Delivered`).
* **Contact & Support**: Feedback form with database messaging.

### 👨‍🍳 Kitchen & Admin Dashboard
* **Real-Time Metrics**: Product counts, customer registrations, today's sales, and total completed revenue.
* **Kitchen Order Management**:
  * Table displaying exact items and quantities to prepare (e.g. `2x Chicken Biryani, 1x Tea`).
  * Instant status controls: update food status (`Preparing`, `Ready`, `Delivered`) and payment status (`Pending`, `Completed`, `Cancelled`).
  * Direct invoice links and gateway reference verification links.
* **Product Catalog Management**: Add, edit, and delete food items with image uploads, stock availability toggles, and decimal pricing.
* **Customer Management**: View registered students, spending totals, order history, and safe cascading account deletion.
* **Missing Callback Reconcile Panel**: Reconcile missed gateway webhooks with single-order checks and bulk recovery tools.
* **Sales Reports**: Daily, monthly, and custom date range sales reports with print-ready layouts.
* **Message Inbox**: View customer inquiries and direct reply shortcuts.

---

## 🛠 Tech Stack

* **Backend**: PHP (PHP 7.4+ / PHP 8.x)
* **Database**: MySQL / MariaDB (InnoDB, UTF-8)
* **Frontend**: HTML5, Vanilla CSS3, JavaScript (ES6+), FontAwesome Icons
* **Mailer**: PHPMailer (SMTP OTP Delivery)
* **Gateway**: UroPay UPI QR API & Webhook Handler

---

## 🚀 Quick Setup Instructions

### 1. Requirements
* [XAMPP](https://www.apachefriends.org/) (Apache + MySQL + PHP 8.x)
* Modern web browser

### 2. Database Installation
1. Start **Apache** and **MySQL** in XAMPP Control Panel.
2. Open `http://localhost/phpmyadmin/`.
3. Create a new database named `canteen_db`.
4. Import `database_setup.sql`:
   ```bash
   mysql -u root canteen_db < database_setup.sql
   ```

### 3. Application Configuration
1. Copy `.env.example` to `.env` for local development.
2. Set local or managed database values in `.env`. For production, configure the same variables in your hosting provider's private environment settings.
3. Generate `APP_TOKEN_SECRET` with `openssl rand -hex 32`.
4. Configure SMTP and UroPay credentials only in the private environment.
5. Set `SITE_URL` to the exact HTTPS deployment URL and `APP_ALLOWED_ORIGINS` to the trusted browser origins.

Do not commit `.env`, database exports, student spreadsheets, APKs, or signing keys.

---

## 🔐 Administrator Bootstrap

The repository does not provide public demo administrator or student credentials. After importing the database schema and configuring the database, create an administrator from the command line:

```bash
ADMIN_INITIAL_PASSWORD='use-a-unique-password-of-12-chars-or-more' php scripts/create-admin.php admin
```

Remove `ADMIN_INITIAL_PASSWORD` from the environment immediately after the account is created. Never expose administrator creation through a public PHP endpoint.

## 🐳 Run locally with Docker Compose

1. Copy `.env.example` to `.env`.
2. Keep `APP_ENV=local` for local use. Set `SITE_URL=http://localhost:8080`.
3. Run:

```bash
docker compose up --build
```

4. Open `http://localhost:8080`.

Docker Compose keeps the local MariaDB data in the `canteen_db_data` named volume. The container creates a dedicated database application user and generates a local database password when `DB_PASSWORD` is left blank. Do not reuse the local generated database password as a production secret.

To stop the containers while retaining local data, run `docker compose down`. To permanently delete the local database volume as well, run `docker compose down -v`.

For Render, use the private environment values listed in `render.yaml`; do not use the local Docker database configuration for production.

## 📁 Project Structure

```
Canteenshoping/
│
├── admin/                    # Kitchen and Admin Control Panel
│   ├── dashboard.php         # Analytics and revenue summary
│   ├── orders.php            # Kitchen orders table & status updates
│   ├── products.php          # Product catalog management
│   ├── add_product.php       # Add new food item
│   ├── edit_product.php      # Edit food item & upload image
│   ├── customers.php         # Customer profiles & search
│   ├── customer_details.php  # Detailed customer order history
│   ├── reports.php           # Financial & sales reporting
│   ├── missing_callback.php  # Gateway webhook reconcile panel
│   └── messages.php          # Inquiries and support messages
│
├── uploads/                  # Food item photos and thumbnails
├── phpmailer/                # PHPMailer library for OTP emails
├── php/
│   ├── db.php                # Database connection
│   ├── mail.php              # SMTP mail configuration
│   └── send_otp.php          # 6-digit OTP generator & dispatcher
│
├── index.php                 # Landing page
├── menu.php                  # Interactive food menu
├── cart.php                  # Shopping cart management
├── checkout.php              # Checkout and summary
├── create_order.php          # Order creation and items persistence
├── uropay_payment.php        # Real-time UPI QR, VPA copy, and UTR confirm
├── check_uropay_status.php   # Status polling API & manual UTR validator
├── webhook.php               # Gateway webhook receiver
├── invoice.php               # Itemized printable bill
├── my_orders.php             # Student order history & tracking
└── database_setup.sql        # Unified database schema
```

---

## 📄 License
This project is open-source and available for educational and commercial use.
