<?php
/**
 * Redsys Payment Form
 * Professional payment gateway interface
 */

// Configuración de errores para producción
error_reporting(0);
ini_set('display_errors', 0);

// Buscar el archivo de configuración de Dolibarr en múltiples ubicaciones
$config_found = false;
$config_paths = [
    __DIR__ . '/../../conf/conf.php',
    __DIR__ . '/../../../conf/conf.php', 
    __DIR__ . '/../../../../conf/conf.php',
    $_SERVER['DOCUMENT_ROOT'] . '/conf/conf.php',
    $_SERVER['DOCUMENT_ROOT'] . '/dolibarr/conf/conf.php',
    $_SERVER['DOCUMENT_ROOT'] . '/htdocs/conf/conf.php',
    dirname($_SERVER['SCRIPT_FILENAME']) . '/../../conf/conf.php',
    realpath(__DIR__ . '/../../conf/conf.php'),
    realpath(__DIR__ . '/../../../conf/conf.php')
];

// Debug: mostrar rutas probadas
$debug_mode = isset($_GET['debug']) ? true : false;

if ($debug_mode) {
    echo "<h3>Buscando archivo de configuración:</h3>";
    echo "<pre>";
    echo "Current dir: " . __DIR__ . "\n";
    echo "Document root: " . $_SERVER['DOCUMENT_ROOT'] . "\n";
    echo "Script filename: " . $_SERVER['SCRIPT_FILENAME'] . "\n\n";
}

foreach ($config_paths as $path) {
    if ($debug_mode) {
        echo "Probando: $path ... ";
    }
    
    if (file_exists($path)) {
        if ($debug_mode) {
            echo "ENCONTRADO!\n";
        }
        require_once $path;
        $config_found = true;
        break;
    } else {
        if ($debug_mode) {
            echo "no existe\n";
        }
    }
}

if ($debug_mode) {
    echo "</pre>";
    
    if ($config_found) {
        echo "<h3>Configuración cargada:</h3>";
        echo "<pre>";
        echo "DB Host: " . (isset($dolibarr_main_db_host) ? $dolibarr_main_db_host : 'NO DEFINIDO') . "\n";
        echo "DB Name: " . (isset($dolibarr_main_db_name) ? $dolibarr_main_db_name : 'NO DEFINIDO') . "\n";
        echo "DB User: " . (isset($dolibarr_main_db_user) ? $dolibarr_main_db_user : 'NO DEFINIDO') . "\n";
        echo "DB Prefix: " . (isset($dolibarr_main_db_prefix) ? $dolibarr_main_db_prefix : 'NO DEFINIDO') . "\n";
        echo "</pre>";
    }
    
    // Si estamos en modo debug, no continuar
    exit;
}

// Función para mostrar página de error profesional
function showErrorPage($title, $message, $code = 'ERR-001') {
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Error - Sistema de Pagos</title>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body {
                font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 20px;
            }
            .error-container {
                background: white;
                border-radius: 20px;
                box-shadow: 0 20px 60px rgba(0,0,0,0.15);
                padding: 40px;
                max-width: 500px;
                width: 100%;
                text-align: center;
            }
            .error-icon {
                width: 80px;
                height: 80px;
                margin: 0 auto 20px;
                background: #fee;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            .error-icon svg {
                width: 40px;
                height: 40px;
                fill: #dc3545;
            }
            .error-code {
                font-size: 12px;
                color: #999;
                margin-bottom: 10px;
                font-family: monospace;
            }
            .error-title {
                font-size: 24px;
                font-weight: 600;
                color: #333;
                margin-bottom: 15px;
            }
            .error-message {
                color: #666;
                line-height: 1.6;
                margin-bottom: 30px;
            }
            .back-button {
                background: #6c757d;
                color: white;
                border: none;
                padding: 12px 30px;
                border-radius: 8px;
                font-size: 16px;
                font-weight: 500;
                cursor: pointer;
                transition: all 0.3s;
                text-decoration: none;
                display: inline-block;
            }
            .back-button:hover {
                background: #5a6268;
                transform: translateY(-1px);
            }
            .debug-link {
                margin-top: 20px;
                font-size: 12px;
                color: #999;
            }
            .debug-link a {
                color: #667eea;
                text-decoration: none;
            }
        </style>
    </head>
    <body>
        <div class="error-container">
            <div class="error-icon">
                <svg viewBox="0 0 24 24">
                    <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/>
                </svg>
            </div>
            <div class="error-code">Código: <?php echo htmlspecialchars($code); ?></div>
            <h1 class="error-title"><?php echo htmlspecialchars($title); ?></h1>
            <p class="error-message"><?php echo htmlspecialchars($message); ?></p>
            <button onclick="window.history.back()" class="back-button">Volver</button>
            
            <div class="debug-link">
                <a href="?<?php echo $_SERVER['QUERY_STRING']; ?>&debug=1" target="_blank">Ver información de depuración</a>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Verificar que la configuración se cargó
if (!$config_found) {
    showErrorPage('Error de configuración', 'No se puede encontrar el archivo de configuración. Contacte con el administrador.', 'CFG-001');
}

// Verificar que las variables de configuración existen
if (!isset($dolibarr_main_db_host) || !isset($dolibarr_main_db_name) || 
    !isset($dolibarr_main_db_user) || !isset($dolibarr_main_db_pass)) {
    showErrorPage('Error de configuración', 'Las variables de configuración de base de datos no están definidas.', 'CFG-002');
}

// Conectar a base de datos
try {
    $dsn = "mysql:host={$dolibarr_main_db_host};dbname={$dolibarr_main_db_name};charset=utf8mb4";
    $pdo = new PDO($dsn, $dolibarr_main_db_user, $dolibarr_main_db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
    // Obtener prefijo de tablas
    $prefix = isset($dolibarr_main_db_prefix) ? $dolibarr_main_db_prefix : 'llx_';
    
} catch (PDOException $e) {
    $error_detail = "Host: {$dolibarr_main_db_host}, DB: {$dolibarr_main_db_name}";
    showErrorPage('Error de conexión', 'No se puede conectar con la base de datos. ' . $e->getMessage(), 'DB-001');
}

// Validar parámetros de entrada
$invoice_id = isset($_GET['invoice']) ? intval($_GET['invoice']) : 0;
$amount = isset($_GET['amount']) ? floatval($_GET['amount']) : 0;
$ref = isset($_GET['ref']) ? trim($_GET['ref']) : '';
$hash = isset($_GET['hash']) ? trim($_GET['hash']) : '';

if (!$invoice_id || !$amount || !$ref || !$hash) {
    showErrorPage('Enlace inválido', 'El enlace de pago no es válido o ha expirado.', 'VAL-001');
}

// Obtener configuración de Redsys y verificar hash
try {
    $stmt = $pdo->prepare("SELECT name, value FROM {$prefix}const WHERE name LIKE 'REDSYS_%'");
    $stmt->execute();
    
    $config = [];
    while ($row = $stmt->fetch()) {
        $config[$row['name']] = $row['value'];
    }
    
    // IMPORTANTE: Verificar hash usando el mismo formato que en el hook
    // Formato: invoice_id + ref + amount (con 2 decimales) + salt
    $amount_formatted = number_format($amount, 2, '.', '');
    $hash_string = $invoice_id . '|' . $ref . '|' . $amount_formatted . '|REDSYS2024';
    $expected_hash = hash('sha256', $hash_string);
    
    if ($hash !== $expected_hash) {
        // Modo debug: mostrar información del hash
        if (isset($_GET['debug_hash'])) {
            echo "<pre>";
            echo "Hash recibido: " . $hash . "\n";
            echo "Hash esperado: " . $expected_hash . "\n";
            echo "String para hash: " . $hash_string . "\n";
            echo "Invoice ID: " . $invoice_id . "\n";
            echo "Ref: " . $ref . "\n";
            echo "Amount: " . $amount . "\n";
            echo "Amount formatted: " . $amount_formatted . "\n";
            echo "</pre>";
            exit;
        }
        showErrorPage('Enlace no válido', 'El enlace de pago ha expirado o no es válido.', 'SEC-001');
    }
    
} catch (PDOException $e) {
    showErrorPage('Error del sistema', 'Error al obtener la configuración: ' . $e->getMessage(), 'SYS-001');
}

// Obtener datos de la factura
try {
    $stmt = $pdo->prepare("
        SELECT 
            f.rowid, f.ref, f.total_ttc, f.fk_statut, f.paye, f.datec,
            s.nom as client_name, s.email, s.address, s.zip, s.town
        FROM {$prefix}facture f
        LEFT JOIN {$prefix}societe s ON f.fk_soc = s.rowid
        WHERE f.rowid = ?
    ");
    $stmt->execute([$invoice_id]);
    $invoice = $stmt->fetch();
    
    if (!$invoice) {
        showErrorPage('Factura no encontrada', 'La factura solicitada no existe.', 'INV-001');
    }
    
    // Validaciones
    if ($invoice['ref'] !== $ref) {
        showErrorPage('Datos incorrectos', 'Los datos de la factura no coinciden.', 'INV-002');
    }
    
    if (abs($invoice['total_ttc'] - $amount) > 0.01) {
        showErrorPage('Importe incorrecto', 'El importe a pagar no coincide con la factura.', 'INV-003');
    }
    
    if ($invoice['fk_statut'] != 1) {
        showErrorPage('Factura no válida', 'Esta factura no está disponible para el pago.', 'INV-004');
    }
    
    if ($invoice['paye'] == 1) {
        showErrorPage('Factura pagada', 'Esta factura ya ha sido pagada.', 'INV-005');
    }
    
} catch (PDOException $e) {
    showErrorPage('Error del sistema', 'Error al obtener los datos de la factura: ' . $e->getMessage(), 'SYS-002');
}

// Verificar configuración completa de Redsys
if (empty($config['REDSYS_MERCHANT_CODE']) || 
    empty($config['REDSYS_SECRET_KEY']) || 
    empty($config['REDSYS_MERCHANT_NAME'])) {
    showErrorPage('Configuración incompleta', 'Faltan parámetros de configuración de Redsys.', 'CFG-004');
}

// Cargar API de Redsys
$apiPath = __DIR__ . '/lib/apiRedsys.php';
if (!file_exists($apiPath)) {
    showErrorPage('Error del sistema', 'No se encuentra la librería de Redsys en: ' . $apiPath, 'SYS-003');
}
require_once $apiPath;

// Preparar el pago con Redsys
$redsys = new RedsysAPI();

// Generar referencia de pedido única (IMPORTANTE: Solo números, máximo 12 dígitos)
$order = str_pad($invoice_id, 4, '0', STR_PAD_LEFT) . date('His');
$order = substr($order, 0, 12); // Asegurar máximo 12 caracteres numéricos

// Importe en céntimos (sin decimales)
$amount_cents = round($amount * 100);

// URLs de retorno (deben ser URLs completas)
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$base_url = $protocol . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']);

// URL del TPV según el modo
$tpv_url = !empty($config['REDSYS_TEST_MODE']) ? 
    'https://sis-t.redsys.es:25443/sis/realizarPago' : 
    'https://sis.redsys.es/sis/realizarPago';

// IMPORTANTE: Configurar todos los parámetros obligatorios
$redsys->setParameter("DS_MERCHANT_AMOUNT", (string)$amount_cents);
$redsys->setParameter("DS_MERCHANT_ORDER", $order);
$redsys->setParameter("DS_MERCHANT_MERCHANTCODE", $config['REDSYS_MERCHANT_CODE']);
$redsys->setParameter("DS_MERCHANT_CURRENCY", $config['REDSYS_CURRENCY'] ?: '978'); // 978 = EUR
$redsys->setParameter("DS_MERCHANT_TRANSACTIONTYPE", '0'); // 0 = Autorización
$redsys->setParameter("DS_MERCHANT_TERMINAL", $config['REDSYS_TERMINAL'] ?: '001'); // Terminal por defecto 001

// URLs de respuesta
$redsys->setParameter("DS_MERCHANT_MERCHANTURL", $base_url . '/payment_notify.php');
$redsys->setParameter("DS_MERCHANT_URLOK", $base_url . '/payment_ok.php?invoice=' . $invoice_id);
$redsys->setParameter("DS_MERCHANT_URLKO", $base_url . '/payment_ko.php?invoice=' . $invoice_id);

// Datos adicionales
$merchant_name = substr(trim($config['REDSYS_MERCHANT_NAME']), 0, 25);
$redsys->setParameter("DS_MERCHANT_MERCHANTNAME", $merchant_name);
$redsys->setParameter("DS_MERCHANT_CONSUMERLANGUAGE", '001'); // 001 = Español
$redsys->setParameter("DS_MERCHANT_PRODUCTDESCRIPTION", substr('Factura ' . $invoice['ref'], 0, 125));

// Cliente info (opcional pero recomendado)
if (!empty($invoice['client_name'])) {
    $redsys->setParameter("DS_MERCHANT_TITULAR", substr($invoice['client_name'], 0, 60));
}

// IMPORTANTE: Manejar la clave secreta
$secret_key = $config['REDSYS_SECRET_KEY'];

// Si estamos en modo de pruebas, usar siempre la clave de pruebas estándar
if (!empty($config['REDSYS_TEST_MODE'])) {
    $secret_key = 'sq7HjrUOBfKmC576ILgskD5srU870gJ7';
} else {
    // Si la clave está encriptada por Dolibarr (empieza con dolcrypt:)
    if (strpos($secret_key, 'dolcrypt:') === 0) {
        // Método alternativo: Obtener la clave directamente de la BD sin encriptar
        try {
            // Volver a consultar la BD para obtener el valor real
            $stmt_key = $pdo->prepare("SELECT value FROM {$prefix}const WHERE name = 'REDSYS_SECRET_KEY' LIMIT 1");
            $stmt_key->execute();
            $secret_key_raw = $stmt_key->fetchColumn();
            
            // Si sigue encriptada, usar la clave de pruebas como fallback
            if (strpos($secret_key_raw, 'dolcrypt:') === 0) {
                // No podemos desencriptar sin las librerías, usar clave por defecto si es modo test
                if (!empty($config['REDSYS_TEST_MODE'])) {
                    $secret_key = 'sq7HjrUOBfKmC576ILgskD5srU870gJ7';
                } else {
                    showErrorPage('Error de configuración', 'La clave secreta está encriptada. Por favor, reconfigure el módulo.', 'CFG-005');
                }
            } else {
                $secret_key = $secret_key_raw;
            }
        } catch (Exception $e) {
            // Si falla, usar clave de pruebas en modo test
            if (!empty($config['REDSYS_TEST_MODE'])) {
                $secret_key = 'sq7HjrUOBfKmC576ILgskD5srU870gJ7';
            }
        }
    }
}

// Validar que tenemos una clave válida
if (empty($secret_key) || strlen($secret_key) < 10) {
    if (!empty($config['REDSYS_TEST_MODE'])) {
        $secret_key = 'sq7HjrUOBfKmC576ILgskD5srU870gJ7';
    } else {
        showErrorPage('Error de configuración', 'Clave secreta no válida. Por favor, reconfigure el módulo.', 'CFG-006');
    }
}

// Generar parámetros y firma
$params = $redsys->createMerchantParameters();
$signature = $redsys->createMerchantSignature($secret_key);

// Debug de parámetros (solo si está en modo debug)
if (isset($_GET['debug_redsys'])) {
    echo "<h3>Debug Redsys Parameters:</h3>";
    echo "<pre style='background: #f5f5f5; padding: 15px; border-radius: 5px;'>";
    echo "=== CONFIGURACIÓN ===\n";
    echo "Merchant Code: " . $config['REDSYS_MERCHANT_CODE'] . "\n";
    echo "Terminal: " . ($config['REDSYS_TERMINAL'] ?: '001') . "\n";
    echo "Currency: " . ($config['REDSYS_CURRENCY'] ?: '978') . "\n";
    echo "Test Mode: " . ($config['REDSYS_TEST_MODE'] ? 'YES' : 'NO') . "\n";
    echo "TPV URL: " . $tpv_url . "\n\n";
    
    echo "=== TRANSACCIÓN ===\n";
    echo "Order: " . $order . "\n";
    echo "Amount: " . $amount . " EUR\n";
    echo "Amount (cents): " . $amount_cents . "\n";
    echo "Invoice: " . $invoice['ref'] . "\n";
    echo "Client: " . $invoice['client_name'] . "\n\n";
    
    echo "=== CLAVE SECRETA ===\n";
    echo "Longitud: " . strlen($secret_key) . " caracteres\n";
    echo "Primeros 10 chars: " . substr($secret_key, 0, 10) . "...\n";
    echo "Últimos 10 chars: ..." . substr($secret_key, -10) . "\n\n";
    
    echo "=== PARÁMETROS GENERADOS ===\n";
    echo "Parameters (Base64): " . substr($params, 0, 100) . "...\n";
    echo "Signature: " . $signature . "\n\n";
    
    // Decodificar parámetros para ver el contenido
    $decoded = base64_decode($params);
    $json = json_decode($decoded, true);
    echo "=== PARÁMETROS DECODIFICADOS ===\n";
    print_r($json);
    echo "</pre>";
    
    echo "<h3>Formulario que se enviará:</h3>";
    echo "<div style='background: #fff; padding: 20px; border: 1px solid #ddd; border-radius: 5px;'>";
    echo "<form method='post' action='" . htmlspecialchars($tpv_url) . "'>";
    echo "<p><strong>URL:</strong> " . htmlspecialchars($tpv_url) . "</p>";
    echo "<p><strong>Ds_SignatureVersion:</strong> <input type='text' name='Ds_SignatureVersion' value='HMAC_SHA256_V1' readonly style='width: 200px;'></p>";
    echo "<p><strong>Ds_MerchantParameters:</strong><br><textarea name='Ds_MerchantParameters' rows='5' cols='80' readonly style='font-family: monospace; font-size: 11px;'>" . htmlspecialchars($params) . "</textarea></p>";
    echo "<p><strong>Ds_Signature:</strong><br><input type='text' name='Ds_Signature' value='" . htmlspecialchars($signature) . "' readonly style='width: 100%; font-family: monospace;'></p>";
    echo "<button type='submit' style='background: #28a745; color: white; padding: 10px 30px; border: none; border-radius: 5px; font-size: 16px; cursor: pointer;'>Enviar a Redsys</button>";
    echo "</form>";
    echo "</div>";
    exit;
}

// NO crear registro aquí - se creará solo cuando Redsys responda
// Solo verificar que la tabla existe
try {
    $stmt = $pdo->query("SHOW TABLES LIKE '{$prefix}redsys_payment_requests'");
    if ($stmt->rowCount() == 0) {
        // Crear tabla si no existe
        $sql = "CREATE TABLE {$prefix}redsys_payment_requests (
            rowid INTEGER AUTO_INCREMENT PRIMARY KEY,
            invoice_id INTEGER NOT NULL,
            order_ref VARCHAR(50) NOT NULL UNIQUE,
            merchant_parameters TEXT,
            signature VARCHAR(512),
            amount DECIMAL(10,2),
            status VARCHAR(20) DEFAULT 'pending',
            response_code VARCHAR(10),
            auth_code VARCHAR(50),
            card_number VARCHAR(20),
            payment_date DATETIME,
            created_at DATETIME,
            updated_at DATETIME,
            entity INTEGER DEFAULT 1,
            INDEX idx_invoice (invoice_id),
            INDEX idx_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        $pdo->exec($sql);
    }
} catch (Exception $e) {
    // No crítico, continuar
}

// Mostrar formulario de pago
$merchant_name = $config['REDSYS_MERCHANT_NAME'] ?: 'Sistema de Pagos';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pago Seguro - <?php echo htmlspecialchars($invoice['ref']); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .container {
            background: white;
            border-radius: 24px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            overflow: hidden;
            max-width: 480px;
            width: 100%;
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 30px;
            text-align: center;
            position: relative;
        }
        
        .header::after {
            content: '';
            position: absolute;
            bottom: -20px;
            left: 0;
            right: 0;
            height: 40px;
            background: white;
            border-radius: 50% 50% 0 0 / 100% 100% 0 0;
        }
        
        .logo {
            font-size: 28px;
            font-weight: 700;
            color: white;
            margin-bottom: 8px;
            text-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .tagline {
            color: rgba(255,255,255,0.9);
            font-size: 14px;
        }
        
        .content {
            padding: 40px 30px 30px;
        }
        
        .test-warning {
            background: #fff3cd;
            border: 1px solid #ffc107;
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 25px;
            display: flex;
            align-items: flex-start;
            gap: 12px;
        }
        
        .test-warning-icon {
            font-size: 24px;
            line-height: 1;
        }
        
        .test-warning-content {
            flex: 1;
            text-align: left;
        }
        
        .test-warning-title {
            color: #856404;
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .test-warning-text {
            color: #856404;
            font-size: 13px;
            line-height: 1.5;
        }
        
        .invoice-details {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 25px;
        }
        
        .detail-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid rgba(0,0,0,0.05);
        }
        
        .detail-row:last-child {
            border-bottom: none;
            border-top: 2px solid rgba(0,0,0,0.1);
            margin-top: 8px;
            padding-top: 15px;
        }
        
        .detail-label {
            color: #6c757d;
            font-size: 14px;
            font-weight: 500;
        }
        
        .detail-value {
            color: #212529;
            font-weight: 600;
            font-size: 14px;
        }
        
        .amount-total {
            font-size: 24px !important;
            color: #28a745 !important;
            font-weight: 700 !important;
        }
        
        .pay-button {
            width: 100%;
            padding: 18px;
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
            position: relative;
            overflow: hidden;
        }
        
        .pay-button::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }
        
        .pay-button:hover::before {
            left: 100%;
        }
        
        .pay-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(40, 167, 69, 0.4);
        }
        
        .pay-button:disabled {
            background: #6c757d;
            cursor: not-allowed;
            transform: none;
        }
        
        .security-badges {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-top: 25px;
            padding-top: 25px;
            border-top: 1px solid #e9ecef;
        }
        
        .security-badge {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            color: #6c757d;
        }
        
        .security-badge svg {
            width: 16px;
            height: 16px;
            fill: #28a745;
        }
        
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.7);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 9999;
        }
        
        .loading-overlay.active {
            display: flex;
        }
        
        .loading-spinner {
            background: white;
            border-radius: 12px;
            padding: 30px;
            text-align: center;
        }
        
        .spinner {
            width: 50px;
            height: 50px;
            border: 3px solid #f3f3f3;
            border-top: 3px solid #667eea;
            border-radius: 50%;
            margin: 0 auto 15px;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        @media (max-width: 480px) {
            .content {
                padding: 30px 20px 20px;
            }
            .pay-button {
                font-size: 15px;
                padding: 16px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="logo"><?php echo htmlspecialchars($merchant_name); ?></div>
            <div class="tagline">Pago seguro con tarjeta</div>
        </div>
        
        <div class="content">
            <?php if (!empty($config['REDSYS_TEST_MODE'])): ?>
            <div class="test-warning">
                <div class="test-warning-icon">⚠️</div>
                <div class="test-warning-content">
                    <div class="test-warning-title">MODO DE PRUEBAS ACTIVO</div>
                   <div class="test-warning-text">
                        Use las tarjetas de prueba:<br>
                        VISA: 4548 8120 4940 0004<br>
                        Caducidad: 12/49 | CVV: 123
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <div class="invoice-details">
                <div class="detail-row">
                    <span class="detail-label">Factura</span>
                    <span class="detail-value"><?php echo htmlspecialchars($invoice['ref']); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Cliente</span>
                    <span class="detail-value"><?php echo htmlspecialchars($invoice['client_name']); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Fecha</span>
                    <span class="detail-value"><?php echo date('d/m/Y', strtotime($invoice['datec'])); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Total a pagar</span>
                    <span class="detail-value amount-total"><?php echo number_format($amount, 2, ',', '.'); ?> €</span>
                </div>
            </div>
            
            <form id="paymentForm" action="<?php echo htmlspecialchars($tpv_url); ?>" method="post">
                <input type="hidden" name="Ds_SignatureVersion" value="HMAC_SHA256_V1">
                <input type="hidden" name="Ds_MerchantParameters" value="<?php echo htmlspecialchars($params); ?>">
                <input type="hidden" name="Ds_Signature" value="<?php echo htmlspecialchars($signature); ?>">
                
                <button type="submit" class="pay-button" id="payButton">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="white">
                        <path d="M12,1L3,5V11C3,16.5 6.8,21.7 12,23C17.2,21.7 21,16.5 21,11V5L12,1M12,3.2L19,6.3V11.2C19,15.5 16.2,20 12,21C7.8,20 5,15.5 5,11.2V6.3L12,3.2M12,5L9,10L7.5,8.5L6,10L9,13L14,6.5L12.5,5L9,10Z"/>
                    </svg>
                    <span>Pagar con tarjeta</span>
                </button>
            </form>
            
            <div class="security-badges">
                <div class="security-badge">
                    <svg viewBox="0 0 24 24">
                        <path d="M12,17A2,2 0 0,0 14,15C14,13.89 13.1,13 12,13A2,2 0 0,0 10,15A2,2 0 0,0 12,17M18,8A2,2 0 0,1 20,10V20A2,2 0 0,1 18,22H6A2,2 0 0,1 4,20V10C4,8.89 4.9,8 6,8H7V6A5,5 0 0,1 12,1A5,5 0 0,1 17,6V8H18M12,3A3,3 0 0,0 9,6V8H15V6A3,3 0 0,0 12,3Z"/>
                    </svg>
                    <span>Pago seguro SSL</span>
                </div>
                <div class="security-badge">
                    <svg viewBox="0 0 24 24">
                        <path d="M21,8V6.5L12,1L3,6.5V8H21M21,9H3V11.5L12,17L21,11.5V9M21,12.5L12,18L3,12.5V16H21V12.5Z"/>
                    </svg>
                    <span>Datos encriptados</span>
                </div>
                <div class="security-badge">
                    <svg viewBox="0 0 24 24">
                        <path d="M20,8H4V6H20M20,18H4V12H20M20,4H4C2.89,4 2,4.89 2,6V18A2,2 0 0,0 4,20H20A2,2 0 0,0 22,18V6C22,4.89 21.1,4 20,4Z"/>
                    </svg>
                    <span>PCI DSS</span>
                </div>
            </div>
            
            <?php if (!empty($config['REDSYS_TEST_MODE'])): ?>
            <div style="margin-top: 25px; padding: 15px; background: #e8f5e9; border-radius: 8px; border-left: 4px solid #4caf50;">
                <strong style="color: #2e7d32; display: block; margin-bottom: 10px;">Datos para pruebas:</strong>
                <div style="font-family: monospace; font-size: 13px; color: #1b5e20; line-height: 1.6;">
                    Tarjeta VISA: 4548 8120 4940 0004<br>
                    Tarjeta Mastercard: 5453 0100 0000 0070<br>
                    Fecha caducidad: 12/49<br>
                    CVV: 123<br>
                    CIP: 123456 (si lo pide)
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="loading-overlay" id="loadingOverlay">
        <div class="loading-spinner">
            <div class="spinner"></div>
            <div style="color: #333; font-weight: 600;">Conectando con el banco...</div>
            <div style="font-size: 12px; color: #666; margin-top: 10px;">Por favor, espere</div>
        </div>
    </div>
    
    <script>
        document.getElementById('paymentForm').addEventListener('submit', function(e) {
            // Mostrar overlay de carga
            document.getElementById('loadingOverlay').classList.add('active');
            
            // Deshabilitar botón
            var button = document.getElementById('payButton');
            button.disabled = true;
            
            // Cambiar texto del botón
            var buttonText = button.querySelector('span');
            buttonText.textContent = 'Procesando...';
        });
        
        // Prevenir doble clic
        var formSubmitted = false;
        document.getElementById('paymentForm').addEventListener('submit', function(e) {
            if (formSubmitted) {
                e.preventDefault();
                return false;
            }
            formSubmitted = true;
        });
    </script>
    
    <?php if (isset($_GET['test'])): ?>
    <!-- Modo test: mostrar información adicional -->
    <div style="position: fixed; bottom: 10px; right: 10px; background: white; padding: 10px; border-radius: 5px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); font-size: 11px; max-width: 300px;">
        <strong>Info Debug:</strong><br>
        Merchant: <?php echo $config['REDSYS_MERCHANT_CODE']; ?><br>
        Terminal: <?php echo $config['REDSYS_TERMINAL']; ?><br>
        Order: <?php echo $order; ?><br>
        Amount: <?php echo $amount_cents; ?> cents<br>
        <a href="?<?php echo $_SERVER['QUERY_STRING']; ?>&debug_redsys=1" target="_blank">Ver debug completo</a>
    </div>
    <?php endif; ?>
</body>
</html>