<?php
/* payment_notify.php - Webhook Redsys CORREGIDO */

// Configuración básica
error_reporting(0);
ini_set('display_errors', 0);

// Log file para debug
$log_file = __DIR__ . '/redsys_notifications.log';

function writeLog($message, $data = null) {
    global $log_file;
    $timestamp = date('Y-m-d H:i:s');
    $log_entry = "[$timestamp] $message";
    if ($data) {
        $log_entry .= " - " . json_encode($data);
    }
    file_put_contents($log_file, $log_entry . "\n", FILE_APPEND);
}

writeLog("=== NOTIFICATION RECEIVED ===", $_POST);

// Cargar configuración de Dolibarr
$config_file = '../../conf/conf.php';
if (!file_exists($config_file)) {
    $config_file = '../../../conf/conf.php';
}

if (!file_exists($config_file)) {
    writeLog("ERROR: Config file not found");
    http_response_code(500);
    exit("Configuration error");
}

include $config_file;

// Conectar a base de datos
try {
    $pdo = new PDO("mysql:host={$dolibarr_main_db_host};dbname={$dolibarr_main_db_name};charset=utf8", 
                   $dolibarr_main_db_user, 
                   $dolibarr_main_db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $prefix = $dolibarr_main_db_prefix ?? 'llx_';
    
} catch (PDOException $e) {
    writeLog("ERROR: Database connection failed", $e->getMessage());
    http_response_code(500);
    exit("Database error");
}

// Verificar método POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    writeLog("ERROR: Invalid method", $_SERVER['REQUEST_METHOD']);
    http_response_code(405);
    exit("Method not allowed");
}

// Obtener parámetros POST
$version = $_POST['Ds_SignatureVersion'] ?? '';
$params = $_POST['Ds_MerchantParameters'] ?? '';
$signature_received = $_POST['Ds_Signature'] ?? '';

if (empty($params) || empty($signature_received)) {
    writeLog("ERROR: Missing parameters");
    http_response_code(400);
    exit("Missing parameters");
}

// Obtener configuración de Redsys
try {
    $stmt = $pdo->prepare("SELECT value FROM {$prefix}const WHERE name = 'REDSYS_SECRET_KEY'");
    $stmt->execute();
    $secret_key = $stmt->fetchColumn();
    
    // Si está en modo test, usar clave de pruebas
    $stmt = $pdo->prepare("SELECT value FROM {$prefix}const WHERE name = 'REDSYS_TEST_MODE'");
    $stmt->execute();
    $test_mode = $stmt->fetchColumn();
    
    if ($test_mode == '1') {
        $secret_key = 'sq7HjrUOBfKmC576ILgskD5srU870gJ7';
    }
    
} catch (PDOException $e) {
    writeLog("ERROR: Getting config", $e->getMessage());
    http_response_code(500);
    exit("Configuration error");
}

// Incluir API de Redsys
require_once __DIR__ . '/lib/apiRedsys.php';

$redsys = new RedsysAPI;

try {
    // Decodificar parámetros
    $decodec = $redsys->decodeMerchantParameters($params);
    writeLog("Decoded parameters", $decodec);
    
    // Verificar firma
    $firma_calculada = $redsys->createMerchantSignatureNotif($secret_key, $params);
    
    if ($firma_calculada !== $signature_received) {
        writeLog("ERROR: Invalid signature", [
            'received' => $signature_received, 
            'calculated' => $firma_calculada
        ]);
        http_response_code(400);
        exit("Invalid signature");
    }
    
    // Obtener datos de la respuesta
    $Ds_Order = $redsys->getParameter('Ds_Order');
    $Ds_Response = $redsys->getParameter('Ds_Response');
    $Ds_Amount = $redsys->getParameter('Ds_Amount');
    $Ds_AuthorisationCode = $redsys->getParameter('Ds_AuthorisationCode');
    $Ds_Card_Number = $redsys->getParameter('Ds_Card_Number');
    
    writeLog("Payment notification", [
        'order' => $Ds_Order,
        'response' => $Ds_Response,
        'amount' => $Ds_Amount,
        'auth' => $Ds_AuthorisationCode
    ]);
    
    // Extraer invoice_id del order
    $invoice_id = intval(substr($Ds_Order, 0, 4));
    
    if (!$invoice_id) {
        writeLog("ERROR: Invalid invoice ID in order", $Ds_Order);
        http_response_code(400);
        exit("Invalid order");
    }
    
    // Verificar si el pago fue exitoso
    $response_code = intval($Ds_Response);
    $payment_status = ($response_code >= 0 && $response_code <= 99) ? 'paid' : 'rejected';
    $amount_euros = floatval($Ds_Amount) / 100;
    
// Actualizar registro de pago existente o crear uno nuevo
try {
    // Primero intentar actualizar el registro existente
    $stmt = $pdo->prepare("
        UPDATE {$prefix}redsys_payment_requests 
        SET status = ?,
            response_code = ?,
            auth_code = ?,
            card_number = ?,
            payment_date = NOW(),
            updated_at = NOW()
        WHERE order_ref = ?
    ");
    
    $result = $stmt->execute([
        $payment_status,
        $Ds_Response,
        $Ds_AuthorisationCode,
        $Ds_Card_Number,
        $Ds_Order
    ]);
    
    // Si no se actualizó ningún registro (no existía), crear uno nuevo
    if ($stmt->rowCount() == 0) {
        $stmt = $pdo->prepare("
            INSERT INTO {$prefix}redsys_payment_requests 
            (invoice_id, order_ref, amount, status, response_code, auth_code, card_number, payment_date, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
        ");
        
        $stmt->execute([
            $invoice_id,
            $Ds_Order,
            $amount_euros,
            $payment_status,
            $Ds_Response,
            $Ds_AuthorisationCode,
            $Ds_Card_Number
        ]);
        
        writeLog("Payment record created", ['status' => $payment_status, 'invoice' => $invoice_id]);
    } else {
        writeLog("Payment record updated", ['status' => $payment_status, 'invoice' => $invoice_id]);
    }
    
} catch (Exception $e) {
    writeLog("ERROR: Saving/updating payment record", $e->getMessage());
}
    // Si el pago fue exitoso, marcar factura como pagada
    if ($response_code >= 0 && $response_code <= 99) {
        
        // Obtener datos de la factura
        $stmt = $pdo->prepare("
            SELECT f.rowid as id, f.ref, f.paye, s.nom as client_name 
            FROM {$prefix}facture f
            LEFT JOIN {$prefix}societe s ON f.fk_soc = s.rowid
            WHERE f.rowid = ?
        ");
        $stmt->execute([$invoice_id]);
        $invoice = $stmt->fetch(PDO::FETCH_ASSOC);
        
        writeLog("Invoice found", $invoice);
        
        if ($invoice && $invoice['paye'] == 0) {
            
            $pdo->beginTransaction();
            
            try {
                // Obtener ID del tipo de pago tarjeta
                $stmt = $pdo->prepare("SELECT id FROM {$prefix}c_paiement WHERE code = 'CB' LIMIT 1");
                $stmt->execute();
                $payment_type_id = $stmt->fetchColumn();
                
                if (!$payment_type_id) {
                    // Si no existe, usar el ID 6 (típicamente Credit Card)
                    $payment_type_id = 6;
                }
                
                writeLog("Payment type ID", $payment_type_id);
                
                // Crear registro de pago
                $payment_ref = 'REDSYS-' . $Ds_Order;
                $note = "Pago Redsys - Auth: {$Ds_AuthorisationCode} - Tarjeta: {$Ds_Card_Number}";
                
                $stmt = $pdo->prepare("
                    INSERT INTO {$prefix}paiement 
                    (entity, ref, datec, datep, amount, fk_paiement, num_paiement, note, fk_user_creat) 
                    VALUES (1, ?, NOW(), NOW(), ?, ?, ?, ?, 1)
                ");
                
                $stmt->execute([
                    $payment_ref,
                    $amount_euros,
                    $payment_type_id,
                    $Ds_Order,
                    $note
                ]);
                
                $payment_id = $pdo->lastInsertId();
                writeLog("Payment created", ['id' => $payment_id]);
                
                // Relacionar pago con factura
                $stmt = $pdo->prepare("
                    INSERT INTO {$prefix}paiement_facture 
                    (fk_paiement, fk_facture, amount) 
                    VALUES (?, ?, ?)
                ");
                $stmt->execute([$payment_id, $invoice_id, $amount_euros]);
                writeLog("Payment linked to invoice");
                
                // Marcar factura como pagada
                $stmt = $pdo->prepare("
                    UPDATE {$prefix}facture 
                    SET paye = 1, fk_statut = 2 
                    WHERE rowid = ?
                ");
                $stmt->execute([$invoice_id]);
                writeLog("Invoice marked as paid");
                
                // Intentar añadir a cuenta bancaria
                try {
                    $stmt = $pdo->prepare("SELECT value FROM {$prefix}const WHERE name = 'REDSYS_BANK_ACCOUNT_ID'");
                    $stmt->execute();
                    $bank_account_id = $stmt->fetchColumn();
                    
                    if ($bank_account_id && $bank_account_id > 0) {
                        $label = "Pago factura {$invoice['ref']} - {$invoice['client_name']}";
                        
                        $stmt = $pdo->prepare("
                            INSERT INTO {$prefix}bank 
                            (ref, datec, datev, dateo, amount, label, fk_account, fk_type, num_chq, fk_user_author, entity) 
                            VALUES (?, NOW(), NOW(), NOW(), ?, ?, ?, 'CB', ?, 1, 1)
                        ");
                        
                        $stmt->execute([
                            $payment_ref,
                            $amount_euros,
                            $label,
                            $bank_account_id,
                            $Ds_Order
                        ]);
                        
                        $bank_line_id = $pdo->lastInsertId();
                        
                        // Relacionar línea bancaria con pago
                        $stmt = $pdo->prepare("
                            INSERT INTO {$prefix}bank_url 
                            (fk_bank, url_id, url, label, type) 
                            VALUES (?, ?, '', 'Pago', 'payment')
                        ");
                        $stmt->execute([$bank_line_id, $payment_id]);
                        
                        writeLog("Bank line added");
                    }
                } catch (Exception $e) {
                    writeLog("Warning: Could not add bank line", $e->getMessage());
                    // No es crítico, continuar
                }
                
                $pdo->commit();
                writeLog("SUCCESS: Transaction completed", ['invoice' => $invoice_id, 'payment' => $payment_id]);
                
            } catch (Exception $e) {
                $pdo->rollBack();
                writeLog("ERROR: Processing payment", $e->getMessage());
            }
        } else {
            if ($invoice && $invoice['paye'] == 1) {
                writeLog("Invoice already paid", $invoice_id);
            } else {
                writeLog("Invoice not found", $invoice_id);
            }
        }
    } else {
        writeLog("Payment rejected", ['code' => $Ds_Response, 'invoice' => $invoice_id]);
    }
    
    // Responder OK a Redsys
    http_response_code(200);
    echo "OK";
    
} catch (Exception $e) {
    writeLog("EXCEPTION", $e->getMessage());
    http_response_code(500);
    exit("Error: " . $e->getMessage());
}

writeLog("=== NOTIFICATION COMPLETED ===");
?>