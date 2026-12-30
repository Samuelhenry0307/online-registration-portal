<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';

$state = ed_state();
$notice = ed_take_flash();
$csrf = ed_csrf_token();
$started = ed_personal_complete($state);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>EnrollDesk | Online Application Portal</title>
  <meta name="description" content="Three-step online application and registration form built with HTML, CSS, JavaScript, jQuery and PHP.">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body class="ed-landing">
  <div class="ed-shell">
    <header class="ed-top">
      <a href="index.php" class="ed-logo"><span>ED</span> EnrollDesk</a>
      <span class="ed-top-tag">Web Technology Lab &bull; BCSL504</span>
    </header>

    <main class="ed-container">
      <?= ed_render_notice($notice) ?>
      <?= ed_render_progress(1) ?>

      <section class="ed-hero">
        <span class="ed-pill">Online Registration &amp; Application</span>
        <h1>Apply online in <span>three simple steps</span>.</h1>
        <p>Fill in your personal information, add your academic details and supporting document, then review and print a neatly formatted confirmation receipt.</p>

        <div class="ed-feature-grid">
          <div class="ed-feature"><span class="ed-feature-no">01</span><h3>Personal Details</h3><p>Name, date of birth, contact details and address with instant validation.</p></div>
          <div class="ed-feature"><span class="ed-feature-no">02</span><h3>Academic Details</h3><p>Course, institution, scores, skills and a verified PDF/JPG/PNG document.</p></div>
          <div class="ed-feature"><span class="ed-feature-no">03</span><h3>Confirmation</h3><p>Formatted, printable summary generated on successful submission.</p></div>
        </div>

        <div class="ed-actions">
          <a href="<?= $started ? 'academic-details.php' : 'personal-details.php' ?>" class="ed-btn ed-btn-primary">
            <?= $started ? 'Continue application &rarr;' : 'Start application &rarr;' ?>
          </a>
          <?php if ($started): ?>
            <a href="confirmation.php" class="ed-btn ed-btn-ghost">View summary</a>
          <?php endif; ?>
        </div>
        <input type="hidden" id="edCsrf" value="<?= ed_esc($csrf) ?>">
      </section>
    </main>

    <footer class="ed-foot">&copy; 2026 EnrollDesk &bull; HTML, CSS, JavaScript, jQuery &amp; PHP</footer>
  </div>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
  <script src="assets/js/app.js"></script>
</body>
</html>
