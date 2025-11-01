<?php
/* Copyright (C) 2025 Kim Wittkowski <kim@wittkowski-it.de> */

// Protection to avoid direct call of template
if (empty($conf) || !is_object($conf)) {
	print "Error, template page can't be called as URL";
	exit(1);
}

// CRITICAL: This template ONLY handles POReturn objects
// Check the objecttype from the global context
global $objecttype;
if (!empty($objecttype) && $objecttype !== 'poreturn') {
	// NOT a POReturn object - skip this template to let default templates handle it
	return;
}

// Double-check with linkedObjectBlock
if (empty($linkedObjectBlock)) {
	return; // No objects, skip
}

// Verify first object is actually a POReturn
$firstObject = reset($linkedObjectBlock);
if (!is_object($firstObject)) {
	return;
}

// Check element property instead of class name
if (!empty($firstObject->element) && $firstObject->element !== 'poreturn') {
	return; // Not POReturn, let default template handle it
}

print "<!-- BEGIN PHP TEMPLATE poreturn/tpl/linkedobjectblock.tpl.php -->\n";

global $user;
global $noMoreLinkedObjectBlockAfter;

$langs = $GLOBALS['langs'];
'@phan-var-force Translate $langs';
/** @var Translate $langs */
$linkedObjectBlock = $GLOBALS['linkedObjectBlock'];
'@phan-var-force CommonObject[] $linkedObjectBlock';
/** @var CommonObject[] $linkedObjectBlock */

$langs->load("poreturn@poreturn");

$total = 0;
$ilink = 0;
foreach ($linkedObjectBlock as $key => $objectlink) {
	$ilink++;

	$trclass = 'oddeven';
	if ($ilink == count($linkedObjectBlock) && empty($noMoreLinkedObjectBlockAfter) && count($linkedObjectBlock) <= 1) {
		$trclass .= ' liste_sub_total';
	} ?>
	<tr class="<?php echo $trclass; ?>">
		<td><?php echo $langs->trans("POReturn"); ?></td>
		<td><?php print $objectlink->getNomUrl(1); ?></td>
		<td class="left"><?php echo $objectlink->return_type; ?></td>
		<td class="center"><?php echo dol_print_date($objectlink->date_creation, 'day'); ?></td>
		<td class="right"><?php
		// POReturn doesn't have monetary value, show return quantity or status instead
		echo '-';
		?></td>
		<td class="right"><?php echo $objectlink->getLibStatut(3); ?></td>
		<td class="right">
			<?php if ($user->hasRight("poreturn", "read")) { ?>
				<a class="reposition" href="<?php echo $_SERVER["PHP_SELF"].'?id='.$object->id.'&action=dellink&token='.newToken().'&dellinkid='.$key; ?>">
					<?php echo img_picto($langs->transnoentitiesnoconv("RemoveLink"), 'unlink'); ?>
				</a>
			<?php } ?>
		</td>
	</tr>
	<?php
}

// No total line for POReturn as there's no monetary value to sum
print "<!-- END PHP TEMPLATE -->\n";
