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
 * \file        admin/setup.php
 * \ingroup     poreturn
 * \brief       POReturn setup page.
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
if (!$res && file_exists("../../main.inc.php")) {
	$res = @include "../../main.inc.php";
}
if (!$res && file_exists("../../../main.inc.php")) {
	$res = @include "../../../main.inc.php";
}
if (!$res) {
	die("Include of main fails");
}

global $langs, $user;

// Libraries
require_once DOL_DOCUMENT_ROOT."/core/lib/admin.lib.php";
require_once '../lib/poreturn.lib.php';

// Translations
$langs->loadLangs(array("admin", "poreturn@poreturn"));

// Initialize technical object to manage hooks of page. Note that conf->hooks_modules contains array of hook context
$hookmanager->initHooks(array('poreturnsetup', 'globalsetup'));

// Access control
if (!$user->admin) {
	accessforbidden();
}

// Parameters
$action = GETPOST('action', 'aZ09');
$backtopage = GETPOST('backtopage', 'alpha');
$modulepart = GETPOST('modulepart', 'aZ09');	// Used by actions_setmoduleoptions.inc.php

$value = GETPOST('value', 'alpha');
$label = GETPOST('label', 'alpha');
$scandir = GETPOST('scan_dir', 'alpha');
$type = 'poreturn';

$arrayofparameters = array(
	'PORETURN_REF_MASK' => array('css'=>'minwidth200', 'example'=>'RET-PO-{yyyy}-{0000}'),
	'PORETURN_DEFAULT_RETURN_TYPE' => array('type'=>'select', 'arrayofkeyval'=>array('repair'=>'Repair', 'credit'=>'Credit', 'replace'=>'Replace')),
);

$error = 0;
$setupnotempty = 0;

// Set this to 1 to use the factory to manage constants. Warning, the generated module will be compatible with version v15+ only
$useFormSetup = 1;

if (!empty($useFormSetup)) {
	require_once DOL_DOCUMENT_ROOT.'/core/class/html.formsetup.class.php';
	$formSetup = new FormSetup($db);
}

// Include actions_setmoduleoptions.inc.php to manage module options
$dirmodule = array('/core/modules/poreturn/');
include DOL_DOCUMENT_ROOT.'/core/actions_setmoduleoptions.inc.php';

/*
 * Actions
 */

// Force some global defined values
//$conf->global->SYSLOG_FILE = 'DOL_DATA_ROOT/dolibarr_mydedicatedlofile.log';

// Handle Return Types update
if ($action == 'update_returntypes') {
	$return_types = GETPOST('return_types', 'alpha');
	$result = dolibarr_set_const($db, 'PORETURN_RETURN_TYPES', $return_types, 'chaine', 0, '', $conf->entity);
	if ($result > 0) {
		setEventMessages($langs->trans("SetupSaved"), null, 'mesgs');
	} else {
		setEventMessages($langs->trans("Error"), null, 'errors');
	}
	header("Location: ".$_SERVER['PHP_SELF']);
	exit;
}

// Handle Return Reasons update
if ($action == 'update_returnreasons') {
	$return_reasons = GETPOST('return_reasons', 'alpha');
	$result = dolibarr_set_const($db, 'PORETURN_RETURN_REASONS', $return_reasons, 'chaine', 0, '', $conf->entity);
	if ($result > 0) {
		setEventMessages($langs->trans("SetupSaved"), null, 'mesgs');
	} else {
		setEventMessages($langs->trans("Error"), null, 'errors');
	}
	header("Location: ".$_SERVER['PHP_SELF']);
	exit;
}

if (!empty($useFormSetup)) {
	include DOL_DOCUMENT_ROOT.'/core/actions_setmoduleoptions.inc.php';
}

/*
 * View
 */

$form = new Form($db);

$help_url = '';
$page_name = "POReturnSetup";

llxHeader('', $langs->trans($page_name), $help_url);

// Subheader
$linkback = '<a href="'.($backtopage ? $backtopage : DOL_URL_ROOT.'/admin/modules.php?restore_lastsearch_values=1').'">'.$langs->trans("BackToModuleList").'</a>';

print load_fiche_titre($langs->trans($page_name), $linkback, 'title_setup');

// Configuration header
$head = poreturnAdminPrepareHead();
print dol_get_fiche_head($head, 'settings', $langs->trans($page_name), -1, "poreturn@poreturn");

// Setup page goes here
echo '<span class="opacitymedium">'.$langs->trans("POReturnSetupPage").'</span><br><br>';

// Return Types configuration
print load_fiche_titre($langs->trans("ReturnTypesConfiguration"), '', 'title_generic');
print '<form method="POST" action="'.$_SERVER['PHP_SELF'].'">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="action" value="update_returntypes">';
print '<table class="noborder centpercent">';
print '<tr class="liste_titre">';
print '<td colspan="3">'.$langs->trans("ReturnTypesConfig").'</td>';
print '</tr>';
print '<tr>';
print '<td class="titlefield">'.$langs->trans("ReturnTypes").'</td>';
print '<td><textarea name="return_types" rows="5" cols="50" placeholder="'.$langs->trans("OnePerLine").'">';
$return_types = getDolGlobalString('PORETURN_RETURN_TYPES', "Defekt\nFalsche Größe\nNicht gefallen\nBeschädigt\nFalsche Farbe");
print htmlspecialchars($return_types);
print '</textarea></td>';
print '<td class="center"><input type="submit" class="button" value="'.$langs->trans("Save").'"></td>';
print '</tr>';
print '</table>';
print '</form>';
print '<br>';

// Return Reasons configuration  
print load_fiche_titre($langs->trans("ReturnReasonsConfiguration"), '', 'title_generic');
print '<form method="POST" action="'.$_SERVER['PHP_SELF'].'">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="action" value="update_returnreasons">';
print '<table class="noborder centpercent">';
print '<tr class="liste_titre">';
print '<td colspan="3">'.$langs->trans("ReturnReasonsConfig").'</td>';
print '</tr>';
print '<tr>';
print '<td class="titlefield">'.$langs->trans("ReturnReasons").'</td>';
print '<td><textarea name="return_reasons" rows="5" cols="50" placeholder="'.$langs->trans("OnePerLine").'">';
$return_reasons = getDolGlobalString('PORETURN_RETURN_REASONS', "Qualitätsmangel\nVerspätete Lieferung\nWrong Specification\nCustomer Change\nTechnical Issue");
print htmlspecialchars($return_reasons);
print '</textarea></td>';
print '<td class="center"><input type="submit" class="button" value="'.$langs->trans("Save").'"></td>';
print '</tr>';
print '</table>';
print '</form>';
print '<br>';

if (!empty($useFormSetup)) {
	if ($action == 'updateMask') {
		$formSetup->resprequired = 1;
		$formSetup->listOfRequiredFields = array('PORETURN_REF_MASK');
	} else {
		$formSetup->resprequired = 0;
	}
	print $formSetup->generateOutput(true);
	print '<br>';
} else {
	if (!empty($arrayofparameters)) {
		foreach ($arrayofparameters as $constname => $val) {
			$setupnotempty++;
			print '<form method="POST" action="'.$_SERVER['PHP_SELF'].'">';
			print '<input type="hidden" name="token" value="'.newToken().'">';
			print '<input type="hidden" name="action" value="update">';
			print '<input type="hidden" name="constname" value="'.$constname.'">';
			print '<table class="noborder centpercent">';
			print '<tr class="liste_titre">';
			print '<td class="titlefield left">'.$langs->trans($constname).'</td>';
			print '<td class="center">&nbsp;</td>';
			print '<td class="center">';
			print '<input type="submit" class="button button-edit" name="modify" value="'.$langs->trans("Modify").'">';
			print "</td>";
			print '</tr>';
			print '</table>';
			print '</form>';
			print '<br>';
		}
	}
}

if ($setupnotempty) {
	print '<br>';
}

// Page end
print dol_get_fiche_end();

llxFooter();
$db->close();
