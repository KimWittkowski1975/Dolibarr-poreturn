<?php
/* Copyright (C) 2025 Kim Wittkowski
 *
 * This program is free softwa        // Debug logging
        dol_syslog("PoreturnHooks::getElementProperties called", LOG_DEBUG);
        dol_syslog("PoreturnHooks::parameters: " . json_encode($parameters), LOG_DEBUG);
        
        // The context is set via initHooks, not in parameters
        // Parameters contains: elementType and elementProperties
        
        if (isset($parameters['elementType'])) {
            $elementType = $parameters['elementType'];
            dol_syslog("PoreturnHooks::elementType = '" . $elementType . "'", LOG_DEBUG);
            
            // Define properties for poreturn element
            if ($elementType == 'poreturn') {
                dol_syslog("PoreturnHooks::setting properties for poreturn", LOG_DEBUG);distribute it and/or modify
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
 * Class PoreturnHooks
 */
class PoreturnHooks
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

        // Simple debug - write to a file to prove the hook is called
        file_put_contents('/tmp/poreturn_hook_debug.txt', date('Y-m-d H:i:s') . " - Hook called with elementType: " . (isset($parameters['elementType']) ? $parameters['elementType'] : 'undefined') . "\n", FILE_APPEND);

        // Debug logging
        dol_syslog("ActionsPoReturn::getElementProperties called", LOG_DEBUG);
        dol_syslog("ActionsPoReturn::parameters: " . json_encode($parameters), LOG_DEBUG);
        
        // The context is set via initHooks, not in parameters
        // Parameters contains: elementType and elementProperties
        
        if (isset($parameters['elementType'])) {
            $elementType = $parameters['elementType'];
            dol_syslog("PoreturnHooks::elementType = '" . $elementType . "'", LOG_DEBUG);
            
            // Define properties for poreturn element
            if ($elementType == 'poreturn') {
                file_put_contents('/tmp/poreturn_hook_debug.txt', date('Y-m-d H:i:s') . " - Setting properties for poreturn\n", FILE_APPEND);
                dol_syslog("PoreturnHooks::setting properties for poreturn", LOG_DEBUG);
                
                // We must completely override the element properties
                $hookmanager->resArray = array(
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
                file_put_contents('/tmp/poreturn_hook_debug.txt', date('Y-m-d H:i:s') . " - resArray set, returning 1\n", FILE_APPEND);
                dol_syslog("PoreturnHooks::resArray set, returning 1", LOG_DEBUG);
                return 1; // Completely replace standard processing
            } else {
                file_put_contents('/tmp/poreturn_hook_debug.txt', date('Y-m-d H:i:s') . " - elementType '$elementType' does not match 'poreturn'\n", FILE_APPEND);
                dol_syslog("PoreturnHooks::elementType does not match 'poreturn'", LOG_DEBUG);
            }
        } else {
            file_put_contents('/tmp/poreturn_hook_debug.txt', date('Y-m-d H:i:s') . " - elementType parameter not set\n", FILE_APPEND);
            dol_syslog("PoreturnHooks::elementType parameter not set", LOG_DEBUG);
        }

        file_put_contents('/tmp/poreturn_hook_debug.txt', date('Y-m-d H:i:s') . " - returning 0\n", FILE_APPEND);
        dol_syslog("PoreturnHooks::returning 0", LOG_DEBUG);
        return 0;
    }
}
