<?php
/* Copyright (C) 2025 Kim Wittkowski
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * 	\defgroup   poreturn     Module POReturn
 *  \brief      POReturn module descriptor.
 *
 *  \file       htdocs/custom/poreturn/core/modules/modPOReturn.class.php
 *  \ingroup    poreturn
 *  \brief      Description and activation file for module POReturn
 */

include_once DOL_DOCUMENT_ROOT.'/core/modules/DolibarrModules.class.php';

/**
 *  Description and activation class for module POReturn
 */
class modPOReturn extends DolibarrModules
{
	/**
	 * Constructor. Define names, constants, directories, boxes, permissions
	 *
	 * @param DoliDB $db Database handler
	 */
	public function __construct($db)
	{
		global $langs, $conf;
		$this->db = $db;

		// Id for module (must be unique).
		$this->numero = 520987;

		// Key text used to identify module (for permissions, menus, etc...)
		$this->rights_class = 'poreturn';

		// Family can be 'base' (core modules),'crm','financial','hr','projects','products','ecm','technic' (transverse modules),'interface' (link with external tools),'other','...'
		$this->family = "products";

		// Module position in the family on 2 digits ('01', '10', '20', ...)
		$this->module_position = '91';

		// Module label (no space allowed), used if translation string 'ModulePOReturnName' not found
		$this->name = preg_replace('/^mod/i', '', get_class($this));

		// Module description, used if translation string 'ModulePOReturnDesc' not found
		$this->description = "Purchase Order Return Management";
		$this->descriptionlong = "Manage returns of products directly from Purchase Orders. Track returned items, reasons, resolutions and handle repair/credit/replacement processes.";

		// Author
		$this->editor_name = 'Kim Wittkowski';
		$this->editor_url = '';

		// Possible values for version are: 'development', 'experimental', 'dolibarr', 'dolibarr_deprecated', 'experimental_deprecated' or a version string like 'x.y.z'
		$this->version = '1.0.1';

		// Key used in llx_const table to save module status enabled/disabled
		$this->const_name = 'MAIN_MODULE_'.strtoupper($this->name);

		// Name of image file used for this module.
		$this->picto = 'supplier_order';

		// Define some features supported by module (triggers, login, substitutions, menus, css, etc...)
		$this->module_parts = array(
			// Set this to 1 if module has its own trigger directory (core/triggers)
			'triggers' => 1,
			// Set this to 1 if module has its own login method file (core/login)
			'login' => 0,
			// Set this to 1 if module has its own substitution function file (core/substitutions)
			'substitutions' => 0,
			// Set this to 1 if module has its own menus handler directory (core/menus)
			'menus' => 0,
			// Set this to 1 if module overwrite template dir (core/tpl)
			'tpl' => 1,
			// Set this to 1 if module has its own barcode directory (core/modules/barcode)
			'barcode' => 0,
			// Set this to 1 if module has its own models directory (core/modules/xxx)
			'models' => 1,
			// Set this to 1 if module has its own printing directory (core/modules/printing)
			'printing' => 0,
			// Set this to 1 if module has its own theme directory (theme)
			'theme' => 0,
			// Set this to relative path of css file if module has its own css file
			'css' => array(),
			// Set this to relative path of js file if module must load a js on all pages
			'js' => array(),
			// Set here all hooks context managed by module. To find available hook context, make a "grep -r '>initHooks(' *" on source code.
			'hooks' => array(
				'data' => array(
					'ordersuppliercard',
					'suppliordercard', 
					'supplierordercard',
					'elementproperties'
				),
				'entity' => '0',
			),
			// Set this to 1 if features of module are opened to external users
			'moduleforexternal' => 0,
		);

		// Data directories to create when module is enabled.
		$this->dirs = array("/poreturn/temp");

		// Config pages. Put here list of php page, stored into poreturn/admin directory, to use to setup module.
		$this->config_page_url = array("setup.php@poreturn");

		// Dependencies
		$this->hidden = false;
		// List of module class names as string that must be enabled if this module is enabled
		$this->depends = array('modFournisseur');
		$this->requiredby = array();
		$this->conflictwith = array();

		// The language file dedicated to your module
		$this->langfiles = array("poreturn@poreturn");

		// Prerequisites
		$this->phpmin = array(7, 0);
		$this->need_dolibarr_version = array(21, 0);

		// Messages at activation
		$this->warnings_activation = array();
		$this->warnings_activation_ext = array();

		// Constants
		$this->const = array();

		// Tabs to add to Purchase Order
		$this->tabs = array();
		$this->tabs[] = array('data'=>'order_supplier:+poreturnstab:POReturns:poreturn@poreturn:$user->hasRight("poreturn", "read"):/poreturn/po_returns_tab.php?id=__ID__');

		// Dictionaries
		$this->dictionaries = array();

		// Boxes/Widgets
		$this->boxes = array();

		// Cronjobs
		$this->cronjobs = array();

		// Permissions provided by this module
		$this->rights = array();
		$r = 0;

		// Permission to read PO Returns
		$this->rights[$r][0] = $this->numero . sprintf("%02d", $r + 1);
		$this->rights[$r][1] = 'Read PO Returns';
		$this->rights[$r][2] = 'r';
		$this->rights[$r][3] = 0;
		$this->rights[$r][4] = 'read';
		$this->rights[$r][5] = '';
		$r++;

		// Permission to create/modify PO Returns
		$this->rights[$r][0] = $this->numero . sprintf("%02d", $r + 1);
		$this->rights[$r][1] = 'Create/Update PO Returns';
		$this->rights[$r][2] = 'w';
		$this->rights[$r][3] = 0;
		$this->rights[$r][4] = 'write';
		$this->rights[$r][5] = '';
		$r++;

		// Permission to delete PO Returns
		$this->rights[$r][0] = $this->numero . sprintf("%02d", $r + 1);
		$this->rights[$r][1] = 'Delete PO Returns';
		$this->rights[$r][2] = 'd';
		$this->rights[$r][3] = 0;
		$this->rights[$r][4] = 'delete';
		$this->rights[$r][5] = '';
		$r++;

		// Main menu entries to add
		$this->menu = array();
		$r = 0;

		// Add menu entry under Suppliers
		$this->menu[$r++] = array(
			'fk_menu'=>'fk_mainmenu=suppliers',
			'type'=>'left',
			'titre'=>'POReturns',
			'mainmenu'=>'suppliers',
			'leftmenu'=>'poreturn',
			'url'=>'/poreturn/poreturn/list.php',
			'langs'=>'poreturn@poreturn',
			'position'=>1000+$r,
			'enabled'=>'isModEnabled("poreturn")',
			'perms'=>'$user->hasRight("poreturn", "read")',
			'target'=>'',
			'user'=>2,
		);

		// Add menu entry under Purchase Orders (at the bottom)
		$this->menu[$r++] = array(
			'fk_menu'=>'fk_mainmenu=commercial,fk_leftmenu=orders_suppliers',
			'type'=>'left',
			'titre'=>'POReturns',
			'mainmenu'=>'commercial',
			'leftmenu'=>'poreturn_orders',
			'url'=>'/custom/poreturn/list.php',
			'langs'=>'poreturn@poreturn',
			'position'=>1100+$r,
			'enabled'=>'isModEnabled("poreturn")',
			'perms'=>'$user->hasRight("poreturn", "read")',
			'target'=>'',
			'user'=>2,
		);

		// Add "New PO Return" menu entry
		$this->menu[$r++] = array(
			'fk_menu'=>'fk_mainmenu=suppliers,fk_leftmenu=poreturn',
			'type'=>'left',
			'titre'=>'NewPOReturn',
			'mainmenu'=>'suppliers',
			'leftmenu'=>'poreturn_new',
			'url'=>'/poreturn/poreturn/card.php?action=create',
			'langs'=>'poreturn@poreturn',
			'position'=>1001+$r,
			'enabled'=>'isModEnabled("poreturn")',
			'perms'=>'$user->hasRight("poreturn", "write")',
			'target'=>'',
			'user'=>2,
		);

		// Exports profiles provided by this module
		$r = 1;
		$this->export_code[$r] = $this->rights_class.'_'.$r;
		$this->export_label[$r] = 'POReturnExport';
		$this->export_icon[$r] = 'poreturn@poreturn';
		$this->export_permission[$r] = array(array("poreturn", "poreturn", "export"));
		$this->export_fields_array[$r] = array(
			'p.rowid'=>"Id", 'p.ref'=>"Ref", 'p.fk_order_supplier'=>"OrderSupplier", 'p.return_type'=>"ReturnType",
			'p.status'=>"Status", 'p.date_creation'=>"DateCreation", 'p.date_return_requested'=>"DateReturnRequested"
		);
		$this->export_TypeFields_array[$r] = array(
			'p.rowid'=>"Numeric", 'p.ref'=>"Text", 'p.fk_order_supplier'=>"Numeric", 'p.return_type'=>"Text",
			'p.status'=>"Numeric", 'p.date_creation'=>"Date", 'p.date_return_requested'=>"Date"
		);
		$this->export_entities_array[$r] = array('p.rowid'=>"poreturn");

		// Imports profiles provided by this module
		$r = 1;
		$this->import_code[$r] = $this->rights_class.'_'.$r;
		$this->import_label[$r] = 'POReturnImport';
		$this->import_icon[$r] = 'poreturn@poreturn';
		$this->import_entities_array[$r] = array();
		$this->import_tables_array[$r] = array('p'=>MAIN_DB_PREFIX.'poreturn');
		$this->import_fields_array[$r] = array(
			'p.ref'=>"Ref*",
			'p.fk_order_supplier'=>"OrderSupplier*",
			'p.return_type'=>"ReturnType",
			'p.status'=>"Status"
		);
	}

	/**
	 *  Function called when module is enabled.
	 *  The init function add constants, boxes, permissions and menus (defined in constructor) into Dolibarr database.
	 *  It also creates data directories
	 *
	 *  @param      string  $options    Options when enabling module ('', 'noboxes')
	 *  @return     int             	1 if OK, 0 if KO
	 */
	public function init($options = '')
	{
		global $conf, $langs;

		// Create directories
		$this->_init_dir();

		// Load SQL queries
		$result = $this->_load_tables('/poreturn/sql/');
		if ($result < 0) {
			return -1;
		}

		// Permissions
		$this->remove($options);

		$sql = array();

		return $this->_init($sql, $options);
	}

	/**
	 * Create directories for the module
	 *
	 * @return void
	 */
	private function _init_dir()
	{
		global $conf;

		// Create output directory for PDFs
		if (isset($conf->poreturn)) {
			$conf->poreturn->multidir_output = array();
			$conf->poreturn->multidir_temp = array();
		} else {
			$conf->poreturn = new stdClass();
		}

		// Set output directory
		$conf->poreturn->dir_output = $conf->poreturn->multidir_output[$conf->entity] = DOL_DATA_ROOT.'/poreturn';
		$conf->poreturn->dir_temp = $conf->poreturn->multidir_temp[$conf->entity] = DOL_DATA_ROOT.'/poreturn/temp';

		// Create directories
		dol_mkdir($conf->poreturn->dir_output);
		dol_mkdir($conf->poreturn->dir_temp);
	}

	/**
	 *  Function called when module is disabled.
	 *  Remove from database constants, boxes and permissions from Dolibarr database.
	 *  Data directories are not deleted
	 *
	 *  @param      string	$options    Options when enabling module ('', 'noboxes')
	 *  @return     int                 1 if OK, 0 if KO
	 */
	public function remove($options = '')
	{
		$sql = array();
		return $this->_remove($sql, $options);
	}
}
