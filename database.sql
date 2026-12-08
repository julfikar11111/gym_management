CREATE DATABASE IF NOT EXISTS gym_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gym_management;

SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS payment_logs, member_trainers, attendance, payments, trainers, members, plans, users;
SET FOREIGN_KEY_CHECKS=1;

CREATE TABLE users (
 user_id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL,
 email VARCHAR(150) NOT NULL UNIQUE,
 password VARCHAR(255) NOT NULL,
 role ENUM('admin','staff','member') NOT NULL DEFAULT 'member',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payment_requests (
  request_id INT AUTO_INCREMENT PRIMARY KEY,
  member_id INT NOT NULL,
  plan_id INT NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  method VARCHAR(30) NOT NULL,
  start_from_today TINYINT(1) NOT NULL DEFAULT 0,
  status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  reviewed_at DATETIME NULL,
  reviewed_by INT NULL,
  FOREIGN KEY (member_id) REFERENCES members(member_id),
  FOREIGN KEY (plan_id) REFERENCES plans(plan_id),
  FOREIGN KEY (reviewed_by) REFERENCES users(user_id)
);

CREATE TABLE plans (
 plan_id INT AUTO_INCREMENT PRIMARY KEY,
 plan_name VARCHAR(100) NOT NULL UNIQUE,
 price DECIMAL(10,2) NOT NULL CHECK(price >= 0),
 duration_months INT NOT NULL CHECK(duration_months > 0),
 description VARCHAR(255) NULL
) ENGINE=InnoDB;

CREATE TABLE members (
 member_id INT AUTO_INCREMENT PRIMARY KEY,
 user_id INT NOT NULL UNIQUE,
 plan_id INT NOT NULL,
 phone VARCHAR(25) NULL,
 join_date DATE NOT NULL,
 expiry_date DATE NOT NULL,
 status ENUM('active','inactive') NOT NULL DEFAULT 'active',
 CONSTRAINT fk_members_user FOREIGN KEY(user_id) REFERENCES users(user_id) ON DELETE CASCADE,
 CONSTRAINT fk_members_plan FOREIGN KEY(plan_id) REFERENCES plans(plan_id),
 CHECK(expiry_date >= join_date)
) ENGINE=InnoDB;

CREATE TABLE trainers (
 trainer_id INT AUTO_INCREMENT PRIMARY KEY,
 user_id INT NOT NULL UNIQUE,
 specialization VARCHAR(100) NULL,
 salary DECIMAL(10,2) NOT NULL DEFAULT 0 CHECK(salary >= 0),
 phone VARCHAR(25) NULL,
 CONSTRAINT fk_trainers_user FOREIGN KEY(user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE payments (
 payment_id INT AUTO_INCREMENT PRIMARY KEY,
 member_id INT NOT NULL,
 amount DECIMAL(10,2) NOT NULL CHECK(amount > 0),
 payment_date DATE NOT NULL,
 method ENUM('Cash','Card','Online','Bank') NOT NULL DEFAULT 'Cash',
 note VARCHAR(255) NULL,
 CONSTRAINT fk_payments_member FOREIGN KEY(member_id) REFERENCES members(member_id)
) ENGINE=InnoDB;

CREATE TABLE attendance (
 attendance_id INT AUTO_INCREMENT PRIMARY KEY,
 member_id INT NOT NULL,
 check_in DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 check_out DATETIME NULL,
 CONSTRAINT fk_attendance_member FOREIGN KEY(member_id) REFERENCES members(member_id),
 CHECK(check_out IS NULL OR check_out >= check_in)
) ENGINE=InnoDB;

CREATE TABLE member_trainers (
 id INT AUTO_INCREMENT PRIMARY KEY,
 member_id INT NOT NULL,
 trainer_id INT NOT NULL,
 assigned_date DATE NOT NULL DEFAULT (CURRENT_DATE),
 UNIQUE KEY uq_member_trainer(member_id, trainer_id),
 FOREIGN KEY(member_id) REFERENCES members(member_id) ON DELETE CASCADE,
 FOREIGN KEY(trainer_id) REFERENCES trainers(trainer_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE payment_logs (
 log_id INT AUTO_INCREMENT PRIMARY KEY,
 payment_id INT NOT NULL,
 action_name VARCHAR(20) NOT NULL,
 log_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(payment_id) REFERENCES payments(payment_id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO plans(plan_name,price,duration_months,description) VALUES
('Monthly',2000,1,'One month gym access'),
('Quarterly',5500,3,'Three months gym access'),
('Yearly',18000,12,'Twelve months gym access');

-- Demo accounts are created by setup.php using password_hash().
-- Create admin/staff/member accounts through the registration screen,
-- then promote the first account to admin using the README instructions.

DELIMITER //
CREATE PROCEDURE AddPayment(IN p_member_id INT, IN p_amount DECIMAL(10,2), IN p_method VARCHAR(30))
BEGIN
 IF p_amount <= 0 THEN
   SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Payment must be greater than zero';
 END IF;
 INSERT INTO payments(member_id,amount,payment_date,method)
 VALUES(p_member_id,p_amount,CURDATE(),p_method);
END//

CREATE PROCEDURE GetMemberPayments(IN p_member_id INT)
BEGIN
 SELECT payment_id,amount,payment_date,method,note
 FROM payments WHERE member_id=p_member_id ORDER BY payment_date DESC;
END//

CREATE FUNCTION TotalPayment(p_member_id INT)
RETURNS DECIMAL(10,2)
READS SQL DATA
BEGIN
 DECLARE total DECIMAL(10,2);
 SELECT COALESCE(SUM(amount),0) INTO total FROM payments WHERE member_id=p_member_id;
 RETURN total;
END//

CREATE TRIGGER before_payment_insert
BEFORE INSERT ON payments
FOR EACH ROW
BEGIN
 IF NEW.amount <= 0 THEN
   SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Payment must be greater than zero';
 END IF;
END//

CREATE TRIGGER after_payment_insert
AFTER INSERT ON payments
FOR EACH ROW
BEGIN
 INSERT INTO payment_logs(payment_id,action_name) VALUES(NEW.payment_id,'INSERT');
END//
DELIMITER ;
