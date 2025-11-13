<style>
  .freight-admin-form{max-width:800px;margin:0 20px 20px 260px}
  .freight-admin-form .row{margin-bottom:12px;display:flex;gap:12px;align-items:center}
  .freight-admin-form label{width:220px;display:inline-block}
  .freight-admin-form input{flex:1}
</style>

<div class="freight-admin-form">
  <h1>{|Neue Fracht anlegen|}</h1>
  <form method="post" action="index.php?module=freight&action=admin_create">
    <input type="hidden" name="submit" value="1" />

    <div class="row">
      <label>{|Ursprung|}</label>
      <input type="text" name="origin" required />
    </div>
    <div class="row">
      <label>{|Ziel|}</label>
      <input type="text" name="destination" required />
    </div>
    <div class="row">
      <label>{|Gewicht (kg)|}</label>
      <input type="number" step="0.01" name="weight" required />
    </div>
    <div class="row">
      <label>{|Gebotsfrist (optional)|}</label>
      <input type="datetime-local" name="bid_deadline" />
    </div>

    <button type="submit" class="button button-primary">{|Anlegen|}</button>
  </form>
</div>
