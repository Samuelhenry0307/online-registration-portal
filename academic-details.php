<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';

ed_enforce_step('personal');

$state = ed_state();
$notice = ed_take_flash();
$csrf = ed_csrf_token();
$stored = $state['academic'] ?? [];
$values = $stored;
$document = $state['document'] ?? null;
$errors = [];

if (ed_is_post()) {
    if (!ed_valid_csrf()) {
        http_response_code(403);
        $errors['form'] = 'Invalid session token. Please reload the page and try again.';
    } else {
        $values = [
            'course'        => trim(ed_old($_POST, 'course')),
            'qualification' => trim(ed_old($_POST, 'qualification')),
            'institution'   => trim(ed_old($_POST, 'institution')),
            'passing_year'  => trim(ed_old($_POST, 'passing_year')),
            'cgpa'          => trim(ed_old($_POST, 'cgpa')),
            'skills'        => trim(ed_old($_POST, 'skills')),
            'declaration'   => ed_old($_POST, 'declaration'),
        ];

        $year = (int)$values['passing_year'];
        if ($values['course'] === '') {
            $errors['course'] = 'Please select your course / program.';
        }
        if (strlen($values['qualification']) < 2) {
            $errors['qualification'] = 'Enter your highest qualification.';
        }
        if (strlen($values['institution']) < 3) {
            $errors['institution'] = 'Enter your institution name.';
        }
        if ($year < 1980 || $year > (int)date('Y') + 5) {
            $errors['passing_year'] = 'Enter a valid year of passing.';
        }
        if (!is_numeric($values['cgpa']) || (float)$values['cgpa'] < 0 || (float)$values['cgpa'] > 100) {
            $errors['cgpa'] = 'Enter a valid CGPA (0–10) or percentage (0–100).';
        }
        if (strlen($values['skills']) < 3) {
            $errors['skills'] = 'List at least one skill.';
        }
        if ($values['declaration'] !== 'Agreed') {
            $errors['declaration'] = 'You must confirm the declaration.';
        }

        $uploaded = ed_store_upload($_FILES['supporting_doc'] ?? [], $errors);
        if ($uploaded !== null) {
            $document = $uploaded;
        }

        if (!$errors) {
            $state['academic'] = $values;
            $state['document'] = $document;
            ed_save_state($state);
            ed_flash('success', 'Application submitted successfully! Review your confirmation below.');
            ed_redirect('confirmation.php');
        }
    }
}

function ed_val2(array $v, string $k): string { return ed_esc(ed_old($v, $k)); }
function ed_err2(array $e, string $k): string {
    return '<small class="ed-err-hint" data-err-for="' . $k . '">' . ed_esc($e[$k] ?? '') . '</small>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Step 2 — Academic Details | EnrollDesk</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body>
  <div class="ed-shell">
    <header class="ed-top">
      <a href="index.php" class="ed-logo"><span>ED</span> EnrollDesk</a>
      <span class="ed-top-tag">Online Application Form</span>
    </header>

    <main class="ed-container">
      <?= ed_render_notice($notice) ?>
      <?= ed_render_progress(3) ?>

      <section class="ed-wizard-card">
        <div class="ed-card-head">
          <span class="ed-step-pill">Step 2 of 3</span>
          <h1>Academic Details &amp; Document Upload</h1>
          <p>Fields marked <span class="ed-req">*</span> are mandatory. Accepted documents: PDF, JPG, PNG (max 2 MB).</p>
        </div>

        <?php if (!empty($errors['form'])): ?>
          <div class="ed-notice ed-notice-error"><?= ed_esc($errors['form']) ?></div>
        <?php endif; ?>

        <form id="edAcademicForm" method="post" action="academic-details.php" enctype="multipart/form-data" novalidate>
          <input type="hidden" name="csrf" value="<?= ed_esc($csrf) ?>">
          <div class="ed-form-grid">
            <div class="ed-field">
              <label for="course">Course / Program <span class="ed-req">*</span></label>
              <select id="course" name="course">
                <option value="">Select course</option>
                <?php foreach (['B.Tech / B.E.', 'B.Sc', 'B.Com', 'B.A', 'M.Tech / M.E', 'M.Sc', 'Diploma', 'Other'] as $c): ?>
                  <option value="<?= ed_esc($c) ?>" <?= ed_old($values, 'course') === $c ? 'selected' : '' ?>><?= ed_esc($c) ?></option>
                <?php endforeach; ?>
              </select>
              <?= ed_err2($errors, 'course') ?>
            </div>

            <div class="ed-field">
              <label for="qualification">Highest Qualification <span class="ed-req">*</span></label>
              <input type="text" id="qualification" name="qualification" value="<?= ed_val2($values, 'qualification') ?>" placeholder="e.g., Pre-University (PCMC)">
              <?= ed_err2($errors, 'qualification') ?>
            </div>

            <div class="ed-field span-wide">
              <label for="institution">Institution Name <span class="ed-req">*</span></label>
              <input type="text" id="institution" name="institution" value="<?= ed_val2($values, 'institution') ?>" placeholder="College / School name">
              <?= ed_err2($errors, 'institution') ?>
            </div>

            <div class="ed-field">
              <label for="passing_year">Year of Passing <span class="ed-req">*</span></label>
              <input type="number" id="passing_year" name="passing_year" min="1980" max="<?= (int)date('Y') + 5 ?>" value="<?= ed_val2($values, 'passing_year') ?>" placeholder="2024">
              <?= ed_err2($errors, 'passing_year') ?>
            </div>

            <div class="ed-field">
              <label for="cgpa">CGPA / Percentage <span class="ed-req">*</span></label>
              <input type="text" id="cgpa" name="cgpa" value="<?= ed_val2($values, 'cgpa') ?>" placeholder="e.g., 8.1 or 92%">
              <?= ed_err2($errors, 'cgpa') ?>
            </div>

            <div class="ed-field span-wide">
              <label for="skills">Key Skills <span class="ed-req">*</span></label>
              <input type="text" id="skills" name="skills" value="<?= ed_val2($values, 'skills') ?>" placeholder="Comma separated, e.g., HTML, CSS, PHP, JavaScript">
              <?= ed_err2($errors, 'skills') ?>
            </div>

            <div class="ed-field span-wide">
              <label for="supporting_doc">Supporting Document (Marks card / Certificate) <span class="ed-req">*</span></label>
              <div class="ed-dropzone" id="edDropzone">
                <input type="file" id="supporting_doc" name="supporting_doc" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png">
                <p class="ed-drop-text" id="edDropText">Drag &amp; drop a file here, or <strong>browse</strong> to choose</p>
                <p class="ed-file-name" id="edFileName"><?= $document ? ed_esc($document['original_name']) : '' ?></p>
              </div>
              <?= ed_err2($errors, 'document') ?>
            </div>

            <div class="ed-field span-wide ed-check-row">
              <label class="ed-checkbox">
                <input type="checkbox" id="declaration" name="declaration" value="Agreed" <?= ed_old($values, 'declaration') === 'Agreed' ? 'checked' : '' ?>>
                <span>I hereby certify that all details and uploaded records entered in this form are true and accurate.</span>
              </label>
              <?= ed_err2($errors, 'declaration') ?>
            </div>
          </div>

          <div class="ed-btn-row">
            <a href="personal-details.php" class="ed-btn ed-btn-ghost">&larr; Back</a>
            <button type="submit" class="ed-btn ed-btn-primary">Submit Application &rarr;</button>
          </div>
        </form>
      </section>
    </main>

    <footer class="ed-foot">&copy; 2026 EnrollDesk &bull; Web Technology Lab (BCSL504)</footer>
  </div>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
  <script src="assets/js/app.js"></script>
</body>
</html>
