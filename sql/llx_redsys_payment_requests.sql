-- Copyright (C) 2024
--
-- This program is free software: you can redistribute it and/or modify
-- it under the terms of the GNU General Public License as published by
-- the Free Software Foundation, either version 3 of the License, or
-- (at your option) any later version.

CREATE TABLE llx_redsys_payment_requests (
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
    entity          integer DEFAULT 1 NOT NULL
)ENGINE=innodb;