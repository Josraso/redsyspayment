<?php
/* Copyright (C) 2024
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file       class/redsys.class.php
 * \ingroup    redsyspayment
 * \brief      This file is a CRUD class file for Redsys (Create/Read/Update/Delete)
 */

// Put here all includes required by your class file
require_once DOL_DOCUMENT_ROOT.'/core/class/commonobject.class.php';
require_once DOL_DOCUMENT_ROOT.'/compta/facture/class/facture.class.php';
require_once DOL_DOCUMENT_ROOT.'/compta/paiement/class/paiement.class.php';
require_once DOL_DOCUMENT_ROOT.'/compta/bank/class/account.class.php';

/**
 * Class for Redsys
 */
class Redsys extends CommonObject
{
    /**
     * @var string ID to identify managed object.
     */
    public $element = 'redsys';

    /**
     * @var string Name of table without prefix where object is stored. This is also the key used for extrafields management.
     */
    public $table_element = 'redsys_payment_requests';

    /**
     * @var int  Does this object support multicompany module ?
     * 0=No test on entity, 1=Test with field entity, 'field@table'=Test with link by field@table
     */
    public $ismultientitymanaged = 0;

    /**
     * @var int  Does object support extrafields ? 0=No, 1=Yes
     */
    public $isextrafieldmanaged = 0;

    /**
     * @var string String with name of icon for redsys. Must be the part after the 'object_' into object_redsys.png
     */
    public $picto = 'payment';

    private $merchant_code;
    private $secret_key;
    private $terminal;
    private $currency;
    private $test_mode;
    private $merchant_name;

    /**
     * Constructor
     *
     * @param DoliDb $db Database handler
     */
    public function __construct($db)
    {
        global $conf, $langs;

        $this->db = $db;

        if (empty($conf->global->REDSYS_MERCHANT_CODE)) {
            $this->errors[] = $langs->trans('RedsysConfigurationMissing');
            return;
        }

        $this->merchant_code = $conf->global->REDSYS_MERCHANT_CODE;
        $this->secret_key = $conf->global->REDSYS_SECRET_KEY;
        $this->terminal = $conf->global->REDSYS_TERMINAL ?: '1';
        $this->currency = $conf->global->REDSYS_CURRENCY ?: '978';
        $this->test_mode = $conf->global->REDSYS_TEST_MODE;
        $this->merchant_name = $conf->global->REDSYS_MERCHANT_NAME;

        if (isModEnabled('redsyspayment')) {
            $this->enabled = 1;
        }
    }

    /**
     * Generate payment link for invoice
     *
     * @param   Facture $invoice    Invoice object
     * @param   float   $amount     Amount to pay (if different from invoice total)
     * @return  string              Payment URL or false if error
     */
    public function generatePaymentLink($invoice, $amount = null)
    {
        global $conf, $dolibarr_main_url_root;

        if (!$invoice || !$invoice->id) {
            $this->errors[] = 'Invalid invoice';
            return false;
        }

        // Include Redsys API
        require_once DOL_DOCUMENT_ROOT.'/custom/redsyspayment/lib/apiRedsys.php';

        $miObj = new RedsysAPI;

        // Generate unique order reference
        $order = $invoice->id . '_' . date('ymdHis') . '_' . mt_rand(1000, 9999);
        
        // Calculate amount in cents
        $total_amount = $amount ? $amount : $invoice->total_ttc;
        $amount_cents = intval($total_amount * 100);

        // Generate URLs
        $base_url = $dolibarr_main_url_root . '/custom/redsyspayment';
        $url_ok = $base_url . '/payment_ok.php?invoice=' . $invoice->id;
        $url_ko = $base_url . '/payment_ko.php?invoice=' . $invoice->id;
        $url_merchant = $base_url . '/payment_notify.php';

        // Payment gateway URL
        $url_tpv = $this->test_mode ? 
            'https://sis-t.redsys.es:25443/sis/realizarPago' : 
            'https://sis.redsys.es/sis/realizarPago';

        // Set Redsys parameters
        $miObj->setParameter("DS_MERCHANT_AMOUNT", $amount_cents);
        $miObj->setParameter("DS_MERCHANT_CURRENCY", $this->currency);
        $miObj->setParameter("DS_MERCHANT_ORDER", $order);
        $miObj->setParameter("DS_MERCHANT_MERCHANTCODE", $this->merchant_code);
        $miObj->setParameter("DS_MERCHANT_TERMINAL", $this->terminal);
        $miObj->setParameter("DS_MERCHANT_TRANSACTIONTYPE", '0');
        $miObj->setParameter("DS_MERCHANT_MERCHANTURL", $url_merchant);
        $miObj->setParameter("DS_MERCHANT_URLOK", $url_ok);
        $miObj->setParameter("DS_MERCHANT_URLKO", $url_ko);
        $miObj->setParameter("DS_MERCHANT_MERCHANTNAME", $this->merchant_name);
        $miObj->setParameter("DS_MERCHANT_CONSUMERLANGUAGE", '1');
        $miObj->setParameter("DS_MERCHANT_PRODUCTDESCRIPTION", 'Factura ' . $invoice->ref);

        // Generate parameters and signature
        $params = $miObj->createMerchantParameters();
        $signature = $miObj->createMerchantSignature($this->secret_key);

        // Generate payment token
        $payment_token = md5($order . $this->secret_key . time());

        // Save payment request to database
        if ($this->savePaymentRequest($invoice->id, $order, $payment_token, $params, $signature, $total_amount)) {
            // Return payment form URL
            return $base_url . '/payment_form.php?token=' . $payment_token;
        }

        return false;
    }

    /**
     * Process payment response from Redsys
     *
     * @param   array   $response_data  Response data from Redsys
     * @return  boolean                 True if payment successful, false otherwise
     */
    public function processPaymentResponse($response_data)
    {
        global $user;

        if (!isset($response_data['Ds_MerchantParameters']) || !isset($response_data['Ds_Signature'])) {
            $this->errors[] = 'Invalid response parameters';
            return false;
        }

        // Include Redsys API
        require_once DOL_DOCUMENT_ROOT.'/custom/redsyspayment/lib/apiRedsys.php';

        $miObj = new RedsysAPI;

        try {
            // Decode merchant parameters
            $decodec = $miObj->decodeMerchantParameters($response_data['Ds_MerchantParameters']);
            
            // Create signature for verification
            $kc = $miObj->createMerchantSignatureNotif($this->secret_key, $response_data['Ds_MerchantParameters']);

            // Verify signature
            if ($kc === $response_data['Ds_Signature']) {
                $order = $miObj->getParameter('DS_ORDER');
                $response_code = $miObj->getParameter('DS_RESPONSE');
                $auth_code = $miObj->getParameter('DS_AUTHORISATIONCODE');
                $amount = floatval($miObj->getParameter('DS_AMOUNT')) / 100;

                // Payment successful (response codes 0000-0099)
                if (intval($response_code) >= 0 && intval($response_code) <= 99) {
                    return $this->markInvoiceAsPaid($order, $response_code, $auth_code, $amount);
                } else {
                    $this->errors[] = 'Payment failed with code: ' . $response_code;
                    return false;
                }
            } else {
                $this->errors[] = 'Invalid signature verification';
                return false;
            }
        } catch (Exception $e) {
            $this->errors[] = 'Error processing payment: ' . $e->getMessage();
            return false;
        }
    }

    /**
     * Mark invoice as paid
     *
     * @param   string  $order          Order reference
     * @param   string  $response_code  Redsys response code
     * @param   string  $auth_code      Authorization code
     * @param   float   $amount         Payment amount
     * @return  boolean                 True if successful, false otherwise
     */
    private function markInvoiceAsPaid($order, $response_code, $auth_code, $amount)
    {
        global $user;

        // Extract invoice ID from order reference
        $order_parts = explode('_', $order);
        $invoice_id = intval($order_parts[0]);

        if (!$invoice_id) {
            $this->errors[] = 'Invalid invoice ID in order reference';
            return false;
        }

        // Load invoice
        $invoice = new Facture($this->db);
        $result = $invoice->fetch($invoice_id);

        if ($result <= 0) {
            $this->errors[] = 'Invoice not found';
            return false;
        }

        // Check if invoice is in correct status
        if ($invoice->statut != Facture::STATUS_VALIDATED) {
            $this->errors[] = 'Invoice is not in validated status';
            return false;
        }

        // Check if already paid
        if ($invoice->paye) {
            $this->errors[] = 'Invoice already paid';
            return false;
        }

        // Create payment
        $payment = new Paiement($this->db);
        $payment->datepaye = dol_now();
        $payment->amounts = array($invoice->id => $amount);
        $payment->paiementid = $this->getRedsysPaymentTypeId();
        $payment->num_paiement = $order;
        $payment->note = 'Pago automático vía Redsys - Código autorización: ' . $auth_code . ' - Código respuesta: ' . $response_code;

        $this->db->begin();

        $payment_id = $payment->create($user);

        if ($payment_id > 0) {
            // Add payment to bank if configured
            $bank_account_id = $this->getDefaultBankAccount();
            if ($bank_account_id > 0) {
                $payment->addPaymentToBank($user, 'CHQ', '', '', '', '', $bank_account_id);
            }

            // Mark invoice as paid
            $result = $invoice->set_paid($user);

            if ($result > 0) {
                // Update payment request status
                $this->updatePaymentRequestStatus($order, 'paid', $payment_id);
                
                $this->db->commit();
                return true;
            } else {
                $this->errors[] = 'Error marking invoice as paid';
                $this->db->rollback();
                return false;
            }
        } else {
            $this->errors[] = 'Error creating payment record';
            $this->db->rollback();
            return false;
        }
    }

    /**
     * Save payment request to database
     *
     * @param   int     $invoice_id     Invoice ID
     * @param   string  $order          Order reference
     * @param   string  $token          Payment token
     * @param   string  $params         Merchant parameters
     * @param   string  $signature      Payment signature
     * @param   float   $amount         Payment amount
     * @return  boolean                 True if successful, false otherwise
     */
    private function savePaymentRequest($invoice_id, $order, $token, $params, $signature, $amount)
    {
        $sql = "INSERT INTO " . MAIN_DB_PREFIX . "redsys_payment_requests ";
        $sql .= "(invoice_id, order_ref, token, merchant_parameters, signature, amount, status, created_at) ";
        $sql .= "VALUES (";
        $sql .= intval($invoice_id) . ", ";
        $sql .= "'" . $this->db->escape($order) . "', ";
        $sql .= "'" . $this->db->escape($token) . "', ";
        $sql .= "'" . $this->db->escape($params) . "', ";
        $sql .= "'" . $this->db->escape($signature) . "', ";
        $sql .= floatval($amount) . ", ";
        $sql .= "'pending', ";
        $sql .= "'" . $this->db->idate(dol_now()) . "'";
        $sql .= ")";

        $result = $this->db->query($sql);

        if (!$result) {
            $this->errors[] = 'Error saving payment request: ' . $this->db->lasterror();
            return false;
        }

        return true;
    }

    /**
     * Get payment request by token
     *
     * @param   string  $token  Payment token
     * @return  array|false     Payment request data or false if not found
     */
    public function getPaymentRequestByToken($token)
    {
        $sql = "SELECT * FROM " . MAIN_DB_PREFIX . "redsys_payment_requests ";
        $sql .= "WHERE token = '" . $this->db->escape($token) . "'";
        $sql .= " AND status = 'pending'";

        $result = $this->db->query($sql);

        if ($result && $this->db->num_rows($result)) {
            return $this->db->fetch_assoc($result);
        }

        return false;
    }

    /**
     * Update payment request status
     *
     * @param   string  $order          Order reference
     * @param   string  $status         New status
     * @param   int     $payment_id     Payment ID (optional)
     * @return  boolean                 True if successful, false otherwise
     */
    private function updatePaymentRequestStatus($order, $status, $payment_id = 0)
    {
        $sql = "UPDATE " . MAIN_DB_PREFIX . "redsys_payment_requests ";
        $sql .= "SET status = '" . $this->db->escape($status) . "'";
        if ($payment_id > 0) {
            $sql .= ", payment_id = " . intval($payment_id);
        }
        $sql .= ", updated_at = '" . $this->db->idate(dol_now()) . "'";
        $sql .= " WHERE order_ref = '" . $this->db->escape($order) . "'";

        return $this->db->query($sql);
    }

    /**
     * Get Redsys payment type ID
     *
     * @return  int     Payment type ID
     */
    private function getRedsysPaymentTypeId()
    {
        // Try to find existing Redsys payment type
        $sql = "SELECT rowid FROM " . MAIN_DB_PREFIX . "c_paiement ";
        $sql .= "WHERE code = 'REDSYS' AND active = 1";

        $result = $this->db->query($sql);

        if ($result && $this->db->num_rows($result)) {
            $obj = $this->db->fetch_object($result);
            return $obj->rowid;
        }

        // Create Redsys payment type if it doesn't exist
        $sql = "INSERT INTO " . MAIN_DB_PREFIX . "c_paiement ";
        $sql .= "(code, libelle, type, active) ";
        $sql .= "VALUES ('REDSYS', 'Redsys', 2, 1)";

        if ($this->db->query($sql)) {
            return $this->db->last_insert_id(MAIN_DB_PREFIX . "c_paiement");
        }

        // Default to credit card payment type (usually ID 6)
        return 6;
    }

    /**
     * Get default bank account for payments
     *
     * @return  int     Bank account ID or 0 if not configured
     */
    private function getDefaultBankAccount()
    {
        global $conf;

        // Try to get from configuration
        if (!empty($conf->global->REDSYS_BANK_ACCOUNT_ID)) {
            return intval($conf->global->REDSYS_BANK_ACCOUNT_ID);
        }

        // Get first active bank account
        $sql = "SELECT rowid FROM " . MAIN_DB_PREFIX . "bank_account ";
        $sql .= "WHERE clos = 0 AND entity IN (" . getEntity('bank_account') . ")";
        $sql .= " ORDER BY rowid ASC LIMIT 1";

        $result = $this->db->query($sql);

        if ($result && $this->db->num_rows($result)) {
            $obj = $this->db->fetch_object($result);
            return $obj->rowid;
        }

        return 0;
    }

    /**
     * Get payment gateway URL
     *
     * @return  string  Gateway URL
     */
    public function getPaymentGatewayUrl()
    {
        return $this->test_mode ? 
            'https://sis-t.redsys.es:25443/sis/realizarPago' : 
            'https://sis.redsys.es/sis/realizarPago';
    }

    /**
     * Validate configuration
     *
     * @return  boolean True if configuration is valid, false otherwise
     */
    public function validateConfiguration()
    {
        if (empty($this->merchant_code)) {
            $this->errors[] = 'Merchant code is required';
            return false;
        }

        if (empty($this->secret_key)) {
            $this->errors[] = 'Secret key is required';
            return false;
        }

        if (empty($this->merchant_name)) {
            $this->errors[] = 'Merchant name is required';
            return false;
        }

        return true;
    }

    /**
     * Get payment status from response code
     *
     * @param   string  $code   Response code
     * @return  string          Status description
     */
    public static function getPaymentStatusFromCode($code)
    {
        $code = intval($code);

        if ($code >= 0 && $code <= 99) {
            return 'Autorizada';
        } elseif ($code >= 900 && $code <= 999) {
            switch ($code) {
                case 913:
                    return 'Pedido repetido';
                case 944:
                    return 'Sesión incorrecta';
                case 950:
                    return 'Operación de devolución no permitida';
                default:
                    return 'Denegada';
            }
        } else {
            switch ($code) {
                case 101:
                    return 'Tarjeta caducada';
                case 102:
                    return 'Tarjeta en excepción transitoria o bajo sospecha de fraude';
                case 106:
                    return 'Intentos de PIN excedidos';
                case 125:
                    return 'Tarjeta no efectiva';
                case 129:
                    return 'Código de seguridad (CVV2/CVC2) incorrecto';
                case 180:
                    return 'Tarjeta ajena al servicio';
                case 184:
                    return 'Error en la autenticación del titular';
                case 190:
                    return 'Denegación del emisor sin especificar motivo';
                case 191:
                    return 'Fecha de caducidad errónea';
                default:
                    return 'Denegada - Código: ' . $code;
            }
        }
    }
}