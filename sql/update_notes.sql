-- SQL Update script to add note_private and note_public fields to POReturn module
-- Execute this to update existing installations

-- Add note fields to main table
ALTER TABLE llx_poreturn ADD COLUMN note_private text DEFAULT NULL AFTER resolution_notes;
ALTER TABLE llx_poreturn ADD COLUMN note_public text DEFAULT NULL AFTER note_private;
