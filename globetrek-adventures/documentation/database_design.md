# GlobeTrek Adventures - Database Design Documentation
## Travel and Tourism Management System Database Architecture

This document provides a detailed overview of the MySQL database architecture designed for GlobeTrek Adventures. It details the 17 normalized tables, entity-relationship models, indexing layout, and production security recommendations suitable for a commercial travel platform.

---

## 1. Entity-Relationship Diagram (Mermaid)

The following diagram represents the core logical model of the Travel and Tourism Management System:

```mermaid
erDiagram
    roles ||--o{ users : "governs"
    users ||--o{ bookings : "places"
    users ||--o{ inquiries : "submits"
    users ||--o{ reviews : "writes"
    users ||--o{ notifications : "receives"
    users ||--o{ activity_logs : "records"
    users ||--o| travel_guides : "specializes_as"
    package_categories ||--o{ tour_packages : "categorizes"
    destinations ||--o{ tour_packages : "targets"
    tour_packages ||--o{ bookings : "reserved_by"
    tour_packages ||--o{ reviews : "evaluated_in"
    bookings ||--o{ booking_travelers : "contains"
    bookings ||--o{ payments : "receipted_by"
    bookings ||--o{ invoices : "billed_via"
    bookings ||--o{ tour_assignments : "assigns"
    travel_guides ||--o{ tour_assignments : "performs"
```

---

## 2. Table Relationships and Cardinality

| Primary Entity | Foreign Entity | Relationship Type | Foreign Key column | Cascade / Delete Rules | Description |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `roles` | `users` | One-to-Many | `users.role_id` | `ON DELETE RESTRICT` | Prevents removing a role if active user records depend on it. |
| `users` | `travel_guides` | One-to-One / Many | `travel_guides.user_id` | `ON DELETE RESTRICT` | Connects specialized tour guide profiles directly to their staff user login credentials. |
| `users` | `bookings` | One-to-Many | `bookings.user_id` | `ON DELETE CASCADE` | Associates travel bookings to a customer account. Cascade rules remove bookings if a customer profile is hard deleted. |
| `package_categories` | `tour_packages` | One-to-Many | `tour_packages.category_id` | `ON DELETE RESTRICT` | Restricts removal of categories containing active tour packages. |
| `destinations` | `tour_packages` | One-to-Many | `tour_packages.destination_id` | `ON DELETE RESTRICT` | Links packages to destinations. Restricts removing target destinations that contain active tour packages. |
| `tour_packages` | `bookings` | One-to-Many | `bookings.package_id` | `ON DELETE RESTRICT` | Prevents deleting a tour package if travelers hold active bookings on it. |
| `bookings` | `booking_travelers` | One-to-Many | `booking_travelers.booking_id` | `ON DELETE CASCADE` | Manages multiple travelers under one booking. Cascade removes dependent travelers if the booking record is deleted. |
| `bookings` | `payments` | One-to-Many | `payments.booking_id` | `ON DELETE CASCADE` | Maps transactions/payments directly to a booking order. |
| `bookings` | `invoices` | One-to-Many | `invoices.booking_id` | `ON DELETE CASCADE` | Links billing documents and tax subtotals to bookings. |
| `travel_guides` | `tour_assignments` | One-to-Many | `tour_assignments.guide_id` | `ON DELETE CASCADE` | Assigns guides to bookings. |
| `bookings` | `tour_assignments` | One-to-Many | `tour_assignments.booking_id` | `ON DELETE CASCADE` | Links guide tour assignments to booking schedules. |
| `users` | `inquiries` | One-to-Many | `inquiries.user_id` | `ON DELETE SET NULL` | Retains contact center inquiry logs even if a user account is deleted. |
| `users` | `activity_logs` | One-to-Many | `activity_logs.user_id` | `ON DELETE SET NULL` | Audit logs persist as anonymous entries even if the initiating user profile is removed. |

---

## 3. Database Normalization Analysis

### First Normal Form (1NF)
- **Rule**: All columns contain atomic values, and each row has a unique identifier (Primary Key).
- **Compliance**: Multi-valued lists are avoided. For instance, `languages_spoken` in `travel_guides` is stored as a standardized comma-delimited string (or mapped separately) rather than multiple values in one row. Traveler names are split into `first_name` and `last_name` in `booking_travelers`.

### Second Normal Form (2NF)
- **Rule**: Meets 1NF, and all non-key columns depend entirely on the entire primary key (no partial dependency).
- **Compliance**: We separated `destinations` and `package_categories` into dedicated tables. In `tour_packages`, details about where a tour goes (destination country, description) or what type of trip it is (category name, category details) are not repeated. Instead, packages reference foreign keys `destination_id` and `category_id`.

### Third Normal Form (3NF)
- **Rule**: Meets 2NF, and no transitive dependencies exist (non-key columns do not depend on other non-key columns).
- **Compliance**: We isolated `roles` from `users`. If a role name or description changes, it changes in the `roles` table. The `users` table only stores a `role_id` foreign key. Similarly, `invoices` are separated from `bookings` to record separate billing metadata (issue dates, taxes, discounts, and overdue states) which keeps booking transactional logic separate from billing logic.

---

## 4. Indexing and Query Optimization Strategy

Indices are added to speed up query execution under high transaction loads:

1. **`idx_user_email` (Unique Index)**: Fast lookup for login authentication requests.
2. **`idx_bookings_status` (Standard Index)**: Accelerates dashboard queries checking for `pending` or `confirmed` bookings.
3. **`idx_bookings_travel_date` (Standard Index)**: Speeds up calendar/schedule queries and itinerary summaries.
4. **`idx_packages_dest_status` (Composite Index)**: Speeds up public searches (e.g. finding `active` packages targeting a specific destination `destination_id`).
5. **`idx_packages_cat_status` (Composite Index)**: Optimizes search queries filtering tours by category (e.g. `category_id` and availability status).
6. **`idx_payments_status` and `idx_invoices_status`**: Optimizes automated financial operations (overdue reminders, transaction audit lookups).

---

## 5. Security & Commercial Compliance Recommendations

### A. SQL Injection Prevention (PDO Parameters)
Avoid stitching raw variables into SQL strings. Database operations in PHP must use parameterized prepared statements:
```php
$stmt = $db->prepare("SELECT * FROM users WHERE email = :email AND deleted_at IS NULL LIMIT 1");
$stmt->execute([':email' => $userEmail]);
$user = $stmt->fetch();
```

### B. Secure Hashing
Passwords must never be stored in plain text. Always use PHP's native `password_hash` with `PASSWORD_BCRYPT` (generating a secure 60-character hash):
```php
$hashedPassword = password_hash($rawPassword, PASSWORD_BCRYPT);
```

### C. Soft Delete Enforcement
To prevent accidental loss of financial audit data, tables like `users`, `bookings`, `tour_packages`, and `destinations` use a `deleted_at` timestamp. Soft deletes are performed by setting `deleted_at = NOW()`.
Queries returning active records must filter:
```sql
SELECT * FROM tour_packages WHERE status = 'active' AND deleted_at IS NULL;
```

### D. Financial Compliance (PCI-DSS)
To ensure compliance with payment card standards, **never** store credit card numbers, CVV codes, or PINs in your database. GlobeTrek Adventures utilizes Stripe/PayPal payment gateways, storing only the secure transaction token (`transaction_reference`) in the `payments` table.

### E. Least Privilege Database Accounts
In production, do not connect using the `root` administrative account. Create a dedicated database user with limited privileges:
```sql
CREATE USER 'globetrek_app'@'localhost' IDENTIFIED BY 'secure_app_password';
GRANT SELECT, INSERT, UPDATE, DELETE ON globetrek_db.* TO 'globetrek_app'@'localhost';
FLUSH PRIVILEGES;
```
