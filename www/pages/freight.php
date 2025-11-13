<?php
use Xentral\Components\Http\JsonResponse;

class Freight
{
  /** @var erpooSystem $app */
  var $app;

  public function __construct($app, $intern = false)
  {
    $this->app = $app;
    if ($intern) return;

    $this->app->ActionHandlerInit($this);

    // Transport company views
    $this->app->ActionHandler('list', 'FreightList');
    $this->app->ActionHandler('bid', 'FreightBid');
    $this->app->ActionHandler('confirm', 'FreightConfirm');

    // Admin views
    $this->app->ActionHandler('admin_list', 'FreightAdminList');
    $this->app->ActionHandler('admin_create', 'FreightAdminCreate');

    $this->app->DefaultActionHandler('list');
    $this->app->ActionHandlerListen($app);
  }

  private function requireRight($module, $action)
  {
    // Admin users always allowed
    if(method_exists($this->app->User, 'GetType') && $this->app->User->GetType()==='admin'){
      return true;
    }
    if(!$this->app->erp->RechteVorhanden($module, $action)){
      header('HTTP/1.1 403 Forbidden');
      $this->app->Tpl->Set('PAGE','<div class="warning" style="padding:10px;">{|Keine Berechtigung|}</div>');
      if(method_exists($this->app, 'ExitXentral')){
        $this->app->ExitXentral();
      }
      return false;
    }
    return true; 
    
  }

  // Build sidebar entries for this module
  private function FreightMenu()
  {
    if(method_exists($this->app->erp, 'MenuEintrag')){
      $this->app->erp->MenuEintrag('index.php?module=freight&action=list','{|Frachten|}');
      $isAdminType = (method_exists($this->app->User,'GetType') && $this->app->User->GetType()==='admin');
      if($isAdminType || $this->app->erp->RechteVorhanden('freight','admin')){
        $this->app->erp->MenuEintrag('index.php?module=freight&action=admin_list','{|Frachten – Admin Übersicht|}');
        $this->app->erp->MenuEintrag('index.php?module=freight&action=admin_create','{|Neue Fracht anlegen|}');
      }
    }
  }

  // ------------- Transporter: list and status ------------
  public function FreightList()
  {
    if(!$this->requireRight('freight','list')) return;
    $this->FreightMenu();

    $userAdr = (int)$this->app->User->GetAdresse();

    // Available freights
    $available = $this->app->DB->SelectArr(
      "SELECT f.* FROM freight f 
       WHERE (f.assigned_to IS NULL OR f.status IN ('available','won_pending')) 
         AND (f.bid_deadline IS NULL OR f.bid_deadline >= NOW()) 
         AND f.status <> 'confirmed' 
       ORDER BY f.id DESC"
    );

    // Won - pending
    $wonPending = $this->app->DB->SelectArr(
      "SELECT f.* FROM freight f 
       WHERE f.assigned_to = $userAdr AND f.status = 'won_pending' 
       ORDER BY f.id DESC"
    );

    // Confirmed
    $confirmed = $this->app->DB->SelectArr(
      "SELECT f.* FROM freight f 
       WHERE f.assigned_to = $userAdr AND f.status = 'confirmed' 
       ORDER BY f.id DESC"
    );

    // Lost (user bid but not assigned and currently assigned to someone else or confirmed)
    $lost = $this->app->DB->SelectArr(
      "SELECT DISTINCT f.* FROM freight f
        INNER JOIN freight_bid b ON b.freight_id = f.id AND b.adresse = $userAdr
       WHERE (f.assigned_to IS NOT NULL AND f.assigned_to <> $userAdr) OR f.status='confirmed'
       ORDER BY f.id DESC"
    );

    $this->app->Tpl->Set('AVAILABLE_ROWS', $this->renderFreightRows($available, true, $userAdr));
    $this->app->Tpl->Set('WONPENDING_ROWS', $this->renderFreightRows($wonPending, false, $userAdr));
    $this->app->Tpl->Set('CONFIRMED_ROWS', $this->renderFreightRows($confirmed, false, $userAdr));
    $this->app->Tpl->Set('LOST_ROWS', $this->renderFreightRows($lost, false, $userAdr));

    $this->app->Tpl->Parse('PAGE','freight_list.tpl');
  }

  private function renderFreightRows($rows, $withBidForm, $userAdr)
  {
    $html = '';
    if(!empty($rows)){
      foreach($rows as $r){
        $html .= '<tr>';
        $html .= '<td>'.htmlspecialchars($r['origin']).'</td>';
        $html .= '<td>'.htmlspecialchars($r['destination']).'</td>';
        $html .= '<td>'.htmlspecialchars($r['weight']).'</td>';
        $html .= '<td>'.(!empty($r['bid_deadline'])?htmlspecialchars($r['bid_deadline']):'-').'</td>';
        $html .= '<td>'.htmlspecialchars($r['status']).'</td>';
        if($withBidForm){
          $html .= '<td>
            <form method="post" action="index.php?module=freight&action=bid">
              <input type="hidden" name="freight_id" value="'.(int)$r['id'].'" />
              <input type="number" step="0.01" name="amount" placeholder="{|Ihr Preis|}" required />
              <button type="submit" class="button">{|Bieten|}</button>
            </form>
          </td>';
        }else{
          // Show confirm action if assigned to current user and status is won_pending
          if((int)$r['assigned_to'] === (int)$userAdr && $r['status'] === 'won_pending'){
            $html .= '<td>
              <a class="button button-primary" href="index.php?module=freight&action=confirm&freight_id='.(int)$r['id'].'">{|Bestätigen|}</a>
            </td>';
          } else {
            $html .= '<td>-</td>';
          }
        }
        $html .= '</tr>';
      }
    }
    return $html;
  }

  // ------------- Transporter: place a bid (auto-assign lowest) ------------
  public function FreightBid()
  {
    if(!$this->requireRight('freight','list')) return; // same right for bidding

    $freightId = (int)$this->app->Secure->GetPOST('freight_id');
    $amount = (float)$this->app->Secure->GetPOST('amount');
    $userAdr = (int)$this->app->User->GetAdresse();

    if($freightId <= 0 || $amount <= 0){
      $this->app->Tpl->Set('MESSAGE','{|Ungültiges Gebot|}');
      $this->app->Tpl->Parse('PAGE','message.tpl');
      return;
    }

    // Check freight availability
    $freight = $this->app->DB->SelectRow("SELECT * FROM freight WHERE id=$freightId LIMIT 1");
    if(empty($freight) || $freight['status']==='confirmed' || (!empty($freight['bid_deadline']) && $freight['bid_deadline'] < date('Y-m-d H:i:s'))){
      $this->app->Tpl->Set('MESSAGE','{|Fracht nicht verfügbar|}');
      $this->app->Tpl->Parse('PAGE','message.tpl');
      return;
    }

    // Insert bid
    $this->app->DB->Insert("INSERT INTO freight_bid (freight_id, adresse, amount, created_at) VALUES ($freightId, $userAdr, ".number_format($amount,2,'.','').", NOW())");

    // Auto-assign lowest
    $winning = $this->app->DB->SelectRow("SELECT adresse, amount FROM freight_bid WHERE freight_id=$freightId ORDER BY amount ASC, created_at ASC LIMIT 1");
    if(!empty($winning)){
      $assignedTo = (int)$winning['adresse'];
      $status = ($freight['status'] === 'confirmed') ? 'confirmed' : 'won_pending';
      $this->app->DB->Update("UPDATE freight SET assigned_to=".$assignedTo.", status='".$status."', won_at=NOW() WHERE id=$freightId LIMIT 1");
    }

    $this->app->Location->execute('index.php?module=freight&action=list');
  }

  // ------------- Transporter: confirm within time window ------------
  public function FreightConfirm()
  {
    if(!$this->requireRight('freight','list')) return;
    $this->FreightMenu();

    $freightId = (int)$this->app->Secure->GetPOST('freight_id');
    if($freightId <= 0){
      // render confirm form if GET
      $freightId = (int)$this->app->Secure->GetGET('freight_id');
    }
    $userAdr = (int)$this->app->User->GetAdresse();

    $freight = $this->app->DB->SelectRow("SELECT * FROM freight WHERE id=$freightId LIMIT 1");
    if(empty($freight) || (int)$freight['assigned_to'] !== $userAdr){
      $this->app->Tpl->Set('MESSAGE','{|Kein Zugriff|}');
      $this->app->Tpl->Parse('PAGE','message.tpl');
      return;
    }

    if($this->app->Secure->GetPOST('submit')==='1'){
      $license = trim((string)$this->app->Secure->GetPOST('license_plate'));
      $date = trim((string)$this->app->Secure->GetPOST('delivery_date'));

      if($license===' ' || $license===''){
        $this->app->Tpl->Set('MESSAGE','{|Kennzeichen ist erforderlich|}');
        $this->app->Tpl->Parse('PAGE','message.tpl');
        return;
      }

      // time window check (24h default)
      $confirmUntil = strtotime($freight['won_at'].' +24 hours');
      if(!empty($freight['won_at']) && time() > $confirmUntil){
        $this->app->Tpl->Set('MESSAGE','{|Bestätigungszeit abgelaufen|}');
        $this->app->Tpl->Parse('PAGE','message.tpl');
        return;
      }

      $this->app->DB->Insert("INSERT INTO freight_confirmation (freight_id, adresse, license_plate, delivery_date, confirmed_at) VALUES ($freightId, $userAdr, '".$this->app->DB->real_escape_string($license)."', '".$this->app->DB->real_escape_string($date)."', NOW())");
      $this->app->DB->Update("UPDATE freight SET status='confirmed' WHERE id=$freightId LIMIT 1");
      $this->app->Location->execute('index.php?module=freight&action=list');
      return;
    }

    // render form
    $this->app->Tpl->Set('FREIGHT_ID', (int)$freight['id']);
    $this->app->Tpl->Parse('PAGE','freight_confirm.tpl');
  }

  // ------------- Admin: list ------------
  public function FreightAdminList()
  {
    if(!$this->requireRight('freight','admin')) return;
    $this->FreightMenu();

    $rows = $this->app->DB->SelectArr("SELECT f.*, a.name AS assigned_name
      FROM freight f 
      LEFT JOIN adresse a ON a.id=f.assigned_to
      ORDER BY f.id DESC");
    $html='';
    if(!empty($rows)){
      foreach($rows as $r){
        $html .= '<tr>'
          .'<td>'.(int)$r['id'].'</td>'
          .'<td>'.htmlspecialchars($r['origin']).'</td>'
          .'<td>'.htmlspecialchars($r['destination']).'</td>'
          .'<td>'.htmlspecialchars($r['weight']).'</td>'
          .'<td>'.(!empty($r['bid_deadline'])?htmlspecialchars($r['bid_deadline']):'-').'</td>'
          .'<td>'.htmlspecialchars($r['status']).'</td>'
          .'<td>'.htmlspecialchars($r['assigned_name']).'</td>'
          .'</tr>';
      }
    }
    $this->app->Tpl->Set('ADMIN_ROWS',$html);
    $this->app->Tpl->Parse('PAGE','freight_admin_list.tpl');
  }

  // ------------- Admin: create ------------
  public function FreightAdminCreate()
  {
    if(!$this->requireRight('freight','admin')) return;
    $this->FreightMenu();

    if($this->app->Secure->GetPOST('submit')==='1'){
      $origin = trim((string)$this->app->Secure->GetPOST('origin'));
      $destination = trim((string)$this->app->Secure->GetPOST('destination'));
      $weight = (float)$this->app->Secure->GetPOST('weight');
      $deadline = trim((string)$this->app->Secure->GetPOST('bid_deadline'));

      if($origin==='' || $destination==='' || $weight<=0){
        $this->app->Tpl->Set('MESSAGE','{|Bitte alle Pflichtfelder ausfüllen|}');
        $this->app->Tpl->Parse('PAGE','message.tpl');
        return;
      }

      $dl = $deadline!==''? ("'".$this->app->DB->real_escape_string($deadline)."'") : 'NULL';
      $this->app->DB->Insert("INSERT INTO freight (origin, destination, weight, bid_deadline, status, created_at) VALUES ('".$this->app->DB->real_escape_string($origin)."', '".$this->app->DB->real_escape_string($destination)."', ".number_format($weight,2,'.','').", $dl, 'available', NOW())");
      $this->app->Location->execute('index.php?module=freight&action=admin_list');
      return;
    }

    $this->app->Tpl->Parse('PAGE','freight_admin_create.tpl');
  }
}
