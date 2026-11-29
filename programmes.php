<?php require_once __DIR__.'/config/bootstrap.php'; $pageTitle='Services & Programmes | PCTIH'; require __DIR__.'/includes/header.php'; ?>
<main>
  <section class="page-hero"><div class="container"><div class="eyebrow">Our services</div><h1>Practical pathways into the digital economy</h1><p>Explore PCTIH's technology and innovation service areas for learners, professionals, schools and organisations.</p></div></section>
  <section class="section"><div class="container grid-3">
<?php $programmes=[
['ICT and Computer Training','Digital literacy and computer fundamentals','Learn essential computer operations, productivity tools and confidence for study or work.','Students, beginners and working professionals.'],
['Software and Web Development','Programming and application creation','Develop practical skills in web technologies, programming and software problem-solving.','Young people, graduates and aspiring developers.'],
['Artificial Intelligence and Data Analysis','Modern data and AI foundations','Explore data interpretation, analytical thinking and responsible uses of artificial intelligence.','Learners, professionals and organisations.'],
['Robotics and STEM Education','Hands-on science and engineering','Experiment with robotics, STEM concepts and project-based problem solving.','Young people, students and schools.'],
['Networking and Cybersecurity','Secure systems and connectivity','Build understanding of networks, digital security and safe technology practices.','IT learners and organisations.'],
['Graphic Design and Digital Media','Visual communication and content creation','Learn design principles and create digital visuals for learning, business and creative projects.','Creators, students and entrepreneurs.'],
['Digital Marketing','Online communication and growth','Understand digital communication, audience engagement and responsible online promotion.','Entrepreneurs, startups and professionals.'],
['Business Technology Solutions','Consulting and digital transformation','Explore technology solutions that improve operations, communication and service delivery.','Businesses, startups and organisations.']
]; foreach($programmes as $p): ?>
    <article class="card"><div class="eyebrow"><?= e($p[1]) ?></div><h3><?= e($p[0]) ?></h3><p><?= e($p[2]) ?></p><p><strong>For:</strong> <?= e($p[3]) ?></p><a class="text-link" href="/community.php">Learn more &rarr;</a></article>
<?php endforeach; ?>
  </div></section>
</main>
<?php require __DIR__.'/includes/footer.php'; ?>
