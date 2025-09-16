-- Copyright (C) 2024
--
-- Initial data for Redsys module

-- Add payment type for credit card if not exists
INSERT IGNORE INTO llx_c_paiement (code, libelle, type, active, accountancy_code, module) 
VALUES ('CB', 'Tarjeta de crédito', 2, 1, '', 'redsyspayment');