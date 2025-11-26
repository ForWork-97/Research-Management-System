CREATE USER 'rms_user'@'localhost' IDENTIFIED BY 'rms_password';
GRANT ALL PRIVILEGES ON research_management_system.* TO 'rms_user'@'localhost';
FLUSH PRIVILEGES;



CREATE DATABASE research_management_system;

USE research_management_system;



-- USERS TABLE
CREATE TABLE users (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'coordinator') NOT NULL DEFAULT 'coordinator',
    coordinator_type ENUM('student', 'faculty') DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- STUDENT RESEARCHERS TABLE
CREATE TABLE student_researchers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_number VARCHAR(20) NOT NULL UNIQUE,
    last_name VARCHAR(100) NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    middle_name VARCHAR(100),
    home_address TEXT,
    email VARCHAR(150),
    mobile VARCHAR(20),
    course_year_section VARCHAR(50),
    research_adviser VARCHAR(150),
    department VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Student Research Team Table
-- Run this SQL to add the team member feature for student research

-- RESEARCH OUTPUTS TABLE
CREATE TABLE research_outputs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    project_leader VARCHAR(150),
    project_start DATE,
    project_end DATE,
    isbn VARCHAR(50),
    tracking_number VARCHAR(50),
    status ENUM('on-going','completed','published') DEFAULT 'on-going',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES student_researchers(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS student_research_team (
    id INT AUTO_INCREMENT PRIMARY KEY,
    research_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    role VARCHAR(100) COMMENT 'e.g., Co-Researcher, Research Assistant, Data Analyst',
    department VARCHAR(150) COMMENT 'Department/College affiliation',
    contribution TEXT COMMENT 'Description of their contribution to the research',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (research_id) REFERENCES research_outputs(id) ON DELETE CASCADE,
    INDEX idx_research_id (research_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Team members for student research projects';

-- Add created_by column to student_researchers table
ALTER TABLE student_researchers 
ADD COLUMN created_by INT NOT NULL COMMENT 'References users.id - the user who created this student researcher',
ADD CONSTRAINT fk_student_created_by 
FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE;

-- Add index for performance
CREATE INDEX idx_created_by ON student_researchers(created_by);


-- Create faculty_researchers + related tables
CREATE TABLE IF NOT EXISTS faculty_researchers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  faculty_number VARCHAR(50) UNIQUE,
  last_name VARCHAR(150) NOT NULL,
  first_name VARCHAR(150) NOT NULL,
  middle_name VARCHAR(50),
  home_address TEXT,
  telephone VARCHAR(50),
  fax VARCHAR(50),
  email VARCHAR(150),
  faculty_rank VARCHAR(100),
  employment_status ENUM('Full-Time','Part-Time') DEFAULT 'Full-Time',
  home_unit VARCHAR(150),
  department VARCHAR(150),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  profile_pic VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS faculty_education (
  id INT AUTO_INCREMENT PRIMARY KEY,
  faculty_id INT NOT NULL,
  degree_program VARCHAR(255),
  college_university VARCHAR(255),
  has_thesis ENUM('Yes','No') DEFAULT 'No',
  year_graduated VARCHAR(10),
  FOREIGN KEY (faculty_id) REFERENCES faculty_researchers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS faculty_projects (
  id INT AUTO_INCREMENT PRIMARY KEY,
  faculty_id INT NOT NULL,
  title VARCHAR(500),
  project_status ENUM('on-going','completed','published') DEFAULT 'on-going',
  classification VARCHAR(100),
  funding_source VARCHAR(255),
  nature_of_involvement VARCHAR(255),
  start_date DATE DEFAULT NULL,
  end_date DATE DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (faculty_id) REFERENCES faculty_researchers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Additional tables for Faculty Research Management
-- Run this SQL to add the missing RMIS Form features

-- 1. Research Project Team Table (from RMIS Form - Image 1)
CREATE TABLE IF NOT EXISTS faculty_project_team (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    faculty_rank VARCHAR(100),
    employment_status VARCHAR(50),
    highest_attainment VARCHAR(255),
    nature_of_involvement VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES faculty_projects(id) ON DELETE CASCADE,
    INDEX idx_project_id (project_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Project Cost and Funding Source Table (from RMIS Form - Image 2)
CREATE TABLE IF NOT EXISTS faculty_project_costs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    item_of_expenditure VARCHAR(255) NOT NULL COMMENT 'e.g., Personal Services, Maintenance, Capital Outlay',
    institution_fund DECIMAL(15,2) DEFAULT 0.00 COMMENT 'Institution''s Own Fund',
    government_fund DECIMAL(15,2) DEFAULT 0.00,
    government_fund_source VARCHAR(255) COMMENT 'Please specify government agency',
    private_fund DECIMAL(15,2) DEFAULT 0.00,
    private_fund_source VARCHAR(255) COMMENT 'Please specify private source',
    foreign_fund DECIMAL(15,2) DEFAULT 0.00,
    foreign_fund_source VARCHAR(255) COMMENT 'Please specify foreign source',
    other_sources DECIMAL(15,2) DEFAULT 0.00,
    other_sources_name VARCHAR(255) COMMENT 'Please specify other sources',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES faculty_projects(id) ON DELETE CASCADE,
    INDEX idx_project_id (project_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE faculty_researchers 
ADD COLUMN created_by INT NOT NULL COMMENT 'References users.id - the user who created this faculty researcher',
ADD CONSTRAINT fk_faculty_created_by 
FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE;

-- Add index for performance
CREATE INDEX idx_created_by ON faculty_researchers(created_by);

-- Activity Logs Table
CREATE TABLE activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    action_type ENUM('create', 'update', 'delete', 'view', 'export', 'login', 'logout') NOT NULL,
    table_affected VARCHAR(100),
    record_id INT,
    description TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_action_type (action_type),
    INDEX idx_created_at (created_at),
    INDEX idx_table_affected (table_affected)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Optional: Create a view for easier querying with user details
CREATE VIEW activity_logs_view AS
SELECT 
    al.id,
    al.user_id,
    u.username,
    al.action_type,
    al.table_affected,
    al.record_id,
    al.description,
    al.ip_address,
    al.created_at
FROM activity_logs al
LEFT JOIN users u ON al.user_id = u.id
ORDER BY al.created_at DESC;

-- Additional tables for Faculty Research Management
-- Run this SQL to add the missing RMIS Form features

-- 1. Research Project Team Table (from RMIS Form - Image 1)
CREATE TABLE IF NOT EXISTS faculty_project_team (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    faculty_rank VARCHAR(100),
    employment_status VARCHAR(50),
    highest_attainment VARCHAR(255),
    nature_of_involvement VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES faculty_projects(id) ON DELETE CASCADE,
    INDEX idx_project_id (project_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Project Cost and Funding Source Table (from RMIS Form - Image 2)
CREATE TABLE IF NOT EXISTS faculty_project_costs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    item_of_expenditure VARCHAR(255) NOT NULL COMMENT 'e.g., Personal Services, Maintenance, Capital Outlay',
    institution_fund DECIMAL(15,2) DEFAULT 0.00 COMMENT 'Institution''s Own Fund',
    government_fund DECIMAL(15,2) DEFAULT 0.00,
    government_fund_source VARCHAR(255) COMMENT 'Please specify government agency',
    private_fund DECIMAL(15,2) DEFAULT 0.00,
    private_fund_source VARCHAR(255) COMMENT 'Please specify private source',
    foreign_fund DECIMAL(15,2) DEFAULT 0.00,
    foreign_fund_source VARCHAR(255) COMMENT 'Please specify foreign source',
    other_sources DECIMAL(15,2) DEFAULT 0.00,
    other_sources_name VARCHAR(255) COMMENT 'Please specify other sources',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES faculty_projects(id) ON DELETE CASCADE,
    INDEX idx_project_id (project_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- COMPLETE DATABASE SETUP FOR RESEARCH OUTPUTS SYSTEM
-- Run this entire script in your MySQL/MariaDB
-- ============================================

-- 1. Add columns to faculty_projects table
ALTER TABLE faculty_projects 
ADD COLUMN IF NOT EXISTS parent_project_id INT DEFAULT NULL,
ADD COLUMN IF NOT EXISTS is_project_leader TINYINT(1) DEFAULT 1;

-- Add index for parent_project_id
CREATE INDEX IF NOT EXISTS idx_parent_project ON faculty_projects(parent_project_id);

-- 2. Create faculty_project_team table
CREATE TABLE IF NOT EXISTS faculty_project_team (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    faculty_rank VARCHAR(100),
    employment_status VARCHAR(50),
    highest_attainment VARCHAR(255),
    nature_of_involvement VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES faculty_projects(id) ON DELETE CASCADE,
    INDEX idx_project_team (project_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Create faculty_project_costs table
CREATE TABLE IF NOT EXISTS faculty_project_costs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    item_of_expenditure VARCHAR(255) NOT NULL,
    institution_fund DECIMAL(15,2) DEFAULT 0,
    government_fund DECIMAL(15,2) DEFAULT 0,
    government_fund_source VARCHAR(255),
    private_fund DECIMAL(15,2) DEFAULT 0,
    private_fund_source VARCHAR(255),
    foreign_fund DECIMAL(15,2) DEFAULT 0,
    foreign_fund_source VARCHAR(255),
    other_sources DECIMAL(15,2) DEFAULT 0,
    other_sources_name VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES faculty_projects(id) ON DELETE CASCADE,
    INDEX idx_project_costs (project_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Create faculty_research_outputs table (NEW for Research Outputs feature)
CREATE TABLE IF NOT EXISTS faculty_research_outputs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    output_title VARCHAR(500) NOT NULL,
    output_type VARCHAR(100),
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_size INT,
    output_status ENUM('pending', 'accepted', 'needs_revision', 'rejected') DEFAULT 'pending',
    version INT DEFAULT 1,
    is_latest_version TINYINT(1) DEFAULT 1,
    uploaded_by INT NOT NULL,
    upload_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    reviewer_id INT,
    review_date DATETIME,
    review_comments TEXT,
    parent_output_id INT DEFAULT NULL,
    FOREIGN KEY (project_id) REFERENCES faculty_projects(id) ON DELETE CASCADE,
    FOREIGN KEY (uploaded_by) REFERENCES faculty_researchers(id),
    FOREIGN KEY (reviewer_id) REFERENCES users(id),
    FOREIGN KEY (parent_output_id) REFERENCES faculty_research_outputs(id) ON DELETE SET NULL,
    INDEX idx_project_latest (project_id, is_latest_version),
    INDEX idx_status (output_status),
    INDEX idx_version (version)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Verify tables were created
SHOW TABLES LIKE 'faculty_%';

-- 6. Check faculty_projects structure
DESCRIBE faculty_projects;

-- Done! All tables created successfully.
 
-- ============================================
-- DATABASE UPDATES FOR STUDENT RESEARCH SYSTEM
-- Add these to your existing database
-- ============================================

-- 1. Add columns to research_outputs table (student version of faculty_projects)
ALTER TABLE research_outputs 
ADD COLUMN IF NOT EXISTS parent_project_id INT DEFAULT NULL COMMENT 'References parent research if this is a collaborative project',
ADD COLUMN IF NOT EXISTS is_project_leader TINYINT(1) DEFAULT 1 COMMENT '1 = project leader, 0 = team member';

-- Add index for parent_project_id
CREATE INDEX IF NOT EXISTS idx_parent_project ON research_outputs(parent_project_id);

-- Add foreign key for parent_project_id
ALTER TABLE research_outputs 
ADD CONSTRAINT fk_parent_research 
FOREIGN KEY (parent_project_id) REFERENCES research_outputs(id) ON DELETE SET NULL;

-- 2. Update student_research_team table with additional fields
ALTER TABLE student_research_team
ADD COLUMN IF NOT EXISTS student_number VARCHAR(20) AFTER name,
ADD COLUMN IF NOT EXISTS email VARCHAR(150) AFTER student_number,
ADD COLUMN IF NOT EXISTS course_year_section VARCHAR(50) AFTER email;

-- 3. Create student_research_costs table (equivalent to faculty_project_costs)
CREATE TABLE IF NOT EXISTS student_research_costs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    research_id INT NOT NULL,
    item_of_expenditure VARCHAR(255) NOT NULL COMMENT 'e.g., Materials, Equipment, Transportation',
    institution_fund DECIMAL(15,2) DEFAULT 0,
    government_fund DECIMAL(15,2) DEFAULT 0,
    government_fund_source VARCHAR(255) COMMENT 'Specify government agency',
    private_fund DECIMAL(15,2) DEFAULT 0,
    private_fund_source VARCHAR(255) COMMENT 'Specify private source',
    foreign_fund DECIMAL(15,2) DEFAULT 0,
    foreign_fund_source VARCHAR(255) COMMENT 'Specify foreign source',
    other_sources DECIMAL(15,2) DEFAULT 0,
    other_sources_name VARCHAR(255) COMMENT 'Specify other sources',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (research_id) REFERENCES research_outputs(id) ON DELETE CASCADE,
    INDEX idx_research_costs (research_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Cost and funding breakdown for student research projects';

-- 4. Create student_research_outputs table (for file uploads)
CREATE TABLE IF NOT EXISTS student_research_outputs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    research_id INT NOT NULL COMMENT 'References research_outputs table',
    output_title VARCHAR(500) NOT NULL,
    output_type VARCHAR(100) COMMENT 'e.g., Research Paper, Thesis, Presentation',
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_size INT COMMENT 'File size in bytes',
    output_status ENUM('pending', 'accepted', 'needs_revision', 'rejected') DEFAULT 'pending',
    version INT DEFAULT 1,
    is_latest_version TINYINT(1) DEFAULT 1,
    uploaded_by INT NOT NULL COMMENT 'References student_researchers.id',
    upload_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    reviewer_id INT COMMENT 'References users.id',
    review_date DATETIME,
    review_comments TEXT,
    parent_output_id INT DEFAULT NULL COMMENT 'References parent output if this is a revision',
    FOREIGN KEY (research_id) REFERENCES research_outputs(id) ON DELETE CASCADE,
    FOREIGN KEY (uploaded_by) REFERENCES student_researchers(id),
    FOREIGN KEY (reviewer_id) REFERENCES users(id),
    FOREIGN KEY (parent_output_id) REFERENCES student_research_outputs(id) ON DELETE SET NULL,
    INDEX idx_research_latest (research_id, is_latest_version),
    INDEX idx_status (output_status),
    INDEX idx_version (version)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Research output files with version control for students';

-- 5. Verify all student research tables
SHOW TABLES LIKE '%student%';
SHOW TABLES LIKE '%research%';

-- 6. Check research_outputs structure
DESCRIBE research_outputs;

-- 7. Check student_research_outputs structure
DESCRIBE student_research_outputs;

-- Done! All student research tables created successfully.
