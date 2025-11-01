<?php
/* Copyright (C) 2025 Kim Wittkowski */

/**
 *	\file       htdocs/custom/poreturn/core/modules/poreturn/modules_poreturn.php
 *	\ingroup    poreturn
 *	\brief      File that contains parent class for POReturn numbering models
 */

/**
 *	Parent class of POReturn numbering templates
 */
abstract class ModeleNumRefPOReturn
{
	/**
	 * @var string Error code (or message)
	 */
	public $error = '';

	/**
	 * @var string Prefix
	 */
	public $prefix = 'POR';

	/**
	 *  Return if a module can be used or not
	 *
	 *  @return		boolean     true if module can be used
	 */
	public function isEnabled()
	{
		return true;
	}

	/**
	 *  Returns the description of the numbering model
	 *
	 *  @param	Translate	$langs      Lang object to use for output
	 *  @return string      			Descriptive text
	 */
	abstract public function info($langs);

	/**
	 *  Returns an example of the numbering
	 *
	 *  @return     string      Example
	 */
	abstract public function getExample();

	/**
	 *  Checks if the numbers already in the database do not
	 *  cause conflicts that would prevent this numbering working.
	 *
	 *  @param	CommonObject	$object		Object we need a new number for
	 *  @return boolean     			false if conflict, true if ok
	 */
	abstract public function canBeActivated($object);

	/**
	 *  Returns next assigned value
	 *
	 *  @param	CommonObject	$object		Object we need a new number for
	 *  @return string      			Value if OK, 0 if KO
	 */
	abstract public function getNextValue($object);
}


require_once DOL_DOCUMENT_ROOT.'/core/class/commondocgenerator.class.php';

/**
 * Base class for purchase return order documents generators
 */
abstract class ModelePDFPoreturn extends CommonDocGenerator
{
	/**
	 * @var string Error code (or message)
	 */
	public $error = '';

	/**
	 * @var array of error strings
	 */
	public $errors = array();


	/**
	 * Return list of active generation modules
	 *
	 * @param DoliDB $db Database handler
	 * @param integer $maxfilenamelength Max length of value to show
	 * @return array List of templates
	 */
	public static function liste_modeles($db, $maxfilenamelength = 0)
	{
		$type = 'poreturn';
		$list = array();

		include_once DOL_DOCUMENT_ROOT.'/core/lib/functions2.lib.php';
		$list = getListOfModels($db, $type, $maxfilenamelength);
		return $list;
	}
}
