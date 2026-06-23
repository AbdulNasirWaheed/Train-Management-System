# Online Train Booking System

A PHP and MySQL based train ticket booking system with separate User and Admin modules. The frontend uses HTML, CSS, JavaScript, and Bootstrap, while the backend uses PHP with PDO prepared statements.

## Features

### User Module

- User registration and login authentication
- Train search by source, destination, and journey date
- Live seat availability for each train and date
- Seat selection with passenger details
- Ticket booking with unique PNR generation
- Ticket view and print screen
- Booking cancellation with automatic seat release
- Booking history
- Profile update
- Secure password change

### Admin Module

- Admin login authentication
- Dashboard with users, trains, bookings, revenue, and activity
- Add, edit, deactivate, and delete trains
- Manage train fare, route, schedule, total seats, and seat layout label
- View all user bookings
- Cancel bookings and release seats
- View registered users and booking totals
- Date-wise, status-wise, and seat availability reports

## Requirements

- XAMPP, WAMP, MAMP, or LAMP
- PHP 8.0 or newer recommended
- MySQL or MariaDB
- Browser with JavaScript enabled

## Installation

1. Place this folder inside your web server directory, for example:

   ```text
   C:\xampp\htdocs\Train Booking System
   ```

2. Start Apache and MySQL from XAMPP or your chosen stack.

3. If your MySQL credentials are not the XAMPP defaults, update:

   ```text
   config/config.php
   ```

4. Open setup in your browser:

   ```text
   http://localhost/Train%20Booking%20System/setup.php
   ```

5. Keep the default admin account or enter your own admin details, then click **Run Setup**.

6. Open the app:

   ```text
   http://localhost/Train%20Booking%20System/index.php
   ```

## Default Admin

If you keep the setup defaults:

```text
Email: admin@railbook.local
Password: admin123
```

## Database

The database schema is available at:

```text
database/schema.sql
```

Main tables:

- `users`
- `admins`
- `trains`
- `bookings`
- `booking_passengers`
- `booking_seats`
- `activities`

Confirmed seats are stored in `booking_seats` with a unique key on `train_id`, `journey_date`, and `seat_number`. When a ticket is cancelled, those active seat rows are deleted so the seats are immediately available again.

## Useful Local Checks

If PHP is available through XAMPP, you can lint every PHP file from PowerShell:

```powershell
Get-ChildItem -Recurse -Filter *.php | ForEach-Object { & C:\xampp\php\php.exe -l $_.FullName }
```

## Project Structure

```text
admin/              Admin dashboard and management screens
assets/css/         Custom styling
assets/js/          Seat selection JavaScript
config/             Database and app configuration
database/           MySQL schema
includes/           Shared layout, database, auth, and helper functions
index.php           User train search page
setup.php           Browser-based installer and seed runner
```
