<footer class="buyer-footer">
  <div>
    <h2>Privacy &amp; Legal</h2>
    <a href="<?php echo url('buyer/privacy.php'); ?>">Privacy Policy</a>
    <a href="<?php echo url('buyer/terms.php'); ?>">Terms of Service</a>
  </div>
  <div>
    <h2>Contact Us</h2>
    <a href="<?php echo url('buyer/contact.php'); ?>">Contact Us</a>
    <a href="mailto:hello@techhub.com">hello@techhub.com</a>
    <?php include __DIR__ . '/social-media-links.php'; ?>
  </div>
  <div>
    <h2>Reviews</h2>
    <a href="<?php echo url('buyer/reviews.php'); ?>">View Reviews</a>
    <a href="<?php echo url('buyer/submit-review.php'); ?>">Submit a Review</a>
  </div>
  <div>
    <h2>About TechHub</h2>
    <a href="<?php echo url('buyer/information.php#mission'); ?>">Our Mission</a>
    <a href="<?php echo url('buyer/information.php#vision'); ?>">Our Vision</a>
    <a class="buyer-footer-learn" href="<?php echo url('buyer/information.php#about'); ?>">Learn More</a>
  </div>
</footer>
