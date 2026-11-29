<?php require_once __DIR__.'/config/bootstrap.php'; $pageTitle='PCTIH | Learn. Build. Innovate.'; require __DIR__.'/includes/header.php';
if(firebase_backend_enabled()){
 $upcoming=array_values(array_filter(firestore_all('events'),static fn($event)=>!in_array($event['status']??'', ['Completed','Cancelled'],true)));
 usort($upcoming,static fn($a,$b)=>strcmp((string)($a['event_date']??''),(string)($b['event_date']??'')));
 $upcoming=array_slice($upcoming,0,3);
}else{$upcoming=$db->query("SELECT * FROM events WHERE status!='Completed' AND status!='Cancelled' ORDER BY event_date LIMIT 3")->fetchAll();}
?>
<main>
  <section class="hero">
    <div class="container hero-grid">
      <div>
        <div class="eyebrow">People's Choice Technology & Innovation Hub</div>
        <h1>Building the future through <span>practical technology.</span></h1>
        <p class="hero-copy">PCTIH empowers young people, professionals, schools and businesses in Freetown and across Sierra Leone with accessible digital education and hands-on innovation.</p>
        <div class="hero-actions">
          <a class="btn btn-primary" href="/auth/register.php">Join the community</a>
          <a class="btn btn-secondary" href="/programmes.php">Explore our programmes</a>
        </div>
      </div>
      <div class="hero-visual">
        <div class="photo-frame"><img src="https://images.unsplash.com/photo-1522202176988-66273c2fd55f?auto=format&fit=crop&w=900&q=85" alt="Students collaborating around technology"></div>
        <div class="float-card"><strong>Learn together</strong>Training · Mentorship · Innovation</div>
      </div>
    </div>
  </section>
  <section class="section"><div class="container"><div class="section-head"><div><div class="eyebrow">What we offer</div><h2>Learn. Build. Connect.</h2></div><a class="text-link" href="/programmes.php">View all programmes →</a></div>
    <div class="grid-3">
      <article class="card"><div class="card-icon">01</div><h3>Practical training</h3><p>Build digital skills through ICT, software, AI, STEM and cybersecurity learning.</p></article>
      <article class="card"><div class="card-icon">02</div><h3>Professional mentorship</h3><p>Get guidance across multiple technology disciplines and career pathways.</p></article>
      <article class="card"><div class="card-icon">03</div><h3>Innovation community</h3><p>Collaborate on ideas, projects and opportunities in Sierra Leone's digital economy.</p></article>
    </div>
  </section>
  <section class="section section-alt"><div class="container"><div class="section-head"><div><div class="eyebrow">Community calendar</div><h2>Upcoming events</h2></div><a class="text-link" href="/events.php">Explore all events →</a></div>
    <div class="grid-3"><?php foreach($upcoming as $event): ?><article class="card event-card"><div class="card-body"><span class="tag"><?= e($event['status']) ?></span><div class="event-meta"><?= date('D, d M Y · g:i A',strtotime($event['event_date'])) ?></div><h3><?= e($event['title']) ?></h3><p><?= e(mb_strimwidth($event['description'],0,110,'…')) ?></p><a class="text-link" href="/events.php#event-<?= e($event['id']) ?>">View details →</a></div></article><?php endforeach; ?></div>
  </div></section>
  <section class="impact-strip"><div class="container impact-grid"><div><strong>Accessible</strong><span>Affordable learning opportunities</span></div><div><strong>Hands-on</strong><span>Skills built through practice</span></div><div><strong>Mentored</strong><span>Support for every learner</span></div><div><strong>Forward-thinking</strong><span>Ready for the digital economy</span></div></div></section>
  <section class="section"><div class="container quote-grid"><article class="card quote-card"><div class="eyebrow">Why PCTIH</div><h2>Technology education should be practical, inclusive and connected to real opportunity.</h2><p>PCTIH responds to limited facilities, internet access, practical skills and exposure to emerging technology with accessible training and a collaborative learning environment.</p></article><article class="card"><div class="eyebrow">Learning resources</div><h3>Build your digital foundation</h3><p>Explore materials for computer literacy, programming, AI, cybersecurity, networking and digital design.</p><a class="btn btn-primary" href="/resources.php">Browse resources</a></article></div></section>
</main>
<?php require __DIR__.'/includes/footer.php'; ?>
