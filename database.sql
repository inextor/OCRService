CREATE DATABASE IF NOT EXISTS ocr_images CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE ocr_images;

CREATE TABLE IF NOT EXISTS projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    image_directory VARCHAR(500) NOT NULL,
    created_at DATETIME NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS images (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    filename VARCHAR(255) NOT NULL,
    processed TINYINT(1) DEFAULT 0,
    detections_json TEXT NULL,
    processed_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    UNIQUE KEY unique_project_file (project_id, filename),
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    INDEX idx_processed (project_id, processed)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS detections (
    id INT AUTO_INCREMENT PRIMARY KEY,
    image_id INT NOT NULL,
    x DOUBLE NOT NULL,
    y DOUBLE NOT NULL,
    width DOUBLE NOT NULL,
    height DOUBLE NOT NULL,
    detected_text TEXT NULL,
    created_at DATETIME NOT NULL,
    FOREIGN KEY (image_id) REFERENCES images(id) ON DELETE CASCADE,
    INDEX idx_image (image_id)
) ENGINE=InnoDB;
