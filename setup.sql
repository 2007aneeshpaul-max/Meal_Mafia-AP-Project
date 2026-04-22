-- ============================================
-- MEAL MAFIA - Database Setup Script
-- Run this script in phpMyAdmin or MySQL CLI
-- ============================================

CREATE DATABASE IF NOT EXISTS meal_mafia;
USE meal_mafia;

-- ---------- Foods Table ----------
CREATE TABLE IF NOT EXISTS foods (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    image_url VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

-- ---------- Rooms Table ----------
CREATE TABLE IF NOT EXISTS rooms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    room_name VARCHAR(100) NOT NULL,
    room_code VARCHAR(10) UNIQUE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------- Room Users Table ----------
CREATE TABLE IF NOT EXISTS room_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    room_id INT NOT NULL,
    user_name VARCHAR(100) NOT NULL,
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- Orders Table ----------
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    room_id INT NOT NULL,
    user_name VARCHAR(100) NOT NULL,
    food_id INT NOT NULL,
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE,
    FOREIGN KEY (food_id) REFERENCES foods(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- Insert Demo Food Data ----------
INSERT INTO foods (name, price, image_url) VALUES
('Butter Chicken',   180.00, 'images/butter_chicken.jpg'),
('Paneer Tikka',     150.00, 'images/paneer_tikka.jpg'),
('Veg Biryani',      120.00, 'images/biryani.jpg'),
('Chicken Biryani',  160.00, 'images/biryani.jpg'),
('Masala Dosa',       80.00, 'images/dosa.jpg'),
('Chole Bhature',    100.00, 'images/chole_bhature.jpg'),
('Pasta Alfredo',    140.00, 'images/pasta.jpg'),
('Veg Burger',        90.00, 'images/burger.jpg'),
('French Fries',      70.00, 'images/fries.jpg'),
('Cold Coffee',       60.00, 'images/coffee.jpg');
