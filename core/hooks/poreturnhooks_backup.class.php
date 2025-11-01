<?php
/* Copyright (C) 2025 Kim Wittkowski
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 */

/**
 * \file    core/hooks/poreturnhooks.class.php
 * \ingroup poreturn
 * \brief   Hook for POReturn module
 */

/**
 * Class POReturnHooks
 */
class POReturnHooks
{
    /**
     * @var DoliDB Database handler.
     */
    public $db;

    /**
     * @var string Error code (or message)
     */
    public $error = '';

    /**
     * @var array Errors
     */
    public $errors = array();

    /**
     * @var array Hook results. Propagated to $hookmanager->resArray for later reuse
     */
    public $results = array();

    /**
     * @var string String displayed by executeHook() immediately after return
     */
    public $resPrint;

    /**
     * Constructor
     *
     * @param DoliDB $db Database handler
     */
    public function __construct($db)
    {
        $this->db = $db;
    }

    /**
     * Overloading the getElementProperties function
     *
     * @param array $parameters Hook metadatas (context, etc...)
     * @param object $object The object to process
     * @param string $action Current action (if set). Generally create or edit or null
     * @param HookManager $hookmanager Hook manager propagated to allow calling another hook
     * @return int Return integer < 0 on error, 0 on success, 1 to replace standard code
     */
    public function getElementProperties($parameters, &$object, &$action, $hookmanager)
    {
        global $conf, $user, $langs;

        $error = 0; // Error counter

        if (in_array($parameters['context'], array('elementproperties'))) {
            $elementType = $parameters['elementType'];
            
            // Define properties for poreturn element
            if ($elementType == 'poreturn') {
                // We must completely override the element properties
                $this->results = array(
                    'module' => 'poreturn',
                    'element' => 'poreturn',
                    'table_element' => 'poreturn',
                    'subelement' => 'poreturn',
                    'classpath' => 'custom/poreturn/class',
                    'classfile' => 'poreturn',
                    'classname' => 'POReturn',
                    'dir_output' => $conf->poreturn->dir_output ?? '/var/lib/dolibarr/documents/poreturn',
                    'dir_temp' => $conf->poreturn->dir_temp ?? '/var/lib/dolibarr/documents/poreturn/temp',
                    'parent_element' => '',
                );
                return 1; // Completely replace standard processing
            }
        }
                    'classname' => 'POReturn',
                    'dir_output' => '/var/lib/dolibarr/documents/poreturn',
                    'dir_temp' => '/var/lib/dolibarr/documents/poreturn/temp',
                    'parent_element' => '',
                );
                if (isset($_GET['debug_hook'])) {
                    echo "<p>Results set: " . print_r($this->results, true) . "</p>";
                }
                return 0; // Use array_replace to merge with defaults
            } else {
                if (isset($_GET['debug_hook'])) {
                    echo "<p style='color: orange;'>ElementType does not match poreturn: " . $elementType . "</p>";
                }
            }
        } else {
            if (isset($_GET['debug_hook'])) {
                echo "<p style='color: red;'>Context does not match elementproperties</p>";
            }
        }

        if (!$error) {
            $this->results = array('myreturn' => 999);
            $this->resPrint = '';
            return 0; // or return 1 to replace standard code
        } else {
            $this->errors[] = 'Error message';
            return -1;
        }
    }

    /**
     * Hook to display POReturns after other linked objects on Purchase Order card
     *
     * @param array $parameters Hook metadatas (context, etc...)
     * @param object $object The object to process
     * @param string $action Current action (if set). Generally create or edit or null
     * @param HookManager $hookmanager Hook manager propagated to allow calling another hook
     * @return int Return integer < 0 on error, 0 on success, 1 to replace standard code
     */
    public function printCommonFooter($parameters, &$object, &$action, $hookmanager)
    {
        global $conf, $user, $langs, $db;

        if (in_array($parameters['context'], array('ordersuppliercard', 'supplierordercard'))) {
            if (is_object($object) && isset($object->id) && $object->id > 0) {
                // We are on a Purchase Order card
                if (isset($object->element) && ($object->element == 'order_supplier' || $object->element == 'supplier_order')) {
                    
                    // Load POReturn class
                    require_once DOL_DOCUMENT_ROOT.'/custom/poreturn/class/poreturn.class.php';
                    
                    // Find linked POReturns
                    $sql = "SELECT pr.rowid, pr.ref, pr.status, pr.return_type, pr.date_creation";
                    $sql .= " FROM ".MAIN_DB_PREFIX."poreturn pr";
                    $sql .= " INNER JOIN ".MAIN_DB_PREFIX."element_element ee ON ee.fk_target = pr.rowid";
                    $sql .= " WHERE ee.fk_source = ".(int)$object->id;
                    $sql .= " AND ee.sourcetype = 'supplier_order'";
                    $sql .= " AND ee.targettype = 'poreturn'";
                    $sql .= " ORDER BY pr.date_creation DESC";
                    
                    $resql = $db->query($sql);
                    if ($resql) {
                        $num = $db->num_rows($resql);
                        if ($num > 0) {
                            // Add POReturn section to the card
                            $this->resPrint = '<div class="fichecenter">';
                            $this->resPrint .= '<div class="fichehalfleft">';
                            $this->resPrint .= '<div class="div-table-responsive-no-min">';
                            $this->resPrint .= '<table class="border centpercent tableforfield">';
                            $this->resPrint .= '<tr class="liste_titre">';
                            $this->resPrint .= '<td colspan="4">';
                            $this->resPrint .= '<table width="100%"><tr><td class="titlefield"><strong>PO Returns ('.$num.')</strong></td>';
                            $this->resPrint .= '<td class="right">';
                            if ($user->hasRight("poreturn", "write")) {
                                $this->resPrint .= '<a class="butAction" href="'.DOL_URL_ROOT.'/custom/poreturn/card.php?action=create&fk_supplier_order='.$object->id.'">New PO Return</a>';
                            }
                            $this->resPrint .= '</td></tr></table>';
                            $this->resPrint .= '</td></tr>';
                            
                            // Header row
                            $this->resPrint .= '<tr class="liste_titre">';
                            $this->resPrint .= '<td>Ref</td>';
                            $this->resPrint .= '<td>Type</td>';
                            $this->resPrint .= '<td>Date</td>';
                            $this->resPrint .= '<td>Status</td>';
                            $this->resPrint .= '</tr>';
                            
                            // Data rows
                            for ($i = 0; $i < $num; $i++) {
                                $obj = $db->fetch_object($resql);
                                $poreturn = new POReturn($db);
                                $poreturn->fetch($obj->rowid);
                                
                                $this->resPrint .= '<tr class="oddeven">';
                                $this->resPrint .= '<td>'.$poreturn->getNomUrl(1).'</td>';
                                $this->resPrint .= '<td>'.(!empty($obj->return_type) ? $obj->return_type : '-').'</td>';
                                $this->resPrint .= '<td>'.dol_print_date($obj->date_creation, 'day').'</td>';
                                $this->resPrint .= '<td>'.$poreturn->getLibStatut(3).'</td>';
                                $this->resPrint .= '</tr>';
                            }
                            
                            $this->resPrint .= '</table>';
                            $this->resPrint .= '</div>';
                            $this->resPrint .= '</div>';
                            $this->resPrint .= '</div>';
                            $this->resPrint .= '<div class="clearboth"></div>';
                        }
                    }
                }
            }
        }

        return 0;
    }

    /**
     * Hook to add buttons on Purchase Order card
     *
     * @param array $parameters Hook metadatas (context, etc...)
     * @param object $object The object to process
     * @param string $action Current action (if set). Generally create or edit or null
     * @param HookManager $hookmanager Hook manager propagated to allow calling another hook
     * @return int Return integer < 0 on error, 0 on success, 1 to replace standard code
     */
    public function addMoreActionsButtons($parameters, &$object, &$action, $hookmanager)
    {
        global $conf, $user, $langs, $db;

        if (in_array($parameters['context'], array('ordersuppliercard', 'supplierordercard'))) {
            if (is_object($object) && isset($object->id) && $object->id > 0) {
                if (isset($object->element) && ($object->element == 'order_supplier' || $object->element == 'supplier_order')) {
                    
                    // Count POReturns for this Purchase Order
                    $sql = "SELECT COUNT(*) as nb";
                    $sql .= " FROM ".MAIN_DB_PREFIX."poreturn pr";
                    $sql .= " INNER JOIN ".MAIN_DB_PREFIX."element_element ee ON ee.fk_target = pr.rowid";
                    $sql .= " WHERE ee.fk_source = ".(int)$object->id;
                    $sql .= " AND ee.sourcetype = 'supplier_order'";
                    $sql .= " AND ee.targettype = 'poreturn'";
                    
                    $resql = $db->query($sql);
                    $nb_returns = 0;
                    if ($resql) {
                        $obj = $db->fetch_object($resql);
                        $nb_returns = $obj->nb;
                    }
                    
                    if ($user->hasRight("poreturn", "write")) {
                        $this->resPrint = '<div class="inline-block divButAction">';
                        $this->resPrint .= '<a class="butAction" href="'.DOL_URL_ROOT.'/custom/poreturn/card.php?action=create&fk_supplier_order='.$object->id.'">Create PO Return</a>';
                        $this->resPrint .= '</div>';
                    }
                    
                    if ($nb_returns > 0) {
                        $this->resPrint .= '<div class="inline-block divButAction">';
                        $this->resPrint .= '<a class="butAction" href="'.DOL_URL_ROOT.'/custom/poreturn/list.php?search_fk_supplier_order='.$object->id.'">View PO Returns ('.$nb_returns.')</a>';
                        $this->resPrint .= '</div>';
                    }
                }
            }
        }

        return 0;
    }
}
