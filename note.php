<?php
/* Copyright (C) 2025 Kim Wittkowski <kim@wittkowski-it.de> */

/**
 * \file    poreturn/note.php
 * \ingroup poreturn
 * \brief   Notes page for POReturn
 */

require '../../main.inc.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/functions2.lib.php';
dol_include_once('/poreturn/class/poreturn.class.php');
dol_include_once('/poreturn/lib/poreturn.lib.php');

// Load translation files required by the page
$langs->loadLangs(array("poreturn@poreturn", "companies"));

// Get parameters
$id = GETPOSTINT('id');
$ref = GETPOST('ref', 'alpha');
$action = GETPOST('action', 'aZ09');

// Security check
if ($user->socid) {
    $socid = $user->socid;
}

// Initialize technical objects
$object = new POReturn($db);
$hookmanager->initHooks(array($object->element.'note', 'globalcard'));

// Load object
$object->fetch($id, $ref);
if ($id > 0 || !empty($ref)) {
    $upload_dir = $conf->poreturn->multidir_output[!empty($object->entity) ? $object->entity : $conf->entity].'/'.$object->id;
}

$isdraft = ((!empty($object->status) && $object->status == $object::STATUS_DRAFT) ? 1 : 0);
restrictedArea($user, $object->element, $object->id, $object->table_element, '', 'fk_soc', 'rowid', $isdraft);

$permissionnote = $user->hasRight('poreturn', 'write');
$permissiontoadd = $user->hasRight('poreturn', 'write');

/*
 * Actions
 */

$parameters = array('id'=>$id);
$reshook = $hookmanager->executeHooks('doActions', $parameters, $object, $action);
if ($reshook < 0) {
    setEventMessages($hookmanager->error, $hookmanager->errors, 'errors');
}
if (empty($reshook)) {
    include DOL_DOCUMENT_ROOT.'/core/actions_setnotes.inc.php'; // Must be 'include', not 'include_once'
}

/*
 * View
 */

$form = new Form($db);

$title = $object->ref." - ".$langs->trans('Notes');
$help_url = '';
llxHeader('', $title, $help_url, '', 0, 0, '', '', '', 'mod-poreturn page-note');

if ($object->id > 0) {
    // Debug: Schaue ob Object korrekt geladen wurde
    if (empty($object->id)) {
        print "ERROR: Object not found with ID ".$id;
        exit;
    }
    
    // Try to fetch thirdparty - könnte das Problem sein
    if (method_exists($object, 'fetch_thirdparty')) {
        $object->fetch_thirdparty();
    }
    
    $head = poreturnPrepareHead($object);

    print dol_get_fiche_head($head, 'note', $langs->trans('POReturn'), -1, $object->picto);

    // Object card
    $linkback = '<a href="'.dol_buildpath('/poreturn/list.php', 1).'?restore_lastsearch_values=1'.(!empty($socid) ? '&socid='.$socid : '').'">'.$langs->trans('BackToList').'</a>';

    $morehtmlref = '<div class="refidno">';
    // Ref
    $morehtmlref .= $form->editfieldkey('Ref', 'ref', $object->ref, $object, 0, 'string', '', 0, 1);
    $morehtmlref .= $form->editfieldval('Ref', 'ref', $object->ref, $object, 0, 'string', '', null, null, '', 1);
    // Thirdparty
    if (is_object($object->thirdparty)) {
        $morehtmlref .= '<br>'.$object->thirdparty->getNomUrl(1, 'supplier');
    }
    $morehtmlref .= '</div>';

    dol_banner_tab($object, 'ref', $linkback, 1, 'ref', 'ref', $morehtmlref);

    print '<div class="fichecenter">';
    print '<div class="underbanner clearboth"></div>';

    $cssclass = "titlefield";
    include DOL_DOCUMENT_ROOT.'/core/tpl/notes.tpl.php';

    print '</div>';

    print dol_get_fiche_end();
}

// End of page
llxFooter();
$db->close();
