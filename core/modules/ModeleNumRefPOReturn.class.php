<?php
/* Copyright (C) 2025 Kim Wittkowski <kim@wittkowski-it.de> */

/**
 * \file       core/modules/ModeleNumRefPOReturn.class.php
 * \ingroup    poreturn
 * \brief      Parent class for POReturn numbering modules
 */

/**
 * Parent class for POReturn numbering modules
 */
abstract class ModeleNumRefPOReturn
{
    /**
     * @var string Error code (or message)
     */
    public $error = '';

    /**
     * Return next free value
     *
     * @param   POReturn   $object     Object we need next value for
     * @return  string                 Value if OK, '' if KO
     */
    abstract public function getNextValue($object);

    /**
     * Return description of numbering module
     *
     * @return     string      Text with description
     */
    abstract public function info();

    /**
     * Return an example of numbering
     *
     * @return     string      Example
     */
    abstract public function getExample();
}
