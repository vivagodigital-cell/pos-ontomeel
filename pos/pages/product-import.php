<?php require_once '../../api/shared/auth_check.php'; checkAuth(true); renderUserUI(true); ?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ontomeel POS | Import Products</title>
    <link rel="stylesheet" href="../assets/pos-styles.css?v=2.1">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        .import-card {
            background: white;
            border-radius: 20px;
            padding: 2.5rem;
            max-width: 600px;
            width: 100%;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            margin: 2rem auto;
        }

        .upload-area {
            border: 2px dashed #e2e8f0;
            border-radius: 12px;
            padding: 3rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
        }

        .upload-area:hover {
            border-color: var(--primary-blue);
            background: #f8fafc;
        }

        .upload-area i {
            font-size: 3rem;
            color: var(--primary-blue);
            margin-bottom: 1rem;
        }

        #csvFile {
            position: absolute;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            opacity: 0;
            cursor: pointer;
        }

        .btn-import {
            width: 100%;
            padding: 1rem;
            background: var(--primary-blue);
            color: white;
            border: none;
            border-radius: 12px;
            font-weight: 700;
            margin-top: 1.5rem;
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn-import:hover {
            background: var(--primary-blue-dark);
            transform: translateY(-1px);
        }

        .results-box {
            margin-top: 1.5rem;
            padding: 1rem;
            border-radius: 12px;
            display: none;
            max-height: 400px;
            overflow-y: auto;
        }

        .success-box {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            color: #166534;
        }

        .error-box {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
            max-height: 300px;
            overflow-y: auto;
        }

        .mapping-info {
            margin-top: 2rem;
            background: #f8fafc;
            padding: 1.5rem;
            border-radius: 12px;
        }

        .mapping-info h4 {
            margin-bottom: 1rem;
            font-size: 0.95rem;
            color: #1e293b;
        }

        .mapping-list {
            list-style: none;
            padding: 0;
            font-size: 0.85rem;
        }

        .mapping-list li {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid #e2e8f0;
        }

        .mapping-list li:last-child {
            border-bottom: none;
        }

        .type-switch { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 1rem; }
        .type-btn {
            padding: 0.9rem 1rem; border-radius: 12px; border: 2px solid var(--border-light, #e2e8f0);
            background: #f8fafc; font-weight: 700; font-family: inherit; cursor: pointer; color: #334155;
        }
        .type-btn small { display: block; font-weight: 500; color: #94a3b8; margin-top: 2px; }
        .type-btn.active { border-color: #1e293b; background: #fff; }
        .template-row {
            display: flex; justify-content: space-between; align-items: center; gap: 1rem;
            padding: 1rem; border-radius: 12px; background: #f8fafc; border: 1px solid var(--border-light, #e2e8f0); margin-bottom: 1rem;
        }
        .btn-template {
            white-space: nowrap; padding: 0.6rem 1rem; border-radius: 10px; background: #1e293b; color: #fff;
            text-decoration: none; font-weight: 700; font-size: 0.85rem;
        }
        .header-tag {
            font-family: monospace;
            background: #e2e8f0;
            padding: 2px 6px;
            border-radius: 4px;
            font-weight: 700;
        }
    </style>
</head>

<body>

    <script src="../assets/sidebar.js?v=2.3"></script>

    <div class="main-wrapper">
        <header>
            <div class="page-title">
                <h1>Import <span style="color: var(--primary-blue);">Products</span></h1>
                <p>Bulk upload books or other products from a CSV file.</p>
            </div>
            <div class="header-tools">
                <a href="inventory.php" class="btn-secondary" style="border: 1px solid var(--border-light); padding: 0.8rem 1.2rem; border-radius: 10px; font-weight: 600; text-decoration: none; color: inherit;">
                    Back to Inventory
                </a>
            </div>
        </header>

        <main style="padding: 2rem;">
            <div class="import-card">
                <form id="importForm">
                    <input type="hidden" name="import_type" id="importType" value="books">
                    <div class="type-switch">
                        <button type="button" class="type-btn active" data-type="books" onclick="setImportType('books')">
                            <i class="fa-solid fa-book"></i> Books <small>বই</small>
                        </button>
                        <button type="button" class="type-btn" data-type="items" onclick="setImportType('items')">
                            <i class="fa-solid fa-box"></i> Other Products <small>অন্যান্য প্রোডাক্ট</small>
                        </button>
                    </div>

                    <div class="template-row">
                        <div>
                            <strong id="templateTitle">Books CSV template</strong>
                            <div style="font-size: 0.8rem; color: var(--text-muted);">Same template as the website admin. Fill it and upload here or there.</div>
                        </div>
                        <a id="templateLink" href="../../api/controllers/ProductImportController.php?action=template&type=books" class="btn-template">
                            <i class="fa-solid fa-download"></i> Download
                        </a>
                    </div>

                    <div class="upload-area" id="dropZone">
                        <i class="fa-solid fa-box-open"></i>
                        <h3 style="margin-bottom: 0.5rem;">Select Product CSV</h3>
                        <p style="color: var(--text-muted); font-size: 0.9rem;">Drag & drop your CSV file here, or click to browse.</p>
                        <input type="file" name="csv_file" id="csvFile" accept=".csv" required>
                    </div>
                    
                    <div id="fileInfo" style="margin-top: 1rem; display: none; font-size: 0.9rem; font-weight: 600; color: var(--primary-blue);">
                        Selected: <span id="fileName"></span>
                    </div>

                    <div class="mapping-info" id="mapBooks">
                        <h4>Required columns:</h4>
                        <ul class="mapping-list">
                            <li><span>Title (Bangla)</span> <span class="header-tag">title</span></li>
                            <li><span>Author (Bangla)</span> <span class="header-tag">author</span></li>
                            <li><span>ISBN (unique)</span> <span class="header-tag">isbn</span></li>
                            <li><span>Sell Price / MRP</span> <span class="header-tag">sell_price</span></li>
                        </ul>
                        <p style="font-size: 0.75rem; color: var(--text-muted); margin-top: 10px;">
                            * <strong>discount_price</strong> = price after discount (optional). <strong>category</strong> must be "Books" or a sub-category of it.
                            Empty title_en / author_en are copied from title / author. Same ISBN, or same title + author, is skipped.
                        </p>
                    </div>
                    <div class="mapping-info" id="mapItems" style="display: none;">
                        <h4>Required columns:</h4>
                        <ul class="mapping-list">
                            <li><span>Product Name</span> <span class="header-tag">name</span></li>
                            <li><span>Sell Price</span> <span class="header-tag">sell_price</span></li>
                        </ul>
                        <p style="font-size: 0.75rem; color: var(--text-muted); margin-top: 10px;">
                            * A new <strong>category</strong> is created when not found (book categories are not allowed).
                            Empty <strong>barcode</strong> is auto-generated. Same barcode is skipped.
                        </p>
                    </div>

                    <button type="submit" class="btn-import" id="submitBtn">
                        <i class="fa-solid fa-cloud-upload" style="margin-right: 8px;"></i> Start Import
                    </button>
                </form>

                <div id="results" class="results-box"></div>
            </div>
        </main>
    </div>

    <script>
        function esc(str) {
            return String(str ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        }

        function setImportType(type) {
            document.getElementById('importType').value = type;
            document.querySelectorAll('.type-btn').forEach(b => b.classList.toggle('active', b.dataset.type === type));
            document.getElementById('templateLink').href = '../../api/controllers/ProductImportController.php?action=template&type=' + type;
            document.getElementById('templateTitle').textContent = type === 'items' ? 'Other Products CSV template' : 'Books CSV template';
            document.getElementById('mapBooks').style.display = type === 'items' ? 'none' : 'block';
            document.getElementById('mapItems').style.display = type === 'items' ? 'block' : 'none';
            document.getElementById('results').style.display = 'none';
        }

        const csvFile = document.getElementById('csvFile');
        const fileInfo = document.getElementById('fileInfo');
        const fileName = document.getElementById('fileName');
        const importForm = document.getElementById('importForm');
        const results = document.getElementById('results');
        const submitBtn = document.getElementById('submitBtn');

        csvFile.addEventListener('change', (e) => {
            if (e.target.files.length > 0) {
                fileName.textContent = e.target.files[0].name;
                fileInfo.style.display = 'block';
            }
        });

        importForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const formData = new FormData(importForm);
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Processing...';
            results.style.display = 'none';

            try {
                const response = await fetch('../../api/controllers/ProductImportController.php', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();

                if (data.success) {
                    results.className = 'results-box success-box';
                    const list = (title, arr, color) => arr && arr.length ? `
                            <div style="margin-top: 10px; font-size: 0.8rem; color: ${color};">
                                <strong>${title} (${arr.length}):</strong>
                                <ul style="margin-top: 5px; padding-left: 15px; max-height: 220px; overflow-y: auto;">
                                    ${arr.map(x => `<li>${esc(x)}</li>`).join('')}
                                </ul>
                            </div>` : '';
                    results.innerHTML = `
                        <div style="font-weight: 800; margin-bottom: 5px;">Import finished</div>
                        <div>${esc(data.message)}</div>
                        ${list('Notes', data.notes, '#075985')}
                        ${list('Skipped rows', data.errors, '#991b1b')}
                    `;
                } else {
                    results.className = 'results-box error-box';
                    results.innerHTML = `
                        <div style="font-weight: 800; margin-bottom: 5px;">Import Failed</div>
                        <div>${esc(data.message || data.error)}</div>
                    `;
                }
            } catch (error) {
                results.className = 'results-box error-box';
                results.innerHTML = 'An unexpected error occurred during import.';
            } finally {
                results.style.display = 'block';
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fa-solid fa-cloud-upload" style="margin-right: 8px;"></i> Start Import';
            }
        });
    </script>
</body>

</html>
