<?php
/* Panel de control de pagos Redsys */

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
if (!$res && file_exists("../../main.inc.php")) {
    $res = @include "../../main.inc.php";
}
if (!$res && file_exists("../../../main.inc.php")) {
    $res = @include "../../../main.inc.php";
}
if (!$res) {
    die("Include of main fails");
}

global $langs, $user, $db;

// Libraries
require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/date.lib.php';

// Access control
if (!$user->admin) {
    accessforbidden();
}

// Translations
$langs->loadLangs(array("admin", "bills"));

// Parameters
$action = GETPOST('action', 'aZ09');
$search_ref = GETPOST('search_ref', 'alpha');
$search_status = GETPOST('search_status', 'alpha');

// Función para preparar el head
function redsyspaymentAdminPrepareHead()
{
    global $langs, $conf;

    $h = 0;
    $head = array();

    $head[$h][0] = dol_buildpath("/redsyspayment/admin/setup.php", 1);
    $head[$h][1] = 'Configuración';
    $head[$h][2] = 'settings';
    $h++;
    
    $head[$h][0] = dol_buildpath("/redsyspayment/admin/payments.php", 1);
    $head[$h][1] = 'Pagos';
    $head[$h][2] = 'payments';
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
$page_name = "Pagos Redsys";

llxHeader('', $page_name, '');

// Subheader
$linkback = '<a href="' . DOL_URL_ROOT . '/admin/modules.php?restore_lastsearch_values=1">Volver a módulos</a>';

print load_fiche_titre($page_name, $linkback, 'title_setup');

// Configuration header
$head = redsyspaymentAdminPrepareHead();
print dol_get_fiche_head($head, 'payments', $page_name, -1, "payment");

// Estadísticas
$sql_stats = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid,
    SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END) as total_amount
FROM " . MAIN_DB_PREFIX . "redsys_payment_requests
WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";

$resql = $db->query($sql_stats);
if ($resql) {
    $stats = $db->fetch_object($resql);
}

// Mostrar estadísticas
print '<div class="fichecenter">';
print '<div class="fichehalfleft">';
print '<table class="noborder centpercent">';
print '<tr class="liste_titre"><td colspan="2">Estadísticas últimos 30 días</td></tr>';
print '<tr class="oddeven"><td>Total transacciones</td><td class="right badge">' . ($stats->total ?: 0) . '</td></tr>';
print '<tr class="oddeven"><td>Pagos completados</td><td class="right"><span class="badge badge-status4">' . ($stats->paid ?: 0) . '</span></td></tr>';
print '<tr class="oddeven"><td>Pagos rechazados</td><td class="right"><span class="badge badge-status8">' . ($stats->rejected ?: 0) . '</span></td></tr>';
print '<tr class="oddeven"><td>Pendientes</td><td class="right"><span class="badge badge-status1">' . ($stats->pending ?: 0) . '</span></td></tr>';
print '<tr class="oddeven"><td><strong>Total cobrado</strong></td><td class="right"><strong>' . price($stats->total_amount ?: 0) . '</strong></td></tr>';
print '</table>';
print '</div>';
print '</div>';

print '<div class="clearboth"></div><br>';

// Filtros
print '<form method="POST" action="' . $_SERVER["PHP_SELF"] . '">';
print '<input type="hidden" name="token" value="' . newToken() . '">';

print '<div class="div-table-responsive">';
print '<table class="tagtable noborder liste">';

// Header con filtros
print '<tr class="liste_titre_filter">';
print '<td class="liste_titre"><input type="text" name="search_ref" value="' . $search_ref . '" placeholder="Ref factura"></td>';
print '<td class="liste_titre"></td>';
print '<td class="liste_titre"></td>';
print '<td class="liste_titre">';
print '<select name="search_status" class="flat">';
print '<option value="">-- Estado --</option>';
print '<option value="paid"' . ($search_status == 'paid' ? ' selected' : '') . '>Pagado</option>';
print '<option value="rejected"' . ($search_status == 'rejected' ? ' selected' : '') . '>Rechazado</option>';
print '<option value="pending"' . ($search_status == 'pending' ? ' selected' : '') . '>Pendiente</option>';
print '</select>';
print '</td>';
print '<td class="liste_titre"></td>';
print '<td class="liste_titre"></td>';
print '<td class="liste_titre center">';
print '<input type="image" class="liste_titre" name="button_search" src="' . img_picto('', 'search', '', false, 1) . '" value="">';
print '</td>';
print '</tr>';

// Header
print '<tr class="liste_titre">';
print '<td>Factura</td>';
print '<td>Cliente</td>';
print '<td class="right">Importe</td>';
print '<td class="center">Estado</td>';
print '<td class="center">Código Resp.</td>';
print '<td class="center">Fecha</td>';
print '<td class="center">Acciones</td>';
print '</tr>';

// Obtener pagos
$sql = "SELECT r.*, f.ref as invoice_ref, f.rowid as invoice_id, s.nom as client_name
FROM " . MAIN_DB_PREFIX . "redsys_payment_requests r
LEFT JOIN " . MAIN_DB_PREFIX . "facture f ON r.invoice_id = f.rowid
LEFT JOIN " . MAIN_DB_PREFIX . "societe s ON f.fk_soc = s.rowid
WHERE 1=1";

if ($search_ref) {
    $sql .= " AND f.ref LIKE '%" . $db->escape($search_ref) . "%'";
}
if ($search_status) {
    $sql .= " AND r.status = '" . $db->escape($search_status) . "'";
}

$sql .= " ORDER BY r.created_at DESC LIMIT 100";

$resql = $db->query($sql);

if ($resql) {
    $num = $db->num_rows($resql);
    
    if ($num == 0) {
        print '<tr><td colspan="7" class="center">No hay pagos registrados</td></tr>';
    }
    
    while ($obj = $db->fetch_object($resql)) {
        print '<tr class="oddeven">';
        
        // Factura
        print '<td>';
        if ($obj->invoice_id) {
            print '<a href="' . DOL_URL_ROOT . '/compta/facture/card.php?facid=' . $obj->invoice_id . '">';
            print img_object('', 'bill') . ' ' . $obj->invoice_ref;
            print '</a>';
        } else {
            print '-';
        }
        print '</td>';
        
        // Cliente
        print '<td>' . ($obj->client_name ?: '-') . '</td>';
        
        // Importe
        print '<td class="right">' . price($obj->amount) . '</td>';
        
        // Estado
        print '<td class="center">';
        if ($obj->status == 'paid') {
            print '<span class="badge badge-status4">Pagado</span>';
        } elseif ($obj->status == 'rejected') {
            print '<span class="badge badge-status8">Rechazado</span>';
        } else {
            print '<span class="badge badge-status1">Pendiente</span>';
        }
        print '</td>';
        
        // Código respuesta
        print '<td class="center">';
        if ($obj->response_code !== null) {
            $code = intval($obj->response_code);
            if ($code >= 0 && $code <= 99) {
                print '<span class="badge badge-status4">' . $obj->response_code . '</span>';
            } else {
                print '<span class="badge badge-status8">' . $obj->response_code . '</span>';
            }
            
            // Tooltip con descripción del código
            $desc = '';
            switch($code) {
                case 0: $desc = 'Autorizada'; break;
                case 101: $desc = 'Tarjeta caducada'; break;
                case 129: $desc = 'CVV incorrecto'; break;
                case 180: $desc = 'Tarjeta no válida'; break;
                case 184: $desc = 'Error autenticación'; break;
                case 190: $desc = 'Denegada sin especificar'; break;
                default: 
                    if ($code >= 0 && $code <= 99) $desc = 'Autorizada';
                    else $desc = 'Denegada';
            }
            print ' <span class="classfortooltip" title="' . $desc . '">?</span>';
        } else {
            print '-';
        }
        print '</td>';
        
        // Fecha
        print '<td class="center">' . dol_print_date($db->jdate($obj->payment_date ?: $obj->created_at), 'dayhour') . '</td>';
        
        // Acciones
        print '<td class="center">';
        if ($obj->auth_code) {
            print '<span class="classfortooltip" title="Auth: ' . $obj->auth_code . ' | Tarjeta: ' . $obj->card_number . '">';
            print img_picto('Ver detalles', 'info');
            print '</span>';
        }
        print '</td>';
        
        print '</tr>';
    }
    
    $db->free($resql);
}

print '</table>';
print '</div>';
print '</form>';

// Ver log de notificaciones si existe
$log_file = DOL_DOCUMENT_ROOT . '/custom/redsyspayment/redsys_notifications.log';
if (file_exists($log_file)) {
    print '<br>';
    print '<div class="info">Log de notificaciones: ';
    print '<a href="' . DOL_URL_ROOT . '/document.php?modulepart=redsyspayment&file=redsys_notifications.log" target="_blank">Ver log</a>';
    print ' (' . dol_print_size(filesize($log_file)) . ')';
    print '</div>';
}

print dol_get_fiche_end();

llxFooter();
?>