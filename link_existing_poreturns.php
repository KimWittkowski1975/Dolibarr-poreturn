<?php
/* Copyright (C) 2025 Kim Wittkowski <kim.wittkowski@gmx.de>
 * Link existing POReturns to their Purchase Orders
 */

$res = 0;
if (!$res && file_exists("../main.inc.php")) {
    $res = @include "../main.inc.php";
}
if (!$res && file_exists("../../main.inc.php")) {
    $res = @include "../../main.inc.php";
}
if (!$res && file_exists("../../../main.inc.php")) {
    $res = @include "../../../main.inc.php";
}
if (!$res) {
    die("Include of main fails");
}

require_once DOL_DOCUMENT_ROOT.'/custom/poreturn/class/poreturn.class.php';

// Get all POReturns with a supplier order
$sql = 'SELECT rowid, ref, fk_order_supplier FROM '.MAIN_DB_PREFIX.'poreturn WHERE fk_order_supplier IS NOT NULL';
$resql = $db->query($sql);

if ($resql) {
    $num = $db->num_rows($resql);
    echo "Found $num POReturns with supplier orders\n\n";
    
    while ($obj = $db->fetch_object($resql)) {
        $poreturn = new POReturn($db);
        $poreturn->fetch($obj->rowid);
        
        echo "POReturn: $obj->ref (ID: $obj->rowid) -> PO ID: $obj->fk_order_supplier\n";
        
        // Check if already linked
        $poreturn->fetchObjectLinked();
        
        if (!empty($poreturn->linkedObjectsIds['order_supplier']) && 
            in_array($obj->fk_order_supplier, $poreturn->linkedObjectsIds['order_supplier'])) {
            echo "  -> Already linked!\n";
        } else {
            // Create link
            $result = $poreturn->add_object_linked('order_supplier', $obj->fk_order_supplier);
            if ($result > 0) {
                echo "  -> Link created successfully!\n";
            } else {
                echo "  -> Error creating link: ".$poreturn->error."\n";
            }
        }
        echo "\n";
    }
    
    echo "Done!\n";
} else {
    echo "Error: ".$db->lasterror()."\n";
}
