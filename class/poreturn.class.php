<?php
/* Copyright (C) 2025 Kim Wittkowski <kim@wittkowski-it.de> */

/**
 * \file    class/poreturn.class.php
 * \ingroup poreturn
 * \brief   This file is a CRUD class file for POReturn (Create/Read/Update/Delete)
 */

require_once DOL_DOCUMENT_ROOT.'/core/class/commonobject.class.php';

/**
 * Class for POReturn
 */
class POReturn extends CommonObject
{
    /**
     * @var string ID of module.
     */
    public $module = 'poreturn';

    /**
     * @var string ID to identify managed object.
     */
    public $element = 'poreturn';

    /**
     * @var string Name of table without prefix where object is stored. This is also the key used for extrafields management.
     */
    public $table_element = 'poreturn';

    /**
     * @var string Name of table without prefix where object lines are stored
     */
    public $table_element_line = 'poreturn_det';

    /**
     * @var string Name of field with ID of parent key if this object has a parent
     */
    public $fk_element = 'fk_poreturn';

    /**
     * @var array List of child tables. To test if we can delete object.
     */
    protected $childtables = array('poreturn_det' => array('name'=>'POReturnLine', 'parent'=>'fk_poreturn', 'parentkey'=>'rowid'));

    /**
     * @var array List of child tables. To know object to delete on cascade.
     */
    protected $childtablesoncascade = array('poreturn_det');

    /**
     * @var array Array to store the lines
     */
    public $lines = array();

    /**
     * @var int  Does this object support multicompany module ?
     * 0=No test on entity, 1=Test with field entity, 'field@table'=Test with link by field@table
     */
    public $ismultientitymanaged = 1;

    /**
     * @var int  Does object support extrafields ? 0=No, 1=Yes
     */
    public $isextrafieldmanaged = 1;

    /**
     * @var string String with name of icon for poreturn. Must be the part after the 'object_' into object_poreturn.png
     */
    public $picto = 'poreturn@poreturn';

    const STATUS_DRAFT = 0;
    const STATUS_VALIDATED = 1;
    const STATUS_SENT = 2;
    const STATUS_RECEIVED = 3;
    const STATUS_PROCESSED = 4;
    const STATUS_CANCELED = 9;

    public $fields = array(
        'rowid' => array('type'=>'integer', 'label'=>'TechnicalID', 'enabled'=>'1', 'position'=>1, 'notnull'=>1, 'visible'=>0, 'noteditable'=>'1', 'index'=>1, 'css'=>'left', 'comment'=>"Id"),
        'ref' => array('type'=>'varchar(128)', 'label'=>'Ref', 'enabled'=>'1', 'position'=>20, 'notnull'=>1, 'visible'=>1, 'noteditable'=>'1', 'default'=>'(PROV)', 'index'=>1, 'searchall'=>1, 'showoncombobox'=>'1', 'comment'=>"Reference of object"),
        'entity' => array('type'=>'integer', 'label'=>'Entity', 'enabled'=>'1', 'position'=>30, 'notnull'=>1, 'visible'=>0),
        'fk_order_supplier' => array('type'=>'integer:CommandeFournisseur:fourn/class/fournisseur.commande.class.php', 'label'=>'PurchaseOrder', 'enabled'=>'1', 'position'=>60, 'notnull'=>1, 'visible'=>1, 'index'=>1),
        'fk_soc' => array('type'=>'integer:Societe:societe/class/societe.class.php:1', 'label'=>'ThirdParty', 'enabled'=>'1', 'position'=>50, 'notnull'=>1, 'visible'=>1, 'index'=>1, 'css'=>'maxwidth500 widthcentpercentminusxx', 'help'=>"ThirdPartyTooltip"),
        'return_reason' => array('type'=>'select', 'label'=>'ReturnReason', 'enabled'=>'1', 'position'=>100, 'notnull'=>0, 'visible'=>3, 'arrayofkeyval'=>array()),
        'return_type' => array('type'=>'select', 'label'=>'ReturnType', 'enabled'=>'1', 'position'=>110, 'notnull'=>1, 'visible'=>3, 'default'=>'repair', 'arrayofkeyval'=>array()),
        'internal_notes' => array('type'=>'text', 'label'=>'InternalNotes', 'enabled'=>'1', 'position'=>120, 'notnull'=>0, 'visible'=>3),
        'supplier_notes' => array('type'=>'text', 'label'=>'SupplierNotes', 'enabled'=>'1', 'position'=>125, 'notnull'=>0, 'visible'=>3),
        'resolution_notes' => array('type'=>'text', 'label'=>'ResolutionNotes', 'enabled'=>'1', 'position'=>130, 'notnull'=>0, 'visible'=>3),
        'note_public' => array('type'=>'html', 'label'=>'NotePublic', 'enabled'=>'1', 'position'=>140, 'notnull'=>0, 'visible'=>0, 'cssview'=>'wordbreak'),
        'note_private' => array('type'=>'html', 'label'=>'NotePrivate', 'enabled'=>'1', 'position'=>145, 'notnull'=>0, 'visible'=>0, 'cssview'=>'wordbreak'),
        'date_creation' => array('type'=>'datetime', 'label'=>'DateCreation', 'enabled'=>'1', 'position'=>500, 'notnull'=>1, 'visible'=>-2),
        'date_modification' => array('type'=>'datetime', 'label'=>'DateModification', 'enabled'=>'1', 'position'=>501, 'notnull'=>0, 'visible'=>-2),
        'fk_user_create' => array('type'=>'integer:User:user/class/user.class.php', 'label'=>'UserAuthor', 'enabled'=>'1', 'position'=>510, 'notnull'=>1, 'visible'=>-2, 'foreignkey'=>'user.rowid'),
        'fk_user_modif' => array('type'=>'integer:User:user/class/user.class.php', 'label'=>'UserModif', 'enabled'=>'1', 'position'=>511, 'notnull'=>0, 'visible'=>-2),
        'status' => array('type'=>'integer', 'label'=>'Status', 'enabled'=>'1', 'position'=>1000, 'notnull'=>1, 'visible'=>1, 'default'=>'0', 'index'=>1, 'arrayofkeyval'=>array('0'=>'Draft', '1'=>'Validated', '2'=>'Sent', '3'=>'Received', '4'=>'Processed', '9'=>'Canceled')),
    );

    public $rowid;
    public $ref;
    public $entity;
    public $fk_order_supplier;
    public $fk_soc;
    public $return_reason;
    public $return_type;
    public $internal_notes;
    public $supplier_notes;
    public $resolution_notes;
    public $note_public;
    public $note_private;
    public $date_creation;
    public $date_modification;
    public $fk_user_create;
    public $fk_user_modif;
    public $status;

    // PDF model
    public $model_pdf;

    /**
     * Validate object
     *
     * @param   User    $user           User making validation
     * @param   int     $notrigger      1=Does not execute triggers, 0= execute triggers
     * @return  int                     <0 if KO, >0 if OK
     */
    public function validate($user, $notrigger = 0)
    {
        global $conf, $langs;

        $error = 0;

        // Protection
        if ($this->status == self::STATUS_VALIDATED) {
            dol_syslog(get_class($this)."::validate action abandonned: already validated", LOG_WARNING);
            return 0;
        }

        $now = dol_now();

        $this->db->begin();

        // Define new ref if it's still (PROV)
        if (preg_match('/^\(PROV/i', $this->ref) || empty($this->ref)) {
            $num = $this->getNextNumRef();
            if ($num > 0) {
                $this->newref = $num;
            } else {
                $error++;
                $this->error = 'Error generating reference number';
            }
        } else {
            $this->newref = $this->ref;
        }

        if (!$error) {
            // Validate
            $sql = "UPDATE ".MAIN_DB_PREFIX.$this->table_element;
            $sql .= " SET status = ".self::STATUS_VALIDATED;
            if ($this->newref && $this->newref != $this->ref) {
                $sql .= ", ref = '".$this->db->escape($this->newref)."'";
            }
            $sql .= " WHERE rowid = ".$this->id;

            dol_syslog(get_class($this)."::validate()", LOG_DEBUG);
            $resql = $this->db->query($sql);
            if (!$resql) {
                dol_print_error($this->db);
                $this->error = $this->db->lasterror();
                $error++;
            }
        }

        if (!$error && !$notrigger) {
            // Call trigger
            $result = $this->call_trigger('PORETURN_VALIDATE', $user);
            if ($result < 0) {
                $error++;
            }
        }

        if (!$error) {
            $this->status = self::STATUS_VALIDATED;
            if ($this->newref && $this->newref != $this->ref) {
                $this->ref = $this->newref;
            }
            $this->db->commit();
            return 1;
        } else {
            $this->db->rollback();
            return -1;
        }
    }

    /**
     * Constructor
     *
     * @param DoliDb $db Database handler
     */
    public function __construct($db)
    {
        global $conf, $langs;

        $this->db = $db;

        if (empty($conf->global->MAIN_SHOW_TECHNICAL_ID) && isset($this->fields['rowid'])) {
            $this->fields['rowid']['visible'] = 0;
        }
        if (!isModEnabled('multicompany') && isset($this->fields['entity'])) {
            $this->fields['entity']['enabled'] = 0;
        }

        // Unset fields that are disabled
        foreach ($this->fields as $key => $val) {
            if (isset($val['enabled']) && empty($val['enabled'])) {
                unset($this->fields[$key]);
            }
        }

        // Translate some data of arrayofkeyval
        if (is_object($langs)) {
            foreach ($this->fields as $key => $val) {
                if (!empty($val['arrayofkeyval']) && is_array($val['arrayofkeyval'])) {
                    foreach ($val['arrayofkeyval'] as $key2 => $val2) {
                        $this->fields[$key]['arrayofkeyval'][$key2] = $langs->trans($val2);
                    }
                }
            }
        }

        // Initialize dropdown values from configuration
        $this->initDropdownValues();

        // Set default PDF model
        $this->model_pdf = getDolGlobalString('PORETURN_ADDON_PDF', 'standard');
    }

    /**
     * Create object into database
     *
     * @param  User $user      User that creates
     * @param  bool $notrigger false=launch triggers after, true=disable triggers
     * @return int             <0 if KO, Id of created object if OK
     */
    public function create($user, $notrigger = false)
    {
        global $conf;

        // Set creation date and user
        $this->date_creation = dol_now();
        $this->fk_user_create = $user->id;

        if (empty($this->ref)) {
            $this->ref = '(PROV)';
        }

        $resultcreate = $this->createCommon($user, $notrigger);

        if ($resultcreate > 0) {
            // Set reference if auto-generated
            if ($this->ref == '(PROV)') {
                $this->ref = $this->getNextNumRef();
                $this->update($user, true);
            }

            // Link to supplier order
            $this->add_object_linked();

            // --- Automatische Verknüpfung in element_element ---
            if (!empty($this->fk_order_supplier) && !empty($this->id)) {
                $sql = "INSERT INTO ".MAIN_DB_PREFIX."element_element (fk_source, sourcetype, fk_target, targettype) VALUES (".
                    ((int)$this->fk_order_supplier).", 'order_supplier', ".((int)$this->id).", 'poreturn')";
                $resql = $this->db->query($sql);
                if (!$resql) {
                    dol_syslog("POReturn::create Fehler beim Einfügen in element_element: ".$this->db->lasterror(), LOG_ERR);
                }
            }
            // --- Ende automatische Verknüpfung ---
        }

        return $resultcreate;
    }

    /**
     * Load object in memory from the database
     *
     * @param int    $id   Id object
     * @param string $ref  Ref
     * @return int         <0 if KO, 0 if not found, >0 if OK
     */
    public function fetch($id, $ref = null)
    {
        $result = $this->fetchCommon($id, $ref);
        if ($result > 0 && !empty($this->table_element_line)) {
            $this->fetchLines();
        }
        if ($result > 0 && !empty($this->fk_soc)) {
            $this->fetch_thirdparty();
        }
        return $result;
    }

    /**
     * Update object into database
     *
     * @param  User $user      User that modifies
     * @param  bool $notrigger false=launch triggers after, true=disable triggers
     * @return int             <0 if KO, >0 if OK
     */
    public function update($user, $notrigger = false)
    {
        return $this->updateCommon($user, $notrigger);
    }

    /**
     * Delete object in database
     *
     * @param User $user       User that deletes
     * @param bool $notrigger  false=launch triggers after, true=disable triggers
     * @return int             <0 if KO, >0 if OK
     */
    public function delete($user, $notrigger = false)
    {
        return $this->deleteCommon($user, $notrigger);
    }

    /**
     * Function to get correct element type for linked objects
     * Ensures POReturn appears as 'poreturn' instead of 'poreturn_poreturn'
     *
     * @return string Element type
     */
    public function getElementType()
    {
        return 'poreturn';
    }

    /**
     * Add the object links
     *
     * @param string $origin     Origin object type
     * @param int    $origin_id  Origin object id
     * @param User   $f_user     User that creates
     * @param int    $notrigger  Disable triggers
     * @return int                     <0 if KO, >0 if OK
     */
    public function add_object_linked($origin = null, $origin_id = null, $f_user = null, $notrigger = 0)
    {
        if (empty($origin) && empty($origin_id)) {
            // Link to supplier order
            if (!empty($this->fk_order_supplier)) {
                return parent::add_object_linked('supplier_order', $this->fk_order_supplier);
            }
        } else {
            return parent::add_object_linked($origin, $origin_id);
        }
        return 1;
    }

    /**
     * Set the linked objects
     *
     * @param   string  $origin_element    Origin element type
     * @param   int     $origin_id         Origin element id
     */
    public function setLink($origin_element, $origin_id)
    {
        if ($origin_element == 'supplier_order' && $origin_id > 0) {
            $this->fk_order_supplier = $origin_id;
            
            // Get supplier from order
            $order = new CommandeFournisseur($this->db);
            if ($order->fetch($origin_id) > 0) {
                $this->fk_soc = $order->socid;
            }
        }
    }

    /**
     *  Return a link to the object card (with optionaly the picto)
     *
     * @param  int     $withpicto                 Include picto in link (0=No picto, 1=Include picto into link, 2=Only picto)
     * @param  string  $option                    On what the link point to ('nolink', ...)
     * @param  int     $notooltip                 1=Disable tooltip
     * @param  string  $morecss                   Add more css on link
     * @param  int     $save_lastsearch_value     -1=Auto, 0=No save of lastsearch_values when clicking, 1=Save lastsearch_values whenclicking
     * @return	string                             String with URL
     */
    public function getNomUrl($withpicto = 0, $option = '', $notooltip = 0, $morecss = '', $save_lastsearch_value = -1)
    {
        global $conf, $langs, $hookmanager;

        if (!empty($conf->dol_no_mouse_hover)) {
            $notooltip = 1; // Force disable tooltips
        }

        $result = '';

        $label = img_picto('', $this->picto).' <u>'.$langs->trans("POReturn").'</u>';
        if (isset($this->status)) {
            $label .= ' '.$this->getLibStatut(5);
        }
        $label .= '<br>';
        $label .= '<b>'.$langs->trans('Ref').':</b> '.$this->ref;

        $url = dol_buildpath('/poreturn/card.php', 1).'?id='.$this->id;

        if ($option != 'nolink') {
            // Add param to save lastsearch_values or not
            $add_save_lastsearch_values = ($save_lastsearch_value == 1 ? 1 : 0);
            if ($save_lastsearch_value == -1 && preg_match('/list\.php/', $_SERVER["PHP_SELF"])) {
                $add_save_lastsearch_values = 1;
            }
            if ($add_save_lastsearch_values) {
                $url .= '&save_lastsearch_values=1';
            }
        }

        $linkclose = '';
        if (empty($notooltip)) {
            if (getDolGlobalString('MAIN_OPTIMIZEFORTEXTBROWSER')) {
                $label = $langs->trans("ShowPOReturn");
                $linkclose .= ' alt="'.$label.'"';
            }
            $linkclose .= ' title="'.dol_escape_htmltag($label, 1).'"';
            $linkclose .= ' class="classfortooltip'.($morecss ? ' '.$morecss : '').'"';
        } else {
            $linkclose = ($morecss ? ' class="'.$morecss.'"' : '');
        }

        if ($option == 'nolink') {
            $linkstart = '<span';
        } else {
            $linkstart = '<a href="'.$url.'"';
        }
        $linkstart .= $linkclose.'>';
        if ($option == 'nolink') {
            $linkend = '</span>';
        } else {
            $linkend = '</a>';
        }

        $result .= $linkstart;

        if ($withpicto) {
            $result .= img_object(($notooltip ? '' : $label), ($this->picto ? $this->picto : 'generic'), ($notooltip ? (($withpicto != 2) ? 'class="paddingright"' : '') : 'class="'.(($withpicto != 2) ? 'paddingright ' : '').'classfortooltip"'), 0, 0, $notooltip ? 0 : 1);
        }

        if ($withpicto != 2) {
            $result .= $this->ref;
        }

        $result .= $linkend;

        global $action, $hookmanager;
        $hookmanager->initHooks(array('poreturnDao'));
        $parameters = array('id'=>$this->id, 'getnomurl'=>$result);
        $reshook = $hookmanager->executeHooks('getNomUrl', $parameters, $this, $action); // Note that $action and $object may have been modified by some hooks
        if ($reshook > 0) {
            $result = $hookmanager->resPrint;
        } else {
            $result .= $hookmanager->resPrint;
        }

        return $result;
    }

    /**
     *  Return the label of the status
     *
     * @param  int $mode          0=long label, 1=short label, 2=Picto + short label, 3=Picto, 4=Picto + long label, 5=Short label + Picto, 6=Long label + Picto
     * @return string             Label of status
     */
    public function getLibStatut($mode = 0)
    {
        return $this->LibStatut($this->status, $mode);
    }

    /**
     *  Return the status
     *
     * @param  int $status        Id status
     * @param  int $mode          0=long label, 1=short label, 2=Picto + short label, 3=Picto, 4=Picto + long label, 5=Short label + Picto, 6=Long label + Picto
     * @return string             Label of status
     */
    public function LibStatut($status, $mode = 0)
    {
        if (empty($this->labelStatus) || empty($this->labelStatusShort)) {
            global $langs;
            $langs->load("poreturn@poreturn");
            $this->labelStatus[self::STATUS_DRAFT] = $langs->trans('Draft');
            $this->labelStatus[self::STATUS_VALIDATED] = $langs->trans('Validated');
            $this->labelStatus[self::STATUS_SENT] = $langs->trans('Sent');
            $this->labelStatus[self::STATUS_RECEIVED] = $langs->trans('Received');
            $this->labelStatus[self::STATUS_PROCESSED] = $langs->trans('Processed');
            $this->labelStatusShort[self::STATUS_DRAFT] = $langs->trans('Draft');
            $this->labelStatusShort[self::STATUS_VALIDATED] = $langs->trans('Validated');
            $this->labelStatusShort[self::STATUS_SENT] = $langs->trans('Sent');
            $this->labelStatusShort[self::STATUS_RECEIVED] = $langs->trans('Received');
            $this->labelStatusShort[self::STATUS_PROCESSED] = $langs->trans('Processed');
        }

        $statusType = 'status'.$status;
        if ($status == self::STATUS_VALIDATED) {
            $statusType = 'status1';
        }
        if ($status == self::STATUS_SENT) {
            $statusType = 'status3';
        }
        if ($status == self::STATUS_RECEIVED) {
            $statusType = 'status4';
        }
        if ($status == self::STATUS_PROCESSED) {
            $statusType = 'status6';
        }

        return dolGetStatus($this->labelStatus[$status], $this->labelStatusShort[$status], '', $statusType, $mode);
    }

    /**
     * Return next reference
     *
     * @return string      Next reference
     */
    public function getNextNumRef()
    {
        global $langs, $conf;
        $langs->load("poreturn@poreturn");

        if (empty($conf->global->PORETURN_ADDON)) {
            $conf->global->PORETURN_ADDON = 'mod_poreturn_standard';
        }

        if (!empty($conf->global->PORETURN_ADDON)) {
            $mybool = false;

            $file = $conf->global->PORETURN_ADDON.".php";
            $classname = $conf->global->PORETURN_ADDON;

            // Include file with class
            $dirmodels = array_merge(array('/'), (array) $conf->modules_parts['models']);
            $dirmodels[] = '/custom/poreturn/'; // Add custom module path
            foreach ($dirmodels as $reldir) {
                $dir = dol_buildpath($reldir."core/modules/poreturn/", 0);
                if (is_dir($dir)) {
                    $mybool |= @include_once $dir.$file;
                }
            }

            if ($mybool === false) {
                dol_print_error(null, "Failed to include file ".$file);
                return '';
            }

            if (class_exists($classname)) {
                $obj = new $classname();
                $numref = $obj->getNextValue($this);

                if ($numref != '' && $numref != '-1') {
                    return $numref;
                } else {
                    $this->error = $obj->error;
                    return "";
                }
            } else {
                print $langs->trans("Error")." ".$langs->trans("ClassNotFound").' '.$classname;
                return "";
            }
        } else {
            print $langs->trans("ErrorNumberingModuleNotSetup", $this->element);
            return "";
        }
    }

    /**
     * Get array of return types from configuration
     *
     * @return array Array of return types
     */
    public function getReturnTypes()
    {
        global $conf;
        
        $return_types = array();
        
        // Default values
        $default_types = array(
            'repair' => 'Repair',
            'replacement' => 'Replacement', 
            'refund' => 'Refund',
            'defective' => 'Defective',
            'wrong_item' => 'Wrong Item'
        );
        
        // Get custom values from configuration
        $custom_types = getDolGlobalString('PORETURN_RETURN_TYPES');
        if (!empty($custom_types)) {
            $lines = explode("\n", $custom_types);
            foreach ($lines as $line) {
                $line = trim($line);
                if (!empty($line)) {
                    if (strpos($line, '=') !== false) {
                        list($key, $value) = explode('=', $line, 2);
                        $return_types[trim($key)] = trim($value);
                    } else {
                        $return_types[$line] = $line;
                    }
                }
            }
        } else {
            $return_types = $default_types;
        }
        
        return $return_types;
    }

    /**
     * Get array of return reasons from configuration
     *
     * @return array Array of return reasons
     */
    public function getReturnReasons()
    {
        global $conf;
        
        $return_reasons = array();
        
        // Default values
        $default_reasons = array(
            'damaged' => 'Damaged',
            'not_working' => 'Not Working',
            'wrong_size' => 'Wrong Size',
            'not_as_described' => 'Not as Described',
            'customer_changed_mind' => 'Customer Changed Mind',
            'quality_issue' => 'Quality Issue',
            'other' => 'Other'
        );
        
        // Get custom values from configuration
        $custom_reasons = getDolGlobalString('PORETURN_RETURN_REASONS');
        if (!empty($custom_reasons)) {
            $lines = explode("\n", $custom_reasons);
            foreach ($lines as $line) {
                $line = trim($line);
                if (!empty($line)) {
                    if (strpos($line, '=') !== false) {
                        list($key, $value) = explode('=', $line, 2);
                        $return_reasons[trim($key)] = trim($value);
                    } else {
                        $return_reasons[$line] = $line;
                    }
                }
            }
        } else {
            $return_reasons = $default_reasons;
        }
        
        return $return_reasons;
    }

    /**
     * Initialize field arrays with dynamic values
     */
    public function initDropdownValues()
    {
        // Update dropdown values
        $this->fields['return_type']['arrayofkeyval'] = $this->getReturnTypes();
        $this->fields['return_reason']['arrayofkeyval'] = $this->getReturnReasons();
    }

    /**
     * Get Purchase Order reference
     *
     * @return string PO reference or empty string
     */
    public function getPOReference()
    {
        if ($this->fk_order_supplier > 0) {
            require_once DOL_DOCUMENT_ROOT.'/fourn/class/fournisseur.commande.class.php';
            $po = new CommandeFournisseur($this->db);
            if ($po->fetch($this->fk_order_supplier) > 0) {
                return $po->ref;
            }
        }
        return '';
    }

    /**
     * Get Purchase Order object
     *
     * @return CommandeFournisseur|null PO object or null
     */
    public function getPurchaseOrder()
    {
        if ($this->fk_order_supplier > 0) {
            require_once DOL_DOCUMENT_ROOT.'/fourn/class/fournisseur.commande.class.php';
            $po = new CommandeFournisseur($this->db);
            if ($po->fetch($this->fk_order_supplier) > 0) {
                return $po;
            }
        }
        return null;
    }

    /**
     * Load info object
     *
     * @param  int  $id     Id of object
     * @return void
     */
    public function info($id)
    {
        $sql = "SELECT rowid, date_creation as datec, date_modification as datem";
        $sql .= ", fk_user_create, fk_user_modif";
        $sql .= " FROM ".MAIN_DB_PREFIX.$this->table_element." WHERE rowid = ".((int) $id);

        $result = $this->db->query($sql);
        if ($result) {
            if ($this->db->num_rows($result)) {
                $obj = $this->db->fetch_object($result);

                $this->id = $obj->rowid;

                $this->user_creation_id = $obj->fk_user_create;
                $this->user_modification_id = $obj->fk_user_modif;
                $this->date_creation = $this->db->jdate($obj->datec);
                $this->date_modification = empty($obj->datem) ? '' : $this->db->jdate($obj->datem);
            }

            $this->db->free($result);
        } else {
            dol_print_error($this->db);
        }
    }

    /**
     * Load the third party for this POReturn
     *
     * @param int $force_thirdparty_id Force a third party ID
     * @return int <0 if KO, 0 if not found, >0 if OK
     */
    public function fetch_thirdparty($force_thirdparty_id = 0)
    {
        $thirdparty_id = $force_thirdparty_id ? $force_thirdparty_id : $this->fk_soc;
        
        if ($thirdparty_id > 0) {
            require_once DOL_DOCUMENT_ROOT.'/societe/class/societe.class.php';
            $this->thirdparty = new Societe($this->db);
            return $this->thirdparty->fetch($thirdparty_id);
        }
        return 0;
    }

    /**
     * Generate document
     *
     * @param   string  $modele         Model to use
     * @param   Translate $outputlangs  Lang object to use for output
     * @param   int     $hidedetails    Hide details of lines
     * @param   int     $hidedesc       Hide description
     * @param   int     $hideref        Hide ref
     * @param   array   $moreparams     Array of additional parameters
     * @return  int                     <0 if KO, >0 if OK
     */
    public function generateDocument($modele, $outputlangs, $hidedetails = 0, $hidedesc = 0, $hideref = 0, $moreparams = null)
    {
        global $conf, $langs;

        if (!dol_strlen($modele)) {
            $modele = 'standard';

            if (!empty($this->model_pdf)) {
                $modele = $this->model_pdf;
            } elseif (getDolGlobalString('PORETURN_ADDON_PDF')) {
                $modele = getDolGlobalString('PORETURN_ADDON_PDF');
            }
        }

        $modelpath = "core/modules/poreturn/doc/";

        return $this->commonGenerateDocument($modelpath, $modele, $outputlangs, $hidedetails, $hidedesc, $hideref, $moreparams);
    }

    /**
     * Fetch lines from database
     *
     * @return int <0 if KO, >0 if OK
     */
    public function fetchLines()
    {
        $this->lines = array();

        $sql = "SELECT l.rowid, l.fk_poreturn, l.fk_order_supplier_det, l.fk_product,";
        $sql .= " l.product_ref, l.product_label, l.product_desc,";
        $sql .= " l.qty_ordered, l.qty_return, l.qty_processed,";
        $sql .= " l.price_unit_ht, l.total_ht, l.total_tva, l.total_ttc,";
        $sql .= " l.return_reason, l.condition_received, l.resolution,";
        $sql .= " l.credited_amount, l.replacement_ref, l.repair_notes,";
        $sql .= " l.date_creation, l.date_modification";
        $sql .= " FROM ".MAIN_DB_PREFIX.$this->table_element_line." as l";
        $sql .= " WHERE l.fk_poreturn = ".(int) $this->id;
        $sql .= " ORDER BY l.rowid";

        dol_syslog(get_class($this)."::fetchLines", LOG_DEBUG);
        $resql = $this->db->query($sql);
        if ($resql) {
            $num = $this->db->num_rows($resql);
            $i = 0;
            while ($i < $num) {
                $obj = $this->db->fetch_object($resql);
                
                $line = new POReturnLine($this->db);
                $line->id = $obj->rowid;
                $line->fk_poreturn = $obj->fk_poreturn;
                $line->fk_order_supplier_det = $obj->fk_order_supplier_det;
                $line->fk_product = $obj->fk_product;
                $line->product_ref = $obj->product_ref;
                $line->product_label = $obj->product_label;
                $line->product_desc = $obj->product_desc;
                $line->qty_ordered = $obj->qty_ordered;
                $line->qty_return = $obj->qty_return;
                $line->qty_processed = $obj->qty_processed;
                $line->price_unit_ht = $obj->price_unit_ht;
                $line->total_ht = $obj->total_ht;
                $line->total_tva = $obj->total_tva;
                $line->total_ttc = $obj->total_ttc;
                $line->return_reason = $obj->return_reason;
                $line->condition_received = $obj->condition_received;
                $line->resolution = $obj->resolution;
                $line->credited_amount = $obj->credited_amount;
                $line->replacement_ref = $obj->replacement_ref;
                $line->repair_notes = $obj->repair_notes;
                $line->date_creation = $obj->date_creation;
                $line->date_modification = $obj->date_modification;

                $this->lines[] = $line;
                $i++;
            }
            $this->db->free($resql);
            return 1;
        } else {
            $this->error = $this->db->lasterror();
            return -1;
        }
    }

    /**
     * Add a line to POReturn
     *
     * @param   int     $fk_order_supplier_det  ID of the supplier order line
     * @param   int     $fk_product             ID of product
     * @param   string  $product_ref            Product reference
     * @param   string  $product_label          Product label
     * @param   string  $product_desc           Product description
     * @param   float   $qty_ordered            Quantity originally ordered
     * @param   float   $qty_return             Quantity to return
     * @param   float   $price_unit_ht          Unit price excl. tax
     * @param   string  $return_reason          Reason for return
     * @return  int                             <0 if KO, >0 if OK
     */
    public function addLine($fk_order_supplier_det, $fk_product, $product_ref, $product_label, $product_desc, $qty_ordered, $qty_return, $price_unit_ht, $return_reason = '')
    {
        dol_syslog(get_class($this)."::addLine id=".$this->id." status=".$this->status, LOG_DEBUG);

        if ($this->status == self::STATUS_DRAFT) {
            $this->db->begin();

            // Calculate totals
            $total_ht = price2num($qty_return * $price_unit_ht, 'MT');

            $sql = "INSERT INTO ".MAIN_DB_PREFIX.$this->table_element_line;
            $sql .= " (fk_poreturn, fk_order_supplier_det, fk_product,";
            $sql .= " product_ref, product_label, product_desc,";
            $sql .= " qty_ordered, qty_return, price_unit_ht, total_ht,";
            $sql .= " return_reason, date_creation)";
            $sql .= " VALUES (".(int) $this->id.", ".(int) $fk_order_supplier_det.", ".($fk_product > 0 ? (int) $fk_product : 'NULL').",";
            $sql .= " '".$this->db->escape($product_ref)."', '".$this->db->escape($product_label)."', '".$this->db->escape($product_desc)."',";
            $sql .= " ".((float) $qty_ordered).", ".((float) $qty_return).", ".((float) $price_unit_ht).", ".((float) $total_ht).",";
            $sql .= " '".$this->db->escape($return_reason)."', '".$this->db->idate(dol_now())."')";

            dol_syslog("POReturn::addLine SQL: ".$sql, LOG_DEBUG);
            
            $resql = $this->db->query($sql);
            if ($resql) {
                $this->db->commit();
                dol_syslog("POReturn::addLine SUCCESS", LOG_DEBUG);
                return $this->db->last_insert_id(MAIN_DB_PREFIX.$this->table_element_line);
            } else {
                $this->error = $this->db->lasterror();
                dol_syslog("POReturn::addLine ERROR: ".$this->error, LOG_ERR);
                $this->db->rollback();
                return -1;
            }
        } else {
            $this->error = 'ErrorCannotAddLineNotDraft';
            dol_syslog("POReturn::addLine ERROR: Status not draft, current status=".$this->status, LOG_ERR);
            return -1;
        }
    }

    /**
     * Delete a line from POReturn
     *
     * @param   int     $lineid     ID of line to delete
     * @return  int                 <0 if KO, >0 if OK
     */
    public function deleteLine($lineid)
    {
        if ($this->status == self::STATUS_DRAFT) {
            $sql = "DELETE FROM ".MAIN_DB_PREFIX.$this->table_element_line;
            $sql .= " WHERE rowid = ".(int) $lineid;
            $sql .= " AND fk_poreturn = ".(int) $this->id;

            $resql = $this->db->query($sql);
            if ($resql) {
                return 1;
            } else {
                $this->error = $this->db->lasterror();
                return -1;
            }
        } else {
            $this->error = 'ErrorCannotDeleteLineNotDraft';
            return -1;
        }
    }

    /**
     * Get purchase order lines that can be returned
     *
     * @return array Array of purchase order lines
     */
    public function getPurchaseOrderLines()
    {
        $lines = array();

        if ($this->fk_order_supplier > 0) {
            $sql = "SELECT d.rowid, d.fk_product, d.ref as product_ref, d.label as product_label,";
            $sql .= " d.description as product_desc, d.qty, d.subprice, d.total_ht,";
            $sql .= " p.ref as product_ref_real, p.label as product_label_real";
            $sql .= " FROM ".MAIN_DB_PREFIX."commande_fournisseurdet as d";
            $sql .= " LEFT JOIN ".MAIN_DB_PREFIX."product as p ON d.fk_product = p.rowid";
            $sql .= " WHERE d.fk_commande = ".(int) $this->fk_order_supplier;
            $sql .= " ORDER BY d.rang, d.rowid";

            $resql = $this->db->query($sql);
            if ($resql) {
                $num = $this->db->num_rows($resql);
                for ($i = 0; $i < $num; $i++) {
                    $obj = $this->db->fetch_object($resql);
                    $lines[] = array(
                        'rowid' => $obj->rowid,
                        'fk_product' => $obj->fk_product,
                        'product_ref' => $obj->product_ref_real ?: $obj->product_ref,
                        'product_label' => $obj->product_label_real ?: $obj->product_label,
                        'product_desc' => $obj->product_desc,
                        'qty_ordered' => $obj->qty,
                        'price_unit_ht' => $obj->subprice,
                        'total_ht' => $obj->total_ht
                    );
                }
                $this->db->free($resql);
            }
        }

        return $lines;
    }
}

/**
 * Class for POReturn lines
 */
class POReturnLine extends CommonObjectLine
{
    /**
     * @var string ID to identify managed object
     */
    public $element = 'poreturn_det';

    /**
     * @var string Name of table without prefix where object is stored
     */
    public $table_element = 'poreturn_det';

    public $db;
    public $id;
    public $fk_poreturn;
    public $fk_order_supplier_det;
    public $fk_product;
    public $product_ref;
    public $product_label;
    public $product_desc;
    public $qty_ordered;
    public $qty_return;
    public $qty_processed;
    public $price_unit_ht;
    public $total_ht;
    public $total_tva;
    public $total_ttc;
    public $return_reason;
    public $condition_received;
    public $resolution;
    public $credited_amount;
    public $replacement_ref;
    public $repair_notes;
    public $date_creation;
    public $date_modification;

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
     * Load optional fields
     *
     * @param   int     $rowid          ID of line to load
     * @param   array   $optionsArray   Optional array of field names to load
     * @return int <0 if KO, >0 if OK
     */
    public function fetch_optionals($rowid = null, $optionsArray = null)
    {
        // For now, no optionals for POReturn lines
        return 1;
    }
}
