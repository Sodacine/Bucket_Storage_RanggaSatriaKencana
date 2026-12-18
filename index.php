<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bucket Storage — Cloud Computing Simulation</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <div class="app-layout">
        <!-- Sidebar Kiri -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h1 class="app-title">Bucket Storage</h1>
                <button id="btn-new-bucket" class="btn btn-primary btn-block" type="button">
                    Buat bucket
                </button>
            </div>

            <nav class="bucket-list" id="bucket-list" aria-label="Daftar Bucket">
                <!-- Diisi oleh JS -->
            </nav>

            <div class="sidebar-footer" id="sidebar-footer">
                Total terpakai: 0 B di 0 bucket
            </div>
        </aside>

        <!-- Konten Utama -->
        <main class="main-content">
            <!-- Topbar -->
            <header class="topbar">
                <div class="breadcrumb" id="breadcrumb">
                    <span class="breadcrumb-current">Memuat...</span>
                </div>

                <div class="topbar-actions">
                    <div class="search-box">
                        <input
                            type="search"
                            id="search-input"
                            class="input-search"
                            placeholder="Cari nama..."
                            autocomplete="off"
                        >
                    </div>
                    <button id="btn-new-folder" class="btn btn-outline" type="button">
                        Folder baru
                    </button>
                    <button id="btn-upload-file" class="btn btn-primary" type="button">
                        Unggah file
                    </button>
                    <input
                        type="file"
                        id="file-input"
                        multiple
                        accept=".pdf,.docx,.xlsx,.jpg,.jpeg,.png"
                        hidden
                    >
                    <button id="btn-delete-bucket" class="btn btn-danger-outline" type="button">
                        Hapus bucket
                    </button>
                </div>
            </header>

            <!-- Area Dropzone -->
            <section class="dropzone" id="dropzone" tabindex="0">
                <p id="dropzone-text">
                    Seret file ke sini untuk mengunggah ke <strong id="dropzone-target">-</strong>
                </p>
                <span class="dropzone-hint">Mendukung multiple file (PDF, DOCX, XLSX, JPG, JPEG, PNG)</span>
            </section>

            <!-- Area Konten File & Folder -->
            <section class="content-card" id="content-area">
                <div class="empty-state" id="empty-state">
                    Folder ini kosong. Unggah file atau buat folder baru.
                </div>
            </section>
        </main>
    </div>

    <!-- Modal Buat Bucket / Folder -->
    <div class="modal-backdrop" id="modal-input" hidden>
        <div class="modal" role="dialog" aria-modal="true" aria-labelledby="modal-input-title">
            <h2 class="modal-title" id="modal-input-title">Buat</h2>
            <form id="modal-input-form">
                <label class="modal-label" id="modal-input-label" for="modal-input-field">Nama</label>
                <input type="text" id="modal-input-field" class="modal-field" required autocomplete="off">
                <div class="modal-actions">
                    <button type="button" class="btn btn-outline" id="modal-input-cancel">Batal</button>
                    <button type="submit" class="btn btn-primary" id="modal-input-submit">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Konfirmasi Hapus -->
    <div class="modal-backdrop" id="modal-confirm" hidden>
        <div class="modal" role="dialog" aria-modal="true" aria-labelledby="modal-confirm-title">
            <h2 class="modal-title" id="modal-confirm-title">Konfirmasi Hapus</h2>
            <p class="modal-message" id="modal-confirm-message"></p>
            <div class="modal-actions">
                <button type="button" class="btn btn-outline" id="modal-confirm-cancel">Batal</button>
                <button type="button" class="btn btn-danger" id="modal-confirm-ok">Hapus</button>
            </div>
        </div>
    </div>

    <!-- Toast Notification -->
    <div class="toast-container" id="toast-container" aria-live="polite"></div>

    <script src="assets/app.js"></script>
</body>
</html>
