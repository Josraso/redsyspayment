<?php
/* Copyright (C) 2024
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file       lib/redsyspayment.lib.php
 * \ingroup    redsyspayment
 * \brief      Library files with common functions for RedsysPayment
 */

/**
 * Prepare admin pages header
 *
 * @return array
 */
function redsyspaymentAdminPrepareHead()
{
    global $langs, $conf;

    $langs->load("redsyspayment@redsyspayment");

    $h = 0;
    $head = array();

    $head[$h][0] = dol_buildpath("/redsyspayment/admin/setup.php", 1);
    $head[$h][1] = $langs->trans("Settings");
    $head[$h][2] = 'settings';
    $h++;

    /*
    $head[$h][0] = dol_buildpath("/redsyspayment/admin/myobject_extrafields.php", 1);
    $head[$h][1] = $langs->trans("ExtraFields");
    $head[$h][2] = 'myobject_extrafields';
    $h++;
    */

    $head[$h][0] = dol_buildpath("/redsyspayment/admin/about.php", 1);
    $head[$h][1] = $langs->trans("About");
    $head[$h][2] = 'about';
    $h++;

    // Show more tabs from modules
    // Entries must be declared in modules descriptor with line
    //$this->tabs = array(
    //  'entity:+tabname:Title:@redsyspayment:/redsyspayment/mypage.php?id=__ID__'
    //); // to add new tab
    //$this->tabs = array(
    //  'entity:-tabname:Title:@redsyspayment:/redsyspayment/mypage.php?id=__ID__'
    //); // to remove a tab
    complete_head_from_modules($conf, $langs, null, $head, $h, 'redsyspayment@redsyspayment');

    complete_head_from_modules($conf, $langs, null, $head, $h, 'redsyspayment@redsyspayment', 'remove');

    return $head;
}


/**
 * Return array of tabs to used on pages for third parties cards.
 *
 * @param 	Object	$object		Object for tabs
 * @return 	array				Array of tabs
 */
function redsyspayment_prepare_head($object)
{
    global $db, $langs, $conf;

    $h = 0;
    $head = array();

    $head[$h][0] = dol_buildpath('/redsyspayment/redsyspayment_card.php', 1).'?id='.$object->id;
    $head[$h][1] = $langs->trans("Card");
    $head[$h][2] = 'card';
    $h++;

    if (isset($object->fields['note_public']) || isset($object->fields['note_private'])) {
        $nbNote = 0;
        if (!empty($object->note_private)) {
            $nbNote++;
        }
        if (!empty($object->note_public)) {
            $nbNote++;
        }
        $head[$h][0] = dol_buildpath('/redsyspayment/redsyspayment_note.php', 1).'?id='.$object->id;
        $head[$h][1] = $langs->trans('Notes');
        if ($nbNote > 0) {
            $head[$h][1] .= (empty($conf->global->MAIN_OPTIMIZEFORTEXTBROWSER) ? '<span class="badge marginleftonlyshort">'.$nbNote.'</span>' : '');
        }
        $head[$h][2] = 'note';
        $h++;
    }

    require_once DOL_DOCUMENT_ROOT.'/core/lib/files.lib.php';
    require_once DOL_DOCUMENT_ROOT.'/core/class/link.class.php';
    $upload_dir = $conf->redsyspayment->dir_output."/redsyspayment/".dol_sanitizeFileName($object->ref);
    $nbFiles = count(dol_dir_list($upload_dir, 'files', 0, '', '(\.meta|_preview.*\.png)$'));
    $nbLinks = Link::count($db, $object->element, $object->id);
    $head[$h][0] = dol_buildpath("/redsyspayment/redsyspayment_document.php", 1).'?id='.$object->id;
    $head[$h][1] = $langs->trans('Documents');
    if (($nbFiles + $nbLinks) > 0) {
        $head[$h][1] .= '<span class="badge marginleftonlyshort">'.($nbFiles + $nbLinks).'</span>';
    }
    $head[$h][2] = 'document';
    $h++;

    $head[$h][0] = dol_buildpath("/redsyspayment/redsyspayment_agenda.php", 1).'?id='.$object->id;
    $head[$h][1] = $langs->trans("Events");
    $head[$h][2] = 'agenda';
    $h++;

    // Show more tabs from modules
    // Entries must be declared in modules descriptor with line
    //$this->tabs = array(
    //  'entity:+tabname:Title:@redsyspayment:/redsyspayment/mypage.php?id=__ID__'
    //); // to add new tab
    //$this->tabs = array(
    //  'entity:-tabname:Title:@redsyspayment:/redsyspayment/mypage.php?id=__ID__'
    //); // to remove a tab
    complete_head_from_modules($conf, $langs, $object, $head, $h, 'redsyspayment@redsyspayment');

    complete_head_from_modules($conf, $langs, $object, $head, $h, 'redsyspayment@redsyspayment', 'remove');

    return $head;
}


/**
 * Check if Redsys module is properly configured
 *
 * @return bool
 */
function redsys_is_configured()
{
    global $conf;

    return (!empty($conf->global->REDSYS_MERCHANT_CODE) && 
            !empty($conf->global->REDSYS_SECRET_KEY) && 
            !empty($conf->global->REDSYS_MERCHANT_NAME));
}


/**
 * Get Redsys payment status description from code
 *
 * @param   string  $code   Response code from Redsys
 * @return  string          Status description
 */
function redsys_get_status_description($code)
{
    global $langs;
    
    $langs->load("redsyspayment@redsyspayment");
    
    $code = intval($code);

    if ($code >= 0 && $code <= 99) {
        return $langs->trans("RedsysStatusAuthorized");
    } elseif ($code >= 900 && $code <= 999) {
        switch ($code) {
            case 913:
                return $langs->trans("RedsysStatusDuplicateOrder");
            case 944:
                return $langs->trans("RedsysStatusIncorrectSession");
            case 950:
                return $langs->trans("RedsysStatusRefundNotAllowed");
            default:
                return $langs->trans("RedsysStatusDenied");
        }
    } else {
        switch ($code) {
            case 101:
                return $langs->trans("RedsysStatusCardExpired");
            case 102:
                return $langs->trans("RedsysStatusCardSuspicious");
            case 106:
                return $langs->trans("RedsysStatusPinTriesExceeded");
            case 125:
                return $langs->trans("RedsysStatusCardNotEffective");
            case 129:
                return $langs->trans("RedsysStatusIncorrectCVV");
            case 180:
                return $langs->trans("RedsysStatusCardNotAccepted");
            case 184:
                return $langs->trans("RedsysStatusAuthenticationError");
            case 190:
                return $langs->trans("RedsysStatusDeniedByIssuer");
            case 191:
                return $langs->trans("RedsysStatusIncorrectExpiry");
            default:
                return $langs->trans("RedsysStatusDenied") . ' - ' . $langs->trans("Code") . ': ' . $code;
        }
    }
}


/**
 * Format amount for Redsys (multiply by 100 and convert to integer)
 *
 * @param   float   $amount     Amount in euros
 * @return  int                 Amount in cents
 */
function redsys_format_amount($amount)
{
    return intval(round($amount * 100));
}


/**
 * Parse amount from Redsys (divide by 100)
 *
 * @param   int     $amount_cents   Amount in cents
 * @return  float                   Amount in euros
 */
function redsys_parse_amount($amount_cents)
{
    return floatval($amount_cents) / 100;
}


/**
 * Generate a unique order reference
 *
 * @param   int     $invoice_id     Invoice ID
 * @return  string                  Order reference
 */
function redsys_generate_order_reference($invoice_id)
{
    return $invoice_id . '_' . date('ymdHis') . '_' . mt_rand(1000, 9999);
}


/**
 * Validate Redsys signature
 *
 * @param   string  $merchant_parameters   Merchant parameters
 * @param   string  $signature             Signature to validate
 * @param   string  $secret_key            Secret key
 * @return  bool                           True if signature is valid
 */
function redsys_validate_signature($merchant_parameters, $signature, $secret_key)
{
    require_once DOL_DOCUMENT_ROOT.'/redsyspayment/lib/apiRedsys.php';
    
    $miObj = new RedsysAPI;
    $calculated_signature = $miObj->createMerchantSignatureNotif($secret_key, $merchant_parameters);
    
    return ($calculated_signature === $signature);
}


/**
 * Get payment requests for an invoice
 *
 * @param   int     $invoice_id     Invoice ID
 * @return  array                   Array of payment requests
 */
function redsys_get_payment_requests($invoice_id)
{
    global $db;
    
    $requests = array();
    
    $sql = "SELECT * FROM " . MAIN_DB_PREFIX . "redsys_payment_requests ";
    $sql .= "WHERE invoice_id = " . intval($invoice_id);
    $sql .= " ORDER BY created_at DESC";
    
    $result = $db->query($sql);
    
    if ($result) {
        while ($obj = $db->fetch_object($result)) {
            $requests[] = $obj;
        }
    }
    
    return $requests;
}


/**
 * Clean expired payment requests (older than 24 hours)
 *
 * @return  int     Number of cleaned requests
 */
function redsys_clean_expired_requests()
{
    global $db;
    
    $sql = "DELETE FROM " . MAIN_DB_PREFIX . "redsys_payment_requests ";
    $sql .= "WHERE status = 'pending' ";
    $sql .= "AND created_at < '" . $db->idate(dol_now() - 86400) . "'"; // 24 hours ago
    
    $result = $db->query($sql);
    
    if ($result) {
        return $db->affected_rows($result);
    }
    
    return 0;
}


/**
 * Get Redsys test cards for documentation
 *
 * @return  array   Array of test cards
 */
function redsys_get_test_cards()
{
    return array(
        'visa' => array(
            'number' => '4548 8120 4940 0004',
            'cvv' => '123',
            'expiry' => '12/20'
        ),
        'mastercard' => array(
            'number' => '5453 0100 0000 0070',
            'cvv' => '123',
            'expiry' => '12/20'
        ),
        'amex' => array(
            'number' => '3740 0000 0000 002',
            'cvv' => '1234',
            'expiry' => '12/20'
        )
    );
}


/**
 * Log Redsys transaction
 *
 * @param   string  $level      Log level (info, warning, error)
 * @param   string  $message    Log message
 * @param   array   $context    Additional context data
 * @return  void
 */
function redsys_log($level, $message, $context = array())
{
    global $conf;
    
    if (!empty($conf->global->REDSYS_ENABLE_LOGGING)) {
        $log_message = 'REDSYS: ' . $message;
        if (!empty($context)) {
            $log_message .= ' - Context: ' . json_encode($context);
        }
        
        dol_syslog($log_message, constant('LOG_' . strtoupper($level)));
    }
}