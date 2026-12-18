CREATE DATABASE IF NOT EXISTS cinema_booking CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cinema_booking;

CREATE TABLE users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE movies (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(180) NOT NULL,
  genre VARCHAR(100) NOT NULL,
  duration_minutes SMALLINT UNSIGNED NOT NULL,
  age_rating VARCHAR(10) NOT NULL DEFAULT 'T13',
  description TEXT,
  poster_url VARCHAR(500) DEFAULT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE screens (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  screen_name VARCHAR(80) NOT NULL UNIQUE,
  total_rows TINYINT UNSIGNED NOT NULL DEFAULT 5,
  seats_per_row TINYINT UNSIGNED NOT NULL DEFAULT 8
) ENGINE=InnoDB;

CREATE TABLE seats (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  screen_id BIGINT UNSIGNED NOT NULL,
  row_label CHAR(2) NOT NULL,
  seat_number TINYINT UNSIGNED NOT NULL,
  seat_type ENUM('standard','vip') NOT NULL DEFAULT 'standard',
  CONSTRAINT fk_seats_screen FOREIGN KEY (screen_id) REFERENCES screens(id),
  CONSTRAINT uq_screen_seat UNIQUE (screen_id, row_label, seat_number)
) ENGINE=InnoDB;

CREATE TABLE showtimes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  movie_id BIGINT UNSIGNED NOT NULL,
  screen_id BIGINT UNSIGNED NOT NULL,
  starts_at DATETIME NOT NULL,
  base_price DECIMAL(10,2) NOT NULL,
  status ENUM('scheduled','cancelled','finished') NOT NULL DEFAULT 'scheduled',
  CONSTRAINT fk_showtimes_movie FOREIGN KEY (movie_id) REFERENCES movies(id),
  CONSTRAINT fk_showtimes_screen FOREIGN KEY (screen_id) REFERENCES screens(id),
  INDEX idx_showtimes_movie_date (movie_id, starts_at)
) ENGINE=InnoDB;

-- One inventory row represents one physical seat in one particular showtime.
-- It is created once, then locked during a booking transaction.
CREATE TABLE showtime_seats (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  showtime_id BIGINT UNSIGNED NOT NULL,
  seat_id BIGINT UNSIGNED NOT NULL,
  status ENUM('available','booked') NOT NULL DEFAULT 'available',
  CONSTRAINT fk_inventory_showtime FOREIGN KEY (showtime_id) REFERENCES showtimes(id),
  CONSTRAINT fk_inventory_seat FOREIGN KEY (seat_id) REFERENCES seats(id),
  CONSTRAINT uq_showtime_seat UNIQUE (showtime_id, seat_id),
  INDEX idx_inventory_status (showtime_id, status)
) ENGINE=InnoDB;

CREATE TABLE bookings (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_code CHAR(12) NOT NULL UNIQUE,
  user_id BIGINT UNSIGNED NOT NULL,
  showtime_id BIGINT UNSIGNED NOT NULL,
  total_amount DECIMAL(10,2) NOT NULL,
  status ENUM('confirmed','cancelled') NOT NULL DEFAULT 'confirmed',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_bookings_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_bookings_showtime FOREIGN KEY (showtime_id) REFERENCES showtimes(id),
  INDEX idx_bookings_user_date (user_id, created_at)
) ENGINE=InnoDB;

CREATE TABLE booking_seats (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id BIGINT UNSIGNED NOT NULL,
  showtime_id BIGINT UNSIGNED NOT NULL,
  seat_id BIGINT UNSIGNED NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  CONSTRAINT fk_booking_seats_booking FOREIGN KEY (booking_id) REFERENCES bookings(id),
  CONSTRAINT fk_booking_seats_inventory FOREIGN KEY (showtime_id, seat_id)
    REFERENCES showtime_seats(showtime_id, seat_id),
  CONSTRAINT uq_booked_seat_per_show UNIQUE (showtime_id, seat_id),
  INDEX idx_booking_seats_booking (booking_id)
) ENGINE=InnoDB;

INSERT INTO screens (screen_name,total_rows,seats_per_row) VALUES ('Aurora 01',5,8);
INSERT INTO movies (title,genre,duration_minutes,age_rating,description,poster_url) VALUES
('The Last Signal','Sci-Fi / Thriller',118,'T16','A mysterious signal changes the fate of a city.','https://images.unsplash.com/photo-1440404653325-ab127d49ffee?w=600'),
('Midnight Whisper','Horror',105,'T18','A quiet town hides a voice that should not exist.','https://images.unsplash.com/photo-1509248961158-e54f6934749c?w=600'),
('Beyond the Stars','Adventure',126,'T13','A group of explorers searches for a new world.','https://images.unsplash.com/photo-1446776811953-b23d57bd21aa?w=600');

INSERT INTO seats (screen_id,row_label,seat_number,seat_type) VALUES
(1,'A',1,'standard'),(1,'A',2,'standard'),(1,'A',3,'standard'),(1,'A',4,'standard'),(1,'A',5,'standard'),(1,'A',6,'standard'),(1,'A',7,'standard'),(1,'A',8,'standard'),
(1,'B',1,'standard'),(1,'B',2,'standard'),(1,'B',3,'standard'),(1,'B',4,'standard'),(1,'B',5,'standard'),(1,'B',6,'standard'),(1,'B',7,'standard'),(1,'B',8,'standard'),
(1,'C',1,'standard'),(1,'C',2,'standard'),(1,'C',3,'standard'),(1,'C',4,'standard'),(1,'C',5,'standard'),(1,'C',6,'standard'),(1,'C',7,'standard'),(1,'C',8,'standard'),
(1,'D',1,'vip'),(1,'D',2,'vip'),(1,'D',3,'vip'),(1,'D',4,'vip'),(1,'D',5,'vip'),(1,'D',6,'vip'),(1,'D',7,'vip'),(1,'D',8,'vip'),
(1,'E',1,'vip'),(1,'E',2,'vip'),(1,'E',3,'vip'),(1,'E',4,'vip'),(1,'E',5,'vip'),(1,'E',6,'vip'),(1,'E',7,'vip'),(1,'E',8,'vip');

INSERT INTO showtimes (movie_id,screen_id,starts_at,base_price) VALUES
(1,1,DATE_ADD(NOW(),INTERVAL 1 DAY),85000),
(2,1,DATE_ADD(NOW(),INTERVAL 1 DAY),90000),
(3,1,DATE_ADD(NOW(),INTERVAL 2 DAY),80000);

INSERT INTO showtime_seats (showtime_id,seat_id)
SELECT st.id, s.id FROM showtimes st JOIN seats s ON s.screen_id=st.screen_id;
