<?php require_once '../../api/shared/auth_check.php'; checkAuth(true); renderUserUI(true); ?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>General Inventory | Ontomeel POS System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <link rel="stylesheet" href="../assets/pos-styles.css?v=2.1">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"></noscript>
    <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js" defer></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap"
        rel="stylesheet">
    
    <style>
        /* ---- Stats Bar ---- */
        .stats-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 1.25rem 1.5rem;
            border: 1px solid var(--border-light);
            box-shadow: var(--shadow-sm);
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .stat-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            flex-shrink: 0;
        }

        .stat-value {
            font-size: 1.15rem;
            font-weight: 900;
            color: var(--text-header);
            line-height: 1;
        }

        .stat-label {
            font-size: 0.72rem;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-top: 3px;
        }

        /* ---- Toolbar ---- */
        .toolbar {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }

        .search-input-wrap {
            flex: 1;
            min-width: 200px;
            position: relative;
        }

        .search-input-wrap i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
        }

        .search-input-wrap input {
            width: 100%;
            padding: 11px 14px 11px 40px;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-family: inherit;
            font-size: 0.9rem;
            background: white;
            transition: 0.2s;
        }

        .search-input-wrap input:focus {
            outline: none;
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 4px #eff6ff;
        }

        .filter-pills {
            display: flex;
            gap: 8px;
        }

        .fpill {
            padding: 8px 16px;
            border-radius: 14px;
            border: 2px solid #e2e8f0;
            background: white;
            color: var(--text-muted);
            font-size: 0.78rem;
            font-weight: 700;
            cursor: pointer;
            transition: 0.2s;
            white-space: nowrap;
        }

        .fpill.active,
        .fpill:hover {
            background: var(--primary-blue);
            color: white;
            border-color: var(--primary-blue);
        }

        /* ---- Grid ---- */
        .inv-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
            gap: 1.25rem;
        }

        /* ---- Cards ---- */
        .inv-card {
            background: white;
            border-radius: 14px;
            overflow: hidden;
            border: 1px solid var(--border-light);
            box-shadow: var(--shadow-sm);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            display: flex;
            flex-direction: column;
        }

        .inv-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-md);
            border-color: #cbd5e1;
        }

        .card-header {
            padding: 1.25rem 1.25rem 0;
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
        }

        .type-pill {
            font-size: 0.65rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            padding: 4px 10px;
            border-radius: 14px;
        }

        .type-Stationary {
            background: #eff6ff;
            color: #2563eb;
        }

        .type-Flowers {
            background: #fdf4ff;
            color: #9333ea;
        }

        .type-Accessories {
            background: #fffbeb;
            color: #d97706;
        }

        .type-General {
            background: #f0fdf4;
            color: #16a34a;
        }

        .type-icon-wrap {
            width: 46px;
            height: 46px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
        }

        .card-body {
            padding: 1rem 1.25rem 1.25rem;
            flex: 1;
        }

        .card-title {
            font-size: 1rem;
            font-weight: 800;
            color: var(--text-header);
            margin: 0 0 4px;
            line-height: 1.3;
        }

        .card-sku {
            font-size: 0.72rem;
            color: var(--text-muted);
            font-family: monospace;
            margin-bottom: 1rem;
        }

        .card-footer {
            border-top: 1px solid #f1f5f9;
            padding: 1rem 1.25rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .stock-chip {
            font-size: 0.78rem;
            font-weight: 800;
            padding: 4px 10px;
            border-radius: 8px;
        }

        .stock-ok {
            background: #f0fdf4;
            color: #16a34a;
        }

        .stock-low {
            background: #fff1f2;
            color: #e11d48;
        }

        .price-tag {
            font-size: 1.15rem;
            font-weight: 900;
            color: var(--primary-blue);
        }

        .card-actions {
            display: flex;
            gap: 6px;
            padding: 0 1.25rem 1rem;
        }

        .card-btn {
            flex: 1;
            padding: 8px;
            border-radius: 10px;
            border: none;
            font-size: 0.75rem;
            font-weight: 700;
            cursor: pointer;
            transition: 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
        }

        .card-btn.edit {
            background: #eff6ff;
            color: var(--primary-blue);
        }

        .card-btn.edit:hover {
            background: #dbeafe;
        }

        .card-btn.del {
            background: #fff1f2;
            color: #e11d48;
        }

        .card-btn.del:hover {
            background: #ffe4e6;
        }

        .card-btn.stock-btn {
            background: #f0fdf4;
            color: #16a34a;
        }

        .card-btn.stock-btn:hover {
            background: #dcfce7;
        }

        /* ---- Skeleton ---- */
        .skel {
            background: linear-gradient(90deg, #f1f5f9 25%, #e2e8f0 50%, #f1f5f9 75%);
            background-size: 200% 100%;
            animation: skel-anim 1.4s infinite;
            border-radius: 8px;
        }

        @keyframes skel-anim {
            0% {
                background-position: 200% 0
            }

            100% {
                background-position: -200% 0
            }
        }

        /* ---- Add/Edit Modal ---- */
        .modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.55);
            backdrop-filter: blur(6px);
            z-index: 1000;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }

        .modal-box {
            background: white;
            padding: 1.5rem;
            border-radius: 16px;
            width: 100%;
            max-width: 520px;
            box-shadow: 0 30px 60px -12px rgba(0, 0, 0, 0.3);
            animation: modalIn 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
        }

        @keyframes modalIn {
            from {
                transform: scale(0.9);
                opacity: 0
            }

            to {
                transform: scale(1);
                opacity: 1
            }
        }

        .modal-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .modal-head h3 {
            margin: 0;
            font-size: 1.15rem;
            font-weight: 800;
            color: var(--text-header);
        }

        .modal-close {
            background: #f1f5f9;
            border: none;
            width: 36px;
            height: 36px;
            border-radius: 10px;
            font-size: 1.1rem;
            color: var(--text-muted);
            cursor: pointer;
            transition: 0.2s;
        }

        .modal-close:hover {
            background: #e2e8f0;
            color: var(--text-header);
        }

        .form-row {
            display: grid;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .form-row.two {
            grid-template-columns: 1fr 1fr;
        }

        .form-field {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .form-field label {
            font-size: 0.75rem;
            font-weight: 700;
            color: var(--text-header);
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .form-field input,
        .form-field select {
            padding: 11px 14px;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-family: inherit;
            font-size: 0.9rem;
            transition: 0.2s;
            background: white;
        }

        .form-field input:focus,
        .form-field select:focus {
            outline: none;
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 4px #eff6ff;
        }

        .btn-save {
            background: var(--primary-blue);
            color: white;
            border: none;
            padding: 14px;
            border-radius: 12px;
            font-weight: 800;
            font-size: 0.95rem;
            cursor: pointer;
            width: 100%;
            margin-top: 1.25rem;
            transition: 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-save:hover {
            background: #1d4ed8;
        }

        .btn-save:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        /* ---- Toast ---- */
        #invToast {
            position: fixed;
            bottom: 30px;
            right: 30px;
            z-index: 2000;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .toast-msg {
            background: rgba(15, 23, 42, 0.92);
            backdrop-filter: blur(10px);
            color: white;
            padding: 14px 20px;
            border-radius: 14px;
            font-size: 0.88rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            animation: toastIn 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            min-width: 260px;
        }

        .toast-msg.success {
            border-left: 4px solid #10b981;
        }

        .toast-msg.error {
            border-left: 4px solid #ef4444;
        }

        .toast-msg.info {
            border-left: 4px solid var(--primary-blue);
        }

        @keyframes toastIn {
            from {
                transform: translateX(100%);
                opacity: 0
            }

            to {
                transform: translateX(0);
                opacity: 1
            }
        }

        /* ---- Add btn ---- */
        .btn-add {
            background: var(--primary-blue);
            color: white;
            border: none;
            padding: 12px 22px;
            border-radius: 12px;
            font-weight: 700;
            font-size: 0.88rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: 0.2s;
            white-space: nowrap;
        }

        .btn-add:hover {
            background: #1d4ed8;
            transform: translateY(-1px);
        }

        /* ---- Book Form Components ---- */
        .bk-section-label {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.68rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: #b45309;
            margin-bottom: 4px;
        }
        .bk-section-line {
            display: inline-block;
            width: 28px;
            height: 2px;
            background: #fde68a;
            border-radius: 2px;
            flex-shrink: 0;
        }
        .bk-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        .bk-grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; }
        .bk-grid-4 { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; }
        .bk-span-2 { grid-column: span 2; }
        .bk-group { display: flex; flex-direction: column; gap: 5px; }
        .bk-label {
            font-size: 0.68rem;
            font-weight: 700;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.6px;
        }
        .bk-req { color: #ef4444; }
        .bk-field {
            width: 100%;
            box-sizing: border-box;
            padding: 11px 14px;
            background: #f8fafc;
            border: 1.5px solid #e2e8f0;
            border-radius: 10px;
            font-family: inherit;
            font-size: 0.88rem;
            color: #1e293b;
            transition: border-color 0.18s, box-shadow 0.18s;
            outline: none;
        }
        .bk-field:focus {
            border-color: #3b82f6;
            background: #fff;
            box-shadow: 0 0 0 3px rgba(59,130,246,0.12);
        }
        .bk-field-price {
            color: #2563eb;
            font-weight: 800;
            background: #eff6ff;
            border-color: #bfdbfe;
        }
        .bk-field-price:focus { border-color: #2563eb; }
        /* Toggle card */
        .bk-toggle-card {
            flex: 1;
            background: #f8fafc;
            border: 1.5px solid #e2e8f0;
            border-radius: 14px;
            padding: 16px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            cursor: pointer;
            transition: border-color 0.18s;
            user-select: none;
        }
        .bk-toggle-card:hover { border-color: #cbd5e1; }
        .bk-toggle-title { font-size: 0.85rem; font-weight: 700; color: #1e293b; margin: 0 0 3px; }
        .bk-toggle-sub { font-size: 0.72rem; color: #94a3b8; margin: 0; }
        .bk-switch { position: relative; display: inline-block; width: 44px; height: 24px; flex-shrink: 0; }
        .bk-switch input { opacity: 0; width: 0; height: 0; }
        .bk-slider {
            position: absolute;
            inset: 0;
            background: #cbd5e1;
            border-radius: 16px;
            transition: 0.25s;
            cursor: pointer;
        }
        .bk-slider:before {
            content: '';
            position: absolute;
            width: 18px;
            height: 18px;
            left: 3px;
            top: 3px;
            background: white;
            border-radius: 50%;
            transition: 0.25s;
            box-shadow: 0 1px 3px rgba(0,0,0,0.2);
        }
        .bk-switch input:checked + .bk-slider { background: #1e293b; }
        .bk-switch input:checked + .bk-slider:before { transform: translateX(20px); }
        .book-only.hidden, .item-only.hidden { display: none !important; }
        .bk-hint { font-size: 0.7rem; color: #94a3b8; }
        /* Same height for every single-line field so rows line up */
        .bk-field:not(textarea) { height: 44px; }
        .bk-field[type="file"] { padding: 9px 12px; font-size: 0.8rem; cursor: pointer; }
        .bk-field[type="file"]::file-selector-button {
            margin-right: 10px; padding: 4px 10px; border: none; border-radius: 6px;
            background: #e2e8f0; color: #1e293b; font-weight: 600; cursor: pointer;
        }
        .bk-label { min-height: 16px; display: flex; gap: 4px; align-items: center; }
        @media (max-width: 960px) {
            .bk-grid-3, .bk-grid-4 { grid-template-columns: 1fr 1fr; }
        }
        @media (max-width: 600px) {
            #addItemForm { padding: 20px 16px !important; }
            .bk-grid-2, .bk-grid-3, .bk-grid-4, .kind-switch { grid-template-columns: 1fr; }
            .bk-span-2 { grid-column: auto; }
        }
        .kind-switch { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .kind-btn {
            display: flex; align-items: center; gap: 14px; text-align: left;
            padding: 16px 18px; border-radius: 14px; cursor: pointer;
            background: #f8fafc; border: 2px solid #e2e8f0; color: #475569;
            font-family: inherit; transition: 0.18s;
        }
        .kind-btn i { font-size: 1.3rem; }
        .kind-btn strong { display: block; font-size: 0.95rem; color: #1e293b; }
        .kind-btn small { display: block; font-size: 0.72rem; color: #94a3b8; margin-top: 2px; }
        .kind-btn.active { border-color: #1e293b; background: #fff; box-shadow: 0 4px 14px -4px rgba(30,41,59,0.25); }
        .kind-btn.active i { color: #2563eb; }
        .kind-btn:disabled { cursor: not-allowed; opacity: 0.55; }
        .kind-btn.active:disabled { opacity: 1; }
        
        
        
        @media print {
            body > *:not(#barcodePrintSection) { 
                display: none !important; 
            }
            
            #barcodePrintSection {
                display: flex !important;
                visibility: visible !important;
                position: fixed !important;
                left: 0 !important;
                top: 0 !important;
                width: 35mm !important;
                height: 25mm !important;
                margin: 0 !important;
                padding: 0 !important;
                background: white !important;
                justify-content: center !important;
                align-items: center !important;
            }
            
            #barcodePrintSection * { 
                visibility: visible !important; 
            }

            @page {
                size: 35mm 25mm;
                margin: 0;
            }
            
            html, body {
                margin: 0 !important;
                padding: 0 !important;
                width: 35mm !important;
                height: 25mm !important;
                overflow: hidden !important;
            }
        }
        
        #barcodePrintSection { display: none; }

        .barcode-label {
            width: 35mm;
            height: 25mm;
            padding: 1mm;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: space-between;
            box-sizing: border-box;
            background: white;
            color: black;
            font-weight: 800;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
            text-align: center;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
            image-rendering: -webkit-optimize-contrast;
            text-rendering: geometricPrecision;
        }
        .barcode-brand { font-size: 11px; font-weight: 900; text-transform: uppercase; margin: 0; line-height: 1; }
        .barcode-name { font-size: 9px; font-weight: 700; line-height: 1.1; max-height: 20px; overflow: hidden; margin: 0; }
        .barcode-svg { 
            width: 100% !important; 
            height: auto !important; 
            max-height: 11mm; 
            shape-rendering: crispEdges;
        }
        .barcode-price { font-size: 14px; font-weight: 900; margin: 0; line-height: 1; letter-spacing: -0.5px; }

        @media (max-width: 640px) {
            .bk-grid-2, .bk-grid-3, .bk-grid-4 { grid-template-columns: 1fr; }
            .bk-span-2 { grid-column: span 1; }
        }
    </style>
</head>

<body>

    <script src="../assets/sidebar.js?v=2.3"></script>
    <script src="../assets/supplier-picker.js?v=1.0"></script>

    <div class="main-wrapper">
        <header>
            <div class="page-title">
                <h1>General <span style="color: var(--primary-blue);">Inventory</span></h1>
                <p>Products, stationary, flowers &amp; more — sold directly from the terminal</p>
            </div>
            <div class="header-tools" style="display: flex; align-items: center; gap: 1rem;">
                <div class="user-profile" style="display: flex; align-items: center; gap: 10px;">
                    <div style="text-align: right;">
                        <div style="font-size: 0.85rem; font-weight: 700; color: var(--text-header);"
                            class="user-name-display">Admin</div>
                        <div
                            style="font-size: 0.7rem; color: var(--accent-mint); font-weight: 800; text-transform: uppercase;">
                            Staff</div>
                    </div>
                </div>
                <a href="product-import.php" class="btn-add" style="background: #6366f1; text-decoration: none;">
                    <i class="fa-solid fa-file-import"></i> IMPORT
                </a>
                <button class="btn-add" onclick="openModal()">
                    <i class="fa-solid fa-plus"></i> ADD ITEM
                </button>
            </div>
        </header>

        <!-- Stats Bar -->
        <div class="stats-row" id="statsRow">
            <div class="stat-card">
                <div class="stat-icon" style="background:#eff6ff; color:#2563eb;"><i
                        class="fa-solid fa-boxes-stacked"></i></div>
                <div>
                    <div class="stat-value" id="statTotal">—</div>
                    <div class="stat-label">Total Items</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background:#f0fdf4; color:#16a34a;"><i
                        class="fa-solid fa-circle-check"></i></div>
                <div>
                    <div class="stat-value" id="statInStock">—</div>
                    <div class="stat-label">In Stock</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background:#fff1f2; color:#e11d48;"><i
                        class="fa-solid fa-triangle-exclamation"></i></div>
                <div>
                    <div class="stat-value" id="statLow">—</div>
                    <div class="stat-label">Low / Out</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background:#fdf4ff; color:#9333ea;"><i class="fa-solid fa-tag"></i></div>
                <div>
                    <div class="stat-value" id="statTypes">—</div>
                    <div class="stat-label">Categories</div>
                </div>
            </div>
        </div>

        <!-- Toolbar -->
        <div class="toolbar">
            <div class="search-input-wrap">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" id="searchInv" placeholder="Search items by name or SKU…" oninput="filterItems()">
            </div>
            <div class="filter-pills-wrap" style="flex: 1; overflow: hidden; position: relative;">
                <div class="filter-pills" id="filterPills" style="display: flex; gap: 8px; overflow-x: auto; padding-bottom: 4px; scroll-behavior: smooth;">
                    <button class="fpill active" onclick="setTypeFilter('all', this)">All</button>
                    <!-- Dynamic pills -->
                </div>
            </div>
        </div>

        <div class="inv-grid" id="inventoryGrid">
            <!-- skeleton placeholders -->
        </div>
    </div>

    <!-- Add/Edit Modal -->
    <div class="modal-overlay" id="addModal" style="display:none; overflow-y:auto; padding:24px 16px; align-items:flex-start;">
        <div id="modalBox" style="width:100%; max-width:980px; margin:0 auto; background:#fff; border-radius:20px; box-shadow:0 30px 80px -12px rgba(0,0,0,0.25); overflow:hidden;">

            <!-- Header -->
            <div style="background:#1e293b; padding:24px 32px; display:flex; align-items:center; justify-content:space-between;">
                <div>
                    <h2 id="modalTitle" style="margin:0; font-size:1.4rem; font-weight:800; color:#fff;">Add New Book</h2>
                    <p style="margin:5px 0 0; font-size:0.65rem; color:#fbbf24; font-weight:700; text-transform:uppercase; letter-spacing:1.5px;">Comprehensive Inventory Management</p>
                </div>
                <button onclick="closeModal()" style="background:rgba(255,255,255,0.12); border:none; color:#fff; width:38px; height:38px; border-radius:10px; cursor:pointer; font-size:1rem; transition:0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.22)'" onmouseout="this.style.background='rgba(255,255,255,0.12)'">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <!-- Form -->
            <form id="addItemForm" onsubmit="handleSave(event)" enctype="multipart/form-data" style="padding:28px 32px; display:flex; flex-direction:column; gap:24px;">
                <input type="hidden" id="editId" name="id" value="">
                <input type="hidden" id="editSourceTable" name="source_table" value="">
                <input type="hidden" id="productKind" name="product_kind" value="book">

                <!-- Product type: same split as the website admin (Books / Other Products) -->
                <div>
                    <div class="bk-section-label"><span class="bk-section-line"></span><span>What are you adding?</span></div>
                    <div class="kind-switch" style="margin-top:14px;">
                        <button type="button" class="kind-btn active" data-kind="book" onclick="setProductKind('book')">
                            <i class="fa-solid fa-book"></i>
                            <span><strong>Book</strong><small>বই</small></span>
                        </button>
                        <button type="button" class="kind-btn" data-kind="item" onclick="setProductKind('item')">
                            <i class="fa-solid fa-box"></i>
                            <span><strong>Other Product</strong><small>অন্যান্য প্রোডাক্ট (stationery, gift…)</small></span>
                        </button>
                    </div>
                    <p id="kindLockedNote" class="bk-hint" style="display:none; margin-top:8px;">Type cannot be changed while editing.</p>
                </div>

                <!-- Section 1: Basic Info -->
                <div>
                    <div class="bk-section-label"><span class="bk-section-line"></span><span>Basic Information</span></div>
                    <div class="bk-grid-3" style="margin-top:14px;">
                        <div class="bk-group" id="grpTitle">
                            <label class="bk-label"><span class="book-only">Title (Bangla)</span><span class="item-only">Product Name</span> <span class="bk-req">*</span></label>
                            <input type="text" name="title" id="itemTitle" data-req="both" placeholder="e.g. পথের পাঁচালী" class="bk-field">
                        </div>
                        <div class="bk-group book-only">
                            <label class="bk-label">Title (English) <span class="bk-req">*</span></label>
                            <input type="text" name="title_en" id="itemTitleEn" data-req="book" placeholder="e.g. Pather Panchali" class="bk-field">
                        </div>
                        <div class="bk-group book-only">
                            <label class="bk-label">Subtitle</label>
                            <input type="text" name="subtitle" id="itemSubtitle" placeholder="Optional" class="bk-field">
                        </div>
                        <div class="bk-group book-only">
                            <label class="bk-label">Author (Bangla) <span class="bk-req">*</span></label>
                            <input type="text" name="author" id="itemAuthor" data-req="book" placeholder="লেখকের নাম" class="bk-field">
                        </div>
                        <div class="bk-group book-only">
                            <label class="bk-label">Author (English) <span class="bk-req">*</span></label>
                            <input type="text" name="author_en" id="itemAuthorEn" data-req="book" placeholder="Author name in English" class="bk-field">
                        </div>
                        <div class="bk-group book-only">
                            <label class="bk-label">Translator / Co-Author</label>
                            <input type="text" name="co_author" id="itemCoAuthor" placeholder="Optional" class="bk-field">
                        </div>
                        <div class="bk-group">
                            <label class="bk-label">Category <span class="bk-req book-only">*</span></label>
                            <select name="category_id" id="itemCategory" data-req="book" class="bk-field">
                                <!-- Filled by loadInventoryCategories() -->
                            </select>
                        </div>
                        <div class="bk-group book-only">
                            <label class="bk-label">Genre</label>
                            <input type="text" name="genre" id="itemGenre" placeholder="e.g. Classic, Thriller" class="bk-field">
                        </div>
                        <div class="bk-group book-only">
                            <label class="bk-label">Language</label>
                            <input type="text" name="language" id="itemLanguage" value="Bengali" placeholder="e.g. Bengali, English" class="bk-field">
                        </div>
                    </div>
                </div>

                <!-- Section 2: Publication (books only) -->
                <div class="book-only">
                    <div class="bk-section-label"><span class="bk-section-line"></span><span>Publication &amp; Physical</span></div>
                    <div class="bk-grid-3" style="margin-top:14px;">
                        <div class="bk-group">
                            <label class="bk-label">Publisher</label>
                            <input type="text" name="publisher" id="itemPublisher" placeholder="Publisher name" class="bk-field">
                        </div>
                        <div class="bk-group">
                            <label class="bk-label">Publish Year</label>
                            <input type="text" name="publish_year" id="itemYear" placeholder="e.g. 2024" maxlength="4" class="bk-field">
                        </div>
                        <div class="bk-group">
                            <label class="bk-label">Edition</label>
                            <input type="text" name="edition" id="itemEdition" placeholder="e.g. 1st" class="bk-field">
                        </div>
                        <div class="bk-group">
                            <label class="bk-label">ISBN <span class="bk-req">*</span></label>
                            <input type="text" name="isbn" id="itemIsbn" data-req="book" placeholder="e.g. 9789849128456" class="bk-field">
                            <span class="bk-hint">Must be unique. Used for barcode scan.</span>
                        </div>
                        <div class="bk-group">
                            <label class="bk-label">Format</label>
                            <select name="format" id="itemFormat" class="bk-field">
                                <option value="Paperback">Paperback</option>
                                <option value="Hardcover">Hardcover</option>
                                <option value="E-book">E-book</option>
                            </select>
                        </div>
                        <div class="bk-group">
                            <label class="bk-label">Pages</label>
                            <input type="number" name="page_count" id="itemPageCount" placeholder="e.g. 250" min="0" class="bk-field">
                        </div>
                        <div class="bk-group">
                            <label class="bk-label">Condition</label>
                            <select name="book_condition" id="itemCondition" class="bk-field">
                                <option value="New">New</option>
                                <option value="Used">Used</option>
                                <option value="Damaged">Damaged</option>
                            </select>
                        </div>
                        <div class="bk-group">
                            <label class="bk-label">Shelf Location</label>
                            <input type="text" name="shelf_location" id="itemShelf" placeholder="e.g. Shelf-A1" class="bk-field">
                        </div>
                        <div class="bk-group">
                            <label class="bk-label">Rack Number</label>
                            <input type="text" name="rack_number" id="itemRack" placeholder="e.g. Rack-03" class="bk-field">
                        </div>
                    </div>
                </div>

                <!-- Section 3: Price & Stock -->
                <div>
                    <div class="bk-section-label"><span class="bk-section-line"></span><span>Price, Stock &amp; Supplier</span></div>
                    <div class="bk-grid-3" style="margin-top:14px;">
                        <div class="bk-group">
                            <label class="bk-label">Sell Price / MRP (BDT) <span class="bk-req">*</span></label>
                            <input type="number" name="sell_price" id="itemPrice" data-req="both" min="0" step="any" placeholder="e.g. 500" class="bk-field bk-field-price">
                        </div>
                        <div class="bk-group book-only">
                            <label class="bk-label">Discount Price (BDT)</label>
                            <input type="number" name="discount_price" id="itemDiscount" min="0" step="any" placeholder="e.g. 420" class="bk-field">
                            <span class="bk-hint">Price after discount. Empty = no discount.</span>
                        </div>
                        <div class="bk-group">
                            <label class="bk-label">Purchase Price (BDT)</label>
                            <input type="number" name="purchase_price" id="itemCost" min="0" step="any" placeholder="e.g. 300" class="bk-field">
                        </div>
                        <div class="bk-group">
                            <label class="bk-label">Stock Qty <span class="bk-req">*</span></label>
                            <input type="number" name="stock_qty" id="itemStock" data-req="both" value="1" min="0" class="bk-field">
                        </div>
                        <div class="bk-group book-only">
                            <label class="bk-label">Low Stock Alert</label>
                            <input type="number" name="min_stock_level" id="itemMinStock" value="2" min="0" class="bk-field">
                        </div>
                        <div class="bk-group item-only">
                            <label class="bk-label">Barcode / SKU</label>
                            <input type="text" name="barcode" id="itemBarcode" placeholder="Empty = auto-generate" class="bk-field">
                        </div>
                        <div class="bk-group">
                            <label class="bk-label">Supplier</label>
                            <input type="hidden" name="supplier_id" id="itemSupplierId" value="">
                            <input type="text" name="supplier_name" id="itemSupplier" placeholder="Search supplier…" class="bk-field">
                        </div>
                        <div class="bk-group book-only">
                            <label class="bk-label">Supplier Contact</label>
                            <input type="text" name="supplier_contact" id="itemSupplierContact" placeholder="Phone or address" class="bk-field">
                        </div>
                    </div>
                </div>

                <!-- Section 4: Description & Images -->
                <div>
                    <div class="bk-section-label"><span class="bk-section-line"></span><span>Description &amp; Images</span></div>
                    <div class="bk-grid-3" style="margin-top:14px;">
                        <div class="bk-group" style="grid-column: 1 / -1;">
                            <label class="bk-label">Description</label>
                            <textarea name="description" id="itemDescription" rows="3" placeholder="Short summary shown on the website" class="bk-field" style="resize:vertical;"></textarea>
                        </div>
                        <div class="bk-group">
                            <label class="bk-label"><span class="book-only">Cover Image</span><span class="item-only">Product Image</span></label>
                            <input type="file" name="cover_image" id="itemCoverImage" accept="image/*" class="bk-field">
                            <span class="bk-hint" id="curCoverImage"></span>
                        </div>
                        <div class="bk-group book-only">
                            <label class="bk-label">Photo 2</label>
                            <input type="file" name="photo_2" id="itemPhoto2" accept="image/*" class="bk-field">
                            <span class="bk-hint" id="curPhoto2"></span>
                        </div>
                        <div class="bk-group book-only">
                            <label class="bk-label">Photo 3</label>
                            <input type="file" name="photo_3" id="itemPhoto3" accept="image/*" class="bk-field">
                            <span class="bk-hint" id="curPhoto3"></span>
                        </div>
                    </div>
                    <p class="bk-hint" style="margin-top:8px;">Images are converted to WebP. On edit, leave empty to keep the current image.</p>
                </div>

                <!-- Section 5: Toggles -->
                <div style="display:flex; gap:14px; flex-wrap:wrap;">
                    <label class="bk-toggle-card">
                        <div>
                            <p class="bk-toggle-title">Show on Website</p>
                            <p class="bk-toggle-sub">Visible on the public website</p>
                        </div>
                        <div class="bk-switch">
                            <input type="checkbox" name="website" id="itemWebsite" value="1" checked>
                            <span class="bk-slider"></span>
                        </div>
                    </label>
                    <label class="bk-toggle-card book-only">
                        <div>
                            <p class="bk-toggle-title">Enable Borrowing</p>
                            <p class="bk-toggle-sub">Members can borrow this book</p>
                        </div>
                        <div class="bk-switch">
                            <input type="checkbox" name="is_borrowable" id="itemIsBorrowable" value="1">
                            <span class="bk-slider"></span>
                        </div>
                    </label>
                    <label class="bk-toggle-card book-only">
                        <div>
                            <p class="bk-toggle-title">Suggested Book</p>
                            <p class="bk-toggle-sub">Feature in website recommendations</p>
                        </div>
                        <div class="bk-switch">
                            <input type="checkbox" name="is_suggested" id="itemIsSuggested" value="1" checked>
                            <span class="bk-slider"></span>
                        </div>
                    </label>
                </div>

                <!-- Footer -->
                <div style="border-top:1px solid #f1f5f9; padding-top:20px; display:flex; gap:10px;">
                    <button type="button" onclick="closeModal()" style="padding:13px 26px; border-radius:10px; border:none; background:#f1f5f9; color:#64748b; font-weight:700; font-size:0.88rem; cursor:pointer; transition:0.18s;" onmouseover="this.style.background='#e2e8f0'" onmouseout="this.style.background='#f1f5f9'">Discard</button>
                    <button type="submit" id="btnSaveItem" style="flex:1; padding:13px; border-radius:10px; border:none; background:#1e293b; color:#fff; font-weight:800; font-size:0.95rem; cursor:pointer; transition:0.18s; box-shadow:0 6px 18px -4px rgba(30,41,59,0.3);" onmouseover="this.style.background='#2563eb'" onmouseout="this.style.background='#1e293b'">
                        <i class="fa-solid fa-floppy-disk" style="margin-right:8px;"></i>SAVE INFORMATION
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Restock modal -->
    <div class="modal-overlay" id="restockModal">
        <div class="modal-box" style="max-width: 380px;">
            <div class="modal-head">
                <h3>Restock Item</h3>
                <button class="modal-close" onclick="closeRestock()">&times;</button>
            </div>
            <div class="form-field" style="margin-bottom: 1.5rem;">
                <label>Add Stock Units</label>
                <input type="number" id="restockQty" min="1" value="1"
                    style="padding:11px 14px; border:2px solid #e2e8f0; border-radius:12px; font-family:inherit; font-size:0.9rem; transition:0.2s; width:100%;">
            </div>
            <input type="hidden" id="restockId">
            <input type="hidden" id="restockSourceTable">
            <button onclick="confirmRestock()" class="btn-save"><i class="fa-solid fa-plus"></i> ADD STOCK</button>
        </div>
    </div>

    <div id="invToast"></div>

    <div id="barcodePrintSection">
        <div class="barcode-label">
            <div class="barcode-brand">Ontomeel</div>
            <div class="barcode-name" id="printName">Item Name</div>
            <svg id="barcodeCanvas" class="barcode-svg"></svg>
            <div class="barcode-price" id="printPrice">BDT 0</div>
        </div>
    </div>

    <script>
        let allItems = [];
        let activeTypeFilter = 'all';

        const icons = { Stationary: 'pen-ruler', Flowers: 'seedling', Accessories: 'plug', General: 'box', Books: 'book' };
        const bgColors = { Stationary: '#eff6ff', Flowers: '#fdf4ff', Accessories: '#fffbeb', General: '#f0fdf4', Books: '#f1f5f9' };
        const iconColors = { Stationary: '#2563eb', Flowers: '#9333ea', Accessories: '#d97706', General: '#16a34a', Books: '#64748b' };

        function toast(msg, type = 'info') {
            const c = document.getElementById('invToast');
            const el = document.createElement('div');
            el.className = `toast-msg ${type}`;
            const iconsMap = { success: 'fa-circle-check', error: 'fa-circle-exclamation', info: 'fa-circle-info' };
            el.innerHTML = `<i class="fa-solid ${iconsMap[type]}"></i> <span>${msg}</span>`;
            c.appendChild(el);
            setTimeout(() => { el.style.opacity = '0'; el.style.transition = '0.3s'; setTimeout(() => el.remove(), 300); }, 3500);
        }

        function renderSkeletons() {
            const g = document.getElementById('inventoryGrid');
            g.innerHTML = Array.from({ length: 8 }, () => `
                <div class="inv-card" style="padding: 1.25rem;">
                    <div style="display:flex; justify-content:space-between; margin-bottom:1rem;">
                        <div class="skel" style="width:46px; height:46px; border-radius:14px;"></div>
                        <div class="skel" style="width:80px; height:22px; border-radius:20px;"></div>
                    </div>
                    <div class="skel" style="width:70%; height:18px; margin-bottom:8px;"></div>
                    <div class="skel" style="width:45%; height:14px; margin-bottom:1.5rem;"></div>
                    <div style="display:flex; justify-content:space-between;">
                        <div class="skel" style="width:70px; height:28px; border-radius:8px;"></div>
                        <div class="skel" style="width:60px; height:24px; border-radius:8px;"></div>
                    </div>
                </div>
            `).join('');
        }

        function updateStats(items) {
            document.getElementById('statTotal').innerText = items.length;
            document.getElementById('statInStock').innerText = items.filter(i => i.stock_qty > 0).length;
            document.getElementById('statLow').innerText = items.filter(i => i.stock_qty <= 5).length;
            document.getElementById('statTypes').innerText = [...new Set(items.map(i => i.item_type))].length;
        }

        let displayedItems = [];
        let itemsToShow = 40;
        const INCREMENT = 40;

        function renderItems(items, append = false) {
            const g = document.getElementById('inventoryGrid');
            
            if (!append) {
                g.innerHTML = '';
                itemsToShow = INCREMENT;
                displayedItems = items;
            }

            if (displayedItems.length === 0) {
                g.innerHTML = `<div style="grid-column:1/-1; text-align:center; padding:5rem 2rem; color:var(--text-muted);">
                    <i class="fa-solid fa-box-open" style="font-size:3rem; opacity:0.1; display:block; margin-bottom:1rem;"></i>
                    No items found. Add some to get started!
                </div>`;
                return;
            }

            const startIndex = append ? g.childElementCount : 0;
            const chunk = displayedItems.slice(startIndex, itemsToShow);

            const html = chunk.map(item => {
                const ico = icons[item.item_type] || 'box';
                const bg = bgColors[item.item_type] || '#f1f5f9';
                const col = iconColors[item.item_type] || '#64748b';
                const isProduction = window.location.hostname.includes('ontomeel.com');
                const imageBasePath = isProduction
                    ? 'https://ontomeel.com/admin/assets/book-images/'
                    : '../../../ontomeel.com/admin/assets/book-images/';

                let imgSrc = '';
                if (item.cover_image) {
                    imgSrc = item.cover_image.startsWith('http') ? item.cover_image : imageBasePath + item.cover_image;
                }
                const isLow = parseInt(item.stock_qty) <= 5;
                return `
                <div class="inv-card">
                    <div class="card-header">
                        <div class="type-icon-wrap" style="background:${bg}; overflow:hidden; border:1px solid rgba(0,0,0,0.05);">
                            ${imgSrc ? `<img src="${imgSrc}" loading="lazy" decoding="async" onerror="this.onerror=null; this.parentElement.innerHTML='<i class=\\\'fa-solid fa-${ico}\\\' style=\\\'color:${col};\\\'></i>';" style="width:100%; height:100%; object-fit:cover;">` : `<i class="fa-solid fa-${ico}" style="color:${col};"></i>`}
                        </div>
                        <span class="type-pill" style="background:${bg}; color:${col};">${item.item_type}</span>
                    </div>
                    <div class="card-body">
                        <div class="card-title text-ellipsis" title="${item.title}">${item.title}</div>
                        ${item.author ? `<div style="font-size:0.75rem; color:#64748b; font-weight:600; margin-bottom:4px;">by ${item.author}</div>` : ''}
                        <div class="card-sku">${item.isbn ? ((item.source_table === 'books') ? 'ISBN: ' : 'SKU: ') + item.isbn : '<span style="opacity:0.4;">' + ((item.source_table === 'books') ? 'No ISBN' : 'No SKU') + '</span>'}</div>
                        <div style="display:flex; align-items:center; gap:8px;">
                            <span class="stock-chip ${isLow ? 'stock-low' : 'stock-ok'}">
                                <i class="fa-solid fa-${isLow ? 'triangle-exclamation' : 'circle-check'}" style="margin-right:3px;"></i>
                                ${item.stock_qty} in stock
                            </span>
                        </div>
                    </div>
                    <div class="card-footer">
                        <div class="price-tag">BDT ${parseFloat(item.sell_price).toFixed(0)}</div>
                        <div style="display:flex; gap:5px;">
                            <button class="card-btn stock-btn" onclick="openRestock(${item.id}, '${item.source_table}')" title="Restock"><i class="fa-solid fa-plus"></i></button>
                            <button class="card-btn" style="background:#f1f5f9; color:#475569;" onclick='printBarcode(${JSON.stringify(item).replace(/'/g, "&apos;")})' title="Print Barcode">
                                <i class="fa-solid fa-barcode"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-actions">
                        <button class="card-btn edit" onclick='editItem(${JSON.stringify(item).replace(/'/g, "&apos;")})'>
                            <i class="fa-solid fa-pen-to-square"></i> EDIT
                        </button>
                        <button class="card-btn del" onclick="deleteItem(${item.id}, '${item.source_table}')">
                            <i class="fa-solid fa-trash-can"></i>
                        </button>
                    </div>
                </div>`;
            }).join('');

            if (append) {
                g.insertAdjacentHTML('beforeend', html);
            } else {
                g.innerHTML = html;
            }
        }

        // Infinite Scroll listener for inventory grid
        window.addEventListener('scroll', () => {
            if ((window.innerHeight + window.scrollY) >= document.body.offsetHeight - 600) {
                if (displayedItems.length > itemsToShow) {
                    itemsToShow += INCREMENT;
                    renderItems(displayedItems, true);
                }
            }
        });

        async function fetchInventory(isSilent = false) {
            // Initial render from local cache for speed
            const cachedItems = localStorage.getItem('pos_inventory_cache');
            if (cachedItems && !isSilent && allItems.length === 0) {
                allItems = JSON.parse(cachedItems);
                updateStats(allItems);
                filterItems();
            }

            if (!isSilent && allItems.length === 0) renderSkeletons();
            
            try {
                const res = await fetch('../../api/controllers/InventoryController.php?action=getItems', {
                    priority: isSilent ? 'low' : 'high'
                });
                const data = await res.json();
                if (data.success) {
                    allItems = data.items;
                    try {
                        // Store lightweight cache without heavy descriptions to avoid browser QuotaExceededError
                        const lightweight = allItems.slice(0, 100).map(i => ({
                            id: i.id, title: i.title, author: i.author, isbn: i.isbn, stock_qty: i.stock_qty, sell_price: i.sell_price, item_type: i.item_type, source_table: i.source_table
                        }));
                        localStorage.setItem('pos_inventory_cache', JSON.stringify(lightweight));
                    } catch (storageErr) {}
                    updateStats(allItems);
                    filterItems();
                }
            } catch (e) { if (!isSilent) toast('Failed to load inventory', 'error'); }
        }

        function filterItems() {
            const q = document.getElementById('searchInv').value.toLowerCase().trim();
            const filter = activeTypeFilter.toLowerCase();
            let list = allItems;
            if (filter !== 'all') {
                list = list.filter(i => (i.item_type || '').toLowerCase() === filter);
            }
            if (q) {
                list = list.filter(i => 
                    (i.title || '').toLowerCase().includes(q) || 
                    (i.author || '').toLowerCase().includes(q) || 
                    (i.isbn || '').toLowerCase().includes(q)
                );
            }
            renderItems(list);
        }

        function setTypeFilter(type, btn) {
            activeTypeFilter = type;
            document.querySelectorAll('.fpill').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            filterItems();
        }

        let inventoryCategories = [];
        let supplierPicker = null;

        function initSupplierPicker() {
            supplierPicker = SupplierPicker.attach({
                input: document.getElementById('itemSupplier'),
                hidden: document.getElementById('itemSupplierId'),
                contact: document.getElementById('itemSupplierContact'),
                listUrl: '../../api/controllers/InventoryController.php?action=listSuppliers',
                addUrl: '../../api/controllers/InventoryController.php?action=addSupplier',
                lang: 'en'
            });
        }

        function openModal(editMode = false) {
            document.getElementById('modalTitle').innerText = editMode ? 'Update Item Details' : 'Add New Item';
            document.getElementById('addModal').style.display = 'flex';
            document.getElementById('addModal').scrollTop = 0;
            document.body.style.overflow = 'hidden';
            document.querySelectorAll('.kind-btn').forEach(b => b.disabled = editMode);
            document.getElementById('kindLockedNote').style.display = editMode ? 'block' : 'none';
            ['curCoverImage', 'curPhoto2', 'curPhoto3'].forEach(id => document.getElementById(id).textContent = '');
            if (!editMode) {
                setProductKind('book');
                if (supplierPicker) supplierPicker.reset();
            }
        }

        function closeModal() {
            document.getElementById('addModal').style.display = 'none';
            document.getElementById('addItemForm').reset();
            document.getElementById('editId').value = '';
            document.getElementById('editSourceTable').value = '';
            document.body.style.overflow = '';
        }

        // Book vs Other Product: show the matching fields, required flags and categories
        function setProductKind(kind) {
            kind = kind === 'item' ? 'item' : 'book';
            document.getElementById('productKind').value = kind;
            document.querySelectorAll('.kind-btn').forEach(b => b.classList.toggle('active', b.dataset.kind === kind));
            document.querySelectorAll('.book-only').forEach(el => el.classList.toggle('hidden', kind !== 'book'));
            document.querySelectorAll('.item-only').forEach(el => el.classList.toggle('hidden', kind !== 'item'));
            // Hidden fields are disabled so they are not sent with the form
            document.querySelectorAll('#addItemForm .book-only input, #addItemForm .book-only select, #addItemForm .book-only textarea')
                .forEach(el => el.disabled = kind !== 'book');
            document.querySelectorAll('#addItemForm .item-only input, #addItemForm .item-only select, #addItemForm .item-only textarea')
                .forEach(el => el.disabled = kind !== 'item');
            document.querySelectorAll('#addItemForm [data-req]').forEach(el => {
                el.required = el.dataset.req === 'both' || el.dataset.req === kind;
            });
            document.getElementById('itemTitle').placeholder = kind === 'book' ? 'e.g. পথের পাঁচালী' : 'e.g. Notebook / Pen / Bookmark';
            fillCategorySelect(kind);
        }

        function fillCategorySelect(kind, selectedId = '') {
            const select = document.getElementById('itemCategory');
            const wantBook = kind === 'book';
            const list = inventoryCategories.filter(c => !!parseInt(c.is_book) === wantBook);
            let html = `<option value="">${wantBook ? '— Select category —' : '— No category —'}</option>`;
            html += list.map(c => `<option value="${c.id}">${'── '.repeat(parseInt(c.depth) || 0)}${escapeHtml(c.name)}</option>`).join('');
            select.innerHTML = html;
            if (selectedId) {
                select.value = String(selectedId);
            } else if (wantBook) {
                const root = list.find(c => ['books', 'book'].includes(String(c.name).toLowerCase()));
                if (root) select.value = String(root.id);
            }
        }

        function escapeHtml(str) {
            return String(str ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        }

        function setVal(id, val) {
            document.getElementById(id).value = (val === null || val === undefined) ? '' : val;
        }

        function editItem(item) {
            // Items from the quick-start cache carry only a few fields; editing them would blank the rest
            if (!item.product_kind) {
                toast('Still loading full details. Please try again in a moment.', 'info');
                return;
            }
            openModal(true);
            const kind = item.source_table === 'inventory_items' ? 'item' : 'book';
            document.getElementById('editId').value = item.id;
            document.getElementById('editSourceTable').value = item.source_table || 'books';
            setProductKind(kind);
            fillCategorySelect(kind, item.category_id || '');

            setVal('itemTitle', item.title);
            setVal('itemPrice', item.sell_price);
            setVal('itemCost', item.purchase_price);
            setVal('itemStock', item.stock_qty || 0);
            if (supplierPicker) supplierPicker.setValue(item.supplier_id || '', item.supplier_name || '');
            setVal('itemDescription', item.description);
            document.getElementById('itemWebsite').checked = parseInt(item.website) === 1;
            if (item.cover_image) document.getElementById('curCoverImage').textContent = 'Current: ' + item.cover_image;

            if (kind === 'item') {
                setVal('itemBarcode', item.isbn);
                return;
            }
            setVal('itemTitleEn', item.title_en);
            setVal('itemSubtitle', item.subtitle);
            setVal('itemAuthor', item.author);
            setVal('itemAuthorEn', item.author_en);
            setVal('itemCoAuthor', item.co_author);
            setVal('itemGenre', item.genre);
            setVal('itemLanguage', item.language || 'Bengali');
            setVal('itemPublisher', item.publisher);
            setVal('itemYear', item.publish_year);
            setVal('itemEdition', item.edition);
            setVal('itemIsbn', item.isbn);
            setVal('itemFormat', item.format || 'Paperback');
            setVal('itemPageCount', parseInt(item.page_count) || '');
            setVal('itemCondition', item.book_condition || 'New');
            setVal('itemShelf', item.shelf_location);
            setVal('itemRack', item.rack_number);
            setVal('itemMinStock', item.min_stock_level ?? 2);
            setVal('itemDiscount', parseFloat(item.discount_price) > 0 ? item.discount_price : '');
            setVal('itemSupplierContact', item.supplier_contact);
            document.getElementById('itemIsBorrowable').checked = parseInt(item.is_borrowable) === 1;
            document.getElementById('itemIsSuggested').checked = parseInt(item.is_suggested) === 1;
            if (item.photo_2) document.getElementById('curPhoto2').textContent = 'Current: ' + item.photo_2;
            if (item.photo_3) document.getElementById('curPhoto3').textContent = 'Current: ' + item.photo_3;
        }

        async function handleSave(e) {
            e.preventDefault();
            const editId = document.getElementById('editId').value;
            const kind = document.getElementById('productKind').value;
            const action = editId ? 'updateItem' : 'addItem';

            // Same price rule as the website admin
            const sell = parseFloat(document.getElementById('itemPrice').value) || 0;
            const disc = parseFloat(document.getElementById('itemDiscount').value) || 0;
            if (sell <= 0) { toast('Sell price must be greater than 0', 'error'); return; }
            if (kind === 'book' && disc > sell) { toast('Discount price cannot be higher than sell price', 'error'); return; }
            const supErr = supplierPicker ? supplierPicker.validate() : null;
            if (supErr) { toast(supErr, 'error'); return; }

            const btn = document.getElementById('btnSaveItem');
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin" style="margin-right:8px;"></i>Saving...';
            try {
                // multipart/form-data: disabled (hidden) fields and unchecked boxes are left out
                const formData = new FormData(e.target);
                const res = await fetch(`../../api/controllers/InventoryController.php?action=${action}`, {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();
                if (data.success) {
                    toast(data.message || 'Saved ✓', 'success');
                    closeModal();
                    fetchInventory();
                } else {
                    toast('Error: ' + (data.error || data.message || 'Unknown'), 'error');
                }
            } catch (err) {
                console.error(err);
                toast('Network Error', 'error');
            } finally {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-floppy-disk" style="margin-right:8px;"></i>SAVE INFORMATION';
            }
        }

        async function deleteItem(id, source_table) {
            if (!confirm('Permanently delete this item?')) return;
            try {
                const res = await fetch(`../../api/controllers/InventoryController.php?action=deleteItem`, { method: 'POST', body: JSON.stringify({ id, source_table }) });
                const data = await res.json();
                if (data.success) { toast('Item Removed', 'info'); fetchInventory(); }
                else toast('Error: ' + data.error, 'error');
            } catch { toast('System Error', 'error'); }
        }

        function openRestock(id, source_table) {
            document.getElementById('restockId').value = id;
            document.getElementById('restockSourceTable').value = source_table;
            document.getElementById('restockQty').value = 1;
            document.getElementById('restockModal').style.display = 'flex';
        }
        function closeRestock() { document.getElementById('restockModal').style.display = 'none'; }

        async function confirmRestock() {
            const id = document.getElementById('restockId').value;
            const source_table = document.getElementById('restockSourceTable').value;
            const qty = parseInt(document.getElementById('restockQty').value) || 1;
            try {
                const res = await fetch('../../api/controllers/InventoryController.php?action=restockItem', { method: 'POST', body: JSON.stringify({ id, qty, source_table }) });
                const data = await res.json();
                if (data.success) { toast(`+${qty} Stock Added`, 'success'); closeRestock(); fetchInventory(); }
                else toast('Error: ' + data.error, 'error');
            } catch { toast('Network Error', 'error'); }
        }

                function printBarcode(item) {
            const barcode = item.isbn || item.barcode;
            if (!barcode) {
                toast('No Barcode/ISBN available for this item', 'error');
                return;
            }
            document.getElementById('printName').innerText = item.title;
            document.getElementById('printPrice').innerText = 'Price: BDT ' + parseFloat(item.sell_price).toFixed(0);
            JsBarcode("#barcodeCanvas", barcode, {
                format: "CODE128", width: 2, height: 45, displayValue: true, fontSize: 28, margin: 0
            });
            window.print();
        }

        async function loadInventoryCategories() {
            try {
                const res = await fetch('../../api/controllers/InventoryController.php?action=listCategories');
                const data = await res.json();
                if (data.success) {
                    inventoryCategories = data.categories || [];
                    fillCategorySelect(document.getElementById('productKind').value);

                    // Populate filters
                    const pillContainer = document.getElementById('filterPills');
                    const allBtn = pillContainer.querySelector('.active');
                    pillContainer.innerHTML = '';
                    pillContainer.appendChild(allBtn);

                    inventoryCategories.forEach(c => {
                        const btn = document.createElement('button');
                        btn.className = 'fpill';
                        const ico = icons[c.name] || (parseInt(c.is_book) ? 'book' : 'box');
                        btn.innerHTML = `<i class="fa-solid fa-${ico}" style="margin-right:4px;"></i>${escapeHtml(c.name)}`;
                        btn.onclick = () => setTypeFilter(c.name, btn);
                        pillContainer.appendChild(btn);
                    });
                }
            } catch (e) {
                console.error("Categories loading error", e);
            }
        }

        function initInventory() {
            loadInventoryCategories();
            fetchInventory();
            setInterval(() => {
                if (!document.hidden) fetchInventory(true);
            }, 25000);
            initSupplierPicker();
            setProductKind('book');
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initInventory);
        } else {
            initInventory();
        }
    </script>
</body>

</html>