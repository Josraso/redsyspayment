<?php
/* payment_ok.php - Página de confirmación independiente */

$invoice_id = intval($_GET['invoice'] ?? 0);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pago realizado con éxito</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .success-container {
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
        .success-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #28a745, #20c997);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 30px;
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        .checkmark {
            color: white;
            font-size: 40px;
            font-weight: bold;
        }
        .success-title {
            color: #2c3e50;
            font-size: 2.2rem;
            font-weight: 600;
            margin-bottom: 20px;
        }
        .success-message {
            color: #6c757d;
            font-size: 1.1rem;
            line-height: 1.6;
            margin-bottom: 30px;
        }
        .info-box {
            background: #d4edda;
            border-radius: 10px;
            padding: 20px;
            border-left: 4px solid #28a745;
            margin-bottom: 25px;
        }
        .info-title {
            color: #28a745;
            font-weight: 600;
            margin-bottom: 10px;
        }
        .info-list {
            list-style: none;
            text-align: left;
        }
        .info-list li {
            color: #155724;
            margin-bottom: 5px;
            position: relative;
            padding-left: 20px;
        }
        .info-list li:before {
            content: "✓";
            color: #28a745;
            font-weight: bold;
            position: absolute;
            left: 0;
        }
        .close-info {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            color: #495057;
        }
        @media (max-width: 576px) {
            .success-container { padding: 30px 20px; margin: 10px; }
            .success-title { font-size: 1.8rem; }
        }
    </style>
</head>
<body>
    <div class="success-container">
        <div class="success-icon">
            <span class="checkmark">✓</span>
        </div>
        
        <h1 class="success-title">¡Pago realizado con éxito!</h1>
        
        <p class="success-message">
            Su pago ha sido procesado correctamente.<br>
            Recibirá una confirmación por email en breve.
        </p>
        
        <div class="info-box">
    <div class="info-title">✓ Transacción completada</div>
    <ul class="info-list">
        <li>El pago se ha registrado correctamente</li>
        <li>La factura será procesada en breve</li>
        <li>Gracias por su pago</li>
    </ul>
</div>
        
        <div class="close-info">
            <strong>Ya puede cerrar esta ventana de forma segura.</strong><br>
            Gracias por confiar en nuestros servicios.
        </div>
    </div>

    <script>
        // Auto-cerrar después de 30 segundos (opcional)
        setTimeout(function() {
            if (window.opener) {
                window.close();
            }
        }, 30000);
    </script>
</body>
</html>