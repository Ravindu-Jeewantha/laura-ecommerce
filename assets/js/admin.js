/**
 * admin.js
 * ---------------------------------------------------------------
 * Admin-only enhancements:
 *  1. Drag-and-drop product image upload zone — dragging files
 *     onto the dropzone (or clicking it to browse) populates the
 *     real <input type="file"> via the DataTransfer API, so the
 *     normal HTML form submission still works exactly as before;
 *     we're just giving it a nicer front-end than a bare file input.
 *  2. Live thumbnail previews of newly selected files, so staff
 *     can confirm the right photos were chosen before saving.
 * ---------------------------------------------------------------
 */
document.addEventListener('DOMContentLoaded', function () {
  var dropzone = document.getElementById('imageDropzone');
  var imageInput = document.getElementById('images');
  if (!dropzone || !imageInput) return;

  var fileListEl = document.createElement('div');
  fileListEl.className = 'image-dropzone-filelist';
  dropzone.appendChild(fileListEl);

  /**
   * Renders the currently-selected files: a small text list inside
   * the dropzone, plus live thumbnail previews below the field
   * (reusing the same "current images" preview strip already used
   * for existing product photos).
   */
  function renderSelectedFiles(fileList) {
    fileListEl.innerHTML = '';
    if (!fileList || !fileList.length) return;

    Array.from(fileList).forEach(function (file) {
      var line = document.createElement('span');
      line.textContent = '📎 ' + file.name + ' (' + Math.round(file.size / 1024) + ' KB)';
      fileListEl.appendChild(line);
    });

    var previewStrip = document.querySelector('.current-images-preview');
    if (!previewStrip) {
      previewStrip = document.createElement('div');
      previewStrip.className = 'current-images-preview';
      previewStrip.style.marginTop = '14px';
      dropzone.closest('.form-row').appendChild(previewStrip);
    }

    Array.from(fileList).forEach(function (file) {
      if (!file.type.startsWith('image/')) return;
      var reader = new FileReader();
      reader.onload = function (e) {
        var img = document.createElement('img');
        img.src = e.target.result;
        img.title = 'New: ' + file.name;
        previewStrip.appendChild(img);
      };
      reader.readAsDataURL(file);
    });
  }

  // Clicking anywhere on the dropzone opens the file browser
  // (the input itself is stretched invisibly over the whole zone
  // via CSS, so this is really just for keyboard/accessibility).
  dropzone.addEventListener('click', function (e) {
    if (e.target !== imageInput) {
      imageInput.click();
    }
  });

  imageInput.addEventListener('change', function () {
    renderSelectedFiles(imageInput.files);
  });

  // ----- Drag & drop wiring -----
  ['dragenter', 'dragover'].forEach(function (eventName) {
    dropzone.addEventListener(eventName, function (e) {
      e.preventDefault();
      e.stopPropagation();
      dropzone.classList.add('dragover');
    });
  });

  ['dragleave', 'drop'].forEach(function (eventName) {
    dropzone.addEventListener(eventName, function (e) {
      e.preventDefault();
      e.stopPropagation();
      dropzone.classList.remove('dragover');
    });
  });

  dropzone.addEventListener('drop', function (e) {
    var droppedFiles = e.dataTransfer.files;
    if (!droppedFiles || !droppedFiles.length) return;

    // Merge newly dropped files with anything already selected,
    // since staff may drag files in over multiple drops.
    var dataTransfer = new DataTransfer();
    Array.from(imageInput.files).forEach(function (file) { dataTransfer.items.add(file); });
    Array.from(droppedFiles).forEach(function (file) { dataTransfer.items.add(file); });
    imageInput.files = dataTransfer.files;

    renderSelectedFiles(imageInput.files);
  });

  /* ===================== REMOVE AN EXISTING (ALREADY-SAVED) IMAGE ===================== */
  // Clicking the × on a current product photo removes it from view AND
  // strips its filename out of the hidden "existing_images" field, so
  // when the form is submitted that image is simply left out of the
  // rebuilt image list — no separate delete request needed.
  var existingImagesInput = document.querySelector('input[name="existing_images"]');
  document.body.addEventListener('click', function (e) {
    var removeBtn = e.target.closest('[data-remove-existing-image]');
    if (!removeBtn || !existingImagesInput) return;

    var thumb = removeBtn.closest('.existing-image-thumb');
    var filename = thumb.getAttribute('data-filename');

    var current = existingImagesInput.value.split(',').map(function (f) { return f.trim(); }).filter(Boolean);
    var updated = current.filter(function (f) { return f !== filename; });
    existingImagesInput.value = updated.join(',');

    thumb.remove();
  });
});