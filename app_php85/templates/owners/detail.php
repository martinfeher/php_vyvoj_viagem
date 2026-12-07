<?php

use App\Support\Format;
use App\Support\Str;
?>
<p class="back">
  <a href="javascript:history.back()">‹ zpět</a>
  <a href="index.php?url=owners/edit&amp;id=<?php echo (int) $id ?>" class="button edit">Upravit údaje</a>
</p>

<h1>
  <?php echo Str::h($ownerName) ?>
  <?php if (($owner['do_not_contact'] ?? '') === '1') { ?><span class="badge badge_red">neoslovovat</span><?php } ?>
</h1>

<?php echo $flash ?>

<div class="detail_grid">
  <table class="detail">
    <tr><th>ID</th><td><?php echo (int) $owner['id'] ?></td></tr>
    <tr><th>Typ</th><td>Vlastník je <?php echo Format::ownerTypeLabel((string) $owner['type'], true) ?></td></tr>
<?php if ($owner['type'] === 'P') { ?>
    <tr><th>IČO</th><td><?php echo Str::h($owner['ico']) ?></td></tr>
<?php } else { ?>
    <tr><th>Titul</th><td><?php echo Str::h($owner['title']) ?></td></tr>
    <tr><th>Datum narození</th><td><?php echo Format::date($owner['birth_date'] ?? null) ?></td></tr>
<?php } ?>
    <tr><th>Adresa</th><td><?php echo Str::h($owner['street']) ?>, <?php echo Str::h($owner['zip']) ?> <?php echo Str::h($owner['city']) ?></td></tr>
    <tr><th>Obec (KN)</th><td><?php echo Str::h($owner['municipality_name']) ?> <small>(<?php echo Str::h($owner['municipality_code']) ?>, okres <?php echo Str::h($owner['district']) ?>)</small></td></tr>
    <tr><th>Telefon</th><td><?php echo Str::h($owner['phone']) ?></td></tr>
    <tr><th>E-mail</th><td><?php echo Str::h($owner['email']) ?></td></tr>
  </table>

  <table class="detail">
    <tr><th>Termín oslovení</th><td><?php echo Format::date($owner['duedate'] ?? null, 'nenastaven') ?></td></tr>
    <tr><th>Založeno</th><td><?php echo Format::datetime($owner['created_at'] ?? null) ?></td></tr>
    <tr><th>Počet parcel</th><td><?php echo count($parcels) ?></td></tr>
    <tr><th>Výměra celkem</th><td><?php echo Format::area($totalArea) ?></td></tr>
    <tr><th>Výměra dle podílů</th><td><?php echo Format::area(round($shareArea)) ?></td></tr>
    <tr><th>Poznámka</th><td><?php echo nl2br(Str::h($owner['note'])) ?></td></tr>
  </table>
</div>

<h2>Parcely (<?php echo count($parcels) ?>)</h2>

<?php if (count($parcels) === 0) { ?>
  <p class="empty">Vlastník nemá v evidenci žádné parcely.</p>
<?php } else { ?>
  <table class="list">
    <thead>
      <tr>
        <th>Obec</th>
        <th>Katastrální území</th>
        <th>Parcela</th>
        <th>LV</th>
        <th>Druh pozemku</th>
        <th class="right">Výměra</th>
        <th class="right">Podíl</th>
        <th class="right">Výměra podílu</th>
      </tr>
    </thead>
    <tbody>
<?php foreach ($parcels as $p) { ?>
      <tr>
        <td><?php echo Str::h($p['municipality_name']) ?></td>
        <td><?php echo Str::h($p['cadastral_area']) ?> <small>(<?php echo Str::h($p['cadastral_code']) ?>)</small></td>
        <td><?php echo Str::h($p['parcel_number']) ?></td>
        <td><?php echo Str::h($p['lv_number']) ?></td>
        <td><?php echo Str::h(Str::mbUcFirst((string) $p['land_type'])) ?></td>
        <td class="right"><?php echo Format::area((int) $p['area_m2']) ?></td>
        <td class="right"><?php echo Format::share((int) $p['share_num'], (int) $p['share_den']) ?></td>
        <td class="right"><?php echo Format::area(round($p['area_m2'] * $p['share_num'] / $p['share_den'])) ?></td>
      </tr>
<?php } ?>
    </tbody>
  </table>
<?php } ?>

<h2 id="notes">Poznámky (<?php echo count($notes) ?>)</h2>

<form method="post" action="index.php?url=owners/detail&amp;id=<?php echo (int) $id ?>" class="note_form">
  <input type="hidden" name="action" value="add_note">
  <textarea name="note" rows="3" placeholder="Nová poznámka…"></textarea>
  <button type="submit">Přidat poznámku</button>
</form>

<?php if (count($notes) === 0) { ?>
  <p class="empty">Zatím žádné poznámky.</p>
<?php } ?>

<?php foreach ($notes as $n) { ?>
  <div class="note">
    <div class="note_head">
      <b><?php echo Str::h($n['created_by']) ?></b>, <?php echo Format::datetime($n['created_at'] ?? null) ?>
      <a href="index.php?url=owners/detail&amp;id=<?php echo (int) $id ?>&amp;delete_note=<?php echo (int) $n['id'] ?>" class="delete" data-confirm="Opravdu smazat poznámku?">smazat</a>
    </div>
    <div class="note_text"><?php echo nl2br(Str::h($n['note'])) ?></div>
  </div>
<?php } ?>