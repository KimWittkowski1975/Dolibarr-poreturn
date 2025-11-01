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
                    'dir_output' => '/var/lib/dolibarr/documents/poreturn',
                    'dir_temp' => '/var/lib/dolibarr/documents/poreturn/temp',
                    'parent_element' => '',
                );
                return 1; // Completely replace standard processing
            }
        }

        return 0;
    }
}
