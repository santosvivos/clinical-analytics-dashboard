CREATE DATABASE IF NOT EXISTS clinical_analytics;
USE clinical_analytics;

CREATE TABLE IF NOT EXISTS triage_encounters (
    id INT AUTO_INCREMENT PRIMARY KEY,
    encounter_id VARCHAR(50) UNIQUE NOT NULL,
    patient_age INT NOT NULL,
    triage_level INT NOT NULL COMMENT '1=Resuscitation, 2=Emergent, 3=Urgent, 4=Less Urgent, 5=Non-Urgent',
    arrival_time DATETIME NOT NULL,
    triage_time DATETIME NOT NULL,
    roomed_time DATETIME DEFAULT NULL,
    disposition_time DATETIME DEFAULT NULL,
    wait_time_to_room_minutes INT DEFAULT NULL,
    total_length_of_stay_minutes INT DEFAULT NULL,
    disposition VARCHAR(50) NOT NULL COMMENT 'Admitted, Discharged, Transfer, LWBS, Expired',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Indexes for performance on reporting queries
CREATE INDEX idx_arrival_date ON triage_encounters(arrival_time);
CREATE INDEX idx_triage_level ON triage_encounters(triage_level);
CREATE INDEX idx_disposition ON triage_encounters(disposition);
