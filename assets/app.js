(() => {
    const state = {
        buckets: [],
        activeBucket: '',
        currentPath: '',
        searchQuery: '',
        searchTimer: null,
    };

    const el = {
        bucketList: document.getElementById('bucket-list'),
        sidebarFooter: document.getElementById('sidebar-footer'),
        breadcrumb: document.getElementById('breadcrumb'),
        searchInput: document.getElementById('search-input'),
        btnNewBucket: document.getElementById('btn-new-bucket'),
        btnNewFolder: document.getElementById('btn-new-folder'),
        btnUploadFile: document.getElementById('btn-upload-file'),
        btnDeleteBucket: document.getElementById('btn-delete-bucket'),
        fileInput: document.getElementById('file-input'),
        dropzone: document.getElementById('dropzone'),
        dropzoneTarget: document.getElementById('dropzone-target'),
        contentArea: document.getElementById('content-area'),
        modalInput: document.getElementById('modal-input'),
        modalInputTitle: document.getElementById('modal-input-title'),
        modalInputLabel: document.getElementById('modal-input-label'),
        modalInputField: document.getElementById('modal-input-field'),
        modalInputForm: document.getElementById('modal-input-form'),
        modalInputCancel: document.getElementById('modal-input-cancel'),
        modalConfirm: document.getElementById('modal-confirm'),
        modalConfirmMessage: document.getElementById('modal-confirm-message'),
        modalConfirmCancel: document.getElementById('modal-confirm-cancel'),
        modalConfirmOk: document.getElementById('modal-confirm-ok'),
        toastContainer: document.getElementById('toast-container'),
    };

    async function apiGet(params) {
        const qs = new URLSearchParams(params).toString();
        const res = await fetch(`api.php?${qs}`);
        return res.json();
    }

    async function apiPost(action, body) {
        const res = await fetch(`api.php?action=${encodeURIComponent(action)}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(body),
        });
        return res.json();
    }

    function showToast(message, type = 'info') {
        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
        toast.textContent = message;
        el.toastContainer.appendChild(toast);
        setTimeout(() => toast.remove(), 3200);
    }

    function openInputModal({ title, label, placeholder = '', onSubmit }) {
        el.modalInputTitle.textContent = title;
        el.modalInputLabel.textContent = label;
        el.modalInputField.value = '';
        el.modalInputField.placeholder = placeholder;
        el.modalInput.hidden = false;
        el.modalInputField.focus();

        el.modalInputForm.onsubmit = async (e) => {
            e.preventDefault();
            const val = el.modalInputField.value.trim();
            if (!val) return;
            el.modalInput.hidden = true;
            await onSubmit(val);
        };
    }

    function openConfirmModal(message, onConfirm) {
        el.modalConfirmMessage.textContent = message;
        el.modalConfirm.hidden = false;
        el.modalConfirmOk.onclick = async () => {
            el.modalConfirm.hidden = true;
            await onConfirm();
        };
    }

    el.modalInputCancel.onclick = () => {
        el.modalInput.hidden = true;
    };
    el.modalConfirmCancel.onclick = () => {
        el.modalConfirm.hidden = true;
    };

    async function loadBuckets(selectBucket = null) {
        const data = await apiGet({ action: 'list_buckets' });
        if (!data.ok) {
            showToast(data.error || 'Gagal memuat bucket', 'error');
            return;
        }
        state.buckets = data.buckets;

        if (selectBucket && state.buckets.some((b) => b.name === selectBucket)) {
            state.activeBucket = selectBucket;
        } else if (!state.buckets.some((b) => b.name === state.activeBucket)) {
            state.activeBucket = state.buckets[0]?.name || '';
        }

        renderBuckets();
        el.sidebarFooter.textContent = `Total terpakai: ${data.total_formatted} di ${data.total_buckets} bucket`;

        if (state.activeBucket) {
            await loadContents();
        } else {
            renderEmptyNoBucket();
        }
    }

    function renderBuckets() {
        el.bucketList.innerHTML = '';
        state.buckets.forEach((b) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = `bucket-item ${b.name === state.activeBucket ? 'active' : ''}`;
            btn.innerHTML = `
                <span>${escapeHtml(b.name)}</span>
                <span class="bucket-count">${b.file_count}</span>
            `;
            btn.onclick = () => {
                state.activeBucket = b.name;
                state.currentPath = '';
                state.searchQuery = '';
                el.searchInput.value = '';
                renderBuckets();
                loadContents();
            };
            el.bucketList.appendChild(btn);
        });
    }

    function renderBreadcrumb() {
        el.breadcrumb.innerHTML = '';
        if (!state.activeBucket) {
            el.breadcrumb.innerHTML = '<span class="breadcrumb-current">Tidak ada bucket</span>';
            el.dropzoneTarget.textContent = '-';
            return;
        }

        const parts = state.currentPath ? state.currentPath.split('/').filter(Boolean) : [];
        const rootBtn = document.createElement('button');
        rootBtn.type = 'button';
        rootBtn.className = parts.length === 0 ? 'breadcrumb-current breadcrumb-link' : 'breadcrumb-link';
        rootBtn.textContent = state.activeBucket;
        rootBtn.onclick = () => {
            state.currentPath = '';
            state.searchQuery = '';
            el.searchInput.value = '';
            loadContents();
        };
        el.breadcrumb.appendChild(rootBtn);

        let acc = '';
        parts.forEach((part, idx) => {
            const sep = document.createElement('span');
            sep.className = 'breadcrumb-sep';
            sep.textContent = '›';
            el.breadcrumb.appendChild(sep);

            acc = acc ? `${acc}/${part}` : part;
            const targetPath = acc;
            if (idx === parts.length - 1) {
                const span = document.createElement('span');
                span.className = 'breadcrumb-current';
                span.textContent = part;
                el.breadcrumb.appendChild(span);
            } else {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'breadcrumb-link';
                btn.textContent = part;
                btn.onclick = () => {
                    state.currentPath = targetPath;
                    loadContents();
                };
                el.breadcrumb.appendChild(btn);
            }
        });

        const targetLabel = state.currentPath
            ? `${state.activeBucket}/${state.currentPath}/`
            : `${state.activeBucket}/`;
        el.dropzoneTarget.textContent = targetLabel;
    }

    async function loadContents() {
        renderBreadcrumb();
        if (!state.activeBucket) return;

        if (state.searchQuery) {
            const data = await apiGet({
                action: 'search',
                bucket: state.activeBucket,
                q: state.searchQuery,
            });
            if (!data.ok) {
                showToast(data.error || 'Gagal mencari file', 'error');
                return;
            }
            renderSearchResults(data.results);
            return;
        }

        const data = await apiGet({
            action: 'list_contents',
            bucket: state.activeBucket,
            path: state.currentPath,
        });
        if (!data.ok) {
            showToast(data.error || 'Gagal memuat isi folder', 'error');
            return;
        }
        renderContents(data.folders, data.files);
    }

    function renderEmptyNoBucket() {
        renderBreadcrumb();
        el.contentArea.innerHTML = `
            <div class="empty-state">
                Belum ada bucket. Klik <strong>Buat bucket</strong> di sidebar untuk memulai.
            </div>
        `;
    }

    function renderContents(folders, files) {
        if (folders.length === 0 && files.length === 0) {
            el.contentArea.innerHTML = `
                <div class="empty-state">
                    Folder ini kosong. Unggah file atau buat folder baru.
                </div>
            `;
            return;
        }

        let html = '';
        if (folders.length > 0) {
            html += `<div class="section-header">Folder (${folders.length})</div><div class="folder-grid" id="folder-grid"></div>`;
        }
        if (files.length > 0) {
            html += `
                <div class="section-header">File (${files.length})</div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th>Tipe</th>
                                <th>Ukuran</th>
                                <th>Tanggal Upload</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="file-tbody"></tbody>
                    </table>
                </div>
            `;
        }

        el.contentArea.innerHTML = html;

        if (folders.length > 0) {
            const grid = document.getElementById('folder-grid');
            folders.forEach((f) => {
                const card = document.createElement('div');
                card.className = 'folder-card';
                card.innerHTML = `
                    <div class="folder-info">
                        <span>📁</span>
                        <div>
                            <div class="folder-name">${escapeHtml(f.name)}</div>
                            <div class="folder-meta">${f.file_count} file</div>
                        </div>
                    </div>
                    <button type="button" class="folder-delete" title="Hapus folder">✕</button>
                `;
                card.onclick = (e) => {
                    if (e.target.closest('.folder-delete')) return;
                    state.currentPath = state.currentPath ? `${state.currentPath}/${f.name}` : f.name;
                    loadContents();
                };
                card.querySelector('.folder-delete').onclick = (e) => {
                    e.stopPropagation();
                    openConfirmModal(`Hapus folder "${f.name}" beserta seluruh isinya?`, async () => {
                        const res = await apiPost('delete_folder', {
                            bucket: state.activeBucket,
                            path: state.currentPath,
                            name: f.name,
                        });
                        if (res.ok) {
                            showToast(`Folder "${f.name}" dihapus.`, 'success');
                            await loadBuckets(state.activeBucket);
                        } else {
                            showToast(res.error || 'Gagal menghapus folder', 'error');
                        }
                    });
                };
                grid.appendChild(card);
            });
        }

        if (files.length > 0) {
            const tbody = document.getElementById('file-tbody');
            files.forEach((file) => {
                const tr = document.createElement('tr');
                const dlParams = new URLSearchParams({
                    action: 'download',
                    bucket: state.activeBucket,
                    path: state.currentPath,
                    file: file.name,
                });
                const viewParams = new URLSearchParams({
                    action: 'download',
                    bucket: state.activeBucket,
                    path: state.currentPath,
                    file: file.name,
                    inline: '1',
                });
                tr.innerHTML = `
                    <td>${escapeHtml(file.name)}</td>
                    <td><span class="badge">${escapeHtml(file.type)}</span></td>
                    <td>${escapeHtml(file.size_formatted)}</td>
                    <td>${escapeHtml(file.uploaded_at)}</td>
                    <td class="actions-cell">
                        <a class="btn btn-outline btn-sm" href="api.php?${viewParams}" target="_blank" rel="noopener">Lihat</a>
                        <a class="btn btn-outline btn-sm" href="api.php?${dlParams}">Unduh</a>
                        <button type="button" class="btn btn-danger-outline btn-sm btn-del-file">Hapus</button>
                    </td>
                `;
                tr.querySelector('.btn-del-file').onclick = () => {
                    openConfirmModal(`Hapus file "${file.name}"?`, async () => {
                        const res = await apiPost('delete_file', {
                            bucket: state.activeBucket,
                            path: state.currentPath,
                            file: file.name,
                        });
                        if (res.ok) {
                            showToast(`File "${file.name}" dihapus.`, 'success');
                            await loadBuckets(state.activeBucket);
                        } else {
                            showToast(res.error || 'Gagal menghapus file', 'error');
                        }
                    });
                };
                tbody.appendChild(tr);
            });
        }
    }

    function renderSearchResults(results) {
        if (results.length === 0) {
            el.contentArea.innerHTML = `
                <div class="empty-state">
                    Tidak ditemukan file yang cocok dengan "<strong>${escapeHtml(state.searchQuery)}</strong>" di ${escapeHtml(state.activeBucket)}.
                </div>
            `;
            return;
        }

        el.contentArea.innerHTML = `
            <div class="section-header">Hasil Pencarian (${results.length})</div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Lokasi Folder</th>
                            <th>Tipe</th>
                            <th>Ukuran</th>
                            <th>Tanggal Upload</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="search-tbody"></tbody>
                </table>
            </div>
        `;

        const tbody = document.getElementById('search-tbody');
        results.forEach((file) => {
            const locLabel = file.folder_path ? `${state.activeBucket}/${file.folder_path}` : `${state.activeBucket} (root)`;
            const dlParams = new URLSearchParams({
                action: 'download',
                bucket: state.activeBucket,
                path: file.folder_path,
                file: file.name,
            });
            const viewParams = new URLSearchParams({
                action: 'download',
                bucket: state.activeBucket,
                path: file.folder_path,
                file: file.name,
                inline: '1',
            });
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${escapeHtml(file.name)}</td>
                <td><span class="location-tag">${escapeHtml(locLabel)}</span></td>
                <td><span class="badge">${escapeHtml(file.type)}</span></td>
                <td>${escapeHtml(file.size_formatted)}</td>
                <td>${escapeHtml(file.uploaded_at)}</td>
                <td class="actions-cell">
                    <a class="btn btn-outline btn-sm" href="api.php?${viewParams}" target="_blank" rel="noopener">Lihat</a>
                    <a class="btn btn-outline btn-sm" href="api.php?${dlParams}">Unduh</a>
                    <button type="button" class="btn btn-danger-outline btn-sm btn-del-file">Hapus</button>
                </td>
            `;
            tr.querySelector('.btn-del-file').onclick = () => {
                openConfirmModal(`Hapus file "${file.name}"?`, async () => {
                    const res = await apiPost('delete_file', {
                        bucket: state.activeBucket,
                        path: file.folder_path,
                        file: file.name,
                    });
                    if (res.ok) {
                        showToast(`File "${file.name}" dihapus.`, 'success');
                        await loadBuckets(state.activeBucket);
                    } else {
                        showToast(res.error || 'Gagal menghapus file', 'error');
                    }
                });
            };
            tbody.appendChild(tr);
        });
    }

    async function uploadFiles(fileList) {
        if (!state.activeBucket) {
            showToast('Pilih atau buat bucket terlebih dahulu.', 'error');
            return;
        }
        if (!fileList || fileList.length === 0) return;

        const formData = new FormData();
        formData.append('bucket', state.activeBucket);
        formData.append('path', state.currentPath);
        Array.from(fileList).forEach((f) => formData.append('files[]', f));

        const res = await fetch('api.php?action=upload', {
            method: 'POST',
            body: formData,
        });
        const data = await res.json();

        if (data.uploaded && data.uploaded.length > 0) {
            showToast(`${data.uploaded.length} file berhasil diunggah.`, 'success');
        }
        if (data.errors && data.errors.length > 0) {
            data.errors.forEach((err) => showToast(err, 'error'));
        }
        el.fileInput.value = '';
        await loadBuckets(state.activeBucket);
    }

    function escapeHtml(str) {
        return String(str).replace(/[&<>"']/g, (m) => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;',
        }[m]));
    }

    // Event Listeners
    el.btnNewBucket.onclick = () => {
        openInputModal({
            title: 'Buat Bucket Baru',
            label: 'Nama Bucket',
            placeholder: 'contoh: bucket-project',
            onSubmit: async (name) => {
                const res = await apiPost('create_bucket', { name });
                if (res.ok) {
                    showToast(`Bucket "${name}" dibuat.`, 'success');
                    state.currentPath = '';
                    await loadBuckets(name);
                } else {
                    showToast(res.error || 'Gagal membuat bucket', 'error');
                }
            },
        });
    };

    el.btnNewFolder.onclick = () => {
        if (!state.activeBucket) return;
        openInputModal({
            title: 'Buat Folder Baru',
            label: 'Nama Folder',
            placeholder: 'contoh: Laporan_2026',
            onSubmit: async (name) => {
                const res = await apiPost('create_folder', {
                    bucket: state.activeBucket,
                    path: state.currentPath,
                    name,
                });
                if (res.ok) {
                    showToast(`Folder "${name}" dibuat.`, 'success');
                    await loadContents();
                } else {
                    showToast(res.error || 'Gagal membuat folder', 'error');
                }
            },
        });
    };

    el.btnDeleteBucket.onclick = () => {
        if (!state.activeBucket) return;
        openConfirmModal(
            `Hapus bucket "${state.activeBucket}" beserta seluruh folder dan file di dalamnya?`,
            async () => {
                const res = await apiPost('delete_bucket', { bucket: state.activeBucket });
                if (res.ok) {
                    showToast(`Bucket "${state.activeBucket}" dihapus.`, 'success');
                    state.activeBucket = '';
                    state.currentPath = '';
                    await loadBuckets();
                } else {
                    showToast(res.error || 'Gagal menghapus bucket', 'error');
                }
            }
        );
    };

    el.btnUploadFile.onclick = () => el.fileInput.click();
    el.dropzone.onclick = () => el.fileInput.click();
    el.fileInput.onchange = (e) => uploadFiles(e.target.files);

    el.dropzone.ondragover = (e) => {
        e.preventDefault();
        el.dropzone.classList.add('dragover');
    };
    el.dropzone.ondragleave = () => el.dropzone.classList.remove('dragover');
    el.dropzone.ondrop = (e) => {
        e.preventDefault();
        el.dropzone.classList.remove('dragover');
        uploadFiles(e.dataTransfer.files);
    };

    el.searchInput.oninput = (e) => {
        state.searchQuery = e.target.value.trim();
        clearTimeout(state.searchTimer);
        state.searchTimer = setTimeout(loadContents, 200);
    };

    loadBuckets();
})();
