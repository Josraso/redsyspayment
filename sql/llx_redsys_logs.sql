-- Copyright (C) 2024
--
-- Optional logs table for debugging

CREATE TABLE llx_redsys_logs (
    rowid           integer AUTO_INCREMENT PRIMARY KEY NOT NULL,
    message         text,
    created_at      datetime NOT NULL,
    INDEX idx_redsys_logs_date (created_at)
)ENGINE=innodb;