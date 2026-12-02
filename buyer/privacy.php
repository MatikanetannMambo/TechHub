<?php require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/guards.php';
$currentUser = require_role('buyer'); ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>TechHub - Privacy Policy</title>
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
    <p class="breadcrumb">Home / Privacy Policy</p>
    <h1>Privacy Policy</h1>
    <p class="subtitle">How TechHub handles and protects your information.</p>
    <article class="content-card">
      <h2>1. Information We Collect</h2>
      <p><strong>Personal Identification Information</strong></p>
      <p>We may collect personal information such as your name, email address, mailing address, phone number, and payment details when you register on TechHub, place a listing, complete a trade, or interact with our platform. This information is collected only when you voluntarily provide it.</p>
      <p><strong>Non-Personal Identification Information</strong></p>
      <p>We may collect non-personal information about users whenever they interact with our site. This may include browser type, device type, operating system, Internet Service Provider, and other technical details about how you access and use TechHub.</p>
      <h2>2. How We Use Your Information</h2>
      <p>TechHub collects and uses your personal information to personalize your experience, improve our platform, process transactions, send periodic emails regarding your activity, administer contracts or promotions, and respond to customer service requests.</p>
      <p>We do not sell, trade, or rent your personal information to third parties for their marketing purposes without your consent.</p>
      <h2>3. How We Protect Your Information</h2>
      <p>We implement appropriate data collection, storage, and processing practices and security measures to protect against unauthorized access, alteration, disclosure, or destruction of your personal information, username, password, and data stored on our platform. Sensitive data is transmitted via SSL-secured channels.</p>
      <h2>4. Cookies and Tracking Technologies</h2>
      <p>TechHub uses cookies to enhance user experience. Cookies are placed on your device to remember your preferences and track usage patterns. You may choose to set your browser to refuse cookies; however, some features of our platform may not function correctly without them.</p>
      <p>We also use analytics tools to understand aggregate user behavior.</p>
      <h2>5. Your Rights and Choices</h2>
      <p>You have the right to access, correct, or request deletion of your personal data at any time by contacting us at <a href="mailto:privacy@techhub.example">privacy@techhub.example</a>. You may also opt out of marketing communications through the unsubscribe link in any email.</p>
      <p>Residents in applicable jurisdictions may exercise additional rights under local data protection laws.</p>
    </article>
  </main>
  <?php include '../includes/buyer-footer.php'; ?>
</body>
</html>
