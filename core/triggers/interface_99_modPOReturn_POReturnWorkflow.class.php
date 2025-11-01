<?php
/* Copyright (C) 2025 Kim Wittkowski <kim.wittkowski@gmx.de>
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
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * \file    core/triggers/interface_99_modPOReturn_POReturnWorkflow.class.php
 * \ingroup poreturn
 * \brief   POReturn trigger file for linked objects
 */

require_once DOL_DOCUMENT_ROOT.'/core/triggers/dolibarrtriggers.class.php';

/**
 *  Class of triggers for POReturn module
 */
class InterfacePOReturnWorkflow extends DolibarrTriggers
{
	/**
	 * Constructor
	 *
	 * @param DoliDB $db Database handler
	 */
	public function __construct($db)
	{
		$this->db = $db;

		$this->name = preg_replace('/^Interface/i', '', get_class($this));
		$this->family = "demo";
		$this->description = "POReturn triggers for linked objects.";
		$this->version = self::VERSIONS['prod'];
		$this->picto = 'poreturn@poreturn';
	}

	/**
	 * Trigger name
	 *
	 * @return string Name of trigger file
	 */
	public function getName()
	{
		return $this->name;
	}

	/**
	 * Trigger description
	 *
	 * @return string Description of trigger file
	 */
	public function getDesc()
	{
		return $this->description;
	}

	/**
	 * Function called when a Dolibarr business event is done.
	 * All functions "runTrigger" are triggered if file
	 * is inside directory core/triggers
	 *
	 * @param string 		$action 	Event action code
	 * @param CommonObject 	$object 	Object
	 * @param User 			$user 		Object user
	 * @param Translate 	$langs 		Object langs
	 * @param Conf 			$conf 		Object conf
	 * @return int              			<0 if KO, 0 if no triggered ran, >0 if OK
	 */
	public function runTrigger($action, $object, User $user, Translate $langs, Conf $conf)
	{
		if (!isModEnabled('poreturn')) {
			return 0;
		}

		// Put here code you want to execute when a Dolibarr business events occurs.
		// Data and type of action are stored into $object and $action

		switch ($action) {
			// POReturn creation - link to supplier order
			case 'PORETURN_CREATE':
				if ($object->fk_order_supplier > 0) {
					dol_syslog("Trigger '" . $this->name . "' for action '$action' launched by " . __FILE__ . ". id=" . $object->id);
					
					// Add link from POReturn to Supplier Order
					$result = $object->add_object_linked('order_supplier', $object->fk_order_supplier);
					if ($result < 0) {
						$this->error = $object->error;
						$this->errors = $object->errors;
						return -1;
					}
				}
				break;

			// POReturn modification - update link if supplier order changed
			case 'PORETURN_MODIFY':
				if ($object->fk_order_supplier > 0) {
					dol_syslog("Trigger '" . $this->name . "' for action '$action' launched by " . __FILE__ . ". id=" . $object->id);
					
					// Update link
					$object->fetchObjectLinked();
					if (empty($object->linkedObjectsIds['order_supplier']) || 
						!in_array($object->fk_order_supplier, $object->linkedObjectsIds['order_supplier'])) {
						// Add new link
						$result = $object->add_object_linked('order_supplier', $object->fk_order_supplier);
						if ($result < 0) {
							$this->error = $object->error;
							$this->errors = $object->errors;
							return -1;
						}
					}
				}
				break;

			default:
				dol_syslog("Trigger '" . $this->name . "' for action '$action' launched by " . __FILE__ . ". id=" . $object->id);
				break;
		}

		return 0;
	}
}
