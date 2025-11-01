<?php
/* Copyright (C) 2025 Kim Wittkowski */

/**
 * \file    poreturn/core/modules/poreturn/doc/pdf_standard.modules.php
 * \ingroup poreturn
 * \brief   Standard PDF template for POReturn
 */

require_once DOL_DOCUMENT_ROOT.'/core/lib/company.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/functions2.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/files.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/doc.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/pdf.lib.php';
require_once DOL_DOCUMENT_ROOT.'/custom/poreturn/core/modules/poreturn/modules_poreturn.php';
dol_include_once('/poreturn/class/poreturn.class.php');

/**
 * Class to build PDF documents for POReturn
 */
class pdf_standard extends ModelePDFPoreturn
{
    /**
     * @var DoliDB Database handler
     */
    public $db;

    /**
     * @var string model name
     */
    public $name;

    /**
     * @var string model description (short text)
     */
    public $description;

    /**
     * @var int Save the name of generated file as the main doc when generating a doc with this template
     */
    public $update_main_doc_field;

    /**
     * @var string Document type
     */
    public $type;

    /**
     * @var array Minimum version of PHP required by module.
     */
    public $phpmin = array(7, 0);

    /**
     * Dolibarr version of the loaded document
     * @var string
     */
    public $version = 'dolibarr';

    /**
     * @var int page_largeur
     */
    public $page_largeur;

    /**
     * @var int page_hauteur
     */
    public $page_hauteur;

    /**
     * @var array format
     */
    public $format;

    /**
     * @var int marge_gauche
     */
    public $marge_gauche;

    /**
     * @var int marge_droite
     */
    public $marge_droite;

    /**
     * @var int marge_haute
     */
    public $marge_haute;

    /**
     * @var int marge_basse
     */
    public $marge_basse;

    /**
     * Constructor
     *
     * @param DoliDB $db Database handler
     */
    public function __construct($db)
    {
        global $conf, $langs, $mysoc;

        // Translations
        $langs->loadLangs(array("main", "poreturn@poreturn"));

        $this->db = $db;
        $this->name = "standard";
        $this->description = $langs->trans("DocumentModelStandardPDF");
        $this->update_main_doc_field = 1; // Save the name of generated file as the main doc when generating a doc with this template
        $this->type = 'pdf';

        // Page size for A4 format
        $formatarray = pdf_getFormat();
        $this->page_largeur = $formatarray['width'];
        $this->page_hauteur = $formatarray['height'];
        $this->format = array($this->page_largeur, $this->page_hauteur); // by default A4
        $this->marge_gauche = getDolGlobalInt('MAIN_PDF_MARGIN_LEFT', 10);
        $this->marge_droite = getDolGlobalInt('MAIN_PDF_MARGIN_RIGHT', 10);
        $this->marge_haute = getDolGlobalInt('MAIN_PDF_MARGIN_TOP', 10);
        $this->marge_basse = getDolGlobalInt('MAIN_PDF_MARGIN_BOTTOM', 10);

        if (!isModEnabled('poreturn')) {
            //$this->disabled = true;
        }
    }

    /**
     * Return description of a module
     *
     * @param Translate $langs Lang object to use for output
     * @return string Description
     */
    public function info($langs)
    {
        global $conf, $langs;

        $langs->load("poreturn@poreturn");

        $form = new Form($this->db);

        $texte = $this->description.".<br>\n";
        $texte .= '<form action="'.$_SERVER["PHP_SELF"].'" method="POST">';
        $texte .= '<input type="hidden" name="token" value="'.newToken().'">';
        $texte .= '<input type="hidden" name="action" value="setModuleOptions">';
        $texte .= '<input type="hidden" name="param1" value="PORETURN_ADDON_PDF">';
        $texte .= '<table class="nobordernopadding" width="100%">';

        // List of directories area
        $texte .= '<tr><td>';
        $texte .= $langs->trans("PDFTemplate");
        $texte .= '</td>';
        $texte .= '<td>';
        $texte .= $langs->trans("StandardPDFTemplate");
        $texte .= '</td></tr>';

        $texte .= '</table>';
        $texte .= '</form>';

        return $texte;
    }

    /**
     * Function to build pdf onto disk
     *
     * @param POReturn $object Object to generate
     * @param Translate $outputlangs Lang output object
     * @param string $srctemplatepath Full path of source filename for generator using a template file
     * @param int $hidedetails Do not show line details
     * @param int $hidedesc Do not show desc
     * @param int $hideref Do not show ref
     * @param  array    $moreparams Array to provide more information
     * @return int 1=OK, 0=KO
     * @throws Exception
     */
    public function write_file($object, $outputlangs, $srctemplatepath = '', $hidedetails = 0, $hidedesc = 0, $hideref = 0, $moreparams = null)
    {
        global $user, $langs, $conf, $mysoc, $db, $hookmanager, $nblines;

        dol_syslog("write_file outputlangs->defaultlang=".(is_object($outputlangs) ? $outputlangs->defaultlang : 'null'));

        if (!is_object($outputlangs)) {
            $outputlangs = $langs;
        }

        if (getDolGlobalString('MAIN_USE_FPDF')) {
            $outputlangs->charset_output = 'ISO-8859-1';
        }

        // Load translation files required by the page
        $outputlangs->loadLangs(array("main", "dict", "companies", "bills", "poreturn@poreturn"));

        // Set emetteur (sender) to my company
        $this->emetteur = $mysoc;

        // Load object lines if not already loaded
        if (empty($object->lines) && method_exists($object, 'fetchLines')) {
            dol_syslog("PDF POReturn: Loading lines for object ID ".$object->id, LOG_DEBUG);
            $result = $object->fetchLines();
            dol_syslog("PDF POReturn: fetchLines result = $result, lines count = ".count($object->lines ?? []), LOG_DEBUG);
        }

        // Load thirdparty if not already loaded
        if (empty($object->thirdparty) && method_exists($object, 'fetch_thirdparty')) {
            dol_syslog("PDF POReturn: Loading thirdparty for object ID ".$object->id, LOG_DEBUG);
            $object->fetch_thirdparty();
        }

        $nblines = count($object->lines ?? []);
        dol_syslog("PDF POReturn: Total lines to display: $nblines", LOG_DEBUG);

        // Set output directory configuration if not defined
        if (empty($conf->poreturn->multidir_output[$conf->entity])) {
            $conf->poreturn->multidir_output[$conf->entity] = DOL_DATA_ROOT.'/poreturn';
        }
        if (empty($conf->poreturn->dir_output)) {
            $conf->poreturn->dir_output = DOL_DATA_ROOT.'/poreturn';
        }

        if ($conf->poreturn->multidir_output[$conf->entity]) {
            $object->fetch_thirdparty();

            $deja_regle = 0;

            // Definition of $dir and $file
            if ($object->specimen) {
                $dir = $conf->poreturn->multidir_output[$conf->entity];
                $file = $dir."/SPECIMEN.pdf";
            } else {
                $objectref = dol_sanitizeFileName($object->ref);
                $dir = $conf->poreturn->multidir_output[$conf->entity]."/".$objectref;
                $file = $dir."/".$objectref.".pdf";
            }

            if (!file_exists($dir)) {
                if (dol_mkdir($dir) < 0) {
                    $this->error = $langs->transnoentities("ErrorCanNotCreateDir", $dir);
                    return 0;
                }
            }

            if (file_exists($dir)) {
                // Add pdfgeneration hook
                $hookmanager->initHooks(array('pdfgeneration'));
                $parameters = array('file'=>$file, 'object'=>$object, 'outputlangs'=>$outputlangs);
                global $action;
                $reshook = $hookmanager->executeHooks('beforePDFCreation', $parameters, $object, $action); // Note that $action and $object may have been modified by some hooks

                // Set nblines with the new poreturn lines content after hook
                $nblines = count($object->lines ?? []);
                $pdf = pdf_getInstance($this->format);
                $default_font_size = pdf_getPDFFontSize($outputlangs); // Must be after pdf_getInstance
                $pdf->SetAutoPageBreak(1, 0);

                $heightforinfotot = 40; // Height reserved to output the info and total part
                $heightforfreetext = (isset($conf->global->MAIN_PDF_FREETEXT_HEIGHT) ? $conf->global->MAIN_PDF_FREETEXT_HEIGHT : 5); // Height reserved to output the free text on last page
                $heightforfooter = $this->marge_basse + 8; // Height reserved to output the footer (value include bottom margin)

                $pdf->SetFont(pdf_getPDFFont($outputlangs));
                // Set path to the background PDF File
                if (!getDolGlobalString('MAIN_DISABLE_FPDI') && getDolGlobalString('MAIN_ADD_PDF_BACKGROUND')) {
                    $logodir = $conf->mycompany->dir_output;
                    $pgdir = $logodir.'/backgroundpdf';
                    if (file_exists($pgdir."/".$outputlangs->defaultlang."_bg.pdf")) {
                        $pdf->setSourceFile($pgdir."/".$outputlangs->defaultlang."_bg.pdf");
                    } elseif (file_exists($pgdir."/bg.pdf")) {
                        $pdf->setSourceFile($pgdir."/bg.pdf");
                    }
                }

                $pdf->Open();
                $pagenb = 0;
                $pdf->SetDrawColor(128, 128, 128);

                $pdf->SetTitle($outputlangs->convToOutputCharset($object->ref));
                $pdf->SetSubject($outputlangs->transnoentities("POReturn"));
                $pdf->SetCreator("Dolibarr ".DOL_VERSION);
                $pdf->SetAuthor($outputlangs->convToOutputCharset($user->lastname ? $user->firstname.' '.$user->lastname : $user->firstname));
                $pdf->SetKeywords($outputlangs->convToOutputCharset($object->ref)." ".$outputlangs->transnoentities("POReturn")." ".$outputlangs->convToOutputCharset($object->thirdparty->name));
                if (getDolGlobalString('MAIN_DISABLE_PDF_COMPRESSION')) {
                    $pdf->SetCompression(false);
                }

                // @phan-suppress-next-line PhanPluginSuspiciousParamOrder
                $pdf->SetMargins($this->marge_gauche, $this->marge_haute, $this->marge_droite); // Left, Top, Right

                // Add page
                $pdf->AddPage();
                if (!empty($tplidx)) {
                    $pdf->useTemplate($tplidx);
                }
                $pagenb++;
                $outputlangsbis = null;
                $top_shift = $this->_pagehead($pdf, $object, 1, $outputlangs, $outputlangsbis);
                $pdf->SetFont('', '', $default_font_size - 1);
                $pdf->MultiCell(0, 3, ''); // Set interline to 3
                $pdf->SetTextColor(0, 0, 0);

                $tab_top = 90;
                $tab_top_newpage = (!getDolGlobalInt('MAIN_PDF_DONOTREPEAT_HEAD') ? 42 : 10);
                $tab_height = $this->page_hauteur - $tab_top - $heightforinfotot - $heightforfooter;

                // Display Return Reason and Return Type
                if (!empty($object->return_reason) || !empty($object->return_type)) {
                    $pdf->SetFont('', 'B', $default_font_size - 1);
                    $pdf->SetXY($this->marge_gauche, $tab_top);
                    $pdf->SetTextColor(0, 0, 0);
                    
                    $return_info = '';
                    if (!empty($object->return_reason)) {
                        $return_reasons = $object->getReturnReasons();
                        $reason_label = isset($return_reasons[$object->return_reason]) ? $return_reasons[$object->return_reason] : $object->return_reason;
                        $return_info .= $outputlangs->transnoentities("ReturnReason").': '.$reason_label;
                    }
                    if (!empty($object->return_type)) {
                        $return_types = $object->getReturnTypes();
                        $type_label = isset($return_types[$object->return_type]) ? $return_types[$object->return_type] : $object->return_type;
                        if ($return_info) $return_info .= ' | ';
                        $return_info .= $outputlangs->transnoentities("ReturnType").': '.$type_label;
                    }
                    
                    $pdf->MultiCell(190, 4, $return_info, 0, 'L');
                    $tab_top = $pdf->GetY() + 4;
                }

                // Display notes
                $notetoshow = empty($object->note_public) ? '' : $object->note_public;
                if ($notetoshow) {
                    $tab_top -= 10;

                    $pdf->SetFont('', '', $default_font_size - 1);
                    $pdf->writeHTMLCell(190, 3, $this->posxdesc - 1, $tab_top - 2, dol_htmlentitiesbr($notetoshow), 0, 1);
                    $nexY = $pdf->GetY();
                    $height_note = $nexY - $tab_top;

                    // Rect takes a length in 3rd parameter
                    $pdf->SetDrawColor(192, 192, 192);
                    $pdf->Rect($this->marge_gauche, $tab_top - 3, $this->page_largeur - $this->marge_gauche - $this->marge_droite, $height_note + 1);

                    $tab_top = $nexY + 6;
                }

                // Display supplier notes
                $supplier_notetoshow = empty($object->supplier_notes) ? '' : $object->supplier_notes;
                if ($supplier_notetoshow) {
                    $tab_top -= 2;

                    // Title inside the box
                    $box_height = 20; // Fixed height for 5 lines (approx 4 units per line)
                    
                    // Draw box first
                    $pdf->SetDrawColor(192, 192, 192);
                    $pdf->Rect($this->marge_gauche, $tab_top, $this->page_largeur - $this->marge_gauche - $this->marge_droite, $box_height);

                    // Title inside box
                    $pdf->SetFont('', 'B', $default_font_size - 1);
                    $pdf->SetXY($this->marge_gauche + 2, $tab_top + 2);
                    $pdf->MultiCell(190, 4, $outputlangs->transnoentities("SupplierNotes"), 0, 'L');

                    // Content inside box
                    $pdf->SetFont('', '', $default_font_size - 1);
                    $pdf->SetXY($this->marge_gauche + 2, $tab_top + 6);
                    $pdf->MultiCell($this->page_largeur - $this->marge_gauche - $this->marge_droite - 4, 3, $supplier_notetoshow, 0, 'L');

                    $tab_top += $box_height + 6;
                }

                $iniY = $tab_top + 7;
                $curY = $tab_top + 7;
                $nexY = $tab_top + 7;
                $hidetop = 0;
                $deja_regle = 0;
                $tab_height = $this->page_hauteur - $tab_top - $heightforinfotot - $heightforfooter;

                // Show POReturn information
                $posy = $this->_tableau($pdf, $tab_top, $tab_height, 0, $outputlangs, $hidetop, 0, $object, 1);

                $bottomlasttab = $tab_top + $tab_height + 1;

                // Display total
                $posy = $this->_tableau_tot($pdf, $object, $deja_regle, $bottomlasttab, $outputlangs, 0);

                // Pagefoot
                $this->_pagefoot($pdf, $object, $outputlangs, 1);
                if (method_exists($pdf, 'AliasNbPages')) {
                    $pdf->AliasNbPages(); // @phan-suppress-current-line PhanUndeclaredMethod
                }

                $pdf->Close();

                $pdf->Output($file, 'F');

                // Add pdfgeneration hook
                $hookmanager->initHooks(array('pdfgeneration'));
                $parameters = array('file'=>$file, 'object'=>$object, 'outputlangs'=>$outputlangs);
                global $action;
                $reshook = $hookmanager->executeHooks('afterPDFCreation', $parameters, $this, $action); // Note that $action and $object may have been modified by some hooks

                dolChmod($file);

                $this->result = array('fullpath'=>$file);

                return 1; // No error
            } else {
                $this->error = $langs->transnoentities("ErrorCanNotCreateDir", $dir);
                return 0;
            }
        } else {
            $this->error = $langs->transnoentities("ErrorConstantNotDefined", "PORETURN_OUTPUTDIR");
            return 0;
        }
    }

    /**
     * Show top header of page.
     *
     * @param  TCPDF		$pdf     		Object PDF
     * @param  POReturn		$object     	Object to show
     * @param  int	    	$showaddress    0=no, 1=yes
     * @param  Translate	$outputlangs	Object lang for output
     * @param  Translate	$outputlangsbis	Object lang for output bis
     * @return int							top shift of PDF
     */
    protected function _pagehead(&$pdf, $object, $showaddress, $outputlangs, $outputlangsbis = null)
    {
        global $conf, $langs;

        // Load translation files required by the page
        $outputlangs->loadLangs(array("main", "poreturn@poreturn", "companies"));

        $default_font_size = pdf_getPDFFontSize($outputlangs);

        pdf_pagehead($pdf, $outputlangs, $this->page_hauteur);

        $pdf->SetTextColor(0, 0, 60);
        $pdf->SetFont('', 'B', $default_font_size + 3);

        $w = 110;

        $posy = $this->marge_haute;
        $posx = $this->page_largeur - $this->marge_droite - $w;

        $pdf->SetXY($this->marge_gauche, $posy);

        // Logo
        if (!getDolGlobalInt('PDF_DISABLE_MYCOMPANY_LOGO')) {
            if ($this->emetteur->logo) {
                $logodir = $conf->mycompany->dir_output;
                if (!empty($conf->mycompany->multidir_output[$object->entity])) {
                    $logodir = $conf->mycompany->multidir_output[$object->entity];
                }
                if (!getDolGlobalInt('MAIN_PDF_USE_LARGE_LOGO')) {
                    $logo = $logodir.'/logos/thumbs/'.$this->emetteur->logo_small;
                } else {
                    $logo = $logodir.'/logos/'.$this->emetteur->logo;
                }
                if (is_readable($logo)) {
                    $height = pdf_getHeightForLogo($logo);
                    $pdf->Image($logo, $this->marge_gauche, $posy, 0, $height); // width=0 (auto)
                } else {
                    $pdf->SetTextColor(200, 0, 0);
                    $pdf->SetFont('', 'B', $default_font_size - 2);
                    $pdf->MultiCell($w, 3, $outputlangs->transnoentities("ErrorLogoFileNotFound", $logo), 0, 'L');
                    $pdf->MultiCell($w, 3, $outputlangs->transnoentities("ErrorGoToGlobalSetup"), 0, 'L');
                }
            } else {
                $text = $this->emetteur->name;
                $pdf->MultiCell($w, 4, $outputlangs->convToOutputCharset($text), 0, 'L');
            }
        }

        $pdf->SetFont('', 'B', $default_font_size + 3);
        $pdf->SetXY($posx, $posy);
        $pdf->SetTextColor(0, 0, 60);
        $title = $outputlangs->transnoentities("POReturn");
        $pdf->MultiCell($w, 3, $title, '', 'R');

        $pdf->SetFont('', 'B', $default_font_size);

        $posy += 5;
        $pdf->SetXY($posx, $posy);
        $pdf->SetTextColor(0, 0, 60);
        $pdf->MultiCell($w, 4, $outputlangs->transnoentities("Ref")." : ".$outputlangs->convToOutputCharset($object->ref), '', 'R');

        $posy += 1;
        $pdf->SetFont('', '', $default_font_size - 2);

        if ($object->ref_supplier) {
            $posy += 4;
            $pdf->SetXY($posx, $posy);
            $pdf->SetTextColor(0, 0, 60);
            $pdf->MultiCell($w, 3, $outputlangs->transnoentities("RefSupplier")." : ".$outputlangs->convToOutputCharset($object->ref_supplier), '', 'R');
        }

        $posy += 4;
        $pdf->SetXY($posx, $posy);
        $pdf->SetTextColor(0, 0, 60);
        $pdf->MultiCell($w, 3, $outputlangs->transnoentities("Date")." : ".dol_print_date($object->date_creation, "day", false, $outputlangs, true), '', 'R');

        if ($object->thirdparty->code_supplier) {
            $posy += 4;
            $pdf->SetXY($posx, $posy);
            $pdf->SetTextColor(0, 0, 60);
            $pdf->MultiCell($w, 3, $outputlangs->transnoentities("SupplierCode")." : ".$outputlangs->convToOutputCharset($object->thirdparty->code_supplier), '', 'R');
        }

        // Show list of linked objects
        $posy = pdf_writeLinkedObjects($pdf, $object, $outputlangs, $posx, $posy, $w, 3, 'R', $default_font_size);

        if ($showaddress) {
            // Sender properties
            $carac_emetteur = '';
            // Add internal contact of proposal if defined
            $arrayidcontact = $object->getIdContact('internal', 'SALESREPFOLL');
            if (count($arrayidcontact) > 0) {
                $object->fetch_user(reset($arrayidcontact));
                $carac_emetteur .= ($carac_emetteur ? "\n" : '').$outputlangs->transnoentities("Name").": ".$outputlangs->convToOutputCharset($object->user->getFullName($outputlangs))."\n";
            }

            $carac_emetteur .= pdf_build_address($outputlangs, $this->emetteur, $object->thirdparty ?? '', '', 0, 'source', $object);

            // Show sender
            $posy = 42;
            $posx = $this->marge_gauche;
            if (getDolGlobalString('MAIN_INVERT_SENDER_RECIPIENT')) {
                $posx = $this->page_largeur - $this->marge_droite - 80;
            }

            $hautcadre = 40;

            // Show sender frame
            $pdf->SetTextColor(0, 0, 0);
            $pdf->SetFont('', '', $default_font_size - 2);
            $pdf->SetXY($posx, $posy - 5);
            $pdf->MultiCell(66, 5, $outputlangs->transnoentities("BillFrom"), 0, 'L');
            $pdf->SetXY($posx, $posy);
            $pdf->SetFillColor(230, 230, 230);
            $pdf->MultiCell(82, $hautcadre, "", 0, 'R', 1);
            $pdf->SetTextColor(0, 0, 60);

            // Show sender name
            $pdf->SetXY($posx + 2, $posy + 3);
            $pdf->SetFont('', 'B', $default_font_size);
            $pdf->MultiCell(80, 4, $outputlangs->convToOutputCharset($this->emetteur->name), 0, 'L');
            $posy = $pdf->getY();

            // Show sender information
            $pdf->SetXY($posx + 2, $posy);
            $pdf->SetFont('', '', $default_font_size - 1);
            $pdf->MultiCell(80, 4, $carac_emetteur, 0, 'L');

            // If SUPPLIER contact defined, we use it
            $usecontact = false;
            $arrayidcontact = $object->getIdContact('external', 'SUPPLIER');
            if (count($arrayidcontact) > 0) {
                $usecontact = true;
                $result = $object->fetch_contact($arrayidcontact[0]);
            }

            // Recipient name
            if ($usecontact && ($object->contact->socid != $object->thirdparty->id && (!isset($conf->global->MAIN_USE_COMPANY_NAME_OF_CONTACT) || getDolGlobalString('MAIN_USE_COMPANY_NAME_OF_CONTACT')))) {
                $thirdparty = $object->contact;
            } else {
                $thirdparty = $object->thirdparty;
            }

            $carac_client_name = pdfBuildThirdpartyName($thirdparty, $outputlangs);

            $mode = 'target';
            $carac_client = pdf_build_address($outputlangs, $this->emetteur, $object->thirdparty, ($usecontact ? $object->contact : ''), $usecontact, $mode, $object);

            // Show recipient
            $widthrecbox = 100;
            if ($this->page_largeur < 210) {
                $widthrecbox = 84;
            }
            $posy = 42;
            $posx = $this->page_largeur - $this->marge_droite - $widthrecbox;
            if (getDolGlobalString('MAIN_INVERT_SENDER_RECIPIENT')) {
                $posx = $this->marge_gauche;
            }

            // Show recipient frame
            $pdf->SetTextColor(0, 0, 0);
            $pdf->SetFont('', '', $default_font_size - 2);
            $pdf->SetXY($posx + 2, $posy - 5);
            $pdf->MultiCell($widthrecbox, 5, $outputlangs->transnoentities("BillTo"), 0, 'L');
            $pdf->Rect($posx, $posy, $widthrecbox, $hautcadre);

            // Show recipient name
            $pdf->SetXY($posx + 2, $posy + 3);
            $pdf->SetFont('', 'B', $default_font_size);
            $pdf->MultiCell($widthrecbox, 2, $carac_client_name, 0, 'L');

            $posy = $pdf->getY();

            // Show recipient information
            $pdf->SetFont('', '', $default_font_size - 1);
            $pdf->SetXY($posx + 2, $posy);
            $pdf->MultiCell($widthrecbox, 4, $carac_client, 0, 'L');
        }

        $pdf->SetTextColor(0, 0, 0);

        return $posy;
    }

    /**
     * Show footer of page. Need this->emetteur object
     *
     * @param  TCPDF		$pdf     			PDF
     * @param  POReturn		$object				Object to show
     * @param  Translate	$outputlangs		Object lang for output
     * @param  int			$hidefreetext		1=Hide free text
     * @return int								Return height of bottom margin including footer text
     */
    protected function _pagefoot(&$pdf, $object, $outputlangs, $hidefreetext = 0)
    {
        $showdetails = getDolGlobalInt('MAIN_GENERATE_DOCUMENTS_SHOW_FOOT_DETAILS', 0);
        return pdf_pagefoot($pdf, $outputlangs, 'PORETURN_FREE_TEXT', $this->emetteur, $this->marge_basse, $this->marge_gauche, $this->page_hauteur, $object, $showdetails, $hidefreetext);
    }

    /**
     * Define Array Column Field
     *
     * @param  POReturn			$object    		common object
     * @param  Translate		$outputlangs    langs
     * @param  int			   	$hidedetails	Do not show line details
     * @param  int			   	$hidedesc       Do not show desc
     * @param  int			   	$hideref        Do not show ref
     * @return void
     */
    public function defineColumnField($object, $outputlangs, $hidedetails = 0, $hidedesc = 0, $hideref = 0)
    {
        global $conf, $hookmanager;

        // Default field style for content
        $this->defaultContentsFieldsStyle = array(
            'align' => 'R', // R,C,L
            'padding' => array(1, 0.5, 1, 0.5), // Like css 0 => top , 1 => right, 2 => bottom, 3 => left
        );

        // Default field style for content
        $this->defaultTitlesFieldsStyle = array(
            'align' => 'C', // R,C,L
            'padding' => array(0.5, 0, 0.5, 0), // Like css 0 => top , 1 => right, 2 => bottom, 3 => left
        );

        $rank = 0; // do not use negative rank
        $this->cols['desc'] = array(
            'rank' => $rank,
            'width' => false, // only for desc
            'status' => !$hidedesc,
            'title' => array(
                'textkey' => 'Designation', // use lang key is usefull in somme case with module
                'align' => 'L',
                'padding' => array(0.5, 0.5, 0.5, 0.5), // Like css 0 => top , 1 => right, 2 => bottom, 3 => left
            ),
            'content' => array(
                'align' => 'L',
                'padding' => array(1, 0.5, 1, 1.5), // Like css 0 => top , 1 => right, 2 => bottom, 3 => left
            ),
        );

        $rank = $rank + 10;
        $this->cols['qty'] = array(
            'rank' => $rank,
            'width' => 16, // in mm
            'status' => true,
            'title' => array(
                'textkey' => 'Qty'
            ),
            'content' => array(
                'align' => 'R',
            ),
        );

        $rank = $rank + 10;
        $this->cols['subprice'] = array(
            'rank' => $rank,
            'width' => 19, // in mm
            'status' => true,
            'title' => array(
                'textkey' => 'PriceUHT'
            ),
            'content' => array(
                'align' => 'R',
            ),
        );

        $rank = $rank + 10;
        $this->cols['totalexcltax'] = array(
            'rank' => $rank,
            'width' => 26, // in mm
            'status' => true,
            'title' => array(
                'textkey' => 'TotalHT'
            ),
            'content' => array(
                'align' => 'R',
            ),
        );

        // Add extrafields cols
        if (!empty($object->lines)) {
            $line = reset($object->lines);
            $this->defineColumnExtrafield($line, $outputlangs, $hidedetails);
        }

        $parameters = array(
            'object' => $object,
            'outputlangs' => $outputlangs,
            'hidedetails' => $hidedetails,
            'hidedesc' => $hidedesc,
            'hideref' => $hideref
        );

        $reshook = $hookmanager->executeHooks('defineColumnField', $parameters, $this); // Note that $object may have been modified by hook
        if ($reshook < 0) {
            setEventMessages($hookmanager->error, $hookmanager->errors, 'errors');
        } elseif (empty($reshook)) {
            $this->insertNewColumnDef('totalexcltax', $this->cols['totalexcltax']);
        } else {
            $this->cols = $hookmanager->resArray;
        }
    }

    /**
     * Show table for lines
     *
     * @param  TCPDF		$pdf     		Object PDF
     * @param  string		$tab_top		Top position of table
     * @param  string		$tab_height		Height of table (rectangle)
     * @param  int			$nexY			Y (not used)
     * @param  Translate	$outputlangs	Langs object
     * @param  int			$hidetop		1=Hide top bar of array and title, 0=Hide nothing, -1=Hide only title
     * @param  int			$hidebottom		Hide bottom bar of array
     * @param  POReturn		$object			Object POReturn
     * @param  int			$showaddress	0=No, 1=Yes
     * @return int							bottom position
     */
    protected function _tableau(&$pdf, $tab_top, $tab_height, $nexY, $outputlangs, $hidetop = 0, $hidebottom = 0, $object, $showaddress = 0)
    {
        global $conf;

        // Force to disable hidetop and hidebottom
        $hidebottom = 0;
        if ($hidetop) {
            $hidetop = -1;
        }

        $currency = !empty($object->multicurrency_code) ? $object->multicurrency_code : $conf->currency;
        $default_font_size = pdf_getPDFFontSize($outputlangs);

        // Amount in (at tab_top - 1)
        $pdf->SetTextColor(0, 0, 0);
        $pdf->SetFont('', '', $default_font_size - 2);

        if (empty($hidetop)) {
            $titre = $outputlangs->transnoentities("AmountInCurrency", $outputlangs->transnoentitiesnoconv("Currency".$currency));
            $pdf->SetXY($this->page_largeur - $this->marge_droite - ($pdf->GetStringWidth($titre) + 3), $tab_top - 4);
            $pdf->MultiCell(($pdf->GetStringWidth($titre) + 3), 2, $titre);

            //$conf->global->MAIN_PDF_TITLE_BACKGROUND_COLOR='230,230,230';
            if (getDolGlobalString('MAIN_PDF_TITLE_BACKGROUND_COLOR')) {
                $pdf->SetFillColor(230, 230, 230);
                $pdf->Rect($this->marge_gauche, $tab_top, $this->page_largeur - $this->marge_droite - $this->marge_gauche, 5, 'F');
            }
        }

        $pdf->SetDrawColor(128, 128, 128);
        $pdf->SetFont('', '', $default_font_size - 1);

        // Output Rect
        $this->printRect($pdf, $this->marge_gauche, $tab_top, $this->page_largeur - $this->marge_gauche - $this->marge_droite, $tab_height, $hidetop, $hidebottom); // Rect takes a length in 3rd parameter and 4th parameter

        $this->pdfTabTitles($pdf, $tab_top, $tab_height, $outputlangs, $hidetop);

        if (empty($object->lines)) {
            $pdf->SetFont('', '', $default_font_size - 1);
            $pdf->SetXY($this->marge_gauche + 2, $tab_top + 5);
            $pdf->MultiCell($this->page_largeur - $this->marge_gauche - $this->marge_droite - 4, 4, $outputlangs->transnoentities("NoReturnLines"), 0, 'L');
        } else {
            $pdf->SetFont('', '', $default_font_size - 1);
            $liney = $tab_top + 5;
            
            foreach ($object->lines as $line) {
                // Product description
                $desc = '';
                if (!empty($line->product_ref)) {
                    $desc .= $line->product_ref;
                }
                if (!empty($line->product_label)) {
                    $desc .= ($desc ? ' - ' : '') . $line->product_label;
                }
                if (!empty($line->product_desc)) {
                    $desc .= ($desc ? "\n" : '') . $line->product_desc;
                }
                if (!empty($line->return_reason)) {
                    $desc .= "\nReason: " . $line->return_reason;
                }
                
                $pdf->SetXY($this->marge_gauche + 2, $liney);
                $pdf->MultiCell(60, 4, $desc, 0, 'L');
                
                // Quantity to return
                $pdf->SetXY($this->marge_gauche + 70, $liney);
                $pdf->MultiCell(20, 4, $line->qty_return, 0, 'R');
                
                // Unit price
                $pdf->SetXY($this->marge_gauche + 100, $liney);
                $pdf->MultiCell(30, 4, price($line->price_unit_ht, 0, $outputlangs, 1, -1, -1, $currency), 0, 'R');
                
                // Total
                $pdf->SetXY($this->marge_gauche + 140, $liney);
                $pdf->MultiCell(30, 4, price($line->total_ht, 0, $outputlangs, 1, -1, -1, $currency), 0, 'R');
                
                $liney += 8; // More space for multi-line descriptions
            }
        }

        $nexY = $tab_top + $tab_height;

        return $nexY;
    }

    /**
     * Show total to pay
     *
     * @param  TCPDF		$pdf           	Object PDF
     * @param  POReturn		$object         Object POReturn
     * @param  int			$deja_regle     Montant deja regle
     * @param  int			$posy           Position depart
     * @param  Translate	$outputlangs    Objet langs
     * @param  int			$outputlangsbis Objet langs bis
     * @return int							Position pour suite
     */
    protected function _tableau_tot(&$pdf, $object, $deja_regle, $posy, $outputlangs, $outputlangsbis = null)
    {
        global $conf, $mysoc;

        $sign = 1;

        $default_font_size = pdf_getPDFFontSize($outputlangs);

        $tab2_top = $posy;
        $tab2_hl = 4;
        $pdf->SetFont('', '', $default_font_size - 1);

        // Total table
        $col1x = 120;
        $col2x = 170;
        $largcol2 = ($this->page_largeur - $this->marge_droite - $col2x);

        $useborder = 0;
        $index = 0;

        // Total HT
        $pdf->SetFillColor(255, 255, 255);
        $pdf->SetXY($col1x, $tab2_top + 0);
        $pdf->MultiCell($col2x - $col1x, $tab2_hl, $outputlangs->transnoentities("TotalHT"), 0, 'L', 1);

        $total_ht = ((isModEnabled("multicurrency") && isset($object->multicurrency_tx) && $object->multicurrency_tx != 1) ? $object->multicurrency_total_excltax : $object->total_excltax);
        $pdf->SetXY($col2x, $tab2_top + 0);
        $pdf->MultiCell($largcol2, $tab2_hl, price($sign * ($total_ht + (!empty($object->remise) ? $object->remise : 0)), 0, $outputlangs), 0, 'R', 1);

        // Show VAT by rates and total
        $pdf->SetFillColor(248, 248, 248);

        $total_ttc = ((isModEnabled("multicurrency") && isset($object->multicurrency_tx) && $object->multicurrency_tx != 1) ? $object->multicurrency_total_incltax : $object->total_incltax);

        $this->atleastoneratenotnull = 0;
        if (!getDolGlobalString('MAIN_GENERATE_DOCUMENTS_WITHOUT_VAT') && !getDolGlobalString('MAIN_GENERATE_DOCUMENTS_WITHOUT_VAT_COLUMN')) {
            $tvaisnull = ((!empty($this->tva) && count($this->tva) == 1 && isset($this->tva['0.000']) && is_float($this->tva['0.000'])) ? true : false);
            if (getDolGlobalString('MAIN_GENERATE_DOCUMENTS_WITHOUT_VAT_ISNULL') && $tvaisnull) {
                // Nothing to do
            } else {
                // VAT
                foreach ($this->tva as $tvakey => $tvaval) {
                    if ($tvakey != 0) {
                        // On affiche pas taux 0
                        $this->atleastoneratenotnull++;

                        $index++;
                        $pdf->SetXY($col1x, $tab2_top + $tab2_hl * $index);

                        $tvacompl = '';
                        if (preg_match('/\*/', $tvakey)) {
                            $tvakey = str_replace('*', '', $tvakey);
                            $tvacompl = " (".$outputlangs->transnoentities("NonPercuRecuperable").")";
                        }

                        $totalvat = $outputlangs->transcountrynoentities("TotalVAT", $mysoc->country_code).' ';
                        $totalvat .= vatrate($tvakey, 1).$tvacompl;
                        $pdf->MultiCell($col2x - $col1x, $tab2_hl, $totalvat, 0, 'L', 1);

                        $pdf->SetXY($col2x, $tab2_top + $tab2_hl * $index);
                        $pdf->MultiCell($largcol2, $tab2_hl, price($sign * $tvaval, 0, $outputlangs), 0, 'R', 1);
                    }
                }
            }
        }

        // Total TTC
        $index++;
        $pdf->SetXY($col1x, $tab2_top + $tab2_hl * $index);
        $pdf->SetTextColor(0, 0, 60);
        $pdf->SetFillColor(224, 224, 224);
        $pdf->MultiCell($col2x - $col1x, $tab2_hl, $outputlangs->transnoentities("TotalTTC"), $useborder, 'L', 1);

        $pdf->SetXY($col2x, $tab2_top + $tab2_hl * $index);
        $pdf->MultiCell($largcol2, $tab2_hl, price($sign * $total_ttc, 0, $outputlangs), $useborder, 'R', 1);

        $pdf->SetTextColor(0, 0, 0);

        $creditnoteamount = 0;
        $depositsamount = 0;
        //$creditnoteamount = $object->getSumCreditNotesUsed();
        //$depositsamount = $object->getSumDepositsUsed();
        //print "x".$creditnoteamount."-".$depositsamount;exit;
        $resteapayer = price2num($total_ttc - $deja_regle - $creditnoteamount - $depositsamount, 'MT');

        if (!empty($object->paye)) {
            $resteapayer = 0;
        }

        if ($deja_regle > 0) {
            // Already paid
            $index++;
            $pdf->SetXY($col1x, $tab2_top + $tab2_hl * $index);
            $pdf->MultiCell($col2x - $col1x, $tab2_hl, $outputlangs->transnoentities("AlreadyPaid"), 0, 'L', 0);

            $pdf->SetXY($col2x, $tab2_top + $tab2_hl * $index);
            $pdf->MultiCell($largcol2, $tab2_hl, price($sign * $deja_regle, 0, $outputlangs), 0, 'R', 0);

            // Remain to pay
            $index++;
            $pdf->SetTextColor(0, 0, 60);
            $pdf->SetFillColor(224, 224, 224);
            $pdf->SetXY($col1x, $tab2_top + $tab2_hl * $index);
            $pdf->MultiCell($col2x - $col1x, $tab2_hl, $outputlangs->transnoentities("RemainderToPay"), $useborder, 'L', 1);

            $pdf->SetXY($col2x, $tab2_top + $tab2_hl * $index);
            $pdf->MultiCell($largcol2, $tab2_hl, price($sign * $resteapayer, 0, $outputlangs), $useborder, 'R', 1);

            $pdf->SetFont('', '', $default_font_size - 1);
            $pdf->SetTextColor(0, 0, 0);
        }

        $index++;
        return ($tab2_top + ($tab2_hl * $index));
    }

    /**
     * Show table headers
     *
     * @param  TCPDF		$pdf        Object PDF
     * @param  float		$tab_top    Top position
     * @param  float		$tab_height Height of table
     * @param  Translate	$outputlangs Langs object
     * @param  int			$hidetop    Hide top
     * @return void
     */
    public function pdfTabTitles(&$pdf, $tab_top, $tab_height, $outputlangs, $hidetop = 0)
    {
        global $conf;

        $default_font_size = pdf_getPDFFontSize($outputlangs);

        // Column headers
        if (empty($hidetop)) {
            $pdf->SetDrawColor(128, 128, 128);
            $pdf->SetFont('', 'B', $default_font_size - 1);

            // Description
            $pdf->SetXY($this->marge_gauche + 2, $tab_top + 1);
            $pdf->MultiCell(60, 3, $outputlangs->transnoentities("Description"), 0, 'L');

            // Quantity
            $pdf->SetXY($this->marge_gauche + 70, $tab_top + 1);
            $pdf->MultiCell(20, 3, $outputlangs->transnoentities("Qty"), 0, 'R');

            // Unit price
            $pdf->SetXY($this->marge_gauche + 100, $tab_top + 1);
            $pdf->MultiCell(30, 3, $outputlangs->transnoentities("PriceUHT"), 0, 'R');

            // Total
            $pdf->SetXY($this->marge_gauche + 140, $tab_top + 1);
            $pdf->MultiCell(30, 3, $outputlangs->transnoentities("TotalHT"), 0, 'R');

            $pdf->line($this->marge_gauche, $tab_top + 5, $this->page_largeur - $this->marge_droite, $tab_top + 5);
        }
    }

    /**
     * Show rectangle
     *
     * @param  TCPDF		$pdf        Object PDF
     * @param  float		$x          X position
     * @param  float		$y          Y position
     * @param  float		$l          Width
     * @param  float		$h          Height
     * @param  int			$hidetop    Hide top
     * @param  int			$hidebottom Hide bottom
     * @return void
     */
    public function printRect($pdf, $x, $y, $l, $h, $hidetop = 0, $hidebottom = 0)
    {
        if (empty($hidetop) || $hidetop == -1) {
            $pdf->line($x, $y, $x + $l, $y);
        }
        $pdf->line($x + $l, $y, $x + $l, $y + $h);
        if (empty($hidebottom)) {
            $pdf->line($x + $l, $y + $h, $x, $y + $h);
        }
        $pdf->line($x, $y + $h, $x, $y);
    }
}
