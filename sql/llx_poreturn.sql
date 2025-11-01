-- Copyright (C) 2025 Kim Wittkowski
--
-- This program is free software: you can redistribute it and/or modify
-- it under the terms of the GNU General Public License as published by
-- the Free Software Foundation, either version 3 of the License, or
-- (at your option) any later version.
--
-- This program is distributed in the hope that it will be useful,
-- but WITHOUT ANY WARRANTY; without even the implied warranty of
-- MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
-- GNU General Public License for more details.
--
-- You should have received a copy of the GNU General Public License
-- along with this program.  If not, see https://www.gnu.org/licenses/.

CREATE TABLE llx_poreturn(
	-- General fields
	rowid integer AUTO_INCREMENT PRIMARY KEY NOT NULL, 
	ref varchar(128) NOT NULL,
	entity integer DEFAULT 1 NOT NULL,
	fk_order_supplier integer NOT NULL,
	fk_soc integer NOT NULL,
	fk_project integer DEFAULT NULL,
	
	-- Return specific fields
	return_type varchar(32) DEFAULT 'repair' NOT NULL,	-- repair, credit, replace
	status integer DEFAULT 0 NOT NULL,					-- 0=Draft, 1=Validated, 2=Sent, 3=Received, 4=Processed
	
	-- Dates
	date_creation datetime NOT NULL,
	date_modification datetime DEFAULT NULL,
	date_return_requested datetime DEFAULT NULL,
	date_return_sent datetime DEFAULT NULL,
	date_return_received datetime DEFAULT NULL,
	date_processed datetime DEFAULT NULL,
	
	-- Tracking
	tracking_number varchar(128) DEFAULT NULL,
	carrier varchar(128) DEFAULT NULL,
	
	-- Additional info
	return_reason text DEFAULT NULL,
	internal_notes text DEFAULT NULL,
	supplier_notes text DEFAULT NULL,
	resolution_notes text DEFAULT NULL,
	
	-- Standard Dolibarr notes
	note_private text DEFAULT NULL,
	note_public text DEFAULT NULL,
	
	-- Total amounts
	total_amount_ht decimal(24,8) DEFAULT 0,
	total_amount_vat decimal(24,8) DEFAULT 0,
	total_amount_ttc decimal(24,8) DEFAULT 0,
	credited_amount decimal(24,8) DEFAULT 0,
	
	-- User tracking
	fk_user_create integer NOT NULL,
	fk_user_modif integer DEFAULT NULL,
	fk_user_validate integer DEFAULT NULL,
	
	-- Import key for external systems
	import_key varchar(14) DEFAULT NULL
) ENGINE=innodb;

CREATE TABLE llx_poreturn_det(
	-- General fields
	rowid integer AUTO_INCREMENT PRIMARY KEY NOT NULL,
	fk_poreturn integer NOT NULL,
	fk_order_supplier_det integer NOT NULL,
	fk_product integer DEFAULT NULL,
	
	-- Product details (copied from order line for reference)
	product_ref varchar(128) DEFAULT NULL,
	product_label varchar(255) DEFAULT NULL,
	product_desc text DEFAULT NULL,
	
	-- Quantities
	qty_ordered decimal(12,4) DEFAULT 0,		-- Original quantity ordered
	qty_return decimal(12,4) NOT NULL,			-- Quantity being returned
	qty_processed decimal(12,4) DEFAULT 0,		-- Quantity actually processed
	
	-- Prices (copied from order line)
	price_unit_ht decimal(24,8) DEFAULT 0,
	total_ht decimal(24,8) DEFAULT 0,
	total_tva decimal(24,8) DEFAULT 0,
	total_ttc decimal(24,8) DEFAULT 0,
	
	-- Return specific info
	return_reason varchar(255) DEFAULT NULL,	-- defect, wrong_item, damage, other
	condition_received varchar(128) DEFAULT NULL, -- good, damaged, unusable
	resolution varchar(128) DEFAULT NULL,		-- repair, credit, replace, discard
	
	-- Resolution details
	credited_amount decimal(24,8) DEFAULT 0,
	replacement_ref varchar(128) DEFAULT NULL,
	repair_notes text DEFAULT NULL,
	
	-- Dates
	date_creation datetime NOT NULL,
	date_modification datetime DEFAULT NULL,
	
	-- Import key
	import_key varchar(14) DEFAULT NULL
) ENGINE=innodb;

-- Add indexes for performance
ALTER TABLE llx_poreturn ADD INDEX idx_poreturn_ref (ref);
ALTER TABLE llx_poreturn ADD INDEX idx_poreturn_fk_order_supplier (fk_order_supplier);
ALTER TABLE llx_poreturn ADD INDEX idx_poreturn_fk_soc (fk_soc);
ALTER TABLE llx_poreturn ADD INDEX idx_poreturn_status (status);
ALTER TABLE llx_poreturn ADD INDEX idx_poreturn_entity (entity);

ALTER TABLE llx_poreturn_det ADD INDEX idx_poreturn_det_fk_poreturn (fk_poreturn);
ALTER TABLE llx_poreturn_det ADD INDEX idx_poreturn_det_fk_order_supplier_det (fk_order_supplier_det);
ALTER TABLE llx_poreturn_det ADD INDEX idx_poreturn_det_fk_product (fk_product);

-- Add foreign key constraints
ALTER TABLE llx_poreturn ADD CONSTRAINT fk_poreturn_order_supplier FOREIGN KEY (fk_order_supplier) REFERENCES llx_commande_fournisseur(rowid);
ALTER TABLE llx_poreturn ADD CONSTRAINT fk_poreturn_soc FOREIGN KEY (fk_soc) REFERENCES llx_societe(rowid);

ALTER TABLE llx_poreturn_det ADD CONSTRAINT fk_poreturn_det_poreturn FOREIGN KEY (fk_poreturn) REFERENCES llx_poreturn(rowid) ON DELETE CASCADE;
ALTER TABLE llx_poreturn_det ADD CONSTRAINT fk_poreturn_det_order_supplier_det FOREIGN KEY (fk_order_supplier_det) REFERENCES llx_commande_fournisseurdet(rowid);
