<?php
/* Copyright (C) 2025 Kim Wittkowski <kim@wittkowski-it.de> */

/**
 * \file    class/actions_poreturn.class.php
 * \ingroup poreturn
 * \brief   Actions class for POReturn module to add buttons to PO cards
 */

/**
 * Class ActionsPoReturn
 */
class ActionsPoReturn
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
     * @var string Result of hook execution
     */
    public $resPrint = '';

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
     * Add button to purchase order card
     *
     * @param array  $parameters Hook parameters
     * @param object $object     Current object
     * @param string $action     Current action
     * @return int               <0 if KO, 0 if nothing is done, >0 if OK
     */
    public function addMoreActionsButtons($parameters, &$object, &$action)
    {
        global $conf, $user, $langs;

        if (!isModEnabled('poreturn')) {
            return 0;
        }

        $contexts = explode(':', $parameters['context']);
        
        // Only add button on supplier order (purchase order) card
        if (in_array('ordersuppliercard', $contexts)) {
            
            // Check if user has permission to create POReturns
            if (!$user->hasRight('poreturn', 'write')) {
                return 0;
            }

            // Check if the PO exists and is validated
            if (empty($object->id) || $object->statut < 1) {
                return 0;
            }

            $langs->load("poreturn@poreturn");

            // Add the button using the correct Dolibarr approach
            print dolGetButtonAction($langs->trans('CreatePOReturn'), '', 'default', dol_buildpath('/poreturn/card.php?action=create&fk_order_supplier='.$object->id, 1), '', $user->hasRight('poreturn', 'write'));

            // CRITICAL: Return 0 so that standard buttons are still shown
            return 0;
        }

        return 0;
    }

    /**
     * Add tab on purchase order card to show related returns
     *
     * @param array  $parameters Hook parameters
     * @param object $object     Current object
     * @param string $action     Current action
     * @return int               <0 if KO, 0 if nothing is done, >0 if OK
     */
    public function printTabsHead($parameters, &$object, &$action)
    {
        global $conf, $user, $langs;

        if (!isModEnabled('poreturn')) {
            return 0;
        }

        $contexts = explode(':', $parameters['context']);
        
        // Only add tab on supplier order (purchase order) card
        if (in_array('supplier_order_card', $contexts) || in_array('supplierordercard', $contexts)) {
            
            if (!$user->hasRight('poreturn', 'read')) {
                return 0;
            }

            if (empty($object->id)) {
                return 0;
            }

            $langs->load("poreturn@poreturn");

            // Count existing returns for this PO
            $sql = "SELECT COUNT(*) as nb FROM ".MAIN_DB_PREFIX."poreturn WHERE fk_order_supplier = ".((int) $object->id);
            $resql = $this->db->query($sql);
            $nb_returns = 0;
            if ($resql) {
                $obj = $this->db->fetch_object($resql);
                $nb_returns = $obj->nb;
                $this->db->free($resql);
            }

            $badge = '';
            if ($nb_returns > 0) {
                $badge = ' <span class="badge">'.$nb_returns.'</span>';
            }

            // Add the tab
            $head = $parameters['head'];
            $head[] = array(
                dol_buildpath('/poreturn/po_returns_tab.php?id='.$object->id, 1),
                $langs->trans('Returns').$badge,
                'returns'
            );
            $parameters['head'] = $head;

            return 1;
        }

        return 0;
    }
}
