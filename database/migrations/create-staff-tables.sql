-- Run in the application's existing database after taking a backup.
-- Creates missing staff tables without changing existing records.
CREATE TABLE IF NOT EXISTS staff (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    branch_id BIGINT UNSIGNED NOT NULL,
    employee_id VARCHAR(30) NOT NULL,
    name VARCHAR(150) NOT NULL,
    designation VARCHAR(100) NOT NULL,
    department_id BIGINT UNSIGNED NULL,
    shift_id BIGINT UNSIGNED NULL,
    phone VARCHAR(20) NULL,
    email VARCHAR(190) NULL,
    joining_date DATE NULL,
    gender VARCHAR(20) NULL,
    date_of_birth DATE NULL,
    blood_group VARCHAR(5) NULL,
    address VARCHAR(255) NULL,
    qualification VARCHAR(190) NULL,
    experience_years INT UNSIGNED NOT NULL DEFAULT 0,
    photo VARCHAR(255) NULL,
    cv VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY staff_employee_id_unique (employee_id),
    KEY staff_name_index (name),
    KEY staff_department_index (department_id),
    KEY staff_shift_index (shift_id),
    KEY staff_branch_index (branch_id),
    CONSTRAINT staff_branch_fk FOREIGN KEY (branch_id) REFERENCES branches (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS staff_designations (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    branch_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(100) NOT NULL,
    description VARCHAR(255) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY staff_designations_name_unique (branch_id, name),
    KEY staff_designations_branch_index (branch_id),
    CONSTRAINT staff_designations_branch_fk FOREIGN KEY (branch_id) REFERENCES branches (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
