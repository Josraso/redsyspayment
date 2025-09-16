-- ============================================================================
-- Copyright (C) 2024 Redsys Payment Module
--
-- This program is free software; you can redistribute it and/or modify
-- it under the terms of the GNU General Public License as published by
-- the Free Software Foundation; either version 3 of the License, or
-- (at your option) any later version.
-- ============================================================================

-- Main payment requests table
CREATE TABLE IF NOT EXISTS llx_redsys_payment_requests (
    rowid           integer AUTO_INCREMENT PRIMARY KEY NOT NULL,
    invoice_id      integer NOT NULL,
    order_ref       varchar(50) NOT NULL UNIQUE,
    merchant_parameters text,
    signature       varchar(512),
    amount          double(24,8) NOT NULL,
    status          varchar(20) DEFAULT 'pending' NOT NULL,
    response_code   varchar(10) DEFAULT NULL,
    auth_code       varchar(50) DEFAULT NULL,
    card_number     varchar(20) DEFAULT NULL,
    payment_date    datetime DEFAULT NULL,
    created_at      datetime NOT NULL,
    updated_at      datetime DEFAULT NULL,
    entity          integer DEFAULT 1 NOT NULL,
    INDEX idx_redsys_invoice_id (invoice_id),
    INDEX idx_redsys_order_ref (order_ref),
    INDEX idx_redsys_status (status),
    INDEX idx_redsys_created_at (created_at),
    INDEX idx_redsys_entity (entity)
)ENGINE=innodb;

-- Logs table (optional)
CREATE TABLE IF NOT EXISTS llx_redsys_logs (
    rowid           integer AUTO_INCREMENT PRIMARY KEY NOT NULL,
    message         text,
    created_at      datetime NOT NULL,
    INDEX idx_redsys_logs_date (created_at)
)ENGINE=innodb;

-- Add payment type for credit card if not exists
INSERT IGNORE INTO llx_c_paiement (code, libelle, type, active, accountancy_code, module) 
VALUES ('CB', 'Tarjeta de crédito', 2, 1, '', 'redsyspayment');