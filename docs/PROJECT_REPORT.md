# Online Train Booking System Report

## Objective

The Online Train Booking System is a web-based application that allows passengers to search trains, reserve seats, generate tickets, and cancel bookings online. It also provides an admin panel for managing trains, users, bookings, seat availability, and reports.

## Technology Stack

| Layer | Technology |
| --- | --- |
| Frontend | HTML, CSS, JavaScript, Bootstrap |
| Backend | PHP |
| Database | MySQL or MariaDB |
| Local Server | XAMPP, WAMP, MAMP, or LAMP |

## Modules

### User Module

The User Module is designed for passengers. A user can register, log in, search available trains, select seats, enter passenger details, book tickets, view the generated PNR ticket, cancel bookings, view booking history, update profile information, and change password.

### Admin Module

The Admin Module controls system operations. An admin can log in, manage trains, update seat capacity and seat layout labels, view all bookings, cancel bookings, view users, monitor dashboard activity, and generate booking and seat availability reports.

## Database Design

The system uses normalized tables for users, admins, trains, bookings, passengers, active seat locks, and activities.

| Table | Purpose |
| --- | --- |
| `users` | Stores passenger account information |
| `admins` | Stores administrator account information |
| `trains` | Stores train route, schedule, fare, capacity, and status |
| `bookings` | Stores ticket-level booking information and PNR |
| `booking_passengers` | Stores passenger details and assigned seat numbers |
| `booking_seats` | Stores active seat reservations for confirmed bookings |
| `activities` | Stores system activity logs |

## Seat Availability Logic

Seat availability is calculated per train and journey date. Confirmed seats are held in `booking_seats`. The database has a unique key on `train_id`, `journey_date`, and `seat_number`, which prevents duplicate confirmed reservations. When a booking is cancelled, the related rows in `booking_seats` are deleted, releasing the seats automatically.

## Security Measures

- PDO prepared statements for database queries
- Password hashing through PHP `password_hash`
- Login sessions for users and admins
- CSRF tokens on state-changing forms
- Server-side validation for route, date, seat, passenger, and account inputs
- Transaction-based booking and cancellation handling

## Core Workflows

1. User registers and logs in.
2. User searches trains by route and date.
3. System displays active trains with available seat counts.
4. User selects seats and enters passenger details.
5. System validates seat availability inside a database transaction.
6. System creates booking, passenger, and active seat records.
7. User receives a ticket with a unique PNR.
8. On cancellation, the booking status changes and active seats are released.

## Future Enhancements

- Payment gateway integration
- Email or SMS ticket notifications
- Coach-wise seat maps
- Refund processing
- Exportable PDF reports
- Role-based admin permissions
