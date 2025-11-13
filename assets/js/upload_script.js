// upload_script.js
// Moved DOM behavior from file_upload.php into a separate file
(function(window, document, $){
    'use strict';

    // Folder rename helper (creates a POST form)
    window.renameFolder = function(oldName) {
        var newName = prompt('Rename folder "' + oldName + '" to:', oldName);
        if (!newName) return;
        var form = document.createElement('form');
        form.method = 'post';
        form.style.display = 'none';
        var csrf = document.createElement('input'); csrf.name = 'csrf_token';
        var csrfInput = document.querySelector('input[name=csrf_token]');
        csrf.value = csrfInput ? csrfInput.value : '';
        form.appendChild(csrf);
        var act = document.createElement('input'); act.name = 'folder_action'; act.value = 'rename'; form.appendChild(act);
        var oldi = document.createElement('input'); oldi.name = 'old_name'; oldi.value = oldName; form.appendChild(oldi);
        var newi = document.createElement('input'); newi.name = 'new_name'; newi.value = newName; form.appendChild(newi);
        document.body.appendChild(form);
        form.submit();
    };

    // Make folder tiles clickable
    document.addEventListener('click', function(e){
        var tile = e.target.closest('.folder-tile');
        if (!tile) return;
        if (e.target.closest('.dropdown') || e.target.closest('button') || e.target.closest('a') || e.target.closest('form') || e.target.closest('input')) return;
        var folder = tile.getAttribute('data-folder');
        if (folder) { window.location.href = '?folder=' + encodeURIComponent(folder); }
    });

    // keyboard activation for folder tiles
    document.addEventListener('keydown', function(e){
        if (e.key !== 'Enter' && e.key !== ' ') return;
        var active = document.activeElement;
        if (!active) return;
        if (active.classList && active.classList.contains('folder-tile')) {
            e.preventDefault();
            var folder = active.getAttribute('data-folder');
            if (folder) window.location.href = '?folder=' + encodeURIComponent(folder);
        }
    });

    // File input preview
    document.addEventListener('DOMContentLoaded', function(){
        var input = document.getElementById('task_image');
        if (input) {
            var fileName = document.getElementById('fileName');
            var previewImg = document.getElementById('previewImg');
            input.addEventListener('change', function(){
                var f = input.files && input.files[0];
                if (!f) {
                    if (fileName) fileName.textContent = 'No file chosen';
                    if (previewImg) { previewImg.src = ''; previewImg.style.display = 'none'; }
                    return;
                }
                if (fileName) fileName.textContent = f.name;
                if (f.type && f.type.indexOf('image') === 0 && previewImg) {
                    var url = URL.createObjectURL(f);
                    previewImg.src = url;
                    previewImg.style.display = '';
                    previewImg.onload = function(){ URL.revokeObjectURL(url); };
                } else if (previewImg) {
                    previewImg.src = ''; previewImg.style.display = 'none';
                }
            });
        }

        // Search helper
        window.searchTable = function() {
            var input = document.getElementById('searchInput');
            var filter = (input && input.value || '').toLowerCase();

            var table = document.querySelector('.table-bordered');
            if (table) {
                var tr = table.getElementsByTagName('tr');
                for (var i = 1; i < tr.length; i++) {
                    var tds = tr[i].getElementsByTagName('td');
                    if (tds.length < 2) continue;
                    var filenameText = (tds[0].textContent || tds[0].innerText || '').toLowerCase();
                    var uploaderText = (tds[1].textContent || tds[1].innerText || '').toLowerCase();
                    tr[i].style.display = (filenameText.indexOf(filter) > -1 || uploaderText.indexOf(filter) > -1) ? '' : 'none';
                }
            }

            var gridCards = document.querySelectorAll('.files-grid .file-card');
            gridCards.forEach(function(card) {
                var fileName = (card.querySelector('.file-name') && card.querySelector('.file-name').textContent || '').toLowerCase();
                var uploader = (card.querySelector('.text-muted') && card.querySelector('.text-muted').textContent || '').toLowerCase();
                card.parentElement.style.display = (fileName.indexOf(filter) > -1 || uploader.indexOf(filter) > -1) ? '' : 'none';
            });
        };

        // Grid/List view toggle
        if (window.$) {
            $(document).on('click', '#viewGridBtn', function(e){ e.preventDefault(); $('.files-grid').show(); $('.files-list').hide(); $('#viewGridBtn').addClass('active'); $('#viewListBtn').removeClass('active'); });
            $(document).on('click', '#viewListBtn', function(e){ e.preventDefault(); $('.files-list').show(); $('.files-grid').hide(); $('#viewListBtn').addClass('active'); $('#viewGridBtn').removeClass('active'); });
        }

        // Edit buttons
        if (window.$) {
            $(document).on('click', '.editBtn', function(){
                var fileId = $(this).data('id');
                var fileName = $(this).data('name');
                $('#file_id').val(fileId);
                $('#new_file_name').val(fileName);
                $('#old_name').val('');
                $('#modal_file_folder').val('');
                $('#modal_submit').attr('name', 'update_file_name');
                if(typeof $('#editModal').modal === 'function') $('#editModal').modal('show');
            });

            $(document).on('click', '.editDiskBtn', function(){
                var fileName = $(this).data('name');
                var folder = $(this).data('folder');
                $('#file_id').val('');
                $('#new_file_name').val(fileName);
                $('#old_name').val(fileName);
                $('#modal_file_folder').val(folder);
                $('#modal_submit').attr('name', 'update_file_name_disk');
                if(typeof $('#editModal').modal === 'function') $('#editModal').modal('show');
            });
        }

        // Delete modal trigger
        if (window.$) {
            $(document).on('click', '.deleteFileBtn', function(e){
                e.preventDefault();
                var name = $(this).data('name');
                var folder = $(this).data('folder') || '';
                $('#modal_delete_file_name').val(name);
                $('#modal_delete_file_folder').val(folder);
                $('#modal_delete_filename_text').text(name);
                if (typeof $('#deleteModal').modal === 'function') { $('#deleteModal').modal('show'); }
                else {
                    var form = $('<form>', { method: 'post', style: 'display:none;' });
                    form.append($('<input>', { type: 'hidden', name: 'csrf_token', value: document.querySelector('input[name=csrf_token]').value }));
                    form.append($('<input>', { type: 'hidden', name: 'delete_file_disk', value: '1' }));
                    form.append($('<input>', { type: 'hidden', name: 'delete_file_name', value: name }));
                    form.append($('<input>', { type: 'hidden', name: 'file_folder', value: folder }));
                    form.appendTo('body'); form.submit();
                }
            });
        }
    });
})(window, document, window.jQuery);

