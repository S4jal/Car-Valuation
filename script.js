(function () {
    'use strict';

    var form = document.getElementById('cvf-form');
    if (!form) return;

    var totalSteps = 4;
    var currentStep = 1;
    var btnNext = document.getElementById('cvf-btn-next');
    var btnBack = document.getElementById('cvf-btn-back');
    var btnSubmit = document.getElementById('cvf-btn-submit');
    var progressBar = document.getElementById('cvf-progress-bar');
    var progressLine = document.getElementById('cvf-progress-line');
    var stepsIndicator = document.getElementById('cvf-steps-indicator');
    var formWrap = document.getElementById('cvf-form-wrap');
    var successWrap = document.getElementById('cvf-success-wrap');
    var isTransitioning = false;

    // --- Step Navigation ---
    function showStep(step, direction) {
        if (isTransitioning) return;
        var currentEl = form.querySelector('.cvf-step-visible');
        var nextEl = form.querySelector('.cvf-step[data-step="' + step + '"]');
        if (!nextEl || currentEl === nextEl) return;

        isTransitioning = true;
        currentStep = step;

        if (currentEl) {
            currentEl.classList.remove('cvf-step-visible');
            nextEl.classList.add('cvf-step-visible');
            nextEl.style.animation = 'none';
            void nextEl.offsetHeight;
            nextEl.style.animation = direction === 'forward'
                ? 'cvfSlideIn 0.45s cubic-bezier(0.22, 1, 0.36, 1)'
                : 'cvfSlideBack 0.45s cubic-bezier(0.22, 1, 0.36, 1)';

            // Re-trigger stagger animations
            var fields = nextEl.querySelectorAll('.cvf-field, .cvf-upload-zone, .cvf-consent, .cvf-file-styled');
            for (var f = 0; f < fields.length; f++) {
                fields[f].style.animation = 'none';
                void fields[f].offsetHeight;
                fields[f].style.animation = '';
            }

            setTimeout(function () {
                nextEl.style.animation = '';
                isTransitioning = false;
            }, 450);
        } else {
            nextEl.classList.add('cvf-step-visible');
            isTransitioning = false;
        }

        updateUI();
    }

    function updateUI() {
        var pct = (currentStep / totalSteps) * 100;
        progressBar.style.width = pct + '%';

        if (progressLine) {
            var lineMax = stepsIndicator.offsetWidth - 96;
            var lineWidth = ((currentStep - 1) / (totalSteps - 1)) * lineMax;
            progressLine.style.width = lineWidth + 'px';
        }

        btnBack.style.display = currentStep > 1 ? '' : 'none';
        btnNext.style.display = currentStep < totalSteps ? '' : 'none';
        btnSubmit.style.display = currentStep === totalSteps ? '' : 'none';

        var dots = stepsIndicator.querySelectorAll('.cvf-step-dot');
        for (var i = 0; i < dots.length; i++) {
            var dotStep = parseInt(dots[i].getAttribute('data-step'));
            dots[i].classList.remove('cvf-step-active', 'cvf-step-done');
            if (dotStep === currentStep) dots[i].classList.add('cvf-step-active');
            else if (dotStep < currentStep) dots[i].classList.add('cvf-step-done');
        }

        formWrap.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function validateStep(step) {
        var stepEl = form.querySelector('.cvf-step[data-step="' + step + '"]');
        if (!stepEl) return true;

        var valid = true;
        var invalids = stepEl.querySelectorAll('.cvf-invalid');
        for (var i = 0; i < invalids.length; i++) invalids[i].classList.remove('cvf-invalid');

        var requiredFields = stepEl.querySelectorAll('[required]');
        for (var j = 0; j < requiredFields.length; j++) {
            var el = requiredFields[j];
            if (el.type === 'checkbox' && !el.checked) {
                var cb = el.closest('.cvf-checkbox-label').querySelector('.cvf-checkmark-box');
                if (cb) cb.classList.add('cvf-invalid');
                valid = false;
            } else if (el.type !== 'checkbox' && !el.value.trim()) {
                el.classList.add('cvf-invalid');
                valid = false;
            }
        }

        if (step === 4) {
            var emailField = document.getElementById('cvf_email');
            if (emailField && emailField.value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailField.value)) {
                emailField.classList.add('cvf-invalid');
                valid = false;
            }
        }

        if (!valid) {
            var first = stepEl.querySelector('.cvf-invalid');
            if (first) {
                first.scrollIntoView({ behavior: 'smooth', block: 'center' });
                if (first.focus) first.focus();
            }
        }

        return valid;
    }

    // --- Button Events ---
    btnNext.addEventListener('click', function () {
        if (validateStep(currentStep)) showStep(currentStep + 1, 'forward');
    });

    btnBack.addEventListener('click', function () {
        showStep(currentStep - 1, 'backward');
    });

    // Click completed step dots
    var dots = stepsIndicator.querySelectorAll('.cvf-step-dot');
    for (var d = 0; d < dots.length; d++) {
        dots[d].addEventListener('click', function () {
            var target = parseInt(this.getAttribute('data-step'));
            if (target < currentStep) showStep(target, 'backward');
        });
    }

    // Submit -> show success (demo, no real submission)
    btnSubmit.addEventListener('click', function () {
        if (!validateStep(currentStep)) return;

        btnSubmit.disabled = true;
        btnSubmit.innerHTML = '<svg style="animation:spin 0.8s linear infinite" width="20" height="20" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" fill="none" stroke-dasharray="32" stroke-linecap="round"><animateTransform attributeName="transform" type="rotate" from="0 12 12" to="360 12 12" dur="0.8s" repeatCount="indefinite"/></circle></svg> Wird gesendet...';

        // Simulate sending delay
        setTimeout(function () {
            formWrap.classList.add('cvf-hidden');
            successWrap.classList.remove('cvf-hidden');
            successWrap.scrollIntoView({ behavior: 'smooth', block: 'start' });
            spawnConfetti();
        }, 1800);
    });

    function spawnConfetti() {
        var screen = document.getElementById('cvf-success-screen');
        if (!screen) return;
        var colors = ['#0073aa', '#ef4444', '#f59e0b', '#10b981', '#8b5cf6', '#ec4899', '#06b6d4', '#f97316'];
        for (var i = 0; i < 40; i++) {
            var c = document.createElement('div');
            c.className = 'cvf-confetti';
            c.style.left = (5 + Math.random() * 90) + '%';
            c.style.top = (20 + Math.random() * 30) + '%';
            c.style.background = colors[Math.floor(Math.random() * colors.length)];
            c.style.animationDelay = (Math.random() * 1) + 's';
            c.style.animationDuration = (1.2 + Math.random() * 1.5) + 's';
            c.style.width = (5 + Math.random() * 10) + 'px';
            c.style.height = (5 + Math.random() * 10) + 'px';
            c.style.borderRadius = Math.random() > 0.5 ? '50%' : '2px';
            screen.appendChild(c);
        }
    }

    // --- File Upload ---
    var imageInput = document.getElementById('cvf_images');
    var previewContainer = document.getElementById('cvf-preview');
    var uploadZone = document.getElementById('cvf-upload-zone');
    var selectedFiles = [];

    if (imageInput && previewContainer) {
        imageInput.addEventListener('change', function () { handleFiles(this.files); });

        if (uploadZone) {
            ['dragenter', 'dragover'].forEach(function (evt) {
                uploadZone.addEventListener(evt, function (e) {
                    e.preventDefault(); e.stopPropagation();
                    uploadZone.classList.add('cvf-dragover');
                });
            });
            ['dragleave', 'drop'].forEach(function (evt) {
                uploadZone.addEventListener(evt, function (e) {
                    e.preventDefault(); e.stopPropagation();
                    uploadZone.classList.remove('cvf-dragover');
                });
            });
            uploadZone.addEventListener('drop', function (e) {
                if (e.dataTransfer && e.dataTransfer.files) handleFiles(e.dataTransfer.files);
            });
        }
    }

    function handleFiles(files) {
        for (var i = 0; i < files.length; i++) {
            if (selectedFiles.length >= 10) { alert('Maximum 10 Dateien erlaubt.'); break; }
            if (files[i].size > 5 * 1024 * 1024) { alert('Datei zu groß: ' + files[i].name); continue; }
            if (!files[i].type.match(/^image\//)) continue;
            selectedFiles.push(files[i]);
        }
        updatePreview();
        updateFileInput();
    }

    function updatePreview() {
        previewContainer.innerHTML = '';
        selectedFiles.forEach(function (file, index) {
            var item = document.createElement('div');
            item.className = 'cvf-preview-item';
            item.style.animationDelay = (index * 0.05) + 's';

            var img = document.createElement('img');
            img.src = URL.createObjectURL(file);
            img.onload = function () { URL.revokeObjectURL(this.src); };

            var removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'cvf-preview-remove';
            removeBtn.innerHTML = '&times;';
            removeBtn.setAttribute('data-index', index);
            removeBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                var parent = this.closest('.cvf-preview-item');
                if (parent) {
                    parent.style.transform = 'scale(0) rotate(10deg)';
                    parent.style.opacity = '0';
                    var idx = parseInt(this.getAttribute('data-index'));
                    setTimeout(function () {
                        selectedFiles.splice(idx, 1);
                        updatePreview();
                        updateFileInput();
                    }, 250);
                }
            });

            item.appendChild(img);
            item.appendChild(removeBtn);
            previewContainer.appendChild(item);
        });

        // File counter
        var existing = previewContainer.parentElement.querySelector('.cvf-file-count');
        if (existing) existing.remove();
        if (selectedFiles.length > 0) {
            var badge = document.createElement('div');
            badge.className = 'cvf-file-count';
            badge.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M17 8l-5-5-5 5M12 3v12" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg> ' +
                selectedFiles.length + ' ' + (selectedFiles.length === 1 ? 'Bild' : 'Bilder') + ' ausgewählt';
            previewContainer.parentElement.appendChild(badge);
        }
    }

    function updateFileInput() {
        var dt = new DataTransfer();
        selectedFiles.forEach(function (file) { dt.items.add(file); });
        imageInput.files = dt.files;
    }

    // --- Remove invalid on input ---
    form.addEventListener('input', function (e) {
        if (e.target.classList.contains('cvf-invalid')) e.target.classList.remove('cvf-invalid');
    });
    form.addEventListener('change', function (e) {
        if (e.target.classList.contains('cvf-invalid')) e.target.classList.remove('cvf-invalid');
        if (e.target.type === 'checkbox') {
            var box = e.target.parentElement.querySelector('.cvf-checkmark-box');
            if (box) box.classList.remove('cvf-invalid');
        }
    });

    // Enter = Next on steps 1-3
    form.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && currentStep < totalSteps && e.target.tagName.toLowerCase() !== 'textarea') {
            e.preventDefault();
            btnNext.click();
        }
    });

    updateUI();
})();
