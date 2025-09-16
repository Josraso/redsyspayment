<?php
/* Copyright (C) 2024
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file        admin/about.php
 * \ingroup     redsyspayment
 * \brief       About page for RedsysPayment module.
 */

// Load Dolibarr environment
$res = 0;
if (!$res && !empty($_SERVER["CONTEXT_DOCUMENT_ROOT"])) {
    $res = @include $_SERVER["CONTEXT_DOCUMENT_ROOT"]."/main.inc.php";
}
$tmp = empty($_SERVER['SCRIPT_FILENAME']) ? '' : $_SERVER['SCRIPT_FILENAME']; $tmp2 = realpath(__FILE__); $i = strlen($tmp) - 1; $j = strlen($tmp2) - 1;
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

// Libraries
require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';

// Translations
$langs->loadLangs(array("admin", "redsyspayment@redsyspayment"));

// Access control
if (!$user->admin) {
    accessforbidden();
}

// Parameters
$action = GETPOST('action', 'aZ09');
$backtopage = GETPOST('backtopage', 'alpha');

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

print dol_get_fiche_head($head, 'about', $page_name, -1, "payment");

// About content
print '<div class="div-table-responsive-no-min">';
print '<table class="noborder centpercent">';

print '<tr class="liste_titre">';
print '<td colspan="2">Acerca del módulo</td>';
print '</tr>';

// Module information
print '<tr class="oddeven">';
print '<td width="30%"><strong>Nombre del módulo</strong></td>';
print '<td>Redsys Payment Module</td>';
print '</tr>';

print '<tr class="oddeven">';
print '<td><strong>Versión</strong></td>';
print '<td>1.0.0</td>';
print '</tr>';

print '<tr class="oddeven">';
print '<td><strong>Autor</strong></td>';
print '<td>Desarrollo personalizado</td>';
print '</tr>';

print '<tr class="oddeven">';
print '<td><strong>Licencia</strong></td>';
print '<td>GPL v3+</td>';
print '</tr>';

print '<tr class="oddeven">';
print '<td><strong>Descripción</strong></td>';
print '<td>Módulo para integrar pagos con la pasarela Redsys (sistema de pago español)</td>';
print '</tr>';

print '</table>';
print '</div>';

print '<br>';

// Features
print '<div class="div-table-responsive-no-min">';
print '<table class="noborder centpercent">';

print '<tr class="liste_titre">';
print '<td colspan="2">Características</td>';
print '</tr>';

$features = array(
    'Integración completa con la pasarela Redsys',
    'Generación automática de enlaces de pago',
    'Procesamiento automático de confirmaciones',
    'Marcado automático de facturas como pagadas',
    'Soporte para modo de pruebas y producción',
    'Interfaz de pago responsive',
    'Validación de firmas digitales',
    'Logging de transacciones',
    'Gestión de errores y reintentos',
    'Compatible con tarjetas Visa, Mastercard y Amex'
);

foreach ($features as $feature) {
    print '<tr class="oddeven">';
    print '<td width="30px"><i class="fa fa-check" style="color: green;"></i></td>';
    print '<td>' . $feature . '</td>';
    print '</tr>';
}

print '</table>';
print '</div>';

print '<br>';

// Installation instructions
print '<div class="div-table-responsive-no-min">';
print '<table class="noborder centpercent">';

print '<tr class="liste_titre">';
print '<td colspan="2">Instrucciones de instalación</td>';
print '</tr>';

print '<tr class="oddeven">';
print '<td colspan="2">';
print '<ol>';
print '<li><strong>Subir archivos:</strong> Copie todos los archivos del módulo a la carpeta <code>htdocs/redsyspayment/</code></li>';
print '<li><strong>Activar módulo:</strong> Vaya a Configuración > Módulos y active "Pagos Redsys"</li>';
print '<li><strong>Configurar parámetros:</strong> Configure el código de comercio, clave secreta y demás parámetros</li>';
print '<li><strong>Verificar configuración:</strong> Use el panel de verificación para comprobar que todo esté correcto</li>';
print '<li><strong>Probar pagos:</strong> Use el modo de pruebas para verificar el funcionamiento</li>';
print '<li><strong>Producción:</strong> Desactive el modo de pruebas cuando esté listo</li>';
print '</ol>';
print '</td>';
print '</tr>';

print '</table>';
print '</div>';

// Page end
print dol_get_fiche_end();

llxFooter();