CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    admin BOOLEAN NOT NULL DEFAULT 0,
    active BOOLEAN NOT NULL DEFAULT 1,
    session_version INT NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE login_attempts (
    ip VARCHAR(45) PRIMARY KEY,
    since DATETIME NOT NULL,
    attempts INT UNSIGNED NOT NULL
) ENGINE=InnoDB;

CREATE TABLE company (
    id TINYINT PRIMARY KEY,
    name VARCHAR(140) NOT NULL,
    phone VARCHAR(32) NOT NULL,
    whatsapp VARCHAR(32) NOT NULL,
    email VARCHAR(190) NOT NULL,
    address VARCHAR(255) NOT NULL,
    about TEXT NOT NULL,
    vineyard_text TEXT NOT NULL
) ENGINE=InnoDB;

CREATE TABLE assets (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kind ENUM('Vigneto','Mezzo') NOT NULL,
    name VARCHAR(120) NOT NULL,
    notes TEXT NOT NULL,
    UNIQUE (kind,name)
) ENGINE=InnoDB;

CREATE TABLE tasks (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(180) NOT NULL,
    category ENUM('Vigna','Mezzi','Acquisti','Sostituzioni','Riparazioni','Altro') NOT NULL,
    work_type VARCHAR(100) NOT NULL,
    status ENUM('Da fare','In corso','Completato') NOT NULL,
    urgent BOOLEAN NOT NULL,
    due DATE NOT NULL,
    assigned_to INT UNSIGNED,
    vineyard_id INT UNSIGNED,
    vehicle_id INT UNSIGNED,
    zone VARCHAR(160) NOT NULL,
    latitude DECIMAL(10,7),
    longitude DECIMAL(10,7),
    hours DECIMAL(8,2) NOT NULL,
    quantity DECIMAL(10,2) NOT NULL,
    unit VARCHAR(25) NOT NULL,
    cost DECIMAL(12,2) NOT NULL,
    notes TEXT NOT NULL,
    checklist JSON NOT NULL,
    version INT UNSIGNED NOT NULL DEFAULT 1,
    created_by INT UNSIGNED NOT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (assigned_to) REFERENCES users(id),
    FOREIGN KEY (created_by) REFERENCES users(id),
    FOREIGN KEY (vineyard_id) REFERENCES assets(id),
    FOREIGN KEY (vehicle_id) REFERENCES assets(id),
    INDEX (status,due),
    INDEX (category)
) ENGINE=InnoDB;

CREATE TABLE history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    task_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    logged_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    changes JSON NOT NULL,
    FOREIGN KEY (task_id) REFERENCES tasks(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE photos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    task_id INT UNSIGNED,
    slot ENUM('cover','grapes','rows') UNIQUE,
    mime VARCHAR(32) NOT NULL,
    content MEDIUMBLOB NOT NULL,
    FOREIGN KEY (task_id) REFERENCES tasks(id),
    CHECK ((slot IS NULL) <> (task_id IS NULL))
) ENGINE=InnoDB;
