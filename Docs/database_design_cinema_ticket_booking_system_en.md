# Database Design
**Project:** Cinema Ticket Booking System  
**Responsible:** Person 2 – Database Design

## 1. Design Overview
The database of the Cinema Ticket Booking System (`cinema_booking`) is designed using a relational model on MySQL, with the `InnoDB` engine to support transactions, row-level locking, and foreign key integrity. The system consists of 8 main tables used to manage users, movies, screens, seats, showtimes, seat status per showtime, and bookings.

## 2. ERD Diagram

```mermaid
erDiagram
    USERS {
        bigint id PK
        varchar full_name
        varchar email UK
        varchar password_hash
        timestamp created_at
    }

    MOVIES {
        bigint id PK
        varchar title
        varchar genre
        int duration_minutes
        varchar age_rating
        text description
        varchar poster_url
        tinyint is_active
    }

    SCREENS {
        bigint id PK
        varchar screen_name UK
        int total_rows
        int seats_per_row
    }

    SEATS {
        bigint id PK
        bigint screen_id FK
        char row_label
        int seat_number
        enum seat_type
    }

    SHOWTIMES {
        bigint id PK
        bigint movie_id FK
        bigint screen_id FK
        datetime starts_at
        decimal base_price
        enum status
    }

    SHOWTIME_SEATS {
        bigint id PK
        bigint showtime_id FK
        bigint seat_id FK
        enum status
    }

    BOOKINGS {
        bigint id PK
        char booking_code UK
        bigint user_id FK
        bigint showtime_id FK
        decimal total_amount
        enum status
        timestamp created_at
    }

    BOOKING_SEATS {
        bigint id PK
        bigint booking_id FK
        bigint showtime_id FK
        bigint seat_id FK
        decimal price
    }

    USERS ||--o{ BOOKINGS : places
    MOVIES ||--o{ SHOWTIMES : has
    SCREENS ||--o{ SEATS : contains
    SCREENS ||--o{ SHOWTIMES : hosts
    SHOWTIMES ||--o{ SHOWTIME_SEATS : makes_available
    SEATS ||--o{ SHOWTIME_SEATS : appears_in
    SHOWTIMES ||--o{ BOOKINGS : receives
    BOOKINGS ||--|{ BOOKING_SEATS : contains
    SHOWTIME_SEATS ||--o| BOOKING_SEATS : is_reserved_as
```

## 3. Detailed Description of Tables and Keys

* **`users` (Users):** Stores customer account information.
  * **PK:** `id`
  * **Unique:** `email` (prevents duplicate registered accounts)
  * **Main attributes:** `full_name`, `email`, `password_hash`, `created_at`
* **`movies` (Movies):** Stores the list of movies shown at the cinema.
  * **PK:** `id`
  * **Main attributes:** `title`, `genre`, `duration_minutes`, `age_rating`, `description`, `poster_url`, `is_active`
* **`screens` (Screens):** Stores screening room information and the number of rows/seats per row.
  * **PK:** `id`
  * **Unique:** `screen_name`
  * **Main attributes:** `screen_name`, `total_rows`, `seats_per_row`
* **`seats` (Physical seats):** Stores the actual seats of each screening room.
  * **PK:** `id`
  * **FK:** `screen_id` → `screens(id)`
  * **Unique:** `uq_screen_seat (screen_id, row_label, seat_number)` so each seat position in a screen exists only once.
  * **Main attributes:** `row_label`, `seat_number`, `seat_type` (`standard`, `vip`)
* **`showtimes` (Showtimes):** Stores screening schedules of each movie at a specific screen.
  * **PK:** `id`
  * **FK:** `movie_id` → `movies(id)`; `screen_id` → `screens(id)`
  * **Index:** `idx_showtimes_movie_date (movie_id, starts_at)` to speed up searching showtimes by movie and time.
  * **Main attributes:** `starts_at`, `base_price`, `status` (`scheduled`, `cancelled`, `finished`)
* **`showtime_seats` (Seat status per showtime):** Manages the available/booked status of each seat in each separate showtime.
  * **PK:** `id`
  * **FK:** `showtime_id` → `showtimes(id)`; `seat_id` → `seats(id)`
  * **Unique:** `uq_showtime_seat (showtime_id, seat_id)`
  * **Index:** `idx_inventory_status (showtime_id, status)` to support quickly filtering available seats of a showtime.
  * **Status attribute:** `status` (`available`, `booked`)
* **`bookings` (Bookings):** Stores general information for each successful booking transaction.
  * **PK:** `id`
  * **Unique:** `booking_code`
  * **FK:** `user_id` → `users(id)`; `showtime_id` → `showtimes(id)`
  * **Index:** `idx_bookings_user_date (user_id, created_at)` to support viewing a user's booking history.
  * **Main attributes:** `booking_code`, `total_amount`, `status` (`confirmed`, `cancelled`), `created_at`
* **`booking_seats` (Booked seat details):** Records each specific seat and ticket price included in a booking.
  * **PK:** `id`
  * **FK:** `booking_id` → `bookings(id)`; the pair `(showtime_id, seat_id)` → `showtime_seats(showtime_id, seat_id)`
  * **Unique:** `uq_booked_seat_per_show (showtime_id, seat_id)`
  * **Index:** `idx_booking_seats_booking (booking_id)`
  * **Main attributes:** `price`

## 4. Relationships Between Tables
* **`screens` (1) – (N) `seats`:** A screen has many physical seats; each seat belongs to a single screen.
* **`movies` (1) – (N) `showtimes`:** A movie can have many different showtimes.
* **`screens` (1) – (N) `showtimes`:** A screen can serve many showtimes at different time slots.
* **`showtimes` (1) – (N) `showtime_seats` and `seats` (1) – (N) `showtime_seats`:** The `showtime_seats` table acts as a junction table to separate the status of each seat for each specific showtime.
* **`users` (1) – (N) `bookings`:** A user can make many bookings.
* **`showtimes` (1) – (N) `bookings`:** A showtime can receive many bookings from customers.
* **`bookings` (1) – (N) `booking_seats`:** A booking can include one or more seats.
* **`showtime_seats` (1) – (0..1) `booking_seats`:** Each seat in a specific showtime can either be unbooked or recorded in at most one booking detail.

## 5. Design Supporting Double-Booking Prevention (Concurrency Control)
* **Separating `showtime_seats` from `seats`:** If booking status were stored directly on the `seats` table, the same physical seat could not be `booked` for one showtime and `available` for another. Separating `showtime_seats` gives each showtime an independent status record for each seat, making it convenient to lock the exact data row during a booking transaction.
* **Applying the `UNIQUE (showtime_id, seat_id)` constraint:** This constraint is placed on both `showtime_seats` and `booking_seats`. As a result, even if two transactions pass the application-level check at the same time, the database layer still prevents recording the same seat for two orders in the same showtime.
* **Using the `InnoDB` engine and Indexes:** `InnoDB` allows running transactions that ensure ACID properties and row-level locking mechanisms, combined with indexes such as `idx_inventory_status (showtime_id, status)` to reduce table scan time when multiple users search and book tickets simultaneously.
