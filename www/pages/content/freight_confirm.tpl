<h1>{|Fracht bestätigen|}</h1>
<form method="post" action="index.php?module=freight&action=confirm">
  <input type="hidden" name="freight_id" value="[FREIGHT_ID]" />
  <input type="hidden" name="submit" value="1" />

  <div class="row">
    <label>{|Kennzeichen|}</label>
    <input type="text" name="license_plate" required />
  </div>
  <div class="row">
    <label>{|Lieferdatum|}</label>
    <input type="date" name="delivery_date" required />
  </div>

  <button type="submit" class="button button-primary">{|Bestätigen|}</button>
</form>
