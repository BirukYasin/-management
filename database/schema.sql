-- Create database
CREATE DATABASE IF NOT EXISTS injibara_labs;
USE injibara_labs;

-- Users table
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'lab_manager', 'technician', 'researcher', 'student') NOT NULL,
    lab_type ENUM('medical', 'software', 'physics', 'all') DEFAULT 'all',
    is_active BOOLEAN DEFAULT TRUE,
    profile_picture VARCHAR(255),
    last_login DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_lab_type (lab_type),
    INDEX idx_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Base Equipment table
CREATE TABLE equipment (
    id INT PRIMARY KEY AUTO_INCREMENT,
    serial_number VARCHAR(100) UNIQUE NOT NULL,
    name VARCHAR(200) NOT NULL,
    lab_type ENUM('medical', 'software', 'physics') NOT NULL,
    category VARCHAR(100) NOT NULL,
    manufacturer VARCHAR(100),
    model VARCHAR(100),
    purchase_date DATE,
    purchase_cost DECIMAL(10, 2),
    warranty_until DATE,
    status ENUM('operational', 'out_of_service', 'under_maintenance', 'retired') DEFAULT 'operational',
    location VARCHAR(100),
    qr_code TEXT,
    description TEXT,
    image_path VARCHAR(255),
    attributes JSON,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_lab_status (lab_type, status),
    INDEX idx_category (category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Medical Equipment Details
CREATE TABLE medical_equipment_details (
    id INT PRIMARY KEY AUTO_INCREMENT,
    equipment_id INT NOT NULL,
    calibration_due_date DATE,
    last_calibration_date DATE,
    certification_number VARCHAR(100),
    bio_safety_level INT CHECK (bio_safety_level BETWEEN 1 AND 4),
    temperature_range VARCHAR(50),
    speed_rpm INT,
    requires_cleaning_log BOOLEAN DEFAULT FALSE,
    last_cleaning_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE CASCADE,
    INDEX idx_calibration (calibration_due_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Software Equipment Details
CREATE TABLE software_equipment_details (
    id INT PRIMARY KEY AUTO_INCREMENT,
    equipment_id INT NOT NULL,
    operating_system VARCHAR(100),
    cpu VARCHAR(100),
    ram_gb INT,
    storage_gb INT,
    gpu_model VARCHAR(100),
    mac_address VARCHAR(17),
    ip_address VARCHAR(15),
    installed_software JSON,
    requires_vpn BOOLEAN DEFAULT FALSE,
    license_key_encrypted TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Physics Equipment Details
CREATE TABLE physics_equipment_details (
    id INT PRIMARY KEY AUTO_INCREMENT,
    equipment_id INT NOT NULL,
    max_voltage_v DECIMAL(10,2),
    max_current_a DECIMAL(10,2),
    frequency_range_hz VARCHAR(100),
    wavelength_nm INT,
    power_output_w DECIMAL(10,2),
    requires_safety_training BOOLEAN DEFAULT TRUE,
    last_safety_check DATE,
    interlock_functional BOOLEAN DEFAULT TRUE,
    radiation_level VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Bookings table
CREATE TABLE bookings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    equipment_id INT NOT NULL,
    user_id INT NOT NULL,
    start_time DATETIME NOT NULL,
    end_time DATETIME NOT NULL,
    purpose ENUM('class', 'research', 'project', 'personal', 'maintenance') NOT NULL,
    description TEXT,
    status ENUM('pending', 'approved', 'rejected', 'active', 'completed', 'cancelled') DEFAULT 'pending',
    checked_out_at DATETIME,
    checked_in_at DATETIME,
    cancellation_reason TEXT,
    approved_by INT,
    approved_at DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_equipment_time (equipment_id, start_time, end_time),
    INDEX idx_user_status (user_id, status),
    INDEX idx_dates (start_time, end_time),
    CONSTRAINT chk_end_after_start CHECK (end_time > start_time),
    CONSTRAINT chk_max_duration CHECK (TIMESTAMPDIFF(HOUR, start_time, end_time) <= 24)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Maintenance tickets
CREATE TABLE maintenance_tickets (
    id INT PRIMARY KEY AUTO_INCREMENT,
    equipment_id INT NOT NULL,
    reported_by INT NOT NULL,
    assigned_to INT,
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    priority ENUM('low', 'medium', 'high', 'critical') DEFAULT 'medium',
    status ENUM('open', 'in_progress', 'on_hold', 'resolved', 'closed') DEFAULT 'open',
    category VARCHAR(50) NOT NULL,
    images JSON,
    resolution_notes TEXT,
    estimated_cost DECIMAL(10, 2),
    actual_cost DECIMAL(10, 2),
    scheduled_date DATE,
    completed_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE CASCADE,
    FOREIGN KEY (reported_by) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_priority_status (priority, status),
    INDEX idx_equipment (equipment_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Consumables (Medical Lab)
CREATE TABLE consumables (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(200) NOT NULL,
    lab_type ENUM('medical', 'software', 'physics') DEFAULT 'medical',
    category VARCHAR(100),
    quantity INT NOT NULL DEFAULT 0,
    unit VARCHAR(50),
    min_quantity INT DEFAULT 10,
    supplier VARCHAR(100),
    lot_number VARCHAR(100),
    expiry_date DATE,
    storage_conditions VARCHAR(100),
    unit_cost DECIMAL(10, 2),
    location VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_expiry (expiry_date),
    INDEX idx_quantity (quantity),
    INDEX idx_lab_type (lab_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Consumable usage log
CREATE TABLE consumable_usage (
    id INT PRIMARY KEY AUTO_INCREMENT,
    consumable_id INT NOT NULL,
    user_id INT NOT NULL,
    quantity_used INT NOT NULL,
    purpose TEXT,
    equipment_id INT,
    used_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (consumable_id) REFERENCES consumables(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE SET NULL,
    INDEX idx_consumable_date (consumable_id, used_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Software licenses
CREATE TABLE software_licenses (
    id INT PRIMARY KEY AUTO_INCREMENT,
    software_name VARCHAR(200) NOT NULL,
    lab_type ENUM('medical', 'software', 'physics') DEFAULT 'software',
    license_key TEXT NOT NULL,
    version VARCHAR(50),
    seats_available INT NOT NULL,
    seats_used INT DEFAULT 0,
    vendor VARCHAR(100),
    purchase_date DATE,
    renewal_date DATE,
    cost DECIMAL(10, 2),
    is_subscription BOOLEAN DEFAULT FALSE,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_renewal (renewal_date),
    INDEX idx_software (software_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Calibration logs
CREATE TABLE calibration_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    equipment_id INT NOT NULL,
    calibrated_by INT,
    calibration_date DATE NOT NULL,
    next_calibration_date DATE NOT NULL,
    certificate_number VARCHAR(100),
    certificate_file VARCHAR(255),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE CASCADE,
    FOREIGN KEY (calibrated_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_next_calibration (next_calibration_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Audit logs
CREATE TABLE audit_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    table_name VARCHAR(50) NOT NULL,
    record_id INT NOT NULL,
    old_values JSON,
    new_values JSON,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_action (user_id, action),
    INDEX idx_table_record (table_name, record_id),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Notifications
CREATE TABLE notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('info', 'warning', 'error', 'success') DEFAULT 'info',
    is_read BOOLEAN DEFAULT FALSE,
    link VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_read (user_id, is_read)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert default admin user (password: admin123)
INSERT INTO users (username, email, password_hash, full_name, role, lab_type) 
VALUES ('admin', 'admin@injibara.edu.et', '$2y$10$YourHashedPasswordHere', 'System Administrator', 'admin', 'all');

-- Insert sample lab managers
INSERT INTO users (username, email, password_hash, full_name, role, lab_type) VALUES
('med_manager', 'medmanager@injibara.edu.et', '$2y$10$...', 'Medical Lab Manager', 'lab_manager', 'medical'),
('soft_manager', 'softmanager@injibara.edu.et', '$2y$10$...', 'Software Lab Manager', 'lab_manager', 'software'),
('phys_manager', 'physmanager@injibara.edu.et', '$2y$10$...', 'Physics Lab Manager', 'lab_manager', 'physics');

-- Insert sample equipment
INSERT INTO equipment (serial_number, name, lab_type, category, manufacturer, model, status, location) VALUES
('MED-001', 'Centrifuge', 'medical', 'Analyzer', 'Eppendorf', '5424R', 'operational', 'Medical Lab - Shelf A1'),
('MED-002', 'Microscope', 'medical', 'Imaging', 'Olympus', 'CX23', 'operational', 'Medical Lab - Bench 2'),
('SOFT-001', 'High-Performance Workstation', 'software', 'Computer', 'Dell', 'Precision 7865', 'operational', 'Software Lab - Station 1'),
('SOFT-002', 'VR Headset', 'software', 'VR Equipment', 'Oculus', 'Quest 2', 'operational', 'Software Lab - VR Room'),
('PHYS-001', 'Oscilloscope', 'physics', 'Measurement', 'Keysight', 'DSOX1204G', 'operational', 'Physics Lab - Bench 3'),
('PHYS-002', 'Laser System', 'physics', 'Optics', 'Coherent', 'Verdi G5', 'under_maintenance', 'Physics Lab - Optics Room');