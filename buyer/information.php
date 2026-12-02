<?php require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/guards.php';
$currentUser = require_role('buyer'); ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>TechHub - Marketplace Information</title>
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; font-family: Arial, Helvetica, sans-serif; }
  body { background: #f5f3ef; color: #222; }
  .header { background: #1f3d2b; display: flex; align-items: center; padding: 14px 40px; gap: 20px; }
  .logo { color: #fff; font-size: 22px; font-weight: bold; letter-spacing: 1px; white-space: nowrap; }
  .logo span { font-weight: normal; opacity: .85; }
  .header-center { flex: 1; display: flex; justify-content: center; }
  .search { width: 100%; max-width: 620px; padding: 8px 12px; border-radius: 4px; background: #fff; color: #888; font-size: 13px; }
  .account { color: #f0a500; font-size: 13px; text-decoration: none; }
  .nav { display: flex; align-items: center; flex-wrap: wrap; gap: 24px; padding: 14px 40px; border-bottom: 1px solid #e5e5e5; background: #fff; font-size: 14px; }
  .nav a { color: #333; text-decoration: none; }
  .nav .active { color: #2e8b57; font-weight: bold; }
  .nav-right { margin-left: auto; }
  .wrapper { max-width: 1000px; margin: 0 auto; padding: 36px 40px 48px; }
  .breadcrumb { margin-bottom: 10px; color: #999; font-size: 12px; }
  h1 { margin-bottom: 8px; font-size: 32px; }
  .subtitle { margin-bottom: 24px; color: #666; font-size: 14px; line-height: 1.5; }
  .card { margin-bottom: 16px; padding: 26px; border-radius: 8px; background: #fff; box-shadow: 0 1px 3px rgba(0,0,0,.05); scroll-margin-top: 16px; }
  .card h2 { margin-bottom: 12px; color: #1f3d2b; font-size: 19px; }
  .card h3 { margin: 20px 0 8px; color: #1f3d2b; font-size: 15px; }
  .card p, .card li { margin-bottom: 10px; color: #444; font-size: 13px; line-height: 1.7; }
  .card ul { padding-left: 20px; }
  .card a { color: #2e8b57; }
  .review { padding: 14px 0; border-bottom: 1px solid #eee; }
  .review:last-child { border-bottom: 0; }
  .review strong { color: #1f3d2b; }
  .stars { color: #d59a00; }
  .footer { display: flex; justify-content: space-between; gap: 28px; padding: 36px 40px; background: #1f3d2b; color: #fff; }
  .footer h3 { margin-bottom: 12px; font-size: 13px; }
  .footer a { display: block; margin-bottom: 7px; color: #cfd8d2; font-size: 12px; text-decoration: none; }
  .footer a:hover { color: #fff; text-decoration: underline; }
  @media (max-width: 760px) { .header, .nav { padding-left: 18px; padding-right: 18px; } .nav { gap: 14px; } .wrapper { padding: 26px 18px 36px; } .footer { flex-wrap: wrap; padding: 28px 18px; } }
</style>
<link rel="stylesheet" href="<?php echo htmlspecialchars(url('includes/buyer-header.css'), ENT_QUOTES, 'UTF-8'); ?>">
</head>
<body>
  <?php include '../includes/buyer-header.php'; ?>
  <main class="wrapper">
    <p class="breadcrumb">Home / Marketplace information</p>
    <h1>Marketplace Information</h1>
    <p class="subtitle">Read about TechHub and find contact, policy, terms, and review information.</p>

    <section class="card" id="about">
      <h2>About TechHub</h2>
      <p>TechHub connects tech buyers, sellers and traders in an open marketplace built to make discovering your next device simple.</p>
      <p>TechHub brings together individual sellers, established shops, and everyday buyers on a single, easy-to-use platform. Browse clear listings, compare condition and usage, and connect with buyers and sellers.</p>
      <h3 id="mission">Our Mission</h3>
      <p><strong>Democratising access to technology across every community.</strong> We exist to remove barriers that make buying and selling technology complicated, expensive, or risky. We champion fair pricing, honest listings, and a marketplace culture rooted in respect and responsibility.</p>
      <h3 id="vision">Our Vision</h3>
      <p><strong>The most trusted tech marketplace for the next generation of buyers and sellers.</strong> We are building toward a future where trust is the default, opportunity is shared, and innovation reaches people who need it most.</p>
    </section>

  </main>
  <?php include '../includes/buyer-footer.php'; ?>
</body>
</html>
