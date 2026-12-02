<?php require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/guards.php';
$currentUser = require_role('buyer'); ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>TechHub - Contact Us</title>
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; font-family: Arial, Helvetica, sans-serif; }
  body { background: #f5f3ef; color: #222; }
  .page-content { max-width: 1000px; margin: 0 auto; padding: 36px 40px 48px; }
  .breadcrumb { margin-bottom: 10px; color: #999; font-size: 12px; }
  h1 { margin-bottom: 8px; font-size: 32px; }
  .subtitle { margin-bottom: 24px; color: #666; font-size: 14px; line-height: 1.5; }
  .contact-card { padding: 28px; border-radius: 8px; background: #fff; box-shadow: 0 1px 3px rgba(0,0,0,.05); }
  .contact-card h2 { margin-bottom: 16px; color: #1f3d2b; font-size: 19px; }
  .contact-row { margin-bottom: 16px; }
  .contact-row:last-child { margin-bottom: 0; }
  .contact-row strong { display: block; margin-bottom: 5px; font-size: 13px; }
  .contact-row p, .contact-row a { color: #444; font-size: 14px; line-height: 1.6; }
  .contact-row a { color: #2e8b57; }
  @media (max-width: 760px) { .page-content { padding: 26px 18px 36px; } }
</style>
<link rel="stylesheet" href="<?php echo htmlspecialchars(url('includes/buyer-header.css'), ENT_QUOTES, 'UTF-8'); ?>">
</head>
<body>
  <?php include '../includes/buyer-header.php'; ?>
  <main class="page-content">
    <p class="breadcrumb">Home / Contact Us</p>
    <h1>Contact Us</h1>
    <p class="subtitle">Get in touch with the TechHub team using the contact details below.</p>
    <section class="contact-card">
      <h2>Contact Details</h2>
      <div class="contact-row"><strong>Address</strong><p>123 Tech Avenue, Innovation District</p></div>
      <div class="contact-row"><strong>Email</strong><a href="mailto:hello@techhub.com">hello@techhub.com</a></div>
      <div class="contact-row"><strong>Phone</strong><a href="tel:+18008324658">+1 (800) 832-4658</a></div>
    </section>
  </main>
  <?php include '../includes/buyer-footer.php'; ?>
</body>
</html>
