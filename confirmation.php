<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';

ed_enforce_step('academic');
$state = ed_state();
$notice = ed_take_flash();
$personal = $state['personal'];
$academic = $state['academic'];
$document = $state['document'] ?? null;
$reference = ed_reference_id($state);

if (ed_is_post() && isset($_POST['reset']) && ed_valid_csrf()) {
    ed_clear_state();
    ed_redirect('index.php');
}

$skills = array_filter(array_map('trim', explode(',', (string)$academic['skills'])));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Step 3 — Confirmation | EnrollDesk</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body>
  <div class="ed-shell">
    <header class="ed-top no-print">
      <a href="index.php" class="ed-logo"><span>ED</span> EnrollDesk</a>
      <span class="ed-top-tag">Online Application Form</span>
    </header>

    <main class="ed-container">
      <div class="no-print">
        <?= ed_render_notice($notice) ?>
        <?= ed_render_progress(4) ?>
      </div>

      <section class="ed-receipt" id="edReceipt">
        <div class="ed-receipt-head">
          <div>
            <span class="ed-pill">Application Confirmed</span>
            <h1>Confirmation Receipt</h1>
            <p>EnrollDesk &bull; Web Technology Lab (BCSL504)</p>
          </div>
          <div class="ed-ref-box">
            <small>Reference ID</small>
            <strong><?= ed_esc($reference) ?></strong>
            <small><?= ed_esc(date('d M Y, h:i A')) ?></small>
          </div>
        </div>

        <h2 class="ed-section-title">Personal Information</h2>
        <dl class="ed-summary-grid">
          <div><dt>Full Name</dt><dd><?= ed_esc($personal['full_name']) ?></dd></div>
          <div><dt>Date of Birth</dt><dd><?= ed_esc($personal['dob']) ?></dd></div>
          <div><dt>Gender</dt><dd><?= ed_esc($personal['gender']) ?></dd></div>
          <div><dt>Nationality</dt><dd><?= ed_esc($personal['nationality']) ?></dd></div>
          <div><dt>Email Address</dt><dd><?= ed_esc($personal['email']) ?></dd></div>
          <div><dt>Phone Number</dt><dd><?= ed_esc($personal['phone']) ?></dd></div>
          <div class="span-wide"><dt>Residential Address</dt><dd><?= ed_esc($personal['address']) ?></dd></div>
        </dl>

        <h2 class="ed-section-title">Academic Details</h2>
        <dl class="ed-summary-grid">
          <div><dt>Course / Program</dt><dd><?= ed_esc($academic['course']) ?></dd></div>
          <div><dt>Highest Qualification</dt><dd><?= ed_esc($academic['qualification']) ?></dd></div>
          <div><dt>Institution</dt><dd><?= ed_esc($academic['institution']) ?></dd></div>
          <div><dt>Year of Passing</dt><dd><?= ed_esc($academic['passing_year']) ?></dd></div>
          <div><dt>CGPA / Percentage</dt><dd><?= ed_esc($academic['cgpa']) ?></dd></div>
          <div><dt>Supporting Document</dt>
            <dd>
              <?php if ($document): ?>
                <?= ed_esc($document['original_name']) ?>
                <small>(<?= ed_esc(ed_human_filesize((int)$document['size_bytes'])) ?> &bull; <?= ed_esc(strtoupper(pathinfo($document['original_name'], PATHINFO_EXTENSION))) ?>)</small>
                <?php if (!empty($document['stored_name'])): ?>
                  <br><a href="download.php?file=<?= urlencode($document['stored_name']) ?>">Download uploaded file</a>
                <?php else: ?>
                  <br><small>Verified checksum: <?= ed_esc(substr((string)$document['sha256'], 0, 16)) ?>&hellip;</small>
                <?php endif; ?>
              <?php else: ?>
                Not provided
              <?php endif; ?>
            </dd>
          </div>
          <div class="span-wide"><dt>Key Skills</dt><dd class="ed-skill-tags">
            <?php foreach ($skills as $skill): ?><span><?= ed_esc($skill) ?></span><?php endforeach; ?>
          </dd></div>
        </dl>

        <p class="ed-declaration-text">I hereby declare that the information provided in this application is true and complete to the best of my knowledge.</p>
        <div class="ed-sign-row">
          <div><span>Applicant Signature</span><strong><?= ed_esc($personal['full_name']) ?></strong></div>
          <div><span>Submitted On</span><strong><?= ed_esc(date('d M Y')) ?></strong></div>
        </div>
      </section>

      <div class="ed-btn-row no-print">
        <button type="button" id="edPrintBtn" class="ed-btn ed-btn-primary">Print / Save Summary</button>
        <form method="post" action="confirmation.php" style="display:inline">
          <input type="hidden" name="csrf" value="<?= ed_esc(ed_csrf_token()) ?>">
          <button type="submit" name="reset" value="1" class="ed-btn ed-btn-ghost">Start a new application</button>
        </form>
        <a href="index.php" class="ed-btn ed-btn-ghost">Home</a>
      </div>
    </main>

    <footer class="ed-foot no-print">&copy; 2026 EnrollDesk &bull; HTML, CSS, JavaScript, jQuery &amp; PHP</footer>
  </div>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
  <script src="assets/js/app.js"></script>
</body>
</html>
