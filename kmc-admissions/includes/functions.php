<?php
/**
 * Shared helper functions
 */

function clean_input($value) {
    $value = trim($value ?? '');
    $value = stripslashes($value);
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function is_valid_cnic($cnic) {
    // Accepts 13-digit CNIC / B-Form with or without dashes: 12345-1234567-1
    $digitsOnly = preg_replace('/[^0-9]/', '', $cnic);
    return strlen($digitsOnly) === 13;
}

function is_valid_phone($phone) {
    $digitsOnly = preg_replace('/[^0-9]/', '', $phone);
    return strlen($digitsOnly) >= 10 && strlen($digitsOnly) <= 12;
}

/**
 * Validate and move an uploaded file into a per-application folder.
 * Returns an array: ['ok' => bool, 'path' => string|null, 'error' => string|null, 'ext' => string|null]
 */
function handle_file_upload($fileField, $applicationId, $label, $required = true) {
    $allowedExt  = ['pdf', 'jpg', 'jpeg', 'png'];
    $allowedMime = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png'];
    $maxSize     = 2 * 1024 * 1024; // 2MB

    if (!isset($_FILES[$fileField]) || $_FILES[$fileField]['error'] === UPLOAD_ERR_NO_FILE) {
        if ($required) {
            return ['ok' => false, 'error' => "$label is required."];
        }
        return ['ok' => true, 'path' => null, 'skipped' => true];
    }

    $file = $_FILES[$fileField];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => "Error uploading $label."];
    }

    if ($file['size'] > $maxSize) {
        return ['ok' => false, 'error' => "$label exceeds the 2MB size limit."];
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt, true)) {
        return ['ok' => false, 'error' => "$label must be a PDF, JPG, JPEG, or PNG file."];
    }

    // Verify real MIME type (don't trust the extension alone)
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mime, $allowedMime, true)) {
        return ['ok' => false, 'error' => "$label has an invalid file type."];
    }

    $uploadDir = __DIR__ . '/../uploads/app_' . $applicationId . '/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $fileField);
    $fileName = $safeName . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $destPath = $uploadDir . $fileName;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        return ['ok' => false, 'error' => "Failed to save $label."];
    }

    // Store a path relative to the project root for DB storage
    $relativePath = 'uploads/app_' . $applicationId . '/' . $fileName;

    return [
        'ok'        => true,
        'path'      => $relativePath,
        'file_name' => $file['name'],
        'file_type' => $ext,
    ];
}

function require_admin_login() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['admin_id'])) {
        header('Location: login.php');
        exit;
    }
}

/**
 * Notify the admissions inbox that a new application was submitted.
 * Uses PHP's built-in mail() function, which works out of the box on
 * Hostinger shared hosting as long as the "From" address uses your own
 * domain (e.g. noreply@kmcmardan.site). Failure to send never blocks
 * the application from being saved.
 */
function send_new_application_email($applicantName, $applicationId, $stream) {
    $to      = 'admin@kmcmardan.site';
    $subject = 'New Admission Application Submitted — ' . $applicantName;

    $message  = "A new admission application has been submitted on the KMC Admissions Portal.\r\n\r\n";
    $message .= "Applicant Name : {$applicantName}\r\n";
    $message .= "Stream         : {$stream}\r\n";
    $message .= "Application ID : #{$applicationId}\r\n";
    $message .= "Submitted On   : " . date('d M Y, h:i A') . "\r\n\r\n";
    $message .= "Log in to the admin panel to review the full application and documents:\r\n";
    $message .= "https://kmcmardan.site/admin/login.php\r\n";

    $fromAddress = 'noreply@kmcmardan.site';
    $headers  = "From: KMC Admissions <{$fromAddress}>\r\n";
    $headers .= "Reply-To: {$fromAddress}\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

    // @ suppresses warnings if the mail server rejects/queues oddly;
    // we don't want a mail failure to break the applicant's confirmation.
    @mail($to, $subject, $message, $headers);
}
