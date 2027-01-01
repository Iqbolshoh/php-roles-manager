CREATE DATABASE IF NOT EXISTS roles CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE roles;

CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    first_name VARCHAR(30) NOT NULL,
    last_name VARCHAR(30) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    username VARCHAR(30) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
    profile_picture VARCHAR(255) DEFAULT 'default.png',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) DEFAULT CHARSET = utf8mb4;

-- Remember-me tokens: the cookie holds "selector:validator", only the SHA-256 of the validator is stored.
CREATE TABLE IF NOT EXISTS remember_tokens (
    id INT PRIMARY KEY AUTO_INCREMENT,
    selector CHAR(24) NOT NULL UNIQUE,
    token_hash CHAR(64) NOT NULL,
    user_id INT NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) DEFAULT CHARSET = utf8mb4;

-- ==============================
-- DEMO ACCOUNTS
-- ==============================
-- Demo password for both accounts: "IQBOLSHOH" (bcrypt hash).
-- Change it or delete these rows before putting the app online.
-- INSERT IGNORE keeps existing rows when the file is imported again.
-- ==============================

INSERT IGNORE INTO
    users (
        first_name,
        last_name,
        email,
        username,
        password,
        role
    )
VALUES
    (
        'Iqbolshoh',
        'Ilhomjonov',
        'iilhomjonov777@gmail.com',
        'iqbolshoh',
        '$2y$12$1INSwJ5HApp1JEBQdcaTBejbcHTF.E4e3VNGpbmfd9j.peQ.eQQH.',
        'admin'
    ),
    (
        'user',
        'user',
        'user@gmail.com',
        'user',
        '$2y$12$1INSwJ5HApp1JEBQdcaTBejbcHTF.E4e3VNGpbmfd9j.peQ.eQQH.',
        'user'
    );
