<?php

use App\Domain\Owner\OwnerDetailPage;
use App\Domain\OwnerType;
use App\Support\Csrf;
use App\Support\Format;
use App\Support\Str;

/** @var OwnerDetailPage $page */
$owner = $page->owner;
?>
<p class="back">
  <a href="javascript:history.back()">‹ zpět</a>
  <a href="index.php?url=owners/edit&amp;id=<?php echo $page->id ?>" class="button edit">Upravit údaje</a>
</p>

<h1>
  <?php echo Str::h($page->ownerName) ?>
  <?php if ($owner->doNotContact) { ?><span class="badge badge_red">neoslovovat</span><?php } ?>
</h1>

<?php echo $page->flash ?>

<div class="detail_grid">
  <table class="detail">
    <tr><th>ID</th><td><?php echo $owner->id ?></td></tr>
    <tr><th>Typ</th><td>Vlastník je <?php echo Format::ownerTypeLabel($owner->type, true) ?></td></tr>
<?php if ($owner->type === OwnerType::Company) { ?>
    <tr><th>IČO</th><td><?php echo Str::h($owner->ico) ?></td></tr>
<?php } else { ?>
    <tr><th>Titul</th><td><?php echo Str::h($owner->title) ?></td></tr>
    <tr><th>Datum narození</th><td><?php echo Format::date($owner->birthDate) ?></td></tr>
<?php } ?>
    <tr><th>Adresa</th><td><?php echo Str::h($owner->street) ?>, <?php echo Str::h($owner->zip) ?> <?php echo Str::h($owner->city) ?></td></tr>
    <tr><th>Obec (KN)</th><td><?php echo Str::h($owner->municipalityName) ?> <small>(<?php echo Str::h($owner->municipalityCode) ?>, okres <?php echo Str::h($owner->district) ?>)</small></td></tr>
    <tr><th>Telefon</th><td><?php echo Str::h($owner->phone) ?></td></tr>
    <tr><th>E-mail</th><td><?php echo Str::h($owner->email) ?></td></tr>
  </table>

  <table class="detail">
    <tr><th>Termín oslovení</th><td><?php echo Format::date($owner->duedate, 'nenastaven') ?></td></tr>
    <tr><th>Založeno</th><td><?php echo Format::datetime($owner->createdAt) ?></td></tr>
    <tr><th>Počet parcel</th><td><?php echo count($page->parcels) ?></td></tr>
    <tr><th>Výměra celkem</th><td><?php echo Format::area($page->totalArea) ?></td></tr>
    <tr><th>Výměra dle podílů</th><td><?php echo Format::area(round($page->shareArea)) ?></td></tr>
    <tr><th>Poznámka</th><td><?php echo nl2br(Str::h($owner->note)) ?></td></tr>
  </table>
</div>

<h2>Parcely (<?php echo count($page->parcels) ?>)</h2>

<?php if (count($page->parcels) === 0) { ?>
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
<?php foreach ($page->parcels as $p) { ?>
      <tr>
        <td><?php echo Str::h($p->municipalityName) ?></td>
        <td><?php echo Str::h($p->cadastralArea) ?> <small>(<?php echo Str::h($p->cadastralCode) ?>)</small></td>
        <td><?php echo Str::h($p->parcelNumber) ?></td>
        <td><?php echo Str::h($p->lvNumber) ?></td>
        <td><?php echo Str::h(Str::mbUcFirst($p->landType)) ?></td>
        <td class="right"><?php echo Format::area($p->areaM2) ?></td>
        <td class="right"><?php echo Format::share($p->shareNum, $p->shareDen) ?></td>
        <td class="right"><?php echo Format::area(round($p->areaM2 * $p->shareNum / $p->shareDen)) ?></td>
      </tr>
<?php } ?>
    </tbody>
  </table>
<?php } ?>

<h2 id="notes">Poznámky (<?php echo count($page->notes) ?>)</h2>

<form method="post" action="index.php?url=owners/detail&amp;id=<?php echo $page->id ?>" class="note_form">
  <?php echo Csrf::hiddenField() ?>
  <input type="hidden" name="action" value="add_note">
  <textarea name="note" rows="3" placeholder="Nová poznámka…"></textarea>
  <button type="submit">Přidat poznámku</button>
</form>

<?php if (count($page->notes) === 0) { ?>
  <p class="empty">Zatím žádné poznámky.</p>
<?php } ?>

<?php foreach ($page->notes as $n) { ?>
  <div class="note">
    <div class="note_head">
      <b><?php echo Str::h($n->createdBy) ?></b>, <?php echo Format::datetime($n->createdAt) ?>
      <form method="post" action="index.php?url=owners/detail&amp;id=<?php echo $page->id ?>" class="note_delete_form">
        <?php echo Csrf::hiddenField() ?>
        <input type="hidden" name="action" value="delete_note">
        <input type="hidden" name="note_id" value="<?php echo (int) $n->id ?>">
        <button type="submit" class="delete" data-confirm="Opravdu smazat poznámku?">smazat</button>
      </form>
    </div>
    <div class="note_text"><?php echo nl2br(Str::h($n->note)) ?></div>
  </div>
<?php } ?>