# SYSTEM TESTING REPORT, CONCURRENT SEAT BOOKING SIMULATION & REPORT FORMATTING

*Project 1: Cinema Ticket Booking System (Aurora Cinema) — Responsible section: Member 6*

## 1. System Testing Overview & Test Environment

| Component | Actual Configuration |
|   |   |
| Operating System | Windows 11 (64 bit) |
| Web Server & Runtime | XAMPP v3.3.1 — Apache HTTP Server + PHP 8.2.36 (PDO MySQL) |
| Database Management System | MySQL / MariaDB (InnoDB engine, utf8mb4 character set) |
| Concurrency Handling Mechanism | BEGIN TRANSACTION, SELECT ... FOR UPDATE, COMMIT, ROLLBACK, UNIQUE(showtime_id, seat_id) |
| Manual Testing | 2 independent browser sessions (regular Chrome + Chrome Incognito) |
| Automated Simulation Tool | Python 3.14 (tests/concurrency_test.py using threading.Barrier & ThreadPoolExecutor) |
| Data Integrity Verification Tool | MySQL CLI / phpMyAdmin (tests/verify_integrity.sql) |

*Table 1: System testing and concurrency simulation environment.*

### 1.1 Functional, Validation & Security Test Cases

| TC ID | Module | Test Scenario | Expected Result | Actual Result | Conclusion |
|   |   |   |   |   |   |
| TC F01 | Account | Register a valid account | Create the account and redirect to index.php | Account created and login successful | PASS |
| TC F02 | Account | Register with an existing email address | Reject the request and display a duplicate email error | Error displayed; no duplicate record created | PASS |
| TC F03 | Account | Register with a password shorter than 8 characters | Reject the request and display a password length error | Appropriate error message displayed | PASS |
| TC F04 | Account | Log in with correct credentials | Create a session and display the username | Login successful | PASS |
| TC F05 | Account | Log in with an incorrect password | Reject the request and report an incorrect email/password | Error warning displayed | PASS |
| TC F06 | Movies & Showtimes | View the movie list and showtimes | Display currently showing movies and upcoming showtimes | Displayed completely and accurately | PASS |
| TC F07 | Seat Map | Select 1 Standard seat + 1 VIP seat | Subtotal = base price + (base price + 20,000 VND) | Calculation correct in both the interface and database | PASS |
| TC F08 | Booking | Book 1 to 8 available seats | Redirect to booking_success.php | Booking successful; seats changed to booked status | PASS |
| TC F09 | Booking History | Open the My Tickets page (my_bookings.php) | Display ticket code, movie, seats, and total amount | Information displayed accurately | PASS |
| TC F10 | Constraints | Submit a request for 0 seats or more than 8 seats | Reject the request and report the seat limit | Request blocked; no database record created | PASS |
| TC F11 | Security | Send a POST request to book.php without logging in | Redirect to login.php | Redirected to login.php | PASS |
| TC F12 | Security | Send a POST request to book.php with an invalid CSRF token | Return HTTP error code 419 | Returned HTTP 419; request blocked | PASS |

*Table 2: Functional, data validation, and security test results (12/12 PASSED).*

## 2. Multiple Users Booking the Same Seat (Concurrency Simulation)

To demonstrate that the system thoroughly prevents duplicate seat bookings when multiple users operate simultaneously, we combined manual testing using 2 independent browser windows with an automated multithreaded simulation (tests/concurrency_test.py). Each simulated user has a separate session cookie and CSRF token. The requests are then synchronized at a threading.Barrier to send POST requests to book.php through Apache/PHP and MySQL at the same millisecond.

| TC ID | Simulation Scenario | Concurrent Participants | Expected Result | Actual Measured Result | Conclusion |
|   |   |   |   |   |   |
| TC C01 | 2 users book the same seat in the same showtime | User A & User B both book seat A05 (Showtime 1) | Exactly 1 user succeeds; 1 user is rejected | User A succeeds (20.7 ms, booking code 930688D7FA93); User B is rejected (36.0 ms) | PASS |
| TC C02 | 5 users compete for the same seat (stress test) | Users 1–5 all book seat A06 (Showtime 1) | Exactly 1 user succeeds; 4 users are rejected | User 5 succeeds (30.6 ms, booking code 2106B1DE34B1); the other 4 users are rejected (29.2–60.2 ms) | PASS |
| TC C03 | 2 users book 2 different seats in the same showtime | User A books B01; User B books B02 (Showtime 1) | Both bookings succeed concurrently | User A (44.5 ms) and User B (74.9 ms) both book successfully | PASS |
| TC C04 | Overlapping multi seat booking (full rollback) | User A: C01+C02; User B: C02+C03 (Showtime 1) | 1 user succeeds; the other user's transaction is fully rolled back | User A succeeds (31.0 ms, 2 seats); User B is fully rolled back (46.1 ms, seat C03 remains available) | PASS |
| TC C05 | Same physical seat but different showtimes | User A: A01 (Showtime 1); User B: A01 (Showtime 2) | Both bookings succeed independently | User A (44.3 ms, 85,000 VND) and User B (60.8 ms, 90,000 VND) both succeed | PASS |
| TC C06 | Refresh the seat map after another user has booked | User B reloads seats.php?showtime_id=1 | Seat A05 changes to Booked status and becomes unselectable | Seat A05 is disabled and cannot be selected again | PASS |

*Table 3: Concurrency testing scenarios and experimental results (6/6 PASSED).*

**Deadlock Prevention Analysis:** In book.php, seat records are locked in a fixed ascending order using the statement `ORDER BY ss.seat_id FOR UPDATE`. Locking records in a predefined order helps eliminate circular deadlock risks when two users attempt to book overlapping seat combinations, as demonstrated by TC C04.

### 2.1 Actual Terminal Execution Log (tests/test_results_log.txt)

```text
==============================================================================
AURORA CINEMA   AUTOMATED CONCURRENCY TEST EXECUTION LOG
Timestamp : 2026 12 18 00:30:43 | Target: http://localhost/cinema_booking
==============================================================================
[TC C01] Two users concurrently book SAME seat (A05, seat_id=5) in Showtime 1
   User A | showtime=1 seats=[5] | SUCCESS | 20.7 ms | Booking confirmed
   User B | showtime=1 seats=[5] | REJECTED | 36.0 ms | Seat already booked
 => Result: PASS (expected 1 success, got 1)
[TC C02] Five users concurrently book SAME seat (A06, seat_id=6) in Showtime 1
   User 1..4 | showtime=1 seats=[6] | REJECTED | 29.2 60.2 ms | Seat already booked
   User 5 | showtime=1 seats=[6] | SUCCESS | 30.6 ms       | Booking confirmed
 => Result: PASS (expected 1 success, got 1)
[TC C03] Two users book DIFFERENT seats (B01=9 and B02=10) in Showtime 1
   User A | showtime=1 seats=[9] | SUCCESS | 44.5 ms | Booking confirmed
   User B | showtime=1 seats=[10] | SUCCESS | 74.9 ms | Booking confirmed
 => Result: PASS (expected 2 success, got 2)
[TC C04] Overlapping multi seat rollback (C01+C02 vs C02+C03) in Showtime 1
   User A | showtime=1 seats=[17,18] | SUCCESS | 31.0 ms | Booking confirmed
   User B | showtime=1 seats=[18,19] | REJECTED | 46.1 ms | Full rollback
 => Result: PASS (expected 1 success, got 1)
[TC C05] Same physical seat (A01=1) in DIFFERENT showtimes (1 vs 2)
   User A | showtime=1 seats=[1] | SUCCESS | 44.3 ms | Booking confirmed
   User B | showtime=2 seats=[1] | SUCCESS | 60.8 ms | Booking confirmed
 => Result: PASS (expected 2 success, got 2)
OVERALL SUITE RESULT: ALL PASSED (5/5 Concurrency Scenarios)
```

*Figure 1: Actual execution log when running concurrency_test.py on XAMPP.*

## 3. Summary of Results & Database Integrity Verification

Immediately after all concurrency test scenarios were completed, the tests/verify_integrity.sql script was executed directly on the cinema_booking database in MySQL to verify that no data inconsistencies had occurred.

| Check | SQL Data Integrity Criterion | Expected | Actual | Conclusion |
|   |   |   |   |   |
| 1 | Check for duplicate pairs (showtime_id, seat_id) in booking_seats | 0 rows | 0 rows | PASS |
| 2 | Compare the number of booked seats in showtime_seats with booking_seats | Equal | 8 = 8 (exact match) | PASS |
| 3 | Check for orphan bookings (an order with 0 seats due to a rollback error) | 0 rows | 0 rows | PASS |
| 4 | Check for total amount discrepancies (total_amount compared with SUM(price)) | 0 discrepancies | 0 discrepancies | PASS |

*Table 4: Data integrity verification results after testing (4/4 PASSED).*

| Booking Code | User | Movie Title | Showtime | Seats Booked | Total Amount (VND) | Date |
|   |   |   |   |   |   :|   |
| 930688D7FA93 | Tester User A | The Last Signal | 1 | A05 | 85,000 | 2026 12 18 |
| 2106B1DE34B1 | Tester User 5 | The Last Signal | 1 | A06 | 85,000 | 2026 12 18 |
| 6D7A7BC3B27F | Tester User A | The Last Signal | 1 | B01 | 85,000 | 2026 12 18 |
| 0847958E8CB3 | Tester User B | The Last Signal | 1 | B02 | 85,000 | 2026 12 18 |
| 8AA19065701D | Tester User A | The Last Signal | 1 | C01, C02 | 170,000 | 2026 12 18 |
| D420BDFAA4AF | Tester User A | The Last Signal | 1 | A01 | 85,000 | 2026 12 18 |
| CB65F6789F55 | Tester User B | Midnight Whisper | 2 | A01 | 90,000 | 2026 12 18 |

*Table 5: Confirmed tickets in MySQL after concurrency testing (7 bookings, 8 seats, 0 duplicates).*

### 3.1 Overall Evaluation

A total of 18 test scenarios (12 functional/security tests and 6 concurrency tests) achieved a 100% success rate (18/18 PASSED), with fast response times (20.7 ms – 74.9 ms). The two layer protection mechanism, consisting of InnoDB row level locking (SELECT ... FOR UPDATE) combined with a database level UNIQUE constraint, demonstrated its ability to prevent duplicate seat bookings and data errors during concurrent access.
