-- ============================================
-- VCSDR Database Script
-- DB Designer & QA Team
-- Version: 0.3 (All Errors Fixed)
-- ============================================

CREATE DATABASE IF NOT EXISTS vcsdr_db;
USE vcsdr_db;

-- ============================================
-- 1. DEPARTMENT (no dependencies)
-- ============================================
CREATE TABLE DEPARTMENT (
    department_id   INT PRIMARY KEY AUTO_INCREMENT,
    name            VARCHAR(100) NOT NULL
);

-- ============================================
-- 2. ROLE (no dependencies)
-- ============================================
CREATE TABLE ROLE (
    role_id             INT PRIMARY KEY AUTO_INCREMENT,
    role_name           ENUM('STUDENT','LECTURER','HOD',
                             'ACADEMIC_REGISTRAR','ADMIN',
                             'PUBLIC_RESEARCHER') NOT NULL,
    can_upload          BOOLEAN DEFAULT FALSE,
    can_approve         BOOLEAN DEFAULT FALSE,
    can_download        BOOLEAN DEFAULT FALSE,
    can_manage_users    BOOLEAN DEFAULT FALSE
);

-- ============================================
-- 3. RESEARCH_TOPIC (no dependencies)
-- ============================================
CREATE TABLE RESEARCH_TOPIC (
    topic_id    INT PRIMARY KEY AUTO_INCREMENT,
    topic_name  VARCHAR(100) NOT NULL UNIQUE
);

-- ============================================
-- 4. USER (depends on DEPARTMENT)
-- ============================================
CREATE TABLE USER (
    user_id                 INT PRIMARY KEY AUTO_INCREMENT,
    full_name               VARCHAR(100) NOT NULL,
    email                   VARCHAR(100) NOT NULL UNIQUE,
    password_hash           VARCHAR(255) NOT NULL,
    salt                    VARCHAR(255) NOT NULL,
    department_id           INT,
    status                  ENUM('INACTIVE','ACTIVE','BLOCKED',
                                 'ARCHIVED','DEACTIVATED')
                            DEFAULT 'INACTIVE',
    force_password_change   BOOLEAN DEFAULT TRUE,
    last_login              DATETIME,
    account_expiry          DATE,
    created_at              DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (department_id)
        REFERENCES DEPARTMENT(department_id)
);

-- ============================================
-- 5. USER_ROLE (depends on USER and ROLE)
-- ============================================
CREATE TABLE USER_ROLE (
    user_role_id    INT PRIMARY KEY AUTO_INCREMENT,
    user_id         INT NOT NULL,
    role_id         INT NOT NULL,
    assigned_at     DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES USER(user_id),
    FOREIGN KEY (role_id) REFERENCES ROLE(role_id),
    UNIQUE (user_id, role_id)
);

-- ============================================
-- 6. USER_SESSION (depends on USER)
-- ============================================
CREATE TABLE USER_SESSION (
    session_id          VARCHAR(128) PRIMARY KEY,
    user_id             INT NOT NULL,
    ip_address          VARCHAR(45),
    user_agent          TEXT,
    login_timestamp     DATETIME DEFAULT CURRENT_TIMESTAMP,
    expiry_timestamp    DATETIME NOT NULL,
    FOREIGN KEY (user_id) REFERENCES USER(user_id)
);

-- ============================================
-- 7. FAILED_LOGIN_ATTEMPT (depends on USER)
-- ============================================
CREATE TABLE FAILED_LOGIN_ATTEMPT (
    attempt_id      INT PRIMARY KEY AUTO_INCREMENT,
    user_id         INT,
    ip_address      VARCHAR(45),
    attempted_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES USER(user_id)
);

-- ============================================
-- 8. STUDENT (depends on USER and DEPARTMENT)
-- ============================================
CREATE TABLE STUDENT (
    student_id      INT PRIMARY KEY AUTO_INCREMENT,
    user_id         INT NOT NULL UNIQUE,
    registration_no VARCHAR(50) NOT NULL UNIQUE,
    year_of_study   INT NOT NULL,
    department_id   INT NOT NULL,
    FOREIGN KEY (user_id)
        REFERENCES USER(user_id),
    FOREIGN KEY (department_id)
        REFERENCES DEPARTMENT(department_id)
);

-- ============================================
-- 9. DATASET (depends on STUDENT)
-- ============================================
CREATE TABLE DATASET (
    dataset_id      INT PRIMARY KEY AUTO_INCREMENT,
    title           VARCHAR(150) NOT NULL UNIQUE,
    upload_date     DATE NOT NULL,
    status          ENUM('DRAFT','SUBMITTED','UNDER_REVIEW',
                         'ARCHIVED','REJECTED')
                    DEFAULT 'DRAFT',
    access_level    ENUM('PUBLIC','SCHOOL_ONLY',
                         'DEPARTMENT_ONLY','RESTRICTED')
                    DEFAULT 'SCHOOL_ONLY',
    contains_pii    BOOLEAN DEFAULT FALSE,
    student_id      INT NOT NULL,
    FOREIGN KEY (student_id)
        REFERENCES STUDENT(student_id)
);

-- ============================================
-- 10. FILE (depends on DATASET)
-- ============================================
CREATE TABLE DATASET_FILE (
    file_id         INT PRIMARY KEY AUTO_INCREMENT,
    dataset_id      INT NOT NULL,
    file_name       VARCHAR(255) NOT NULL,
    file_type       VARCHAR(20) NOT NULL,
    file_path       VARCHAR(255) NOT NULL,
    file_size       BIGINT,
    file_hash       VARCHAR(255),
    uploaded_at     DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (dataset_id)
        REFERENCES DATASET(dataset_id)
);

-- ============================================
-- 11. METADATA (depends on DATASET
--               and RESEARCH_TOPIC)
-- ============================================
CREATE TABLE METADATA (
    metadata_id     INT PRIMARY KEY AUTO_INCREMENT,
    dataset_id      INT NOT NULL UNIQUE,
    description     TEXT NOT NULL,
    methodology     ENUM('SURVEY','CENSUS','EXPERIMENTAL',
                         'OBSERVATIONAL','SECONDARY','MIXED'),
    keywords        VARCHAR(255) NOT NULL,
    sample_size     INT NOT NULL,
    year            INT NOT NULL,
    topic_id        INT,
    geo_coverage    VARCHAR(100),
    collection_start DATE,
    collection_end   DATE,
    FOREIGN KEY (dataset_id)
        REFERENCES DATASET(dataset_id),
    FOREIGN KEY (topic_id)
        REFERENCES RESEARCH_TOPIC(topic_id)
);

-- ============================================
-- 12. APPROVAL (depends on DATASET and USER)
-- ============================================
CREATE TABLE APPROVAL (
    approval_id     INT PRIMARY KEY AUTO_INCREMENT,
    dataset_id      INT NOT NULL,
    reviewer_id     INT NOT NULL,
    status          ENUM('PENDING','IN_REVIEW','APPROVED',
                         'CHANGES_REQUESTED','REJECTED')
                    DEFAULT 'PENDING',
    comments        TEXT,
    revision_count  INT DEFAULT 0,
    decision_date   DATETIME,
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (dataset_id)
        REFERENCES DATASET(dataset_id),
    FOREIGN KEY (reviewer_id)
        REFERENCES USER(user_id)
);

-- ============================================
-- 13. DOWNLOAD (depends on USER and DATASET)
-- ============================================
CREATE TABLE DOWNLOAD (
    download_id     INT PRIMARY KEY AUTO_INCREMENT,
    user_id         INT NOT NULL,
    dataset_id      INT NOT NULL,
    download_date   DATETIME DEFAULT CURRENT_TIMESTAMP,
    ip_address      VARCHAR(45),
    FOREIGN KEY (user_id)
        REFERENCES USER(user_id),
    FOREIGN KEY (dataset_id)
        REFERENCES DATASET(dataset_id)
);

-- ============================================
-- 14. AUDIT_LOG (depends on USER and
--     USER_SESSION — must be LAST)
-- ============================================
CREATE TABLE AUDIT_LOG (
    log_id          BIGINT PRIMARY KEY AUTO_INCREMENT,
    timestamp       DATETIME DEFAULT CURRENT_TIMESTAMP,
    user_id         INT,
    session_id      VARCHAR(128),
    action          VARCHAR(50) NOT NULL,
    entity_type     VARCHAR(50),
    entity_id       INT,
    old_value       TEXT,
    new_value       TEXT,
    ip_address      VARCHAR(45),
    user_agent      TEXT,
    result          ENUM('SUCCESS','FAILURE','DENIED'),
    FOREIGN KEY (user_id)
        REFERENCES USER(user_id),
    FOREIGN KEY (session_id)
        REFERENCES USER_SESSION(session_id)
);

-- ============================================
-- SEED DATA
-- ============================================

INSERT INTO DEPARTMENT (name) VALUES
('Statistics'),
('Planning'),
('Economics');

INSERT INTO ROLE (role_name, can_upload,
                  can_approve, can_download,
                  can_manage_users)
VALUES
('STUDENT',             TRUE,  FALSE, TRUE,  FALSE),
('LECTURER',            FALSE, TRUE,  TRUE,  FALSE),
('HOD',                 FALSE, TRUE,  TRUE,  FALSE),
('ACADEMIC_REGISTRAR',  FALSE, FALSE, TRUE,  FALSE),
('ADMIN',               FALSE, FALSE, TRUE,  TRUE),
('PUBLIC_RESEARCHER',   FALSE, FALSE, TRUE,  FALSE);

INSERT INTO RESEARCH_TOPIC (topic_name) VALUES
('Health'),
('Agriculture'),
('Education'),
('Economics'),
('Environment'),
('Population');

INSERT INTO USER (full_name, email,
                  password_hash, salt,
                  department_id, status,
                  force_password_change)
VALUES ('Test Student',
        'teststudent@mak.ac.ug',
        'poc_hash_placeholder',
        'poc_salt_placeholder',
         1, 'ACTIVE', FALSE);

INSERT INTO USER_ROLE (user_id, role_id)
VALUES (1, 1);

INSERT INTO STUDENT (user_id, registration_no,
                     year_of_study, department_id)
VALUES (1, '23/U/00001/PS', 3, 1);