<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';

$state = ed_state();
$notice = ed_take_flash();
$csrf = ed_csrf_token();
$stored = $state['personal'] ?? [];
$values = $stored;
$errors = [];

if (ed_is_post()) {
    if (!ed_valid_csrf()) {
        http_response_code(403);
        $errors['form'] = 'Invalid session token. Please reload the page and try again.';
    } else {
        $values = [
            'full_name'   => trim(ed_old($_POST, 'full_name')),
            'dob_day'     => trim(ed_old($_POST, 'dob_day')),
            'dob_month'   => trim(ed_old($_POST, 'dob_month')),
            'dob_year'    => trim(ed_old($_POST, 'dob_year')),
            'gender'      => trim(ed_old($_POST, 'gender')),
            'email'       => trim(ed_old($_POST, 'email')),
            'phone'       => trim(ed_old($_POST, 'phone')),
            'nationality' => trim(ed_old($_POST, 'nationality')),
            'address'     => trim(ed_old($_POST, 'address')),
        ];

        if (strlen($values['full_name']) < 2 || !preg_match('/^[A-Za-z .\'-]+$/', $values['full_name'])) {
            $errors['full_name'] = 'Enter your full name using letters, spaces, periods, hyphens or apostrophes.';
        }
        $day = (int)$values['dob_day'];
        $month = (int)$values['dob_month'];
        $year = (int)$values['dob_year'];
        if (!checkdate($day, $month, $year) || $year < 1950 || $year > (int)date('Y')) {
            $errors['dob'] = 'Select a valid date of birth.';
        }
        if (!in_array($values['gender'], ['Male', 'Female', 'Other'], true)) {
            $errors['gender'] = 'Please select your gender.';
        }
        if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Enter a valid email address.';
        }
        if (!preg_match('/^[0-9+\-\s()]{8,18}$/', $values['phone'])) {
            $errors['phone'] = 'Enter a valid phone number (8–18 digits).';
        }
        if (strlen($values['nationality']) < 2) {
            $errors['nationality'] = 'Nationality is required.';
        }
        if (strlen($values['address']) < 10 || strlen($values['address']) > 500) {
            $errors['address'] = 'Residential address must be 10–500 characters.';
        }

        if (!$errors) {
            $values['dob'] = sprintf('%02d/%02d/%04d', $day, $month, $year);
            $state['personal'] = $values;
            $state['reference'] = ed_reference_id($state);
            ed_save_state($state);
            ed_flash('success', 'Personal information saved. Now complete your academic details.');
            ed_redirect('academic-details.php');
        }
    }
}

function ed_val(array $v, string $k): string { return ed_esc(ed_old($v, $k)); }
function ed_err(array $e, string $k): string {
    return '<small class="ed-err-hint" data-err-for="' . $k . '">' . ed_esc($e[$k] ?? '') . '</small>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Step 1 — Personal Information | EnrollDesk</title>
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
      <?= ed_render_progress(2) ?>

      <section class="ed-wizard-card">
        <div class="ed-card-head">
          <span class="ed-step-pill">Step 1 of 3</span>
          <h1>Personal Information</h1>
          <p>Fields marked <span class="ed-req">*</span> are mandatory.</p>
        </div>

        <?php if (!empty($errors['form'])): ?>
          <div class="ed-notice ed-notice-error"><?= ed_esc($errors['form']) ?></div>
        <?php endif; ?>

        <form id="edPersonalForm" method="post" action="personal-details.php" novalidate>
          <input type="hidden" name="csrf" value="<?= ed_esc($csrf) ?>">
          <div class="ed-form-grid">
            <div class="ed-field span-wide">
              <label for="full_name">Full Name <span class="ed-req">*</span></label>
              <input type="text" id="full_name" name="full_name" value="<?= ed_val($values, 'full_name') ?>" placeholder="As printed on your official documents" autocomplete="name">
              <?= ed_err($errors, 'full_name') ?>
            </div>

            <div class="ed-field span-wide">
              <label>Date of Birth <span class="ed-req">*</span></label>
              <div class="ed-dob-row">
                <select id="dob_day" name="dob_day" aria-label="Day">
                  <option value="">Day</option>
                  <?php for ($d = 1; $d <= 31; $d++): ?>
                    <option value="<?= $d ?>" <?= (int)ed_old($values, 'dob_day') === $d ? 'selected' : '' ?>><?= $d ?></option>
                  <?php endfor; ?>
                </select>
                <select id="dob_month" name="dob_month" aria-label="Month">
                  <option value="">Month</option>
                  <?php foreach (['January','February','March','April','May','June','July','August','September','October','November','December'] as $m => $label): ?>
                    <option value="<?= $m + 1 ?>" <?= (int)ed_old($values, 'dob_month') === $m + 1 ? 'selected' : '' ?>><?= $label ?></option>
                  <?php endforeach; ?>
                </select>
                <select id="dob_year" name="dob_year" aria-label="Year">
                  <option value="">Year</option>
                  <?php for ($y = (int)date('Y'); $y >= 1950; $y--): ?>
                    <option value="<?= $y ?>" <?= (int)ed_old($values, 'dob_year') === $y ? 'selected' : '' ?>><?= $y ?></option>
                  <?php endfor; ?>
                </select>
              </div>
              <?= ed_err($errors, 'dob') ?>
            </div>

            <fieldset class="ed-field ed-radio-field">
              <legend>Gender <span class="ed-req">*</span></legend>
              <div class="ed-radio-row" id="gender">
                <?php foreach (['Male', 'Female', 'Other'] as $g): ?>
                  <label class="ed-radio-option">
                    <input type="radio" name="gender" value="<?= $g ?>" <?= ed_old($values, 'gender') === $g ? 'checked' : '' ?>>
                    <span><?= $g ?></span>
                  </label>
                <?php endforeach; ?>
              </div>
              <?= ed_err($errors, 'gender') ?>
            </fieldset>

            <div class="ed-field">
              <label for="nationality">Nationality <span class="ed-req">*</span></label>
              <input type="text" id="nationality" name="nationality" list="edNationalities" value="<?= ed_val($values, 'nationality') ?>" placeholder="e.g., Indian">
              <datalist id="edNationalities">
                <option value="Indian"><option value="Nepalese"><option value="Bhutanese"><option value="Other International">
              </datalist>
              <?= ed_err($errors, 'nationality') ?>
            </div>

            <div class="ed-field">
              <label for="email">Email Address <span class="ed-req">*</span></label>
              <input type="email" id="email" name="email" value="<?= ed_val($values, 'email') ?>" placeholder="you@example.com" autocomplete="email">
              <?= ed_err($errors, 'email') ?>
            </div>

            <div class="ed-field">
              <label for="phone">Phone Number <span class="ed-req">*</span></label>
              <input type="tel" id="phone" name="phone" value="<?= ed_val($values, 'phone') ?>" placeholder="+91 98765 43210" autocomplete="tel">
              <?= ed_err($errors, 'phone') ?>
            </div>

            <div class="ed-field span-wide">
              <label for="address">Residential Address <span class="ed-req">*</span></label>
              <textarea id="address" name="address" rows="3" maxlength="500" placeholder="House/Door No., Street, Locality, City, State, PIN Code"><?= ed_val($values, 'address') ?></textarea>
              <small class="ed-counter" id="addressCounter"></small>
              <?= ed_err($errors, 'address') ?>
            </div>
          </div>

          <div class="ed-btn-row">
            <a href="index.php" class="ed-btn ed-btn-ghost">&larr; Back</a>
            <button type="submit" class="ed-btn ed-btn-primary">Save &amp; Continue &rarr;</button>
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
