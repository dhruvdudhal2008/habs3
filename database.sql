-- ============================================
-- MediSlot — Hospital Appointment Booking System
-- Database Schema
-- ============================================

CREATE DATABASE IF NOT EXISTS medislot;
USE medislot;

-- Users (patients + admin)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('patient','admin') DEFAULT 'patient',
    phone VARCHAR(20) DEFAULT NULL,
    age INT DEFAULT NULL,
    gender ENUM('Male','Female','Other') DEFAULT NULL,
    address VARCHAR(255) DEFAULT NULL,
    photo VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Doctors
CREATE TABLE doctors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    specialization VARCHAR(100) NOT NULL,
    qualification VARCHAR(150) DEFAULT NULL,
    experience_years INT DEFAULT 0,
    fee DECIMAL(8,2) DEFAULT 0,
    photo VARCHAR(255) DEFAULT NULL,
    bio TEXT DEFAULT NULL,
    available_from TIME DEFAULT '09:00:00',
    available_to TIME DEFAULT '17:00:00',
    days_available VARCHAR(100) DEFAULT 'Mon,Tue,Wed,Thu,Fri',
    status ENUM('active','inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Appointments
CREATE TABLE appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    doctor_id INT NOT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    reason TEXT NOT NULL,
    status ENUM('pending','confirmed','cancelled','completed') DEFAULT 'pending',
    admin_remarks VARCHAR(255) DEFAULT NULL,
    seen TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    reviewed_on TIMESTAMP NULL,
    FOREIGN KEY (patient_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE
);

-- Sample doctors
INSERT INTO doctors (name, specialization, qualification, experience_years, fee, bio, days_available) VALUES
('Dr. Ananya Rao', 'Cardiologist', 'MBBS, MD (Cardiology)', 12, 800.00, 'Specialist in heart health and preventive cardiac care.', 'Mon,Tue,Wed,Thu,Fri'),
('Dr. Rohan Mehta', 'Dermatologist', 'MBBS, MD (Dermatology)', 8, 600.00, 'Focused on skin, hair, and cosmetic dermatology.', 'Mon,Wed,Fri'),
('Dr. Priya Nair', 'Pediatrician', 'MBBS, DCH', 10, 500.00, 'Caring for infants, children, and adolescents.', 'Tue,Wed,Thu,Fri,Sat'),
('Dr. Karan Malhotra', 'Orthopedic', 'MBBS, MS (Ortho)', 15, 900.00, 'Expert in bone, joint, and sports injuries.', 'Mon,Tue,Thu,Fri'),
('Dr. Sneha Iyer', 'General Physician', 'MBBS, MD (Medicine)', 6, 400.00, 'General health checkups and everyday illnesses.', 'Mon,Tue,Wed,Thu,Fri,Sat');

-- No admin account inserted here.
-- After importing, open create_admin.php in your browser ONCE to create
-- your admin login securely, then delete that file.
