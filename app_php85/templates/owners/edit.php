<?php

use App\Domain\Owner\OwnerEditForm;
use App\Domain\OwnerType;
use App\Support\Csrf;
use App\Support\Http;
use App\Support\Str;

/** @var OwnerEditForm $form */
?>
<p class="back"><a href="<?php echo Str::h(Http::to('/owners/' . $form->id)) ?>">‹ zpět na detail</a></p>

<h1>Úprava vlastníka</h1>

<?php foreach ($form->errors as $e) { ?>
  <div class="flash flash_error"><?php echo Str::h($e) ?></div>
<?php } ?>

<form method="post" action="<?php echo Str::h(Http::to('/owners/' . $form->id . '/edit')) ?>" class="edit_form">
  <?php echo Csrf::hiddenField() ?>
  <table class="detail">
<?php if ($form->type === OwnerType::Company) { ?>
    <tr><th>Název firmy</th><td><input type="text" name="last_name" value="<?php echo Str::h($form->lastName) ?>" size="50"></td></tr>
    <tr><th>IČO</th><td><?php echo Str::h($form->ico) ?></td></tr>
<?php } else { ?>
    <tr><th>Titul</th><td><input type="text" name="title" value="<?php echo Str::h($form->title) ?>" size="10"></td></tr>
    <tr><th>Jméno</th><td><input type="text" name="first_name" value="<?php echo Str::h($form->firstName) ?>"></td></tr>
    <tr><th>Příjmení</th><td><input type="text" name="last_name" value="<?php echo Str::h($form->lastName) ?>"></td></tr>
<?php } ?>
    <tr><th>Ulice a č. p.</th><td><input type="text" name="street" value="<?php echo Str::h($form->street) ?>" size="40"></td></tr>
    <tr><th>PSČ / město</th><td>
      <input type="text" name="zip" value="<?php echo Str::h($form->zip) ?>" size="6">
      <input type="text" name="city" value="<?php echo Str::h($form->city) ?>" size="30">
    </td></tr>
    <tr><th>Telefon</th><td><input type="text" name="phone" value="<?php echo Str::h($form->phone) ?>"></td></tr>
    <tr><th>E-mail</th><td><input type="text" name="email" value="<?php echo Str::h($form->email) ?>" size="40"></td></tr>
    <tr><th>Termín oslovení</th><td><input type="date" name="duedate" value="<?php echo Str::h($form->duedate) ?>"></td></tr>
    <tr><th>Neoslovovat</th><td>
      <label><input type="checkbox" name="do_not_contact" value="1"<?php if ($form->doNotContact) echo ' checked' ?>> vlastník si nepřeje být kontaktován</label>
    </td></tr>
    <tr><th>Poznámka</th><td><textarea name="note" rows="3" cols="60"><?php echo Str::h($form->note) ?></textarea></td></tr>
  </table>
  <p><button type="submit">Uložit</button></p>
</form>