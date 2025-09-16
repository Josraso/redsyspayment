-- Copyright (C) 2024
--
-- Indexes for llx_redsys_payment_requests table

ALTER TABLE llx_redsys_payment_requests ADD INDEX idx_redsys_invoice_id (invoice_id);
ALTER TABLE llx_redsys_payment_requests ADD INDEX idx_redsys_order_ref (order_ref);
ALTER TABLE llx_redsys_payment_requests ADD INDEX idx_redsys_status (status);
ALTER TABLE llx_redsys_payment_requests ADD INDEX idx_redsys_created_at (created_at);
ALTER TABLE llx_redsys_payment_requests ADD INDEX idx_redsys_entity (entity);