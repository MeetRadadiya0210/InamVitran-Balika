CREATE DATABASE IF NOT EXISTS inam_vitran_balika;
USE inam_vitran_balika;

-- Departments
CREATE TABLE IF NOT EXISTS departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    dept_name VARCHAR(50) NOT NULL
);

INSERT IGNORE INTO departments (id, dept_name) VALUES (1, 'Form Filling'), (2, 'Distributed');

-- Main Admins
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100),
    email VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Default Admin (Password: admin123)
INSERT IGNORE INTO admins (username, password, full_name, email) 
VALUES ('admin', '$2y$10$yz7PJyDBzsmLAZC80k8mBun6i6VdpF43h5MTbov9N1MWMmXh/Vhai', 'System Administrator', 'admin@inamvitran.com');

-- Centers
CREATE TABLE IF NOT EXISTS centers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    center_name VARCHAR(100) NOT NULL,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    location VARCHAR(255),
    contact_no VARCHAR(20),
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Volunteers
CREATE TABLE IF NOT EXISTS volunteers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    center_id INT NOT NULL,
    dept_id INT NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (center_id) REFERENCES centers(id) ON DELETE CASCADE,
    FOREIGN KEY (dept_id) REFERENCES departments(id)
);

-- Forms (Form Filling Department)
CREATE TABLE IF NOT EXISTS forms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    volunteer_id INT NOT NULL,
    center_id INT NOT NULL,
    applicant_name VARCHAR(100) NOT NULL,
    father_name VARCHAR(100),
    dob DATE,
    gender ENUM('Male', 'Female', 'Other'),
    mobile VARCHAR(20),
    email VARCHAR(100),
    address TEXT,
    city VARCHAR(50),
    state VARCHAR(50),
    zip_code VARCHAR(10),
    family_members_count INT,
    family_details TEXT,
    occupation VARCHAR(100),
    category VARCHAR(50),
    remarks TEXT,
    submission_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    FOREIGN KEY (volunteer_id) REFERENCES volunteers(id),
    FOREIGN KEY (center_id) REFERENCES centers(id)
);

-- Distributed Records (Distributed Department)
CREATE TABLE IF NOT EXISTS distribution_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    volunteer_id INT NOT NULL,
    center_id INT NOT NULL,
    receiver_name VARCHAR(100) NOT NULL,
    receiver_mobile VARCHAR(20),
    item_name VARCHAR(100),
    quantity INT,
    distribution_date DATE,
    remarks TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (volunteer_id) REFERENCES volunteers(id),
    FOREIGN KEY (center_id) REFERENCES centers(id)
);

-- Activity Logs
CREATE TABLE IF NOT EXISTS activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    user_role ENUM('admin', 'center', 'volunteer'),
    activity TEXT NOT NULL,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
