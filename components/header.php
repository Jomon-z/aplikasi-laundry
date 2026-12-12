<?php
require_once __DIR__ . '/../koneksi.php';
cekLogin();
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laundry App - Sistem Pengelolaan Laundry</title>

    <!-- CSS Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Custom CSS Dashboard & Komponen -->
    <style>
        :root {
            --primary-color: #0284c7;
            --primary-hover: #0369a1;
            --sidebar-bg: #1e293b;
            --sidebar-active: #0284c7;
            --body-bg: #f8fafc;
            --card-border: #e2e8f0;
        }

        body { 
            background-color: var(--body-bg); 
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            min-height: 100vh;
            color: #1e293b;
        }

        /* Sidebar Styling */
        .sidebar { 
            width: 260px;
            height: 100vh;
            min-height: 100vh; 
            position: sticky;
            top: 0;
            align-self: flex-start;
            overflow-y: auto;
            background-color: var(--sidebar-bg); 
            box-shadow: 2px 0 10px rgba(0,0,0,0.04);
            flex-shrink: 0;
        }
        .sidebar a { 
            color: #94a3b8; 
            text-decoration: none; 
            padding: 10px 14px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.92rem;
            border-radius: 8px;
            transition: all 0.2s ease;
        }
        .sidebar a:hover { 
            color: #ffffff; 
            background-color: #334155; 
        }
        .sidebar a.active { 
            color: #ffffff; 
            background-color: var(--sidebar-active); 
            font-weight: 600;
        }
        .main-content { 
            flex-grow: 1; 
            padding: 28px 34px; 
            min-width: 0;
        }

        .customer-mode-panels {
            display: grid;
            min-height: 190px;
        }
        .customer-mode-panel {
            grid-area: 1 / 1;
            align-self: start;
            visibility: visible;
            opacity: 1;
            transform: translateY(0);
            transition: opacity 180ms ease, transform 180ms ease, visibility 0s linear;
        }
        .customer-mode-panel.is-inactive {
            visibility: hidden;
            opacity: 0;
            pointer-events: none;
            transform: translateY(6px);
            transition: opacity 180ms ease, transform 180ms ease, visibility 0s linear 180ms;
        }
        @media (prefers-reduced-motion: reduce) {
            .customer-mode-panel,
            .customer-mode-panel.is-inactive {
                transition: none;
                transform: none;
            }
        }

        .delete-confirmation-modal {
            border: 2px solid #ef4444;
            animation: delete-confirmation-pulse 1s ease-in-out infinite;
        }
        @keyframes delete-confirmation-pulse {
            0%, 100% {
                border-color: #ef4444;
                box-shadow: 0 0 12px rgba(239, 68, 68, 0.35), 0 0 28px rgba(239, 68, 68, 0.18);
            }
            50% {
                border-color: #ff0000;
                box-shadow: 0 0 20px rgba(255, 0, 0, 0.8), 0 0 42px rgba(255, 0, 0, 0.4);
            }
        }
        @media (prefers-reduced-motion: reduce) {
            .delete-confirmation-modal {
                animation: none;
                border-color: #ef4444;
                box-shadow: 0 0 14px rgba(239, 68, 68, 0.4);
            }
        }

        /* Card Container */
        .card {
            border: 1px solid var(--card-border);
            border-radius: 12px;
            background-color: #ffffff;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            overflow: hidden;
        }

        /* ======================================================== */
        /* STYLING FORM INPUT & SELECT: RAPI, TEGAS & MENYATU      */
        /* ======================================================== */
        .form-control, .form-select {
            border: 1.5px solid #94a3b8;
            border-radius: 8px;
            color: #0f172a;
            font-size: 0.95rem;
            font-weight: 500;
            background-color: #ffffff;
            padding: 0.6rem 0.85rem;
            transition: all 0.2s ease-in-out;
        }
        .form-control::placeholder {
            color: #64748b;
            opacity: 0.85;
            font-weight: 400;
        }
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.15);
            outline: none;
            background-color: #ffffff;
            z-index: 3;
        }
        .form-label {
            font-weight: 600;
            color: #1e293b;
            font-size: 0.92rem;
            margin-bottom: 0.4rem;
        }

        /* Seamless Input Group Styling */
        .input-group {
            border-radius: 8px;
        }
        .input-group > .input-group-text {
            border: 1.5px solid #94a3b8;
            background-color: #f8fafc;
            color: #475569;
            font-weight: 600;
            padding: 0.6rem 0.85rem;
        }
        .input-group > .form-control:not(:first-child),
        .input-group > .form-select:not(:first-child) {
            border-left: 1.5px solid #94a3b8;
        }
        .input-group > .btn {
            z-index: 2;
        }

        /* ======================================================== */
        /* MODERN PROFESSIONAL TABLE STYLING                        */
        /* ======================================================== */
        .table-modern {
            margin-bottom: 0;
        }
        .table-modern thead th {
            background-color: #1e293b;
            color: #ffffff;
            font-weight: 600;
            font-size: 0.84rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 14px 16px;
            border: none;
            vertical-align: middle;
        }
        .table-modern tbody td {
            padding: 13px 16px;
            vertical-align: middle;
            border-bottom: 1px solid #f1f5f9;
            color: #334155;
            font-size: 0.92rem;
        }
        .table-modern tbody tr:last-child td {
            border-bottom: none;
        }
        .table-modern tbody tr:hover {
            background-color: #f8fafc;
        }

        /* Soft Badges */
        .badge-member {
            background-color: #ecfdf5;
            color: #047857;
            border: 1px solid #a7f3d0;
            font-weight: 600;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.78rem;
        }
        .badge-non-member {
            background-color: #f1f5f9;
            color: #475569;
            border: 1px solid #cbd5e1;
            font-weight: 500;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.78rem;
        }

        /* ======================================================== */
        /* STYLING PRINT: TEPAT 1 HALAMAN TANPA SCROLLBAR / OVERFLOW */
        /* ======================================================== */
        @media print {
            @page {
                size: landscape;
                margin: 6mm 8mm;
            }
            html, body {
                background-color: #ffffff !important;
                color: #000000 !important;
                font-size: 9pt !important;
                width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .sidebar, .top-navbar, .no-print, .btn, .nav, button, form, .badge-credential, .alert {
                display: none !important;
            }
            .main-content {
                padding: 0 !important;
                margin: 0 !important;
                width: 100% !important;
                max-width: 100% !important;
                overflow: visible !important;
            }
            .card {
                border: none !important;
                box-shadow: none !important;
                background: transparent !important;
                margin-bottom: 5px !important;
            }
            .card-body {
                padding: 0 !important;
            }
            .table-responsive {
                overflow: visible !important;
                display: block !important;
                width: 100% !important;
            }
            table {
                width: 100% !important;
                border-collapse: collapse !important;
                font-size: 8.5pt !important;
                table-layout: auto !important;
            }
            table th, table td {
                padding: 3px 5px !important;
                border: 1px solid #222222 !important;
                color: #000000 !important;
                vertical-align: middle !important;
            }
            table thead th {
                background-color: #f1f5f9 !important;
                color: #000000 !important;
                font-weight: 700 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            tfoot td {
                background-color: #f8fafc !important;
                font-weight: 700 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            tr {
                page-break-inside: avoid !important;
                break-inside: avoid !important;
            }
            .tanda-tangan {
                page-break-inside: avoid !important;
                break-inside: avoid !important;
                margin-top: 15px !important;
            }
            .spasi-ttd {
                height: 40px !important;
            }
        }
    </style>    
</head>
<body class="d-flex">
    <?php if (!empty($_SESSION['flash_error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show shadow position-fixed top-0 end-0 m-3"
             role="alert" style="z-index: 1090; max-width: min(420px, calc(100vw - 2rem));">
            <i class="bi bi-shield-exclamation me-1"></i>
            <?= htmlspecialchars($_SESSION['flash_error'], ENT_QUOTES, 'UTF-8') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
        <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>
