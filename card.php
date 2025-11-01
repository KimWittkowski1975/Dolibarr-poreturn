<?php
/* Copyright (C) 2025 Kim Wittkowski <kim@wittkowski-it.de> */

/**
 * \file    card.php
 * \ingroup poreturn
 * \brief   POReturn card page
 */

// Load Dolibarr environment
$res = 0;
// Try main.inc.php into web root known defined into CONTEXT_DOCUMENT_ROOT (not always defined)
if (!$res && !empty($_SERVER["CONTEXT_DOCUMENT_ROOT"])) {
    $res = @include $_SERVER["CONTEXT_DOCUMENT_ROOT"]."/main.inc.php";
}
// Try main.inc.php into web root detected using web root calculated from SCRIPT_FILENAME
$tmp = empty($_SERVER['SCRIPT_FILENAME']) ? '' : $_SERVER['SCRIPT_FILENAME']; $tmp2 = realpath(__FILE__); $i = strlen($tmp) - 1; $j = strlen($tmp2) - 1;
while ($i > 0 && $j > 0 && isset($tmp[$i]) && isset($tmp2[$j]) && $tmp[$i] == $tmp2[$j]) {
    $i--; $j--;
}
if (!$res && $i > 0 && file_exists(substr($tmp, 0, ($i + 1))."/main.inc.php")) {
    $res = @include substr($tmp, 0, ($i + 1))."/main.inc.php";
}
if (!$res && $i > 0 && file_exists(dirname(substr($tmp, 0, ($i + 1)))."/main.inc.php")) {
    $res = @include dirname(substr($tmp, 0, ($i + 1)))."/main.inc.php";
}
// Try main.inc.php using relative path
if (!$res && file_exists("../main.inc.php")) {
    $res = @include "../main.inc.php";
}
if (!$res && file_exists("../../main.inc.php")) {
    $res = @include "../../main.inc.php";
}
if (!$res && file_exists("../../../main.inc.php")) {
    $res = @include "../../../main.inc.php";
}
if (!$res) {
    die("Include of main fails");
}

require_once DOL_DOCUMENT_ROOT.'/core/class/html.formcompany.class.php';
require_once DOL_DOCUMENT_ROOT.'/core/class/html.formfile.class.php';
require_once DOL_DOCUMENT_ROOT.'/core/class/html.formprojet.class.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/company.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/images.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/files.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/functions.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/class/html.formorder.class.php';
require_once DOL_DOCUMENT_ROOT.'/fourn/class/fournisseur.commande.class.php';
require_once DOL_DOCUMENT_ROOT.'/fourn/class/fournisseur.commande.dispatch.class.php';
require_once DOL_DOCUMENT_ROOT.'/product/class/product.class.php';

require_once DOL_DOCUMENT_ROOT.'/custom/poreturn/class/poreturn.class.php';
require_once DOL_DOCUMENT_ROOT.'/custom/poreturn/lib/poreturn.lib.php';

// Load translation files required by the page
$langs->loadLangs(array("poreturn@poreturn", "other"));

// Get parameters
$id = GETPOST('id', 'int');
$ref = GETPOST('ref', 'alpha');
$action = GETPOST('action', 'aZ09');
$confirm = GETPOST('confirm', 'alpha');
$cancel = GETPOST('cancel', 'aZ09');
$contextpage = GETPOST('contextpage', 'aZ') ? GETPOST('contextpage', 'aZ') : 'poreturncard'; // To manage different context of search
$backtopage = GETPOST('backtopage', 'alpha');
$backtopageforcancel = GETPOST('backtopageforcancel', 'alpha');
$lineid = GETPOST('lineid', 'int');

// Purchase Order parameters
$fk_order_supplier = GETPOST('fk_order_supplier', 'int');
$po_ref = GETPOST('po_ref', 'alpha');

// Initialize technical objects
$object = new POReturn($db);
$extrafields = new ExtraFields($db);
$diroutputmassaction = $conf->poreturn->dir_output.'/temp/massgeneration/'.$user->id;
$hookmanager->initHooks(array('poreturncard', 'globalcard')); // Note that conf->hooks_modules contains array

// Fetch extrafields
$extrafields->fetch_name_optionals_label($object->table_element);

// Initialize array of search criterias
$search_array_options = $extrafields->getOptionalsFromPost($object->table_element, '', 'search_');

// Initialize technical object to manage hooks of page
$hookmanager->initHooks(array('poreturncard', 'globalcard'));

// Load object
include DOL_DOCUMENT_ROOT.'/core/actions_fetchobject.inc.php'; // Must be include, not include_once.

// Check permissions
$permissiontoread = $user->hasRight('poreturn', 'read');
$permissiontoadd = $user->hasRight('poreturn', 'write'); // Used by the include of actions_addupdatedelete.inc.php and actions_lineupdown.inc.php
$permissiontodelete = $user->hasRight('poreturn', 'delete') || ($permissiontoadd && isset($object->status) && $object->status == $object::STATUS_DRAFT);
$permissionnote = $user->hasRight('poreturn', 'write'); // Used by the include of actions_setnotes.inc.php
$permissiondellink = $user->hasRight('poreturn', 'write'); // Used by the include of actions_dellink.inc.php
$upload_dir = $conf->poreturn->multidir_output[isset($object->entity) ? $object->entity : 1];

// Security check - Protection if external user
//if ($user->socid > 0) accessforbidden();
//if ($user->socid > 0) $socid = $user->socid;
$isdraft = (isset($object->status) && ($object->status == $object::STATUS_DRAFT) ? 1 : 0);
restrictedArea($user, 'poreturn', $object->id, $object->table_element, '', 'fk_soc', 'rowid', $isdraft);

if (!isModEnabled("poreturn")) {
    accessforbidden();
}
if (!$permissiontoread) {
    accessforbidden();
}


/*
 * Actions
 */

$parameters = array();
$reshook = $hookmanager->executeHooks('doActions', $parameters, $object, $action); // Note that $action and $object may have been modified by some hooks
if ($reshook < 0) {
    setEventMessages($hookmanager->error, $hookmanager->errors, 'errors');
}

if (empty($reshook)) {
    $error = 0;

    $backurlforlist = dol_buildpath('/poreturn/list.php', 1);

    if (empty($backtopage) || ($cancel && empty($backurlforlist))) {
        if (empty($backtopage) || ($cancel && strpos($backtopage, '__ID__'))) {
            if (empty($id) && (($action != 'add' && $action != 'create') || $cancel)) {
                $backtopage = $backurlforlist;
            } else {
                $backtopage = dol_buildpath('/poreturn/card.php', 1).'?id='.((!empty($id) && $id > 0) ? $id : '__ID__');
            }
        }
    }

    $triggermodname = 'PORETURN_MODIFY'; // Name of trigger action code to execute when we modify record

    // Actions cancel, add, update, update_extras, confirm_validate, confirm_delete, confirm_deleteline, confirm_clone, confirm_close, confirm_setdraft, confirm_reopen
    include DOL_DOCUMENT_ROOT.'/core/actions_addupdatedelete.inc.php';

    // Actions when linking object to another
    include DOL_DOCUMENT_ROOT.'/core/actions_dellink.inc.php';

    // Actions when printing a doc from card
    include DOL_DOCUMENT_ROOT.'/core/actions_printing.inc.php';

    // Action to move up and down lines of object
    //include DOL_DOCUMENT_ROOT.'/core/actions_lineupdown.inc.php';

    // Action to build doc
    include DOL_DOCUMENT_ROOT.'/core/actions_builddoc.inc.php';

    if ($action == 'set_thirdparty' && $permissiontoadd) {
        $object->setValueFrom('fk_soc', GETPOST('fk_soc', 'int'), '', null, 'date', '', $user, $triggermodname);
    }
    if ($action == 'classin' && $permissiontoadd) {
        $object->setProject(GETPOST('projectid', 'int'));
    }

    // Actions to send emails
    $triggersendname = 'PORETURN_SENTBYMAIL';
    $autocopy = 'MAIN_MAIL_AUTOCOPY_PORETURN_TO';
    $trackid = 'poreturn'.$object->id;
    include DOL_DOCUMENT_ROOT.'/core/actions_sendmails.inc.php';

    // Action to add line from PO  
    if ($action == 'addline_from_po' && $permissiontoadd) {
        $selected_lines = GETPOST('selected_po_lines', 'array');
        
        // Debug output
        dol_syslog("POReturn addline_from_po: selected_lines = ".print_r($selected_lines, true), LOG_DEBUG);
        
        if (!empty($selected_lines) && $object->fk_order_supplier > 0) {
            $result = 1;
            $lines_added = 0;
            foreach ($selected_lines as $line_id) {
                $qty_to_return = GETPOST('qty_'.$line_id, 'int');
                // Use return_reason from main object if available, otherwise empty
                $return_reason = !empty($object->return_reason) ? $object->return_reason : '';
                
                if ($qty_to_return > 0) {
                    // Debug output
                    dol_syslog("POReturn: Processing line $line_id with qty $qty_to_return, reason: $return_reason", LOG_DEBUG);
                    
                    // Get purchase order line details
                    $sql = "SELECT d.rowid, d.fk_product, d.ref as product_ref, d.label as product_label,";
                    $sql .= " d.description as product_desc, d.qty, d.subprice, d.total_ht,";
                    $sql .= " p.ref as product_ref_real, p.label as product_label_real";
                    $sql .= " FROM ".MAIN_DB_PREFIX."commande_fournisseurdet as d";
                    $sql .= " LEFT JOIN ".MAIN_DB_PREFIX."product as p ON d.fk_product = p.rowid";
                    $sql .= " WHERE d.rowid = ".(int) $line_id;
                    
                    $resql = $db->query($sql);
                    if ($resql) {
                        $obj = $db->fetch_object($resql);
                        if ($obj) {
                            $add_result = $object->addLine(
                                $line_id,
                                $obj->fk_product,
                                $obj->product_ref_real ?: $obj->product_ref,
                                $obj->product_label_real ?: $obj->product_label,
                                $obj->product_desc,
                                $obj->qty,
                                $qty_to_return,
                                $obj->subprice,
                                $return_reason
                            );
                            
                            if ($add_result < 0) {
                                setEventMessages($object->error, $object->errors, 'errors');
                                $result = -1;
                                break;
                            } else {
                                $lines_added++;
                            }
                        }
                        $db->free($resql);
                    }
                }
            }
            
            if ($result > 0 && $lines_added > 0) {
                setEventMessages($langs->trans("LinesAddedSuccessfully"), null, 'mesgs');
                header('Location: '.$_SERVER["PHP_SELF"].'?id='.$object->id);
                exit;
            } elseif ($result < 0) {
                setEventMessages("Error adding lines: ".$object->error, $object->errors, 'errors');
            } elseif ($lines_added == 0) {
                setEventMessages("No lines with quantity > 0 were selected", null, 'warnings');
            }
        } else {
            if (empty($selected_lines)) {
                setEventMessages("No lines selected", null, 'warnings');
            } else {
                setEventMessages("No purchase order linked", null, 'warnings');
            }
        }
    }

    // Validate
    if ($action == 'confirm_validate' && $confirm == 'yes' && $permissiontoadd) {
        $result = $object->validate($user);
        if ($result >= 0) {
            // Define output language
            if (empty($conf->global->MAIN_DISABLE_PDF_AUTOUPDATE)) {
                $outputlangs = $langs;
                $newlang = '';
                if (getDolGlobalInt('MAIN_MULTILANGS') && empty($newlang) && GETPOST('lang_id', 'aZ09')) {
                    $newlang = GETPOST('lang_id', 'aZ09');
                }
                if (getDolGlobalInt('MAIN_MULTILANGS') && empty($newlang)) {
                    $newlang = $object->thirdparty->default_lang;
                }
                if (!empty($newlang)) {
                    $outputlangs = new Translate("", $conf);
                    $outputlangs->setDefaultLang($newlang);
                }
                $model = $object->model_pdf;
                $ret = $object->fetch($id); // Reload to get new records

                $result = $object->generateDocument($model, $outputlangs, $hidedetails, $hidedesc, $hideref);
                if ($result < 0) {
                    setEventMessages($object->error, $object->errors, 'errors');
                }
            }
        } else {
            setEventMessages($object->error, $object->errors, 'errors');
        }
    }

    // Close
    if ($action == 'confirm_close' && $confirm == 'yes' && $permissiontoadd) {
        $result = $object->setStatus($object::STATUS_PROCESSED, 0, '', 'PORETURN_CLOSE');
        if ($result >= 0) {
            setEventMessages($langs->trans("POReturnClosed"), null, 'mesgs');
        } else {
            setEventMessages($object->error, $object->errors, 'errors');
        }
    }

    // Set draft
    if ($action == 'confirm_setdraft' && $confirm == 'yes' && $permissiontoadd) {
        $result = $object->setDraft($user);
        if ($result >= 0) {
            // Define output language
            if (empty($conf->global->MAIN_DISABLE_PDF_AUTOUPDATE)) {
                $outputlangs = $langs;
                $newlang = '';
                if (getDolGlobalInt('MAIN_MULTILANGS') && empty($newlang) && GETPOST('lang_id', 'aZ09')) {
                    $newlang = GETPOST('lang_id', 'aZ09');
                }
                if (getDolGlobalInt('MAIN_MULTILANGS') && empty($newlang)) {
                    $newlang = $object->thirdparty->default_lang;
                }
                if (!empty($newlang)) {
                    $outputlangs = new Translate("", $conf);
                    $outputlangs->setDefaultLang($newlang);
                }

                $model = $object->model_pdf;
                $ret = $object->fetch($id);

                $result = $object->generateDocument($model, $outputlangs, $hidedetails, $hidedesc, $hideref);
                if ($result < 0) {
                    setEventMessages($object->error, $object->errors, 'errors');
                }
            }
        } else {
            setEventMessages($object->error, $object->errors, 'errors');
        }
    }

    // Generate PDF Document
    if ($action == 'builddoc' && $permissiontoread) {
        // Define output language
        $outputlangs = $langs;
        $newlang = '';
        if (getDolGlobalInt('MAIN_MULTILANGS') && empty($newlang) && GETPOST('lang_id', 'aZ09')) {
            $newlang = GETPOST('lang_id', 'aZ09');
        }
        if (getDolGlobalInt('MAIN_MULTILANGS') && empty($newlang)) {
            $newlang = $object->thirdparty->default_lang;
        }
        if (!empty($newlang)) {
            $outputlangs = new Translate("", $conf);
            $outputlangs->setDefaultLang($newlang);
        }

        $model = $object->model_pdf;
        $ret = $object->fetch($id); // Reload to get fresh data

        $result = $object->generateDocument($model, $outputlangs, $hidedetails, $hidedesc, $hideref);
        if ($result < 0) {
            setEventMessages($object->error, $object->errors, 'errors');
        } else {
            setEventMessages($langs->trans("FileGenerated"), null, 'mesgs');
            // Redirect to remove the action from URL
            header('Location: '.$_SERVER["PHP_SELF"].'?id='.$object->id.'#builddoc');
            exit;
        }
    }
}


/*
 * View
 */

$form = new Form($db);
$formfile = new FormFile($db);
$formproject = new FormProjets($db);
$formcompany = new FormCompany($db);

$title = $langs->trans("POReturn");
$help_url = '';
llxHeader('', $title, $help_url);

// Example : Adding jquery code
// print '<script type="text/javascript">
// jQuery(document).ready(function() {
// 	function init_myfunc()
// 	{
// 		jQuery("#myid").removeAttr(\'disabled\');
// 		jQuery("#myid").attr(\'disabled\',\'disabled\');
// 	}
// 	init_myfunc();
// 	jQuery("#mybutton").click(function() {
// 		init_myfunc();
// 	});
// });
// </script>';


// Part to create
if ($action == 'create') {
    if (empty($permissiontoadd)) {
        accessforbidden($langs->trans('NotEnoughPermissions'), 0, 1);
        exit;
    }

    print load_fiche_titre($langs->trans("NewPOReturn"), '', 'object_'.$object->picto);

    print '<form method="POST" action="'.$_SERVER["PHP_SELF"].'">';
    print '<input type="hidden" name="token" value="'.newToken().'">';
    print '<input type="hidden" name="action" value="add">';
    if ($backtopage) {
        print '<input type="hidden" name="backtopage" value="'.$backtopage.'">';
    }
    if ($backtopageforcancel) {
        print '<input type="hidden" name="backtopageforcancel" value="'.$backtopageforcancel.'">';
    }
    if ($fk_order_supplier) {
        print '<input type="hidden" name="fk_order_supplier" value="'.$fk_order_supplier.'">';
    }
    if ($po_ref) {
        print '<input type="hidden" name="po_ref" value="'.$po_ref.'">';
    }

    print dol_get_fiche_head(array(), '');

    // Set some default values for PO link
    if ($fk_order_supplier && !GETPOSTISSET('fk_order_supplier')) {
        $_POST['fk_order_supplier'] = $fk_order_supplier;
    }
    
    // Load PO data if provided
    if ($fk_order_supplier) {
        require_once DOL_DOCUMENT_ROOT.'/fourn/class/fournisseur.commande.class.php';
        $po = new CommandeFournisseur($db);
        if ($po->fetch($fk_order_supplier) > 0) {
            if (!GETPOSTISSET('fk_soc')) {
                $_POST['fk_soc'] = $po->socid;
            }
        }
    }

    print '<table class="border centpercent tableforfieldcreate">'."\n";

    // Common attributes
    include DOL_DOCUMENT_ROOT.'/core/tpl/commonfields_add.tpl.php';

    // Other attributes
    include DOL_DOCUMENT_ROOT.'/core/tpl/extrafields_add.tpl.php';

    print "</table>\n";

    print dol_get_fiche_end();

    print $form->buttonsSaveCancel("Create");

    print "</form>";

    //dol_set_focus('input[name="ref"]');	// Set focus to ref field
}

// Part to edit record
if (($id || $ref) && $action == 'edit') {
    print load_fiche_titre($langs->trans("POReturn"), '', 'object_'.$object->picto);

    print '<form method="POST" action="'.$_SERVER["PHP_SELF"].'">';
    print '<input type="hidden" name="token" value="'.newToken().'">';
    print '<input type="hidden" name="action" value="update">';
    print '<input type="hidden" name="id" value="'.$object->id.'">';
    if ($backtopage) {
        print '<input type="hidden" name="backtopage" value="'.$backtopage.'">';
    }
    if ($backtopageforcancel) {
        print '<input type="hidden" name="backtopageforcancel" value="'.$backtopageforcancel.'">';
    }

    print dol_get_fiche_head();

    print '<table class="border centpercent tableforfieldedit">'."\n";

    // Common attributes
    include DOL_DOCUMENT_ROOT.'/core/tpl/commonfields_edit.tpl.php';

    // Other attributes
    include DOL_DOCUMENT_ROOT.'/core/tpl/extrafields_edit.tpl.php';

    print "</table>";

    print dol_get_fiche_end();

    print $form->buttonsSaveCancel();

    print "</form>";
}

// Part to show record
if ($object->id > 0 && (empty($action) || ($action != 'edit' && $action != 'create'))) {
    $res = $object->fetch_optionals();

    $head = poreturnPrepareHead($object);
    print dol_get_fiche_head($head, 'card', $langs->trans("POReturn"), -1, $object->picto);

    $formconfirm = '';

    // Confirmation to delete
    if ($action == 'delete') {
        $formconfirm = $form->formconfirm($_SERVER["PHP_SELF"].'?id='.$object->id, $langs->trans('DeletePOReturn'), $langs->trans('ConfirmDeleteObject'), 'confirm_delete', '', 0, 1);
    }
    // Confirmation to delete line
    if ($action == 'deleteline') {
        $formconfirm = $form->formconfirm($_SERVER["PHP_SELF"].'?id='.$object->id.'&lineid='.$lineid, $langs->trans('DeleteLine'), $langs->trans('ConfirmDeleteLine'), 'confirm_deleteline', '', 0, 1);
    }

    // Clone confirmation
    if ($action == 'clone') {
        // Create an array for form
        $formquestion = array();
        $formconfirm = $form->formconfirm($_SERVER["PHP_SELF"].'?id='.$object->id, $langs->trans('ToCLone'), $langs->trans('ConfirmCloneAsk', $object->ref), 'confirm_clone', $formquestion, 'yes', 1);
    }

    // Confirmation of action xxxx (You can use it for xxx = 'close', xxx = 'reopen', ...)
    if ($action == 'validate') {
        $formquestion = array();
        $formconfirm = $form->formconfirm($_SERVER["PHP_SELF"].'?id='.$object->id, $langs->trans('ValidatePOReturn'), $langs->trans('ConfirmValidatePOReturn'), 'confirm_validate', $formquestion, 0, 1, 220);
    }
    if ($action == 'close') {
        $formquestion = array();
        $formconfirm = $form->formconfirm($_SERVER["PHP_SELF"].'?id='.$object->id, $langs->trans('ClosePOReturn'), $langs->trans('ConfirmClosePOReturn'), 'confirm_close', $formquestion, 0, 1, 220);
    }
    if ($action == 'setdraft') {
        $formquestion = array();
        $formconfirm = $form->formconfirm($_SERVER["PHP_SELF"].'?id='.$object->id, $langs->trans('SetToDraft'), $langs->trans('ConfirmSetToDraft'), 'confirm_setdraft', $formquestion, 0, 1, 220);
    }

    // Call Hook formConfirm
    $parameters = array('formConfirm' => $formconfirm, 'lineid' => $lineid);
    $reshook = $hookmanager->executeHooks('formConfirm', $parameters, $object, $action); // Note that $action and $object may have been modified by hook
    if (empty($reshook)) {
        $formconfirm .= $hookmanager->resPrint;
    } elseif ($reshook > 0) {
        $formconfirm = $hookmanager->resPrint;
    }

    // Print form confirm
    print $formconfirm;


    // Object card
    // ------------------------------------------------------------
    $linkback = '<a href="'.dol_buildpath('/poreturn/list.php', 1).'?restore_lastsearch_values=1'.(!empty($socid) ? '&socid='.$socid : '').'">'.$langs->trans("BackToList").'</a>';

    $morehtmlref = '<div class="refidno">';
    /*
     // Ref customer
     $morehtmlref.=$form->editfieldkey("RefCustomer", 'ref_client', $object->ref_client, $object, 0, 'string', '', 0, 1);
     $morehtmlref.=$form->editfieldval("RefCustomer", 'ref_client', $object->ref_client, $object, 0, 'string', '', null, null, '', 1);
     // Thirdparty
     $morehtmlref.='<br>'.$langs->trans('ThirdParty') . ' : ' . (is_object($object->thirdparty) ? $object->thirdparty->getNomUrl(1) : '');
     // Project
     if (isModEnabled('project')) {
     $langs->load("projects");
     $morehtmlref.='<br>'.$langs->trans('Project') . ' ';
     if ($permissiontoadd)
     {
     if ($action != 'classify')
     //$morehtmlref.='<a class="editfielda" href="' . $_SERVER['PHP_SELF'] . '?action=classify&token='.newToken().'&id=' . $object->id . '">' . img_edit($langs->transnoentitiesnoconv('SetProject')) . '</a> : ';
     $morehtmlref.=' : ';
     if ($action == 'classify') {
     //$morehtmlref.=$form->form_project($_SERVER['PHP_SELF'] . '?id=' . $object->id, $object->socid, $object->fk_project, 'projectid', 0, 0, 1, 1);
     $morehtmlref.='<form method="post" action="'.$_SERVER['PHP_SELF'].'?id='.$object->id.'">';
     $morehtmlref.='<input type="hidden" name="action" value="classin">';
     $morehtmlref.='<input type="hidden" name="token" value="'.newToken().'">';
     $morehtmlref.=$formproject->select_projects($object->socid, $object->fk_project, 'projectid', $maxlength, 0, 1, 0, 1, 0, 0, '', 1);
     $morehtmlref.='<input type="submit" class="button valignmiddle" value="'.$langs->trans("Modify").'">';
     $morehtmlref.='</form>';
     } else {
     $morehtmlref.=$form->form_project($_SERVER['PHP_SELF'] . '?id=' . $object->id, $object->socid, $object->fk_project, 'none', 0, 0, 0, 1);
     }
     } else {
     if (! empty($object->fk_project)) {
     $proj = new Project($db);
     $proj->fetch($object->fk_project);
     $morehtmlref .= ': '.$proj->getNomUrl();
     } else {
     $morehtmlref .= '';
     }
     }
     }
     */
    $morehtmlref .= '</div>';


    dol_banner_tab($object, 'ref', $linkback, 1, 'ref', 'ref', $morehtmlref);


    print '<div class="fichecenter">';
    print '<div class="fichehalfleft">';
    print '<div class="underbanner clearboth"></div>';
    print '<table class="border centpercent tableforfield">'."\n";

    // Erstelldatum und Benutzer
    print '<tr><td class="titlefield">'.$langs->trans("CreatedBy").'</td><td>';
    if ($object->fk_user_create > 0) {
        $userCreate = new User($db);
        $userCreate->fetch($object->fk_user_create);
        print $userCreate->getNomUrl(1);
    }
    print '</td></tr>';

    print '<tr><td>'.$langs->trans("DateCreation").'</td><td>';
    print dol_print_date($object->date_creation, 'dayhour', 'tzuser');
    print '</td></tr>';

    if ($object->fk_user_modify > 0) {
        print '<tr><td>'.$langs->trans("ModifiedBy").'</td><td>';
        $userModify = new User($db);
        $userModify->fetch($object->fk_user_modify);
        print $userModify->getNomUrl(1);
        print '</td></tr>';

        if ($object->date_modification) {
            print '<tr><td>'.$langs->trans("DateModification").'</td><td>';
            print dol_print_date($object->date_modification, 'dayhour', 'tzuser');
            print '</td></tr>';
        }
    }

    // Common attributes
    //$keyforbreak='fieldkeytoswitchonsecondcolumn';	// We change column just before this field
    //unset($object->fields['fk_project']);				// Hide field already shown in banner
    //unset($object->fields['fk_soc']);					// Hide field already shown in banner
    unset($object->fields['return_reason']);  // Hide return_reason, it's only needed at creation
    unset($object->fields['return_type']);    // Hide return_type, it's only needed at creation
    include DOL_DOCUMENT_ROOT.'/core/tpl/commonfields_view.tpl.php';

    // Other attributes. Fields from hook formObjectOptions and Extrafields.
    include DOL_DOCUMENT_ROOT.'/core/tpl/extrafields_view.tpl.php';

    print '</table>';
    print '</div>';
    print '</div>';

    print '<div class="clearboth"></div>';

    print dol_get_fiche_end();

    /*
     * Product Selection from Purchase Order
     */
    if ($object->status == $object::STATUS_DRAFT && $permissiontoadd && $object->fk_order_supplier > 0) {
        print '<div class="fichecenter">';
        print '<div class="fichehalfleft">';
        print '<div class="ficheaddleft">';
        
        print load_fiche_titre($langs->trans("SelectProductsToReturn"), '', '');
        
        // Get purchase order lines
        $po_lines = $object->getPurchaseOrderLines();
        
        if (!empty($po_lines)) {
            print '<form method="POST" action="'.$_SERVER["PHP_SELF"].'?id='.$object->id.'">';
            print '<input type="hidden" name="token" value="'.newToken().'">';
            print '<input type="hidden" name="action" value="addline_from_po">';
            
            print '<div class="div-table-responsive-no-min">';
            print '<table class="noborder centpercent">';
            print '<tr class="liste_titre">';
            print '<th>'.$langs->trans("Product").'</th>';
            print '<th class="center">'.$langs->trans("OrderedQty").'</th>';
            print '<th class="center">'.$langs->trans("QtyToReturn").'</th>';
            print '<th class="center">'.$langs->trans("Select").'</th>';
            print '</tr>';
            
            foreach ($po_lines as $line) {
                print '<tr class="oddeven">';
                
                // Product
                print '<td>';
                if (!empty($line['product_ref'])) {
                    print '<strong>'.$line['product_ref'].'</strong><br>';
                }
                if (!empty($line['product_label'])) {
                    print $line['product_label'];
                }
                if (!empty($line['product_desc'])) {
                    print '<br><span class="opacitymedium">'.dol_trunc($line['product_desc'], 60).'</span>';
                }
                print '</td>';
                
                // Ordered quantity
                print '<td class="center">'.$line['qty_ordered'].'</td>';
                
                // Quantity to return
                print '<td class="center">';
                print '<input type="number" name="qty_'.$line['rowid'].'" min="0" max="'.$line['qty_ordered'].'" step="1" value="0" class="width50">';
                print '</td>';
                
                // Checkbox
                print '<td class="center">';
                print '<input type="checkbox" name="selected_po_lines[]" value="'.$line['rowid'].'" onchange="toggleReturnLine(this, '.$line['rowid'].')">';
                print '</td>';
                
                print '</tr>';
            }
            
            print '</table>';
            print '</div>';
            
            print '<div class="center" style="margin-top: 10px;">';
            print '<input type="submit" class="button" value="'.$langs->trans("CreatePOReturn").'">';
            print '</div>';
            
            print '</form>';
            
            // JavaScript for interaction
            print '<script type="text/javascript">';
            print 'function toggleReturnLine(checkbox, lineId) {';
            print '    var qtyInput = document.getElementsByName("qty_" + lineId)[0];';
            print '    if (checkbox.checked) {';
            print '        qtyInput.focus();';
            print '        if (qtyInput.value == "0") qtyInput.value = "1";';
            print '    } else {';
            print '        qtyInput.value = "0";';
            print '    }';
            print '}';
            print '</script>';
            
        } else {
            print '<div class="info">'.$langs->trans("NoPurchaseOrderLinesFound").'</div>';
        }
        
        print '</div>';
        print '</div>';
        print '</div>';
        print '<div class="clearboth"></div>';
    }


    /*
     * Lines
     */

    if (!empty($object->table_element_line)) {
        // Show object lines
        $result = $object->fetchLines();

        print '	<form name="addproduct" id="addproduct" action="'.$_SERVER["PHP_SELF"].'?id='.$object->id.(($action != 'editline') ? '' : '#line_'.GETPOST('lineid', 'int')).'" method="POST">
		<input type="hidden" name="token" value="' . newToken().'">
		<input type="hidden" name="action" value="' . (($action != 'editline') ? 'addline' : 'updateline').'">
		<input type="hidden" name="mode" value="">
		<input type="hidden" name="page_y" value="">
		<input type="hidden" name="id" value="' . $object->id.'">
		';

        if (!empty($conf->use_javascript_ajax) && $object->status == 0) {
            include DOL_DOCUMENT_ROOT.'/core/tpl/ajaxrow.tpl.php';
        }

        print '<div class="div-table-responsive-no-min">';
        if (!empty($object->lines) || ($object->status == $object::STATUS_DRAFT && $permissiontoadd && $action != 'selectlines' && $action != 'editline')) {
            print '<table id="tablelines" class="noborder noshadow" width="100%">';
        }

        if (!empty($object->lines)) {
            $object->printObjectLines($action, $mysoc, null, GETPOST('lineid', 'int'), 1);
        }

        // Form to add new line
        if ($object->status == 0 && $permissiontoadd && $action != 'selectlines') {
            if ($action != 'editline') {
                // Add products/services form

                $parameters = array();
                $reshook = $hookmanager->executeHooks('formAddObjectLine', $parameters, $object, $action); // Note that $action and $object may have been modified by hook
                if ($reshook < 0) setEventMessages($hookmanager->error, $hookmanager->errors, 'errors');
                if (empty($reshook))
                    $object->formAddObjectLine(1, $mysoc, $soc);
            }
        }

        if (!empty($object->lines) || ($object->status == $object::STATUS_DRAFT && $permissiontoadd && $action != 'selectlines' && $action != 'editline')) {
            print '</table>';
        }
        print '</div>';

        print "</form>\n";
    }


    // Buttons for actions

    if ($action != 'presend' && $action != 'editline') {
        print '<div class="tabsAction">'."\n";
        $parameters = array();
        $reshook = $hookmanager->executeHooks('addMoreActionsButtons', $parameters, $object, $action); // Note that $action and $object may have been modified by hook
        if ($reshook < 0) {
            setEventMessages($hookmanager->error, $hookmanager->errors, 'errors');
        }

        if (empty($reshook)) {
            // Send
            if (empty($user->socid)) {
                print dolGetButtonAction('', $langs->trans('SendMail'), 'default', $_SERVER["PHP_SELF"].'?id='.$object->id.'&action=presend&mode=init&token='.newToken().'#formmailbeforetitle');
            }

            // Back to draft
            if ($object->status == $object::STATUS_VALIDATED) {
                print dolGetButtonAction('', $langs->trans('SetToDraft'), 'default', $_SERVER["PHP_SELF"].'?id='.$object->id.'&action=setdraft&token='.newToken(), '', $permissiontoadd);
            }

            print dolGetButtonAction('', $langs->trans('Modify'), 'default', $_SERVER["PHP_SELF"].'?id='.$object->id.'&action=edit&token='.newToken(), '', $permissiontoadd);

            // Validate
            if ($object->status == $object::STATUS_DRAFT) {
                if (empty($object->table_element_line) || (is_array($object->lines) && count($object->lines) > 0)) {
                    print dolGetButtonAction('', $langs->trans('Validate'), 'default', $_SERVER["PHP_SELF"].'?id='.$object->id.'&action=validate&token='.newToken(), '', $permissiontoadd);
                } else {
                    $langs->load("errors");
                    print dolGetButtonAction($langs->trans("ErrorAddAtLeastOneLineFirst"), $langs->trans("Validate"), 'default', '#', '', 0);
                }
            }

            // Close
            if ($object->status == $object::STATUS_VALIDATED) {
                print dolGetButtonAction('', $langs->trans('Close'), 'default', $_SERVER["PHP_SELF"].'?id='.$object->id.'&action=close&token='.newToken(), '', $permissiontoadd);
            }

            // Clone
            print dolGetButtonAction('', $langs->trans('ToClone'), 'default', $_SERVER['PHP_SELF'].'?id='.$object->id.(!empty($object->socid) ? '&socid='.$object->socid : '').'&action=clone&token='.newToken(), '', $permissiontoadd);

            // Generate PDF Button
            if ($object->status != $object::STATUS_DRAFT) {
                print dolGetButtonAction('', $langs->trans('GeneratePDF'), 'default', $_SERVER["PHP_SELF"].'?id='.$object->id.'&action=builddoc&token='.newToken(), '', $permissiontoread);
            }

            /*
			if ($permissiontoadd) {
				print dolGetButtonAction('', $langs->trans('Modify'), 'default', $_SERVER["PHP_SELF"].'?id='.$object->id.'&action=edit&token='.newToken(), '', $permissiontoadd);
			}
			*/

            // Delete (need delete permission, or if draft, just need create/modify permission)
            print dolGetButtonAction('', $langs->trans('Delete'), 'delete', $_SERVER["PHP_SELF"].'?id='.$object->id.'&action=delete&token='.newToken(), '', $permissiontodelete);
        }
        print '</div>'."\n";
    }


    // Select mail models is same action as presend
    if (GETPOST('modelselected')) {
        $action = 'presend';
    }

    if ($action != 'presend') {
        print '<div class="fichecenter"><div class="fichehalfleft">';
        print '<a name="builddoc"></a>'; // ancre

        $includedocgeneration = 1; // Enable PDF document generation

        // Documents
        if ($includedocgeneration) {
            $objref = dol_sanitizeFileName($object->ref);
            $relativepath = $objref.'/'.$objref.'.pdf';
            $filedir = $conf->poreturn->dir_output.'/'.$objref;
            $urlsource = $_SERVER["PHP_SELF"]."?id=".$object->id;
            $genallowed = $permissiontoread; // If you can read, you can build the PDF to read content
            $delallowed = $permissiontoadd; // If you can create/edit, you can remove a file on card
            print $formfile->showdocuments('poreturn:POReturn', $objref, $filedir, $urlsource, $genallowed, $delallowed, $object->model_pdf, 1, 0, 0, 28, 0, '', '', '', $langs->defaultlang);
        }

        // Show links to link elements
        $linktoelem = $form->showLinkToObjectBlock($object, null, array('poreturn'));
        $somethingshown = $form->showLinkedObjectBlock($object, $linktoelem);

        print '</div><div class="fichehalfright">';

        $MAXEVENT = 10;

        $morehtmlcenter = dolGetButtonTitle($langs->trans('SeeAll'), '', 'fa fa-bars imgforviewmode', dol_buildpath('/poreturn/agenda.php', 1).'?id='.$object->id);

        // List of actions on element
        include_once DOL_DOCUMENT_ROOT.'/core/class/html.formactions.class.php';
        $formactions = new FormActions($db);
        $somethingshown = $formactions->showactions($object, $object->element.'@'.$object->module, (is_object($object->thirdparty) ? $object->thirdparty->id : 0), 1, '', $MAXEVENT, '', $morehtmlcenter);

        print '</div></div>';
    }

    //Select mail models is same action as presend
    if (GETPOST('modelselected')) $action = 'presend';

    // Presend form
    $modelmail = 'poreturn';
    $defaulttopic = 'InformationMessage';
    $diroutput = $conf->poreturn->dir_output;
    $trackid = 'poreturn'.$object->id;

    include DOL_DOCUMENT_ROOT.'/core/tpl/card_presend.tpl.php';
}

// End of page
llxFooter();
$db->close();
