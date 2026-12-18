<?php require_once '../../api/shared/auth_check.php'; checkAuth(true); renderUserUI(true); ?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POS Terminal | Ontomeel Library</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <link rel="stylesheet" href="../assets/pos-styles.css?v=2.1">
    <link rel="stylesheet" href="../assets/vendor/sweetalert2/sweetalert2.min.css">
    <link rel="stylesheet" href="../assets/pos-category-dropdown.css?v=1.1">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"></noscript>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="../assets/vendor/sweetalert2/sweetalert2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.0/dist/JsBarcode.all.min.js" defer></script>
    
    <style>
        /* Modern Glassmorphism & Refined UI */
        :root {
            --glass-bg: rgba(255, 255, 255, 0.7);
            --glass-border: rgba(255, 255, 255, 0.3);
            --glass-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.07);
        }

        .terminal-layout {
            display: grid;
            grid-template-columns: 1fr 350px;
            gap: 1rem;
            height: calc(100vh - 100px);
            margin-top: 0;
        }

        /* Left side: Books Explorer */
        .explorer-pane {
            background: var(--glass-bg);
            backdrop-filter: blur(8px);
            border-radius: 16px;
            border: 1px solid var(--border-light);
            display: flex;
            flex-direction: column;
            overflow: hidden;
            box-shadow: var(--glass-shadow);
        }

        .pane-header {
            padding: 1rem 1.25rem;
            border-bottom: 1px solid var(--border-light);
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: rgba(255, 255, 255, 0.5);
        }

        .browse-grid {
            flex-grow: 1;
            padding: 1rem;
            overflow-y: auto;
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 1rem;
            align-content: start;
        }

        .book-pill {
            background: white;
            border: 1px solid var(--border-light);
            border-radius: 14px;
            padding: 1rem;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            cursor: pointer;
            display: flex;
            flex-direction: column;
            gap: 12px;
            position: relative;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        }

        .book-pill:hover {
            border-color: var(--primary-blue);
            box-shadow: 0 20px 25px -5px rgba(37, 99, 235, 0.1);
            transform: translateY(-5px);
        }

        .book-thumbnail {
            width: 100%;
            aspect-ratio: 3/4;
            border-radius: 12px;
            background: #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            box-shadow: inset 0 0 10px rgba(0, 0, 0, 0.02);
            position: relative;
        }

        .book-thumbnail img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.6s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .book-pill:hover .book-thumbnail img {
            transform: scale(1.08);
        }

        .stock-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(4px);
            padding: 4px 10px;
            border-radius: 8px;
            font-size: 0.65rem;
            font-weight: 800;
            color: #1e293b;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            border: 1px solid var(--border-light);
            z-index: 2;
        }

        .book-info-compact {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .book-name {
            font-size: 0.95rem;
            font-weight: 700;
            color: var(--text-header);
            line-height: 1.3;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .book-meta {
            font-size: 0.75rem;
            color: var(--text-muted);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .book-isbn {
            font-size: 0.7rem;
            color: var(--primary-blue);
            font-weight: 600;
            opacity: 0.7;
        }

        .book-price-tag {
            font-size: 1.05rem;
            font-weight: 800;
            color: var(--primary-blue);
            margin-top: 4px;
        }

        /* Right side: Compact Modern Cart */
        .cart-pane {
            display: flex;
            flex-direction: column;
            gap: 0.85rem;
            min-height: 0;
        }

        .member-card {
            background: var(--glass-bg);
            backdrop-filter: blur(8px);
            border: 1px solid var(--border-light);
            border-radius: 14px;
            padding: 0.85rem;
            box-shadow: var(--glass-shadow);
            position: relative;
            z-index: 10;
        }

        .pos-cart {
            background: white;
            border: 1px solid var(--border-light);
            border-radius: 14px;
            flex-grow: 1;
            min-height: 0;
            display: flex;
            flex-direction: column;
            box-shadow: var(--shadow-lg);
            overflow: hidden;
        }

        .cart-header {
            padding: 0.75rem 1rem;
            border-bottom: 1px solid var(--border-light);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .cart-list {
            flex-grow: 1;
            padding: 0.75rem 1rem;
            overflow-y: auto;
        }

        .cart-row {
            display: flex;
            gap: 10px;
            padding: 8px;
            border-radius: 10px;
            border-bottom: 1px solid #f1f5f9;
            transition: background 0.2s;
        }

        .cart-row:hover {
            background: #f8fafc;
        }

        .cart-img {
            width: 38px;
            height: 52px;
            border-radius: 6px;
            background: var(--primary-blue-soft);
            object-fit: cover;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .cart-details {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .cart-total-sect {
            background: #fcfdfe;
            padding: 0.85rem 1rem 1rem;
            border-top: 1px solid var(--border-light);
        }

        .action-btns {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-top: 0.75rem;
        }

        .btn-action {
            height: 40px;
            border-radius: 10px;
            border: none;
            font-weight: 700;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            font-size: 0.85rem;
            transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }

        .btn-sell {
            background: var(--primary-blue);
            color: white;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2);
        }

        .btn-issue {
            background: #0f172a;
            color: white;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.2);
        }

        .btn-action:hover {
            transform: scale(1.02);
            opacity: 0.95;
        }

        .btn-action:active {
            transform: scale(0.98);
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: transparent;
        }

        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }

        /* Sticky Modern Header */
        header {
            position: sticky;
            top: 0;
            background: rgba(248, 250, 252, 0.82);
            backdrop-filter: blur(14px);
            z-index: 50;
            padding: 0.65rem 0;
            margin-bottom: 0.75rem !important;
            border-bottom: 1px solid rgba(226, 232, 240, 0.6);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1.25rem;
        }

        .header-center-search {
            flex-grow: 1;
            display: flex;
            justify-content: center;
            max-width: 600px;
        }

        .main-search-box {
            background: white;
            border: 1.5px solid var(--border-light);
            border-radius: 12px;
            padding: 0 1.15rem;
            height: 44px;
            width: 100%;
            display: flex;
            align-items: center;
            box-shadow: 0 2px 4px -1px rgba(0, 0, 0, 0.04);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }

        .main-search-box:focus-within {
            border-color: var(--primary-blue);
            box-shadow: 0 10px 20px -5px rgba(37, 99, 235, 0.12);
            transform: translateY(-1px);
        }

        .main-search-box i {
            color: var(--primary-blue);
            font-size: 1rem;
            margin-right: 10px;
        }

        .main-search-box input {
            background: transparent;
            border: none;
            color: var(--text-header);
            width: 100%;
            font-size: 0.92rem;
            font-weight: 600;
        }

        .main-search-box input:focus {
            outline: none;
        }

        .main-search-box input::placeholder {
            color: var(--text-muted);
            font-weight: 500;
            opacity: 0.7;
        }

        /* Member Search Dropdown */
        .search-results-dropdown {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white !important;
            border-radius: 12px;
            border: 1px solid var(--border-light);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.15);
            margin-top: 8px;
            z-index: 1000;
            max-height: 350px;
            overflow-y: auto;
            display: none;
        }

        .result-item {
            padding: 12px 16px;
            cursor: pointer;
            transition: background 0.2s;
            border-bottom: 1px solid #f1f5f9;
            display: flex;
            flex-direction: column;
            gap: 2px;
        }

        .result-item:last-child {
            border-bottom: none;
        }

        .result-item:hover {
            background: var(--primary-blue-soft);
        }

        .result-name {
            font-weight: 700;
            color: var(--text-header);
            font-size: 0.9rem;
        }

        .result-id {
            font-size: 0.75rem;
            color: var(--text-muted);
        }

        /* Checkout Workflow Enhancements */
        .customer-tabs {
            display: flex;
            background: #f1f5f9;
            padding: 3px;
            border-radius: 10px;
            margin-bottom: 0.75rem;
        }

        .cust-tab {
            flex: 1;
            padding: 6px 8px;
            text-align: center;
            font-size: 0.78rem;
            font-weight: 700;
            border-radius: 7px;
            cursor: pointer;
            transition: all 0.2s;
            color: var(--text-muted);
        }

        .cust-tab.active {
            background: white;
            color: var(--primary-blue);
            box-shadow: 0 2px 4px -1px rgba(0, 0, 0, 0.05);
        }

        .guest-inputs {
            display: none;
            flex-direction: column;
            gap: 8px;
        }

        .selected-member-display {
            display: none;
            margin-top: 8px;
            padding: 10px;
            background: #f0f7ff;
            border-radius: 12px;
            border: 1px solid #dbeafe;
            justify-content: space-between;
            align-items: center;
            animation: fadeIn 0.3s ease;
        }

        .member-detail-badge {
            background: #dbeafe;
            color: #1e40af;
            padding: 2px 8px;
            border-radius: 6px;
            font-size: 0.68rem;
            font-weight: 700;
            text-transform: uppercase;
        }

        .btn-quick-add {
            background: #eff6ff;
            color: var(--primary-blue);
            border: 1px solid #bfdbfe;
            padding: 4px 10px;
            border-radius: 8px;
            font-size: 0.7rem;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.2s;
        }

        .btn-quick-add:hover {
            background: #dbeafe;
            transform: translateY(-1px);
        }

        /* Terminal Specific Action Buttons */
        .terminal-actions-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 6px;
            margin-bottom: 0.65rem;
        }

        .terminal-btn {
            background: white;
            border: 1px solid var(--border-light);
            border-radius: 10px;
            padding: 6px 4px;
            font-size: 0.68rem;
            font-weight: 700;
            color: #64748b;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 3px;
            position: relative;
        }

        .terminal-btn i {
            font-size: 0.85rem;
            color: #94a3b8;
        }

        .terminal-btn:hover {
            border-color: var(--primary-blue);
            color: var(--primary-blue);
            background: #f0f7ff;
            transform: translateY(-2px);
        }

        .terminal-btn:hover i {
            color: var(--primary-blue);
        }

        .terminal-btn.danger:hover {
            border-color: #ef4444;
            color: #ef4444;
            background: #fef2f2;
        }

        .terminal-btn.danger:hover i {
            color: #ef4444;
        }

        .parked-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: var(--primary-blue);
            color: white;
            font-size: 0.65rem;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            box-shadow: 0 4px 6px -1px rgba(37, 99, 235, 0.4);
            border: 2px solid white;
        }

        .search-container-pos {
            position: relative;
            background: white;
            border: 1px solid var(--border-light);
            border-radius: 14px;
            padding: 2px;
            transition: all 0.3s;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.02);
            z-index: 101;
        }

        .search-container-pos:focus-within {
            border-color: var(--primary-blue);
            box-shadow: 0 8px 20px -5px rgba(37, 99, 235, 0.1);
        }

        .checkout-input {
            width: 100%;
            padding: 10px 15px;
            border: 1px solid var(--border-light);
            border-radius: 10px;
            font-size: 0.9rem;
            font-weight: 500;
            outline: none;
            transition: border-color 0.2s;
        }

        .checkout-input:focus {
            border-color: var(--primary-blue);
        }

        /* Hide Spin Buttons */
        input::-webkit-outer-spin-button,
        input::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }

        input[type=number] {
            -moz-appearance: textfield;
        }

        /* Modal Overlay */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(15, 23, 42, 0.4);
            backdrop-filter: blur(4px);
            z-index: 1000;
            display: none;
            align-items: center;
            justify-content: center;
        }

        .checkout-modal {
            background: white;
            width: 500px;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            animation: modalPop 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
        }
        @keyframes modalPop {
            from {
                transform: scale(0.9);
                opacity: 0;
            }

            to {
                transform: scale(1);
                opacity: 1;
            }
        }

        .pay-method-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin: 1.5rem 0;
        }

        .pay-btn {
            padding: 15px;
            border: 2px solid #f1f5f9;
            border-radius: 14px;
            cursor: pointer;
            transition: all 0.2s;
            text-align: center;
            font-weight: 700;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .pay-btn.selected {
            border-color: var(--primary-blue);
            background: var(--primary-blue-soft);
            color: var(--primary-blue);
        }

        /* Skeleton Loading Effect */
        .skeleton {
            background: linear-gradient(90deg, #f0f2f5 25%, #e6e8eb 50%, #f0f2f5 75%);
            background-size: 200% 100%;
            animation: skeleton-loading 1.5s infinite linear;
            border-radius: 12px;
        }

        @keyframes skeleton-loading {
            0% {
                background-position: 200% 0;
            }

            100% {
                background-position: -200% 0;
            }
        }

        .skeleton-thumb {
            width: 100%;
            aspect-ratio: 3/4;
            margin-bottom: 12px;
        }

        .skeleton-text {
            height: 16px;
            width: 85%;
            margin-bottom: 8px;
        }

        .skeleton-text.short {
            width: 45%;
        }

        /* Fade-in Animation */
        .fade-in {
            animation: fadeIn 0.4s cubic-bezier(0.4, 0, 0.2, 1) forwards;
            opacity: 0;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Borrow Modal Specifics */
        .borrow-modal {
            background: white;
            width: 450px;
            border-radius: 16px;
            padding: 2rem;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            animation: modalPop 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
        }

        /* Modern Toast System */
        #toastContainer {
            position: fixed;
            bottom: 30px;
            right: 30px;
            z-index: 2000;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .toast {
            background: rgba(15, 23, 42, 0.9);
            backdrop-filter: blur(10px);
            color: white;
            padding: 16px 24px;
            border-radius: 16px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 0.9rem;
            font-weight: 600;
            min-width: 300px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            animation: toastSlideIn 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            transition: all 0.3s ease;
        }

        .toast.success {
            border-left: 4px solid var(--accent-mint);
        }

        .toast.error {
            border-left: 4px solid #ef4444;
        }

        .toast.info {
            border-left: 4px solid var(--primary-blue);
        }

        .toast i {
            font-size: 1.2rem;
        }

        .toast.success i {
            color: var(--accent-mint);
        }

        .toast.error i {
            color: #ef4444;
        }

        .toast.info i {
            color: var(--primary-blue);
        }

        @keyframes toastSlideIn {
            from {
                transform: translateX(100%) scale(0.8);
                opacity: 0;
            }

            to {
                transform: translateX(0) scale(1);
                opacity: 1;
            }
        }

        .toast.fade-out {
            transform: scale(0.9);
            opacity: 0;
            pointer-events: none;
        }

        /* Invoice Print Styles (80mm) */
        @media print {
            body * {
                visibility: hidden;
            }

            #invoicePrintContainer,
            #invoicePrintContainer * {
                visibility: visible;
            }

            #invoicePrintContainer {
                display: block !important;
                position: absolute;
                left: 0;
                top: 0;
                width: 80mm !important;
                height: auto !important;
                margin: 0 !important;
                padding: 0 !important;
                background: white;
            }

            @page {
                size: 80mm auto;
                margin: 0mm;
            }

            html, body {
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


            .invoice-receipt {
                width: 100%;
                margin: 0;
                padding: 15px;
            }

            #invoiceModal,
            .modal-overlay,
            header,
            .layout-main {
                display: none !important;
            }
        }
        /* Receipt Styles (optimized for flexible / 80mm thermal printing) */
        .invoice-receipt, .invoice-receipt * {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            font-weight: 800 !important;
        }

        .invoice-receipt {
            width: 100%;
            max-width: 80mm; /* Standard 80mm printer width */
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
    </style>
</head>

<body>

    <script src="../assets/sidebar.js?v=2.3"></script>

    <div class="main-wrapper">
        <header>
            <div class="page-title" style="min-width: 250px;">
                <h1>Sales <span style="color: var(--primary-blue);">Terminal</span></h1>
                <p>Quick issue & billing portal</p>
            </div>

            <div class="header-center-search">
                <div class="main-search-box">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" id="bookSearch" placeholder="Search title, author, category, or barcode..."
                        onkeyup="filterBooks()">
                </div>
            </div>

            <div class="header-tools" style="display: flex; justify-content: flex-end; align-items: center; gap: 1.5rem;">
                <!-- Profile Link as Initials Box -->
                <a href="profile.php" class="header-profile-link" style="text-decoration: none;">
                    <div style="width: 42px; height: 42px; background: #eff6ff; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-weight: 700; color: #2563eb; font-size: 0.9rem; border: 1px solid #dbeafe; transition: all 0.2s;" class="user-initials-display">
                        AD
                    </div>
                </a>
            </div>
            <style>
                .header-profile-link:hover div {
                    background: #dbeafe;
                    transform: scale(1.05);
                    box-shadow: 0 4px 12px rgba(37, 99, 235, 0.1);
                }

                .category-badge-pill {
                    background: rgba(37, 99, 235, 0.08);
                    color: var(--primary-blue);
                    font-size: 0.65rem;
                    font-weight: 800;
                    padding: 2px 8px;
                    border-radius: 6px;
                    text-transform: uppercase;
                    letter-spacing: 0.3px;
                    white-space: nowrap;
                }

            </style>
        </header>

        <div class="terminal-layout">
            <!-- Explorer -->
            <div class="explorer-pane">
                <div class="pane-header">
                    <div style="font-weight: 700; color: var(--text-header);">Catalog</div>
                    <div id="bookCount" style="font-size: 0.8rem; color: var(--text-muted);">Loading...</div>
                </div>
                <!-- Category toolbar: organized dropdown with search + recent searches -->
                <div class="category-toolbar">
                    <div class="cat-toolbar-left">
                        <div class="cat-dd" id="catDd">
                            <button class="cat-trigger" id="catTrigger" type="button" aria-haspopup="listbox" aria-expanded="false" aria-controls="catPanel" title="Browse categories">
                                <span class="cat-trigger-left">
                                    <span class="cat-trigger-icon" id="catTriggerIcon"><i class="fa-solid fa-layer-group"></i></span>
                                    <span class="cat-trigger-label" id="catTriggerLabel">All Categories</span>
                                </span>
                                <i class="fa-solid fa-chevron-down cat-trigger-chev" aria-hidden="true"></i>
                            </button>

                            <div class="cat-panel" id="catPanel" hidden>
                                <div class="cat-search">
                                    <div class="cat-search-box">
                                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                                        <input type="text" id="catSearchInput" role="combobox" aria-label="Search categories" aria-autocomplete="list" aria-expanded="false" aria-controls="catListbox" placeholder="Search categories..." autocomplete="off" spellcheck="false">
                                        <button class="cat-search-clear" id="catSearchClear" type="button" aria-label="Clear category search" title="Clear search" hidden><i class="fa-solid fa-xmark"></i></button>
                                    </div>
                                </div>
                                <div class="cat-panel-results" id="catListbox" role="listbox" aria-label="Categories">
                                    <div class="cat-all-wrap" id="catAllWrap"></div>
                                    <div class="cat-panel-body" id="catListBody"></div>
                                </div>
                            </div>
                        </div>

                        <button class="cat-reset" id="catReset" type="button" title="Clear category filter" hidden>
                            <i class="fa-solid fa-xmark"></i>
                            <span>Clear</span>
                        </button>
                    </div>

                    <span class="cat-toolbar-hint" id="catHint">
                        <i class="fa-solid fa-layer-group"></i>
                        <span><strong id="catCountLabel">0</strong> categories in <strong id="catGroupLabel">0</strong> groups</span>
                    </span>
                </div>

                <div class="browse-grid" id="browseGrid">
                    <!-- Dynamic Content -->
                </div>
            </div>

            <!-- Cart -->
            <div class="cart-pane">
                <div class="member-card">
                    <div class="customer-tabs">
                        <div class="cust-tab active" onclick="switchCustomerTab('member')">Registered Member</div>
                        <div class="cust-tab" onclick="switchCustomerTab('guest')">Walk-in Guest</div>
                    </div>

                    <div id="memberSection">
                        <div
                            style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                            <div
                                style="font-size: 0.65rem; font-weight: 800; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px;">
                                Session Control</div>
                            <button class="btn-quick-add" onclick="openMemberModal()">
                                <i class="fa-solid fa-user-plus"></i> QUICK ADD
                            </button>
                        </div>

                        <div class="terminal-actions-grid">
                            <button class="terminal-btn" id="btnHoldCart" onclick="holdCart()">
                                <i class="fa-solid fa-pause"></i>
                                HOLD
                            </button>
                            <div id="parkedContainer" style="position: relative; width: 100%;">
                                <button class="terminal-btn" onclick="toggleParked()" style="width: 100%;">
                                    <i class="fa-solid fa-box-archive"></i>
                                    PARKED
                                    <span id="parkedCountBadge" class="parked-badge" style="display: none;">0</span>
                                </button>
                                <div id="parkedList"
                                    style="display:none; position:absolute; top:105%; right:0; background:white; width:280px; border-radius:16px; box-shadow:var(--shadow-xl); z-index:100; border:1px solid #e2e8f0; max-height:350px; overflow-y:auto;">
                                    <!-- Parked items -->
                                </div>
                            </div>
                            <button class="terminal-btn danger" onclick="clearCart()">
                                <i class="fa-solid fa-trash-can"></i>
                                CLEAR
                            </button>
                        </div>

                        <div class="search-container-pos">
                            <div class="search-box" style="width: 100%; border: none; box-shadow: none;">
                                <i class="fa-solid fa-magnifying-glass"
                                    style="color: var(--primary-blue); font-size: 0.9rem;"></i>
                                <input type="text" id="memberSearch" placeholder="Scan ID or search name..."
                                    style="font-size: 0.85rem;" onkeyup="searchMembers()" autocomplete="off">
                            </div>
                            <div id="memberSearchResults" class="search-results-dropdown"
                                style="border-radius: 0 0 14px 14px; margin-top: 0; border-top: none;"></div>
                        </div>

                        <div id="selectedMember" class="selected-member-display">
                            <div style="flex: 1;">
                                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 4px;">
                                    <span id="selMemberName"
                                        style="font-weight: 700; color: var(--primary-blue); font-size: 0.95rem;"></span>
                                    <span id="selMemberPlan" class="member-detail-badge"></span>
                                </div>
                                <div id="selMemberId"
                                    style="font-size: 0.75rem; color: var(--text-muted); font-family: monospace;"></div>
                                <div
                                    style="margin-top: 8px; display: flex; gap: 15px; border-top: 1px dashed #bfdbfe; padding-top: 8px;">
                                    <div>
                                        <div style="font-size: 0.6rem; color: #64748b; text-transform: uppercase;">
                                            Balance</div>
                                        <div id="selMemberBal"
                                            style="font-weight: 700; color: #16a34a; font-size: 0.85rem;"></div>
                                    </div>
                                    <div>
                                        <div style="font-size: 0.6rem; color: #64748b; text-transform: uppercase;">
                                            Expiry</div>
                                        <div id="selMemberExpiry"
                                            style="font-weight: 600; color: #e11d48; font-size: 0.85rem;"></div>
                                    </div>
                                </div>
                            </div>
                            <button onclick="clearMember()"
                                style="background: none; border: none; color: #ef4444; cursor: pointer; padding: 10px;"><i
                                    class="fa-solid fa-circle-xmark fa-lg"></i></button>
                        </div>
                    </div>

                    <div id="guestSection" class="guest-inputs">
                        <input type="text" id="guestName" class="checkout-input" placeholder="Guest Name">
                        <input type="text" id="guestPhone" class="checkout-input" placeholder="Phone Number">
                        <input type="email" id="guestEmail" class="checkout-input"
                            placeholder="Email Address (Optional)">
                    </div>
                </div>

                <div class="pos-cart">
                    <div class="cart-header">
                        <span style="font-weight: 800; color: var(--text-header); font-size: 0.95rem;">Order
                            Details</span>
                        <div id="cartStatus"
                            style="font-size: 0.75rem; color: var(--accent-mint); font-weight: 700; display: none;"><i
                                class="fa-solid fa-check-circle"></i> Item Added</div>
                    </div>
                    <div class="cart-list" id="cartList">
                        <div style="text-align: center; color: var(--text-muted); margin-top: 2rem; padding: 1rem;">
                            <div style="position: relative; display: inline-block;">
                                <i class="fa-solid fa-basket-shopping"
                                    style="font-size: 2.25rem; opacity: 0.06; display: block; margin-bottom: 0.75rem;"></i>
                                <i class="fa-solid fa-plus"
                                    style="position: absolute; bottom: 8px; right: -4px; font-size: 0.95rem; opacity: 0.25; color: var(--primary-blue);"></i>
                            </div>
                            <div style="font-weight: 700; font-size: 0.85rem; opacity: 0.5;">Your cart is empty</div>
                            <div style="font-size: 0.72rem; opacity: 0.45; margin-top: 3px;">Search and add books to
                                start</div>
                        </div>
                    </div>
                    <div class="cart-total-sect">
                        <div
                            style="display: flex; justify-content: space-between; margin-bottom: 0.35rem; font-size: 0.8rem;">
                            <span style="color: var(--text-muted);">Selected Items</span>
                            <span id="cartCount" style="font-weight: 700;">0</span>
                        </div>
                        <div
                            style="display: flex; justify-content: space-between; margin-bottom: 0.35rem; font-size: 0.8rem;">
                            <span style="color: var(--text-muted);">Subtotal</span>
                            <span id="cartSubtotal" style="font-weight: 700;">BDT 0.00</span>
                        </div>
                        <div
                            style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem; font-size: 0.8rem;">
                            <span style="color: var(--text-muted);">Discount</span>
                            <div style="display: flex; align-items: center; gap: 6px;">
                                <div style="position: relative; display: flex; align-items: center;">
                                    <input type="number" id="cartDiscountPercent" class="checkout-input"
                                        style="width: 50px; padding: 3px 18px 3px 6px; text-align: right; height: 26px; margin: 0; font-size: 0.78rem; border-radius: 6px;"
                                        placeholder="0" min="0" max="100" step="any" onkeyup="applyDiscount('percent')" onchange="applyDiscount('percent')">
                                    <span style="position: absolute; right: 6px; font-size: 0.7rem; color: #94a3b8;">%</span>
                                </div>
                                <div style="position: relative; display: flex; align-items: center;">
                                    <input type="number" id="cartDiscount" class="checkout-input"
                                        style="width: 78px; padding: 3px 6px 3px 28px; text-align: right; height: 26px; margin: 0; font-size: 0.78rem; border-radius: 6px;"
                                        placeholder="0" min="0" step="any" onkeyup="applyDiscount('amount')" onchange="applyDiscount('amount')">
                                    <span style="position: absolute; left: 6px; font-size: 0.65rem; color: #94a3b8; font-weight: 600;">BDT</span>
                                </div>
                            </div>
                        </div>

                        <div
                            style="display: flex; justify-content: space-between; font-size: 1.05rem; font-weight: 800; color: var(--text-header); margin-top: 6px; padding-top: 6px; border-top: 1px dashed var(--border-light);">
                            <span>Total</span>
                            <span id="cartTotal">BDT 0.00</span>
                        </div>

                        <div class="action-btns">
                            <button class="btn-action btn-issue" onclick="finalize('issue')"><i
                                    class="fa-solid fa-hand-holding"></i> ISSUE</button>
                            <button class="btn-action btn-sell" onclick="finalize('sell')"><i
                                    class="fa-solid fa-receipt"></i> SELL</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Borrow Modal -->
    <div class="modal-overlay" id="borrowModal">
        <div class="borrow-modal">
            <h2 style="font-weight: 800; margin-bottom: 0.5rem;">Issue Books</h2>
            <p style="color: var(--text-muted); margin-bottom: 2rem;">Borrowing <span id="borrowCountText"
                    style="color: var(--primary-blue); font-weight: 800;">0</span> books for member.</p>

            <div style="margin-bottom: 1.5rem;">
                <label
                    style="font-size: 0.85rem; font-weight: 700; color: var(--text-header); display: block; margin-bottom: 8px;">Expected
                    Return Date</label>
                <input type="date" id="dueDate" class="checkout-input" value="">
            </div>

            <div
                style="background: #fffbeb; border: 1px solid #fef3c7; padding: 12px; border-radius: 12px; margin-bottom: 1.5rem; display: flex; gap: 10px; align-items: flex-start;">
                <i class="fa-solid fa-circle-info" style="color: #d97706; margin-top: 3px;"></i>
                <div style="font-size: 0.8rem; color: #92400e; line-height: 1.4;">Members must return books within the
                    due date to avoid fines. Stock will be decreased automatically.</div>
            </div>

            <button class="btn-action btn-issue" style="width: 100%; margin-top: 1rem;" onclick="processBorrow()">
                <i class="fa-solid fa-book-bookmark"></i> CONFIRM BORROWING
            </button>
            <button class="btn-action"
                style="width: 100%; margin-top: 0.75rem; background: #f1f5f9; color: var(--text-body);"
                onclick="closeBorrowModal()">
                CANCEL
            </button>
        </div>
    </div>

    <!-- Checkout Modal -->
    <div class="modal-overlay" id="checkoutModal">
        <div class="checkout-modal" style="width: 500px;">
            <h2 style="font-weight: 800; margin-bottom: 0.5rem;">Reconcile Payment</h2>
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; background: #f8fafc; padding: 15px; border-radius: 16px;">
                <div>
                    <p style="color: var(--text-muted); font-size: 0.75rem; text-transform: uppercase; font-weight: 700; margin: 0;">Total Payable</p>
                    <span id="modalTotal" style="color: var(--primary-blue); font-weight: 800; font-size: 1.15rem;">BDT 0.00</span>
                </div>
                <div style="text-align: right;">
                    <p style="color: var(--text-muted); font-size: 0.75rem; text-transform: uppercase; font-weight: 700; margin: 0;">Remaining</p>
                    <span id="paymentRemaining" style="color: #ef4444; font-weight: 800; font-size: 1.15rem;">BDT 0.00</span>
                </div>
            </div>

            <label style="font-size: 0.85rem; font-weight: 700; color: var(--text-header); display: block; margin-bottom: 12px;">Enter Amounts</label>
            <div class="payment-reconciliation-list" style="display: flex; flex-direction: column; gap: 10px;">
                <div class="pay-method-row" style="display: flex; align-items: center; gap: 12px; background: #fff; border: 1px solid #f1f5f9; padding: 8px 12px; border-radius: 14px;">
                    <div style="width: 32px; height: 32px; background: #f1f5f9; border-radius: 8px; display: flex; align-items: center; justify-content: center; color: #64748b;">
                        <i class="fa-solid fa-money-bill-wave"></i>
                    </div>
                    <span style="font-weight: 700; font-size: 0.9rem; flex: 1;">Cash</span>
                    <input type="number" step="any" class="checkout-input pay-amount-input" data-method="Cash" style="width: 120px; height: 40px; text-align: right; padding-left: 20px;" placeholder="0.00" oninput="calculateSplitPayment()">
                </div>
                <div class="pay-method-row" style="display: flex; align-items: center; gap: 12px; background: #fff; border: 1px solid #f1f5f9; padding: 8px 12px; border-radius: 14px;">
                    <div style="width: 32px; height: 32px; background: #f1f5f9; border-radius: 8px; display: flex; align-items: center; justify-content: center; color: #64748b;">
                        <i class="fa-solid fa-wallet"></i>
                    </div>
                    <span style="font-weight: 700; font-size: 0.9rem; flex: 1;">bKash</span>
                    <input type="number" step="any" class="checkout-input pay-amount-input" data-method="Bkash" style="width: 120px; height: 40px; text-align: right; padding-left: 20px;" placeholder="0.00" oninput="calculateSplitPayment()">
                </div>
                <div class="pay-method-row" style="display: flex; align-items: center; gap: 12px; background: #fff; border: 1px solid #f1f5f9; padding: 8px 12px; border-radius: 14px;">
                    <div style="width: 32px; height: 32px; background: #f1f5f9; border-radius: 8px; display: flex; align-items: center; justify-content: center; color: #64748b;">
                        <i class="fa-solid fa-mobile-screen"></i>
                    </div>
                    <span style="font-weight: 700; font-size: 0.9rem; flex: 1;">Nagad</span>
                    <input type="number" step="any" class="checkout-input pay-amount-input" data-method="Nagad" style="width: 120px; height: 40px; text-align: right; padding-left: 20px;" placeholder="0.00" oninput="calculateSplitPayment()">
                </div>
                <div class="pay-method-row" style="display: flex; align-items: center; gap: 12px; background: #fff; border: 1px solid #f1f5f9; padding: 8px 12px; border-radius: 14px;">
                    <div style="width: 32px; height: 32px; background: #f1f5f9; border-radius: 8px; display: flex; align-items: center; justify-content: center; color: #64748b;">
                        <i class="fa-solid fa-credit-card"></i>
                    </div>
                    <span style="font-weight: 700; font-size: 0.9rem; flex: 1;">Card</span>
                    <input type="number" step="any" class="checkout-input pay-amount-input" data-method="Card" style="width: 120px; height: 40px; text-align: right; padding-left: 20px;" placeholder="0.00" oninput="calculateSplitPayment()">
                </div>
                <div id="walletPayRow" class="pay-method-row" style="display: flex; align-items: center; gap: 12px; background: #fff; border: 1px solid #f1f5f9; padding: 8px 12px; border-radius: 14px;">
                    <div style="width: 32px; height: 32px; background: #f1f5f9; border-radius: 8px; display: flex; align-items: center; justify-content: center; color: #64748b;">
                        <i class="fa-solid fa-user-shield"></i>
                    </div>
                    <span style="font-weight: 700; font-size: 0.9rem; flex: 1;">Member Fund</span>
                    <input type="number" step="any" class="checkout-input pay-amount-input" data-method="Wallet" style="width: 120px; height: 40px; text-align: right; padding-left: 20px;" placeholder="0.00" oninput="calculateSplitPayment()">
                </div>
            </div>

            <div style="margin-top: 1.5rem; border-top: 1px dashed #e2e8f0; padding-top: 1rem;">
                <label style="font-size: 0.8rem; font-weight: 700; color: #64748b; display: block; margin-bottom: 8px;">
                    <i class="fa-solid fa-calendar-day"></i> Transaction Date (Backdate)
                </label>
                <input type="datetime-local" id="orderDateOverride" class="checkout-input" style="font-size: 0.85rem;">
                <p style="font-size: 0.7rem; color: #94a3b8; margin-top: 4px;">Leave empty for current time.</p>
            </div>

            <button class="btn-action btn-sell" style="width: 100%; margin-top: 1.5rem;" onclick="processOrder()"
                id="btnFinalOrder">
                <i class="fa-solid fa-shield-check"></i> CONFIRM TRANSACTION
            </button>
            <button class="btn-action"
                style="width: 100%; margin-top: 0.75rem; background: #f1f5f9; color: var(--text-body);"
                onclick="closeCheckout()">
                CANCEL
            </button>
        </div>
    </div>
    <!-- Member Modal -->
    <div class="modal-overlay" id="memberModal">
        <div class="borrow-modal" style="width: 400px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h2 style="margin: 0; font-size: 1.25rem; color: var(--primary-blue); font-weight: 800;">Register Member
                </h2>
                <button onclick="closeMemberModal()"
                    style="background: none; border: none; font-size: 1.15rem; color: #94a3b8; cursor: pointer;">&times;</button>
            </div>
            <div style="display: flex; flex-direction: column; gap: 15px;">
                <div>
                    <label
                        style="display: block; font-size: 0.75rem; font-weight: 700; color: #64748b; margin-bottom: 5px;">FULL
                        NAME *</label>
                    <input type="text" id="newMemberName" class="checkout-input" placeholder="Enter Full Name">
                </div>
                <div>
                    <label
                        style="display: block; font-size: 0.75rem; font-weight: 700; color: #64748b; margin-bottom: 5px;">PHONE
                        NUMBER *</label>
                    <input type="text" id="newMemberPhone" class="checkout-input" placeholder="e.g. 01700000000">
                </div>
                <div>
                    <label
                        style="display: block; font-size: 0.75rem; font-weight: 700; color: #64748b; margin-bottom: 5px;">EMAIL
                        ADDRESS</label>
                    <input type="email" id="newMemberEmail" class="checkout-input" placeholder="Enter Email (Optional)">
                </div>
                <div
                    style="background: #fffbeb; padding: 10px; border-radius: 10px; border: 1px solid #fef3c7; margin-top: 5px;">
                    <div style="font-size: 0.7rem; color: #92400e; display: flex; align-items: center; gap: 8px;">
                        <i class="fa-solid fa-info-circle"></i>
                        Default password for the user is <strong>123456</strong>
                    </div>
                </div>
                <button onclick="saveNewMember()" class="btn-action btn-sell" id="btnSaveMember"
                    style="width: 100%; margin-top: 10px;">
                    <i class="fa-solid fa-user-plus"></i> CREATE MEMBER
                </button>
            </div>
        </div>
    </div>

    <!-- Return Modal -->
    <div class="modal-overlay" id="returnModal">
        <div class="checkout-modal" style="width: 550px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                <h2 style="margin:0; font-weight: 800;">Process Returns</h2>
                <button onclick="closeReturnModal()"
                    style="border:none; background:none; cursor:pointer; font-size:1.5rem; color:#94a3b8;">&times;</button>
            </div>
            <p style="color: var(--text-muted); margin-bottom: 1.5rem;">Active borrows for <span id="returnMemberName"
                    style="color: var(--primary-blue); font-weight: 800;">Member</span></p>

            <div style="max-height: 300px; overflow-y: auto; margin-bottom: 1.5rem;" id="borrowListContainer">
                <!-- Borrowed items will be loaded here -->
            </div>

            <button class="btn-action btn-sell" style="width: 100%; margin-top: 1rem; background: #10b981;"
                onclick="processReturn()">
                <i class="fa-solid fa-rotate-left"></i> CONFIRM RETURN
            </button>
            <button class="btn-action"
                style="width: 100%; margin-top: 0.75rem; background: #f1f5f9; color: var(--text-body);"
                onclick="closeReturnModal()">
                CANCEL
            </button>
        </div>
    </div>
    <!-- Toasts -->
    <div id="toastContainer"></div>

    <!-- Print Container (Hidden) -->
    <div id="invoicePrintContainer" style="display: none;"></div>

    <!-- Invoice / Receipt Preview Modal -->
    <div class="modal-overlay" id="invoiceModal">
        <div class="checkout-modal" style="width: 450px; padding: 0; overflow: hidden; background: #fff;">
            <div style="padding: 20px; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center;">
                <h3 style="margin: 0; font-weight: 800; color: var(--text-header); font-size: 1.1rem;">Sale Preview</h3>
                <button onclick="closeInvoiceModal()" style="background: none; border: none; font-size: 1.25rem; color: #94a3b8; cursor: pointer;"><i class="fa-solid fa-times"></i></button>
            </div>
            
            <div id="receiptPreviewContent" style="padding: 20px; max-height: 70vh; overflow-y: auto; background: #f8fafc;">
                <!-- Receipt content will be cloned here for preview -->
            </div>

            <div style="padding: 20px; border-top: 1px solid #f1f5f9; display: flex; gap: 10px;">
                <button onclick="window.print()" class="btn-action btn-sell" style="flex: 1; height: 50px; font-weight: 800;">
                    <i class="fa-solid fa-print"></i> PRINT RECEIPT
                </button>
                <button onclick="closeInvoiceModal()" class="btn-action" style="background: #f1f5f9; color: var(--text-body); padding: 0 20px;">
                    DONE
                </button>
            </div>
        </div>
    </div>

    <script>
        let allItems = [];
        let cart = [];
        let paymentMethod = 'Cash';
        let customerType = 'member';
        let lastDiscountType = 'amount';

        async function init() {
            // Stale-While-Revalidate: Instant 0ms paint if cached in browser memory
            let hasCachedData = false;
            try {
                const cached = sessionStorage.getItem('pos_terminal_catalog');
                if (cached) {
                    const parsed = JSON.parse(cached);
                    if (Array.isArray(parsed) && parsed.length > 0) {
                        allItems = parsed;
                        hasCachedData = true;
                        applyFilter(); // Instant render
                    }
                }
            } catch(e) {}

            if (!hasCachedData) {
                renderSkeletons();
            }

            initCategoryDropdown();
            loadTerminalCategories();
            try {
                const response = await fetch('../../api/controllers/TerminalController.php?action=getBooks');
                allItems = await response.json();
                try {
                    sessionStorage.setItem('pos_terminal_catalog', JSON.stringify(allItems));
                } catch(e) {}
                applyFilter();
                renderCategoryDropdown();
                updateParkedUI();

                // Check for Quick Reorder from Orders History
                const quickOrder = localStorage.getItem('pos_quick_reorder');
                if (quickOrder) {
                    const data = JSON.parse(quickOrder);
                    cart = data.items || [];
                    
                    // Cleanup reorder flag
                    localStorage.removeItem('pos_quick_reorder');
                    
                    if (data.memberId) {
                        // Fetch the full member object to ensure dropdown and other parts update
                        const mRes = await fetch(`../../api/controllers/TerminalController.php?action=searchMembers&q=${data.memberId}`);
                        const members = await mRes.json();
                        if (members && members.length > 0) {
                            selectMember(members[0]);
                        }
                    }
                    
                    updateCartUI();
                    showToast('Reorder loaded successfully!', 'info');
                }

                // Check for URL params (memberId)
                const urlParams = new URLSearchParams(window.location.search);
                const mid = urlParams.get('memberId');
                if (mid) {
                    const memberRes = await fetch(`../../api/controllers/TerminalController.php?action=getMemberById&id=${mid}`);
                    const member = await memberRes.json();
                    if (member && !member.error) {
                        selectMember(member);
                    }
                }
            } catch (e) {
                console.error('Initial load failed:', e);
                showToast("Failed to load catalog.", "error");
            }
        }

        // Sync stock periodically with lightweight delta endpoint
        setInterval(async () => {
            if (document.hidden) return; // Skip polling when browser tab is inactive/hidden
            try {
                const res = await fetch('../../api/controllers/TerminalController.php?action=getStockDeltas', {
                    priority: 'low'
                });
                const deltaData = await res.json();
                if (!deltaData.success) return;

                const stockMap = new Map();
                (deltaData.books || []).forEach(b => stockMap.set(`book_${b.id}`, parseInt(b.stock_qty)));
                (deltaData.items || []).forEach(i => stockMap.set(`item_${i.id}`, parseInt(i.stock_qty)));

                // Update in-memory allItems
                allItems.forEach(item => {
                    const key = (item._isInventory || item.item_type === 'Inventory') ? `item_${item.id}` : `book_${item.id}`;
                    if (stockMap.has(key)) {
                        item.stock_qty = stockMap.get(key);
                    }
                });

                // Update stock badges visible on screen
                document.querySelectorAll('.stock-badge[data-item-id]').forEach(badge => {
                    const id = badge.getAttribute('data-item-id');
                    const isInv = badge.getAttribute('data-is-inventory') === '1';
                    const key = isInv ? `item_${id}` : `book_${id}`;
                    if (stockMap.has(key)) {
                        const qty = stockMap.get(key);
                        badge.innerText = qty > 0 ? `${qty} in stock` : 'Out of stock';
                        badge.style.color = qty > 5 ? 'var(--accent-mint)' : '#ef4444';
                    }
                });
            } catch(e) {}
        }, 20000);

        function switchCustomerTab(type) {
            customerType = type;
            document.querySelectorAll('.cust-tab').forEach(t => t.classList.remove('active'));
            event.target.classList.add('active');

            if (type === 'member') {
                document.getElementById('memberSection').style.display = 'block';
                document.getElementById('guestSection').style.display = 'none';
            } else {
                document.getElementById('memberSection').style.display = 'none';
                document.getElementById('guestSection').style.display = 'flex';
            }
        }

        function setPayMethod(method, btn) {
            // Deprecated for split payment, but kept for compatibility if needed
            paymentMethod = method;
            document.querySelectorAll('.pay-btn').forEach(b => b.classList.remove('selected'));
            if (btn) btn.classList.add('selected');
        }

        function calculateSplitPayment() {
            const totalPayable = parseFloat(document.getElementById('modalTotal').innerText.replace(/[^0-9.]/g, ''));
            const inputs = document.querySelectorAll('.pay-amount-input');
            let totalPaid = 0;
            
            inputs.forEach(input => {
                totalPaid += (parseFloat(input.value) || 0);
            });

            const remaining = totalPayable - totalPaid;
            const remainingEl = document.getElementById('paymentRemaining');
            remainingEl.innerText = 'BDT ' + remaining.toFixed(2);
            
            if (Math.abs(remaining) < 0.01) {
                remainingEl.style.color = '#16a34a'; // Green
                document.getElementById('btnFinalOrder').disabled = false;
                document.getElementById('btnFinalOrder').style.opacity = '1';
                document.getElementById('btnFinalOrder').style.cursor = 'pointer';
            } else {
                remainingEl.style.color = '#ef4444'; // Red
                document.getElementById('btnFinalOrder').disabled = true;
                document.getElementById('btnFinalOrder').style.opacity = '0.5';
                document.getElementById('btnFinalOrder').style.cursor = 'not-allowed';
            }
        }

        let activeFilter = 'all';

        function applyFilter() {
            const searchValue = document.getElementById('bookSearch').value;
            const query = searchValue.toLowerCase();
            const filtered = allItems.filter(item => {
                const matchQuery = item.title.toLowerCase().includes(query) ||
                    (item.author && item.author.toLowerCase().includes(query)) ||
                    (item.isbn && item.isbn.includes(query)) ||
                    (item.category_name && item.category_name.toLowerCase().includes(query));

                if (activeFilter === 'all') return matchQuery;
                return matchQuery && item.category_name === activeFilter;
            });

            if (filtered.length === 0 && typeof catEsc === 'function') {
                const grid = document.getElementById('browseGrid');
                const q = searchValue.trim();
                const cat = activeFilter !== 'all' ? activeFilter : '';
                let title = 'No items found';
                let message = 'Try a different search or category.';
                let actionBtn = '';

                if (cat && q) {
                    title = 'No matches in this category';
                    message = `Nothing in “${catEsc(cat)}” matches “${catEsc(q)}”.`;
                    actionBtn = `<button type="button" onclick="handleCatalogEmptyAction('clear-search')">Clear search</button>`;
                } else if (cat) {
                    title = 'No items in this category yet';
                    message = `<strong>${catEsc(cat)}</strong> doesn’t have any active items in the catalog right now.`;
                    actionBtn = `<button type="button" onclick="handleCatalogEmptyAction('show-all')">Show all categories</button>`;
                } else if (q) {
                    title = 'No matches found';
                    message = `Nothing matches “${catEsc(q)}”. Try another title, author or barcode.`;
                    actionBtn = `<button type="button" onclick="handleCatalogEmptyAction('clear-search')">Clear search</button>`;
                }

                grid.innerHTML = `<div class="catalog-empty"><div class="ce-icon"><i class="fa-solid fa-inbox"></i></div><h3>${title}</h3><p>${message}</p>${actionBtn}</div>`;
                grid.scrollTop = 0;
            } else {
                renderBooks(filtered);
            }
            document.getElementById('bookCount').innerText = `${filtered.length} Items`;
        }

        window.handleCatalogEmptyAction = function (action) {
            const search = document.getElementById('bookSearch');
            if (action === 'show-all') {
                activeFilter = 'all';
                search.value = '';
                closeCategoryPanel();
                renderCategoryTrigger();
                applyFilter();
            } else {
                search.value = '';
                applyFilter();
            }
        };

        function showToast(message, type = 'info') {
            const container = document.getElementById('toastContainer');
            const toast = document.createElement('div');
            toast.className = `toast ${type}`;

            let icon = 'fa-circle-info';
            if (type === 'success') icon = 'fa-circle-check';
            if (type === 'error') icon = 'fa-circle-exclamation';

            toast.innerHTML = `<i class="fa-solid ${icon}"></i> <span>${message}</span>`;
            container.appendChild(toast);

            setTimeout(() => {
                toast.classList.add('fade-out');
                setTimeout(() => toast.remove(), 300);
            }, 4000);
        }

        const POS_SWAL_BASE = {
            confirmButtonColor: '#2563eb',
            cancelButtonColor: '#64748b',
            customClass: {
                popup: 'pos-swal-popup',
                title: 'pos-swal-title',
                html: 'pos-swal-html',
                confirmButton: 'pos-swal-btn',
                cancelButton: 'pos-swal-cancel'
            }
        };

        function posAlert(icon, title, text, confirmButtonText = 'Got it') {
            if (typeof Swal === 'undefined') {
                showToast(text || title, (icon === 'warning' || icon === 'error') ? 'error' : 'info');
                return Promise.resolve();
            }
            return Swal.fire(Object.assign({}, POS_SWAL_BASE, {
                icon: icon,
                title: title,
                text: text,
                confirmButtonText: confirmButtonText,
                buttonsStyling: true
            }));
        }

        async function posConfirm(title, text, confirmButtonText = 'Confirm', cancelButtonText = 'Cancel') {
            if (typeof Swal === 'undefined') {
                showToast('Confirmation dialog could not load. Please try again.', 'error');
                return false;
            }
            const result = await Swal.fire(Object.assign({}, POS_SWAL_BASE, {
                icon: 'warning',
                title: title,
                text: text,
                showCancelButton: true,
                confirmButtonText: confirmButtonText,
                cancelButtonText: cancelButtonText,
                reverseButtons: true,
                focusCancel: true,
                buttonsStyling: true
            }));
            return !!(result && result.isConfirmed);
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

        function renderSkeletons() {
            const grid = document.getElementById('browseGrid');
            grid.innerHTML = '';
            // Show 12 skeleton cards
            for (let i = 0; i < 12; i++) {
                const card = document.createElement('div');
                card.className = 'book-pill';
                card.innerHTML = `
                    <div class="skeleton" style="width: 60px; height: 18px; border-radius: 30px; position: absolute; top: 15px; right: 15px; opacity: 0.6;"></div>
                    <div class="skeleton skeleton-thumb"></div>
                    <div class="book-info-compact">
                        <div class="skeleton skeleton-text"></div>
                        <div class="skeleton skeleton-text short"></div>
                        <div class="skeleton" style="height: 20px; width: 40%; margin-top: 10px;"></div>
                    </div>
                `;
                grid.appendChild(card);
            }
        }
        let displayedItems = [];
        let itemsToShow = 50;
        const INCREMENT = 50;

        function renderBooks(books, append = false) {
            const grid = document.getElementById('browseGrid');
            
            if (!append) {
                grid.innerHTML = '';
                grid.scrollTop = 0;
                itemsToShow = INCREMENT;
                displayedItems = books;
            }

            const chunk = displayedItems.slice(grid.children.length, itemsToShow);
            
            // Image base path
            const isProduction = window.location.hostname.includes('ontomeel.com');
            const imageBasePath = isProduction
                ? 'https://ontomeel.com/admin/assets/book-images/'
                : '../../../bookshop/admin/assets/book-images/';

            chunk.forEach(book => {
                const pill = document.createElement('div');
                pill.className = 'book-pill fade-in';
                pill.setAttribute('data-card-id', book.id);
                pill.onclick = () => addToCart(book);

                // Priority: If it has an image, always use book layout
                const hasImage = book.cover_image && book.cover_image.trim() !== '';
                const isBook = (book.item_type && book.item_type.toLowerCase() === 'book') || (book._isInventory == 0);

                const categoryLabel = book.category_name ? `<div class="category-badge-pill">${book.category_name}</div>` : '';

                if (!hasImage && !isBook) {
                    // Generic Inventory item card (No image and not a Book)
                    const typeIcons = { 'Stationary': 'pen-ruler', 'Flowers': 'seedling', 'Accessories': 'plug', 'General': 'box' };
                    const icon = typeIcons[book.category_name] || 'box';
                    pill.onclick = () => addToCart(book);
                    pill.innerHTML = `
                        <div class="stock-badge" data-item-id="${book.id}" style="color: ${book.stock_qty > 5 ? 'var(--accent-mint)' : '#ef4444'}">
                            ${book.stock_qty > 0 ? `${book.stock_qty} in stock` : 'Out of stock'}
                        </div>
                        <div class="book-thumbnail" style="background: #f0fdf4; display:flex; align-items:center; justify-content:center;">
                            <i class="fa-solid fa-${icon}" style="font-size: 2.5rem; color: #16a34a;"></i>
                        </div>
                        <div class="book-info-compact">
                            <div class="book-name" title="${book.title}">${book.title}</div>
                            <div style="display:flex; justify-content:space-between; align-items:center; margin-top:4px;">
                                ${categoryLabel}
                                ${book.isbn ? `<div class="book-isbn" style="margin:0;">SKU: ${book.isbn}</div>` : ''}
                            </div>
                            <div class="book-price-tag">BDT ${parseFloat(book.sell_price).toFixed(2)}</div>
                        </div>
                    `;
                } else {
                    // Book card
                    book.displayImage = '';
                    if (book.cover_image) {
                        book.displayImage = book.cover_image.startsWith('http')
                            ? book.cover_image
                            : imageBasePath + book.cover_image;
                    }
                    pill.onclick = () => addToCart(book);
                    pill.innerHTML = `
                        <div class="stock-badge" data-item-id="${book.id}" style="color: ${book.stock_qty > 5 ? 'var(--accent-mint)' : '#ef4444'}">
                            ${book.stock_qty > 0 ? `${book.stock_qty} in stock` : 'Out of stock'}
                        </div>
                        <div class="book-thumbnail">
                            ${book.displayImage
                            ? `<img src="${book.displayImage}" loading="lazy" alt="${book.title}" onerror="this.onerror=null; this.src='https://ui-avatars.com/api/?name=${encodeURIComponent(book.title)}&background=eff6ff&color=2563eb&bold=true'">`
                            : '<i class="fa-solid fa-book-open" style="font-size: 2.5rem; color: #cbd5e1;"></i>'}
                        </div>
                        <div class="book-info-compact">
                            <div class="book-name" title="${book.title}">${book.title}</div>
                            <div style="display:flex; justify-content:space-between; align-items:center; margin-top:4px;">
                                ${categoryLabel}
                                <div class="book-meta" style="margin:0;">${book.author || ''}</div>
                            </div>
                            ${book.isbn ? `<div class="book-isbn">ISBN: ${book.isbn}</div>` : ''}
                            <div class="book-price-tag">BDT ${parseFloat(book.sell_price).toFixed(2)}</div>
                        </div>
                    `;
                }
                grid.appendChild(pill);
            });
        }

        // Initialize scroll listener for lazy loading
        document.addEventListener('DOMContentLoaded', () => {
            const grid = document.getElementById('browseGrid');
            if (grid) {
                grid.addEventListener('scroll', () => {
                    if (grid.scrollTop + grid.clientHeight >= grid.scrollHeight - 200) {
                        if (grid.children.length < displayedItems.length) {
                            itemsToShow += INCREMENT;
                            renderBooks(displayedItems, true);
                        }
                    }
                });
            }
        });

        function filterBooks() {
            applyFilter();
        }

        function addToCart(book) {
            if (book.stock_qty <= 0) {
                posAlert('warning', 'Out of stock', 'This item is currently out of stock.');
                return;
            }
            
            // Check if item already in cart
            const existingItem = cart.find(item => item.id == book.id && item._isInventory == book._isInventory);
            
            if (existingItem) {
                if (existingItem.qty >= book.stock_qty) {
                    showToast("Cannot add more than available stock.", "error");
                    return;
                }
                existingItem.qty++;
            } else {
                cart.push({ ...book, qty: 1 });
            }
            
            updateCartUI();

            // Show feedback
            const status = document.getElementById('cartStatus');
            status.style.display = 'block';
            setTimeout(() => status.style.display = 'none', 1500);
        }

        function changeQty(id, isInventory, delta) {
            const item = cart.find(i => i.id == id && i._isInventory == isInventory);
            if (!item) return;

            const newQty = item.qty + delta;
            
            if (newQty <= 0) {
                removeFromCart(id, isInventory);
                return;
            }

            if (newQty > item.stock_qty) {
                showToast("Cannot exceed available stock.", "error");
                return;
            }

            item.qty = newQty;
            updateCartUI();
        }

        function removeFromCart(id, isInventory) {
            cart = cart.filter(item => !(item.id == id && item._isInventory == isInventory));
            updateCartUI();
        }

        function clearCart() {
            cart = [];
            lastDiscountType = 'amount';
            updateCartUI();
            showToast("Cart cleared!", "info");
            const discountInput = document.getElementById('cartDiscount');
            const discountPercentInput = document.getElementById('cartDiscountPercent');
            if (discountInput) discountInput.value = '';
            if (discountPercentInput) discountPercentInput.value = '';
        }

        function applyDiscount(type) {
            const subtotal = calculateSubtotal();
            const amountInput = document.getElementById('cartDiscount');
            const percentInput = document.getElementById('cartDiscountPercent');

            if (subtotal === 0) {
                amountInput.value = '';
                percentInput.value = '';
                updateCartUI();
                return;
            }

            if (type === 'percent') {
                lastDiscountType = 'percent';
                const percent = parseFloat(percentInput.value) || 0;
                if (percent > 100) {
                    percentInput.value = 100;
                    amountInput.value = subtotal.toFixed(2);
                } else if (percent < 0) {
                    percentInput.value = 0;
                    amountInput.value = '';
                } else {
                    const amount = (subtotal * percent) / 100;
                    amountInput.value = amount > 0 ? amount.toFixed(2) : '';
                }
            } else {
                lastDiscountType = 'amount';
                const amount = parseFloat(amountInput.value) || 0;
                if (amount > subtotal) {
                    amountInput.value = subtotal.toFixed(2);
                    percentInput.value = 100;
                } else if (amount < 0) {
                    amountInput.value = 0;
                    percentInput.value = '';
                } else {
                    const percent = (amount / subtotal) * 100;
                    percentInput.value = percent > 0 ? percent.toFixed(2) : '';
                }
            }

            updateCartUI();
        }
        function calculateSubtotal() {
            return cart.reduce((sum, item) => sum + (parseFloat(item.sell_price) * item.qty), 0);
        }

        function getDiscount() {
            const input = document.getElementById('cartDiscount');
            if (!input) return 0;
            let val = parseFloat(input.value) || 0;
            return val > 0 ? val : 0;
        }

        function calculateTotal() {
            let subtotal = calculateSubtotal();
            let discount = getDiscount();
            if (discount > subtotal) discount = subtotal;
            return subtotal - discount;
        }

        function updateCartUI() {
            const list = document.getElementById('cartList');
            const totalEl = document.getElementById('cartTotal');
            const subtotalEl = document.getElementById('cartSubtotal');
            const countEl = document.getElementById('cartCount');
            const discountInput = document.getElementById('cartDiscount');

            if (cart.length === 0) {
                list.innerHTML = `<div style="text-align: center; color: var(--text-muted); margin-top: 5rem; padding: 2rem;"><div style="position: relative; display: inline-block;"><i class="fa-solid fa-basket-shopping" style="font-size: 3.5rem; opacity: 0.05; display: block; margin-bottom: 1.5rem;"></i><i class="fa-solid fa-plus" style="position: absolute; bottom: 15px; right: -5px; font-size: 1.2rem; opacity: 0.2; color: var(--primary-blue);"></i></div><div style="font-weight: 700; font-size: 0.9rem; opacity: 0.4;">Your cart is empty</div><div style="font-size: 0.75rem; opacity: 0.4; margin-top: 4px;">Search and add books to start</div></div>`;
                totalEl.innerText = 'BDT 0.00';
                if (subtotalEl) subtotalEl.innerText = 'BDT 0.00';
                countEl.innerText = cart.reduce((sum, item) => sum + item.qty, 0);
                if (discountInput) discountInput.value = '';
                const discountPercentInput = document.getElementById('cartDiscountPercent');
                if (discountPercentInput) discountPercentInput.value = '';
                return;
            }

            list.innerHTML = '';

            cart.forEach((item) => {
                const row = document.createElement('div');
                row.className = 'cart-row fade-in';
                row.innerHTML = `
                    <img src="${item.displayImage}" class="cart-img" onerror="this.src='https://ui-avatars.com/api/?name=${encodeURIComponent(item.title)}&background=eff6ff&color=2563eb&bold=true'">
                    <div class="cart-details">
                        <div style="font-size: 0.9rem; font-weight: 700; color: var(--text-header); line-height: 1.2; overflow: hidden; text-overflow: ellipsis; display: -webkit-box; -webkit-line-clamp: 2; line-clamp: 2; -webkit-box-orient: vertical;">${item.title}</div>
                        <div style="font-size: 0.85rem; color: var(--primary-blue); font-weight: 700; margin-top: 4px;">BDT ${parseFloat(item.sell_price).toFixed(2)}</div>
                    </div>
                    
                    <div class="qty-control" style="display: flex; align-items: center; gap: 8px; background: #f8fafc; padding: 4px 6px; border-radius: 12px; border: 1px solid #f1f5f9; margin-right: 5px;">
                        <button onclick="changeQty(${item.id}, ${item._isInventory}, -1)" style="border: none; background: white; color: #64748b; width: 24px; height: 24px; border-radius: 6px; cursor: pointer; display: flex; align-items: center; justify-content: center; box-shadow: 0 1px 2px rgba(0,0,0,0.05);"><i class="fa-solid fa-minus" style="font-size: 0.7rem;"></i></button>
                        <span style="font-weight: 800; font-size: 0.85rem; min-width: 18px; text-align: center; color: var(--text-header);">${item.qty}</span>
                        <button onclick="changeQty(${item.id}, ${item._isInventory}, 1)" style="border: none; background: white; color: var(--primary-blue); width: 24px; height: 24px; border-radius: 6px; cursor: pointer; display: flex; align-items: center; justify-content: center; box-shadow: 0 1px 2px rgba(0,0,0,0.05);"><i class="fa-solid fa-plus" style="font-size: 0.7rem;"></i></button>
                    </div>

                    <button onclick="removeFromCart(${item.id}, ${item._isInventory})" style="background: rgba(239, 68, 68, 0.05); border: none; color: #ef4444; width: 32px; height: 32px; border-radius: 8px; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all 0.2s;"><i class="fa-solid fa-times"></i></button>
                `;
                list.appendChild(row);
            });

            const subtotal = calculateSubtotal();
            const percentInput = document.getElementById('cartDiscountPercent');
            
            // Re-sync discount if it was percentage based
            if (lastDiscountType === 'percent' && percentInput && percentInput.value !== '' && document.activeElement !== percentInput && document.activeElement !== discountInput) {
                const percent = parseFloat(percentInput.value) || 0;
                const amount = (subtotal * percent) / 100;
                if (discountInput) discountInput.value = amount > 0 ? amount.toFixed(2) : '';
            } else if (lastDiscountType === 'amount' && discountInput && discountInput.value !== '' && document.activeElement !== discountInput && document.activeElement !== percentInput) {
                // Re-sync percentage if it was amount based
                const amount = parseFloat(discountInput.value) || 0;
                const percent = subtotal > 0 ? (amount / subtotal) * 100 : 0;
                if (percentInput) percentInput.value = percent > 0 ? percent.toFixed(2) : '';
            }

            let discount = getDiscount();
            if (discount > subtotal) {
                discount = subtotal;
                // Only update the input directly if the user isn't currently typing inside it to avoid frustrating input jank
                if (discountInput && document.activeElement !== discountInput) discountInput.value = discount;
            }
            const total = subtotal - discount;

            if (subtotalEl) subtotalEl.innerText = 'BDT ' + subtotal.toFixed(2);
            totalEl.innerText = 'BDT ' + total.toFixed(2);
            countEl.innerText = cart.reduce((sum, item) => sum + item.qty, 0);
        }

        let selectedMember = null;
        let memberSearchTimer = null;

        let searchResults = [];
        async function searchMembers() {
            const query = document.getElementById('memberSearch').value;
            const resultsBox = document.getElementById('memberSearchResults');

            if (query.length < 2) {
                resultsBox.style.display = 'none';
                return;
            }

            // Debounce
            clearTimeout(memberSearchTimer);
            memberSearchTimer = setTimeout(async () => {
                try {
                    const response = await fetch(`../../api/controllers/TerminalController.php?action=searchMembers&q=${encodeURIComponent(query)}`);
                    searchResults = await response.json();

                    if (searchResults.length > 0) {
                        resultsBox.innerHTML = searchResults.map((m, index) => `
                            <div class="result-item" onclick="selectMemberByIndex(${index})">
                                <span class="result-name">${m.full_name}</span>
                                <span class="result-id">${m.membership_id} • Balance: BDT ${m.acc_balance}</span>
                            </div>
                        `).join('');
                        resultsBox.style.display = 'block';
                    } else {
                        resultsBox.innerHTML = '<div class="result-item" style="cursor: default;">No members found</div>';
                        resultsBox.style.display = 'block';
                    }
                } catch (e) {
                    console.error('Member search error:', e);
                }
            }, 300);
        }
        function selectMemberByIndex(index) {
            selectMember(searchResults[index]);
        }

        function selectMember(member) {
            selectedMember = member;
            document.getElementById('memberSearch').value = '';
            document.getElementById('memberSearchResults').style.display = 'none';

            document.getElementById('selMemberName').innerText = member.full_name;
            document.getElementById('selMemberPlan').innerText = member.membership_plan || 'None';
            document.getElementById('selMemberPlan').style.display = member.membership_plan === 'None' ? 'none' : 'inline-block';
            document.getElementById('selMemberId').innerText = `MEMBERSHIP ID: ${member.membership_id}`;
            document.getElementById('selMemberBal').innerText = `BDT ${member.acc_balance}`;

            const expiry = member.plan_expire_date ? new Date(member.plan_expire_date).toLocaleDateString() : 'N/A';
            document.getElementById('selMemberExpiry').innerText = expiry;
            document.getElementById('selMemberExpiry').style.color = expiry === 'N/A' ? '#94a3b8' : '#e11d48';

            document.getElementById('selectedMember').style.display = 'flex';

            // Check if we need to auto-trigger Return Modal
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('action') === 'return') {
                openReturnModal();
            }
        }

        async function openReturnModal() {
            if (!selectedMember) return;
            document.getElementById('returnMemberName').innerText = selectedMember.full_name;
            document.getElementById('returnModal').style.display = 'flex';

            const container = document.getElementById('borrowListContainer');
            container.innerHTML = '<div style="text-align:center; padding:20px;"><i class="fa-solid fa-spinner fa-spin"></i> Loading borrows...</div>';

            try {
                const res = await fetch(`../../api/controllers/TerminalController.php?action=getBorrowedBooks&memberId=${selectedMember.id}`);
                const borrows = await res.json();

                if (borrows.length === 0) {
                    container.innerHTML = '<div style="text-align:center; padding:20px; color:var(--text-muted);">No active borrows found for this member.</div>';
                } else {
                    container.innerHTML = borrows.map(b => `
                        <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:12px; margin-bottom:8px; display:flex; justify-content:space-between; align-items:center;">
                            <div>
                                <div style="font-weight:700; font-size:0.9rem;">${b.title}</div>
                                <div style="font-size:0.75rem; color:var(--text-muted);">Due: ${new Date(b.due_date).toLocaleDateString()}</div>
                            </div>
                            <input type="checkbox" class="return-check" value="${b.borrow_id}" style="width:20px; height:20px; cursor:pointer;">
                        </div>
                    `).join('');
                }
            } catch (e) {
                container.innerHTML = '<div style="padding:20px; color:#ef4444;">Error loading borrows.</div>';
            }
        }

        function closeReturnModal() {
            document.getElementById('returnModal').style.display = 'none';
        }

        async function processReturn() {
            const checks = document.querySelectorAll('.return-check:checked');
            if (checks.length === 0) {
                posAlert('warning', 'Select books first', 'Please select at least one book to return.');
                return;
            }

            const borrowIds = Array.from(checks).map(c => c.value);
            const btn = document.querySelector('#returnModal .btn-sell');
            btn.disabled = true;
            btn.innerText = "PROCESSING...";

            try {
                const res = await fetch('../../api/controllers/TerminalController.php?action=returnBooks', {
                    method: 'POST',
                    body: JSON.stringify({ borrowIds: borrowIds })
                });
                if ((await res.json()).success) {
                    showToast("Books returned successfully!", "success");
                    closeReturnModal();
                    clearMember();
                }
            } catch (e) {
                showToast("Failed to process return.", "error");
            } finally {
                btn.disabled = false;
                btn.innerText = "CONFIRM RETURN";
            }
        }

        function openMemberModal() {
            document.getElementById('memberModal').style.display = 'flex';
        }

        function closeMemberModal() {
            document.getElementById('memberModal').style.display = 'none';
            document.getElementById('newMemberName').value = '';
            document.getElementById('newMemberPhone').value = '';
            document.getElementById('newMemberEmail').value = '';
        }

        async function saveNewMember() {
            const name = document.getElementById('newMemberName').value;
            const phone = document.getElementById('newMemberPhone').value;
            const email = document.getElementById('newMemberEmail').value;

            if (!name || !phone) {
                showToast('Name and Phone are required.', 'error');
                return;
            }

            const btn = document.getElementById('btnSaveMember');
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> SAVING...';

            try {
                const response = await fetch('../../api/controllers/TerminalController.php?action=registerMember', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ full_name: name, phone: phone, email: email })
                });

                const result = await response.json();
                if (result.success) {
                    showToast('✓ Member Registered Successfully!', 'success');
                    selectMember(result.member);
                    closeMemberModal();
                } else {
                    showToast('Error: ' + result.error, 'error');
                }
            } catch (e) {
                showToast('Failed to register member.', 'error');
            } finally {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-user-plus"></i> CREATE MEMBER';
            }
        }
        function clearMember() {
            selectedMember = null;
            document.getElementById('selectedMember').style.display = 'none';
        }
        function finalize(type) {

            if (cart.length === 0) {
                showToast('Please add items to the cart first.', 'error');
                return;
            }

            if (customerType === 'member' && !selectedMember) {
                showToast('Please select a member first.', 'error');
                return;
            }

            if (customerType === 'guest') {
                const name = document.getElementById('guestName').value;
                const phone = document.getElementById('guestPhone').value;
                if (!name || !phone) {
                    showToast('Please enter guest name and phone number.', 'error');
                    return;
                }
            }

            if (type === 'sell') {
                const totalEl = document.getElementById('cartTotal');
                const totalAmount = totalEl.innerText;
                document.getElementById('modalTotal').innerText = totalAmount;
                document.getElementById('paymentRemaining').innerText = totalAmount;
                
                // Clear inputs
                document.querySelectorAll('.pay-amount-input').forEach(i => i.value = '');
                
                // Show/hide wallet row based on customer type
                const walletRow = document.getElementById('walletPayRow');
                if (customerType === 'member' && selectedMember) {
                    walletRow.style.display = 'flex';
                } else {
                    walletRow.style.display = 'none';
                }

                // Auto-fill first method (Cash) with full amount for convenience
                const inputs = document.querySelectorAll('.pay-amount-input');
                if (inputs[0]) {
                    inputs[0].value = parseFloat(totalAmount.replace(/[^0-9.]/g, '')).toFixed(2);
                }
                
                document.getElementById('checkoutModal').style.display = 'flex';
                calculateSplitPayment();
            } else {
                // Issue / Borrow — only books allowed
                const hasNonBook = cart.some(item => item._isInventory == 1);
                if (hasNonBook) {
                    showToast('Only books can be issued/borrowed. Remove inventory items from the cart.', 'error');
                    return;
                }

                if (customerType === 'guest') {
                    showToast('Borrowing is only allowed for registered members.', 'error');
                    return;
                }

                const date = new Date();
                date.setDate(date.getDate() + 15);
                document.getElementById('dueDate').value = date.toISOString().split('T')[0];
                document.getElementById('borrowCountText').innerText = cart.length;
                document.getElementById('borrowModal').style.display = 'flex';
            }
        }

        function closeBorrowModal() {
            document.getElementById('borrowModal').style.display = 'none';
        }

        function closeCheckout() {
            document.getElementById('checkoutModal').style.display = 'none';
        }

        async function processOrder() {
            const totalAmount = parseFloat(document.getElementById('modalTotal').innerText.replace(/[^0-9.]/g, ''));
            const inputs = document.querySelectorAll('.pay-amount-input');
            let paymentDetails = [];
            let walletAmount = 0;

            inputs.forEach(input => {
                const amount = parseFloat(input.value) || 0;
                if (amount > 0) {
                    const method = input.getAttribute('data-method');
                    paymentDetails.push(`${method}: BDT ${amount.toFixed(2)}`);
                    if (method === 'Wallet') {
                        walletAmount = amount;
                    }
                }
            });

            const paymentSummary = paymentDetails.join(', ');

            if (walletAmount > 0) {
                if (!selectedMember) {
                    showToast('Please select a member to use wallet payment.', 'error');
                    return;
                }
                if (parseFloat(selectedMember.acc_balance) < walletAmount) {
                    showToast(`Insufficient balance! Member has BDT ${selectedMember.acc_balance} but BDT ${walletAmount.toFixed(2)} is required from wallet.`, 'error');
                    return;
                }
            }

            const checkoutBtn = document.querySelector('#checkoutModal .btn-sell');
            const originalContent = checkoutBtn.innerHTML;
            checkoutBtn.disabled = true;
            checkoutBtn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> PROCESSING...';

            const orderData = {
                items: cart,
                subtotal: calculateSubtotal(),
                discount: getDiscount(),
                total: calculateTotal(),
                memberId: customerType === 'member' ? selectedMember.id : null,
                paymentMethod: paymentSummary, // Consolidated methods
                walletAmount: walletAmount,    // Send separately for balance deduction
                paymentMethodMain: paymentDetails.length > 1 ? 'Split Payment' : (paymentDetails[0] ? paymentDetails[0].split(':')[0] : 'Cash'),
                guestName: customerType === 'guest' ? document.getElementById('guestName').value : null,
                guestPhone: customerType === 'guest' ? document.getElementById('guestPhone').value : null,
                guestEmail: customerType === 'guest' ? document.getElementById('guestEmail').value : null,
                orderDate: document.getElementById('orderDateOverride').value // Backdate support
            };

            try {
                const response = await fetch('../../api/controllers/TerminalController.php?action=saveOrder', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(orderData)
                });

                const result = await response.json();

                if (result.success) {
                    showToast('✓ Transaction Successful!', 'success');

                    // Trigger Invoice Modal
                    prepareInvoice(result.invoice_no, orderData);

                    cart = [];
                    updateCartUI();
                    if (customerType === 'guest') {
                        document.getElementById('guestName').value = '';
                        document.getElementById('guestPhone').value = '';
                        document.getElementById('guestEmail').value = '';
                    } else {
                        clearMember();
                    }
                    closeCheckout();
                } else {
                    showToast('Error: ' + result.error, 'error');
                }
            } catch (e) {
                console.error('Order processing error:', e);
                showToast('Failed to process order. Please try again.', 'error');
            } finally {
                checkoutBtn.disabled = false;
                checkoutBtn.innerHTML = originalContent;
            }
        }

        function prepareInvoice(invoiceNo, payload) {
            const container = document.getElementById('invoicePrintContainer');

            const grouped = {};
            payload.items.forEach(item => {
                const isInv = item._isInventory == 1;
                const key = (isInv ? 'inv_' : 'book_') + item.id;
                if (grouped[key]) {
                    grouped[key].qty += (item.qty || 1);
                } else {
                    grouped[key] = { ...item, qty: (item.qty || 1) };
                }
            });

            const itemsHtml = Object.values(grouped).map(item => `
                <tr>
                    <td>${item.title}</td>
                    <td>${item.qty}</td>
                    <td style="text-align: right;">BDT ${(parseFloat(item.sell_price) * item.qty).toFixed(2)}</td>
                </tr>
            `).join('');

            const customerName = payload.memberId ? selectedMember.full_name : (payload.guestName || 'Cash Customer');
            const customerPhone = payload.memberId ? selectedMember.phone : (payload.guestPhone || '--');
            const memberIdField = payload.memberId ? `<div class="receipt-row"><span>Member ID:</span> <span>${selectedMember.membership_id || ''}</span></div>` : '';
            
            // Format split balance breakdown or single method
            let paymentSectionHtml = '';
            if (payload.paymentMethod && payload.paymentMethod.includes(':')) {
                paymentSectionHtml = payload.paymentMethod.split(', ').map(line => {
                    const parts = line.split(': ');
                    const method = parts[0] || 'Unknown';
                    const amount = parts[1] || '';
                    return `<div class="receipt-row"><span>Paid via ${method}:</span> <span>${amount}</span></div>`;
                }).join('');
            } else {
                paymentSectionHtml = `<div class="receipt-row"><span>Payment Method:</span> <span>${payload.paymentMethod || 'Cash'}</span></div>`;
            }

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
                        <div class="receipt-row"><span>Date:</span> <span>${new Date().toLocaleString()}</span></div>
                        <div class="receipt-row"><span>Inv #:</span> <span>${invoiceNo}</span></div>
                        <div class="receipt-row"><span>Sold by:</span> <span style="text-transform:capitalize;">${window.posUserName || 'Admin'}</span></div>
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
                    
                    <div class="receipt-totals">
                        <div class="receipt-row"><span>Subtotal:</span> <span>BDT ${(payload.subtotal || payload.total).toFixed(2)}</span></div>
                        <div class="receipt-row"><span>Discount:</span> <span>BDT ${(payload.discount || 0).toFixed(2)}</span></div>
                        <div class="receipt-row total-bold"><span>Total:</span> <span>BDT ${payload.total.toFixed(2)}</span></div>
                    </div>

                    <div class="in-words">
                        <strong>Amount in Words:</strong><br>
                        ${formatAmountInWords(payload.total)}
                    </div>

                    <div style="margin-top:15px; border-top:1px dotted #000; padding-top:10px;">
                        <div style="font-weight: 800; text-transform: uppercase; font-size: 10px; margin-bottom: 5px;">Payment Details</div>
                        ${paymentSectionHtml}
                    </div>
                    
                    <div class="barcode-container">
                        <svg id="receipt-barcode"></svg>
                    </div>

                    <div style="margin-top: 15px; text-align: center; opacity: 0.8;">
                        <p style="margin: 0; font-size: 11px; font-weight: 800;">Thank You for Shopping!</p>
                        <p style="margin: 0; font-size: 9px;">Software by VIVAGO TECHNOLOGIES</p>
                    </div>
                </div>
            `;

            // Draw Barcode after DOM update
            setTimeout(() => {
                JsBarcode("#receipt-barcode", invoiceNo, {
                    format: "CODE128",
                    width: 1.2,
                    height: 35,
                    displayValue: false,
                    margin: 0
                });

                // Mirror for preview in modal
                const preview = document.getElementById('receiptPreviewContent');
                preview.innerHTML = container.innerHTML;
                
                // Need to re-fire barcode for the preview SVG as well
                const previewBarcode = preview.querySelector('#receipt-barcode');
                if (previewBarcode) {
                    previewBarcode.id = "receipt-barcode-preview";
                    JsBarcode("#receipt-barcode-preview", invoiceNo, {
                        format: "CODE128",
                        width: 1.2,
                        height: 35,
                        displayValue: false,
                        margin: 0
                    });
                }
            }, 100);

            document.getElementById('invoiceModal').style.display = 'flex';
        }
        function closeInvoiceModal() {
            document.getElementById('invoiceModal').style.display = 'none';
        }

        let parkedCarts = JSON.parse(localStorage.getItem('parkedCarts') || '[]');

        function holdCart() {
            if (cart.length === 0) return showToast("Nothing to hold!", "info");

            const parker = {
                id: Date.now(),
                cart: [...cart],
                member: selectedMember ? { ...selectedMember } : null,
                time: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })
            };

            parkedCarts.push(parker);
            localStorage.setItem('parkedCarts', JSON.stringify(parkedCarts));

            showToast("Cart parked", "success");
            cart = [];
            selectedMember = null;
            updateCartUI();
            clearMember();
            updateParkedUI();
        }

        function toggleParked() {
            const list = document.getElementById('parkedList');
            list.style.display = list.style.display === 'none' ? 'block' : 'none';
        }

        function updateParkedUI() {
            const count = parkedCarts.length;
            const badge = document.getElementById('parkedCountBadge');

            if (badge) {
                badge.innerText = count;
                badge.style.display = count > 0 ? 'flex' : 'none';
            }

            const list = document.getElementById('parkedList');
            if (!list) return;

            if (count === 0) {
                list.innerHTML = '<div style="padding:30px; text-align:center; color:#94a3b8; font-size:0.85rem;"><i class="fa-solid fa-inbox" style="display:block; font-size:2rem; margin-bottom:10px; opacity:0.3;"></i>No parked carts</div>';
                return;
            }

            list.innerHTML = `
                <div style="padding:15px; border-bottom:1px solid #f1f5f9; background:#f8fafc; font-weight:800; font-size:0.75rem; color:#64748b; letter-spacing:0.5px; text-transform:uppercase;">Active Sessions</div>
                ${parkedCarts.map((p, idx) => `
                    <div style="padding:15px; border-bottom:1px solid #f1f5f9; display:flex; justify-content:space-between; align-items:center; transition:0.2s; cursor:default;" onmouseover="this.style.background='#f0f7ff'" onmouseout="this.style.background='white'">
                        <div style="text-align:left;">
                            <div style="font-weight:700; font-size:0.85rem; color:var(--text-header);">${p.member ? p.member.full_name : 'Guest Customer'}</div>
                            <div style="font-size:0.75rem; color:var(--text-muted); display:flex; align-items:center; gap:5px;">
                                <i class="fa-solid fa-clock" style="font-size:0.65rem;"></i> ${p.time} • ${p.cart.length} items
                            </div>
                        </div>
                        <div style="display:flex; gap:8px;">
                            <button onclick="resumeCart(${p.id})" style="background:var(--primary-blue); color:white; border:none; width:34px; height:34px; border-radius:10px; cursor:pointer; display:flex; align-items:center; justify-content:center; box-shadow:0 4px 6px rgba(37, 99, 235, 0.2);"><i class="fa-solid fa-play" style="font-size:0.8rem;"></i></button>
                            <button onclick="deleteParked(${p.id})" style="background:#fef2f2; color:#ef4444; border:none; width:34px; height:34px; border-radius:10px; cursor:pointer; display:flex; align-items:center; justify-content:center;"><i class="fa-solid fa-trash-can" style="font-size:0.8rem;"></i></button>
                        </div>
                    </div>
                `).join('')}
            `;
        }

        async function resumeCart(id) {
            if (cart.length > 0) {
                const proceed = await posConfirm('Replace current cart?', 'Current cart will be overwritten. Proceed?', 'Yes, resume', 'Keep current cart');
                if (!proceed) return;
            }

            const p = parkedCarts.find(x => x.id === id);
            cart = p.cart;
            selectedMember = p.member;

            updateCartUI();
            if (selectedMember) selectMember(selectedMember);

            deleteParked(id);
            toggleParked();
            showToast("Cart resumed", "info");
        }

        function deleteParked(id) {
            parkedCarts = parkedCarts.filter(x => x.id !== id);
            localStorage.setItem('parkedCarts', JSON.stringify(parkedCarts));
            updateParkedUI();
        }

        async function processBorrow() {
            const borrowBtn = document.querySelector('#borrowModal .btn-issue');
            const originalContent = borrowBtn.innerHTML;
            borrowBtn.disabled = true;
            borrowBtn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> ISSUING...';

            const borrowData = {
                memberId: selectedMember.id,
                dueDate: document.getElementById('dueDate').value,
                items: cart.map(item => ({
                    id: item.id,
                    title: item.title,
                    qty: item.qty
                }))
            };

            try {
                const response = await fetch('../../api/controllers/TerminalController.php?action=saveBorrow', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(borrowData)
                });

                const result = await response.json();

                if (result.success) {
                    showToast('✓ Books Issued Successfully!', 'success');
                    cart = [];
                    updateCartUI();
                    clearMember();
                    closeBorrowModal();
                } else {
                    showToast('Error: ' + result.error, 'error');
                }
            } catch (e) {
                console.error('Borrow process error:', e);
                showToast('Failed to issue books. Please try again.', 'error');
            } finally {
                borrowBtn.disabled = false;
                borrowBtn.innerHTML = originalContent;
            }
        }

        // Close dropdown when clicking outside
        document.addEventListener('click', (e) => {
            if (!e.target.closest('.member-card')) {
                const results = document.getElementById('memberSearchResults');
                if (results) results.style.display = 'none';
            }
        });

        /* ============================================================
           Category dropdown — grouped categories, search & recent searches
           ============================================================ */
        const CATEGORY_HISTORY_KEY = 'pos_terminal_category_history_v1';
        const CATEGORY_HISTORY_MAX = 5;
        const CATEGORY_HISTORY_SHOW = 4;

        let terminalCategories = [];
        let categoryTree = [];
        let categoryQuery = '';
        let categoryActiveIndex = -1;
        let categoryPanelOpen = false;
        let categoryHistory = loadCategoryHistoryFromStorage();

        function catEsc(value) {
            return String(value).replace(/[&<>"']/g, ch => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch]));
        }

        function catHighlight(text, query) {
            const q = String(query || '').trim();
            if (!q) return catEsc(text);
            const idx = String(text).toLowerCase().indexOf(q.toLowerCase());
            if (idx < 0) return catEsc(text);
            return catEsc(String(text).slice(0, idx)) + '<mark>' + catEsc(String(text).slice(idx, idx + q.length)) + '</mark>' + catEsc(String(text).slice(idx + q.length));
        }

        function loadCategoryHistoryFromStorage() {
            try {
                const raw = localStorage.getItem(CATEGORY_HISTORY_KEY);
                const parsed = raw ? JSON.parse(raw) : [];
                return Array.isArray(parsed) ? parsed.filter(x => typeof x === 'string') : [];
            } catch (e) {
                return [];
            }
        }

        function saveCategoryHistory() {
            try {
                localStorage.setItem(CATEGORY_HISTORY_KEY, JSON.stringify(categoryHistory));
            } catch (e) { /* storage unavailable */ }
        }

        function rememberCategory(name) {
            if (!name || name === 'all') return;
            categoryHistory = [name].concat(categoryHistory.filter(x => x !== name)).slice(0, CATEGORY_HISTORY_MAX);
            saveCategoryHistory();
        }

        function catGroupIcon(name) {
            const n = String(name || '').toLowerCase();
            if (n === 'books' || (n.startsWith('book') && !n.includes('bookmark'))) return 'fa-book-open';
            if (n.includes('stationery')) return 'fa-pen-ruler';
            if (n.includes('flower')) return 'fa-seedling';
            if (n.includes('ontojaa')) return 'fa-store';
            if (n.includes('craft')) return 'fa-palette';
            if (n.includes('bookmark')) return 'fa-bookmark';
            if (n.includes('coffee') || n.includes('tea')) return 'fa-mug-hot';
            if (n.includes('fashion')) return 'fa-shirt';
            return 'fa-tag';
        }

        function catTriggerIcon(name) {
            if (!name) return 'fa-layer-group';
            const n = String(name).toLowerCase();
            if (n === 'books') return 'fa-book-open';
            if (n.includes('stationery')) return 'fa-pen-ruler';
            if (n.includes('flower')) return 'fa-seedling';
            if (n.includes('ontojaa')) return 'fa-store';
            if (n.includes('craft')) return 'fa-palette';
            if (n.includes('bookmark')) return 'fa-bookmark';
            if (n.includes('bookends')) return 'fa-bookmark';
            if (n.includes('coffee') || n.includes('tea')) return 'fa-mug-hot';
            if (n.includes('fashion')) return 'fa-shirt';
            if (n.includes('children') || n.includes('non-fiction') || n.includes('politics')) return 'fa-book-open';
            const isBookChild = categoryTree.some(g => g.parent.name.toLowerCase() === 'books' && g.children.some(ch => ch.name === name));
            if (isBookChild) return 'fa-feather-pointed';
            return 'fa-tag';
        }

        function catGroupKeywords(name) {
            const n = String(name || '').toLowerCase();
            const words = [];
            if (n === 'books' || n.includes('book')) words.push('books boi boighor prokashoni publisher');
            if (n.includes('stationery') || n.includes('drawing')) words.push('stationery drawing supplies pen pencil khata paper');
            if (n.includes('flower')) words.push('flowers ful phool');
            if (n.includes('ontojaa')) words.push('ontojaa lifestyle accessories home');
            if (n.includes('craft')) words.push('crafts handmade hatha shilpo');
            if (n.includes('coffee') || n.includes('tea')) words.push('coffee tea cha');
            if (n.includes('fashion')) words.push('fashion poshak');
            return words.join(' ');
        }

        function catChildKeywords(name, parentName) {
            const n = String(name || '').toLowerCase();
            const words = [parentName || ''];
            if (n.includes('children')) words.push('children kids chotoder shishu');
            if (n.includes('bookends')) words.push('bookends shelf imprint');
            if (n.includes('non-fiction') || n.includes('politics')) words.push('non fiction politics rajniti');
            if (n.includes('coffee') || n.includes('tea')) words.push('coffee tea cha');
            if (n.includes('fashion')) words.push('fashion poshak');
            if (n.includes('bookmark')) words.push('bookmarks boi chinho');
            if (parentName && parentName.toLowerCase().includes('book')) words.push('publisher prokashoni prokash');
            return words.join(' ');
        }

        function buildCategoryTree(categories) {
            const list = (categories || []).map((c, idx) => ({
                id: (c.id !== undefined && c.id !== null && c.id !== '') ? String(c.id) : `cat-${idx}`,
                name: String(c.name || '').trim(),
                parent_id: (c.parent_id !== undefined && c.parent_id !== null && c.parent_id !== '' && Number(c.parent_id) > 0) ? String(c.parent_id) : null
            })).filter(c => c.name);

            const byId = new Map();
            list.forEach(c => byId.set(c.id, c));

            const childMap = new Map();
            const parents = [];
            list.forEach(c => {
                const parent = c.parent_id !== null ? byId.get(c.parent_id) : null;
                if (parent) {
                    if (!childMap.has(parent.id)) childMap.set(parent.id, []);
                    childMap.get(parent.id).push(c);
                } else {
                    parents.push(c);
                }
            });

            const groupRank = c => {
                const n = c.name.toLowerCase();
                if (n === 'books') return 0;
                if (n.includes('stationery')) return 1;
                if (n.includes('flower')) return 2;
                if (n.includes('ontojaa')) return 3;
                if (n.includes('craft')) return 4;
                return 5;
            };

            const sortKey = name => {
                const parts = String(name).split(/\s+-\s+/);
                return (parts.length > 1 ? parts[parts.length - 1] : name).toLowerCase();
            };

            parents.sort((a, b) => groupRank(a) - groupRank(b) || a.name.localeCompare(b.name));

            return parents.map(parent => {
                const isBookGroup = groupRank(parent) === 0;
                const childRank = c => {
                    if (!isBookGroup) return 0;
                    const n = c.name.toLowerCase();
                    if (n === 'bookends' || n.includes('bookends')) return 1;
                    if (n.startsWith("children's book")) return n.includes('bangla') ? 2 : 3;
                    if (n.startsWith('non-fiction') || n.includes('politics')) return 4;
                    return 5;
                };
                const children = (childMap.get(parent.id) || []).slice()
                    .sort((a, b) => childRank(a) - childRank(b) || sortKey(a.name).localeCompare(sortKey(b.name)));
                return { parent, children, icon: catGroupIcon(parent.name) };
            });
        }

        function getCategoryCounts() {
            const counts = new Map();
            (allItems || []).forEach(item => {
                if (item && item.category_name) {
                    counts.set(item.category_name, (counts.get(item.category_name) || 0) + 1);
                }
            });
            return { counts, total: (allItems || []).length };
        }

        function renderCategoryTrigger() {
            const trigger = document.getElementById('catTrigger');
            if (!trigger) return;
            const selected = activeFilter !== 'all' ? activeFilter : null;
            document.getElementById('catTriggerLabel').textContent = selected || 'All Categories';
            document.getElementById('catTriggerIcon').innerHTML = `<i class="fa-solid ${catTriggerIcon(selected)}"></i>`;
            trigger.classList.toggle('has-filter', !!selected);
            trigger.title = selected ? `Category: ${selected}` : 'Browse categories';
            document.getElementById('catReset').hidden = !selected;
        }

        function renderCategoryDropdown() {
            if (!document.getElementById('catPanel')) return;
            const { counts, total } = getCategoryCounts();
            const countLabel = document.getElementById('catCountLabel');
            const groupLabel = document.getElementById('catGroupLabel');
            if (countLabel) countLabel.textContent = String(terminalCategories.length);
            if (groupLabel) groupLabel.textContent = String(categoryTree.length);

            const allWrap = document.getElementById('catAllWrap');
            const body = document.getElementById('catListBody');
            const searchInput = document.getElementById('catSearchInput');
            const query = categoryQuery;
            const q = query.trim();
            const qLower = q.toLowerCase();

            const matches = (name, extraKeywords) => (String(name) + ' ' + (extraKeywords || '')).toLowerCase().includes(qLower);

            const allSelected = activeFilter === 'all';
            const allHTML = `
                <button type="button" class="cat-option is-all ${allSelected ? 'is-selected' : ''}" role="option" aria-selected="${allSelected}" data-category-name="all" tabindex="-1">
                    <span class="opt-ico"><i class="fa-solid fa-layer-group"></i></span>
                    <span class="opt-label">All Categories</span>
                    <span class="opt-count">${total}</span>
                    <span class="opt-check"><i class="fa-solid fa-check"></i></span>
                </button>`;

            const parentRowHTML = (group, queryText) => {
                const name = group.parent.name;
                const selected = activeFilter === name;
                const count = counts.get(name) || 0;
                return `
                    <button type="button" class="cat-option is-parent ${selected ? 'is-selected' : ''} ${count === 0 ? 'is-zero' : ''}" role="option" aria-selected="${selected}" data-category-name="${catEsc(name)}" tabindex="-1" title="${catEsc(name)}">
                        <span class="opt-ico"><i class="fa-solid ${group.icon}"></i></span>
                        <span class="opt-label">${catHighlight(name, queryText)}</span>
                        <span class="opt-count">${count}</span>
                        <span class="opt-check"><i class="fa-solid fa-check"></i></span>
                    </button>`;
            };

            const childRowHTML = (child, group, queryText) => {
                const name = child.name;
                const selected = activeFilter === name;
                const count = counts.get(name) || 0;
                return `
                    <button type="button" class="cat-option is-child ${selected ? 'is-selected' : ''} ${count === 0 ? 'is-zero' : ''}" role="option" aria-selected="${selected}" data-category-name="${catEsc(name)}" tabindex="-1" title="${catEsc(name)}">
                        <span class="opt-ico"><span class="opt-dot"></span></span>
                        <span class="opt-label">${catHighlight(name, queryText)}</span>
                        <span class="opt-count">${count}</span>
                        <span class="opt-check"><i class="fa-solid fa-check"></i></span>
                    </button>`;
            };

            const parentNameOf = name => {
                for (const g of categoryTree) {
                    if (g.children.some(ch => ch.name === name)) return g.parent.name;
                }
                return '';
            };

            const recentRowHTML = name => {
                const parentName = parentNameOf(name);
                const selected = activeFilter === name;
                return `
                    <button type="button" class="cat-option is-recent ${selected ? 'is-selected' : ''}" role="option" aria-selected="${selected}" data-category-name="${catEsc(name)}" data-recent="1" tabindex="-1" title="Show ${catEsc(name)} again">
                        <span class="opt-ico"><i class="fa-solid fa-clock-rotate-left"></i></span>
                        <span class="opt-label">${catEsc(name)}</span>
                        ${parentName ? `<span class="opt-trail" title="${catEsc(parentName)}">${catEsc(parentName)}</span>` : ''}
                        ${selected ? '<span class="opt-check"><i class="fa-solid fa-check"></i></span>' : '<i class="fa-solid fa-chevron-right opt-chev" aria-hidden="true"></i>'}
                    </button>`;
            };

            const validHistory = categoryHistory
                .filter((name, idx, arr) => arr.indexOf(name) === idx && terminalCategories.some(c => c.name === name))
                .slice(0, CATEGORY_HISTORY_SHOW);

            const recentSectionHTML = `
                <div class="cat-recent-section">
                    <div class="cat-section-head">
                        <span class="cat-section-title"><i class="fa-solid fa-clock-rotate-left"></i> Recent searches</span>
                        ${validHistory.length ? '<button class="cat-clear-history" type="button" id="catClearHistory">Clear</button>' : ''}
                    </div>
                    ${validHistory.length
                        ? validHistory.map(recentRowHTML).join('')
                        : '<div class="cat-recent-empty"><i class="fa-solid fa-clock-rotate-left"></i><span>No recent searches yet. Categories you search or open will appear here.</span></div>'}
                </div>`;

            const groups = [];

            if (!q) {
                allWrap.hidden = false;
                allWrap.classList.add('has-border');
                allWrap.innerHTML = allHTML;

                if (categoryTree.length === 0) {
                    body.innerHTML = recentSectionHTML + `
                        <div class="cat-no-results" role="status">
                            <div class="nr-ico"><i class="fa-solid fa-layer-group"></i></div>
                            <strong>No categories loaded</strong>
                            <p>Refresh the page to load the catalog categories.</p>
                        </div>`;
                    return;
                }

                categoryTree.forEach(group => {
                    groups.push(`<div class="cat-group">${parentRowHTML(group, '')}${group.children.map(ch => childRowHTML(ch, group, '')).join('')}</div>`);
                });
                body.innerHTML = recentSectionHTML + groups.join('');
            } else {
                allWrap.hidden = true;
                allWrap.classList.remove('has-border');
                allWrap.innerHTML = '';

                categoryTree.forEach(group => {
                    const groupMatch = matches(group.parent.name, catGroupKeywords(group.parent.name));
                    const matchedChildren = group.children.filter(ch => matches(ch.name, catChildKeywords(ch.name, group.parent.name)));
                    if (!groupMatch && matchedChildren.length === 0) return;

                    let inner = '';
                    if (groupMatch) {
                        inner += parentRowHTML(group, query);
                    } else {
                        inner += `<div class="cat-group-caption"><i class="fa-solid ${group.icon}"></i><span>${catEsc(group.parent.name)}</span></div>`;
                    }
                    inner += matchedChildren.map(ch => childRowHTML(ch, group, query)).join('');
                    groups.push(`<div class="cat-group">${inner}</div>`);
                });

                if (groups.length === 0) {
                    body.innerHTML = `
                        <div class="cat-no-results" role="status">
                            <div class="nr-ico"><i class="fa-solid fa-magnifying-glass"></i></div>
                            <strong>No categories found</strong>
                            <p>Nothing matches “${catEsc(q)}”. Try “books”, a publisher name, or “bookmark”.</p>
                            <button type="button" id="catNoResultsClear">Clear search</button>
                        </div>`;
                } else {
                    body.innerHTML = groups.join('');
                }
            }

            const options = visibleCategoryOptions();
            options.forEach((opt, idx) => { opt.id = `cat-option-${idx + 1}`; });

            if (searchInput) searchInput.setAttribute('aria-expanded', String(categoryPanelOpen));
            const clearSearchBtn = document.getElementById('catSearchClear');
            if (clearSearchBtn) clearSearchBtn.hidden = query.length === 0;

            if (categoryActiveIndex >= options.length) categoryActiveIndex = options.length - 1;
            applyCategoryActiveOption(false);
        }

        function visibleCategoryOptions() {
            return Array.from(document.querySelectorAll('#catPanel .cat-option'));
        }

        function applyCategoryActiveOption(scrollIntoView = true) {
            const options = visibleCategoryOptions();
            options.forEach((opt, idx) => opt.classList.toggle('is-focused', idx === categoryActiveIndex));
            const input = document.getElementById('catSearchInput');
            if (!input) return;

            if (categoryActiveIndex >= 0 && categoryActiveIndex < options.length) {
                const active = options[categoryActiveIndex];
                if (scrollIntoView) active.scrollIntoView({ block: 'nearest' });
                input.setAttribute('aria-activedescendant', active.id);
            } else {
                input.removeAttribute('aria-activedescendant');
            }
        }

        function openCategoryPanel() {
            if (categoryPanelOpen) return;
            const panel = document.getElementById('catPanel');
            const trigger = document.getElementById('catTrigger');
            const input = document.getElementById('catSearchInput');
            if (!panel || !trigger || !input) return;

            categoryPanelOpen = true;
            categoryQuery = '';
            categoryActiveIndex = -1;
            input.value = '';
            renderCategoryDropdown();

            panel.hidden = false;
            trigger.classList.add('is-open');
            trigger.setAttribute('aria-expanded', 'true');
            input.setAttribute('aria-expanded', 'true');
            input.focus({ preventScroll: true });
        }

        function closeCategoryPanel(focusTrigger = false) {
            if (!categoryPanelOpen) return;
            categoryPanelOpen = false;
            const panel = document.getElementById('catPanel');
            const trigger = document.getElementById('catTrigger');
            const input = document.getElementById('catSearchInput');
            if (panel) panel.hidden = true;
            if (trigger) {
                trigger.classList.remove('is-open');
                trigger.setAttribute('aria-expanded', 'false');
            }
            if (input) input.setAttribute('aria-expanded', 'false');
            if (focusTrigger && trigger) trigger.focus({ preventScroll: true });
        }

        function clearCategorySearch() {
            const input = document.getElementById('catSearchInput');
            if (!input) return;
            input.value = '';
            categoryQuery = '';
            categoryActiveIndex = -1;
            renderCategoryDropdown();
            input.focus({ preventScroll: true });
        }

        function setCategoryFilter(name, focusTrigger = false) {
            const chosen = (!name || name === 'all') ? 'all' : String(name);
            if (chosen !== 'all' && !terminalCategories.some(c => c.name === chosen)) return;

            activeFilter = chosen;
            if (chosen !== 'all') rememberCategory(chosen);

            renderCategoryTrigger();
            if (categoryPanelOpen) closeCategoryPanel(focusTrigger);
            else if (focusTrigger) {
                const trigger = document.getElementById('catTrigger');
                if (trigger) trigger.focus({ preventScroll: true });
            }
            applyFilter();
        }

        function initCategoryDropdown() {
            const trigger = document.getElementById('catTrigger');
            const panel = document.getElementById('catPanel');
            const input = document.getElementById('catSearchInput');
            if (!trigger || !panel || !input) return;

            renderCategoryTrigger();

            trigger.addEventListener('click', e => {
                e.stopPropagation();
                if (categoryPanelOpen) closeCategoryPanel();
                else openCategoryPanel();
            });

            trigger.addEventListener('keydown', e => {
                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    openCategoryPanel();
                }
            });

            input.addEventListener('input', () => {
                categoryQuery = input.value;
                const hasQuery = categoryQuery.trim().length > 0;
                categoryActiveIndex = hasQuery ? 0 : -1;
                renderCategoryDropdown();
                if (hasQuery) applyCategoryActiveOption(true);
            });

            input.addEventListener('keydown', e => {
                const options = visibleCategoryOptions();

                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    if (options.length === 0) return;
                    categoryActiveIndex = categoryActiveIndex < options.length - 1 ? categoryActiveIndex + 1 : options.length - 1;
                    applyCategoryActiveOption(true);
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    categoryActiveIndex = Math.max(-1, categoryActiveIndex - 1);
                    applyCategoryActiveOption(true);
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    if (options.length === 0) return;
                    const idx = (categoryActiveIndex >= 0 && categoryActiveIndex < options.length) ? categoryActiveIndex : 0;
                    setCategoryFilter(options[idx].dataset.categoryName, true);
                } else if (e.key === 'Escape') {
                    e.preventDefault();
                    closeCategoryPanel(true);
                } else if (e.key === 'Tab') {
                    closeCategoryPanel();
                }
            });

            panel.addEventListener('click', e => {
                const option = e.target.closest('.cat-option');
                if (option) {
                    setCategoryFilter(option.dataset.categoryName, true);
                    return;
                }
                if (e.target.closest('#catClearHistory')) {
                    categoryHistory = [];
                    saveCategoryHistory();
                    renderCategoryDropdown();
                    input.focus({ preventScroll: true });
                    return;
                }
                if (e.target.closest('#catNoResultsClear')) {
                    clearCategorySearch();
                }
            });

            document.getElementById('catSearchClear').addEventListener('click', clearCategorySearch);
            document.getElementById('catReset').addEventListener('click', () => setCategoryFilter('all', true));

            document.addEventListener('click', e => {
                if (!categoryPanelOpen) return;
                if (e.target.closest('#catDd')) return;
                closeCategoryPanel();
            });
        }

        async function loadTerminalCategories() {
            try {
                const res = await fetch('../../api/controllers/SupplierController.php?action=listCategories');
                const data = await res.json();
                if (data && data.success) {
                    terminalCategories = Array.isArray(data.categories) ? data.categories : [];
                    categoryTree = buildCategoryTree(terminalCategories);
                    renderCategoryDropdown();
                }
            } catch (e) {
                console.error("Categories loading error", e);
            }
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', init);
        } else {
            init();
        }
    </script>
</body>

</html>