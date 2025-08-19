create database capstone;
use capstone;

-- Drop existing tables if they exist (for clean backup restore)


DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS strands;

-- Create strands table
CREATE TABLE strands (
    id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    strand_name VARCHAR(100) NOT NULL UNIQUE
);

-- Insert default strands
INSERT INTO strands (strand_name) VALUES 
('Dressmaking'), 
('Hairdressing'), 
('SMAW'), 
('HUMSS');

-- Create users table with strand_id as foreign key
CREATE TABLE users (
    id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    student_id INT(11) UNIQUE DEFAULT NULL, -- Only for students
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    user_role ENUM('admin', 'adviser', 'student', 'supervisor') NOT NULL,
    firstname VARCHAR(255) NOT NULL,
    middlename VARCHAR(255) NOT NULL,
    lastname VARCHAR(255) NOT NULL,
    date_of_birth DATE NOT NULL,
    age INT(11) NOT NULL,
    contact_number VARCHAR(15) DEFAULT NULL,
    address TEXT NOT NULL,
    strand_id INT(11) DEFAULT NULL,
    profile_picture VARCHAR(255) DEFAULT 'default.png',
    is_active TINYINT(1) DEFAULT 1,
    last_login TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_users_strand FOREIGN KEY (strand_id) REFERENCES strands(id)
);

-- Default admin account (password: Admin@123)
INSERT INTO users (
    username, password, email, user_role, firstname, middlename, lastname, date_of_birth, age, contact_number, address
) VALUES (
    'admin',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', -- hashed 'Admin@123'
    'admin@school.edu',
    'admin',
    'System',
    'A',
    'Admin',
    '1990-01-01',
    33,
    '09123456789',
    'School Address'
);


