-- ============================================================================
-- Copyright (C) 2024 Redsys Payment Module
--
-- Uninstall script
-- ============================================================================

-- Drop tables
DROP TABLE IF EXISTS llx_redsys_payment_requests;
DROP TABLE IF EXISTS llx_redsys_logs;

-- Remove configuration
DELETE FROM llx_const WHERE name LIKE 'REDSYS_%';

-- Note: We don't remove the payment type 'CB' as it might be used by other modules