<?php require_once '../../api/shared/auth_check.php';
checkAuth(true);
renderUserUI(true); ?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Management | Ontomeel POS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <link rel="stylesheet" href="../assets/pos-styles.css?v=2.1">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"></noscript>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap"
        rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.0/dist/JsBarcode.all.min.js" defer></script>

    <style>
        :root {
            --primary: var(--primary-blue);
            --primary-light: var(--primary-blue-soft);
            --success: var(--accent-mint);
            --text-main: var(--text-header);
            --text-muted: var(--text-muted);
            --bg-body: var(--bg-main);
            --card-bg: var(--bg-card);
            --border: var(--border-light);
        }

        body {
            background-color: var(--bg-body);
            font-family: 'Inter', sans-serif;
            color: var(--text-main);
            display: flex;
            min-height: 100vh;
        }

        .main-wrapper {
            /* Handled by global css, only adding specific overrides here */
            display: flex;
            flex-direction: column;
            gap: 0.85rem;
            max-width: 1600px;
            padding-bottom: 2.5rem;
        }

        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.25rem;
        }

        .page-title h1 {
            font-size: 1.25rem;
            font-weight: 900;
            letter-spacing: -0.025em;
            margin: 0;
        }

        .page-title p {
            color: var(--text-muted);
            margin-top: 0.25rem;
            font-size: 0.85rem;
            font-weight: 500;
        }

        /* Optimized Compact KPI Grid */
        .orders-kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 12px;
            margin-bottom: 1.25rem;
        }

        .orders-kpi-card {
            background: var(--bg-card);
            border: 1px solid var(--border-light);
            border-radius: 14px;
            padding: 0.85rem 1.15rem;
            display: flex;
            align-items: center;
            gap: 12px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
            transition: all 0.2s ease;
        }

        .orders-kpi-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06);
            border-color: var(--primary-light);
        }

        .orders-kpi-icon {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            flex-shrink: 0;
        }

        .orders-kpi-body {
            display: flex;
            flex-direction: column;
            min-width: 0;
            overflow: hidden;
        }

        .orders-kpi-title {
            color: var(--text-muted);
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .orders-kpi-value {
            color: var(--text-header);
            font-size: 1.25rem;
            font-weight: 800;
            line-height: 1.2;
            margin-top: 2px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .orders-kpi-sub {
            font-size: 0.7rem;
            color: var(--text-muted);
            margin-top: 2px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Filter Section */
        .filter-section {
            background: var(--card-bg);
            padding: 1rem 1.25rem;
            border-radius: 16px;
            border: 1px solid var(--border);
            box-shadow: var(--shadow-sm);
            margin-bottom: 1.25rem;
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            align-items: flex-end;
            width: 100%;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
            flex: 1;
            min-width: 160px;
        }

        .filter-group label {
            font-size: 0.72rem;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .input-control {
            background: #f1f5f9;
            border: 1px solid transparent;
            padding: 0.55rem 0.85rem;
            border-radius: 10px;
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--text-main);
            transition: all 0.2s;
            width: 100%;
            height: 38px;
        }

        .input-control:focus {
            background: #fff;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px var(--primary-light);
            outline: none;
        }

        .btn-filter {
            background: var(--primary);
            color: white;
            border: none;
            padding: 0.55rem 1.25rem;
            border-radius: 10px;
            font-weight: 700;
            font-size: 0.85rem;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            height: 38px;
        }

        .btn-filter:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);
        }

        /* Table Design */
        .order-table-container {
            background: var(--card-bg);
            border-radius: 16px;
            border: 1px solid var(--border);
            box-shadow: var(--shadow-sm);
            overflow-x: auto;
            min-height: 700px;
            position: relative;
        }

        .order-table-container::-webkit-scrollbar {
            width: 6px;
        }

        .order-table-container::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 0 24px 24px 0;
        }

        .order-table-container::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 10px;
        }

        .order-table-container::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: #f8fafc;
            text-align: left;
            padding: 0.7rem 0.9rem;
            font-size: 0.72rem;
            font-weight: 800;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            border-bottom: 1px solid var(--border);
            position: sticky;
            top: 0;
            z-index: 20;
        }

        /* Ensure first/last th maintains card radius logic if needed */
        th:first-child {
            border-top-left-radius: 16px;
        }

        th:last-child {
            border-top-right-radius: 16px;
        }

        td {
            padding: 0.55rem 0.9rem;
            font-size: 0.84rem;
            border-bottom: 1px solid #f1f5f9;
            transition: background 0.2s;
        }

        tr:hover td {
            background: #f8fafc;
            cursor: pointer;
        }

        .invoice-id {
            font-weight: 800;
            color: var(--primary);
            font-family: 'JetBrains Mono', monospace;
        }

        .customer-info {
            display: flex;
            flex-direction: column;
        }

        .customer-name {
            font-weight: 700;
            color: var(--text-main);
        }

        .customer-type {
            font-size: 0.7rem;
            font-weight: 800;
            text-transform: uppercase;
            padding: 2px 6px;
            border-radius: 4px;
            width: fit-content;
            margin-top: 4px;
        }

        .type-member {
            background: #dcfce7;
            color: #16a34a;
        }

        .type-guest {
            background: #fef9c3;
            color: #a16207;
        }

        .type-walkin {
            background: #f1f5f9;
            color: #64748b;
        }

        .status-badge {
            padding: 6px 12px;
            border-radius: 10px;
            font-size: 0.75rem;
            font-weight: 800;
            text-transform: uppercase;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .status-paid {
            background: #dcfce7;
            color: #16a34a;
        }

        .status-pending {
            background: #fef9c3;
            color: #a16207;
        }

        .status-refunded {
            background: #ffedd5;
            color: #ea580c;
        }

        .status-cancelled {
            background: #fee2e2;
            color: #dc2626;
        }

        .order-type-badge {
            font-size: 0.7rem;
            font-weight: 700;
            padding: 4px 8px;
            border-radius: 6px;
            border: 1px solid var(--border);
        }

        /* Drawer System */
        .drawer-overlay {
            position: fixed;
            top: 0;
            right: 0;
            bottom: 0;
            left: 0;
            background: rgba(15, 23, 42, 0.4);
            backdrop-filter: blur(4px);
            z-index: 1000;
            display: none;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .drawer-content {
            position: fixed;
            top: 0;
            right: -500px;
            bottom: 0;
            width: 500px;
            background: white;
            z-index: 1001;
            box-shadow: -10px 0 30px rgba(0, 0, 0, 0.1);
            transition: right 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .drawer-active .drawer-overlay {
            display: block;
            opacity: 1;
        }

        .drawer-active .drawer-content {
            right: 0;
        }

        .drawer-header {
            padding: 1.5rem;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #f8fafc;
        }

        .drawer-body {
            flex: 1;
            overflow-y: auto;
            padding: 1.5rem;
        }

        .drawer-footer {
            padding: 1.5rem;
            border-top: 1px solid var(--border);
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            background: #f8fafc;
        }

        /* Item List in Drawer */
        .items-list {
            margin-top: 1.5rem;
        }

        .order-item-card {
            display: flex;
            justify-content: space-between;
            padding: 1rem 0;
            border-bottom: 1px dashed var(--border);
        }

        .item-meta h4 {
            margin: 0;
            font-size: 0.95rem;
        }

        .item-meta p {
            margin: 4px 0 0;
            font-size: 0.8rem;
            color: var(--text-muted);
        }

        .summary-card {
            background: #f8fafc;
            padding: 1rem;
            border-radius: 12px;
            margin-top: 1.5rem;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
            font-weight: 600;
        }

        .total-row {
            border-top: 2px solid var(--border);
            margin-top: 0.75rem;
            padding-top: 0.75rem;
            font-size: 1.1rem;
            font-weight: 800;
            color: var(--primary);
        }

        .action-btn {
            padding: 0.75rem;
            border-radius: 10px;
            border: none;
            font-weight: 700;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: 0.2s;
        }

        .btn-print {
            background: var(--text-main);
            color: white;
        }

        .btn-refund {
            background: #fff;
            color: var(--danger);
            border: 1px solid var(--danger);
        }

        .btn-cancel {
            background: #fee2e2;
            color: var(--danger);
        }

        .btn-duplicate {
            background: var(--primary-light);
            color: var(--primary);
        }

        /* Receipt Styles (keeping old ones for printing) */
        @media print {
            body * {
                visibility: hidden;
            }

            #receiptToPrint,
            #receiptToPrint * {
                visibility: visible;
            }

            #receiptToPrint {
                display: block !important;
                position: absolute;
                left: 0;
                top: 0;
                width: 80mm !important;
                margin: 0 !important;
                padding: 0 !important;
                height: auto !important;
            }

            @page {
                size: 80mm auto;
                margin: 0mm;
            }

            html,
            body {
                width: 80mm !important;
                margin: 0 !important;
                padding: 0 !important;
                background: white;
                height: auto !important;
            }

            * {
                page-break-inside: avoid !important;
                break-inside: avoid !important;
            }
        }

        .receipt-hidden {
            display: none;
        }

        /* Receipt Styles (optimized for flexible / 80mm thermal printing) */
        .invoice-receipt,
        .invoice-receipt * {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            font-weight: 800 !important;
        }

        .invoice-receipt {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            width: 100%;
            max-width: 80mm;
            /* Standard 80mm printer width */
            padding: 10px;
            margin: auto;
            color: #000;
            background: #fff;
            font-size: 13px;
            line-height: 1.4;
        }

        .receipt-header {
            text-align: center;
            margin-bottom: 25px;
            border-bottom: 1.5px dashed #000;
            padding-bottom: 20px;
        }

        .receipt-header img {
            max-width: 80px;
            margin-bottom: 12px;
            filter: grayscale(1);
        }

        .receipt-header h2 {
            margin: 0;
            font-size: 24px;
            font-weight: 800;
            letter-spacing: 1.5px;
            text-transform: uppercase;
        }

        .receipt-header p {
            margin: 4px 0;
            font-size: 13px;
            color: #000;
            font-weight: 500;
        }

        .receipt-info {
            padding: 12px 0;
            border-bottom: 1px dashed #eee;
            margin-bottom: 12px;
        }

        .receipt-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
        }

        .receipt-items {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }

        .receipt-items th {
            text-align: left;
            border-bottom: 2px solid #000;
            padding-bottom: 8px;
            font-size: 13px;
            font-weight: 800;
        }

        .receipt-items td {
            padding: 10px 0;
            font-size: 14px;
            vertical-align: top;
        }

        .receipt-totals {
            border-top: 2.5px solid #000;
            margin-top: 20px;
            padding-top: 15px;
        }

        .total-bold {
            font-weight: 800;
            font-size: 18px;
            border-top: 1px solid #000;
            margin-top: 8px;
            padding-top: 8px;
        }

        .barcode-container {
            text-align: center;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px dashed #000;
        }

        .in-words {
            font-style: italic;
            font-size: 13px;
            margin-top: 15px;
            border-top: 1px dotted #ccc;
            padding-top: 15px;
        }

        /* Toast Notification */
        #toast {
            position: fixed;
            bottom: 30px;
            left: 50%;
            transform: translateX(-50%);
            background: #1e293b;
            color: white;
            padding: 12px 24px;
            border-radius: 12px;
            font-weight: 600;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.2);
            z-index: 2000;
            display: none;
            animation: fadeInOut 2.5s ease-in-out;
        }

        @keyframes fadeInOut {
            0% {
                opacity: 0;
                transform: translate(-50%, 20px);
            }

            15% {
                opacity: 1;
                transform: translate(-50%, 0);
            }

            85% {
                opacity: 1;
                transform: translate(-50%, 0);
            }

            100% {
                opacity: 0;
                transform: translate(-50%, -20px);
            }
        }
        /* Date Presets Bar */
        .date-presets-bar {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .btn-date-preset {
            background: #fff;
            border: 1px solid var(--border);
            padding: 7px 14px;
            border-radius: 10px;
            font-size: 0.8rem;
            font-weight: 700;
            color: var(--text-muted);
            cursor: pointer;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-date-preset:hover {
            background: #f8fafc;
            color: var(--primary);
            border-color: var(--primary-light);
        }

        .btn-date-preset.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
            box-shadow: 0 4px 10px rgba(99, 102, 241, 0.25);
        }

        /* Order / Book Tab Switcher */
        .orders-tab-bar {
            display: flex;
            align-items: center;
            gap: 8px;
            background: #f1f5f9;
            padding: 5px;
            border-radius: 14px;
            width: fit-content;
        }

        .order-tab-btn {
            background: transparent;
            border: none;
            padding: 9px 18px;
            border-radius: 10px;
            font-size: 0.88rem;
            font-weight: 700;
            color: var(--text-muted);
            cursor: pointer;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .order-tab-btn.active {
            background: white;
            color: var(--text-main);
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }

        .tab-badge {
            background: rgba(99, 102, 241, 0.1);
            color: var(--primary);
            font-size: 0.72rem;
            padding: 2px 8px;
            border-radius: 20px;
            font-weight: 800;
        }

        .order-tab-btn.active .tab-badge {
            background: var(--primary);
            color: white;
        }

        /* Book Sales Breakdown Table Styles */
        .badge-item-type {
            font-size: 0.68rem;
            font-weight: 800;
            text-transform: uppercase;
            padding: 2px 7px;
            border-radius: 6px;
            display: inline-block;
        }
        .type-book { background: #eff6ff; color: #2563eb; }
        .type-inventory { background: #f0fdf4; color: #16a34a; }

        .sold-qty-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 4px 10px;
            border-radius: 10px;
            font-weight: 800;
            font-size: 0.85rem;
            background: #eff6ff;
            color: #2563eb;
        }
    </style>
</head>

<body>
    <script src="../assets/sidebar.js?v=2.3"></script>

    <div class="main-wrapper">
        <header>
            <div class="page-title">
                <h1>Orders <span style="color: var(--primary);">History & Sales</span></h1>
                <p>Manage, filter, and track all sales transactions & book-wise performance</p>
            </div>
            <div class="header-tools" style="display: flex; align-items: center; gap: 12px;">
                <div id="salesPeriodBadge" style="background: white; padding: 10px 18px; border-radius: 14px; border: 1px solid var(--border); font-size: 0.85rem; font-weight: 700; color: var(--primary); display: flex; align-items: center; gap: 8px;">
                    <i class="fa-solid fa-calendar-day"></i> <span id="periodBadgeText">Today's Sales</span>
                </div>
                <div class="user-profile"
                    style="background: white; padding: 10px 20px; border-radius: 15px; border: 1px solid var(--border); display: flex; align-items: center; gap: 12px; height: 50px;">
                    <div style="text-align: right;">
                        <div style="font-size: 0.9rem; font-weight: 800; line-height: 1;" class="user-name-display">
                            Admin</div>
                        <div
                            style="font-size: 0.7rem; color: var(--success); font-weight: 800; text-transform: uppercase; margin-top: 4px;">
                            Logged In</div>
                    </div>
                </div>
            </div>
        </header>

        <!-- KPI Sales Summary Grid (Compact Optimized) -->
        <div class="orders-kpi-grid">
            <div class="orders-kpi-card">
                <div class="orders-kpi-icon icon-blue">
                    <i class="fa-solid fa-coins"></i>
                </div>
                <div class="orders-kpi-body">
                    <span class="orders-kpi-title">Total Sales (মোট বিক্রি)</span>
                    <div class="orders-kpi-value" id="kpiTotalSales" style="color: var(--primary);">BDT 0.00</div>
                    <span class="orders-kpi-sub" id="kpiSalesSubtitle">Paid Orders Revenue</span>
                </div>
            </div>
            <div class="orders-kpi-card">
                <div class="orders-kpi-icon icon-mint">
                    <i class="fa-solid fa-book-open"></i>
                </div>
                <div class="orders-kpi-body">
                    <span class="orders-kpi-title">Items Sold (বই বিক্রির পরিমাণ)</span>
                    <div class="orders-kpi-value" id="kpiTotalQty" style="color: #10b981;">0 Units</div>
                    <span class="orders-kpi-sub" id="kpiQtySubtitle">Books & products sold</span>
                </div>
            </div>
            <div class="orders-kpi-card">
                <div class="orders-kpi-icon icon-yellow">
                    <i class="fa-solid fa-receipt"></i>
                </div>
                <div class="orders-kpi-body">
                    <span class="orders-kpi-title">Total Orders (মোট অর্ডার)</span>
                    <div class="orders-kpi-value" id="kpiTotalOrders">0</div>
                    <span class="orders-kpi-sub" id="kpiOrdersSubtitle">Completed transactions</span>
                </div>
            </div>
            <div class="orders-kpi-card">
                <div class="orders-kpi-icon icon-pink">
                    <i class="fa-solid fa-tags"></i>
                </div>
                <div class="orders-kpi-body">
                    <span class="orders-kpi-title">Total Discount (মোট ছাড়)</span>
                    <div class="orders-kpi-value" id="kpiTotalDiscount" style="color: #e11d48;">BDT 0.00</div>
                    <span class="orders-kpi-sub">Discounts applied</span>
                </div>
            </div>
            <div class="orders-kpi-card">
                <div class="orders-kpi-icon icon-mint">
                    <i class="fa-solid fa-chart-line"></i>
                </div>
                <div class="orders-kpi-body">
                    <span class="orders-kpi-title">Yield (মুনাফা)</span>
                    <div class="orders-kpi-value" id="kpiTotalYield" style="color: #10b981;">BDT 0.00</div>
                    <span class="orders-kpi-sub" id="kpiYieldSubtitle" title="Yield = ছাড়ের পর বিক্রয়মূল্য − ক্রয়মূল্য">Net sales − purchase cost</span>
                </div>
            </div>
        </div>

        <div class="filter-section">
            <!-- Quick Date Filter Presets -->
            <div style="width: 100%; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 0.75rem; padding-bottom: 0.75rem; border-bottom: 1px dashed var(--border);">
                <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                    <span style="font-size: 0.75rem; font-weight: 800; color: var(--text-muted); text-transform: uppercase;"><i class="fa-solid fa-calendar-days" style="margin-right: 4px;"></i> Date Filter:</span>
                    <div class="date-presets-bar">
                        <button type="button" class="btn-date-preset active" data-preset="today" onclick="selectDatePreset('today')">
                            <i class="fa-solid fa-calendar-day"></i> Today
                        </button>
                        <button type="button" class="btn-date-preset" data-preset="yesterday" onclick="selectDatePreset('yesterday')">
                            Yesterday
                        </button>
                        <button type="button" class="btn-date-preset" data-preset="last7" onclick="selectDatePreset('last7')">
                            Last 7 Days
                        </button>
                        <button type="button" class="btn-date-preset" data-preset="thisMonth" onclick="selectDatePreset('thisMonth')">
                            This Month
                        </button>
                        <button type="button" class="btn-date-preset" data-preset="all" onclick="selectDatePreset('all')">
                            All Time
                        </button>
                    </div>
                </div>
                <div id="activeDateRangeLabel" style="font-size: 0.8rem; font-weight: 700; color: var(--text-muted);"></div>
            </div>

            <div class="filter-group">
                <label>Search Orders</label>
                <input type="text" id="searchInput" class="input-control" placeholder="Invoice, Name or Phone...">
            </div>
            <div class="filter-group">
                <label>Status</label>
                <select id="statusFilter" class="input-control">
                    <option value="">All Statuses</option>
                    <option value="Paid">Paid</option>
                    <option value="Pending">Pending</option>
                    <option value="Refunded">Refunded</option>
                    <option value="Cancelled">Cancelled</option>
                </select>
            </div>
            <div class="filter-group">
                <label>Date From</label>
                <input type="date" id="dateStart" class="input-control" onchange="onCustomDateChange()">
            </div>
            <div class="filter-group">
                <label>Date To</label>
                <input type="date" id="dateEnd" class="input-control" onchange="onCustomDateChange()">
            </div>
            <button class="btn-filter" onclick="applyFilters()">
                <i class="fa-solid fa-magnifying-glass"></i> Filter
            </button>
            <button class="btn-filter" style="background: #f1f5f9; color: var(--text-muted);" onclick="resetFilters()" title="Reset Filters">
                <i class="fa-solid fa-rotate"></i>
            </button>
        </div>

        <!-- View Switcher Tabs -->
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; margin-bottom: 1.25rem;">
            <div class="orders-tab-bar">
                <button class="order-tab-btn active" id="tabBtnOrders" onclick="switchTab('orders')">
                    <i class="fa-solid fa-receipt"></i> All Orders (<span id="tabOrdersBadge">0</span>)
                </button>
                <button class="order-tab-btn" id="tabBtnBooks" onclick="switchTab('books')">
                    <i class="fa-solid fa-book-open"></i> Book Sales Breakdown (<span id="tabBooksBadge">0</span>)
                </button>
            </div>

            <div id="booksActions" style="display: none; align-items: center; gap: 10px;">
                <input type="text" id="bookSearchInput" placeholder="Search sold books/items..." class="input-control" style="width: 220px; height: 40px; padding: 6px 12px; font-size: 0.85rem;" oninput="filterSoldBooks()">
                <button onclick="printBookSalesReport()" class="btn-filter" style="height: 40px; padding: 0 16px; background: #0f172a; font-size: 0.85rem;">
                    <i class="fa-solid fa-print"></i> Print Report
                </button>
            </div>
        </div>

        <!-- TAB 1: Orders Table Container -->
        <div class="order-table-container" id="ordersTableContainer">
            <table>
                <thead>
                    <tr>
                        <th style="width: 12%">Date</th>
                        <th style="width: 12%">Invoice #</th>
                        <th style="width: 20%">Customer</th>
                        <th style="width: 20%">Items Summary</th>
                        <th style="width: 10%">Order Type</th>
                        <th style="width: 8%">Amount</th>
                        <th style="width: 9%">Status</th>
                        <th style="width: 9%">Method</th>
                    </tr>
                </thead>
                <tbody id="orderTableBody">
                    <!-- Loaded via JS -->
                </tbody>
            </table>
        </div>

        <!-- TAB 2: Book Sales Breakdown Container -->
        <div class="order-table-container" id="bookSalesContainer" style="display: none;">
            <table>
                <thead>
                    <tr>
                        <th style="width: 6%">#</th>
                        <th style="width: 38%">Book / Item Title</th>
                        <th style="width: 14%; text-align: center;">Qty Sold (বিক্রি সংখ্যা)</th>
                        <th style="width: 14%; text-align: right;">Unit Price (গড় মূল্য)</th>
                        <th style="width: 14%; text-align: right;">Total Sales (মোট বিক্রি)</th>
                        <th style="width: 14%; text-align: center;">Orders</th>
                    </tr>
                </thead>
                <tbody id="bookSalesTableBody">
                    <!-- Loaded via JS -->
                </tbody>
            </table>
        </div>
    </div>

    <!-- Order Details Drawer -->
    <div class="drawer-overlay" onclick="closeDrawer()"></div>
    <div class="drawer-content" id="orderDrawer">
        <div class="drawer-header">
            <div>
                <h3 id="drawerInvoiceNo" style="margin: 0; font-weight: 900; color: var(--primary);">#INV-0000</h3>
                <span id="drawerDate" style="font-size: 0.75rem; color: var(--text-muted); font-weight: 700;"></span>
            </div>
            <button onclick="closeDrawer()"
                style="background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--text-muted);">&times;</button>
        </div>
        <div class="drawer-body" id="drawerBody">
            <div id="drawerStatusBadge"></div>

            <div style="margin-top: 1.5rem; display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="summary-card" style="margin-top: 0;">
                    <label style="font-size: 0.65rem; font-weight: 800; text-transform: uppercase;">Customer</label>
                    <div id="drawerCustomerName" style="font-weight: 700; margin-top: 4px;"></div>
                    <div id="drawerCustomerContact"
                        style="font-size: 0.8rem; color: var(--text-muted); margin-top: 2px;"></div>
                </div>
                <div class="summary-card" style="margin-top: 0;">
                    <label style="font-size: 0.65rem; font-weight: 800; text-transform: uppercase;">Staff /
                        Terminal</label>
                    <div id="drawerStaffName" style="font-weight: 700; margin-top: 4px;">Admin</div>
                    <div style="font-size: 0.8rem; color: var(--text-muted); margin-top: 2px;">Terminal Main</div>
                </div>
            </div>

            <div class="items-list">
                <h4 style="border-bottom: 1px solid var(--border); padding-bottom: 0.5rem; margin-bottom: 0;">Items</h4>
                <div id="drawerItems"></div>
            </div>

            <div class="summary-card">
                <div class="summary-row"><span>Subtotal</span> <span id="summarySubtotal"></span></div>
                <div class="summary-row"><span>Discount</span> <span id="summaryDiscount"
                        style="color: var(--success);"></span></div>
                <div class="summary-row total-row"><span>Total</span> <span id="summaryTotal"></span></div>
            </div>

            <div id="paymentLogs" style="margin-top: 1.5rem;">
                <h4
                    style="border-bottom: 1px solid var(--border); padding-bottom: 0.5rem; font-size: 0.8rem; text-transform: uppercase;">
                    Payment Log</h4>
                <div id="drawerPaymentMethod"
                    style="font-size: 0.9rem; font-weight: 600; padding: 10px; background: #f0fdf4; border-radius: 8px;">
                </div>
            </div>
        </div>
        <div class="drawer-footer">
            <button class="action-btn btn-print" onclick="printInvoice()">
                <i class="fa-solid fa-print"></i> Print
            </button>
            <button class="action-btn" style="background: #eff6ff; color: var(--primary);"
                onclick="copyOrderLink(activeOrder.order.invoice_no)">
                <i class="fa-solid fa-link"></i> Copy Link
            </button>
            <button class="action-btn" style="background: #f0fdf4; color: #16a34a;"
                onclick="sendSMS(activeOrder.order.id)">
                <i class="fa-solid fa-comment-sms"></i> Send SMS
            </button>
            <button class="action-btn btn-duplicate" id="duplicateBtn" onclick="duplicateOrder()">
                <i class="fa-solid fa-copy"></i> Reorder
            </button>
            <button class="action-btn btn-refund" id="refundBtn" onclick="orderAction('refund')">
                <i class="fa-solid fa-rotate-left"></i> Refund
            </button>
            <button class="action-btn btn-cancel" id="cancelBtn" onclick="orderAction('cancel')">
                <i class="fa-solid fa-ban"></i> Cancel
            </button>
            <button class="action-btn btn-refund" id="deleteBtn" onclick="orderAction('delete')"
                style="border-color: #ef4444; color: #ef4444;">
                <i class="fa-solid fa-trash-can"></i> Delete
            </button>
        </div>
    </div>

    <!-- Hidden Printable Receipt -->
    <div id="receiptToPrint" class="receipt-hidden"></div>

    <!-- Toast Notification -->
    <div id="toast"></div>

    <script>
        let currentOrders = [];
        let currentSummary = { total_sales: 0, total_orders: 0, paid_orders: 0, total_items_sold: 0, total_discount: 0, total_yield: 0, total_cost: 0 };
        let currentBooksSold = [];
        let filteredBooksSold = [];
        let activePreset = 'today';
        let activeTab = 'orders';
        let activeOrder = null;
        let ordersAbortController = null;

        function escapeHtml(str) {
            if (!str) return '';
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        async function fetchOrders() {
            if (ordersAbortController) ordersAbortController.abort();
            ordersAbortController = new AbortController();

            const search = document.getElementById('searchInput').value.trim();
            const status = document.getElementById('statusFilter').value;
            const dateStart = document.getElementById('dateStart').value;
            const dateEnd = document.getElementById('dateEnd').value;

            const tbodyOrders = document.getElementById('orderTableBody');
            const tbodyBooks = document.getElementById('bookSalesTableBody');

            tbodyOrders.innerHTML = '<tr><td colspan="8" style="text-align:center; padding: 3rem; color: var(--text-muted);"><i class="fa-solid fa-circle-notch fa-spin fa-2x" style="opacity: 0.5; margin-bottom: 0.5rem; display: block;"></i> Loading orders...</td></tr>';
            if (tbodyBooks) {
                tbodyBooks.innerHTML = '<tr><td colspan="6" style="text-align:center; padding: 3rem; color: var(--text-muted);"><i class="fa-solid fa-circle-notch fa-spin fa-2x" style="opacity: 0.5; margin-bottom: 0.5rem; display: block;"></i> Loading book sales...</td></tr>';
            }

            const url = `../../api/controllers/TerminalController.php?action=getOrders&search=${encodeURIComponent(search)}&status=${encodeURIComponent(status)}&dateStart=${encodeURIComponent(dateStart)}&dateEnd=${encodeURIComponent(dateEnd)}`;

            try {
                const res = await fetch(url, { signal: ordersAbortController.signal });
                const data = await res.json();
                if (data.success) {
                    currentOrders = data.orders || [];
                    currentSummary = data.summary || { total_sales: 0, total_orders: 0, paid_orders: 0, total_items_sold: 0, total_discount: 0, total_yield: 0, total_cost: 0 };
                    currentBooksSold = data.books_sold || [];

                    renderSummaryKPIs();
                    renderOrders();
                    renderBooksSold();
                } else {
                    throw new Error(data.error || 'Failed to load data');
                }
            } catch (e) {
                if (e.name !== 'AbortError') {
                    console.error("Order fetch error:", e);
                    tbodyOrders.innerHTML = '<tr><td colspan="8" style="text-align:center; padding: 2rem; color: #ef4444;"><i class="fa-solid fa-triangle-exclamation"></i> Failed to load orders.</td></tr>';
                    if (tbodyBooks) tbodyBooks.innerHTML = '<tr><td colspan="6" style="text-align:center; padding: 2rem; color: #ef4444;"><i class="fa-solid fa-triangle-exclamation"></i> Failed to load book sales.</td></tr>';
                }
            }
        }

        function renderSummaryKPIs() {
            const totalSales = parseFloat(currentSummary.total_sales || 0);
            const totalQty = parseInt(currentSummary.total_items_sold || 0);
            const totalOrders = parseInt(currentSummary.total_orders || 0);
            const paidOrders = parseInt(currentSummary.paid_orders || 0);
            const totalDiscount = parseFloat(currentSummary.total_discount || 0);

            document.getElementById('kpiTotalSales').innerText = 'BDT ' + totalSales.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            document.getElementById('kpiTotalQty').innerText = totalQty.toLocaleString() + ' Units';
            document.getElementById('kpiTotalOrders').innerText = `${paidOrders} Paid / ${totalOrders} Total`;
            document.getElementById('kpiTotalDiscount').innerText = 'BDT ' + totalDiscount.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });

            // Yield (মুনাফা) = ছাড়ের পর বিক্রয়মূল্য − ক্রয়মূল্য
            const totalYield = parseFloat(currentSummary.total_yield || 0);
            const totalCost = parseFloat(currentSummary.total_cost || 0);
            const yieldEl = document.getElementById('kpiTotalYield');
            yieldEl.innerText = (totalYield < 0 ? '-BDT ' : 'BDT ') + Math.abs(totalYield).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            yieldEl.style.color = totalYield < 0 ? '#e11d48' : '#10b981';
            document.getElementById('kpiYieldSubtitle').innerText = 'Cost: BDT ' + totalCost.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });

            const tabOrdersBadge = document.getElementById('tabOrdersBadge');
            const tabBooksBadge = document.getElementById('tabBooksBadge');
            if (tabOrdersBadge) tabOrdersBadge.innerText = currentOrders.length;
            if (tabBooksBadge) tabBooksBadge.innerText = currentBooksSold.length;

            updateActiveDateLabel();
        }

        function renderBooksSold() {
            const tbody = document.getElementById('bookSalesTableBody');
            if (!tbody) return;

            const query = (document.getElementById('bookSearchInput')?.value || '').toLowerCase().trim();
            filteredBooksSold = currentBooksSold.filter(b => {
                if (!query) return true;
                return (b.title || '').toLowerCase().includes(query) ||
                       (b.author || '').toLowerCase().includes(query) ||
                       (b.isbn || '').toLowerCase().includes(query);
            });

            if (filteredBooksSold.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" style="text-align:center; padding: 4rem; color: var(--text-muted);"><i class="fa-solid fa-book-open fa-3x" style="opacity: 0.3; margin-bottom: 1rem; display: block;"></i> No sold items found for this period.</td></tr>';
                return;
            }

            const totalPeriodSales = parseFloat(currentSummary.total_sales || 0);

            tbody.innerHTML = filteredBooksSold.map((b, idx) => {
                const isBook = (b.item_type || 'Book').toLowerCase() === 'book';
                const typeBadge = isBook 
                    ? '<span class="badge-item-type type-book"><i class="fa-solid fa-book" style="margin-right:3px;"></i> Book</span>' 
                    : '<span class="badge-item-type type-inventory"><i class="fa-solid fa-box" style="margin-right:3px;"></i> Item</span>';

                const rev = parseFloat(b.total_revenue || 0);
                const percent = (totalPeriodSales > 0 && rev > 0) ? Math.min(100, (rev / totalPeriodSales) * 100).toFixed(1) : 0;

                return `
                    <tr>
                        <td style="color: var(--text-muted); font-weight: 700; font-size: 0.85rem;">${idx + 1}</td>
                        <td>
                            <div style="font-weight: 800; color: var(--text-main); font-size: 0.95rem;">${escapeHtml(b.title)}</div>
                            <div style="display: flex; align-items: center; gap: 8px; margin-top: 4px; flex-wrap: wrap;">
                                ${typeBadge}
                                ${b.author ? `<span style="font-size: 0.78rem; color: var(--text-muted); font-weight: 600;">by ${escapeHtml(b.author)}</span>` : ''}
                                ${b.isbn ? `<span style="font-size: 0.75rem; color: #94a3b8; font-family: monospace;">SKU/ISBN: ${escapeHtml(b.isbn)}</span>` : ''}
                            </div>
                        </td>
                        <td style="text-align: center;">
                            <span class="sold-qty-badge">
                                <i class="fa-solid fa-layer-group" style="margin-right: 5px; font-size: 0.75rem;"></i>
                                ${b.total_qty} sold
                            </span>
                        </td>
                        <td style="text-align: right; font-weight: 600; color: var(--text-muted);">
                            BDT ${parseFloat(b.avg_price || 0).toFixed(2)}
                        </td>
                        <td style="text-align: right;">
                            <div style="font-weight: 900; color: var(--primary); font-size: 1rem;">BDT ${rev.toFixed(2)}</div>
                            ${totalPeriodSales > 0 ? `<div style="font-size: 0.72rem; color: #10b981; font-weight: 700;">${percent}% of period sales</div>` : ''}
                        </td>
                        <td style="text-align: center;">
                            <span style="font-size: 0.8rem; font-weight: 600; color: var(--text-muted); background: #f8fafc; padding: 4px 8px; border-radius: 8px; border: 1px solid var(--border);">
                                ${b.order_count} order${b.order_count > 1 ? 's' : ''}
                            </span>
                        </td>
                    </tr>
                `;
            }).join('');
        }

        function filterSoldBooks() {
            renderBooksSold();
        }

        function switchTab(tab) {
            activeTab = tab;
            const btnOrders = document.getElementById('tabBtnOrders');
            const btnBooks = document.getElementById('tabBtnBooks');
            const ordersView = document.getElementById('ordersTableContainer');
            const booksView = document.getElementById('bookSalesContainer');
            const booksActions = document.getElementById('booksActions');

            if (tab === 'orders') {
                btnOrders.classList.add('active');
                btnBooks.classList.remove('active');
                ordersView.style.display = 'block';
                booksView.style.display = 'none';
                if (booksActions) booksActions.style.display = 'none';
            } else {
                btnOrders.classList.remove('active');
                btnBooks.classList.add('active');
                ordersView.style.display = 'none';
                booksView.style.display = 'block';
                if (booksActions) booksActions.style.display = 'flex';
                renderBooksSold();
            }
        }

        function renderOrders() {
            const tbody = document.getElementById('orderTableBody');
            if (currentOrders.length === 0) {
                tbody.innerHTML = '<tr><td colspan="8" style="text-align:center; padding: 4rem; color: var(--text-muted);"><i class="fa-solid fa-folder-open fa-3x" style="opacity: 0.3; margin-bottom: 1rem; display: block;"></i> No orders found matching filters.</td></tr>';
                return;
            }

            tbody.innerHTML = currentOrders.map(o => {
                const customerType = o.member_id ? 'member' : (o.guest_name ? 'guest' : 'walkin');
                const typeLabel = customerType.charAt(0).toUpperCase() + customerType.slice(1);
                const rawStatus = o.payment_status || 'Paid';
                const statusStr = rawStatus.toLowerCase();
                const statusClass = `status-${statusStr}`;

                const statusIcons = {
                    'paid': '<i class="fa-solid fa-circle-check"></i>',
                    'pending': '<i class="fa-solid fa-clock"></i>',
                    'refunded': '<i class="fa-solid fa-rotate-left"></i>',
                    'cancelled': '<i class="fa-solid fa-ban"></i>'
                };
                const icon = statusIcons[statusStr] || '';

                return `
                    <tr onclick="openOrderDrawer(${o.id})">
                        <td>
                            <div style="font-weight: 700;">${new Date(o.order_date).toLocaleDateString()}</div>
                            <div style="font-size: 0.7rem; color: var(--text-muted);">${new Date(o.order_date).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}</div>
                        </td>
                        <td>
                            <div class="invoice-id">${o.invoice_no}</div>
                            <button onclick="event.stopPropagation(); copyOrderLink('${o.invoice_no}')" style="background:none; border:none; color:var(--primary); cursor:pointer; font-size:0.75rem; padding:0; margin-top:4px; display:flex; align-items:center; gap:4px;">
                                <i class="fa-solid fa-copy"></i> Copy Link
                            </button>
                        </td>
                        <td>
                            <div class="customer-info">
                                <span class="customer-name">${o.member_name || o.guest_name || 'Walk-in Customer'}</span>
                                <span class="customer-type type-${customerType}">${typeLabel}</span>
                            </div>
                        </td>
                        <td>
                            <div style="font-weight: 700; color: var(--text-main);">${o.item_count} items</div>
                            <div style="font-size: 0.75rem; color: var(--text-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 180px;">
                                ${o.first_item || '--'}${o.item_count > 1 ? ' + others' : ''}
                            </div>
                        </td>
                        <td><span class="order-type-badge">${o.order_type || 'Sale'}</span></td>
                        <td style="font-weight: 900; color: var(--text-main);">BDT ${parseFloat(o.total_amount).toFixed(2)}</td>
                        <td><span class="status-badge ${statusClass}">${icon} ${rawStatus}</span></td>
                        <td style="font-weight: 600; font-size: 0.8rem; color: var(--text-muted);">${o.payment_method}</td>
                    </tr>
                `;
            }).join('');
        }

        async function openOrderDrawer(orderId) {
            try {
                const res = await fetch(`../../api/controllers/TerminalController.php?action=getOrderDetails&id=${orderId}`);
                const data = await res.json();

                if (data.success) {
                    activeOrder = data;
                    const order = data.order;
                    const items = data.items;

                    document.getElementById('drawerInvoiceNo').innerText = order.invoice_no;
                    document.getElementById('drawerDate').innerText = new Date(order.order_date).toLocaleString();
                    document.getElementById('drawerCustomerName').innerText = order.member_name || order.guest_name || 'Walk-in Customer';
                    document.getElementById('drawerCustomerContact').innerText = order.member_phone || order.guest_phone || 'No Contact Info';
                    document.getElementById('drawerStaffName').innerText = order.staff_name || 'Admin';

                    document.getElementById('summarySubtotal').innerText = 'BDT ' + parseFloat(order.subtotal || order.total_amount).toFixed(2);
                    document.getElementById('summaryDiscount').innerText = '-BDT ' + parseFloat(order.discount || 0).toFixed(2);
                    document.getElementById('summaryTotal').innerText = 'BDT ' + parseFloat(order.total_amount).toFixed(2);

                    const statusIcons = {
                        'paid': '<i class="fa-solid fa-circle-check"></i>',
                        'pending': '<i class="fa-solid fa-clock"></i>',
                        'refunded': '<i class="fa-solid fa-rotate-left"></i>',
                        'cancelled': '<i class="fa-solid fa-ban"></i>'
                    };
                    const icon = statusIcons[order.payment_status.toLowerCase()] || '';
                    document.getElementById('drawerStatusBadge').innerHTML = `<span class="status-badge status-${order.payment_status.toLowerCase()}" style="font-size: 1rem; padding: 10px 20px; border-radius: 12px; width: 100%; justify-content: center; gap: 10px;">${icon} ${order.payment_status}</span>`;

                    document.getElementById('drawerPaymentMethod').innerText = order.payment_method;

                    // Items
                    document.getElementById('drawerItems').innerHTML = items.map(i => `
                        <div class="order-item-card">
                            <div class="item-meta">
                                <h4>${i.book_title}</h4>
                                <p>${i.quantity} x BDT ${parseFloat(i.unit_price).toFixed(2)}</p>
                            </div>
                            <div style="font-weight: 800;">BDT ${parseFloat(i.total_price).toFixed(2)}</div>
                        </div>
                    `).join('');

                    // UI visibility for buttons
                    const status = order.payment_status.toLowerCase();
                    const isPaid = status === 'paid';
                    const isCancelled = status === 'cancelled';
                    const isRefunded = status === 'refunded';

                    document.getElementById('refundBtn').style.display = isPaid ? 'flex' : 'none';
                    document.getElementById('cancelBtn').style.display = isPaid ? 'flex' : 'none';
                    document.getElementById('deleteBtn').style.display = 'flex'; // Always allow delete for duplicates/errors

                    document.body.classList.add('drawer-active');

                    // Prepare receipt for printing (reuse your old formatting here)
                    prepareReceipt(data);
                }
            } catch (e) {
                console.error("View order error:", e);
            }
        }

        function numberToWords(number) {
            const words = {
                0: 'Zero', 1: 'One', 2: 'Two', 3: 'Three', 4: 'Four', 5: 'Five', 6: 'Six', 7: 'Seven', 8: 'Eight', 9: 'Nine',
                10: 'Ten', 11: 'Eleven', 12: 'Twelve', 13: 'Thirteen', 14: 'Fourteen', 15: 'Fifteen', 16: 'Sixteen', 17: 'Seventeen', 18: 'Eighteen', 19: 'Nineteen',
                20: 'Twenty', 30: 'Thirty', 40: 'Forty', 50: 'Fifty', 60: 'Sixty', 70: 'Seventy', 80: 'Eighty', 90: 'Ninety'
            };

            if (number in words) return words[number];

            let amountInWords = '';
            if (number >= 100) {
                amountInWords += numberToWords(Math.floor(number / 100)) + ' Hundred ';
                number %= 100;
            }

            if (number > 0) {
                if (amountInWords !== '') amountInWords += 'and ';
                if (number < 20) {
                    amountInWords += words[number];
                } else {
                    amountInWords += words[Math.floor(number / 10) * 10];
                    if (number % 10 > 0) {
                        amountInWords += '-' + words[number % 10];
                    }
                }
            }

            return amountInWords.trim();
        }

        function formatAmountInWords(amount) {
            const integerPart = Math.floor(amount);
            const decimalPart = Math.round((amount - integerPart) * 100);

            let result = numberToWords(integerPart) + ' Taka';
            if (decimalPart > 0) {
                result += ' and ' + numberToWords(decimalPart) + ' Paisa';
            }
            return result + ' Only';
        }

        function closeDrawer() {
            document.body.classList.remove('drawer-active');
        }

        function applyFilters() {
            fetchOrders();
        }

        function selectDatePreset(preset, triggerFetch = true) {
            activePreset = preset;
            document.querySelectorAll('.btn-date-preset').forEach(btn => {
                if (btn.getAttribute('data-preset') === preset) {
                    btn.classList.add('active');
                } else {
                    btn.classList.remove('active');
                }
            });

            const today = new Date();
            const formatDate = (date) => {
                const year = date.getFullYear();
                const month = String(date.getMonth() + 1).padStart(2, '0');
                const day = String(date.getDate()).padStart(2, '0');
                return `${year}-${month}-${day}`;
            };

            const startInput = document.getElementById('dateStart');
            const endInput = document.getElementById('dateEnd');

            if (preset === 'today') {
                const tStr = formatDate(today);
                startInput.value = tStr;
                endInput.value = tStr;
            } else if (preset === 'yesterday') {
                const y = new Date();
                y.setDate(today.getDate() - 1);
                const yStr = formatDate(y);
                startInput.value = yStr;
                endInput.value = yStr;
            } else if (preset === 'last7') {
                const d7 = new Date();
                d7.setDate(today.getDate() - 6);
                startInput.value = formatDate(d7);
                endInput.value = formatDate(today);
            } else if (preset === 'thisMonth') {
                const mStart = new Date(today.getFullYear(), today.getMonth(), 1);
                startInput.value = formatDate(mStart);
                endInput.value = formatDate(today);
            } else if (preset === 'all') {
                startInput.value = '';
                endInput.value = '';
            }

            updateActiveDateLabel();
            if (triggerFetch) {
                fetchOrders();
            }
        }

        function onCustomDateChange() {
            document.querySelectorAll('.btn-date-preset').forEach(b => b.classList.remove('active'));
            activePreset = 'custom';
            updateActiveDateLabel();
            fetchOrders();
        }

        function updateActiveDateLabel() {
            const s = document.getElementById('dateStart')?.value;
            const e = document.getElementById('dateEnd')?.value;
            const badgeText = document.getElementById('periodBadgeText');
            const rangeLabel = document.getElementById('activeDateRangeLabel');
            const subtitle = document.getElementById('kpiSalesSubtitle');

            const today = new Date();
            const formatDate = (date) => {
                const year = date.getFullYear();
                const month = String(date.getMonth() + 1).padStart(2, '0');
                const day = String(date.getDate()).padStart(2, '0');
                return `${year}-${month}-${day}`;
            };
            const todayStr = formatDate(today);

            let label = '';
            if (!s && !e) {
                label = 'All Time';
            } else if (s && e && s === e) {
                if (s === todayStr) {
                    label = `Today (${new Date(s + 'T00:00:00').toLocaleDateString(undefined, { day: 'numeric', month: 'short' })})`;
                } else {
                    label = `Daily: ${new Date(s + 'T00:00:00').toLocaleDateString(undefined, { day: 'numeric', month: 'short', year: 'numeric' })}`;
                }
            } else if (s && e) {
                const sFmt = new Date(s + 'T00:00:00').toLocaleDateString(undefined, { day: 'numeric', month: 'short' });
                const eFmt = new Date(e + 'T00:00:00').toLocaleDateString(undefined, { day: 'numeric', month: 'short', year: 'numeric' });
                label = `${sFmt} - ${eFmt}`;
            } else if (s) {
                label = `From ${s}`;
            } else if (e) {
                label = `Until ${e}`;
            }

            if (badgeText) badgeText.innerText = label;
            if (rangeLabel) rangeLabel.innerText = `Filtering: ${label}`;
            if (subtitle) subtitle.innerText = `Revenue (${label})`;
        }

        function setDefaultDates() {
            selectDatePreset('today', false);
        }

        function resetFilters() {
            document.getElementById('searchInput').value = '';
            document.getElementById('statusFilter').value = '';
            const bSearch = document.getElementById('bookSearchInput');
            if (bSearch) bSearch.value = '';
            selectDatePreset('today');
        }

        function printBookSalesReport() {
            const periodText = document.getElementById('periodBadgeText')?.innerText || 'Daily Sales Report';
            const totalSales = document.getElementById('kpiTotalSales')?.innerText || 'BDT 0.00';
            const totalQty = document.getElementById('kpiTotalQty')?.innerText || '0 Units';
            const totalOrders = document.getElementById('kpiTotalOrders')?.innerText || '0';

            const books = (filteredBooksSold && filteredBooksSold.length > 0) ? filteredBooksSold : currentBooksSold;

            const rowsHtml = books.map((b, i) => `
                <tr>
                    <td style="padding: 6px 0; border-bottom: 1px dashed #ccc;">
                        ${i + 1}. ${escapeHtml(b.title)}
                        ${b.author ? `<br><small style="color:#555;">by ${escapeHtml(b.author)}</small>` : ''}
                    </td>
                    <td style="padding: 6px 0; text-align: center; border-bottom: 1px dashed #ccc; font-weight: bold;">x${b.total_qty}</td>
                    <td style="padding: 6px 0; text-align: right; border-bottom: 1px dashed #ccc; font-weight: bold;">BDT ${parseFloat(b.total_revenue || 0).toFixed(2)}</td>
                </tr>
            `).join('');

            const printContainer = document.getElementById('receiptToPrint');
            printContainer.innerHTML = `
                <div class="invoice-receipt">
                    <div class="receipt-header">
                        <img src="../assets/logo.webp" alt="Logo">
                        <h2>ONTOMEEL</h2>
                        <p style="font-weight:700;">Library & Bookstore</p>
                        <p style="font-size: 11px; margin-top: 5px;"><strong>BOOK-WISE SALES REPORT</strong></p>
                        <p style="font-size: 11px;">${escapeHtml(periodText)}</p>
                    </div>
                    <div class="receipt-info" style="border-top:1px dashed #000; border-bottom:1px dashed #000;">
                        <div class="receipt-row"><span>Generated:</span> <span>${new Date().toLocaleString()}</span></div>
                        <div class="receipt-row"><span>Total Orders:</span> <span>${escapeHtml(totalOrders)}</span></div>
                        <div class="receipt-row"><span>Items Sold:</span> <span>${escapeHtml(totalQty)}</span></div>
                        <div class="receipt-row" style="font-weight: 800; font-size: 14px;"><span>Total Sales:</span> <span>${escapeHtml(totalSales)}</span></div>
                    </div>
                    <table class="receipt-items">
                        <thead>
                            <tr>
                                <th style="width: 55%;">Item / Book</th>
                                <th style="width: 20%; text-align: center;">Qty</th>
                                <th style="width: 25%; text-align: right;">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${rowsHtml || '<tr><td colspan="3" style="text-align:center; padding:10px;">No books sold in this period</td></tr>'}
                        </tbody>
                    </table>
                    <div class="receipt-totals" style="border-top: 2px solid #000;">
                        <div class="receipt-row total-bold"><span>Total Net Revenue:</span> <span>${escapeHtml(totalSales)}</span></div>
                    </div>
                    <div style="margin-top: 15px; text-align: center; opacity: 0.8; font-size: 9px;">
                        Software by VIVAGO TECHNOLOGIES
                    </div>
                </div>
            `;

            window.print();
        }

        async function orderAction(type) {
            const messages = {
                refund: "Are you sure you want to refund this order? This will revert stock.",
                cancel: "Are you sure you want to cancel this order? This will revert stock.",
                delete: "Are you sure you want to DELETE this order? This will be permanently removed from history and stock will be reverted."
            };

            if (!confirm(messages[type] || `Proceed with ${type}?`)) return;

            try {
                const res = await fetch('../../api/controllers/TerminalController.php?action=orderAction', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id: activeOrder.order.id, type: type })
                });
                const data = await res.json();
                if (data.success) {
                    alert(`Order ${type}ed successfully.`);
                    closeDrawer();
                    fetchOrders();
                } else {
                    alert('Error: ' + data.error);
                }
            } catch (e) {
                console.error(e);
            }
        }

        function printInvoice() {
            window.print();
        }

        function showToast(message) {
            const toast = document.getElementById('toast');
            toast.innerText = message;
            toast.style.display = 'block';
            setTimeout(() => {
                toast.style.display = 'none';
            }, 2500);
        }

        function copyOrderLink(invoiceNo) {
            const baseUrl = window.location.origin + window.location.pathname.substring(0, window.location.pathname.indexOf('/pos/'));
            const link = baseUrl + '/' + invoiceNo;
            const text = `Thanks for your order. Your Order Number is "${invoiceNo}" to see all details follow the link "${link}"`;

            navigator.clipboard.writeText(text).then(() => {
                showToast("Order link copied to clipboard!");
            }).catch(err => {
                console.error('Could not copy text: ', err);
                // Fallback for older browsers or non-secure contexts
                const textArea = document.createElement("textarea");
                textArea.value = text;
                document.body.appendChild(textArea);
                textArea.select();
                try {
                    document.execCommand('copy');
                    showToast("Order link copied to clipboard!");
                } catch (err) {
                    alert("Failed to copy link. Please copy it manually.");
                }
                document.body.removeChild(textArea);
            });
        }

        async function sendSMS(orderId) {
            const btn = event.currentTarget;
            const originalHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> Sending...';

            try {
                const res = await fetch(`../../api/controllers/TerminalController.php?action=resendSMS&id=${orderId}`);
                const data = await res.json();
                if (data.success) {
                    showToast("SMS sent successfully!");
                } else {
                    showToast("Failed to send SMS: " + (data.message || "Unknown error"));
                }
            } catch (e) {
                console.error(e);
                showToast("Error sending SMS.");
            } finally {
                btn.disabled = false;
                btn.innerHTML = originalHtml;
            }
        }

        function duplicateOrder() {
            if (!activeOrder || !activeOrder.items) return;

            // Format items for terminal cart
            // Terminal expects: { id, title, sell_price, item_type, _isInventory ... }
            // Our items have: { id, book_id, book_title, unit_price, quantity, item_type ... }

            const cartToLoad = [];
            activeOrder.items.forEach(item => {
                const terminalItem = {
                    id: item.book_id,
                    title: item.book_title,
                    sell_price: item.unit_price,
                    item_type: item.item_type || 'Book',
                    _isInventory: item.item_type === 'Book' ? 0 : 1
                };

                // Add multiple times based on quantity
                for (let i = 0; i < parseInt(item.quantity); i++) {
                    cartToLoad.push({ ...terminalItem });
                }
            });

            localStorage.setItem('pos_quick_reorder', JSON.stringify({
                items: cartToLoad,
                memberId: activeOrder.order.member_id,
                memberName: activeOrder.order.member_name
            }));

            window.location.href = 'terminal.php';
        }

        function prepareReceipt(data) {
            const order = data.order;
            const items = data.items;
            const container = document.getElementById('receiptToPrint');

            const customerName = order.member_name || order.guest_name || 'Cash Customer';
            const customerPhone = order.member_phone || order.guest_phone || '--';
            const memberIdField = order.member_id ? `<div class="receipt-row"><span>Member ID:</span> <span>${order.membership_id || ''}</span></div>` : '';

            const itemsHtml = items.map(i => `
                <tr>
                    <td>${i.book_title}</td>
                    <td>${i.quantity}</td>
                    <td style="text-align: right;">BDT ${parseFloat(i.total_price).toFixed(2)}</td>
                </tr>
            `).join('');

            container.innerHTML = `
                <div class="invoice-receipt">
                    <div class="receipt-header">
                        <img src="../assets/logo.webp" alt="Logo">
                        <h2>ONTOMEEL</h2>
                        <p style="font-weight:700;">Library & Bookstore</p>
                        <p>Shop no 06, Changing Closet Building, Motel Labonee, Motel Road, Cox's Bazar</p>
                        <p>Phone: 01330975787 | Email: info@ontomeel.com</p>
                    </div>
                    
                    <div class="receipt-info" style="border-top:1px dashed #000; border-bottom:1px dashed #000;">
                        <div class="receipt-row"><span>Date:</span> <span>${new Date(order.order_date).toLocaleString()}</span></div>
                        <div class="receipt-row"><span>Inv #:</span> <span>${order.invoice_no}</span></div>
                        <div class="receipt-row"><span>Sold by:</span> <span style="text-transform:capitalize;">${order.staff_name || 'Admin'}</span></div>
                    </div>
                    
                    <div class="receipt-info">
                        <div class="receipt-row"><span>Customer:</span> <span>${customerName}</span></div>
                        <div class="receipt-row"><span>Phone:</span> <span>${customerPhone}</span></div>
                        ${memberIdField}
                    </div>
                    
                    <table class="receipt-items">
                        <thead>
                            <tr>
                                <th style="width: 50%;">Item</th>
                                <th style="width: 20%;">Qty</th>
                                <th style="width: 30%; text-align: right;">Price</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${itemsHtml}
                        </tbody>
                    </table>
                    
                    <div class="receipt-totals" style="border-top: 2px solid #000;">
                        <div class="receipt-row"><span>Subtotal:</span> <span>BDT ${parseFloat(order.subtotal || order.total_amount).toFixed(2)}</span></div>
                        <div class="receipt-row"><span>Discount:</span> <span>BDT ${parseFloat(order.discount || 0).toFixed(2)}</span></div>
                        <div class="receipt-row total-bold"><span>Total:</span> <span>BDT ${parseFloat(order.total_amount).toFixed(2)}</span></div>
                    </div>

                    <div class="in-words">
                        <strong>Amount in Words:</strong><br>
                        ${formatAmountInWords(parseFloat(order.total_amount))}
                    </div>

                    <div style="margin-top:15px; border-top:1px dotted #000; padding-top:10px;">
                        <div style="font-weight: 800; text-transform: uppercase; font-size: 10px; margin-bottom: 5px;">Payment Details</div>
                        <div class="receipt-row"><span>Method:</span> <span>${order.payment_method}</span></div>
                    </div>
                    
                    <div class="barcode-container">
                        <svg id="receipt-barcode-history"></svg>
                    </div>

                    <div style="margin-top: 15px; text-align: center; opacity: 0.8;">
                        <p style="margin: 0; font-size: 11px; font-weight: 800;">Thank You for Shopping!</p>
                        <p style="margin: 0; font-size: 9px;">Software by VIVAGO TECHNOLOGIES</p>
                    </div>
                </div>
            `;

            // Draw Barcode after content is injected
            setTimeout(() => {
                JsBarcode("#receipt-barcode-history", order.invoice_no, {
                    format: "CODE128",
                    width: 1.2,
                    height: 35,
                    displayValue: false,
                    margin: 0
                });
            }, 100);
        }

        function initOrders() {
            setDefaultDates();
            fetchOrders();

            let searchTimer = null;
            document.getElementById('searchInput')?.addEventListener('input', () => {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(fetchOrders, 250);
            });
            document.getElementById('statusFilter')?.addEventListener('change', fetchOrders);
            document.getElementById('dateStart')?.addEventListener('change', onCustomDateChange);
            document.getElementById('dateEnd')?.addEventListener('change', onCustomDateChange);
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initOrders);
        } else {
            initOrders();
        }
    </script>
</body>

</html>