<footer class="footer">
  <div class="container footer-grid">
    <div>
      <a class="brand footer-brand" href="/index.php" aria-label="People's Choice Technology and Innovation Hub home"><img class="brand-logo" src="/assets/images/pctih-logo.png" alt=""></a>
      <p>Building the Silicon Valley of Sierra Leone through practical technology education, innovation and digital opportunity.</p>
    </div>
    <div><h3>Explore</h3><a href="/about.php">About us</a><a href="/programmes.php">Programmes</a><a href="/events.php">Events</a></div>
    <div><h3>Community</h3><a href="/resources.php">Learning resources</a><a href="/community.php">Discussions</a><a href="/contact.php">Contact</a></div>
    <div><h3>Stay connected</h3><p>Community news and learning opportunities.</p>
      <form class="newsletter" action="/newsletter.php" method="post">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <label class="sr-only" for="newsletter-email">Email address</label>
        <input id="newsletter-email" type="email" name="email" placeholder="Email address" required>
        <button type="submit">Subscribe</button>
      </form>
    </div>
  </div>
  <div class="container footer-bottom"><span>© <?= date('Y') ?> People's Choice Technology & Innovation Hub</span><span>Learn · Build · Innovate</span></div>
</footer>
<script src="/assets/js/main.js"></script>
</body></html>
