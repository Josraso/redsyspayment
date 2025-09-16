<?php
/* Copyright (C) 2024
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file        admin/setup.php
 * \ingroup     redsyspayment
 * \brief       RedsysPayment setup page.
 */

// Load Dolibarr environment
$res = 0;
if (!$res && !empty($_SERVER["CONTEXT_DOCUMENT_ROOT"])) {
    $res = @include $_SERVER["CONTEXT_DOCUMENT_ROOT"]."/main.inc.php";
}
$tmp = empty($_SERVER['SCRIPT_FILENAME']) ? '' : $_SERVER['SCRIPT_FILENAME']; 
$tmp2 = realpath(__FILE__); 
$i = strlen($tmp) - 1; 
$j = strlen($tmp2) - 1;
while ($i > 0 && $j > 0 && isset($tmp[$i]) && isset($tmp2[$j]) && $tmp[$i] == $tmp2[$j]) {
    $i--; $j--;
}
if (!$res && $i > 0 && file_exists(substr($tmp, 0, ($i + 1))."/main.inc.php")) {
    $res = @include substr($tmp, 0, ($i + 1))."/main.inc.php";
}
if (!$res && $i > 0 && file_exists(dirname(substr($tmp, 0, ($i + 1)))."/main.inc.php")) {
    $res = @include dirname(substr($tmp, 0, ($i + 1)))."/main.inc.php";
}
if (!$res && file_exists("../../main.inc.php")) {
    $res = @include "../../main.inc.php";
}
if (!$res && file_exists("../../../main.inc.php")) {
    $res = @include "../../../main.inc.php";
}
if (!$res) {
    die("Include of main fails");
}

global $langs, $user;

// Libraries
require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';

// Translations
$langs->loadLangs(array("admin", "redsyspayment@redsyspayment"));

// Parameters
$action = GETPOST('action', 'aZ09');
$backtopage = GETPOST('backtopage', 'alpha');

if (empty($user->admin)) {
    accessforbidden();
}

/*
 * Actions
 */

if ($action == 'update') {
    $merchant_code = GETPOST('REDSYS_MERCHANT_CODE', 'alpha');
    $secret_key = GETPOST('REDSYS_SECRET_KEY', 'alpha');
    $terminal = GETPOST('REDSYS_TERMINAL', 'alpha');
    $currency = GETPOST('REDSYS_CURRENCY', 'alpha');
    $test_mode = GETPOST('REDSYS_TEST_MODE', 'alpha');
    $merchant_name = GETPOST('REDSYS_MERCHANT_NAME', 'alpha');
    $bank_account_id = GETPOST('REDSYS_BANK_ACCOUNT_ID', 'int');

    // IMPORTANTE: NO modificar la clave, guardarla tal cual viene
    // Las claves de Redsys vienen en diferentes formatos según el banco
    $secret_key = trim($secret_key);

    // Validar terminal (debe ser numérico de 3 dígitos)
    if (empty($terminal)) {
        $terminal = '001';
    } else {
        $terminal = str_pad($terminal, 3, '0', STR_PAD_LEFT);
    }

    // Validate required fields
    $error = 0;
    if (empty($merchant_code)) {
        setEventMessages('El código de comercio es obligatorio', null, 'errors');
        $error++;
    }
    if (empty($secret_key)) {
        setEventMessages('La clave secreta es obligatoria', null, 'errors');
        $error++;
    }
    if (empty($merchant_name)) {
        setEventMessages('El nombre del comercio es obligatorio', null, 'errors');
        $error++;
    }

    if (!$error) {
        $res = dolibarr_set_const($db, "REDSYS_MERCHANT_CODE", $merchant_code, 'chaine', 0, '', $conf->entity);
        // Guardar directamente en la BD sin usar la función de Dolibarr
$sql = "INSERT INTO ".MAIN_DB_PREFIX."const (name, value, type, visible, note, entity) 
        VALUES ('REDSYS_SECRET_KEY', '".$db->escape($secret_key)."', 'chaine', 0, '', ".$conf->entity.")
        ON DUPLICATE KEY UPDATE value = '".$db->escape($secret_key)."'";
$db->query($sql);
        $res = dolibarr_set_const($db, "REDSYS_TERMINAL", $terminal, 'chaine', 0, '', $conf->entity);
        $res = dolibarr_set_const($db, "REDSYS_CURRENCY", $currency ? $currency : '978', 'chaine', 0, '', $conf->entity);
        $res = dolibarr_set_const($db, "REDSYS_TEST_MODE", $test_mode, 'chaine', 0, '', $conf->entity);
        $res = dolibarr_set_const($db, "REDSYS_MERCHANT_NAME", $merchant_name, 'chaine', 0, '', $conf->entity);
        $res = dolibarr_set_const($db, "REDSYS_BANK_ACCOUNT_ID", $bank_account_id, 'chaine', 0, '', $conf->entity);

        if ($res > 0) {
            setEventMessages('Configuración guardada correctamente', null, 'mesgs');
        } else {
            setEventMessages('Error al guardar la configuración', null, 'errors');
        }
    }
}

// Función temporal para preparar el head
function redsyspaymentAdminPrepareHead()
{
    global $langs, $conf;

    $h = 0;
    $head = array();

    $head[$h][0] = dol_buildpath("/redsyspayment/admin/setup.php", 1);
    $head[$h][1] = 'Configuración';
    $head[$h][2] = 'settings';
    $h++;

    $head[$h][0] = dol_buildpath("/redsyspayment/admin/about.php", 1);
    $head[$h][1] = 'Acerca de';
    $head[$h][2] = 'about';
    $h++;

    return $head;
}

/*
 * View
 */

$form = new Form($db);

$help_url = '';
$page_name = "Configuración Redsys";

llxHeader('', $page_name, $help_url);

// Subheader
$linkback = '<a href="' . ($backtopage ? $backtopage : DOL_URL_ROOT . '/admin/modules.php?restore_lastsearch_values=1') . '">Volver a la lista de módulos</a>';

print load_fiche_titre($page_name, $linkback, 'title_setup');

// Configuration header
$head = redsyspaymentAdminPrepareHead();

print dol_get_fiche_head($head, 'settings', $page_name, -1, "payment");

// Setup page goes here
print '<form method="POST" action="'.$_SERVER['PHP_SELF'].'">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="action" value="update">';

print '<table class="noborder centpercent">';

print '<tr class="liste_titre">';
print '<td>Parámetro</td>';
print '<td>Valor</td>';
print '</tr>';

// Test Mode PRIMERO para destacarlo
print '<tr class="oddeven">';
print '<td><strong>Modo de pruebas</strong></td>';
print '<td>';
$test_mode_value = empty($conf->global->REDSYS_TEST_MODE) ? 0 : $conf->global->REDSYS_TEST_MODE;
print '<select name="REDSYS_TEST_MODE" onchange="updateTestValues(this.value)" style="padding: 5px; font-size: 14px;">';
print '<option value="0"'.($test_mode_value == '0' ? ' selected' : '').'>No - Producción</option>';
print '<option value="1"'.($test_mode_value == '1' ? ' selected' : '').'>Sí - Pruebas</option>';
print '</select>';
print '<br><small>En modo pruebas use los valores de ejemplo que aparecen abajo</small>';
print '</td>';
print '</tr>';

// Merchant Code
print '<tr class="oddeven">';
print '<td class="fieldrequired">Código de comercio (FUC)</td>';
print '<td>';
print '<input type="text" name="REDSYS_MERCHANT_CODE" id="merchant_code" value="'.(empty($conf->global->REDSYS_MERCHANT_CODE) ? '' : $conf->global->REDSYS_MERCHANT_CODE).'" size="20" required>';
print ' <button type="button" onclick="setTestValue(\'merchant_code\', \'999008881\')" style="font-size: 11px;">Usar valor de prueba</button>';
print '<br><small>Para pruebas use: <strong>999008881</strong></small>';
print '</td>';
print '</tr>';

// Secret Key - CAMPO VISIBLE (NO PASSWORD)
print '<tr class="oddeven">';
print '<td class="fieldrequired">Clave secreta SHA-256</td>';
print '<td>';
print '<input type="text" name="REDSYS_SECRET_KEY" id="secret_key" value="'.(empty($conf->global->REDSYS_SECRET_KEY) ? '' : $conf->global->REDSYS_SECRET_KEY).'" size="50" required style="font-family: monospace; background: #f5f5f5; padding: 5px;">';
print ' <button type="button" onclick="setTestValue(\'secret_key\', \'sq7HjrUOBfKmC576ILgskD5srU870gJ7\')" style="font-size: 11px;">Usar clave de prueba</button>';
print '<br><small>Para pruebas use: <strong>sq7HjrUOBfKmC576ILgskD5srU870gJ7</strong></small>';
print '<br><small style="color: #666;">La clave debe introducirse exactamente como la proporciona el banco (sin modificar)</small>';
print '</td>';
print '</tr>';

// Merchant Name
print '<tr class="oddeven">';
print '<td class="fieldrequired">Nombre del comercio</td>';
print '<td>';
print '<input type="text" name="REDSYS_MERCHANT_NAME" id="merchant_name" value="'.(empty($conf->global->REDSYS_MERCHANT_NAME) ? '' : $conf->global->REDSYS_MERCHANT_NAME).'" size="30" required>';
print '<br><small>Nombre que aparecerá en el TPV (máx. 25 caracteres)</small>';
print '</td>';
print '</tr>';

// Terminal
print '<tr class="oddeven">';
print '<td>Terminal</td>';
print '<td>';
print '<input type="text" name="REDSYS_TERMINAL" id="terminal" value="'.(empty($conf->global->REDSYS_TERMINAL) ? '001' : $conf->global->REDSYS_TERMINAL).'" size="5">';
print ' <button type="button" onclick="setTestValue(\'terminal\', \'001\')" style="font-size: 11px;">Usar valor por defecto</button>';
print '<br><small>Número de terminal (normalmente <strong>001</strong>)</small>';
print '</td>';
print '</tr>';

// Currency
print '<tr class="oddeven">';
print '<td>Moneda</td>';
print '<td>';
$currency_value = empty($conf->global->REDSYS_CURRENCY) ? '978' : $conf->global->REDSYS_CURRENCY;
print '<select name="REDSYS_CURRENCY">';
print '<option value="978"'.($currency_value == '978' ? ' selected' : '').'>978 - Euro (EUR)</option>';
print '<option value="840"'.($currency_value == '840' ? ' selected' : '').'>840 - Dólar USA (USD)</option>';
print '<option value="826"'.($currency_value == '826' ? ' selected' : '').'>826 - Libra Esterlina (GBP)</option>';
print '</select>';
print '</td>';
print '</tr>';

// Bank Account
print '<tr class="oddeven">';
print '<td>Cuenta bancaria</td>';
print '<td>';
if (is_object($form)) {
    $bank_account_value = empty($conf->global->REDSYS_BANK_ACCOUNT_ID) ? 0 : $conf->global->REDSYS_BANK_ACCOUNT_ID;
    print $form->select_comptes($bank_account_value, 'REDSYS_BANK_ACCOUNT_ID', 0, '', 1, '', 0, 'minwidth300', 1);
} else {
    print '<input type="number" name="REDSYS_BANK_ACCOUNT_ID" value="'.(empty($conf->global->REDSYS_BANK_ACCOUNT_ID) ? '' : $conf->global->REDSYS_BANK_ACCOUNT_ID).'">';
}
print '<br><small>Cuenta bancaria donde se registrarán los pagos</small>';
print '</td>';
print '</tr>';

print '</table>';

// JavaScript para autocompletar valores de prueba
print '<script>
function setTestValue(fieldId, value) {
    document.getElementById(fieldId).value = value;
}

function updateTestValues(testMode) {
    if (testMode == "1") {
        // Si se activa el modo de pruebas, sugerir valores
        if (confirm("¿Desea usar los valores de prueba estándar de Redsys?")) {
            document.getElementById("merchant_code").value = "999008881";
            document.getElementById("secret_key").value = "sq7HjrUOBfKmC576ILgskD5srU870gJ7";
            document.getElementById("terminal").value = "001";
            if (!document.getElementById("merchant_name").value) {
                document.getElementById("merchant_name").value = "TEST SHOP";
            }
        }
    }
}
</script>';

print '<br><div class="center">';
print '<input type="submit" class="button button-edit" value="Guardar">';
print '</div>';
// Botón para ver pagos
print '<br><div class="center">';
print '<a href="' . dol_buildpath('/redsyspayment/admin/payments.php', 1) . '" class="button">Ver historial de pagos</a>';
print '</div>';
print '</form>';

// Test connection section
print '<br>';
print '<table class="noborder centpercent">';
print '<tr class="liste_titre">';
print '<td colspan="2">Estado de la configuración</td>';
print '</tr>';

// Configuration status
$config_ok = true;
$config_errors = array();

if (empty($conf->global->REDSYS_MERCHANT_CODE)) {
    $config_ok = false;
    $config_errors[] = 'El código de comercio es obligatorio';
}
if (empty($conf->global->REDSYS_SECRET_KEY)) {
    $config_ok = false;
    $config_errors[] = 'La clave secreta es obligatoria';
}
if (empty($conf->global->REDSYS_MERCHANT_NAME)) {
    $config_ok = false;
    $config_errors[] = 'El nombre del comercio es obligatorio';
}

print '<tr class="oddeven">';
print '<td>Estado general</td>';
print '<td>';
if ($config_ok) {
    print '<span class="badge badge-status4 badge-status">✓ Configuración correcta</span>';
} else {
    print '<span class="badge badge-status8 badge-status">✗ Configuración incompleta</span>';
    print '<br>';
    foreach ($config_errors as $error) {
        print '<div class="error">'.$error.'</div>';
    }
}
print '</td>';
print '</tr>';

if ($config_ok) {
    $gateway_url = !empty($conf->global->REDSYS_TEST_MODE) ? 
        'https://sis-t.redsys.es:25443/sis/realizarPago' : 
        'https://sis.redsys.es/sis/realizarPago';
    
    print '<tr class="oddeven">';
    print '<td>URL de la pasarela</td>';
    print '<td><code>'.$gateway_url.'</code></td>';
    print '</tr>';

    print '<tr class="oddeven">';
    print '<td>Modo actual</td>';
    print '<td>';
    if (!empty($conf->global->REDSYS_TEST_MODE)) {
        print '<span class="badge badge-status1 badge-status" style="background: orange;">MODO DE PRUEBAS</span>';
    } else {
        print '<span class="badge badge-status4 badge-status">MODO PRODUCCIÓN</span>';
    }
    print '</td>';
    print '</tr>';
    
    // Mostrar valores actuales
    print '<tr class="oddeven">';
    print '<td>Configuración actual</td>';
    print '<td>';
    print '<div style="background: #f5f5f5; padding: 10px; border-radius: 5px; font-family: monospace; font-size: 12px;">';
    print 'FUC: <strong>' . $conf->global->REDSYS_MERCHANT_CODE . '</strong><br>';
    print 'Terminal: <strong>' . $conf->global->REDSYS_TERMINAL . '</strong><br>';
    print 'Clave (longitud): <strong>' . strlen($conf->global->REDSYS_SECRET_KEY) . ' caracteres</strong><br>';
    print 'Primeros 10 caracteres: <strong>' . substr($conf->global->REDSYS_SECRET_KEY, 0, 10) . '...</strong>';
    print '</div>';
    print '</td>';
    print '</tr>';
}

print '</table>';

// Documentation section
print '<br>';
print '<table class="noborder centpercent">';
print '<tr class="liste_titre">';
print '<td colspan="2">Información importante</td>';
print '</tr>';

print '<tr class="oddeven">';
print '<td width="200px"><strong>Tarjetas de prueba</strong></td>';
print '<td>';
print '<div class="info" style="background: #e3f2fd; padding: 15px; border-radius: 5px;">';
print '<strong>Para el modo de pruebas:</strong><br>';
print '• Visa: <code>4548 8120 4940 0004</code><br>';
print '• Mastercard: <code>5453 0100 0000 0070</code><br>';
print '• Caducidad: <code>12/49</code><br>';
print '• CVV: <code>123</code><br>';
print '<br><em>Estas tarjetas SOLO funcionan con el código de comercio de pruebas (999008881)</em>';
print '</div>';
print '</td>';
print '</tr>';

print '<tr class="oddeven">';
print '<td><strong>Configuración de pruebas</strong></td>';
print '<td>';
print '<div style="background: #fff3cd; padding: 15px; border-radius: 5px; border-left: 4px solid #ffc107;">';
print '<strong>Valores exactos para el entorno de pruebas:</strong><br>';
print '• Código de comercio: <code>999008881</code><br>';
print '• Terminal: <code>001</code><br>';
print '• Clave secreta: <code>sq7HjrUOBfKmC576ILgskD5srU870gJ7</code><br>';
print '<br><em>Importante: La clave debe copiarse exactamente como está, sin espacios ni modificaciones.</em>';
print '</div>';
print '</td>';
print '</tr>';

print '<tr class="oddeven">';
print '<td><strong>Enlaces útiles</strong></td>';
print '<td>';
print '<a href="' . dol_buildpath('/redsyspayment/verify_config.php', 1) . '" class="button" target="_blank">Verificar configuración</a> ';
print '<a href="https://pagosonline.redsys.es/entornosPruebas.html" class="button" target="_blank">Documentación Redsys</a>';
print '</td>';
print '</tr>';

print '</table>';

// Page end
print dol_get_fiche_end();

llxFooter();