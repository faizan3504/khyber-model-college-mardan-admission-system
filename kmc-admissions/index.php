<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ---- 1. Validate text fields ----
    $name       = clean_input($_POST['name'] ?? '');
    $father     = clean_input($_POST['father_name'] ?? '');
    $cnic       = clean_input($_POST['cnic'] ?? '');
    $phone      = clean_input($_POST['phone'] ?? '');
    $email      = clean_input($_POST['email'] ?? '');
    $dob        = clean_input($_POST['dob'] ?? '');
    $stream     = clean_input($_POST['stream'] ?? '');
    $marks      = clean_input($_POST['marks'] ?? '');

    if (strlen($name) < 3) $errors[] = 'Please enter a valid full name.';
    if (strlen($father) < 3) $errors[] = "Please enter a valid father's name.";
    if (!is_valid_cnic($cnic)) $errors[] = 'CNIC / B-Form must contain 13 digits.';
    if (!is_valid_phone($phone)) $errors[] = 'Please enter a valid phone number.';
    if (!in_array($stream, ['Pre-Medical', 'Pre-Engineering', 'ICS'], true)) $errors[] = 'Please select a valid stream.';
    if (!is_numeric($marks) || $marks < 0 || $marks > 100) $errors[] = 'Marks must be a number between 0 and 100.';
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';

    // Required document fields: field_name => label
    $requiredDocs = [
        'doc_result_card'   => 'Matric / O-Level Result Card',
        'doc_char_cert'     => 'Character Certificate',
        'doc_cnic_applicant'=> 'Applicant CNIC / B-Form',
        'doc_cnic_guardian' => 'Father / Guardian CNIC',
        'doc_domicile'      => 'Domicile Certificate',
        'doc_photo'         => 'Passport Size Photo',
        'doc_challan'       => 'Paid Bank Challan Copy',
        'doc_undertaking'   => 'Signed Undertaking / Affidavit',
    ];
    $optionalDocs = [
        'doc_migration' => 'Migration Certificate / NOC',
    ];

    // Pre-check required files are present before touching the DB
    foreach ($requiredDocs as $field => $label) {
        if (empty($_FILES[$field]['name'])) {
            $errors[] = "$label is required.";
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                "INSERT INTO applications (name, father_name, cnic, phone, email, dob, stream, marks, status)
                 VALUES (:name, :father, :cnic, :phone, :email, :dob, :stream, :marks, 'New')"
            );
            $stmt->execute([
                ':name'   => $name,
                ':father' => $father,
                ':cnic'   => $cnic,
                ':phone'  => $phone,
                ':email'  => $email !== '' ? $email : null,
                ':dob'    => $dob !== '' ? $dob : null,
                ':stream' => $stream,
                ':marks'  => $marks,
            ]);

            $applicationId = (int) $pdo->lastInsertId();

            $allDocs = $requiredDocs + $optionalDocs;
            $docStmt = $pdo->prepare(
                "INSERT INTO documents (application_id, doc_label, file_name, file_path, file_type)
                 VALUES (:aid, :label, :fname, :fpath, :ftype)"
            );

            foreach ($allDocs as $field => $label) {
                $isRequired = array_key_exists($field, $requiredDocs);
                $result = handle_file_upload($field, $applicationId, $label, $isRequired);

                if (!$result['ok']) {
                    throw new RuntimeException($result['error']);
                }

                if (!empty($result['path'])) {
                    $docStmt->execute([
                        ':aid'   => $applicationId,
                        ':label' => $label,
                        ':fname' => $result['file_name'],
                        ':fpath' => $result['path'],
                        ':ftype' => $result['file_type'],
                    ]);
                }
            }

            $pdo->commit();
            $success = true;

            send_new_application_email($name, $applicationId, $stream);

        } catch (Exception $e) {
            $pdo->rollBack();
            error_log('Application submit failed: ' . $e->getMessage());
            $errors[] = $e->getMessage() ?: 'Something went wrong while submitting your application. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>KMC Admissions 2026</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="header">
  <h1>KMC College Admissions</h1>
  <p>Session 2026 Registration Portal</p>
  <a href="admin/login.php" class="admin-link-btn">Admin Login</a>
</div>

<div class="container">

<?php if ($success): ?>

  <div class="success-box">
    <div class="checkmark">&#10003;</div>
    <h2>Application Submitted Successfully</h2>
    <p>Thank you for applying to Khyber Model College Mardan. Our admissions team will contact you regarding the next steps.</p>
    <a href="index.php">&larr; Submit another application</a>
  </div>

<?php else: ?>

  <div class="form-head">
    <h2>Admission Application Form</h2>
    <p>Please fill out all required fields carefully and attach all required documents. Incomplete applications will not be considered.</p>
  </div>

  <?php if (!empty($errors)): ?>
    <div class="form-note error" style="text-align:left; background:#fdeaea; padding:12px 16px; border-radius:6px; margin-bottom:20px;">
      <strong>Please fix the following:</strong>
      <ul style="margin:8px 0 0 18px;">
        <?php foreach ($errors as $err): ?>
          <li><?= htmlspecialchars($err) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form id="admissionForm" method="POST" enctype="multipart/form-data" novalidate>

    <div class="section-title">Personal Information</div>

    <div class="form-row">
      <div class="field">
        <label>Student Full Name</label>
        <input type="text" name="name" id="fname" required minlength="3"
               value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
        <span class="field-error"></span>
      </div>
      <div class="field">
        <label>Father's Name</label>
        <input type="text" name="father_name" id="father" required minlength="3"
               value="<?= htmlspecialchars($_POST['father_name'] ?? '') ?>">
        <span class="field-error"></span>
      </div>
    </div>

    <div class="form-row">
      <div class="field">
        <label>B-Form / CNIC No. <span class="hint">(13 digits)</span></label>
        <input type="text" name="cnic" id="cnic" placeholder="XXXXX-XXXXXXX-X" required
               value="<?= htmlspecialchars($_POST['cnic'] ?? '') ?>">
        <span class="field-error"></span>
      </div>
      <div class="field">
        <label>Date of Birth</label>
        <input type="date" name="dob" id="dob" required
               value="<?= htmlspecialchars($_POST['dob'] ?? '') ?>">
        <span class="field-error"></span>
      </div>
    </div>

    <div class="form-row">
      <div class="field">
        <label>Preferred Stream</label>
        <select name="stream" id="stream" required>
          <option value="">Select stream</option>
          <?php foreach (['Pre-Medical', 'Pre-Engineering', 'ICS'] as $s): ?>
            <option <?= (($_POST['stream'] ?? '') === $s) ? 'selected' : '' ?>><?= $s ?></option>
          <?php endforeach; ?>
        </select>
        <span class="field-error"></span>
      </div>
      <div class="field">
        <label>Matric / O-Level Marks (%)</label>
        <input type="number" name="marks" id="marks" min="0" max="100" step="0.01" placeholder="e.g. 85" required
               value="<?= htmlspecialchars($_POST['marks'] ?? '') ?>">
        <span class="field-error"></span>
      </div>
    </div>

    <div class="form-row">
      <div class="field">
        <label>Phone / WhatsApp</label>
        <input type="tel" name="phone" id="phone" placeholder="03XX-XXXXXXX" required
               value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
        <span class="field-error"></span>
      </div>
      <div class="field">
        <label>Email (Optional)</label>
        <input type="email" name="email" id="email"
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
        <span class="field-error"></span>
      </div>
    </div>

    <div class="section-title">Required Document Uploads <span class="hint">(PDF, JPG, JPEG or PNG — max 2MB each)</span></div>

    <div class="doc-grid">
      <div class="field">
        <label>Matric / O-Level Result Card</label>
        <input type="file" name="doc_result_card" class="doc-input" accept=".pdf,.jpg,.jpeg,.png" required>
        <span class="field-error"></span>
      </div>
      <div class="field">
        <label>Character Certificate</label>
        <input type="file" name="doc_char_cert" class="doc-input" accept=".pdf,.jpg,.jpeg,.png" required>
        <span class="field-error"></span>
      </div>
      <div class="field">
        <label>Migration Certificate / NOC <span class="hint">(optional)</span></label>
        <input type="file" name="doc_migration" class="doc-input" accept=".pdf,.jpg,.jpeg,.png">
        <span class="field-error"></span>
      </div>
      <div class="field">
        <label>Applicant CNIC / B-Form</label>
        <input type="file" name="doc_cnic_applicant" class="doc-input" accept=".pdf,.jpg,.jpeg,.png" required>
        <span class="field-error"></span>
      </div>
      <div class="field">
        <label>Father / Guardian CNIC</label>
        <input type="file" name="doc_cnic_guardian" class="doc-input" accept=".pdf,.jpg,.jpeg,.png" required>
        <span class="field-error"></span>
      </div>
      <div class="field">
        <label>Domicile Certificate</label>
        <input type="file" name="doc_domicile" class="doc-input" accept=".pdf,.jpg,.jpeg,.png" required>
        <span class="field-error"></span>
      </div>
      <div class="field">
        <label>Passport Size Photo</label>
        <input type="file" name="doc_photo" class="doc-input" accept=".pdf,.jpg,.jpeg,.png" required>
        <span class="field-error"></span>
      </div>
      <div class="field">
        <label>Paid Bank Challan Copy</label>
        <input type="file" name="doc_challan" class="doc-input" accept=".pdf,.jpg,.jpeg,.png" required>
        <span class="field-error"></span>
      </div>
      <div class="field">
        <label>Signed Undertaking / Affidavit</label>
        <input type="file" name="doc_undertaking" class="doc-input" accept=".pdf,.jpg,.jpeg,.png" required>
        <span class="field-error"></span>
      </div>
    </div>

    <button type="submit" class="btn" id="submitBtn">Submit Application</button>

    <p class="form-note" id="formNote"></p>

  </form>

<?php endif; ?>

</div>

<script src="assets/js/validation.js"></script>
</body>
</html>
