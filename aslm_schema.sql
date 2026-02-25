
CREATE TABLE content_units (
    unit_id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT,
    unit_title VARCHAR(255),
    content_text LONGTEXT,
    created_on DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE content_summaries (
    unit_id INT,
    summary_type VARCHAR(50),
    summary_text LONGTEXT,
    model_version VARCHAR(100),
    generated_on DATETIME
);

CREATE TABLE summary_audit_log (
    unit_id INT,
    model_version VARCHAR(100),
    input_hash VARCHAR(255),
    generated_on DATETIME
);

CREATE TABLE summarization_settings (
    course_id INT PRIMARY KEY,
    enabled BOOLEAN DEFAULT TRUE,
    allow_revision_mode BOOLEAN DEFAULT TRUE,
    last_updated DATETIME
);
