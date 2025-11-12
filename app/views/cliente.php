<?php
$id = (int)($_GET['id'] ?? 0);
$c = $pdo->prepare("SELECT * FROM customers WHERE id=:id"); $c->execute([':id'=>$id]); $c = $c->fetch(PDO::FETCH_ASSOC);
if (!$c) { echo '<div class="card">Cliente no encontrado</div>'; return; }
$vehicles = $pdo->prepare("SELECT * FROM vehicles WHERE customer_id=:id ORDER BY plate"); $vehicles->execute([':id'=>$id]); $vehicles = $vehicles->fetchAll(PDO::FETCH_ASSOC);
$vid = (int)($_GET['vehicle'] ?? ($vehicles[0]['id'] ?? 0));
$history = [];
if ($vid) {
  $q = $pdo->prepare("
    SELECT s.*, st.name as service_name
    FROM services s JOIN service_types st ON st.id = s.service_type_id
    WHERE s.vehicle_id=:vid ORDER BY date DESC
  ");
  $q->execute([':vid'=>$vid]);
  $history = $q->fetchAll(PDO::FETCH_ASSOC);
}
?>
<div class="card">
  <div class="profile">
    <img src="<?= htmlspecialchars($c['photo_url'] ?: '../assets/img/user.png') ?>" alt="Foto">
    <div>
      <div style="font-size:20px; font-weight:700"><?= htmlspecialchars($c['name']) ?></div>
      <div class="small"><?= htmlspecialchars($c['email']) ?> · <?= htmlspecialchars($c['phone']) ?></div>
    </div>
  </div>
</div>
<div class="grid grid-2">
  <div class="card">
    <h3>Vehículos</h3>
    <?php if (!$vehicles) { echo '<div class="small">No tiene vehículos registrados.</div>'; } else { ?>
    <ul>
      <?php foreach ($vehicles as $v) { ?>
        <li style="margin:6px 0">
          <a class="btn <?= $vid==$v['id']?'':'secondary' ?>" href="?page=cliente&id=<?= $id ?>&vehicle=<?= $v['id'] ?>">
            <?= htmlspecialchars($v['plate'].' · '.$v['brand'].' '.$v['model'].' ('.$v['year'].')') ?>
          </a>
        </li>
      <?php } ?>
    </ul>
    <?php } ?>
  </div>
  <div class="card">
    <h3>Historial del vehículo</h3>
    <?php if (!$vid) { echo '<div class="small">Selecciona un vehículo para ver su historial.</div>'; } else { ?>
      <table class="table">
        <thead><tr><th>Fecha</th><th>Servicio</th><th>Técnico</th><th>Costo</th><th>Obs.</th></tr></thead>
        <tbody>
        <?php foreach ($history as $h) { ?>
          <tr>
            <td><?= htmlspecialchars($h['date']) ?></td>
            <td><?= htmlspecialchars($h['service_name']) ?></td>
            <td><?= htmlspecialchars($h['technician']) ?></td>
            <td>$<?= number_format($h['cost'],0,',','.') ?></td>
            <td><?= htmlspecialchars($h['notes']) ?></td>
          </tr>
        <?php } ?>
        </tbody>
      </table>
    <?php } ?>
  </div>
</div>
