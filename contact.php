<?php require_once __DIR__.'/config/bootstrap.php'; $pageTitle='Contact | PCTIH'; require __DIR__.'/includes/header.php'; $success=false;
if($_SERVER['REQUEST_METHOD']==='POST'){
 csrf_validate();
 $name=trim($_POST['name']??'');$email=trim($_POST['email']??'');$subject=trim($_POST['subject']??'');$message=trim($_POST['message']??'');
 if($name&&filter_var($email,FILTER_VALIDATE_EMAIL)&&$message){
  $db->prepare("INSERT INTO contact_messages(name,email,subject,message) VALUES(?,?,?,?)")->execute([$name,$email,$subject,$message]);$success=true;
 }
}
?>
<main><section class="page-hero"><div class="container"><div class="eyebrow">Contact us</div><h1>Start a conversation</h1><p>For programme enquiries, partnerships, volunteering or general questions.</p></div></section><section class="section"><div class="container content-grid"><div><div class="card"><h2>Send a message</h2><?php if($success):?><div class="alert alert-success">Thank you. Your message has been received.</div><?php endif;?><form method="post" class="form-grid"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><div class="field"><label>Full name</label><input name="name" required></div><div class="field"><label>Email address</label><input type="email" name="email" required></div><div class="field field-full"><label>Subject</label><select name="subject"><option>General enquiry</option><option>Partnership</option><option>Volunteer enquiry</option><option>Programme information</option></select></div><div class="field field-full"><label>Message</label><textarea name="message" required></textarea></div><div class="field-full"><button class="btn btn-primary">Send message</button></div></form></div></div><aside><div class="card"><h3>Contact information</h3><p><strong>Organisation</strong><br><span style="color:var(--muted)">People's Choice Technology & Innovation Hub (PCTIH)</span></p><p><strong>Location</strong><br><span style="color:var(--muted)">Freetown, Sierra Leone</span></p><p><strong>Established</strong><br><span style="color:var(--muted)">June 2025</span></p></div></aside></div></section></main>
<?php require __DIR__.'/includes/footer.php'; ?>
