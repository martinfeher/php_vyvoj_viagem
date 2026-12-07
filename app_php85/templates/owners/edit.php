<?php

use App\Support\Format;
use App\Support\Str;
?>
<p class="back"><a href="index.php?url=owners/detail&amp;id=<?php echo (int) $id ?>">‹ zpět na detail</a></p>

<h1>Úprava vlastníka</h1>

<?php foreach ($errors as $e) { ?>
  <div class="flash flash_error"><?php echo Str::h($e) ?></div>
<?php } ?>

<form method="post" action="index.php?url=owners/edit&amp;id=<?php echo (int) $id ?>" class="edit_form">
  <table class="detail">
<?php if ($owner['type'] === 'P') { ?>
    <tr><th>Název firmy</th><td><input type="text" name="last_name" value="<?php echo Str::h($owner['last_name']) ?>" size="50"></td></tr>
    <tr><th>IČO</th><td><?php echo Str::h($owner['ico']) ?></td></tr>
<?php } else { ?>
    <tr><th>Titul</th><td><input type="text" name="title" value="<?php echo Str::h($owner['title']) ?>" size="10"></td></tr>
    <tr><th>Jméno</th><td><input type="text" name="first_name" value="<?php echo Str::h($owner['first_name']) ?>"></td></tr>
    <tr><th>Příjmení</th><td><input type="text" name="last_name" value="<?php echo Str::h($owner['last_name']) ?>"></td></tr>
<?php } ?>
    <tr><th>Ulice a č. p.</th><td><input type="text" name="street" value="<?php echo Str::h($owner['street']) ?>" size="40"></td></tr>
    <tr><th>PSČ / město</th><td>
      <input type="text" name="zip" value="<?php echo Str::h($owner['zip']) ?>" size="6">
      <input type="text" name="city" value="<?php echo Str::h($owner['city']) ?>" size="30">
    </td></tr>
    <tr><th>Telefon</th><td><input type="text" name="phone" value="<?php echo Str::h($owner['phone']) ?>"></td></tr>
    <tr><th>E-mail</th><td><input type="text" name="email" value="<?php echo Str::h($owner['email']) ?>" size="40"></td></tr>
    <tr><th>Termín oslovení</th><td><input type="date" name="duedate" value="<?php echo ($owner['duedate'] ?? '') == '0000-00-00' ? '' : Str::h($owner['duedate']) ?>"></td></tr>
    <tr><th>Neoslovovat</th><td>
      <label><input type="checkbox" name="do_not_contact" value="1"<?php if (($owner['do_not_contact'] ?? '') === '1') echo ' checked' ?>> vlastník si nepřeje být kontaktován</label>
    </td></tr>
    <tr><th>Poznámka</th><td><textarea name="note" rows="3" cols="60"><?php echo Str::h($owner['note']) ?></textarea></td></tr>
  </table>
  <p><button type="submit">Uložit</button></p>
</form>