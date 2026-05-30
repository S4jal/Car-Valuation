(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        var form = document.getElementById('cvf-form');
        if (!form) {
            return;
        }

        var btnSubmit = document.getElementById('cvf-btn-submit');
        var imageInput = document.getElementById('cvf_images');
        var documentInput = document.getElementById('cvf_documents');
        var previewContainer = document.getElementById('cvf-preview');
        var uploadZone = document.getElementById('cvf-upload-zone');
        var selectedFiles = [];
        var selectedDocuments = [];
        var submitTimeoutTimer = null;
        var isProcessingImages = false;
        var allowedDocumentExtensions = ['pdf', 'doc', 'docx'];

        var hp = document.createElement('input');
        hp.type = 'text';
        hp.name = 'cvf_website';
        hp.autocomplete = 'off';
        hp.tabIndex = -1;
        hp.style.cssText = 'position:absolute;left:-9999px;opacity:0;pointer-events:none;';
        form.appendChild(hp);

        function markInvalid(field) {
            if (!field) {
                return;
            }

            if (field.type === 'radio') {
                markInvalidRadioGroup(field.name);
                return;
            }

            if (field.type === 'checkbox') {
                var box = field.parentElement.querySelector('.cvf-checkmark-box');
                if (box) {
                    box.classList.add('cvf-invalid');
                }
                return;
            }

            field.classList.add('cvf-invalid');
        }

        function clearInvalid(field) {
            if (!field) {
                return;
            }

            if (field.type === 'radio') {
                clearInvalidRadioGroup(field.name);
                return;
            }

            field.classList.remove('cvf-invalid');

            if (field.type === 'checkbox') {
                var box = field.parentElement.querySelector('.cvf-checkmark-box');
                if (box) {
                    box.classList.remove('cvf-invalid');
                }
            }
        }

        function validateForm() {
            var requiredFields = form.querySelectorAll('[required]');
            var firstInvalid = null;
            var emailField = document.getElementById('cvf_email');
            var handledRadioGroups = {};

            requiredFields.forEach(function (field) {
                clearInvalid(field);

                if (field.type === 'radio') {
                    if (handledRadioGroups[field.name]) {
                        return;
                    }

                    handledRadioGroups[field.name] = true;

                    if (!form.querySelector('input[name="' + field.name + '"]:checked')) {
                        markInvalid(field);
                        if (!firstInvalid) {
                            firstInvalid = field;
                        }
                    }

                    return;
                }

                var isEmpty = field.type === 'checkbox' ? !field.checked : !field.value.trim();
                if (isEmpty) {
                    markInvalid(field);
                    if (!firstInvalid) {
                        firstInvalid = field;
                    }
                }
            });

            if (emailField && emailField.value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailField.value)) {
                markInvalid(emailField);
                if (!firstInvalid) {
                    firstInvalid = emailField;
                }
            }

            if (firstInvalid) {
                firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                if (typeof firstInvalid.focus === 'function') {
                    firstInvalid.focus();
                }
                return false;
            }

            return true;
        }

        function markInvalidRadioGroup(groupName) {
            var group = form.querySelector('[data-required-group="' + groupName + '"]');
            if (group) {
                group.classList.add('cvf-invalid-group');
            }
        }

        function clearInvalidRadioGroup(groupName) {
            var group = form.querySelector('[data-required-group="' + groupName + '"]');
            if (group) {
                group.classList.remove('cvf-invalid-group');
            }
        }

        function setRatingVisual(ratingGroup, activeValue) {
            if (!ratingGroup) {
                return;
            }

            var stars = ratingGroup.querySelectorAll('.cvf-rating-star');
            var max = parseInt(activeValue, 10) || 0;

            stars.forEach(function (star, index) {
                var radio = star.querySelector('input[type="radio"]');
                var fallbackValue = radio && radio.value ? radio.value : (index + 1);
                var value = parseInt(star.getAttribute('data-rating-value') || fallbackValue, 10);

                if (isNaN(value) || value < 1) {
                    value = index + 1;
                }

                star.classList.toggle('is-filled', max > 0 && value <= max);
            });
        }

        function initRatingGroup(ratingGroup) {
            if (!ratingGroup) {
                return;
            }

            var radios = ratingGroup.querySelectorAll('input[type="radio"]');
            var stars = ratingGroup.querySelectorAll('.cvf-rating-star');

            function currentSelectedValue() {
                var checked = ratingGroup.querySelector('input[type="radio"]:checked');
                return checked ? checked.value : 0;
            }

            setRatingVisual(ratingGroup, currentSelectedValue());

            radios.forEach(function (radio) {
                radio.addEventListener('change', function () {
                    setRatingVisual(ratingGroup, radio.value);
                });
            });

            stars.forEach(function (star) {
                var radio = star.querySelector('input[type="radio"]');
                var hoverValue = star.getAttribute('data-rating-value') || (radio && radio.value ? radio.value : 0);

                star.addEventListener('mouseenter', function () {
                    setRatingVisual(ratingGroup, hoverValue);
                });
            });

            ratingGroup.addEventListener('mouseleave', function () {
                setRatingVisual(ratingGroup, currentSelectedValue());
            });
        }

        form.querySelectorAll('.cvf-rating-group').forEach(initRatingGroup);

        var ajaxAvailable = (typeof window.fetch === 'function' && typeof FormData !== 'undefined' && typeof cvfData !== 'undefined' && cvfData.ajaxUrl && cvfData.ajaxAction);
        var originalBtnHtml = btnSubmit ? btnSubmit.innerHTML : '';

        function setSubmittingState() {
            if (!btnSubmit) return;
            btnSubmit.disabled = true;
            if (cvfData && cvfData.i18n && cvfData.i18n.submitting) {
                btnSubmit.innerHTML = '<svg class="cvf-spinner" width="18" height="18" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" fill="none" stroke-dasharray="32" stroke-linecap="round"><animateTransform attributeName="transform" type="rotate" from="0 12 12" to="360 12 12" dur="0.8s" repeatCount="indefinite"/></circle></svg>' + cvfData.i18n.submitting;
            }
        }

        function restoreSubmitButton() {
            if (!btnSubmit) return;
            btnSubmit.disabled = false;
            btnSubmit.innerHTML = originalBtnHtml;
        }

        function showInlineNotice(type, message) {
            var existing = document.querySelector('.cvf-form-wrap .cvf-notice');
            if (existing) existing.remove();
            var wrap = document.querySelector('.cvf-form-wrap');
            if (!wrap) return;
            var notice = document.createElement('div');
            notice.className = 'cvf-notice cvf-notice-' + type;
            notice.textContent = message;
            wrap.insertBefore(notice, wrap.firstChild);
            notice.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }

        function showSuccessCard(message) {
            var wrap = document.querySelector('.cvf-form-wrap');
            if (!wrap) return;
            wrap.innerHTML = '';

            var card = document.createElement('div');
            card.className = 'cvf-success-card';
            card.setAttribute('tabindex', '-1');

            var iconWrap = document.createElement('div');
            iconWrap.className = 'cvf-success-check';
            iconWrap.innerHTML = '<svg viewBox="0 0 52 52" width="64" height="64" aria-hidden="true"><circle cx="26" cy="26" r="24" fill="none" stroke="currentColor" stroke-width="2"/><path fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round" d="M14 27l8 8 16-18"/></svg>';
            card.appendChild(iconWrap);

            var title = document.createElement('h3');
            title.className = 'cvf-success-title';
            title.textContent = 'Vielen Dank!';
            card.appendChild(title);

            var text = document.createElement('p');
            text.className = 'cvf-success-text';
            text.textContent = message || 'Request successfully submitted. We will contact you within 24 hours.';
            card.appendChild(text);

            var button = document.createElement('button');
            button.type = 'button';
            button.className = 'cvf-btn-outline';
            button.textContent = 'Neue Anfrage senden';
            button.addEventListener('click', function () {
                window.location.reload();
            });
            card.appendChild(button);

            wrap.appendChild(card);
            card.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }

        form.addEventListener('submit', function (event) {
            if (!validateForm()) {
                event.preventDefault();
                return;
            }

            if (isProcessingImages) {
                event.preventDefault();
                window.alert('Bilder werden noch verarbeitet. Bitte warten Sie einen Moment und senden Sie dann erneut.');
                return;
            }

            var totalUploadBytes = 0;
            selectedFiles.forEach(function (file) {
                totalUploadBytes += file.size || 0;
            });
            selectedDocuments.forEach(function (file) {
                totalUploadBytes += file.size || 0;
            });

            var postMaxBytes = (typeof cvfData !== 'undefined' && cvfData.postMaxBytes) ? cvfData.postMaxBytes : 0;
            if (postMaxBytes > 0 && totalUploadBytes > postMaxBytes) {
                event.preventDefault();
                window.alert(cvfData && cvfData.i18n ? cvfData.i18n.totalTooLarge : 'Total upload size is too large for server limit.');
                return;
            }

            if (!ajaxAvailable) {
                setSubmittingState();
                submitTimeoutTimer = window.setTimeout(function () {
                    restoreSubmitButton();
                    window.alert(cvfData && cvfData.i18n ? cvfData.i18n.submitTimeout : 'Upload is taking too long. Please try again.');
                }, 30000);
                return;
            }

            event.preventDefault();
            setSubmittingState();

            // Build the payload explicitly from our processed (resized) file lists rather
            // than trusting <input>.files. Some mobile browsers don't let us write the
            // compressed files back into the input via DataTransfer, so reading the input
            // directly would re-upload the original full-size photos and defeat the resize.
            var formData = new FormData(form);
            formData.delete('cvf_images[]');
            formData.delete('cvf_documents[]');
            selectedFiles.forEach(function (file) {
                formData.append('cvf_images[]', file, file.name);
            });
            selectedDocuments.forEach(function (file) {
                formData.append('cvf_documents[]', file, file.name);
            });
            formData.append('action', cvfData.ajaxAction);

            submitTimeoutTimer = window.setTimeout(function () {
                restoreSubmitButton();
                window.alert(cvfData && cvfData.i18n ? cvfData.i18n.submitTimeout : 'Upload is taking too long. Please try again.');
            }, 60000);

            fetch(cvfData.ajaxUrl, {
                method: 'POST',
                body: formData,
                credentials: 'same-origin'
            }).then(function (response) {
                return response.json().then(function (json) {
                    return { status: response.status, json: json };
                });
            }).then(function (result) {
                window.clearTimeout(submitTimeoutTimer);
                submitTimeoutTimer = null;
                if (result.json && result.json.success) {
                    showSuccessCard(result.json.data && result.json.data.message ? result.json.data.message : '');
                } else {
                    var data = (result.json && result.json.data) ? result.json.data : {};
                    // Surface the real failure reason for debugging (e.g. post_too_large,
                    // rate_limit, nonce, mail_failed) instead of guessing at a generic notice.
                    if (data.reason && window.console && typeof console.warn === 'function') {
                        console.warn('[CVF] Submission failed. Reason:', data.reason, '(HTTP ' + result.status + ')');
                    }
                    var msg = data.message ? data.message : 'Failed to submit. Please check the form and try again.';
                    // TEMPORARY diagnostic: surface the server reason in the on-screen
                    // notice so it can be read on mobile without dev tools. Remove later.
                    if (data.reason) {
                        msg += ' [' + data.reason + ']';
                    }
                    showInlineNotice('error', msg);
                    restoreSubmitButton();
                }
            }).catch(function () {
                window.clearTimeout(submitTimeoutTimer);
                submitTimeoutTimer = null;
                showInlineNotice('error', 'Network error. Please try again.');
                restoreSubmitButton();
            });
        });

        window.addEventListener('beforeunload', function () {
            if (submitTimeoutTimer) {
                window.clearTimeout(submitTimeoutTimer);
                submitTimeoutTimer = null;
            }
        });

        form.addEventListener('input', function (event) {
            clearInvalid(event.target);
        });

        form.addEventListener('change', function (event) {
            clearInvalid(event.target);
        });

        if (imageInput && previewContainer) {
            imageInput.addEventListener('change', function () {
                selectedFiles = [];
                handleImageFiles(this.files);
            });
        }

        if (documentInput) {
            documentInput.addEventListener('change', function () {
                selectedDocuments = [];
                handleDocumentFiles(this.files);
            });
        }

        if (uploadZone) {
            ['dragenter', 'dragover'].forEach(function (eventName) {
                uploadZone.addEventListener(eventName, function (event) {
                    event.preventDefault();
                    event.stopPropagation();
                    uploadZone.classList.add('cvf-dragover');
                });
            });

            ['dragleave', 'drop'].forEach(function (eventName) {
                uploadZone.addEventListener(eventName, function (event) {
                    event.preventDefault();
                    event.stopPropagation();
                    uploadZone.classList.remove('cvf-dragover');
                });
            });

            uploadZone.addEventListener('drop', function (event) {
                if (!event.dataTransfer || !event.dataTransfer.files) {
                    return;
                }

                selectedFiles = [];
                handleImageFiles(event.dataTransfer.files);
            });
        }

        function handleImageFiles(files) {
            var maxSize = typeof cvfData !== 'undefined' ? cvfData.maxFileSize : 5 * 1024 * 1024;
            if (typeof cvfData !== 'undefined' && cvfData.uploadMaxBytes && cvfData.uploadMaxBytes < maxSize) {
                maxSize = cvfData.uploadMaxBytes;
            }
            var maxFiles = typeof cvfData !== 'undefined' ? cvfData.maxFiles : 10;

            var toProcess = [];
            for (var index = 0; index < files.length; index += 1) {
                if (selectedFiles.length + selectedDocuments.length + toProcess.length >= maxFiles) {
                    alert(cvfData.i18n.tooManyFiles);
                    break;
                }

                if (!isAllowedImage(files[index])) {
                    alert((cvfData && cvfData.i18n && cvfData.i18n.invalidImage ? cvfData.i18n.invalidImage : 'Only image files are allowed.') + ' (' + files[index].name + ')');
                    continue;
                }

                // Note: original size is NOT rejected here — large camera photos are
                // expected and get shrunk below by resizeImage(). We re-check size after.
                toProcess.push(files[index]);
            }

            if (!toProcess.length) {
                updatePreview();
                updateFileInput();
                return;
            }

            // Resize/compress each image on the device before upload so large phone
            // photos don't exceed the upload timeout or the server's post_max_size.
            // Processed one at a time to avoid memory spikes on low-end phones.
            isProcessingImages = true;
            resizeImagesSequentially(toProcess).then(function (results) {
                results.forEach(function (file) {
                    if (!file) {
                        return;
                    }
                    if (file.size > maxSize) {
                        // Couldn't shrink below the limit (e.g. an undecodable format).
                        alert(cvfData.i18n.fileTooLarge + ' (' + file.name + ')');
                        return;
                    }
                    selectedFiles.push(file);
                });
                isProcessingImages = false;
                updatePreview();
                updateFileInput();
            });
        }

        function resizeImagesSequentially(files) {
            return files.reduce(function (promise, file) {
                return promise.then(function (collected) {
                    return resizeImage(file).then(function (result) {
                        collected.push(result);
                        return collected;
                    });
                });
            }, Promise.resolve([]));
        }

        function resizeImage(file) {
            return new Promise(function (resolve) {
                var maxDimension = 1920;
                var quality = 0.82;

                // Animated GIFs would lose their animation if flattened — leave as-is.
                if (/gif$/i.test(file.type || '') || /\.gif$/i.test(file.name)) {
                    resolve(file);
                    return;
                }

                var canSupport = typeof Promise !== 'undefined' && typeof URL !== 'undefined' && URL.createObjectURL && typeof document.createElement('canvas').getContext === 'function';
                if (!canSupport) {
                    resolve(file);
                    return;
                }

                var url = URL.createObjectURL(file);
                var img = new Image();

                img.onload = function () {
                    URL.revokeObjectURL(url);

                    var width = img.naturalWidth || img.width;
                    var height = img.naturalHeight || img.height;
                    if (!width || !height) {
                        resolve(file);
                        return;
                    }

                    var scale = Math.min(1, maxDimension / Math.max(width, height));
                    var targetWidth = Math.round(width * scale);
                    var targetHeight = Math.round(height * scale);

                    var canvas = document.createElement('canvas');
                    canvas.width = targetWidth;
                    canvas.height = targetHeight;

                    var ctx = canvas.getContext('2d');
                    if (!ctx || !canvas.toBlob) {
                        resolve(file);
                        return;
                    }

                    // Flatten any transparency onto white (JPEG has no alpha channel).
                    ctx.fillStyle = '#ffffff';
                    ctx.fillRect(0, 0, targetWidth, targetHeight);
                    ctx.drawImage(img, 0, 0, targetWidth, targetHeight);

                    canvas.toBlob(function (blob) {
                        // Keep whichever is smaller — never make a file bigger.
                        if (!blob || blob.size >= file.size) {
                            resolve(file);
                            return;
                        }

                        var baseName = file.name.replace(/\.[^.]+$/, '') || 'foto';
                        var resized;
                        try {
                            resized = new File([blob], baseName + '.jpg', { type: 'image/jpeg', lastModified: Date.now() });
                        } catch (e) {
                            // Older browsers without the File constructor.
                            blob.name = baseName + '.jpg';
                            resized = blob;
                        }
                        resolve(resized);
                    }, 'image/jpeg', quality);
                };

                img.onerror = function () {
                    URL.revokeObjectURL(url);
                    // Can't decode (e.g. HEIC on some browsers) — fall back to original.
                    resolve(file);
                };

                img.src = url;
            });
        }

        function handleDocumentFiles(files) {
            var maxSize = typeof cvfData !== 'undefined' ? cvfData.maxFileSize : 5 * 1024 * 1024;
            if (typeof cvfData !== 'undefined' && cvfData.uploadMaxBytes && cvfData.uploadMaxBytes < maxSize) {
                maxSize = cvfData.uploadMaxBytes;
            }
            var maxFiles = typeof cvfData !== 'undefined' ? cvfData.maxFiles : 10;

            for (var index = 0; index < files.length; index += 1) {
                if (selectedDocuments.length + selectedFiles.length >= maxFiles) {
                    alert(cvfData.i18n.tooManyFiles);
                    break;
                }

                if (files[index].size > maxSize) {
                    alert(cvfData.i18n.fileTooLarge + ' (' + files[index].name + ')');
                    continue;
                }

                if (!isAllowedDocument(files[index])) {
                    alert(cvfData.i18n.invalidDocument + ' (' + files[index].name + ')');
                    continue;
                }

                selectedDocuments.push(files[index]);
            }

            updateDocumentInput();
            updateDocumentStatus();
        }

        function isAllowedImage(file) {
            var allowedImageExtensions = ['jpg', 'jpeg', 'jpe', 'png', 'webp', 'gif'];
            var extension = '';
            var parts = file.name.split('.');

            if (parts.length > 1) {
                extension = parts.pop().toLowerCase();
            }

            if (allowedImageExtensions.indexOf(extension) !== -1) {
                return true;
            }

            return /^image\//.test(file.type || '');
        }

        function isAllowedDocument(file) {
            var extension = '';
            var parts = file.name.split('.');

            if (parts.length > 1) {
                extension = parts.pop().toLowerCase();
            }

            if (allowedDocumentExtensions.indexOf(extension) !== -1) {
                return true;
            }

            return /pdf|msword|officedocument\.wordprocessingml\.document/.test(file.type || '');
        }

        function updatePreview() {
            previewContainer.innerHTML = '';

            selectedFiles.forEach(function (file, index) {
                var item = document.createElement('div');
                item.className = 'cvf-preview-item';

                var image = document.createElement('img');
                image.src = URL.createObjectURL(file);
                image.onload = function () {
                    URL.revokeObjectURL(this.src);
                };

                var removeButton = document.createElement('button');
                removeButton.type = 'button';
                removeButton.className = 'cvf-preview-remove';
                removeButton.innerHTML = '&times;';
                removeButton.setAttribute('aria-label', 'Bild entfernen');
                removeButton.addEventListener('click', function () {
                    selectedFiles.splice(index, 1);
                    updatePreview();
                    updateFileInput();
                });

                item.appendChild(image);
                item.appendChild(removeButton);
                previewContainer.appendChild(item);
            });

            var existingBadge = previewContainer.parentElement.querySelector('.cvf-file-count');
            if (existingBadge) {
                existingBadge.remove();
            }

            if (selectedFiles.length > 0) {
                var badge = document.createElement('div');
                badge.className = 'cvf-file-count';
                badge.textContent = selectedFiles.length + ' ' + (selectedFiles.length === 1 ? 'Bild ausgewaehlt' : 'Bilder ausgewaehlt');
                previewContainer.parentElement.appendChild(badge);
            }
        }

        function updateFileInput() {
            if (!imageInput) {
                return;
            }

            if (typeof DataTransfer === 'undefined') {
                return;
            }

            var dataTransfer = new DataTransfer();
            selectedFiles.forEach(function (file) {
                dataTransfer.items.add(file);
            });
            imageInput.files = dataTransfer.files;
        }

        function updateDocumentInput() {
            if (!documentInput) {
                return;
            }

            if (typeof DataTransfer === 'undefined') {
                return;
            }

            var dataTransfer = new DataTransfer();
            selectedDocuments.forEach(function (file) {
                dataTransfer.items.add(file);
            });
            documentInput.files = dataTransfer.files;
        }

        function updateDocumentStatus() {
            if (!documentInput || !documentInput.parentElement) {
                return;
            }

            var existingBadge = documentInput.parentElement.querySelector('.cvf-document-count');
            if (existingBadge) {
                existingBadge.remove();
            }

            if (selectedDocuments.length > 0) {
                var badge = document.createElement('div');
                badge.className = 'cvf-file-count cvf-document-count';
                badge.textContent = selectedDocuments.length + ' ' + (selectedDocuments.length === 1 ? 'Dokument ausgewaehlt' : 'Dokumente ausgewaehlt');
                documentInput.parentElement.appendChild(badge);
            }
        }
    });
})();
