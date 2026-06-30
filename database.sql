-- 1. إنشاء قاعدة البيانات
CREATE DATABASE IF NOT EXISTS school_management DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE school_management;

-- 2. جدول المستخدمين (لإدارة الصلاحيات وتسجيل الدخول)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL, -- سيتم تشفيرها بـ password_hash
    role ENUM('admin', 'student') DEFAULT 'student', -- توزيع الصلاحيات
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 3. جدول التخصصات
CREATE TABLE majors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    major_name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- 4. جدول الطلاب (مرتبط بجدول التخصصات وجدول المستخدمين)
CREATE TABLE students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNIQUE, -- مرتبط بحسابه في جدول المستخدمين
    full_name VARCHAR(150) NOT NULL,
    major_id INT,
    year_id VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    dob DATE NOT NULL,
    gender ENUM('ذكر', 'أنثى') NOT NULL,
    governorate VARCHAR(50) NOT NULL,
    street VARCHAR(120) NOT NULL,
    notes TEXT,
    is_university_student ENUM('نعم', 'لا') DEFAULT 'لا',
    image_path VARCHAR(255) DEFAULT NULL, -- لرفع الصور وعرضها
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (major_id) REFERENCES majors(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 5. جدول المواد/الكورسات
CREATE TABLE courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_code VARCHAR(20) NOT NULL UNIQUE,
    course_name VARCHAR(100) NOT NULL,
    credits INT NOT NULL
) ENGINE=InnoDB;

-- 6. جدول تسجيل الطلاب في المواد (علاقة Many-to-Many)
CREATE TABLE enrollments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT,
    course_id INT,
    enrollment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 7. إدخال بيانات تجريبية أساسية (تخصصات وحساب مسؤول)
INSERT INTO majors (major_name) VALUES ('هندسة البرمجيات'), ('نظم المعلومات الإدارية'), ('تكنولوجيا المعلومات');

-- كلمة المرور الافتراضية للـ admin هي: admin123
INSERT INTO users (username, password, role) VALUES 
('admin', '$2y$10$7R7zO4w3G6hVb8E5M8H5eOaeZ9I2uWJ9A8PZ1Vv1pG9gZ2b3c4d5e', 'admin');