-- ============================================
-- PET ADOPTION SYSTEM - DATABASE SETUP
-- ============================================
-- Run this file once in phpMyAdmin or MySQL CLI
-- Database: pet_adoption_db
-- ============================================

CREATE DATABASE IF NOT EXISTS pet_adoption_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pet_adoption_db;

-- ============================================
-- MASTER TABLE 1: Users
-- ============================================
CREATE TABLE IF NOT EXISTS tbl_users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    role ENUM('Adopter', 'Pet_Owner', 'Admin') NOT NULL DEFAULT 'Adopter',
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone_no VARCHAR(15) NOT NULL,
    wallet_balance DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- MASTER TABLE 2: Pets
-- ============================================
CREATE TABLE IF NOT EXISTS tbl_pets (
    pet_id INT AUTO_INCREMENT PRIMARY KEY,
    owner_id INT NOT NULL,
    pet_name VARCHAR(100) NOT NULL,
    breed VARCHAR(100) NOT NULL,
    age VARCHAR(50) NOT NULL,
    gender ENUM('Male', 'Female') NOT NULL DEFAULT 'Male',
    description TEXT,
    pet_image VARCHAR(255) DEFAULT 'assets/img/default-pet.png',
    city_name VARCHAR(100) NOT NULL,
    status ENUM('Available', 'Adopted') NOT NULL DEFAULT 'Available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (owner_id) REFERENCES tbl_users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- TRANSACTION TABLE 1: Wallet Transactions
-- ============================================
CREATE TABLE IF NOT EXISTS tbl_wallet_transactions (
    txn_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    amount_added DECIMAL(10, 2) NOT NULL,
    txn_type ENUM('Credit', 'Debit') NOT NULL DEFAULT 'Credit',
    txn_note VARCHAR(255) DEFAULT '',
    txn_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES tbl_users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- TRANSACTION TABLE 2: Contact Unlocks
-- ============================================
CREATE TABLE IF NOT EXISTS tbl_contact_unlocks (
    unlock_id INT AUTO_INCREMENT PRIMARY KEY,
    adopter_id INT NOT NULL,
    pet_id INT NOT NULL,
    fee_deducted DECIMAL(10, 2) NOT NULL DEFAULT 1.00,
    unlock_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (adopter_id) REFERENCES tbl_users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (pet_id) REFERENCES tbl_pets(pet_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- TRANSACTION TABLE 3: Chats
-- ============================================
CREATE TABLE IF NOT EXISTS tbl_chats (
    message_id INT AUTO_INCREMENT PRIMARY KEY,
    sender_id INT NOT NULL,
    receiver_id INT NOT NULL,
    pet_id INT NOT NULL,
    message_text TEXT NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id) REFERENCES tbl_users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES tbl_users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (pet_id) REFERENCES tbl_pets(pet_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- DEFAULT ADMIN ACCOUNT
-- Password: admin123 (bcrypt hashed)
-- ============================================
INSERT INTO tbl_users (role, full_name, email, password, phone_no, wallet_balance)
VALUES (
    'Admin',
    'Admin',
    'admin@petadopt.com',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    '0000000000',
    0.00
);
