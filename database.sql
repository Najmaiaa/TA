-- ============================================================
-- LOVRA - Dummy Database (MySQL / MariaDB)
-- Database: lovra_db
-- Untuk prototipe web dashboard dan aplikasi mobile LOVRA.
-- Semua nilai sensor dan akun di bawah adalah DATA DUMMY.
-- Password semua akun demo: LovraDemo123!
-- Ganti password dan konfigurasi sebelum dipakai di produksi.
-- ============================================================

CREATE DATABASE IF NOT EXISTS lovra_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE lovra_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP VIEW IF EXISTS v_dashboard_summary;
DROP VIEW IF EXISTS v_latest_sensor_readings;
DROP TABLE IF EXISTS audit_logs;
DROP TABLE IF EXISTS user_login_history;
DROP TABLE IF EXISTS notification_logs;
DROP TABLE IF EXISTS notification_channels;
DROP TABLE IF EXISTS alerts;
DROP TABLE IF EXISTS sensor_readings;
DROP TABLE IF EXISTS sensors;
DROP TABLE IF EXISTS devices;
DROP TABLE IF EXISTS parameter_settings;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS roles;
DROP TABLE IF EXISTS system_settings;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Hak akses pengguna
CREATE TABLE roles (
  role_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  role_name VARCHAR(30) NOT NULL UNIQUE,
  description VARCHAR(150) NULL
) ENGINE=InnoDB;

-- 2. Akun yang digunakan bersama oleh web dan aplikasi
CREATE TABLE users (
  user_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  role_id INT UNSIGNED NOT NULL,
  full_name VARCHAR(100) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  phone_number VARCHAR(25) NULL,
  profile_photo VARCHAR(255) NULL,
  account_status ENUM('active','inactive','blocked') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles(role_id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 3. Perangkat / gateway yang mengirimkan data ke server
CREATE TABLE devices (
  device_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  device_code VARCHAR(40) NOT NULL UNIQUE,
  device_name VARCHAR(100) NOT NULL,
  device_type VARCHAR(50) NOT NULL DEFAULT 'ESP32',
  location_name VARCHAR(120) NULL,
  ip_address VARCHAR(45) NULL,
  device_status ENUM('online','offline','maintenance') NOT NULL DEFAULT 'offline',
  last_seen DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 4. Pengaturan parameter dan ambang batas alarm.
-- Nilai batas ini hanyalah contoh; sesuaikan dengan kebutuhan sistem LOVRA.
CREATE TABLE parameter_settings (
  parameter_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  parameter_code VARCHAR(30) NOT NULL UNIQUE,
  parameter_name VARCHAR(80) NOT NULL,
  unit VARCHAR(20) NOT NULL,
  min_value DECIMAL(10,2) NULL,
  max_value DECIMAL(10,2) NULL,
  warning_message VARCHAR(180) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_parameter_updated_by FOREIGN KEY (updated_by) REFERENCES users(user_id)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- 5. Sensor yang terhubung ke perangkat
CREATE TABLE sensors (
  sensor_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  device_id INT UNSIGNED NOT NULL,
  parameter_id INT UNSIGNED NOT NULL,
  sensor_code VARCHAR(40) NOT NULL UNIQUE,
  sensor_name VARCHAR(100) NOT NULL,
  installation_location VARCHAR(120) NULL,
  sensor_status ENUM('active','inactive','maintenance') NOT NULL DEFAULT 'active',
  installed_at DATE NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_sensors_device FOREIGN KEY (device_id) REFERENCES devices(device_id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_sensors_parameter FOREIGN KEY (parameter_id) REFERENCES parameter_settings(parameter_id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  INDEX idx_sensors_status (sensor_status)
) ENGINE=InnoDB;

-- 6. Riwayat pembacaan sensor
CREATE TABLE sensor_readings (
  reading_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  sensor_id INT UNSIGNED NOT NULL,
  reading_value DECIMAL(10,2) NOT NULL,
  reading_status ENUM('normal','low','high','invalid') NOT NULL DEFAULT 'normal',
  recorded_at DATETIME NOT NULL,
  received_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_readings_sensor FOREIGN KEY (sensor_id) REFERENCES sensors(sensor_id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  INDEX idx_readings_sensor_time (sensor_id, recorded_at),
  INDEX idx_readings_time (recorded_at)
) ENGINE=InnoDB;

-- 7. Peringatan/notifikasi yang muncul di web dan aplikasi
CREATE TABLE alerts (
  alert_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reading_id BIGINT UNSIGNED NULL,
  sensor_id INT UNSIGNED NULL,
  alert_type ENUM('low','high','sensor_offline','system') NOT NULL,
  severity ENUM('info','warning','critical') NOT NULL DEFAULT 'warning',
  title VARCHAR(120) NOT NULL,
  message VARCHAR(255) NOT NULL,
  alert_status ENUM('unread','read','resolved') NOT NULL DEFAULT 'unread',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  read_at DATETIME NULL,
  resolved_at DATETIME NULL,
  CONSTRAINT fk_alert_reading FOREIGN KEY (reading_id) REFERENCES sensor_readings(reading_id)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_alert_sensor FOREIGN KEY (sensor_id) REFERENCES sensors(sensor_id)
    ON UPDATE CASCADE ON DELETE SET NULL,
  INDEX idx_alert_status_time (alert_status, created_at)
) ENGINE=InnoDB;

-- 8. Pilihan saluran notifikasi milik setiap pengguna
CREATE TABLE notification_channels (
  channel_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  channel_type ENUM('in_app','email','whatsapp','push') NOT NULL,
  destination VARCHAR(150) NULL,
  is_enabled TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_channels_user FOREIGN KEY (user_id) REFERENCES users(user_id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  UNIQUE KEY uq_user_channel_destination (user_id, channel_type, destination)
) ENGINE=InnoDB;

-- 9. Log pengiriman notifikasi
CREATE TABLE notification_logs (
  notification_log_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  alert_id BIGINT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  channel_type ENUM('in_app','email','whatsapp','push') NOT NULL,
  destination VARCHAR(150) NULL,
  delivery_status ENUM('queued','sent','failed') NOT NULL DEFAULT 'queued',
  sent_at DATETIME NULL,
  error_message VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_notiflog_alert FOREIGN KEY (alert_id) REFERENCES alerts(alert_id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_notiflog_user FOREIGN KEY (user_id) REFERENCES users(user_id)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- 10. Riwayat login web/aplikasi
CREATE TABLE user_login_history (
  login_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  platform ENUM('web','android','ios') NOT NULL,
  ip_address VARCHAR(45) NULL,
  device_info VARCHAR(180) NULL,
  login_status ENUM('success','failed','logout') NOT NULL,
  login_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_login_user FOREIGN KEY (user_id) REFERENCES users(user_id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  INDEX idx_login_user_time (user_id, login_at)
) ENGINE=InnoDB;

-- 11. Catatan perubahan konfigurasi oleh pengguna
CREATE TABLE audit_logs (
  audit_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  action_name VARCHAR(80) NOT NULL,
  target_table VARCHAR(80) NULL,
  target_id VARCHAR(50) NULL,
  description VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users(user_id)
    ON UPDATE CASCADE ON DELETE SET NULL,
  INDEX idx_audit_time (created_at)
) ENGINE=InnoDB;

-- 12. Konfigurasi umum aplikasi
CREATE TABLE system_settings (
  setting_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  setting_key VARCHAR(80) NOT NULL UNIQUE,
  setting_value VARCHAR(255) NOT NULL,
  description VARCHAR(180) NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- DATA DUMMY
-- ============================================================

INSERT INTO roles (role_id, role_name, description) VALUES
(1, 'admin', 'Mengelola seluruh fitur dan pengguna'),
(2, 'operator', 'Memantau sensor dan menangani peringatan'),
(3, 'viewer', 'Melihat dashboard dan riwayat data');

-- Password demo semua akun: LovraDemo123!
-- Hash menggunakan bcrypt; aplikasi sebaiknya memverifikasi dengan password_verify().
INSERT INTO users (user_id, role_id, full_name, email, password_hash, phone_number, account_status) VALUES
(1, 1, 'Administrator LOVRA', 'admin@lovra.id', '$2y$12$M9tJ9JE51k/wssX9zp2JdOminmAhhb/Tfmco9HIu.WIpEcAkEBFU2', '081234567801', 'active'),
(2, 2, 'Operator LOVRA', 'operator@lovra.id', '$2y$12$M9tJ9JE51k/wssX9zp2JdOminmAhhb/Tfmco9HIu.WIpEcAkEBFU2', '081234567802', 'active'),
(3, 3, 'Pengguna LOVRA', 'viewer@lovra.id', '$2y$12$M9tJ9JE51k/wssX9zp2JdOminmAhhb/Tfmco9HIu.WIpEcAkEBFU2', '081234567803', 'active');

INSERT INTO devices (device_id, device_code, device_name, device_type, location_name, ip_address, device_status, last_seen) VALUES
(1, 'LOVRA-GW-001', 'Gateway LOVRA Utama', 'ESP32', 'Area Monitoring 1', '192.168.1.101', 'online', NOW()),
(2, 'LOVRA-GW-002', 'Gateway LOVRA Cadangan', 'ESP32', 'Area Monitoring 2', '192.168.1.102', 'offline', DATE_SUB(NOW(), INTERVAL 3 HOUR));

-- Parameter berikut hanya contoh awal untuk data dummy.
INSERT INTO parameter_settings (parameter_id, parameter_code, parameter_name, unit, min_value, max_value, warning_message, updated_by) VALUES
(1, 'temperature', 'Suhu', '°C', 24.00, 30.00, 'Suhu berada di luar batas yang ditentukan', 1),
(2, 'ph', 'pH', 'pH', 6.50, 8.50, 'Nilai pH berada di luar batas yang ditentukan', 1),
(3, 'tds', 'TDS', 'ppm', 100.00, 500.00, 'Nilai TDS berada di luar batas yang ditentukan', 1),
(4, 'humidity', 'Kelembapan', '%', 40.00, 80.00, 'Kelembapan berada di luar batas yang ditentukan', 1);

INSERT INTO sensors (sensor_id, device_id, parameter_id, sensor_code, sensor_name, installation_location, sensor_status, installed_at) VALUES
(1, 1, 1, 'LOVRA-SEN-TEMP-001', 'Sensor Suhu 1', 'Area Monitoring 1', 'active', '2026-10-01'),
(2, 1, 2, 'LOVRA-SEN-PH-001', 'Sensor pH 1', 'Area Monitoring 1', 'active', '2026-10-01'),
(3, 1, 3, 'LOVRA-SEN-TDS-001', 'Sensor TDS 1', 'Area Monitoring 1', 'active', '2026-10-01'),
(4, 2, 4, 'LOVRA-SEN-HUM-002', 'Sensor Kelembapan 2', 'Area Monitoring 2', 'active', '2026-10-03');

-- Data historis: beberapa pembacaan normal dan beberapa di luar batas.
INSERT INTO sensor_readings (reading_id, sensor_id, reading_value, reading_status, recorded_at) VALUES
(1, 1, 28.10, 'normal', DATE_SUB(NOW(), INTERVAL 60 MINUTE)),
(2, 1, 29.20, 'normal', DATE_SUB(NOW(), INTERVAL 50 MINUTE)),
(3, 1, 31.40, 'high',   DATE_SUB(NOW(), INTERVAL 40 MINUTE)),
(4, 1, 30.80, 'high',   DATE_SUB(NOW(), INTERVAL 30 MINUTE)),
(5, 1, 29.10, 'normal', DATE_SUB(NOW(), INTERVAL 20 MINUTE)),
(6, 1, 28.90, 'normal', DATE_SUB(NOW(), INTERVAL 5 MINUTE)),
(7, 2, 7.10, 'normal', DATE_SUB(NOW(), INTERVAL 60 MINUTE)),
(8, 2, 7.30, 'normal', DATE_SUB(NOW(), INTERVAL 50 MINUTE)),
(9, 2, 6.20, 'low',    DATE_SUB(NOW(), INTERVAL 40 MINUTE)),
(10, 2, 6.30, 'low',   DATE_SUB(NOW(), INTERVAL 30 MINUTE)),
(11, 2, 7.00, 'normal', DATE_SUB(NOW(), INTERVAL 20 MINUTE)),
(12, 2, 7.20, 'normal', DATE_SUB(NOW(), INTERVAL 5 MINUTE)),
(13, 3, 220.00, 'normal', DATE_SUB(NOW(), INTERVAL 60 MINUTE)),
(14, 3, 260.00, 'normal', DATE_SUB(NOW(), INTERVAL 50 MINUTE)),
(15, 3, 525.00, 'high',   DATE_SUB(NOW(), INTERVAL 40 MINUTE)),
(16, 3, 510.00, 'high',   DATE_SUB(NOW(), INTERVAL 30 MINUTE)),
(17, 3, 480.00, 'normal', DATE_SUB(NOW(), INTERVAL 20 MINUTE)),
(18, 3, 455.00, 'normal', DATE_SUB(NOW(), INTERVAL 5 MINUTE)),
(19, 4, 62.00, 'normal', DATE_SUB(NOW(), INTERVAL 60 MINUTE)),
(20, 4, 65.00, 'normal', DATE_SUB(NOW(), INTERVAL 50 MINUTE)),
(21, 4, 83.00, 'high',   DATE_SUB(NOW(), INTERVAL 40 MINUTE)),
(22, 4, 78.00, 'normal', DATE_SUB(NOW(), INTERVAL 30 MINUTE)),
(23, 4, 70.00, 'normal', DATE_SUB(NOW(), INTERVAL 20 MINUTE)),
(24, 4, 68.00, 'normal', DATE_SUB(NOW(), INTERVAL 5 MINUTE));

INSERT INTO alerts (alert_id, reading_id, sensor_id, alert_type, severity, title, message, alert_status, created_at) VALUES
(1, 3, 1, 'high', 'critical', 'Suhu melebihi batas', 'Suhu terukur 31.40 °C, melebihi batas maksimum 30.00 °C.', 'resolved', DATE_SUB(NOW(), INTERVAL 40 MINUTE)),
(2, 9, 2, 'low', 'warning', 'pH di bawah batas', 'Nilai pH terukur 6.20, lebih rendah dari batas minimum 6.50.', 'read', DATE_SUB(NOW(), INTERVAL 40 MINUTE)),
(3, 15, 3, 'high', 'warning', 'TDS melebihi batas', 'Nilai TDS terukur 525 ppm, melebihi batas maksimum 500 ppm.', 'unread', DATE_SUB(NOW(), INTERVAL 40 MINUTE)),
(4, 21, 4, 'high', 'warning', 'Kelembapan melebihi batas', 'Kelembapan terukur 83%, melebihi batas maksimum 80%.', 'unread', DATE_SUB(NOW(), INTERVAL 40 MINUTE)),
(5, NULL, 4, 'sensor_offline', 'critical', 'Perangkat tidak aktif', 'Gateway LOVRA-GW-002 terakhir mengirim data 3 jam yang lalu.', 'unread', DATE_SUB(NOW(), INTERVAL 10 MINUTE));

INSERT INTO notification_channels (user_id, channel_type, destination, is_enabled) VALUES
(1, 'in_app', NULL, 1),
(1, 'email', 'admin@lovra.id', 1),
(1, 'whatsapp', '081234567801', 0),
(2, 'in_app', NULL, 1),
(2, 'email', 'operator@lovra.id', 1),
(2, 'push', 'demo-device-token-operator', 1),
(3, 'in_app', NULL, 1),
(3, 'email', 'viewer@lovra.id', 0);

INSERT INTO notification_logs (alert_id, user_id, channel_type, destination, delivery_status, sent_at) VALUES
(1, 1, 'email', 'admin@lovra.id', 'sent', DATE_SUB(NOW(), INTERVAL 39 MINUTE)),
(1, 2, 'in_app', NULL, 'sent', DATE_SUB(NOW(), INTERVAL 39 MINUTE)),
(2, 1, 'in_app', NULL, 'sent', DATE_SUB(NOW(), INTERVAL 39 MINUTE)),
(3, 1, 'email', 'admin@lovra.id', 'queued', NULL),
(4, 2, 'push', 'demo-device-token-operator', 'queued', NULL);

INSERT INTO user_login_history (user_id, platform, ip_address, device_info, login_status, login_at) VALUES
(1, 'web', '192.168.1.10', 'Chrome on Windows', 'success', DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(2, 'android', '192.168.1.15', 'Android application - demo device', 'success', DATE_SUB(NOW(), INTERVAL 90 MINUTE)),
(3, 'web', '192.168.1.20', 'Chrome on Android', 'success', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(2, 'web', '192.168.1.15', 'Chrome on Windows', 'failed', DATE_SUB(NOW(), INTERVAL 30 MINUTE));

INSERT INTO audit_logs (user_id, action_name, target_table, target_id, description, created_at) VALUES
(1, 'UPDATE_THRESHOLD', 'parameter_settings', '1', 'Mengubah batas parameter suhu untuk data demo.', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(1, 'CREATE_USER', 'users', '3', 'Menambahkan akun viewer demo.', DATE_SUB(NOW(), INTERVAL 12 HOUR)),
(2, 'MARK_ALERT_READ', 'alerts', '2', 'Menandai peringatan pH sebagai telah dibaca.', DATE_SUB(NOW(), INTERVAL 35 MINUTE));

INSERT INTO system_settings (setting_key, setting_value, description) VALUES
('application_name', 'LOVRA', 'Nama aplikasi'),
('timezone', 'Asia/Jakarta', 'Zona waktu aplikasi'),
('dashboard_refresh_seconds', '10', 'Interval penyegaran dashboard dalam detik'),
('notification_enabled', '1', 'Aktifkan fitur notifikasi');

-- ============================================================
-- VIEW UNTUK DASHBOARD
-- ============================================================

-- Satu baris per sensor, berisi pembacaan terbaru.
CREATE VIEW v_latest_sensor_readings AS
SELECT
  s.sensor_id,
  s.sensor_code,
  s.sensor_name,
  s.sensor_status,
  p.parameter_code,
  p.parameter_name,
  p.unit,
  p.min_value,
  p.max_value,
  r.reading_id,
  r.reading_value,
  r.reading_status,
  r.recorded_at
FROM sensors s
JOIN parameter_settings p ON p.parameter_id = s.parameter_id
LEFT JOIN sensor_readings r ON r.sensor_id = s.sensor_id
  AND r.recorded_at = (
    SELECT MAX(r2.recorded_at)
    FROM sensor_readings r2
    WHERE r2.sensor_id = s.sensor_id
  );

-- Ringkasan angka yang dapat dipakai pada kartu statistik dashboard.
CREATE VIEW v_dashboard_summary AS
SELECT
  (SELECT COUNT(*) FROM sensors WHERE sensor_status = 'active') AS active_sensors,
  (SELECT COUNT(*) FROM devices WHERE device_status = 'online') AS online_devices,
  (SELECT COUNT(*) FROM alerts WHERE alert_status = 'unread') AS unread_alerts,
  (SELECT COUNT(*) FROM users WHERE account_status = 'active') AS active_users;

-- Contoh query untuk menguji database setelah diimpor:
-- SELECT * FROM v_latest_sensor_readings;
-- SELECT * FROM v_dashboard_summary;
-- SELECT * FROM alerts ORDER BY created_at DESC;
-- SELECT * FROM sensor_readings WHERE sensor_id = 1 ORDER BY recorded_at DESC;
-- SELECT u.full_name, r.role_name FROM users u JOIN roles r ON r.role_id = u.role_id;
