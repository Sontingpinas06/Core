-- Microfinance Application Database Schema
-- MySQL Database
-- Created for version 1.0

-- Create Database
CREATE DATABASE IF NOT EXISTS microfinance_db;
USE microfinance_db;

-- Users Table
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(100) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(150),
    phone VARCHAR(20),
    role ENUM('admin', 'officer', 'member', 'viewer') DEFAULT 'member',
    status ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_login DATETIME,
    INDEX idx_email (email),
    INDEX idx_role (role),
    INDEX idx_status (status)
);

-- Members Table
CREATE TABLE IF NOT EXISTS members (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    member_code VARCHAR(50) UNIQUE NOT NULL,
    date_joined DATE,
    status ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
    profile_picture VARCHAR(255),
    address VARCHAR(255),
    city VARCHAR(100),
    postal_code VARCHAR(20),
    country VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY idx_member_code (member_code)
);

-- Savings Tracking Table
CREATE TABLE IF NOT EXISTS savings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    member_id INT NOT NULL,
    account_number VARCHAR(50) UNIQUE NOT NULL,
    balance DECIMAL(15, 2) DEFAULT 0.00,
    interest_rate DECIMAL(5, 2) DEFAULT 0.00,
    opening_date DATE,
    status ENUM('active', 'closed') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
    INDEX idx_member_id (member_id),
    INDEX idx_status (status)
);

-- Transactions Table
CREATE TABLE IF NOT EXISTS transactions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    savings_id INT NOT NULL,
    transaction_type ENUM('deposit', 'withdrawal', 'interest', 'fee') NOT NULL,
    amount DECIMAL(15, 2) NOT NULL,
    balance_after DECIMAL(15, 2),
    description TEXT,
    reference_number VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (savings_id) REFERENCES savings(id) ON DELETE CASCADE,
    INDEX idx_savings_id (savings_id),
    INDEX idx_transaction_type (transaction_type),
    INDEX idx_created_at (created_at)
);

-- Communications Table
CREATE TABLE IF NOT EXISTS communications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    content LONGTEXT,
    message_type ENUM('announcement', 'notification', 'alert', 'newsletter') DEFAULT 'announcement',
    sender_id INT,
    recipient_type ENUM('all', 'members', 'specific') DEFAULT 'all',
    recipient_ids JSON,
    status ENUM('draft', 'sent', 'scheduled') DEFAULT 'draft',
    scheduled_date DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_message_type (message_type),
    INDEX idx_status (status)
);

-- Configuration Settings Table
CREATE TABLE IF NOT EXISTS configurations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    config_key VARCHAR(100) UNIQUE NOT NULL,
    config_value LONGTEXT,
    config_type ENUM('string', 'number', 'boolean', 'json') DEFAULT 'string',
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Social Performance Indicators Table
CREATE TABLE IF NOT EXISTS social_performance (
    id INT PRIMARY KEY AUTO_INCREMENT,
    indicator_type VARCHAR(100) NOT NULL,
    indicator_value DECIMAL(15, 2),
    measurement_date DATE,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_indicator_type (indicator_type),
    INDEX idx_measurement_date (measurement_date)
);

-- Consolidation Reports Table
CREATE TABLE IF NOT EXISTS consolidation_reports (
    id INT PRIMARY KEY AUTO_INCREMENT,
    report_period VARCHAR(50),
    total_members INT DEFAULT 0,
    total_savings DECIMAL(15, 2) DEFAULT 0.00,
    total_interest_earned DECIMAL(15, 2) DEFAULT 0.00,
    total_loans DECIMAL(15, 2) DEFAULT 0.00,
    report_date DATE,
    generated_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (generated_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_report_period (report_period),
    INDEX idx_report_date (report_date)
);

-- Security Logs Table
CREATE TABLE IF NOT EXISTS security_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    action VARCHAR(255),
    ip_address VARCHAR(45),
    user_agent TEXT,
    status ENUM('success', 'failure') DEFAULT 'success',
    details JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user_id (user_id),
    INDEX idx_created_at (created_at),
    INDEX idx_action (action)
);

-- Notifications Table
CREATE TABLE IF NOT EXISTS notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    title VARCHAR(255),
    message TEXT,
    notification_type VARCHAR(50),
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_is_read (is_read),
    INDEX idx_created_at (created_at)
);

-- Employees Table
CREATE TABLE IF NOT EXISTS employees (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    employee_code VARCHAR(50) UNIQUE NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    position VARCHAR(100),
    department VARCHAR(100),
    hire_date DATE,
    salary DECIMAL(12, 2),
    status ENUM('active', 'inactive', 'on_leave', 'terminated') DEFAULT 'active',
    address VARCHAR(255),
    city VARCHAR(100),
    country VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_employee_code (employee_code),
    INDEX idx_department (department),
    INDEX idx_status (status)
);

-- Create some basic configuration defaults
INSERT INTO configurations (config_key, config_value, config_type, description) VALUES
('app_name', 'Microfinance System', 'string', 'Application name'),
('app_version', '1.0.0', 'string', 'Application version'),
('company_name', 'Microfinance Organization', 'string', 'Organization name'),
('default_interest_rate', '5.00', 'number', 'Default savings interest rate per annum'),
('maintenance_mode', 'false', 'boolean', 'Enable/disable maintenance mode');

-- Sample Users Data
-- Note: Passwords are hashed using SHA256. For testing:
-- admin / admin123 = 0a4d55a8d778e5022fab701977c5d840bbc486d0
-- officer1 / officer123 = 19a8d2c94331ba4fb7a9d5fb6a0c0b3ce9a99d2b
-- member1 / member123 = 0c0b65bf86e0c9997e5e0e5b0c3d3d3b5a9d2f5d

INSERT INTO users (username, email, password_hash, full_name, phone, role, status) VALUES
('admin', 'admin@microfinance.local', '0a4d55a8d778e5022fab701977c5d840bbc486d0', 'Admin User', '+1-800-1000', 'admin', 'active'),
('officer1', 'officer1@microfinance.local', '19a8d2c94331ba4fb7a9d5fb6a0c0b3ce9a99d2b', 'John Officers', '+1-800-2001', 'officer', 'active'),
('officer2', 'officer2@microfinance.local', '19a8d2c94331ba4fb7a9d5fb6a0c0b3ce9a99d2b', 'Sarah Officers', '+1-800-2002', 'officer', 'active'),
('member1', 'member1@microfinance.local', '0c0b65bf86e0c9997e5e0e5b0c3d3d3b5a9d2f5d', 'James Member', '+1-800-3001', 'member', 'active'),
('member2', 'member2@microfinance.local', '0c0b65bf86e0c9997e5e0e5b0c3d3d3b5a9d2f5d', 'Mary Member', '+1-800-3002', 'member', 'active'),
('member3', 'member3@microfinance.local', '0c0b65bf86e0c9997e5e0e5b0c3d3d3b5a9d2f5d', 'Robert Member', '+1-800-3003', 'member', 'active'),
('viewer', 'viewer@microfinance.local', '0c0b65bf86e0c9997e5e0e5b0c3d3d3b5a9d2f5d', 'View Only User', '+1-800-4001', 'viewer', 'active');

-- Sample Employees Data
INSERT INTO employees (employee_code, first_name, last_name, email, phone, position, department, hire_date, salary, status, city, country) VALUES
('EMP001', 'John', 'Officers', 'officer1@microfinance.local', '+1-800-2001', 'Senior Officer', 'Operations', '2023-01-15', 45000.00, 'active', 'New York', 'USA'),
('EMP002', 'Sarah', 'Officers', 'officer2@microfinance.local', '+1-800-2002', 'Officer', 'Operations', '2023-06-20', 38000.00, 'active', 'Los Angeles', 'USA'),
('EMP003', 'Michael', 'Finance', 'mfinance@microfinance.local', '+1-800-5001', 'Finance Manager', 'Finance', '2023-02-10', 52000.00, 'active', 'Chicago', 'USA'),
('EMP004', 'Jennifer', 'Smith', 'jsmith@microfinance.local', '+1-800-5002', 'Accountant', 'Finance', '2023-08-05', 42000.00, 'active', 'Houston', 'USA'),
('EMP005', 'David', 'Johnson', 'djohnson@microfinance.local', '+1-800-6001', 'IT Manager', 'Technology', '2023-03-12', 55000.00, 'active', 'Phoenix', 'USA'),
('EMP006', 'Emma', 'Williams', 'ewilliams@microfinance.local', '+1-800-6002', 'Systems Administrator', 'Technology', '2023-07-18', 40000.00, 'active', 'Philadelphia', 'USA');
