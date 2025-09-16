<?php
// verify_config.php - Verificar configuración de Redsys

// Cargar configuración
require_once '../../conf/conf.php';

// Conectar a base de datos
$pdo = new PDO("mysql:host={$dolibarr_main_db_host};dbname={$dolibarr_main_db_name};charset=utf8", 
               $dolibarr_main_db_user, $dolibarr_main_db_pass);

$prefix = $dolibarr_main_db_prefix ?? 'llx_';

// Obtener configuración
$stmt = $pdo->query("SELECT name, value FROM {$prefix}const WHERE name LIKE 'REDSYS_%'");
$config = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $config[$row['name']] = $row['value'];
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>Verificar Configuración Redsys</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        .config { background: #f0f0f0; padding: 15px; margin: 10px 0; border-radius: 5px; }
        .ok { color: green; font-weight: bold; }
        .error { color: red; font-weight: bold; }
        .warning { color: orange; font-weight: bold; }
        code { background: #e0e0e0; padding: 2px 5px; border-radius: 3px; }
    </style>
</head>
<body>
    <h1>Verificación de Configuración Redsys</h1>
    
    <div class="config">
        <h3>1. Código de Comercio (FUC)</h3>
        <p>Valor actual: <code><?php echo htmlspecialchars($config['REDSYS_MERCHANT_CODE'] ?? 'NO CONFIGURADO'); ?></code></p>
        <?php if (!empty($config['REDSYS_MERCHANT_CODE'])): ?>
            <?php if (strlen($config['REDSYS_MERCHANT_CODE']) == 9 && is_numeric($config['REDSYS_MERCHANT_CODE'])): ?>
                <p class="ok">✓ Formato correcto (9 dígitos)</p>
            <?php else: ?>
                <p class="error">✗ El código debe tener exactamente 9 dígitos numéricos</p>
            <?php endif; ?>
        <?php else: ?>
            <p class="error">✗ No configurado</p>
        <?php endif; ?>
    </div>
    
    <div class="config">
        <h3>2. Terminal</h3>
        <p>Valor actual: <code><?php echo htmlspecialchars($config['REDSYS_TERMINAL'] ?? '001'); ?></code></p>
        <?php 
        $terminal = $config['REDSYS_TERMINAL'] ?? '001';
        if (strlen($terminal) == 3 && is_numeric($terminal)): ?>
            <p class="ok">✓ Formato correcto (3 dígitos)</p>
        <?php else: ?>
            <p class="warning">⚠ Debe ser un número de 3 dígitos (generalmente 001)</p>
        <?php endif; ?>
    </div>
    
   <div class="config">
    <h3>3. Clave Secreta</h3>
    <?php 
    if (!empty($config['REDSYS_SECRET_KEY'])):
        $secret_key_display = $config['REDSYS_SECRET_KEY'];
        
        // Desencriptar si está encriptada
        if (strpos($secret_key_display, 'dolcrypt:') === 0) {
            include_once '../../core/lib/security.lib.php';
            include_once '../../core/lib/security2.lib.php';
            $secret_key_display = dolDecrypt($secret_key_display);
            $is_encrypted = true;
        } else {
            $is_encrypted = false;
        }
    ?>
        <p>Estado: <?php echo $is_encrypted ? '<span style="color: orange;">⚠️ Encriptada por Dolibarr (desencriptada para usar)</span>' : '<span style="color: green;">✓ Sin encriptar</span>'; ?></p>
        <p>Longitud real: <?php echo strlen($secret_key_display); ?> caracteres</p>
        <p>Valor real: <code><?php echo htmlspecialchars(substr($secret_key_display, 0, 10)); ?>...<?php echo htmlspecialchars(substr($secret_key_display, -5)); ?></code></p>
            
            <?php 
            // Verificar si es la clave de pruebas
            if ($config['REDSYS_SECRET_KEY'] === 'sq7HjrUOBfKmC576ILgskD5srU870gJ7'): ?>
                <p class="ok">✓ Clave de pruebas detectada</p>
            <?php elseif (base64_decode($config['REDSYS_SECRET_KEY'], true) !== false): ?>
                <p class="ok">✓ Formato Base64 válido</p>
            <?php else: ?>
                <p class="warning">⚠ La clave no parece estar en formato Base64</p>
            <?php endif; ?>
        <?php else: ?>
            <p class="error">✗ No configurada</p>
        <?php endif; ?>
    </div>
    
    <div class="config">
        <h3>4. Modo de Pruebas</h3>
        <?php if (!empty($config['REDSYS_TEST_MODE'])): ?>
            <p class="ok">✓ MODO DE PRUEBAS ACTIVO</p>
            <p>URL TPV: <code>https://sis-t.redsys.es:25443/sis/realizarPago</code></p>
            <p><strong>Datos de prueba:</strong></p>
            <ul>
                <li>Código de comercio: <code>999008881</code></li>
                <li>Terminal: <code>001</code></li>
                <li>Clave secreta: <code>sq7HjrUOBfKmC576ILgskD5srU870gJ7</code></li>
                <li>Tarjeta VISA: <code>4548 8120 4940 0004</code></li>
                <li>Caducidad: <code>12/49</code></li>
                <li>CVV: <code>123</code></li>
            </ul>
        <?php else: ?>
            <p class="warning">⚠ MODO PRODUCCIÓN</p>
            <p>URL TPV: <code>https://sis.redsys.es/sis/realizarPago</code></p>
        <?php endif; ?>
    </div>
    
    <div class="config">
        <h3>5. Test de Generación de Firma</h3>
        <?php
        require_once 'lib/apiRedsys.php';
        
        try {
            $redsys = new RedsysAPI();
            $redsys->setParameter("DS_MERCHANT_AMOUNT", "1000");
            $redsys->setParameter("DS_MERCHANT_ORDER", "000000000001");
            $redsys->setParameter("DS_MERCHANT_MERCHANTCODE", $config['REDSYS_MERCHANT_CODE'] ?? '999008881');
            $redsys->setParameter("DS_MERCHANT_CURRENCY", "978");
            $redsys->setParameter("DS_MERCHANT_TRANSACTIONTYPE", "0");
            $redsys->setParameter("DS_MERCHANT_TERMINAL", $config['REDSYS_TERMINAL'] ?? '001');
            
            $params = $redsys->createMerchantParameters();
            $signature = $redsys->createMerchantSignature($config['REDSYS_SECRET_KEY'] ?? 'sq7HjrUOBfKmC576ILgskD5srU870gJ7');
            
            if ($params && $signature) {
                echo '<p class="ok">✓ Generación de firma funcionando correctamente</p>';
                echo '<p>Firma generada: <code>' . substr($signature, 0, 20) . '...</code></p>';
            } else {
                echo '<p class="error">✗ Error al generar la firma</p>';
            }
        } catch (Exception $e) {
            echo '<p class="error">✗ Error: ' . $e->getMessage() . '</p>';
        }
        ?>
    </div>
    
    <div class="config">
        <h3>Recomendaciones:</h3>
        <ol>
            <li>Si estás en <strong>modo de pruebas</strong>, usa estos datos exactos:
                <ul>
                    <li>Código comercio: <code>999008881</code></li>
                    <li>Terminal: <code>001</code></li>
                    <li>Clave: <code>sq7HjrUOBfKmC576ILgskD5srU870gJ7</code></li>
                </ul>
            </li>
            <li>Si estás en <strong>producción</strong>, asegúrate de que:
                <ul>
                    <li>El código de comercio sea el proporcionado por tu banco</li>
                    <li>La clave secreta esté en formato Base64</li>
                    <li>El terminal sea el correcto (normalmente 001)</li>
                </ul>
            </li>
        </ol>
    </div>
    
    <div style="margin-top: 30px;">
        <a href="admin/setup.php" style="padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px;">
            Ir a Configuración
        </a>
        
        <?php
        // Generar un enlace de prueba
        $test_link = 'payment_form.php?invoice=1&amount=10.00&ref=TEST-001&hash=' . hash('sha256', '1|TEST-001|10.00|REDSYS2024');
        ?>
        <a href="<?php echo $test_link; ?>&debug_redsys=1" target="_blank" style="margin-left: 10px; padding: 10px 20px; background: #28a745; color: white; text-decoration: none; border-radius: 5px;">
            Test Debug Redsys
        </a>
    </div>
</body>
</html>