# GymPro Management System (CSE 2291)

A PHP + MySQL gym management website for a database course project.

## Features
- Registration and secure login (`password_hash` / `password_verify`)
- Role-based access: Admin, Staff, Member
- Member, trainer, plan, payment and attendance management
- Search, filtering and sorting
- Dashboard statistics
- MySQL relationships, joins, aggregate queries, subqueries
- Stored procedures, function and payment triggers
- CSRF token checks on forms and PDO prepared statements

## Requirements
- XAMPP (Apache + MySQL) or equivalent
- PHP 8.0+ with PDO MySQL enabled
- MySQL 8.0+ recommended

## Installation (XAMPP)
1. Extract this folder into `C:\xampp\htdocs\gym-management`.
2. Start Apache and MySQL from XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin`.
4. Create/import the database by using **Import** and selecting `database.sql`.
   - The SQL script creates `gym_management` and its tables, sample plans, procedures, function and triggers.
   - If your MySQL user requires a password, edit `config/database.php`.
5. Open `http://localhost/gym-management/setup.php`.
6. Create the first Admin account. Setup automatically locks after the first user is created.
7. Log in at `http://localhost/gym-management/login.php`.

## Create staff/trainer accounts
- Admin can add trainer profiles from the Trainers page. The created trainer's login role is `staff`.
- For a normal staff account, register a member account, then promote the account through phpMyAdmin:
  `UPDATE users SET role='staff' WHERE email='staff@example.com';`
  (This account will not have a trainer profile unless you also add one in `trainers`.)

## Important paths
- `database.sql`: schema, seed plans, stored procedures, function, triggers
- `config/database.php`: PDO connection settings
- `setup.php`: one-time initial Admin creation
- `admin/staff pages`: implemented through role-protected PHP pages at project root

## Course demonstration checklist
1. Register a member and sign in.
2. Create Admin using setup, then add member and trainer records.
3. Demonstrate CRUD, search/filter/sort, dashboard.
4. Show one-to-one, one-to-many and many-to-many relationships in the ERD.
5. Run SQL examples from your report in phpMyAdmin.
6. Demonstrate `AddPayment`, `GetMemberPayments`, `TotalPayment`, and payment log triggers.
7. Explain normalization and role-based access.

## Security / production note
This is a classroom starter project. Before public deployment, add production-grade HTTPS, rate limiting, stronger audit logging, strict authorization review, backups, and environment-based secret configuration. Do not publish real user data or database credentials.
