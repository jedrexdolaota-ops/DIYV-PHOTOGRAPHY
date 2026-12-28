CREATE DATABASE IF NOT EXISTS photography_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE photography_db;

CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(254) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('client', 'admin') NOT NULL DEFAULT 'client',
  phone VARCHAR(40) DEFAULT NULL,
  bio TEXT DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admins (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(254) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_admins_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bookings (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED DEFAULT NULL,
  customer_name VARCHAR(120) NOT NULL,
  customer_email VARCHAR(254) NOT NULL,
  phone VARCHAR(40) DEFAULT NULL,
  service VARCHAR(40) NOT NULL,
  session_date DATE NOT NULL,
  location VARCHAR(255) NOT NULL,
  vision TEXT DEFAULT NULL,
  status ENUM('pending', 'confirmed', 'cancelled', 'completed') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_bookings_date_status (session_date, status),
  KEY ix_bookings_user_created (user_id, created_at),
  CONSTRAINT fk_bookings_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS booking_date_blocks (
  blocked_date DATE NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (blocked_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contact_messages (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED DEFAULT NULL,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(254) NOT NULL,
  subject VARCHAR(100) NOT NULL,
  message TEXT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_contact_messages_created (created_at),
  CONSTRAINT fk_contact_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS services (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  service_key VARCHAR(40) NOT NULL,
  name VARCHAR(120) NOT NULL,
  category VARCHAR(60) NOT NULL,
  description TEXT NOT NULL,
  price DECIMAL(10,2) DEFAULT NULL,
  price_note VARCHAR(120) NOT NULL DEFAULT 'Session price',
  featured TINYINT(1) NOT NULL DEFAULT 0,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_services_key (service_key),
  KEY ix_services_active (active, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS portfolio_photos (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  category VARCHAR(40) NOT NULL,
  title VARCHAR(120) NOT NULL,
  caption VARCHAR(255) NOT NULL,
  alt_text VARCHAR(255) NOT NULL,
  image_path VARCHAR(255) NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_portfolio_image_path (image_path),
  KEY ix_portfolio_active_order (active, sort_order, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS site_settings (
  setting_key VARCHAR(64) NOT NULL,
  setting_value VARCHAR(255) NOT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO services (service_key, name, category, description, price, price_note, featured) VALUES
  ('birthday', 'Birthday Photography', 'Celebrations', 'Keep the joy, people, and little details of your birthday celebration in photographs.', 2500.00, 'Session price', 0),
  ('wedding', 'Wedding Photography', 'Weddings', 'Capture the meaningful moments of your wedding day, from the ceremony through the celebration.', 7000.00, 'Wedding coverage', 1),
  ('portrait', 'Portrait Photography', 'Portraits', 'A relaxed portrait session focused on your personality, confidence, and individual style.', 2500.00, 'Session price', 0),
  ('couple', 'Couple Photography', 'Together', 'Celebrate your connection with a personal session designed around the two of you.', NULL, 'Ask about a session that fits your plans.', 0),
  ('graduation', 'Graduation Photography', 'Milestones', 'Mark your achievement with portraits that celebrate the work and excitement behind it.', 2500.00, 'Session price', 0),
  ('baptism', 'Baptism Photography', 'Family milestones', 'Preserve the special moments and family memories from a meaningful baptism day.', 2500.00, 'Session price', 0);

INSERT IGNORE INTO portfolio_photos (category, title, caption, alt_text, image_path, sort_order) VALUES
  ('birthday', 'Birthday Photography', 'Capturing your special moments and joyful celebrations', 'Birthday celebration photography', '../images/birthday1.jpeg', 1),
  ('wedding', 'Wedding Photography', 'Preserving your love story in unforgettable wedding moments.', 'Wedding photography', '../images/wedding.jpeg', 2),
  ('portrait', 'Portrait Photography', 'Creating beautiful portraits that showcase your personality.', 'Portrait photography', '../images/portrait.jpeg', 3),
  ('couple', 'Couple Photography', 'Capturing your love connection, and special moments together.', 'Couple photography', '../images/couple3.jpeg', 4),
  ('graduation', 'Graduation Photography', 'Celebrating achievement and capturing your proudest moments.', 'Graduation photography', '../images/graduation.jpg', 5),
  ('baptism', 'Baptism Photography', 'Capturing precious moments of a special blessing.', 'Baptism photography', '../images/baptism.jpeg', 6);
