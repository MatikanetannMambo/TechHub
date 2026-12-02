<?php require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/guards.php';
$currentUser = require_role('buyer'); ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>TechHub - Terms of Service</title>
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; font-family: Arial, Helvetica, sans-serif; }
  body { background: #f5f3ef; color: #222; }
  .page-content { max-width: 1000px; margin: 0 auto; padding: 36px 40px 48px; }
  .breadcrumb { margin-bottom: 10px; color: #999; font-size: 12px; }
  h1 { margin-bottom: 8px; font-size: 32px; }
  .subtitle { margin-bottom: 24px; color: #666; font-size: 14px; line-height: 1.5; }
  .content-card { padding: 28px; border-radius: 8px; background: #fff; box-shadow: 0 1px 3px rgba(0,0,0,.05); }
  .content-card h2 { margin: 24px 0 10px; color: #1f3d2b; font-size: 17px; }
  .content-card h2:first-child { margin-top: 0; }
  .content-card p { margin-bottom: 12px; color: #444; font-size: 13px; line-height: 1.7; }
  .content-card p:last-child { margin-bottom: 0; }
  @media (max-width: 760px) { .page-content { padding: 26px 18px 36px; } }
</style>
<link rel="stylesheet" href="<?php echo htmlspecialchars(url('includes/buyer-header.css'), ENT_QUOTES, 'UTF-8'); ?>">
</head>
<body>
  <?php include '../includes/buyer-header.php'; ?>
  <main class="page-content">
    <p class="breadcrumb">Home / Terms of Service</p>
    <h1>Terms of Service</h1>
    <p class="subtitle">The rules and conditions for using TechHub.</p>
    <article class="content-card">
      <h2>1. Use of the TechHub Platform</h2>
      <p>By accessing or using TechHub, you agree to be bound by these Terms of Service and all applicable laws and regulations. TechHub is a marketplace that connects technology buyers and sellers, and your use of the platform is subject to your compliance with these terms.</p>
      <p>You may use the platform solely for lawful purposes and in accordance with these Terms. TechHub reserves the right to suspend or terminate access for any user who violates these Terms or engages in fraudulent, abusive, or otherwise harmful activity on the platform.</p>
      <h2>2. Seller Responsibilities and Listings</h2>
      <p>Sellers on TechHub are responsible for ensuring that all product listings are accurate, complete, and comply with applicable laws. Listings must not include counterfeit, stolen, or prohibited items. TechHub reserves the right to remove any listing that violates these Terms or that is deemed inappropriate at TechHub's sole discretion.</p>
      <p>Sellers agree to fulfill orders in a timely manner and to communicate promptly with buyers. Failure to meet these obligations may result in seller account suspension or permanent removal from the platform.</p>
      <h2>3. Payments, Fees, and Refunds</h2>
      <p>TechHub facilitates payments between buyers and sellers and charges a service fee on completed transactions. Applicable fees are disclosed at the time of listing and are subject to change with reasonable notice.</p>
      <p>Buyers may request a refund in accordance with TechHub's Buyer Protection Policy within 14 days of delivery, provided the item is materially different from the listing description. TechHub's decision on refund disputes is final.</p>
      <p>Sellers will receive payouts after the buyer confirmation period has elapsed and any applicable holds have been released.</p>
    </article>
  </main>
  <?php include '../includes/buyer-footer.php'; ?>
</body>
</html>
