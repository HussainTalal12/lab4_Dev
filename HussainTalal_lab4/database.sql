CREATE DATABASE IF NOT EXISTS student_system
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE student_system;

CREATE TABLE IF NOT EXISTS students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    image VARCHAR(255) NOT NULL,
    name VARCHAR(100) NOT NULL,
    status ENUM('ناجح', 'راسب') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
