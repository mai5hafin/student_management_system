// ============================================================
//  main.js — Global JavaScript utilities
// ============================================================

// ---------- Sidebar toggle (mobile) ----------
document.addEventListener('DOMContentLoaded', function () {
  const toggleBtn = document.getElementById('sidebarToggle');
  const sidebar   = document.getElementById('sidebar');
  const overlay   = document.getElementById('sidebarOverlay');

  if (toggleBtn && sidebar) {
    toggleBtn.addEventListener('click', function () {
      sidebar.classList.toggle('show');
      if (overlay) overlay.classList.toggle('show');
    });
  }

  if (overlay) {
    overlay.addEventListener('click', function () {
      sidebar.classList.remove('show');
      overlay.classList.remove('show');
    });
  }

  // ---------- Mark active sidebar link ----------
  const currentPath = window.location.pathname;
  document.querySelectorAll('.sidebar-nav a').forEach(function (link) {
    if (link.getAttribute('href') && currentPath.includes(link.getAttribute('href'))) {
      link.classList.add('active');
    }
  });

  // ---------- Auto-dismiss alerts after 4 s ----------
  document.querySelectorAll('.alert-dismissible').forEach(function (alert) {
    setTimeout(function () {
      const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
      if (bsAlert) bsAlert.close();
    }, 4000);
  });

  // ---------- Confirm delete ----------
  document.querySelectorAll('[data-confirm]').forEach(function (btn) {
    btn.addEventListener('click', function (e) {
      if (!confirm(this.dataset.confirm || 'Are you sure?')) {
        e.preventDefault();
      }
    });
  });

  // ---------- Table search filter ----------
  const searchInput = document.getElementById('tableSearch');
  if (searchInput) {
    searchInput.addEventListener('keyup', function () {
      const val = this.value.toLowerCase();
      document.querySelectorAll('#dataTable tbody tr').forEach(function (row) {
        row.style.display = row.textContent.toLowerCase().includes(val) ? '' : 'none';
      });
    });
  }
});

// ---------- Photo preview ----------
function previewPhoto(inputId, imgId) {
  const input = document.getElementById(inputId);
  if (!input) return;
  input.addEventListener('change', function () {
    const file = this.files[0];
    if (file) {
      const reader = new FileReader();
      reader.onload = function (e) {
        document.getElementById(imgId).src = e.target.result;
      };
      reader.readAsDataURL(file);
    }
  });
}

// ---------- Form validation helper ----------
function validateForm(formId, rules) {
  const form = document.getElementById(formId);
  if (!form) return;
  form.addEventListener('submit', function (e) {
    let valid = true;
    rules.forEach(function (rule) {
      const field = form.querySelector('[name="' + rule.name + '"]');
      if (!field) return;
      const val = field.value.trim();
      if (rule.required && !val) {
        field.classList.add('is-invalid');
        valid = false;
      } else if (rule.minLength && val.length < rule.minLength) {
        field.classList.add('is-invalid');
        valid = false;
      } else {
        field.classList.remove('is-invalid');
      }
    });
    if (!valid) e.preventDefault();
  });
}

// ---------- Marks entry: live grade preview ----------
function gradeFromMarks(marks) {
  if (marks >= 80)  return 'A+';
  if (marks >= 75)  return 'A';
  if (marks >= 70)  return 'A-';
  if (marks >= 65)  return 'B+';
  if (marks >= 60)  return 'B';
  if (marks >= 55)  return 'B-';
  if (marks >= 50)  return 'C+';
  if (marks >= 45)  return 'C';
  if (marks >= 40)  return 'D';
  return 'F';
}

document.querySelectorAll('.marks-input').forEach(function (input) {
  input.addEventListener('input', function () {
    const preview = document.getElementById('gradePreview_' + this.dataset.id);
    if (preview) preview.textContent = gradeFromMarks(parseFloat(this.value) || 0);
  });
});
