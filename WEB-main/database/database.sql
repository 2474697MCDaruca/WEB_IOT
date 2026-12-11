-- Resort360 / MariaDB 10.4+ / MySQL 8.0+. Import into an empty database.
SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS resort360 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE resort360;
CREATE TABLE roles (id INT PRIMARY KEY, name VARCHAR(30) NOT NULL UNIQUE) ENGINE=InnoDB;
INSERT INTO roles VALUES (1,'admin'),(2,'receptionist'),(3,'staff'),(4,'guest');
CREATE TABLE permissions (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(60) NOT NULL UNIQUE) ENGINE=InnoDB;
INSERT INTO permissions(name) VALUES ('reservations.manage'),('guests.manage'),('facilities.read'),('facilities.manage'),('facilities.availability'),('payments.manage'),('payments.void'),('maintenance.manage'),('monitoring.read'),('devices.manage'),('reports.read'),('users.manage'),('audit.read');
CREATE TABLE role_permissions (role_id INT NOT NULL, permission_id INT NOT NULL, PRIMARY KEY(role_id,permission_id), FOREIGN KEY(role_id) REFERENCES roles(id), FOREIGN KEY(permission_id) REFERENCES permissions(id)) ENGINE=InnoDB;
INSERT INTO role_permissions SELECT 1,id FROM permissions;
INSERT INTO role_permissions SELECT 2,id FROM permissions WHERE name IN ('reservations.manage','guests.manage','facilities.read','facilities.availability','payments.manage');
INSERT INTO role_permissions SELECT 3,id FROM permissions WHERE name IN ('facilities.read','maintenance.manage','monitoring.read');
CREATE TABLE users (id INT AUTO_INCREMENT PRIMARY KEY, role_id INT NOT NULL, name VARCHAR(100) NOT NULL, email VARCHAR(190) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL, active TINYINT NOT NULL DEFAULT 1, session_version INT NOT NULL DEFAULT 1, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, FOREIGN KEY(role_id) REFERENCES roles(id), CHECK(active IN (0,1))) ENGINE=InnoDB;
CREATE TABLE guests (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NULL UNIQUE, name VARCHAR(100) NOT NULL, email VARCHAR(190) NOT NULL, phone VARCHAR(40) NOT NULL, address VARCHAR(255) NOT NULL DEFAULT '', archived_at DATETIME NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, FOREIGN KEY(user_id) REFERENCES users(id), INDEX(name), INDEX(email)) ENGINE=InnoDB;
CREATE TABLE facilities (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL UNIQUE, type ENUM('room','cottage','facility') NOT NULL, capacity INT NOT NULL, nightly_rate DECIMAL(12,2) NOT NULL, status ENUM('available','maintenance') NOT NULL DEFAULT 'available', description TEXT NOT NULL, image_path VARCHAR(255) NOT NULL DEFAULT '', archived_at DATETIME NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, CHECK(capacity>0), CHECK(nightly_rate>=0)) ENGINE=InnoDB;
INSERT INTO facilities(name,type,capacity,nightly_rate,description,image_path) VALUES ('Ocean Room 2','room',2,2500,CONCAT_WS(CHAR(10),'Room Inclusions:','Airconditioned Rooms','Bed + Extra Mattress','Own/ Common CR','Own Kitchen','Free use of Kitchen Utensils','Free WiFi','Details:','Beach Front + Swimming Pool Access','No Corkage Fee','Entrance Fee:','Adult Entrance Fee: 100','Child Entrance Fee: 50','Entrance fees apply separately from room rates.','Highlight:','PERFECT FOR FAMILY, BARKADA & TEAM OUTING!'),'assets/img/ocean-room-2-clean.png'),('Family Room 1','room',6,4500,CONCAT_WS(CHAR(10),'Room Inclusions:','Airconditioned Rooms','Bed + Extra Mattress','Own/ Common CR','Own Kitchen','Free use of Kitchen Utensils','Free WiFi','Details:','Beach Front + Swimming Pool Access','No Corkage Fee','Entrance Fee:','Adult Entrance Fee: 100','Child Entrance Fee: 50','Entrance fees apply separately from room rates.','Highlight:','PERFECT FOR FAMILY, BARKADA & TEAM OUTING!'),'assets/img/family-room-1-clean.png'),('Demo · Garden Cottage 01','cottage',8,1800,'Sample cottage using the documented nightly booking assumption.','assets/img/garden-cottage-01.jpeg'),('Demo · Pool Area','facility',20,0,'Non-bookable facility for maintenance and monitoring.',''),('Ocean Room 1','room',10,2500,CONCAT_WS(CHAR(10),'Room Inclusions:','Airconditioned Rooms','Bed + Extra Mattress','Own/ Common CR','Own Kitchen','Free use of Kitchen Utensils','Free WiFi','Details:','Beach Front + Swimming Pool Access','No Corkage Fee','Entrance Fee:','Adult Entrance Fee: 100','Child Entrance Fee: 50','Entrance fees apply separately from room rates.','Highlight:','PERFECT FOR FAMILY, BARKADA & TEAM OUTING!'),'assets/img/ocean-room-1-clean.png'),('Family Room 2','room',10,4500,CONCAT_WS(CHAR(10),'Room Inclusions:','Airconditioned Rooms','Bed + Extra Mattress','Own/ Common CR','Own Kitchen','Free use of Kitchen Utensils','Free WiFi','Details:','Beach Front + Swimming Pool Access','No Corkage Fee','Entrance Fee:','Adult Entrance Fee: 100','Child Entrance Fee: 50','Entrance fees apply separately from room rates.','Highlight:','PERFECT FOR FAMILY, BARKADA & TEAM OUTING!'),'assets/img/family-room-2-clean.png');
UPDATE facilities
SET description=CONCAT_WS(CHAR(10),
    'Room Inclusions:',
    'Airconditioned Rooms',
    'Bed + Extra Mattress',
    'Own/ Common CR',
    'Own Kitchen',
    'Free use of Kitchen Utensils',
    'Free WiFi',
    'Details:',
    'Beach Front + Swimming Pool Access',
    'No Corkage Fee',
    'Entrance Fee:',
    'Adult Entrance Fee: 100',
    'Child Entrance Fee: 50',
    'Entrance fees apply separately from room rates.',
    'Highlight:',
    'PERFECT FOR FAMILY, BARKADA & TEAM OUTING!')
WHERE name IN ('Ocean Room 1','Ocean Room 2','Family Room 1','Family Room 2') AND type='room';

UPDATE facilities
SET description=CONCAT_WS(CHAR(10),
    'Room Inclusions:',
    'Kubo Rooms (Fan/AC): Day Tour & Overnight Available',
    'With WiFi',
    'Free use of Griller',
    'Common CR',
    'Free Tent Pitch (Pwede mag dala ng sariling Tent)',
    'Free Use of Swimming Pool',
    'Bed Capacity good for 5 persons',
    'Extra mattress Available',
    'Additional ₱250 if magluluto',
    'Overnight Time: 10 AM Check-in | 9 AM Check-Out',
    'Details:',
    'Beach Front + Swimming Pool Access',
    'Entrance Fee:',
    'Adult Entrance Fee: 100',
    'Child Entrance Fee: 50',
    'Entrance fees apply separately from room rates.',
    'No Corkage Fee',
    'Highlight:',
    'Perfect for Family, Barkada & Team Outing!')
WHERE name='Demo · Garden Cottage 01' AND type='cottage';
CREATE TABLE reservation_groups (id INT AUTO_INCREMENT PRIMARY KEY, reference VARCHAR(30) NOT NULL UNIQUE, created_by INT NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(created_by) REFERENCES users(id)) ENGINE=InnoDB;
CREATE TABLE reservations (id INT AUTO_INCREMENT PRIMARY KEY, group_id INT NULL, reference VARCHAR(30) NOT NULL UNIQUE, guest_id INT NOT NULL, facility_id INT NOT NULL, arrival DATE NOT NULL, departure DATE NOT NULL, guests_count INT NOT NULL, nightly_rate DECIMAL(12,2) NOT NULL, total DECIMAL(12,2) NOT NULL, status ENUM('pending','confirmed','checked_in','checked_out','cancelled','rejected') NOT NULL DEFAULT 'pending', notes VARCHAR(1000) NOT NULL DEFAULT '', created_by INT NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, FOREIGN KEY(group_id) REFERENCES reservation_groups(id), FOREIGN KEY(guest_id) REFERENCES guests(id), FOREIGN KEY(facility_id) REFERENCES facilities(id), FOREIGN KEY(created_by) REFERENCES users(id), INDEX idx_reservations_group_id (group_id), INDEX(facility_id,arrival,departure,status), INDEX(guest_id,status), CHECK(departure>arrival), CHECK(guests_count>0), CHECK(total>=0)) ENGINE=InnoDB;
CREATE TABLE payments (id INT AUTO_INCREMENT PRIMARY KEY, reservation_id INT NOT NULL, amount DECIMAL(12,2) NOT NULL, method ENUM('cash','bank_transfer','ewallet','card_record') NOT NULL, reference VARCHAR(100) NOT NULL DEFAULT '', notes VARCHAR(500) NOT NULL DEFAULT '', recorded_by INT NOT NULL, voided_at DATETIME NULL, void_reason VARCHAR(500) NULL, voided_by INT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, FOREIGN KEY(reservation_id) REFERENCES reservations(id), FOREIGN KEY(recorded_by) REFERENCES users(id), FOREIGN KEY(voided_by) REFERENCES users(id), INDEX(reservation_id,voided_at), CHECK(amount>0)) ENGINE=InnoDB;
CREATE TABLE maintenance (id INT AUTO_INCREMENT PRIMARY KEY, facility_id INT NOT NULL, title VARCHAR(150) NOT NULL, description VARCHAR(2000) NOT NULL, priority ENUM('low','normal','high','urgent') NOT NULL DEFAULT 'normal', status ENUM('open','in_progress','completed','cancelled') NOT NULL DEFAULT 'open', assigned_to INT NULL, resolution VARCHAR(2000) NOT NULL DEFAULT '', created_by INT NOT NULL, completed_at DATETIME NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, FOREIGN KEY(facility_id) REFERENCES facilities(id), FOREIGN KEY(assigned_to) REFERENCES users(id), FOREIGN KEY(created_by) REFERENCES users(id), INDEX(status,priority)) ENGINE=InnoDB;
CREATE TABLE devices (id INT AUTO_INCREMENT PRIMARY KEY, facility_id INT NULL, name VARCHAR(100) NOT NULL, sensor_type VARCHAR(16) NOT NULL DEFAULT 'temperature', key_hash CHAR(64) NOT NULL UNIQUE, active TINYINT NOT NULL DEFAULT 1, min_temp DECIMAL(6,2) NOT NULL DEFAULT 15, max_temp DECIMAL(6,2) NOT NULL DEFAULT 40, stale_minutes INT NOT NULL DEFAULT 5, last_seen DATETIME NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, FOREIGN KEY(facility_id) REFERENCES facilities(id), CHECK(min_temp<max_temp), CHECK(stale_minutes BETWEEN 1 AND 1440)) ENGINE=InnoDB;
CREATE TABLE readings (id BIGINT AUTO_INCREMENT PRIMARY KEY, device_id INT NOT NULL, sample_id VARCHAR(80) NOT NULL, temperature DECIMAL(6,2) NOT NULL, humidity DECIMAL(5,2) NULL CHECK(humidity BETWEEN 0 AND 100), received_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(device_id) REFERENCES devices(id), UNIQUE(device_id,sample_id), INDEX(device_id,received_at), CHECK(temperature BETWEEN -55 AND 125)) ENGINE=InnoDB;
CREATE TABLE notifications (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, message VARCHAR(500) NOT NULL, read_at DATETIME NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(user_id) REFERENCES users(id), INDEX(user_id,read_at)) ENGINE=InnoDB;
CREATE TABLE audit_logs (id BIGINT AUTO_INCREMENT PRIMARY KEY, user_id INT NULL, action VARCHAR(60) NOT NULL, entity VARCHAR(60) NOT NULL, entity_id INT NULL, details VARCHAR(1000) NOT NULL DEFAULT '', ip VARCHAR(45) NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(user_id) REFERENCES users(id), INDEX(created_at), INDEX(entity,entity_id)) ENGINE=InnoDB;
CREATE TABLE auth_attempts (id BIGINT AUTO_INCREMENT PRIMARY KEY, bucket CHAR(64) NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX(bucket,created_at)) ENGINE=InnoDB;
CREATE TABLE password_resets (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, token_hash VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE, expires_at DATETIME NOT NULL, used_at DATETIME NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(user_id) REFERENCES users(id)) ENGINE=InnoDB;

-- Additive upgrade for installed databases. Existing bookings and payments are retained.
CREATE TABLE IF NOT EXISTS cash_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reference VARCHAR(30) NOT NULL UNIQUE,
    reservation_id INT NOT NULL,
    guest_id INT NOT NULL,
    guest_name VARCHAR(100) NOT NULL,
    facility_name VARCHAR(100) NOT NULL,
    arrival DATE NOT NULL,
    departure DATE NOT NULL,
    total_at_issue DECIMAL(12,2) NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    notes VARCHAR(500) NOT NULL DEFAULT '',
    state ENUM('pending','paid','cancelled') NOT NULL DEFAULT 'pending',
    payment_id INT NULL UNIQUE,
    payment_method ENUM('cash','ewallet','bank_transfer') NOT NULL DEFAULT 'cash',
    payment_provider VARCHAR(30) NOT NULL DEFAULT '',
    transaction_reference VARCHAR(100) NOT NULL DEFAULT '',
    created_by INT NOT NULL,
    cancelled_reason VARCHAR(500) NULL,
    cancelled_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY(reservation_id) REFERENCES reservations(id),
    FOREIGN KEY(guest_id) REFERENCES guests(id),
    FOREIGN KEY(payment_id) REFERENCES payments(id),
    FOREIGN KEY(created_by) REFERENCES users(id),
    INDEX(reservation_id,state),
    INDEX(guest_id,created_at),
    CHECK(amount>0)
) ENGINE=InnoDB;
ALTER TABLE cash_requests ADD COLUMN IF NOT EXISTS payment_plan ENUM('full','half','custom') NOT NULL DEFAULT 'full', ADD COLUMN IF NOT EXISTS policy_accepted_at DATETIME NULL;
ALTER TABLE reservations ADD COLUMN IF NOT EXISTS cancellation_reason VARCHAR(1000) NOT NULL DEFAULT '', ADD COLUMN IF NOT EXISTS cancellation_origin VARCHAR(10) NOT NULL DEFAULT '', ADD COLUMN IF NOT EXISTS reschedule_fees DECIMAL(12,2) NOT NULL DEFAULT 0;
CREATE TABLE IF NOT EXISTS reservation_emails (
 id INT AUTO_INCREMENT PRIMARY KEY, reservation_id INT NULL, recipient VARCHAR(190) NOT NULL, recipient_name VARCHAR(100) NOT NULL, subject VARCHAR(255) NOT NULL, body TEXT NOT NULL,
 status ENUM('pending','sending','sent','failed') NOT NULL DEFAULT 'pending', attempts INT NOT NULL DEFAULT 0, last_error VARCHAR(1000) NULL, next_attempt_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, sent_at DATETIME NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(reservation_id) REFERENCES reservations(id), INDEX(status,next_attempt_at)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS reschedule_requests (
 id INT AUTO_INCREMENT PRIMARY KEY, reservation_id INT NOT NULL, arrival DATE NOT NULL, departure DATE NOT NULL, reason VARCHAR(1000) NOT NULL,
 status ENUM('requested','quoted','accepted','rejected','cancelled') NOT NULL DEFAULT 'requested', fee DECIMAL(12,2) NULL, new_total DECIMAL(12,2) NULL, note VARCHAR(1000) NOT NULL DEFAULT '', reviewed_by INT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(reservation_id) REFERENCES reservations(id), FOREIGN KEY(reviewed_by) REFERENCES users(id), INDEX(reservation_id,status)
) ENGINE=InnoDB;
ALTER TABLE payments ADD COLUMN IF NOT EXISTS is_demo TINYINT NOT NULL DEFAULT 0;
CREATE TABLE IF NOT EXISTS demo_payment_sessions (
 id INT AUTO_INCREMENT PRIMARY KEY, slip_id INT NOT NULL, token_hash CHAR(64) NOT NULL UNIQUE,
 reference VARCHAR(40) NOT NULL UNIQUE, provider ENUM('cash','gcash','maya','bank') NOT NULL,
 payment_plan ENUM('full','half') NOT NULL, amount DECIMAL(12,2) NOT NULL, booking_total DECIMAL(12,2) NOT NULL,
 state ENUM('pending','superseded','paid','expired') NOT NULL DEFAULT 'pending',
 created_by INT NOT NULL, payment_id INT NULL, expires_at DATETIME NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(slip_id) REFERENCES cash_requests(id), FOREIGN KEY(created_by) REFERENCES users(id), FOREIGN KEY(payment_id) REFERENCES payments(id), INDEX(slip_id,state)
) ENGINE=InnoDB;

ALTER TABLE demo_payment_sessions ADD COLUMN IF NOT EXISTS proof_data MEDIUMBLOB NULL, ADD COLUMN IF NOT EXISTS proof_mime VARCHAR(30) NULL;
CREATE TABLE IF NOT EXISTS cash_request_proofs (
    slip_id INT PRIMARY KEY,
    proof_data MEDIUMBLOB NOT NULL,
    proof_mime VARCHAR(30) NOT NULL,
    uploaded_by INT NOT NULL,
    uploaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY(slip_id) REFERENCES cash_requests(id) ON DELETE CASCADE,
    FOREIGN KEY(uploaded_by) REFERENCES users(id),
    INDEX(uploaded_at)
) ENGINE=InnoDB;

-- Guest cancellation settlement review and refund history.
CREATE TABLE IF NOT EXISTS cancellation_settlements (
    reservation_id INT PRIMARY KEY,
    paid_at_cancel DECIMAL(12,2) NOT NULL DEFAULT 0,
    non_refundable_fee DECIMAL(12,2) NOT NULL DEFAULT 0,
    retained_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
    status ENUM('no_payment','review_required','retained','refund_recorded') NOT NULL,
    notes VARCHAR(1000) NOT NULL DEFAULT '',
    processed_by INT NULL,
    processed_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (reservation_id) REFERENCES reservations(id),
    FOREIGN KEY (processed_by) REFERENCES users(id),
    CHECK (paid_at_cancel >= 0),
    CHECK (non_refundable_fee >= 0),
    CHECK (retained_amount >= 0)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS cancellation_refunds (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reservation_id INT NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    method ENUM('cash','bank_transfer','ewallet') NOT NULL,
    reference VARCHAR(100) NOT NULL DEFAULT '',
    notes VARCHAR(500) NOT NULL,
    recorded_by INT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (reservation_id) REFERENCES reservations(id),
    FOREIGN KEY (recorded_by) REFERENCES users(id),
    INDEX (reservation_id,created_at),
    CHECK (amount > 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS guest_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    guest_id INT NOT NULL,
    reservation_id INT NULL,
    request_type ENUM('service','support') NOT NULL,
    category VARCHAR(40) NOT NULL,
    subject VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('open','in_progress','resolved','closed','rejected') NOT NULL DEFAULT 'open',
    response TEXT NOT NULL DEFAULT '',
    priority ENUM('normal','urgent') NOT NULL DEFAULT 'normal',
    preferred_service_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (guest_id) REFERENCES guests(id),
    FOREIGN KEY (reservation_id) REFERENCES reservations(id),
    INDEX (guest_id,status,created_at),
    INDEX (request_type,status,created_at)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS guest_request_attachments (
    request_id INT PRIMARY KEY,
    image_data MEDIUMBLOB NOT NULL,
    image_mime VARCHAR(30) NOT NULL,
    uploaded_by INT NOT NULL,
    uploaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY(request_id) REFERENCES guest_requests(id) ON DELETE CASCADE,
    FOREIGN KEY(uploaded_by) REFERENCES users(id),
    INDEX(uploaded_at)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS guest_feedback (
    id INT AUTO_INCREMENT PRIMARY KEY,
    guest_id INT NOT NULL,
    reservation_id INT NOT NULL UNIQUE,
    rating TINYINT UNSIGNED NOT NULL,
    review VARCHAR(1500) NOT NULL DEFAULT '',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (guest_id) REFERENCES guests(id),
    FOREIGN KEY (reservation_id) REFERENCES reservations(id),
    CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS guest_feedback_email_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reservation_id INT NOT NULL UNIQUE,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE,
    INDEX (expires_at)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS announcements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    body TEXT NOT NULL,
    active TINYINT NOT NULL DEFAULT 1,
    published_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at DATETIME NULL,
    created_by INT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id),
    INDEX (active,published_at,expires_at)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS reservation_guest_preferences (
    reservation_id INT PRIMARY KEY,
    arrival_window VARCHAR(30) NOT NULL DEFAULT '',
    details_confirmed TINYINT NOT NULL DEFAULT 0,
    guidelines_reviewed TINYINT NOT NULL DEFAULT 0,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY(reservation_id) REFERENCES reservations(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sea_level_latest (
    device_id INT PRIMARY KEY,
    sample_id VARCHAR(80) NOT NULL,
    level_m DECIMAL(8,3) NULL,
    water_level VARCHAR(8) NULL,
    raw_value SMALLINT UNSIGNED NULL,
    received_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (device_id) REFERENCES devices(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sea_level_readings (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    device_id INT NOT NULL,
    sample_id VARCHAR(80) NOT NULL,
    level_m DECIMAL(8,3) NULL,
    water_level VARCHAR(8) NULL,
    raw_value SMALLINT UNSIGNED NULL,
    received_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_sea_level_sample (device_id,sample_id),
    INDEX idx_sea_level_time (device_id,received_at),
    FOREIGN KEY (device_id) REFERENCES devices(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS reservation_extensions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reservation_id INT NOT NULL,
    previous_departure DATE NOT NULL,
    departure DATE NOT NULL,
    extra_nights INT NOT NULL,
    nightly_rate DECIMAL(12,2) NOT NULL,
    additional DECIMAL(12,2) NOT NULL,
    previous_total DECIMAL(12,2) NOT NULL,
    status ENUM('requested','approved','rejected') NOT NULL,
    response VARCHAR(500) NOT NULL DEFAULT '',
    requested_by INT NOT NULL,
    reviewed_by INT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reviewed_at DATETIME NULL,
    FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE,
    FOREIGN KEY (requested_by) REFERENCES users(id),
    FOREIGN KEY (reviewed_by) REFERENCES users(id),
    INDEX (reservation_id, status)
) ENGINE=InnoDB;
