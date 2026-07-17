document.addEventListener('DOMContentLoaded', function () {
  const form = document.getElementById('admissionForm');
  if (!form) return;

  const MAX_SIZE = 2 * 1024 * 1024; // 2MB
  const ALLOWED_EXT = ['pdf', 'jpg', 'jpeg', 'png'];

  function showError(input, message) {
    input.classList.add('invalid');
    const errEl = input.parentElement.querySelector('.field-error');
    if (errEl) errEl.textContent = message;
  }

  function clearError(input) {
    input.classList.remove('invalid');
    const errEl = input.parentElement.querySelector('.field-error');
    if (errEl) errEl.textContent = '';
  }

  function validateText(input, minLen) {
    const val = input.value.trim();
    if (val.length < minLen) {
      showError(input, 'This field looks too short.');
      return false;
    }
    clearError(input);
    return true;
  }

  function validateCNIC(input) {
    const digits = input.value.replace(/[^0-9]/g, '');
    if (digits.length !== 13) {
      showError(input, 'CNIC / B-Form must contain 13 digits.');
      return false;
    }
    clearError(input);
    return true;
  }

  function validatePhone(input) {
    const digits = input.value.replace(/[^0-9]/g, '');
    if (digits.length < 10 || digits.length > 12) {
      showError(input, 'Please enter a valid phone number.');
      return false;
    }
    clearError(input);
    return true;
  }

  function validateEmail(input) {
    if (input.value.trim() === '') { clearError(input); return true; }
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!re.test(input.value.trim())) {
      showError(input, 'Please enter a valid email address.');
      return false;
    }
    clearError(input);
    return true;
  }

  function validateSelect(input) {
    if (!input.value) {
      showError(input, 'Please make a selection.');
      return false;
    }
    clearError(input);
    return true;
  }

  function validateMarks(input) {
    const val = parseFloat(input.value);
    if (isNaN(val) || val < 0 || val > 100) {
      showError(input, 'Marks must be between 0 and 100.');
      return false;
    }
    clearError(input);
    return true;
  }

  function validateDate(input) {
    if (!input.value) {
      showError(input, 'Please select a date.');
      return false;
    }
    clearError(input);
    return true;
  }

  function validateFile(input) {
    const required = input.hasAttribute('required');
    const file = input.files[0];

    if (!file) {
      if (required) {
        showError(input, 'This document is required.');
        return false;
      }
      clearError(input);
      return true;
    }

    const ext = file.name.split('.').pop().toLowerCase();
    if (!ALLOWED_EXT.includes(ext)) {
      showError(input, 'Only PDF, JPG, JPEG, PNG files are allowed.');
      return false;
    }

    if (file.size > MAX_SIZE) {
      showError(input, 'File exceeds the 2MB size limit.');
      return false;
    }

    clearError(input);
    return true;
  }

  // Live validation as the user types / selects files
  document.getElementById('fname').addEventListener('input', function () { validateText(this, 3); });
  document.getElementById('father').addEventListener('input', function () { validateText(this, 3); });
  document.getElementById('cnic').addEventListener('input', function () { validateCNIC(this); });
  document.getElementById('phone').addEventListener('input', function () { validatePhone(this); });
  document.getElementById('email').addEventListener('input', function () { validateEmail(this); });
  document.getElementById('stream').addEventListener('change', function () { validateSelect(this); });
  document.getElementById('marks').addEventListener('input', function () { validateMarks(this); });
  document.getElementById('dob').addEventListener('change', function () { validateDate(this); });

  document.querySelectorAll('.doc-input').forEach(function (input) {
    input.addEventListener('change', function () { validateFile(this); });
  });

  form.addEventListener('submit', function (e) {
    const note = document.getElementById('formNote');
    let valid = true;

    valid = validateText(document.getElementById('fname'), 3) && valid;
    valid = validateText(document.getElementById('father'), 3) && valid;
    valid = validateCNIC(document.getElementById('cnic')) && valid;
    valid = validatePhone(document.getElementById('phone')) && valid;
    valid = validateEmail(document.getElementById('email')) && valid;
    valid = validateSelect(document.getElementById('stream')) && valid;
    valid = validateMarks(document.getElementById('marks')) && valid;
    valid = validateDate(document.getElementById('dob')) && valid;

    document.querySelectorAll('.doc-input').forEach(function (input) {
      valid = validateFile(input) && valid;
    });

    if (!valid) {
      e.preventDefault();
      note.textContent = 'Please fix the highlighted fields before submitting.';
      note.className = 'form-note error';
      note.scrollIntoView({ behavior: 'smooth', block: 'center' });
    } else {
      const btn = document.getElementById('submitBtn');
      btn.disabled = true;
      btn.textContent = 'Submitting...';
    }
  });
});
