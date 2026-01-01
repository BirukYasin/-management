-- Create database
CREATE DATABASE IF NOT EXISTS injibara_lab_db;
USE injibara_lab_db;

-- Users table
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'medical_manager', 'software_manager', 'physics_manager', 'technician', 'researcher', 'student') NOT NULL,
    lab_type ENUM('medical', 'software', 'physics', 'all') DEFAULT 'all',
    avatar_url VARCHAR(255),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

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
    purchase_cost DECIMAL(10,2),
    warranty_until DATE,
    status ENUM('operational', 'out_of_service', 'under_maintenance', 'retired') DEFAULT 'operational',
    location VARCHAR(100),
    qr_code TEXT,
    description TEXT,
    image_url VARCHAR(255),
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- Medical equipment details
CREATE TABLE medical_equipment_details (
    id INT PRIMARY KEY AUTO_INCREMENT,
    equipment_id INT UNIQUE NOT NULL,
    calibration_due_date DATE,
    last_calibration_date DATE,
    certification_number VARCHAR(100),
    bio_safety_level INT CHECK (bio_safety_level BETWEEN 1 AND 4),
    temperature_range VARCHAR(50),
    speed_rpm INT,
    requires_cleaning_log BOOLEAN DEFAULT FALSE,
    last_cleaning_date DATE,
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE CASCADE
);

-- Software equipment details
CREATE TABLE software_equipment_details (
    id INT PRIMARY KEY AUTO_INCREMENT,
    equipment_id INT UNIQUE NOT NULL,
    operating_system VARCHAR(100),
    cpu VARCHAR(100),
    ram_gb INT,
    storage_gb INT,
    gpu_model VARCHAR(100),
    mac_address VARCHAR(17),
    ip_address VARCHAR(15),
    installed_software JSON,
    requires_vpn BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE CASCADE
);

-- Physics equipment details
CREATE TABLE physics_equipment_details (
    id INT PRIMARY KEY AUTO_INCREMENT,
    equipment_id INT UNIQUE NOT NULL,
    max_voltage_v DECIMAL(10,2),
    max_current_a DECIMAL(10,2),
    frequency_range_hz VARCHAR(100),
    wavelength_nm INT,
    power_output_w DECIMAL(10,2),
    requires_safety_training BOOLEAN DEFAULT TRUE,
    last_safety_check DATE,
    interlock_functional BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE CASCADE
);

-- Bookings table
CREATE TABLE bookings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    equipment_id INT NOT NULL,
    user_id INT NOT NULL,
    start_time DATETIME NOT NULL,
    end_time DATETIME NOT NULL,
    purpose ENUM('class', 'research', 'project', 'personal') NOT NULL,
    description TEXT,
    status ENUM('pending', 'approved', 'rejected', 'active', 'completed', 'cancelled') DEFAULT 'pending',
    checked_out_at DATETIME,
    checked_in_at DATETIME,
    cancellation_reason TEXT,
    approved_by INT,
    approved_at DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (approved_by) REFERENCES users(id),
    CHECK (end_time > start_time)
);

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
    estimated_cost DECIMAL(10,2),
    actual_cost DECIMAL(10,2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    resolved_at DATETIME,
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE CASCADE,
    FOREIGN KEY (reported_by) REFERENCES users(id),
    FOREIGN KEY (assigned_to) REFERENCES users(id)
);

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
    unit_cost DECIMAL(10,2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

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
    cost DECIMAL(10,2),
    is_subscription BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Calibration logs
CREATE TABLE calibration_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    equipment_id INT NOT NULL,
    calibrated_by IoNT,
    calibration_date DATE NOT NULL,
    next_calibration_date DATE NOT NULL,
    certificate_number VARCHAR(100),
    certificate_file VARCHAR(255),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE CASCADE,
    FOREIGN KEY (calibrated_by) REFERENCES users(id)
);

-- Activity logs
CREATE TABLE activity_logs (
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
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Insert default admin user (password: admin123)
INSERT INTO users (username, email, password_hash, full_name, role, lab_type) 
VALUES ('admin', 'admin@injibara.edu.et', '$2y$10$YourHashedPasswordHere', 'System Administrator', 'admin', 'all');

-- Create indexes for performance
CREATE INDEX idx_equipment_lab_type ON equipment(lab_type);
CREATE INDEX idx_equipment_status ON equipment(status);
CREATE INDEX idx_bookings_equipment ON bookings(equipment_id);
CREATE INDEX idx_bookings_user ON bookings(user_id);
CREATE INDEX idx_bookings_dates ON bookings(start_time, end_time);
CREATE INDEX idx_maintenance_status ON maintenance_tickets(status);
CREATE INDEX idx_consumables_expiry ON consumables(expiry_date);
CREATE INDEX idx_consumables_quantity ON consumables(quantity);