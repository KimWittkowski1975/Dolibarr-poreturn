-- Copyright (C) 2025 [NAME_TO_BE_SET]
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

CREATE TABLE llx_po_return(
    rowid integer AUTO_INCREMENT PRIMARY KEY NOT NULL,
    ref varchar(128) NOT NULL,
    entity integer DEFAULT 1 NOT NULL,
    fk_commande_fournisseur integer NOT NULL,
    fk_soc integer NOT NULL,
    return_type varchar(20) DEFAULT 'repair' NOT NULL,
    status integer DEFAULT 0 NOT NULL,
    date_creation datetime NOT NULL,
    date_return_requested datetime,
    date_return_sent datetime,
    date_return_received datetime,
    date_processed datetime,
    notes text,
    tracking_number varchar(128),
    total_amount_ht double(24,8) DEFAULT 0,
    total_amount_tva double(24,8) DEFAULT 0,
    total_amount_ttc double(24,8) DEFAULT 0,
    amount_credited double(24,8) DEFAULT 0,
    fk_user_create integer,
    fk_user_modif integer,
    date_modification timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    import_key varchar(14)
) ENGINE=innodb;

CREATE TABLE llx_po_return_det(
    rowid integer AUTO_INCREMENT PRIMARY KEY NOT NULL,
    fk_po_return integer NOT NULL,
    fk_commande_fournisseur_det integer NOT NULL,
    fk_product integer,
    product_ref varchar(128),
    product_label varchar(255),
    description text,
    qty_ordered double(24,8) NOT NULL DEFAULT 0,
    qty_return double(24,8) NOT NULL DEFAULT 0,
    price_unit_ht double(24,8) DEFAULT 0,
    total_ht double(24,8) DEFAULT 0,
    total_tva double(24,8) DEFAULT 0,
    total_ttc double(24,8) DEFAULT 0,
    return_reason varchar(50) DEFAULT 'defect',
    condition_received varchar(50) DEFAULT 'damaged',
    resolution varchar(20) DEFAULT 'repair',
    amount_credited double(24,8) DEFAULT 0,
    notes text,
    date_creation datetime NOT NULL,
    date_modification timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=innodb;

-- Add indexes for performance
ALTER TABLE llx_po_return ADD INDEX idx_po_return_ref (ref);
ALTER TABLE llx_po_return ADD INDEX idx_po_return_fk_commande (fk_commande_fournisseur);
ALTER TABLE llx_po_return ADD INDEX idx_po_return_fk_soc (fk_soc);
ALTER TABLE llx_po_return ADD INDEX idx_po_return_status (status);
ALTER TABLE llx_po_return ADD INDEX idx_po_return_entity (entity);

ALTER TABLE llx_po_return_det ADD INDEX idx_po_return_det_fk_po_return (fk_po_return);
ALTER TABLE llx_po_return_det ADD INDEX idx_po_return_det_fk_commande_det (fk_commande_fournisseur_det);
ALTER TABLE llx_po_return_det ADD INDEX idx_po_return_det_fk_product (fk_product);

-- Add foreign key constraints
ALTER TABLE llx_po_return ADD CONSTRAINT fk_po_return_commande FOREIGN KEY (fk_commande_fournisseur) REFERENCES llx_commande_fournisseur(rowid);
ALTER TABLE llx_po_return ADD CONSTRAINT fk_po_return_soc FOREIGN KEY (fk_soc) REFERENCES llx_societe(rowid);

ALTER TABLE llx_po_return_det ADD CONSTRAINT fk_po_return_det_po_return FOREIGN KEY (fk_po_return) REFERENCES llx_po_return(rowid) ON DELETE CASCADE;
ALTER TABLE llx_po_return_det ADD CONSTRAINT fk_po_return_det_commande_det FOREIGN KEY (fk_commande_fournisseur_det) REFERENCES llx_commande_fournisseurdet(rowid);
