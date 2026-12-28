<?php
/**
 * Panel de leads · Mudanzas Estrés Cero
 * Lista los pedidos de presupuesto guardados en la base de datos, con su origen de pauta.
 * La clave se configura en config.local.php ('panel_clave').
 */
declare(strict_types=1);
require dirname(__DIR__) . '/lib.php';

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Strict',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_name('mec_panel');
session_start();
header('X-Robots-Tag: noindex, nofollow');
header('X-Frame-Options: DENY');

$config = mec_config();
$clave = (string) ($config['panel_clave'] ?? '');
$e = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}
$csrf = $_SESSION['csrf'];
$csrfOk = static fn(): bool => hash_equals($csrf, (string) ($_POST['csrf'] ?? ''));

// ---------- Ingreso y salida ----------
$error = '';
if (isset($_GET['salir'])) {
    $_SESSION = [];
    session_destroy();
    header('Location: ./');
    exit;
}
if (($_POST['accion'] ?? '') === 'ingresar') {
    if ($clave !== '' && $csrfOk() && hash_equals($clave, (string) ($_POST['clave'] ?? ''))) {
        session_regenerate_id(true);
        $_SESSION['ok'] = true;
        header('Location: ./');
        exit;
    }
    sleep(2);
    $error = 'La clave no es correcta.';
}
$logueado = !empty($_SESSION['ok']) && $clave !== '';

function fuente(array $l): string
{
    if (!empty($l['utm_source'])) {
        return (string) $l['utm_source'];
    }
    if (!empty($l['gclid']) || !empty($l['gbraid']) || !empty($l['wbraid'])) {
        return 'google (clic de anuncio)';
    }
    if (!empty($l['fbclid'])) {
        return 'meta (clic de anuncio)';
    }
    if (!empty($l['referrer'])) {
        $h = parse_url((string) $l['referrer'], PHP_URL_HOST);
        return $h ? 'referido: ' . preg_replace('/^www\./', '', $h) : 'directo';
    }
    return 'directo';
}

$db = $logueado ? mec_db() : null;

// ---------- Cambiar estado o notas ----------
if ($db && ($_POST['accion'] ?? '') === 'estado' && $csrfOk()) {
    $id = (int) ($_POST['id'] ?? 0);
    $estado = (string) ($_POST['estado'] ?? '');
    $notas = mb_substr(trim((string) ($_POST['notas'] ?? '')), 0, 2000);
    if ($id > 0 && isset(MEC_ESTADOS[$estado])) {
        $db->prepare('UPDATE leads SET estado = ?, notas = ?, actualizado = ? WHERE id = ?')->execute([$estado, $notas, mec_ahora(), $id]);
    }
    header('Location: ./?' . http_build_query(array_intersect_key($_GET, array_flip(['estado', 'q', 'desde', 'hasta']))) . '#lead-' . $id);
    exit;
}

// ---------- Filtros ----------
$f = [
    'estado' => isset(MEC_ESTADOS[$_GET['estado'] ?? '']) ? $_GET['estado'] : '',
    'q' => mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 80),
    'desde' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET['desde'] ?? '')) ? $_GET['desde'] : '',
    'hasta' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET['hasta'] ?? '')) ? $_GET['hasta'] : '',
];
$leads = [];
$porEstado = [];
$porFuente = [];
if ($db) {
    $where = [];
    $args = [];
    if ($f['estado'] !== '') { $where[] = 'estado = ?'; $args[] = $f['estado']; }
    if ($f['q'] !== '') {
        $where[] = '(nombre LIKE ? OR telefono LIKE ? OR email LIKE ? OR origen LIKE ? OR destino LIKE ? OR utm_campaign LIKE ?)';
        array_push($args, ...array_fill(0, 6, '%' . $f['q'] . '%'));
    }
    if ($f['desde'] !== '') { $where[] = 'creado >= ?'; $args[] = $f['desde'] . ' 00:00:00'; }
    if ($f['hasta'] !== '') { $where[] = 'creado <= ?'; $args[] = $f['hasta'] . ' 23:59:59'; }
    $sql = 'SELECT * FROM leads' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY id DESC';
    $exportar = isset($_GET['exportar']);
    if (!$exportar) {
        $sql .= ' LIMIT 500';
    }
    $st = $db->prepare($sql);
    $st->execute($args);
    $leads = $st->fetchAll();

    if ($exportar) {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="leads-mudanzas-estres-cero-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'wb');
        fwrite($out, "\xEF\xBB\xBF");
        $cols = ['id', 'creado', 'estado', 'nombre', 'telefono', 'email', 'origen', 'destino', 'carga', 'fecha_mudanza', 'acceso_origen', 'acceso_destino', 'extras', 'comentarios', 'utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'gclid', 'gbraid', 'wbraid', 'fbclid', 'landing', 'referrer', 'notas'];
        fputcsv($out, array_merge($cols, ['fuente']), ';');
        foreach ($leads as $l) {
            $fila = array_map(static fn($c) => preg_match('/^[=+\-@]/', (string) $l[$c]) ? "'" . $l[$c] : $l[$c], $cols);
            $fila[] = fuente($l);
            fputcsv($out, $fila, ';');
        }
        exit;
    }
    foreach ($leads as $l) {
        $porEstado[$l['estado']] = ($porEstado[$l['estado']] ?? 0) + 1;
        $fu = fuente($l);
        $porFuente[$fu] = ($porFuente[$fu] ?? 0) + 1;
    }
    arsort($porFuente);
}
?>
<!DOCTYPE html>
<html lang="es-AR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Panel de leads · Mudanzas Estrés Cero</title>
<link rel="icon" type="image/png" href="../assets/img/favicon.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:ital,wght@0,400;0,600;0,700;0,800;1,900&display=swap" rel="stylesheet">
<style>
:root{--a:#fdc50a;--n:#0e0e10;--n2:#17171c;--n3:#23232b;--g:#b9b9c4;--c:#f4f3ef}
*{box-sizing:border-box}
body{margin:0;font:15px/1.5 Inter,system-ui,sans-serif;background:var(--c);color:#1b1b20}
header{background:var(--n);color:#fff;border-bottom:4px solid var(--a)}
header div{max-width:1400px;margin:auto;padding:14px 20px;display:flex;align-items:center;justify-content:space-between;gap:16px}
header strong{font-weight:900;font-style:italic;font-size:1.2rem}header strong span{color:var(--a)}
header a{color:var(--a);text-decoration:none;font-weight:700}
main{max-width:1400px;margin:auto;padding:24px 20px 60px}
.login{max-width:380px;margin:80px auto;background:#fff;padding:32px;border-radius:18px;border-top:8px solid var(--a)}
h1{font-weight:900;font-style:italic;letter-spacing:-.02em;margin:0 0 16px}
label{font-weight:700;display:block;margin-bottom:6px}
input,select,textarea{font:inherit;border:2px solid #e4e1d8;border-radius:10px;padding:9px 12px;background:#fff;width:100%}
input:focus,select:focus,textarea:focus{outline:none;border-color:var(--a)}
button,.btn{font:inherit;font-weight:800;border:0;border-radius:999px;padding:10px 18px;background:var(--n);color:var(--a);cursor:pointer;text-decoration:none;display:inline-block}
.btn.am{background:var(--a);color:var(--n)}
.err{background:#fdecec;color:#8a1c1c;padding:10px 14px;border-radius:10px;margin-bottom:14px;font-weight:600}
.aviso{background:#fff7d6;border:2px solid var(--a);padding:16px 18px;border-radius:14px;margin-bottom:18px}
.resumen{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin-bottom:18px}
.caja{background:#fff;border-radius:14px;padding:14px 16px}
.caja b{display:block;font-size:1.8rem;font-weight:900;font-style:italic;line-height:1.1}
.caja small{color:#666}
.fuentes{background:#fff;border-radius:14px;padding:14px 16px;margin-bottom:18px}
.fuentes ul{list-style:none;margin:8px 0 0;padding:0;display:flex;flex-wrap:wrap;gap:8px}
.fuentes li{background:var(--c);border-radius:999px;padding:5px 12px;font-weight:600}
form.filtros{display:grid;grid-template-columns:2fr 1fr 1fr 1fr auto auto;gap:10px;align-items:end;margin-bottom:18px;background:#fff;padding:14px;border-radius:14px}
@media(max-width:900px){form.filtros{grid-template-columns:1fr 1fr}}
.lead{background:#fff;border-radius:14px;padding:16px 18px;margin-bottom:12px;display:grid;grid-template-columns:1.2fr 1.6fr 1fr 1.2fr;gap:16px;border-left:6px solid var(--a)}
.lead.ganado{border-left-color:#1f9d55}.lead.perdido{border-left-color:#bbb}.lead.contactado,.lead.presupuestado{border-left-color:#3b2fa0}
@media(max-width:1000px){.lead{grid-template-columns:1fr}}
.lead h3{margin:0 0 2px;font-size:1.05rem}
.lead p{margin:0 0 4px}.m{color:#666;font-size:.86rem}
.wa{color:#128c4a;font-weight:700;text-decoration:none}
.tag{display:inline-block;background:var(--n);color:var(--a);border-radius:999px;padding:2px 10px;font-size:.78rem;font-weight:700;margin:2px 4px 2px 0}
.lead form{display:grid;gap:8px}.lead textarea{min-height:60px}
.vacio{background:#fff;border-radius:14px;padding:30px;text-align:center;color:#666}
</style>
</head>
<body>
<header><div><strong>Mudanzas <span>Estrés Cero</span> · leads</strong><?php if ($logueado): ?><a href="?salir=1">Salir</a><?php endif; ?></div></header>
<main>
<?php if (!$logueado): ?>
  <form class="login" method="post">
    <h1>Panel de leads</h1>
    <?php if ($clave === ''): ?>
      <div class="aviso">Falta configurar la clave del panel: agregá <b>'panel_clave'</b> en config.local.php.</div>
    <?php else: ?>
      <?php if ($error): ?><div class="err"><?= $e($error) ?></div><?php endif; ?>
      <label for="clave">Clave</label>
      <input id="clave" name="clave" type="password" autocomplete="current-password" required autofocus>
      <input type="hidden" name="accion" value="ingresar">
      <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
      <p><button type="submit">Entrar</button></p>
    <?php endif; ?>
  </form>
<?php elseif (!$db): ?>
  <div class="aviso"><b>No hay conexión con la base de datos.</b> Revisá db_nombre, db_usuario y db_clave en config.local.php. Mientras tanto, los pedidos se guardan en leads/presupuestos.csv y llegan por mail.</div>
<?php else: ?>
  <div class="resumen">
    <div class="caja"><b><?= count($leads) ?></b><small>Leads con estos filtros</small></div>
    <?php foreach (MEC_ESTADOS as $k => $nombre): ?>
      <div class="caja"><b><?= (int) ($porEstado[$k] ?? 0) ?></b><small><?= $e($nombre) ?></small></div>
    <?php endforeach; ?>
  </div>
  <?php if ($porFuente): ?>
  <div class="fuentes"><b>De dónde llegaron</b>
    <ul><?php foreach ($porFuente as $fu => $n): ?><li><?= $e($fu) ?>: <?= (int) $n ?></li><?php endforeach; ?></ul>
  </div>
  <?php endif; ?>
  <form class="filtros" method="get">
    <div><label for="q">Buscar</label><input id="q" name="q" value="<?= $e($f['q']) ?>" placeholder="Nombre, teléfono, dirección o campaña"></div>
    <div><label for="estado">Estado</label><select id="estado" name="estado"><option value="">Todos</option><?php foreach (MEC_ESTADOS as $k => $nombre): ?><option value="<?= $e($k) ?>"<?= $f['estado'] === $k ? ' selected' : '' ?>><?= $e($nombre) ?></option><?php endforeach; ?></select></div>
    <div><label for="desde">Desde</label><input id="desde" type="date" name="desde" value="<?= $e($f['desde']) ?>"></div>
    <div><label for="hasta">Hasta</label><input id="hasta" type="date" name="hasta" value="<?= $e($f['hasta']) ?>"></div>
    <button type="submit">Filtrar</button>
    <a class="btn am" href="?<?= $e(http_build_query(array_filter($f) + ['exportar' => 1])) ?>">Exportar CSV</a>
  </form>

  <?php if (!$leads): ?><div class="vacio">Todavía no hay pedidos con estos filtros.</div><?php endif; ?>
  <?php foreach ($leads as $l):
      $tel = mec_tel_internacional((string) $l['telefono']);
      $fm = $l['fecha_mudanza'] ? implode('/', array_reverse(explode('-', substr((string) $l['fecha_mudanza'], 0, 10)))) : '-';
  ?>
  <article class="lead <?= $e($l['estado']) ?>" id="lead-<?= (int) $l['id'] ?>">
    <div>
      <h3><?= $e($l['nombre']) ?></h3>
      <p><?php if ($tel): ?><a class="wa" href="https://wa.me/<?= $e($tel) ?>" target="_blank" rel="noopener">WhatsApp <?= $e($l['telefono']) ?></a><?php else: ?><?= $e($l['telefono']) ?><?php endif; ?></p>
      <?php if ($l['email']): ?><p class="m"><?= $e($l['email']) ?></p><?php endif; ?>
      <p class="m">Recibido <?= $e(date('d/m/Y H:i', strtotime((string) $l['creado']))) ?> · #<?= (int) $l['id'] ?></p>
    </div>
    <div>
      <p><b>Origen:</b> <?= $e($l['origen']) ?> <span class="m">(<?= $e($l['acceso_origen'] ?: 'acceso sin indicar') ?>)</span></p>
      <p><b>Destino:</b> <?= $e($l['destino']) ?> <span class="m">(<?= $e($l['acceso_destino'] ?: 'acceso sin indicar') ?>)</span></p>
      <p><b>Lleva:</b> <?= nl2br($e($l['carga'])) ?></p>
      <p><b>Fecha:</b> <?= $e($fm) ?><?php if ($l['extras']): ?> · <b>Extras:</b> <?= $e($l['extras']) ?><?php endif; ?></p>
      <?php if ($l['comentarios']): ?><p class="m"><?= nl2br($e($l['comentarios'])) ?></p><?php endif; ?>
    </div>
    <div>
      <span class="tag"><?= $e(fuente($l)) ?></span>
      <?php if ($l['utm_medium']): ?><p class="m">Medio: <?= $e($l['utm_medium']) ?></p><?php endif; ?>
      <?php if ($l['utm_campaign']): ?><p class="m">Campaña: <?= $e($l['utm_campaign']) ?></p><?php endif; ?>
      <?php if ($l['utm_content']): ?><p class="m">Anuncio: <?= $e($l['utm_content']) ?></p><?php endif; ?>
      <?php if ($l['utm_term']): ?><p class="m">Término: <?= $e($l['utm_term']) ?></p><?php endif; ?>
      <p class="m">Mail: <?= $l['mail_enviado'] ? 'enviado' : 'no' ?> · Meta API: <?= $l['capi_enviado'] ? 'enviado' : 'no' ?></p>
    </div>
    <form method="post" action="?<?= $e(http_build_query(array_filter($f))) ?>">
      <select name="estado" aria-label="Estado"><?php foreach (MEC_ESTADOS as $k => $nombre): ?><option value="<?= $e($k) ?>"<?= $l['estado'] === $k ? ' selected' : '' ?>><?= $e($nombre) ?></option><?php endforeach; ?></select>
      <textarea name="notas" aria-label="Notas" placeholder="Notas: precio pasado, seguimiento…"><?= $e($l['notas']) ?></textarea>
      <input type="hidden" name="id" value="<?= (int) $l['id'] ?>">
      <input type="hidden" name="accion" value="estado">
      <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
      <button type="submit">Guardar</button>
    </form>
  </article>
  <?php endforeach; ?>
<?php endif; ?>
</main>
</body>
</html>
