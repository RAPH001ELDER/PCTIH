<?php require_once __DIR__.'/config/bootstrap.php'; $pageTitle='Events | PCTIH'; require __DIR__.'/includes/header.php';
$events=firebase_backend_enabled()?firestore_all('events'):$db->query("SELECT * FROM events ORDER BY event_date")->fetchAll();
if(firebase_backend_enabled())usort($events,static fn($a,$b)=>strcmp((string)($a['event_date']??''),(string)($b['event_date']??'')));
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['register'])){
 csrf_validate(); require_login();
 if(firebase_backend_enabled()){
  $eventId=trim((string)($_POST['event_id']??''));$uid=(string)$_SESSION['user']['id'];$event=firestore_get('events',$eventId);
  $alreadyRegistered=false;
  foreach(firestore_all('event_registrations') as $registration){if((string)($registration['event_id']??'')===$eventId&&(string)($registration['user_id']??'')===$uid){$alreadyRegistered=true;break;}}
  if(!$event||!in_array($event['status']??'', ['Upcoming','Registration Open'],true)){$flash='This event is not accepting registrations.';}
  elseif($alreadyRegistered){$flash='You are already registered for this event.';}
  else{firestore_create('event_registrations',['event_id'=>$eventId,'user_id'=>$uid,'status'=>'Registered','created_at'=>gmdate('c')]);$flash='You are registered for the event.';}
 }else{$eventId=(int)$_POST['event_id'];$uid=(int)$_SESSION['user']['id'];try{$stmt=$db->prepare("INSERT INTO event_registrations(event_id,user_id) VALUES(?,?)");$stmt->execute([$eventId,$uid]);$flash='You are registered for the event.';}catch(PDOException $e){$flash='You are already registered or the event could not accept your registration.';}}
}
?>
<main><section class="page-hero"><div class="container"><div class="eyebrow">Events & workshops</div><h1>Learn in person or online</h1><p>View community activities, register for upcoming sessions and track your participation.</p></div></section>
<section class="section"><div class="container"><?php if(!empty($flash)): ?><div class="alert alert-success"><?= e($flash) ?></div><?php endif; ?><div class="grid-3">
<?php foreach($events as $event): ?><article id="event-<?= e($event['id']) ?>" class="card event-card"><div class="card-body"><span class="tag"><?= e($event['status']) ?></span><div class="event-meta"><?= date('D, d M Y · g:i A',strtotime($event['event_date'])) ?></div><h3><?= e($event['title']) ?></h3><p><?= e($event['description']) ?></p><p><strong>Location:</strong> <?= e($event['location']) ?> · <strong>Capacity:</strong> <?= (int)$event['capacity'] ?></p><?php if(is_logged_in()&&in_array($event['status'],['Upcoming','Registration Open'])): ?><form method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="event_id" value="<?= e($event['id']) ?>"><button class="btn btn-primary" name="register" value="1">Register</button></form><?php elseif(!is_logged_in()): ?><a class="btn btn-secondary" href="/auth/login.php">Sign in to register</a><?php endif;?></div></article><?php endforeach; ?></div></div></section></main>
<?php require __DIR__.'/includes/footer.php'; ?>
