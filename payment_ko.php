<?php
/* payment_ko.php - Página de error con enlace correcto */

$invoice_id = intval($_GET['invoice'] ?? 0);

// Generar el enlace de vuelta al formulario de pago
// Necesitamos reconstruir el enlace original con el hash correcto

// Cargar configuración para obtener el hash
$config_file = '../../conf/conf.php';
if (!file_exists($config_file)) {
    $config_file = '../../../conf/conf.php';
}

$retry_link = '#'; // Por defecto

if (file_exists($config_file) && $invoice_id > 0) {
    include $config_file;
    
    try {
        // Conectar a BD
        $pdo = new PDO("mysql:host={$dolibarr_main_db_host};dbname={$dolibarr_main_db_name};charset=utf8", 
                       $dolibarr_main_db_user, 
                       $dolibarr_main_db_pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        $prefix = $dolibarr_main_db_prefix ?? 'llx_';
        
        // Obtener datos de la factura
        $stmt = $pdo->prepare("SELECT ref, total_ttc FROM {$prefix}facture WHERE rowid = ?");
        $stmt->execute([$invoice_id]);
        $invoice = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($invoice) {
            // Obtener la clave secreta para generar el hash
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
            
            // Generar el hash igual que en el hook
            $amount_formatted = number_format($invoice['total_ttc'], 2, '.', '');
            $hash_string = $invoice_id . '|' . $invoice['ref'] . '|' . $amount_formatted . '|REDSYS2024';
            $security_hash = hash('sha256', $hash_string);
            
            // Construir el enlace de retry
            $params = array(
                'invoice' => $invoice_id,
                'amount' => $amount_formatted,
                'ref' => $invoice['ref'],
                'hash' => $security_hash
            );
            
            $retry_link = 'payment_form.php?' . http_build_query($params);
        }
        
    } catch (Exception $e) {
        // Si falla, usar el enlace por defecto
        $retry_link = 'javascript:history.go(-2);';
    }
} else {
    // Si no hay invoice_id, intentar volver 2 páginas atrás (saltando la página de Redsys)
    $retry_link = 'javascript:history.go(-2);';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Error en el pago</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #ff6b6b 0%, #ee5a24 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .error-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            padding: 50px 40px;
            text-align: center;
            max-width: 500px;
            width: 100%;
            animation: slideUp 0.6s ease-out;
        }
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .error-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #dc3545, #c82333);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 30px;
            animation: shake 0.8s ease-in-out;
        }
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }
        .error-mark {
            color: white;
            font-size: 40px;
            font-weight: bold;
        }
        .error-title {
            color: #2c3e50;
            font-size: 2.2rem;
            font-weight: 600;
            margin-bottom: 20px;
        }
        .error-message {
            color: #6c757d;
            font-size: 1.1rem;
            line-height: 1.6;
            margin-bottom: 30px;
        }
        .button-group {
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
        }
        .btn {
            padding: 15px 40px;
            border-radius: 50px;
            font-size: 1.1rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
            cursor: pointer;
            border: none;
            min-width: 180px;
        }
        .retry-btn {
            background: linear-gradient(135deg, #007bff, #0056b3);
            color: white;
            box-shadow: 0 4px 15px rgba(0,123,255,0.3);
        }
        .retry-btn:hover {
            background: linear-gradient(135deg, #0056b3, #004085);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0,123,255,0.4);
        }
        .cancel-btn {
            background: #6c757d;
            color: white;
            box-shadow: 0 4px 15px rgba(108,117,125,0.3);
        }
        .cancel-btn:hover {
            background: #5a6268;
            transform: translateY(-2px);
        }
        .info-box {
            background: #fff3cd;
            border-radius: 10px;
            padding: 20px;
            border-left: 4px solid #ffc107;
            margin-bottom: 25px;
            text-align: left;
        }
        .info-title {
            color: #856404;
            font-weight: 600;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .info-content {
            color: #856404;
            font-size: 14px;
        }
        .reasons-box {
            background: #fdf2f2;
            border-radius: 10px;
            padding: 20px;
            border-left: 4px solid #dc3545;
            margin-bottom: 25px;
            text-align: left;
        }
        .reasons-title {
            color: #721c24;
            font-weight: 600;
            margin-bottom: 10px;
        }
        .reasons-list {
            list-style: none;
            color: #721c24;
            font-size: 14px;
        }
        .reasons-list li {
            margin-bottom: 8px;
            position: relative;
            padding-left: 20px;
        }
        .reasons-list li:before {
            content: "•";
            color: #dc3545;
            font-weight: bold;
            position: absolute;
            left: 0;
        }
        @media (max-width: 576px) {
            .error-container { padding: 30px 20px; margin: 10px; }
            .error-title { font-size: 1.8rem; }
            .button-group { flex-direction: column; }
            .btn { width: 100%; }
        }
    </style>
</head>
<body>
    <div class="error-container">
        <div class="error-icon">
            <span class="error-mark">✕</span>
        </div>
        
        <h1 class="error-title">Error en el pago</h1>
        
        <p class="error-message">
            No se pudo procesar su pago.<br>
            Por favor, verifique sus datos e intente nuevamente.
        </p>
        
        <div class="info-box">
            <div class="info-title">
                <span>⚠️</span>
                <span>Información importante</span>
            </div>
            <div class="info-content">
                No se ha realizado ningún cargo a su tarjeta. La transacción fue cancelada o rechazada por el banco emisor.
            </div>
        </div>
        
        <div class="reasons-box">
            <div class="reasons-title">Posibles causas del error:</div>
            <ul class="reasons-list">
                <li>Fondos insuficientes en la cuenta</li>
                <li>Datos de la tarjeta incorrectos</li>
                <li>Tarjeta caducada o bloqueada</li>
                <li>Límite de crédito excedido</li>
                <li>Pago cancelado por el usuario</li>
                <li>Problema temporal con el banco</li>
            </ul>
        </div>
        
        <div class="button-group">
            <?php if ($retry_link != '#'): ?>
                <?php if (strpos($retry_link, 'javascript:') === 0): ?>
                    <button onclick="<?php echo htmlspecialchars(str_replace('javascript:', '', $retry_link)); ?>" class="btn retry-btn">
                        🔄 Reintentar pago
                    </button>
                <?php else: ?>
                    <a href="<?php echo htmlspecialchars($retry_link); ?>" class="btn retry-btn">
                        🔄 Reintentar pago
                    </a>
                <?php endif; ?>
            <?php else: ?>
                <button onclick="window.history.go(-2)" class="btn retry-btn">
                    🔄 Volver a intentar
                </button>
            <?php endif; ?>
            
            <button onclick="window.close()" class="btn cancel-btn">
                Cancelar
            </button>
        </div>
        
        <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #e9ecef;">
            <p style="font-size: 12px; color: #999;">
                Si el problema persiste, contacte con su banco o pruebe con otro método de pago.
            </p>
        </div>
    </div>

    <script>
        // Si después de 60 segundos no han hecho nada, preguntar si quieren reintentar
        setTimeout(function() {
            if (confirm('¿Desea intentar el pago nuevamente?')) {
                <?php if ($retry_link != '#' && strpos($retry_link, 'javascript:') !== 0): ?>
                    window.location.href = '<?php echo $retry_link; ?>';
                <?php else: ?>
                    window.history.go(-2);
                <?php endif; ?>
            }
        }, 60000);
    </script>
</body>
</html>