-- Copyright (C) 2025 Kim Wittkowski
--
-- Add indexes and constraints that need to be added after table creation

-- Additional indexes for better performance
ALTER TABLE llx_poreturn ADD INDEX idx_poreturn_date_creation (date_creation);
ALTER TABLE llx_poreturn ADD INDEX idx_poreturn_return_type (return_type);
ALTER TABLE llx_poreturn ADD INDEX idx_poreturn_fk_user_create (fk_user_create);

ALTER TABLE llx_poreturn_det ADD INDEX idx_poreturn_det_return_reason (return_reason);
ALTER TABLE llx_poreturn_det ADD INDEX idx_poreturn_det_resolution (resolution);
