<?php
/**
 * Redsys Payment Actions Hook
 * Professional integration with Dolibarr invoice interface
 */

class ActionsRedsysPayment
{
    public $db;
    public $error = '';
    public $errors = array();
    public $results = array();
    public $resprints;

    public function __construct($db)
    {
        $this->db = $db;
    }

    public function formObjectOptions($parameters, &$object, &$action, $hookmanager)
    {
        global $conf, $user, $langs, $db;

        // Validar contexto
        if (!isset($parameters['currentcontext']) || $parameters['currentcontext'] !== 'invoicecard') {
            return 0;
        }

        // Validar objeto factura
        if (!is_object($object) || !isset($object->element) || $object->element !== 'facture') {
            return 0;
        }

        if (!isset($object->id) || $object->id <= 0) {
            return 0;
        }

        // Verificar que el módulo está activo
        if (empty($conf->global->MAIN_MODULE_REDSYSPAYMENT)) {
            return 0;
        }

        // Verificar configuración
        if (empty($conf->global->REDSYS_MERCHANT_CODE) || 
            empty($conf->global->REDSYS_SECRET_KEY) || 
            empty($conf->global->REDSYS_MERCHANT_NAME)) {
            return 0;
        }

        // Solo mostrar en facturas validadas y no pagadas
        if ($object->statut != 1 || $object->paye == 1) {
            return 0;
        }

        // Generar enlace de pago
        $payment_link = $this->generatePaymentLink($object);

        if (!$payment_link) {
            return 0;
        }

        // HTML profesional para el enlace de pago
        $this->resprints = '
        <style>
            .redsys-payment-section {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                border-radius: 8px;
                padding: 20px;
                margin: 15px 0;
                box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            }
            
            .redsys-header {
                display: flex;
                align-items: center;
                justify-content: space-between;
                margin-bottom: 15px;
            }
            
            .redsys-title {
                color: white;
                font-size: 16px;
                font-weight: 600;
                display: flex;
                align-items: center;
                gap: 8px;
            }
            
            .redsys-badge {
                background: rgba(255,255,255,0.2);
                color: white;
                padding: 4px 8px;
                border-radius: 4px;
                font-size: 11px;
                font-weight: 500;
            }
            
            .redsys-link-container {
                background: white;
                border-radius: 6px;
                padding: 12px;
                display: flex;
                gap: 10px;
                align-items: center;
            }
            
            .redsys-link-input {
                flex: 1;
                padding: 10px;
                border: 1px solid #e0e0e0;
                border-radius: 4px;
                font-size: 13px;
                font-family: monospace;
                background: #f8f9fa;
                color: #495057;
            }
            
            .redsys-link-input:focus {
                outline: none;
                border-color: #667eea;
                background: white;
            }
            
            .redsys-btn {
                padding: 10px 16px;
                border: none;
                border-radius: 4px;
                font-size: 13px;
                font-weight: 500;
                cursor: pointer;
                transition: all 0.3s;
                display: flex;
                align-items: center;
                gap: 6px;
            }
            
            .redsys-btn-copy {
                background: #28a745;
                color: white;
            }
            
            .redsys-btn-copy:hover {
                background: #218838;
                transform: translateY(-1px);
            }
            
            .redsys-btn-copy.copied {
                background: #17a2b8;
            }
            
            .redsys-btn-open {
                background: #007bff;
                color: white;
                text-decoration: none;
            }
            
            .redsys-btn-open:hover {
                background: #0056b3;
                transform: translateY(-1px);
            }
            
            .redsys-info {
                display: flex;
                align-items: center;
                gap: 15px;
                margin-top: 12px;
                padding-top: 12px;
                border-top: 1px solid rgba(255,255,255,0.2);
            }
            
            .redsys-info-item {
                color: rgba(255,255,255,0.9);
                font-size: 12px;
                display: flex;
                align-items: center;
                gap: 5px;
            }
            
            .redsys-icon {
                width: 16px;
                height: 16px;
                fill: currentColor;
            }
            
            @media (max-width: 768px) {
                .redsys-link-container {
                    flex-direction: column;
                }
                
                .redsys-link-input,
                .redsys-btn {
                    width: 100%;
                    justify-content: center;
                }
            }
        </style>
        
        <div class="redsys-payment-section">
            <div class="redsys-header">
                <div class="redsys-title">
                    <svg class="redsys-icon" viewBox="0 0 24 24">
                        <path d="M20,8H4V6H20M20,18H4V12H20M20,4H4C2.89,4 2,4.89 2,6V18A2,2 0 0,0 4,20H20A2,2 0 0,0 22,18V6C22,4.89 21.1,4 20,4Z" fill="currentColor"/>
                    </svg>
                    Pago con Tarjeta
                </div>
                <span class="redsys-badge">REDSYS</span>
            </div>
            
            <div class="redsys-link-container">
                <input 
                    type="text" 
                    id="redsys_link_' . $object->id . '" 
                    value="' . htmlspecialchars($payment_link) . '" 
                    readonly 
                    class="redsys-link-input"
                    onclick="this.select();"
                >
                
                <button 
                    type="button" 
                    onclick="copyRedsysLink(' . $object->id . ')" 
                    class="redsys-btn redsys-btn-copy"
                    id="redsys_copy_' . $object->id . '"
                >
                    <svg class="redsys-icon" viewBox="0 0 24 24">
                        <path d="M19,21H8V7H19M19,5H8A2,2 0 0,0 6,7V21A2,2 0 0,0 8,23H19A2,2 0 0,0 21,21V7A2,2 0 0,0 19,5M16,1H4A2,2 0 0,0 2,3V17H4V3H16V1Z" fill="currentColor"/>
                    </svg>
                    <span>Copiar</span>
                </button>
                
                <a 
                    href="' . htmlspecialchars($payment_link) . '" 
                    target="_blank" 
                    class="redsys-btn redsys-btn-open"
                >
                    <svg class="redsys-icon" viewBox="0 0 24 24">
                        <path d="M14,3V5H17.59L7.76,14.83L9.17,16.24L19,6.41V10H21V3M19,19H5V5H12V3H5C3.89,3 3,3.9 3,5V19A2,2 0 0,0 5,21H19A2,2 0 0,0 21,19V12H19V19Z" fill="currentColor"/>
                    </svg>
                    <span>Abrir</span>
                </a>
            </div>
            
            <div class="redsys-info">
                <div class="redsys-info-item">
                    <svg class="redsys-icon" viewBox="0 0 24 24">
                        <path d="M12,1L3,5V11C3,16.5 6.8,21.7 12,23C17.2,21.7 21,16.5 21,11V5L12,1Z" fill="currentColor"/>
                    </svg>
                    Pago 100% seguro
                </div>
                <div class="redsys-info-item">
                    <svg class="redsys-icon" viewBox="0 0 24 24">
                        <path d="M12,2A10,10 0 0,1 22,12A10,10 0 0,1 12,22A10,10 0 0,1 2,12A10,10 0 0,1 12,2M12,4A8,8 0 0,0 4,12A8,8 0 0,0 12,20A8,8 0 0,0 20,12A8,8 0 0,0 12,4M11,16.5L6.5,12L7.91,10.59L11,13.67L16.59,8.09L18,9.5L11,16.5Z" fill="currentColor"/>
                    </svg>
                    Validado por el banco
                </div>
                <div class="redsys-info-item">
                    <svg class="redsys-icon" viewBox="0 0 24 24">
                        <path d="M12,3L1,9L12,15L21,10.09V17H23V9M5,13.18V17.18L12,21L19,17.18V13.18L12,17L5,13.18Z" fill="currentColor"/>
                    </svg>
                    PCI DSS Certificado
                </div>
            </div>
        </div>
        
        <script>
        function copyRedsysLink(id) {
            var input = document.getElementById("redsys_link_" + id);
            var button = document.getElementById("redsys_copy_" + id);
            var buttonText = button.querySelector("span");
            
            // Seleccionar y copiar
            input.select();
            input.setSelectionRange(0, 99999); // Para móviles
            
            try {
                document.execCommand("copy");
                
                // Feedback visual
                button.classList.add("copied");
                buttonText.textContent = "¡Copiado!";
                
                // Restaurar después de 2 segundos
                setTimeout(function() {
                    button.classList.remove("copied");
                    buttonText.textContent = "Copiar";
                }, 2000);
            } catch(err) {
                alert("Error al copiar el enlace");
            }
            
            // Deseleccionar el texto
            window.getSelection().removeAllRanges();
        }
        </script>';
        
        return 0;
    }

    private function generatePaymentLink($invoice)
    {
        global $conf;
        
        // Obtener URL base
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'];
        $base_path = DOL_URL_ROOT;
        
        // URL al formulario de pago
        $base_url = $protocol . '://' . $host . $base_path . '/custom/redsyspayment';
        
        // IMPORTANTE: Usar exactamente el mismo formato de hash que en payment_form.php
        // Formato: invoice_id + ref + amount (con 2 decimales) + salt
        $amount_formatted = number_format($invoice->total_ttc, 2, '.', '');
        $hash_string = $invoice->id . '|' . $invoice->ref . '|' . $amount_formatted . '|REDSYS2024';
        $security_hash = hash('sha256', $hash_string);
        
        // Parámetros del enlace
        $params = array(
            'invoice' => $invoice->id,
            'amount' => $amount_formatted,
            'ref' => $invoice->ref,
            'hash' => $security_hash
        );
        
        return $base_url . '/payment_form.php?' . http_build_query($params);
    }

    public function doActions($parameters, &$object, &$action, $hookmanager) { 
        return 0; 
    }
    
    public function getNomUrl($parameters, &$object, &$action, $hookmanager) { 
        return 0; 
    }
}
?>