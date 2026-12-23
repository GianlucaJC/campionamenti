<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Campionamenti microbiologici</title>
    @vite('resources/js/app.js')
    <style>
        @import url('https://fonts.bunny.net/css?family=ibm-plex-sans:300,400,500,600,700');

        :root {
            --bg: #f4efe8;
            --panel: #fff9f2;
            --ink: #1f2a30;
            --muted: #5f6a6f;
            --accent: #12706b;
            --accent-2: #d8702f;
            --line: #d6ccc1;
            --ok: #276749;
            --error: #b83232;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            font-family: 'IBM Plex Sans', sans-serif;
            color: var(--ink);
            background:
                radial-gradient(circle at 5% 10%, #e7d8c6 0, transparent 32%),
                radial-gradient(circle at 90% 0%, #e7efe2 0, transparent 35%),
                linear-gradient(180deg, #f7f1e7 0%, var(--bg) 100%);
            min-height: 100vh;
        }

        .wrap {
            width: min(1320px, 95vw);
            margin: 28px auto 48px;
        }

        .hero {
            border: 1px solid var(--line);
            background: linear-gradient(135deg, #fffaf4 0%, #f7efe5 60%, #eef6ee 100%);
            border-radius: 18px;
            padding: 24px;
            box-shadow: 0 14px 30px rgba(31, 42, 48, 0.08);
            animation: reveal 450ms ease-out;
        }

        .hero h1 {
            margin: 0;
            font-size: clamp(1.4rem, 1.8vw, 2rem);
            letter-spacing: 0.3px;
        }

        .hero p {
            margin: 10px 0 0;
            color: var(--muted);
            line-height: 1.4;
        }

        .hero-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 14px;
            flex-wrap: wrap;
        }

        .user-tools {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .user-pill {
            border: 1px solid #d9c7b0;
            color: #6f5b44;
            background: #f8f1e7;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 700;
            padding: 5px 10px;
            white-space: nowrap;
        }

        .logout-btn {
            border: 1px solid #b65d29;
            color: #fff;
            background: linear-gradient(120deg, #cd6b31, #b8571f);
            border-radius: 10px;
            padding: 8px 12px;
            font-size: 0.85rem;
            font-weight: 700;
            cursor: pointer;
        }

        .menu {
            margin-top: 16px;
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .menu-stack {
            margin-top: 16px;
            display: grid;
            gap: 10px;
        }

        .menu-admin-row {
            display: flex;
            gap: 10px;
            align-items: center;
            flex-wrap: wrap;
        }

        .menu-admin-label {
            font-size: 0.74rem;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: #8a735d;
            padding-right: 4px;
        }

        .menu-link {
            text-decoration: none;
            padding: 8px 12px;
            border-radius: 999px;
            border: 1px solid #c9baa8;
            background: #fff6ed;
            color: #5a4a3a;
            font-weight: 700;
            font-size: 0.86rem;
        }

        .menu-link.active {
            border-color: var(--accent);
            background: #e8f4f3;
            color: #114b47;
        }

        .env-switch {
            margin-top: 12px;
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .production-phase-switch {
            margin-bottom: 20px;
        }

        .session-phase-actions {
            position: sticky;
            top: 10px;
            z-index: 20;
            margin: 14px 0;
            padding: 10px 12px;
            border: 1px solid #9ccfca;
            border-radius: 8px;
            background: #f3fbfa;
            box-shadow: 0 3px 12px rgba(22, 92, 86, 0.16);
        }

        .production-phase-locked {
            opacity: 0.62;
            pointer-events: none;
        }

        .env-link {
            text-decoration: none;
            padding: 7px 11px;
            border-radius: 9px;
            border: 1px solid #d4c9ba;
            color: #6a5b49;
            background: #fff;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .env-link.active {
            border-color: #1f7a75;
            color: #0f5a56;
            background: #eef9f8;
        }

        .env-link[aria-disabled="true"] {
            color: #9b8d7f;
            background: #f5f0e9;
            cursor: not-allowed;
        }

        .status {
            margin-top: 14px;
            color: var(--ok);
            font-weight: 600;
        }

        .errors {
            margin-top: 14px;
            color: var(--error);
            font-weight: 600;
        }

        .section-list {
            margin-top: 20px;
            display: grid;
            gap: 14px;
        }

        details.section {
            border: 1px solid var(--line);
            border-radius: 16px;
            background: var(--panel);
            overflow: clip;
            box-shadow: 0 8px 18px rgba(31, 42, 48, 0.07);
        }

        details.section[open] {
            border-color: #bfb09f;
        }

        summary {
            list-style: none;
            cursor: pointer;
            padding: 16px 18px;
            background: linear-gradient(90deg, #fff6eb 0%, #f3f8f2 100%);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
        }

        summary::-webkit-details-marker { display: none; }

        .section-title {
            margin: 0;
            font-weight: 700;
            font-size: 1.04rem;
        }

        .section-desc {
            margin: 4px 0 0;
            font-size: 0.9rem;
            color: var(--muted);
        }

        .badge {
            border: 1px solid var(--accent);
            color: var(--accent);
            font-size: 0.76rem;
            font-weight: 700;
            border-radius: 999px;
            padding: 4px 10px;
            white-space: nowrap;
            background: #f2fbfa;
        }

        .badge.soft {
            border-color: #d9c7b0;
            color: #6f5b44;
            background: #f8f1e7;
        }

        .section-body {
            padding: 16px;
        }

        .operator-section-panel {
            border: 1px solid var(--line);
            border-radius: 16px;
            background: var(--panel);
            box-shadow: 0 8px 18px rgba(31, 42, 48, 0.07);
        }

        .operator-section-panel[hidden] {
            display: none;
        }

        .department-image {
            margin: 0 0 16px;
            border: 1px solid var(--line);
            border-radius: 10px;
            background: #fff;
            overflow: hidden;
        }

        .department-image summary {
            padding: 10px 12px;
            font-size: 0.9rem;
            font-weight: 600;
        }

        .department-image img {
            display: block;
            width: min(100%, 720px);
            max-height: 360px;
            object-fit: cover;
            margin: 12px;
        }

        .meta-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(140px, 1fr));
            gap: 10px;
            margin-bottom: 14px;
        }

        .operator-session-form {
            display: grid;
            gap: 12px;
            margin-top: 12px;
        }

        .operator-session-fields {
            display: grid;
            grid-template-columns: repeat(2, minmax(180px, 1fr));
            gap: 10px;
        }

        .operator-session-strip {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
            padding: 10px 12px;
            border: 1px solid #b8d2cb;
            background: #eef9f8;
            border-radius: 8px;
        }

        .operator-session-strip .field label {
            color: var(--muted);
            font-weight: 700;
        }

        .operator-reading-table table {
            min-width: 0;
        }

        .session-water-media-grid {
            grid-column: 1 / -1;
            display: grid;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: 10px;
        }

        .water-wizard {
            margin-bottom: 14px;
            border: 1px solid #b8d2cb;
            border-radius: 8px;
            background: #f3faf8;
            padding: 12px;
        }

        .water-wizard-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .water-wizard-title {
            margin: 0;
            font-size: 0.95rem;
            font-weight: 700;
        }

        .water-step-indicator {
            color: #0f5a56;
            font-size: 0.82rem;
            font-weight: 700;
        }

        .water-sampling-sheet {
            border: 1px solid #b7aaa0;
            border-radius: 8px;
            background: #fff;
            margin-bottom: 14px;
            overflow: hidden;
        }

        .water-sheet-title {
            margin: 0;
            background: #f1e7dc;
            border-bottom: 1px solid #b7aaa0;
            font-size: 0.92rem;
            font-weight: 700;
            padding: 10px 12px;
        }

        .water-sheet-header {
            display: grid;
            grid-template-columns: repeat(4, minmax(140px, 1fr));
            gap: 0;
            border-bottom: 1px solid #d9cec2;
        }

        .water-sheet-header .field {
            border-right: 1px solid #d9cec2;
            padding: 10px;
        }

        .water-sheet-header .field:last-child {
            border-right: 0;
        }

        .water-media-sheet {
            display: grid;
            grid-template-columns: 150px repeat(4, minmax(150px, 1fr));
            overflow-x: auto;
        }

        .water-media-cell {
            border-right: 1px solid #d9cec2;
            border-bottom: 1px solid #d9cec2;
            min-width: 150px;
            padding: 8px;
        }

        .water-media-cell:nth-child(5n) {
            border-right: 0;
        }

        .water-media-label {
            align-items: center;
            background: #fbf6f0;
            color: #5f554a;
            display: flex;
            font-size: 0.78rem;
            font-weight: 700;
        }

        .water-media-heading {
            background: #f6ede2;
            font-size: 0.8rem;
            font-weight: 700;
            min-height: 66px;
        }

        .water-media-fixed {
            color: #4d625e;
            font-size: 0.82rem;
            font-weight: 600;
        }

        .water-signature-row {
            display: grid;
            grid-template-columns: repeat(3, minmax(160px, 1fr));
            gap: 10px;
            padding: 10px;
        }

        .water-point-list {
            display: grid;
            gap: 8px;
        }

        .water-point-card {
            width: 100%;
            border: 1px solid #d6c8b6;
            border-radius: 8px;
            background: #fff;
            color: var(--ink);
            cursor: pointer;
            display: grid;
            grid-template-columns: minmax(190px, 1.5fr) repeat(5, minmax(90px, 1fr));
            gap: 10px;
            padding: 12px;
            text-align: left;
        }

        .water-point-card:hover,
        .water-point-card:focus-visible {
            border-color: var(--accent);
            outline: 2px solid #b9dfda;
            outline-offset: 2px;
        }

        .water-point-name,
        .water-point-summary {
            display: grid;
            gap: 3px;
        }

        .water-point-name strong {
            font-size: 0.9rem;
        }

        .water-point-summary span:first-child {
            color: var(--muted);
            font-size: 0.72rem;
            font-weight: 600;
        }

        .water-point-summary span:last-child {
            font-size: 0.82rem;
            font-weight: 700;
        }

        dialog.water-point-dialog {
            width: min(760px, calc(100vw - 24px));
            max-height: calc(100vh - 24px);
            border: 1px solid #b8d2cb;
            border-radius: 8px;
            color: var(--ink);
            padding: 0;
            box-shadow: 0 18px 48px rgba(31, 42, 48, 0.28);
        }

        dialog.water-point-dialog::backdrop {
            background: rgba(31, 42, 48, 0.48);
        }

        .water-dialog-body {
            display: grid;
            gap: 14px;
            max-height: calc(100vh - 24px);
            overflow-y: auto;
            padding: 18px;
        }

        .water-dialog-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
        }

        .water-dialog-head h3,
        .water-dialog-head p {
            margin: 0;
        }

        .water-result-group {
            border: 1px solid #ded3c6;
            border-radius: 8px;
            margin: 0;
            padding: 10px;
        }

        .water-result-group legend {
            padding: 0 5px;
            font-size: 0.84rem;
            font-weight: 700;
        }

        .water-modal-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(130px, 1fr));
            gap: 10px;
        }

        @media (max-width: 760px) {
            .water-sheet-header,
            .water-signature-row {
                grid-template-columns: 1fr;
            }

            .water-sheet-header .field {
                border-bottom: 1px solid #d9cec2;
                border-right: 0;
            }

            .water-point-card {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .water-point-name {
                grid-column: 1 / -1;
            }

            .water-modal-grid {
                grid-template-columns: 1fr;
            }
        }

        .field {
            display: grid;
            gap: 4px;
        }

        .field[hidden] {
            display: none !important;
        }

        .field label {
            font-size: 0.8rem;
            color: var(--muted);
        }

        input[type='text'],
        input[type='date'],
        input[type='time'],
        input[type='number'],
        select,
        textarea {
            width: 100%;
            border: 1px solid #cdbfae;
            border-radius: 9px;
            padding: 8px 10px;
            font: inherit;
            background: #fff;
            color: var(--ink);
        }

        textarea {
            min-height: 70px;
            resize: vertical;
        }

        .table-scroll .sampling-field-protected {
            background: #f0ece7;
            cursor: not-allowed;
        }

        .table-scroll {
            overflow-x: auto;
            border: 1px solid #d6c8b6;
            border-radius: 10px;
            background: #fff;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 980px;
        }

        th, td {
            border-bottom: 1px solid #ece0d3;
            padding: 8px;
            text-align: left;
            vertical-align: top;
            font-size: 0.88rem;
        }

        th {
            background: #f6ede2;
            color: #534f49;
            font-weight: 600;
            position: sticky;
            top: 0;
            z-index: 1;
        }

        tr:nth-child(even) td {
            background: #fcfaf7;
        }

        .kind {
            font-size: 0.75rem;
            font-weight: 600;
            color: #7e6d54;
            display: inline-block;
            margin-top: 4px;
        }

        .actions {
            margin-top: 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .hint {
            color: var(--muted);
            font-size: 0.84rem;
        }

        .archive-card,
        .trend-card {
            border: 1px solid var(--line);
            border-radius: 14px;
            background: #fffdf9;
            padding: 14px;
        }

        .archive-grid {
            display: grid;
            gap: 10px;
            margin-top: 12px;
        }

        .archive-filters {
            margin-top: 12px;
            border: 1px solid #ddd0c1;
            border-radius: 12px;
            background: #fff;
            padding: 10px;
            display: grid;
            gap: 10px;
        }

        .archive-filters-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(120px, 1fr));
            gap: 10px;
            align-items: end;
        }

        .archive-pagination {
            margin-top: 12px;
            border: 1px solid #ddd0c1;
            border-radius: 12px;
            background: #fff;
            padding: 10px;
        }

        .archive-pagination svg {
            width: 20px;
            height: 20px;
        }

        .archive-date-group {
            border: 1px solid #ddd0c1;
            border-radius: 12px;
            background: #fff;
            padding: 10px;
        }

        .archive-date-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 8px;
        }

        .archive-date-title {
            margin: 0;
            font-size: 1rem;
            font-weight: 700;
            color: #304149;
        }

        .archive-section-tags {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
            margin-top: 6px;
        }

        .archive-section-tag {
            background: #2f8f5f;
            color: #fff;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 700;
            padding: 3px 10px;
        }

        .archive-phase-status {
            border-radius: 999px;
            color: #fff;
            font-size: 0.75rem;
            font-weight: 700;
            padding: 3px 10px;
        }

        .archive-phase-status.waiting-first-reading { background: #c83f3a; }
        .archive-phase-status.waiting-second-reading { background: #d97920; }
        .archive-phase-status.waiting-responsible-signature { background: #b78b00; }
        .archive-phase-status.complete { background: #2f8f5f; }

        .archive-audit, .archive-water-analyses { margin-top: 10px; }
        .archive-audit > summary, .archive-water-analyses > summary {
            display: inline-flex;
            justify-content: flex-start;
            gap: 8px;
            font-size: 0.8rem;
        }
        .archive-audit > summary:focus-visible, .archive-water-analyses > summary:focus-visible {
            outline: 2px solid currentColor;
            outline-offset: 2px;
        }
        .archive-audit-content {
            max-height: 280px;
            overflow-y: auto;
            margin-top: 8px;
            padding: 10px;
            border: 1px solid var(--line);
            border-radius: 8px;
            display: grid;
            gap: 12px;
        }
        .archive-audit-content h4 { margin: 0 0 6px; font-size: 0.8rem; }
        .archive-audit-entries { display: grid; gap: 4px; }

        .archive-edit-button {
            display: inline-block;
            border-radius: 8px;
            padding: 8px 12px;
            font-weight: 700;
            color: #fff;
            background: var(--accent);
            text-decoration: none;
        }

        .archive-delete-link {
            color: #b83232;
            font-weight: 700;
        }

        .archive-item {
            border: 1px solid #e2d7ca;
            border-radius: 12px;
            background: #fff;
            padding: 10px;
            display: grid;
            gap: 5px;
        }

        .archive-item-sampled {
            border-color: #79aaa3;
            background: #f1faf7;
        }

        .archive-item-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .sampling-section-form .meta-grid,
        .sampling-section-form .water-sampling-sheet {
            display: none;
        }

        .archive-water-meta {
            margin-top: 8px;
            display: grid;
            grid-template-columns: repeat(3, minmax(180px, 1fr));
            gap: 8px;
        }

        .archive-water-meta .hint {
            display: block;
        }

        .archive-water-table {
            margin-top: 10px;
        }

        .archive-water-table th, .archive-water-table td { min-width: 100px; }
        .archive-water-table th:first-child, .archive-water-table td:first-child {
            min-width: 280px;
            width: 280px;
        }

        .trend-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(220px, 1fr));
            gap: 12px;
            margin-top: 12px;
        }

        .trend-filters {
            margin-top: 12px;
            border: 1px solid #d7cab9;
            border-radius: 10px;
            background: #fff;
            padding: 12px;
            display: grid;
            gap: 14px;
        }

        .trend-environments,
        .trend-points {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .trend-choice {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            border: 1px solid #d7cab9;
            border-radius: 8px;
            background: #fffdf9;
            padding: 7px 9px;
            color: #455458;
            font-size: 0.84rem;
            font-weight: 600;
        }

        details.trend-points-group {
            border: 1px solid #e5d8c8;
            border-radius: 8px;
            background: #fffdf9;
            overflow: hidden;
        }

        .trend-points-group > summary {
            padding: 9px 10px;
            background: #faf5ed;
        }

        .trend-points-group[open] > summary {
            border-bottom: 1px solid #eee2d3;
        }

        .trend-points-group .trend-points {
            padding: 10px;
        }

        .trend-points-title {
            color: #4d625f;
            font-size: 0.82rem;
            font-weight: 700;
        }

        .trend-selection-count {
            color: #6f5b44;
            font-size: 0.76rem;
            font-weight: 700;
            white-space: nowrap;
        }

        .trend-chart-wrap {
            position: relative;
            min-height: 420px;
            margin-top: 14px;
            border: 1px solid #d7cab9;
            border-radius: 10px;
            background: #fff;
            padding: 14px;
        }

        .trend-summary-table {
            margin-top: 14px;
            border: 1px solid #d7cab9;
            border-radius: 10px;
            background: #fff;
            overflow: hidden;
        }

        details.point-creator {
            border: 1px dashed #cabca9;
            border-radius: 10px;
            background: #fffefb;
            margin-bottom: 14px;
        }

        details.department-manager {
            border: 1px dashed #c5d2c4;
            border-radius: 10px;
            background: #f9fdf8;
            margin-bottom: 14px;
        }

        details.department-manager > summary,
        details.point-creator > summary {
            padding: 10px 12px;
            background: transparent;
            justify-content: flex-start;
            gap: 10px;
        }

        .creator-title {
            font-size: 0.9rem;
            font-weight: 700;
            color: #314447;
        }

        .creator-body {
            padding: 10px 12px 12px;
            border-top: 1px dashed #d9cab8;
        }

        .department-body {
            padding: 10px 12px 12px;
            border-top: 1px dashed #c5d2c4;
        }

        .creator-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(140px, 1fr));
            gap: 10px;
        }

        .water-analyses {
            grid-column: 1 / -1;
            display: flex;
            flex-wrap: wrap;
            gap: 8px 18px;
            margin: 0;
            padding: 8px;
            border: 1px solid #d7cab9;
            border-radius: 9px;
        }

        .water-analyses legend {
            font-size: 0.8rem;
            color: var(--muted);
        }

        .water-analyses label {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 0.8rem;
        }

        .department-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(140px, 1fr));
            gap: 10px;
        }

        .department-table {
            margin-top: 10px;
            border: 1px solid #dbe6d8;
            border-radius: 10px;
            background: #fff;
            overflow: clip;
        }

        .department-row {
            display: grid;
            grid-template-columns: 1.2fr 1fr 0.8fr auto auto auto;
            gap: 10px;
            padding: 10px;
            border-bottom: 1px solid #edf4eb;
            align-items: end;
        }

        .department-move {
            display: flex;
            gap: 6px;
        }

        .danger-btn {
            border: 1px solid #a73f33;
            background: #c64a3d;
            color: #fff;
        }

        .soft-btn {
            border: 1px solid #9e8a71;
            background: #f4ecdf;
            color: #5b4c3a;
        }

        .btn-small {
            padding: 8px 12px;
            border-radius: 8px;
            font-weight: 700;
            min-width: 44px;
        }

        .department-row:last-child {
            border-bottom: 0;
        }

        .department-row .field {
            margin: 0;
        }

        .group-row td {
            background: #eef7ef;
            font-weight: 700;
            color: #25452c;
            border-top: 1px solid #d4e8d6;
            border-bottom: 1px solid #d4e8d6;
        }

        .water-phase-panel {
            display: grid;
            grid-template-columns: minmax(220px, 280px) 1fr;
            gap: 14px;
            align-items: end;
            margin: 14px 0 10px;
        }

        .water-phase-panel .hint {
            margin: 0;
        }

        button {
            border: 0;
            border-radius: 10px;
            padding: 10px 18px;
            font: inherit;
            font-weight: 700;
            color: #fff;
            background: linear-gradient(135deg, var(--accent) 0%, #0f5b57 100%);
            cursor: pointer;
            box-shadow: 0 8px 16px rgba(18, 112, 107, 0.22);
        }

        button:hover {
            filter: brightness(1.04);
        }

        @keyframes reveal {
            from { opacity: 0; transform: translateY(8px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @media (max-width: 920px) {
            .meta-grid,
            .operator-session-fields,
            .operator-session-strip,
            .creator-grid,
            .department-grid,
            .trend-grid,
            .archive-filters-grid {
                grid-template-columns: repeat(1, minmax(140px, 1fr));
            }

            .water-phase-panel {
                grid-template-columns: 1fr;
                align-items: stretch;
            }

            .session-water-media-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .department-row {
                grid-template-columns: 1fr;
                align-items: stretch;
            }

            .actions {
                flex-direction: column;
                align-items: stretch;
            }

            button { width: 100%; }
        }
    </style>
</head>
<body data-server-time="{{ now()->format('H:i') }}">
<div class="wrap">
    <header class="hero">
        <div class="hero-top">
            <h1>Controlli microbiologici</h1>
            <div class="user-tools">
                @if (auth()->check())
                    <span class="user-pill">{{ auth()->user()->name }} ({{ auth()->user()->role }})</span>
                    <form action="{{ route('logout') }}" method="POST" style="margin:0;">
                        @csrf
                        <button class="logout-btn" type="submit">Logout</button>
                    </form>
                @endif
            </div>
        </div>

        <p>Entry point applicativo con menu funzioni e selezione ambiente di campionamento.</p>

        <div class="menu-stack">
            <nav class="menu" aria-label="Menu principale">
                @foreach ($menuItems as $menuItem)
                    <a
                        href="{{ route('monitoraggi.index', array_filter(['view' => $menuItem['key'], 'env' => $currentEnvironment, 'sub' => $currentSubEnvironment])) }}"
                        class="menu-link {{ $currentView === $menuItem['key'] ? 'active' : '' }}"
                    >
                        {{ $menuItem['label'] }}
                    </a>
                @endforeach
            </nav>

            @if (! empty($adminMenuItems))
                <div class="menu-admin-row">
                    <span class="menu-admin-label">Amministrazione</span>
                    <nav class="menu" aria-label="Menu amministrazione" style="margin-top: 0;">
                        @foreach ($adminMenuItems as $menuItem)
                            <a
                                href="{{ route('monitoraggi.index', array_filter(['view' => $menuItem['key'], 'env' => in_array($menuItem['key'], ['gestione-operatori', 'template-operatori']) ? 'operatori' : ($menuItem['key'] === 'template-produzione' ? 'produzione' : $currentEnvironment), 'sub' => in_array($menuItem['key'], ['gestione-operatori', 'template-produzione', 'template-operatori']) ? null : $currentSubEnvironment])) }}"
                                class="menu-link {{ $currentView === $menuItem['key'] ? 'active' : '' }}"
                            >
                                {{ $menuItem['label'] }}
                            </a>
                        @endforeach
                    </nav>
                </div>
            @endif
        </div>

        @if (! in_array($currentView, ['template-produzione', 'template-operatori']))
        <nav class="env-switch" aria-label="Selezione ambiente">
            @foreach ($availableEnvironments as $envCode)
                <a
                    href="{{ route('monitoraggi.index', ['view' => $currentView, 'env' => $envCode]) }}"
                    class="env-link {{ $currentEnvironment === $envCode ? 'active' : '' }}"
                >
                    {{ $environmentLabels[$envCode] ?? ucfirst(str_replace('_', ' ', $envCode)) }}
                </a>
            @endforeach
        </nav>
        @endif

        @if (! in_array($currentView, ['template-produzione', 'template-operatori']) && $availableSubEnvironments->isNotEmpty())
            <nav class="env-switch" aria-label="Selezione sotto-ambiente" style="margin-top: 10px;">
                @foreach ($availableSubEnvironments as $subCode => $subLabel)
                    <a
                        href="{{ route('monitoraggi.index', ['view' => $currentView, 'env' => $currentEnvironment, 'sub' => $subCode]) }}"
                        class="env-link {{ $currentSubEnvironment === $subCode ? 'active' : '' }}"
                    >
                        {{ $subLabel }}
                    </a>
                @endforeach
            </nav>
        @endif

        @if (session('status'))
            <div class="status">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="errors" role="alert">
                Verifica i dati inseriti: alcuni campi non sono validi.
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </header>

    <section class="section-list">
        @php
            $entrySections = $filteredSections;
            $sessionHeader = $samplingSession?->header ?? [];
            $operatorSections = $filteredSections;
            $storedOperatorSectionId = data_get($sessionHeader, 'operator_section', $editingCheck?->monitoring_section_id);
            $operatorSectionId = (int) request()->query('operator_section', $storedOperatorSectionId ?? $operatorSections->first()?->id ?? 0);
            if ($samplingSessionHeaderLocked && $storedOperatorSectionId) {
                $operatorSectionId = (int) $storedOperatorSectionId;
            }
            if (! $filteredSections->contains('id', $operatorSectionId)) {
                $operatorSectionId = (int) ($operatorSections->first()?->id ?? 0);
            }
            $entrySections = $currentEnvironment === 'operatori'
                ? $operatorSections->where('id', $operatorSectionId)->values()
                : $filteredSections;
            $sessionPhaseHasEditableSections = $entrySections->contains(function ($section) use ($productionPhase, $sessionChecksBySection, $samplingSession): bool {
                if ($samplingSession?->closed_at) {
                    return false;
                }
                $maximumReadings = max(1, (int) $section->departments->max('readings_count'));
                $readingNumber = preg_match('/^reading_([1-9][0-9]*)$/', $productionPhase, $matches)
                    ? (int) $matches[1]
                    : null;

                if ($readingNumber && $readingNumber > $maximumReadings) {
                    return false;
                }

                $sectionCheck = $sessionChecksBySection->get($section->id);
                if ($sectionCheck && ! $sectionCheck->sampling_session_id && $sectionCheck->phaseIsSigned('responsible')) {
                    return false;
                }
                $phaseState = $sectionCheck?->phaseStates->firstWhere('phase', $productionPhase);
                $phaseSigned = filled($phaseState?->signed_by_user_id);
                $phaseLocked = $sectionCheck
                    && $phaseSigned
                    && (! filled($phaseState?->reopened_at) || (int) $phaseState?->signed_by_user_id !== (int) auth()->id());

                return ! $phaseLocked;
            });
        @endphp
        @if ($currentView === 'nuovo' && auth()->user()?->isOperatore() && $currentEnvironment !== 'operatori')
            <article class="archive-card">
                    <h2 class="section-title" style="margin-bottom: 8px;">Intestazione sessione</h2>
                    <p class="hint">Questi dati saranno applicati a tutte le sezioni dell'ambiente {{ $environmentLabels[$currentEnvironment] ?? $currentEnvironment }}.</p>
                <form action="{{ route('monitoraggi.sessions.update', $samplingSessionId) }}" method="POST" class="meta-grid" style="margin-top: 12px;">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="sampling_session_id" value="{{ $samplingSessionId }}">
                    <input type="hidden" name="environment" value="{{ $currentEnvironment }}">
                    <input type="hidden" name="sub_environment" value="{{ $currentSubEnvironment }}">
                    <fieldset @disabled($samplingSessionHeaderLocked) style="display: contents;">
                            <div class="field"><label for="session_sampled_on">Data prelievo</label><input id="session_sampled_on" type="date" name="sampled_on" value="{{ old('sampled_on', data_get($sessionHeader, 'sampled_on', now()->toDateString())) }}" required></div>
                            <div class="field"><label for="session_incubation_started_on">Inizio incubazione</label><input id="session_incubation_started_on" type="date" name="incubation_started_on" value="{{ old('incubation_started_on', data_get($sessionHeader, 'incubation_started_on')) }}"></div>
                            @if ($currentEnvironment === 'acque')
                                <div class="field"><label for="session_incubation_finished_on">Fine incubazione</label><input id="session_incubation_finished_on" type="date" name="incubation_finished_on" value="{{ old('incubation_finished_on', data_get($sessionHeader, 'incubation_finished_on')) }}"></div>
                            @endif
                            <div class="field"><label for="session_operator_name">Firma campionatore</label><input id="session_operator_name" type="text" name="operator_name" value="{{ old('operator_name', data_get($sessionHeader, 'operator_name', auth()->user()?->name)) }}" maxlength="120"></div>
                            <div class="field"><label for="session_cq_operator_name">Operatore CQ</label><input id="session_cq_operator_name" type="text" name="cq_operator_name" value="{{ old('cq_operator_name', data_get($sessionHeader, 'cq_operator_name')) }}" maxlength="120"></div>
                            @if ($currentEnvironment === 'acque')
                                <div class="field"><label for="session_membrane_lot">Lotto membrana filtrante</label><input id="session_membrane_lot" type="text" name="membrane_lot" value="{{ old('membrane_lot', data_get($sessionHeader, 'membrane_lot')) }}" maxlength="120"></div>
                                <div class="field"><label for="session_bottle_sterilization_lot">Lotto sterilizzazione</label><input id="session_bottle_sterilization_lot" type="text" name="bottle_sterilization_lot" value="{{ old('bottle_sterilization_lot', data_get($sessionHeader, 'bottle_sterilization_lot')) }}" maxlength="120"></div>
                                <div class="session-water-media-grid">
                                    @foreach ([
                                        ['r2a_agar_lot', 'Lotto R2A', 'text'],
                                        ['r2a_agar_expires_on', 'Scadenza R2A', 'date'],
                                        ['coliform_agar_lot', 'Lotto Chr. coliform agar', 'text'],
                                        ['coliform_agar_expires_on', 'Scadenza Chr. coliform agar', 'date'],
                                        ['pseudomonas_cn_lot', 'Lotto Pseudomonas CN', 'text'],
                                        ['pseudomonas_cn_expires_on', 'Scadenza Pseudomonas CN', 'date'],
                                        ['slanetz_bartley_lot', 'Lotto Slanetz Bartley', 'text'],
                                        ['slanetz_bartley_expires_on', 'Scadenza Slanetz Bartley', 'date'],
                                    ] as [$field, $label, $type])
                                        <div class="field"><label for="session_{{ $field }}">{{ $label }}</label><input id="session_{{ $field }}" type="{{ $type }}" name="{{ $field }}" value="{{ old($field, data_get($sessionHeader, $field)) }}" @if ($type === 'text') maxlength="120" @endif></div>
                                    @endforeach
                                </div>
                            @else
                                <div class="field"><label for="session_media_lot">Lotto piastre</label><input id="session_media_lot" type="text" name="media_lot" value="{{ old('media_lot', data_get($sessionHeader, 'media_lot')) }}" maxlength="120"></div>
                                <div class="field"><label for="session_swab_lot">Lotto provette/swab</label><input id="session_swab_lot" type="text" name="swab_lot" value="{{ old('swab_lot', data_get($sessionHeader, 'swab_lot')) }}" maxlength="120"></div>
                                @if ($currentEnvironment === 'clean_room')
                                    <div class="field"><label for="session_product_batch">Lotto prodotto</label><input id="session_product_batch" type="text" name="product_batch" value="{{ old('product_batch', data_get($sessionHeader, 'product_batch')) }}" maxlength="120"></div>
                                @endif
                            @endif
                        @if (! $samplingSessionHeaderLocked)
                            <div class="field" style="align-self:end;"><button type="submit">Salva intestazione</button></div>
                        @endif
                    </fieldset>
                </form>
                @if ($samplingSessionHeaderLocked)
                    <p class="hint">Intestazione bloccata dopo la firma del campionamento. Rimane bloccata anche quando la sessione è chiusa.</p>
                @endif
            </article>
        @endif

        @if ($currentView === 'archivio')
            <article class="archive-card">
                <h2 class="section-title" style="margin-bottom: 8px;">Archivio campionamenti</h2>
                <p class="hint">Ambiente attivo: {{ $environmentLabels[$currentEnvironment] ?? $currentEnvironment }}. Ricerca su data campionamento e paginazione server-side.</p>

                <form method="GET" action="{{ route('monitoraggi.index') }}" class="archive-filters">
                    <input type="hidden" name="view" value="archivio">
                    <input type="hidden" name="env" value="{{ $currentEnvironment }}">
                    @if (filled($currentSubEnvironment))
                        <input type="hidden" name="sub" value="{{ $currentSubEnvironment }}">
                    @endif

                    <div class="archive-filters-grid">
                        <div class="field">
                            <label for="archive_from">Da data campionamento</label>
                            <input id="archive_from" type="date" name="archive_from" value="{{ $archiveFrom }}">
                        </div>
                        <div class="field">
                            <label for="archive_to">A data campionamento</label>
                            <input id="archive_to" type="date" name="archive_to" value="{{ $archiveTo }}">
                        </div>
                        <div class="field">
                            <label for="archive_per_page">Record per pagina</label>
                            <select id="archive_per_page" name="archive_per_page">
                                <option value="10" @selected((int) $archivePerPage === 10)>10</option>
                                <option value="20" @selected((int) $archivePerPage === 20)>20</option>
                                <option value="50" @selected((int) $archivePerPage === 50)>50</option>
                                <option value="100" @selected((int) $archivePerPage === 100)>100</option>
                            </select>
                        </div>
                        @if (auth()->user()?->isAdmin())
                            <div class="field">
                                <label for="archive_status">Stato</label>
                                <select id="archive_status" name="archive_status">
                                    <option value="active" @selected($archiveStatus === 'active')>Attivi</option>
                                    <option value="deleted" @selected($archiveStatus === 'deleted')>Eliminati</option>
                                </select>
                            </div>
                        @endif
                        <div class="field">
                            <button type="submit">Cerca</button>
                        </div>
                        @if ($currentEnvironment === 'produzione')
                            <div class="field">
                                <button type="submit" name="archive_readings_only" value="1">Inserisci letture</button>
                            </div>
                        @endif
                    </div>

                    <div class="actions" style="margin-top:0;">
                        <p class="hint">Intervallo date facoltativo. Vuoto = tutte le date disponibili.@if ($archiveReadingsOnly) Filtro letture attivo: campionamenti con almeno una firma mancante.@endif</p>
                        <a class="menu-link" href="{{ route('monitoraggi.index', array_filter(['view' => 'archivio', 'env' => $currentEnvironment, 'sub' => $currentSubEnvironment])) }}">Reset filtri</a>
                    </div>
                </form>

                <div class="archive-grid">
                    @forelse ($archiveChecksBySession as $dateChecks)
                        <div class="archive-date-group">
                            <div class="archive-date-head">
                                <h3 class="archive-date-title">{{ \Carbon\Carbon::parse($dateChecks->max('sampled_on'))->format('d-m-Y') }}</h3>
                                <span class="hint">{{ $dateChecks->count() }} {{ $currentEnvironment === 'operatori' ? 'registrazioni' : 'sezioni campionate' }} · {{ $dateChecks->sum('point_results_count') }} punti compilati</span>
                            </div>

                            @php
                                $dateSessions = $dateChecks->groupBy(fn ($check) => $check->sampling_session_id ?: 'legacy-'.$check->id);
                            @endphp
                            @foreach ($dateSessions as $sessionChecks)

                                @php
                                    $sessionCheck = $sessionChecks->first();
                                    $archiveSession = $sessionCheck->sampling_session_id ? $archiveSessions->get($sessionCheck->sampling_session_id) : null;
                                    $closureChecks = $sessionCheck->sampling_session_id
                                        ? $archiveSessionChecks->get($sessionCheck->sampling_session_id, collect())
                                        : collect([$sessionCheck]);
                                    $statusChecks = $closureChecks->filter(fn ($check) => $check->trashed() === $sessionCheck->trashed());
                                    $statuses = $statusChecks->map(fn ($check) => $check->archivePhaseStatus(! $check->sampling_session_id));
                                    $phaseStatus = $sessionCheck->sampling_session_id && ! $archiveSession
                                        ? ['waiting-first-reading', 'Sessione non trovata']
                                        : ($archiveSession?->closed_at
                                        ? ['complete', 'Chiuso']
                                        : ($statuses->first(fn ($status) => $status[0] === 'waiting-first-reading')
                                        ?? $statuses->first(fn ($status) => $status[0] === 'waiting-second-reading')
                                        ?? $statuses->first(fn ($status) => $status[0] === 'waiting-responsible-signature')
                                        ?? ['complete', 'Chiuso']));
                                @endphp
                            @if ($currentEnvironment !== 'acque')
                                <div class="archive-item archive-item-sampled" style="margin-top:8px;">
                                    <div class="archive-item-head">
                                        <strong>{{ $currentEnvironment === 'operatori'
                                            ? 'Registrazione reparto'
                                            : ($sessionCheck->sampling_session_id ? 'Sessione di campionamento' : 'Campionamento storico') }}</strong>
                                        <span class="badge">{{ $sessionChecks->sum('point_results_count') }} punti compilati</span>
                                        <span class="archive-phase-status {{ $phaseStatus[0] }}">{{ $phaseStatus[1] }}</span>
                                    </div>
                                    <span class="hint">{{ $currentEnvironment === 'operatori'
                                        ? 'ID registrazione: '.$sessionCheck->id
                                            : ($sessionCheck->sampling_session_id ? 'ID sessione: '.$sessionCheck->sampling_session_id : 'ID campionamento: '.$sessionCheck->id) }}</span>
                                    <div class="archive-section-tags">
                                        @foreach ($sessionChecks as $sectionCheck)
                                            <span class="archive-section-tag">{{ $sectionCheck->section?->name ?? 'Sezione rimossa' }}: {{ $sectionCheck->point_results_count }} punti</span>
                                        @endforeach
                                    </div>
                                    @include('monitoraggi.partials.archive-closure', ['check' => $sessionCheck])
                                    <span class="hint">Operatore: {{ $sessionCheck->operator_name ?: ($sessionCheck->author?->name ?: '-') }}</span>
                                    <span class="hint">Salvato il: {{ $sessionChecks->max('created_at')?->format('d-m-Y H:i') ?: '-' }}</span>
                                    @if (! $sessionCheck->trashed())
                                        <a class="archive-edit-button" href="{{ route('monitoraggi.index', array_filter(['view' => 'nuovo', 'env' => $currentEnvironment, 'sub' => $currentSubEnvironment, 'edit_check' => $sessionCheck->id, 'session' => $sessionCheck->sampling_session_id, 'operator_section' => $currentEnvironment === 'operatori' ? $sessionCheck->monitoring_section_id : null])) }}">Apri in modifica</a>
                                    @endif
                                    @php
                                        $sessionPdfSections = $sessionCheck->sampling_session_id
                                            ? $archiveSessionChecks->get($sessionCheck->sampling_session_id, collect())
                                                ->filter(fn ($check) => ! $check->trashed()
                                                    && $check->section
                                                    && (($check->section->environment ?: 'produzione') === 'produzione'))
                                                ->unique('monitoring_section_id')
                                                ->keyBy('monitoring_section_id')
                                            : collect();
                                    @endphp
                                    @if ($currentEnvironment === 'produzione' && $archiveSession && ! $sessionCheck->trashed() && $sessionPdfSections->isNotEmpty())
                                        <a class="archive-edit-button archive-pdf-button" href="{{ route('monitoraggi.sessions.production-pdf', $archiveSession) }}">Scarica PDF</a>
                                    @endif
                                    @if ($currentEnvironment === 'operatori')
                                        @foreach ($sessionChecks->filter(fn ($check) => ! $check->trashed() && $check->section?->environment === 'operatori') as $operatorCheck)
                                            <a class="archive-edit-button archive-pdf-button" href="{{ route('monitoraggi.checks.operator-pdf', $operatorCheck) }}">Scarica PDF{{ $sessionChecks->count() > 1 ? ' - '.$operatorCheck->section->name : '' }}</a>
                                        @endforeach
                                    @endif
                                    @if ($sessionCheck->trashed())
                                        @foreach ($sessionChecks as $sectionCheck)
                                            @include('monitoraggi.partials.archive-check-actions', ['check' => $sectionCheck, 'showSectionName' => $sessionChecks->count() > 1])
                                        @endforeach
                                    @else
                                        @include('monitoraggi.partials.archive-check-actions', ['check' => $sessionCheck, 'showSectionName' => false])
                                    @endif
                                </div>
                            @else
                            <div class="archive-item" style="margin-top:8px;">
                                <div class="archive-item-head">
                                    <strong>{{ $sessionCheck->sampling_session_id ? 'Sessione di campionamento' : 'Campionamento storico' }}</strong>
                                    <span class="archive-phase-status {{ $phaseStatus[0] }}">{{ $phaseStatus[1] }}</span>
                                </div>
                                <span class="hint">{{ $sessionCheck->sampling_session_id ? 'ID sessione: '.$sessionCheck->sampling_session_id : 'ID campionamento: '.$sessionCheck->id }}</span>
                                @include('monitoraggi.partials.archive-closure', ['check' => $sessionCheck])
                            <div class="archive-section-tags">
                                @foreach ($sessionChecks as $sessionCheck)
                                    <span class="archive-section-tag">{{ $sessionCheck->section?->name ?? 'Sezione rimossa' }}: {{ $sessionCheck->point_results_count }} punti</span>
                                @endforeach
                            </div>
                            @foreach ($sessionChecks as $check)
                                <div class="archive-item archive-item-sampled" style="margin-top:8px;">
                                    <div class="archive-item-head">
                                        <strong>
                                            @if (! $check->trashed())
                                                <a href="{{ route('monitoraggi.index', array_filter(['view' => 'nuovo', 'env' => $currentEnvironment, 'sub' => $currentSubEnvironment, 'edit_check' => $check->id, 'session' => $check->sampling_session_id])) }}" style="color: inherit; text-decoration: none;">
                                                    {{ $check->section?->name ?? 'Sezione rimossa' }}
                                                </a>
                                            @else
                                                {{ $check->section?->name ?? 'Sezione rimossa' }}
                                            @endif
                                        </strong>
                                        <span class="badge">{{ $check->point_results_count }} punti compilati</span>
                                    </div>
                                    @if ($check->trashed())
                                        <span class="badge soft">Eliminato</span>
                                    @endif
                                    @if ($currentEnvironment === 'acque')
                                        <span class="badge soft">Acque</span>
                                    @endif
                                    <span class="hint">Operatore: {{ $check->operator_name ?: ($check->author?->name ?: '-') }}</span>
                                    @if ($currentEnvironment === 'acque' && $check->sampled_time)
                                        <span class="hint">Ora prelievo: {{ substr((string) $check->sampled_time, 0, 5) }}</span>
                                    @endif
                                    <span class="hint">Salvato il: {{ optional($check->created_at)->format('d-m-Y H:i') ?: '-' }}</span>
                                    @if (! $check->trashed())
                                        <a class="archive-edit-button" href="{{ route('monitoraggi.index', array_filter(['view' => 'nuovo', 'env' => $currentEnvironment, 'sub' => $currentSubEnvironment, 'edit_check' => $check->id])) }}">Apri in modifica</a>
                                        <a class="archive-edit-button archive-pdf-button" href="{{ route('monitoraggi.checks.water-pdf', $check) }}">Scarica PDF</a>
                                    @endif

                                    @include('monitoraggi.partials.archive-check-actions', ['check' => $check, 'showSectionName' => false])

                                    @if ($currentEnvironment === 'acque')
                                        <div class="archive-water-meta">
                                            <span class="hint">Operatore CQ: {{ $check->cq_operator_name ?: '-' }}</span>
                                            <span class="hint">Firma inizio incubazione: {{ $check->incubation_started_signature ?: '-' }}</span>
                                            <span class="hint">Firma fine incubazione: {{ $check->incubation_finished_signature ?: '-' }}</span>
                                            <span class="hint">Membrana: {{ $check->membrane_lot ?: '-' }}</span>
                                            <span class="hint">Sterilizzazione flaconi: {{ $check->bottle_sterilization_lot ?: '-' }}</span>
                                            <span class="hint">R2A Agar: {{ $check->r2a_agar_lot ?: '-' }}</span>
                                            <span class="hint">Coliform Agar/TTC: {{ $check->coliform_agar_lot ?: '-' }}</span>
                                            <span class="hint">Pseudomonas CN: {{ $check->pseudomonas_cn_lot ?: '-' }}</span>
                                            <span class="hint">Slanetz Bartley: {{ $check->slanetz_bartley_lot ?: '-' }}</span>
                                        </div>

                                        @if ($check->pointResults->isNotEmpty())
                                            <details class="archive-water-analyses">
                                                <summary class="btn-small soft-btn">
                                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false">
                                                        <path d="M9 3h6M10 3v6L5 18a2 2 0 0 0 2 3h10a2 2 0 0 0 2-3l-5-9V3M8 15h8"/>
                                                    </svg>
                                                    <span>Visualizza analisi ({{ $check->pointResults->count() }} punti)</span>
                                                </summary>
                                            <div class="table-scroll archive-water-table">
                                                <table>
                                                    <thead>
                                                    <tr>
                                                        <th>Punto</th>
                                                        <th>Aerobi<br>UFC/piastra</th>
                                                        <th>Aerobi<br>UFC/ml</th>
                                                        <th>Coliformi<br>UFC/piastra</th>
                                                        <th>Coliformi<br>UFC confermate</th>
                                                        <th>Coliformi<br>UFC/100 ml</th>
                                                        <th>Pseudomonas<br>UFC/piastra</th>
                                                        <th>Pseudomonas<br>UFC confermate</th>
                                                        <th>Pseudomonas<br>UFC/100 ml</th>
                                                        <th>Enterococchi<br>UFC/piastra</th>
                                                        <th>Enterococchi<br>UFC confermate</th>
                                                        <th>Enterococchi<br>UFC/100 ml</th>
                                                        @foreach (\App\Models\SamplingPoint::WATER_MICROBIOLOGY as $analysis => $fields)
                                                            <th>{{ \App\Models\SamplingPoint::WATER_ANALYSES[$analysis] }}<br>UFC/ml</th>
                                                            <th>{{ \App\Models\SamplingPoint::WATER_ANALYSES[$analysis] }}<br>Fine incubazione</th>
                                                        @endforeach
                                                        <th>pH</th>
                                                        <th>Aspetto</th>
                                                        <th>Risultato finale</th>
                                                    </tr>
                                                    </thead>
                                                    <tbody>
                                                    @foreach ($check->pointResults->sortBy(fn ($result) => $result->point?->sort_order ?? 999999) as $pointResult)
                                                        <tr>
                                                            <td>{{ $pointResult->point?->title ?: 'Punto rimosso' }}</td>
                                                            <td>{{ $pointResult->aerobic_plate_cfu ?? '-' }}</td>
                                                            <td>{{ $pointResult->aerobic_cfu_per_ml ?? $pointResult->cfu_count ?? '-' }}</td>
                                                            <td>{{ $pointResult->coliform_plate_cfu ?? '-' }}</td>
                                                            <td>{{ $pointResult->coliform_confirmed_cfu ?? '-' }}</td>
                                                            <td>{{ $pointResult->coliform_cfu_per_100ml ?? '-' }}</td>
                                                            <td>{{ $pointResult->pseudomonas_plate_cfu ?? '-' }}</td>
                                                            <td>{{ $pointResult->pseudomonas_confirmed_cfu ?? '-' }}</td>
                                                            <td>{{ $pointResult->pseudomonas_cfu_per_100ml ?? '-' }}</td>
                                                            <td>{{ $pointResult->enterococci_plate_cfu ?? '-' }}</td>
                                                            <td>{{ $pointResult->enterococci_confirmed_cfu ?? '-' }}</td>
                                                            <td>{{ $pointResult->enterococci_cfu_per_100ml ?? '-' }}</td>
                                                            @foreach (\App\Models\SamplingPoint::WATER_MICROBIOLOGY as $fields)
                                                                <td>{{ data_get($pointResult, $fields['per_ml']) ?? '-' }}</td>
                                                                <td>{{ data_get($pointResult, $fields['date']) ? \Carbon\Carbon::parse(data_get($pointResult, $fields['date']))->format('d/m/Y') : '-' }}</td>
                                                            @endforeach
                                                            <td>{{ $pointResult->ph_value ?? '-' }}</td>
                                                            <td>{{ $pointResult->appearance_result === 'conforme' ? 'Conforme' : ($pointResult->appearance_result === 'non_conforme' ? 'Non conforme' : '-') }}</td>
                                                            <td>{{ $pointResult->final_result === 'conforme' ? 'Conforme' : ($pointResult->final_result === 'non_conforme' ? 'Non conforme' : '-') }}</td>
                                                        </tr>
                                                    @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                            </details>
                                        @endif
                                    @endif

                                </div>
                            @endforeach
                            </div>
                            @endif
                            @endforeach
                        </div>
                    @empty
                        <p class="hint">Nessun campionamento presente per l'ambiente selezionato.</p>
                    @endforelse
                </div>

                @if (method_exists($archiveChecks, 'links'))
                    <div class="archive-pagination">
                        {{ $archiveChecks->links() }}
                    </div>
                @endif
            </article>
        @endif

        @if ($currentView === 'trend' && auth()->user()?->isAdmin())
            <article class="trend-card">
                <h2 class="section-title" style="margin-bottom: 8px;">Trend campionamenti</h2>
                <p class="hint">Confronta i risultati dei punti selezionati nell'intervallo indicato. Ogni lettura o parametro e rappresentato come serie distinta.</p>

                <form method="GET" action="{{ route('monitoraggi.index') }}" class="trend-filters" data-trend-filter>
                    <input type="hidden" name="view" value="trend">
                    <div>
                        <span class="trend-points-title">Macro sezioni</span>
                        <div class="trend-environments" style="margin-top:7px;">
                            @foreach ($environmentLabels as $environment => $label)
                                <label class="trend-choice">
                                    <input type="checkbox" name="trend_environments[]" value="{{ $environment }}" @checked($trendEnvironments->contains($environment))>
                                    {{ $label }}
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="archive-filters-grid">
                        <div class="field">
                            <label for="trend_from">Da data</label>
                            <input id="trend_from" type="date" name="trend_from" value="{{ $trendFrom }}" required>
                        </div>
                        <div class="field">
                            <label for="trend_to">A data</label>
                            <input id="trend_to" type="date" name="trend_to" value="{{ $trendTo }}" required>
                        </div>
                        <div class="field">
                            <button type="submit">Aggiorna grafico</button>
                        </div>
                    </div>

                    <div>
                        <div class="actions" style="margin:0 0 7px;">
                            <span class="trend-points-title">Punti di campionamento</span>
                            @if ($trendAvailablePoints->isNotEmpty())
                                <button type="button" class="btn-small soft-btn" data-trend-select-all>Seleziona tutti</button>
                            @endif
                        </div>
                        @forelse ($trendAvailablePoints->groupBy(fn ($point) => $point->section?->environment ?: 'produzione') as $environment => $points)
                            @php
                                $selectedPointsInGroup = $points->filter(fn ($point) => $trendPointIds->contains($point->id))->count();
                            @endphp
                            <input type="hidden" name="trend_loaded_environments[]" value="{{ $environment }}">
                            <details class="trend-points-group" data-trend-points-group data-trend-environment="{{ $environment }}">
                                <summary>
                                    <span class="trend-points-title">{{ $environmentLabels[$environment] ?? ucfirst(str_replace('_', ' ', $environment)) }}</span>
                                    <span class="trend-selection-count" data-trend-selected-count>{{ $selectedPointsInGroup }} di {{ $points->count() }} selezionati</span>
                                </summary>
                                <div class="trend-points">
                                    @foreach ($points as $point)
                                        <label class="trend-choice">
                                            <input type="checkbox" name="trend_points[]" value="{{ $point->id }}" @checked($trendPointIds->contains($point->id))>
                                            {{ $point->section?->name }}: {{ $point->title }}
                                        </label>
                                    @endforeach
                                </div>
                            </details>
                        @empty
                            <p class="hint">Seleziona almeno una macro sezione e aggiorna per caricare i punti disponibili.</p>
                        @endforelse
                    </div>
                </form>

                @if (count($trendSeries['datasets']))
                    <div class="actions">
                        <span class="hint">{{ count($trendSeries['datasets']) }} serie su {{ count($trendSeries['labels']) }} date. Clicca una voce in legenda per mostrarla o nasconderla.</span>
                        <button type="button" class="btn-small" data-trend-export-pdf>Esporta PDF</button>
                    </div>
                    <div class="trend-chart-wrap" id="trend-chart" data-trend-chart-section tabindex="-1">
                        <canvas data-trend-chart aria-label="Grafico trend campionamenti"></canvas>
                    </div>
                    <div class="trend-summary-table table-scroll">
                        <table>
                            <thead>
                            <tr>
                                <th>Serie</th>
                                <th>Ultimo valore</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach ($trendSeries['datasets'] as $dataset)
                                <tr>
                                    <td>{{ $dataset['label'] }}</td>
                                    <td>{{ collect($dataset['data'])->filter(fn ($value) => $value !== null)->last() ?? '-' }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                    <script type="application/json" data-trend-series>@json($trendSeries)</script>
                @elseif ($trendPointIds->isNotEmpty())
                    <p class="hint" style="margin-top:14px;">Nessun valore numerico disponibile per i punti e l'intervallo selezionati.</p>
                @else
                    <p class="hint" style="margin-top:14px;">Seleziona uno o piu punti di campionamento e aggiorna il grafico.</p>
                @endif
            </article>
        @endif

        @if (in_array($currentView, ['template-produzione', 'template-operatori']) && auth()->user()?->isAdmin())
            @php
                $operatorTemplate = $currentView === 'template-operatori';
                $pdfRevisions = $operatorTemplate ? $operatorPdfRevisions : $productionPdfRevisions;
            @endphp
            <article class="archive-card">
                <h2 class="section-title">Template PDF {{ $operatorTemplate ? 'operatori' : 'produzione' }}</h2>
                <p class="hint">{{ $operatorTemplate ? 'Genera un modello vuoto con i punti del documento di riferimento.' : 'Genera un modello vuoto con i punti di produzione attivi.' }} Ogni revisione viene conservata senza modifiche, anche se i punti cambiano successivamente.</p>
                <form action="{{ route($operatorTemplate ? 'monitoraggi.operator-pdf-revisions.store' : 'monitoraggi.production-pdf-revisions.store') }}" method="POST" class="department-grid">
                    @csrf
                    <div class="field">
                        <label for="revision">Numero revisione</label>
                        <input id="revision" type="number" name="revision" min="0" max="4294967295" step="1" value="{{ old('revision') }}" required>
                    </div>
                    <div class="field">
                        <label for="revision_date">Data revisione</label>
                        <input id="revision_date" type="date" name="revision_date" value="{{ old('revision_date', now()->toDateString()) }}" required>
                    </div>
                    <div class="field" style="align-self:end;"><button type="submit">Genera e registra</button></div>
                </form>

                <h3>Revisioni archiviate</h3>
                <div class="table-scroll">
                    <table>
                        <thead><tr><th>Revisione</th><th>Data revisione</th><th>Registrata da</th><th>Registrata il</th><th>PDF</th></tr></thead>
                        <tbody>
                        @forelse ($pdfRevisions as $revision)
                            <tr>
                                <td>{{ $revision->revision }}</td>
                                <td>{{ \Carbon\Carbon::parse($revision->revision_date)->format('d/m/Y') }}</td>
                                <td>{{ $revision->created_by_name }}</td>
                                <td>{{ \Carbon\Carbon::parse($revision->created_at)->format('d/m/Y H:i') }}</td>
                                <td><a href="{{ route($operatorTemplate ? 'monitoraggi.operator-pdf-revisions.download' : 'monitoraggi.production-pdf-revisions.download', $revision->id) }}">Scarica PDF</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="5">Nessuna revisione registrata.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </article>
        @endif

        @if ($currentView === 'gestione-operatori' && auth()->user()?->isAdmin())
            @if ($currentEnvironment === 'operatori')
                @include('monitoraggi.partials.operator-catalog')
            @else
                <p class="hint">Le anagrafiche sono disponibili nell'ambiente Operatori.</p>
            @endif
        @endif

        @if ($currentView === 'gestione-sezioni' && auth()->user()?->isAdmin())
            <details class="section" open>
                <summary>
                    <div>
                        <p class="section-title">Gestione sezioni</p>
                        <p class="section-desc">Configura le sezioni nell'ambiente {{ $environmentLabels[$currentEnvironment] ?? $currentEnvironment }} e definiscine l'ordine di visualizzazione.</p>
                    </div>
                    <span class="badge soft">Admin</span>
                </summary>

                <div class="section-body">
                    <form action="{{ route('monitoraggi.sections.store') }}" method="POST">
                        @csrf
                        <input type="hidden" name="environment" value="{{ $currentEnvironment }}">
                        @if ($currentSubEnvironment)
                            <input type="hidden" name="sub_environment" value="{{ $currentSubEnvironment }}">
                        @endif
                        <div class="department-grid">
                            <div class="field">
                                <label for="new_section_name">Nome reparto</label>
                                <input id="new_section_name" type="text" name="name" maxlength="255" required placeholder="es. Reparto piastre">
                            </div>
                            <div class="field">
                                <label for="new_section_code">Codice sezione (opzionale)</label>
                                <input id="new_section_code" type="text" name="code" maxlength="255" placeholder="es. reparto-piastre">
                            </div>
                        </div>
                        <div class="actions" style="margin-top:10px;">
                            <p class="hint">Le nuove sezioni vengono aggiunte in fondo all'elenco.</p>
                            <button type="submit">Aggiungi sezione</button>
                        </div>
                    </form>

                    <div class="department-table">
                        @forelse ($entrySections as $section)
                            <form class="department-row" action="{{ route('monitoraggi.sections.update', $section) }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                @method('PATCH')

                                <div class="field">
                                    <label for="section_name_{{ $section->id }}">Nome reparto</label>
                                    <input id="section_name_{{ $section->id }}" type="text" name="name" maxlength="255" value="{{ $section->name }}" required>
                                </div>

                                <div class="field">
                                    <label for="section_code_{{ $section->id }}">Codice</label>
                                    <input id="section_code_{{ $section->id }}" type="text" name="code" maxlength="255" value="{{ $section->code }}">
                                </div>

                                @if (in_array($currentEnvironment, ['produzione', 'clean_room', 'acque'], true))
                                    <div class="field">
                                        <label for="section_images_{{ $section->id }}">{{ $currentEnvironment === 'produzione' ? 'Foto reparto' : ($currentEnvironment === 'clean_room' ? 'Foto clean room' : 'Foto sezione acque') }}</label>
                                        <input id="section_images_{{ $section->id }}" type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple>
                                        <span class="hint">Puoi selezionare più file. JPEG, PNG o WebP; massimo 5 MB per file.</span>
                                        @if ($section->image_path)
                                            <a href="{{ Storage::disk('public')->url($section->image_path) }}" target="_blank" rel="noopener">Visualizza foto attuale</a>
                                            <label>
                                                <input type="checkbox" name="remove_image" value="1">
                                                Rimuovi foto
                                            </label>
                                        @endif
                                        @foreach ($section->images as $sectionImage)
                                            <div>
                                                <a href="{{ Storage::disk('public')->url($sectionImage->image_path) }}" target="_blank" rel="noopener">Visualizza foto aggiuntiva {{ $loop->iteration }}</a>
                                                <label>
                                                    <input type="checkbox" name="remove_images[]" value="{{ $sectionImage->id }}">
                                                    Rimuovi foto
                                                </label>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif

                                <div class="department-move">
                                    <button type="submit" class="btn-small" title="Sposta su" name="direction" value="up" formaction="{{ route('monitoraggi.sections.move', $section) }}">↑</button>
                                    <button type="submit" class="btn-small" title="Sposta giu" name="direction" value="down" formaction="{{ route('monitoraggi.sections.move', $section) }}">↓</button>
                                    @if (! $section->is_active)
                                        <span class="badge soft">Oscurata</span>
                                    @endif
                                </div>

                                <button type="submit" class="btn-small">Salva sezione</button>
                            </form>
                        @empty
                            <div class="department-row">
                                <p class="hint" style="grid-column: 1 / -1; margin: 0;">Nessuna sezione configurata per questo ambiente.</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </details>
        @endif

        @if ($currentView === 'gestione-reparti' && auth()->user()?->isAdmin())
                <details class="section" open>
                    <summary>
                        <div>
                            <p class="section-title">Gestione tipi di punto per sezione</p>
                            <p class="section-desc">Configurazione tipi di punto nell'ambiente {{ $environmentLabels[$currentEnvironment] ?? $currentEnvironment }}.</p>
                        </div>
                        <span class="badge soft">Admin</span>
                    </summary>

                    <div class="section-body">
                        @foreach ($filteredSections as $section)
                            <details class="department-manager" open>
                                <summary>
                                    <span class="creator-title">
                                        {{ $section->name }}
                                        @if (! $section->is_active)
                                            <span class="badge soft">Oscurato per operatori</span>
                                        @endif
                                    </span>
                                </summary>
                                <div class="department-body">
                                    <form action="{{ route('monitoraggi.sections.visibility', $section) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <div class="actions" style="margin-bottom:10px;">
                                            <p class="hint">Oscurando la sezione, gli operatori non vedranno {{ $section->name }} ne i relativi tipi di punto e punti.</p>
                                            @if ($section->is_active)
                                                <button type="submit" class="btn-small soft-btn" name="visibility_action" value="hide">Oscura sezione</button>
                                            @else
                                                <button type="submit" class="btn-small" name="visibility_action" value="show">Riattiva sezione</button>
                                            @endif
                                        </div>
                                    </form>
                                    <form action="{{ route('monitoraggi.departments.store', $section) }}" method="POST">
                                        @csrf
                                        <div class="department-grid">
                                            <div class="field">
                                                <label for="new_department_name_global_{{ $section->id }}">Tipo di campionamento</label>
                                                <input id="new_department_name_global_{{ $section->id }}" type="text" name="name" maxlength="120" required placeholder="es. Laminar flow">
                                            </div>
                                            <div class="field">
                                                <label for="new_department_code_global_{{ $section->id }}">Codice tipo di campionamento (opzionale)</label>
                                                <input id="new_department_code_global_{{ $section->id }}" type="text" name="code" maxlength="50" placeholder="es. laminar">
                                            </div>
                                            <div class="field">
                                                <label for="new_department_readings_global_{{ $section->id }}">Numero letture</label>
                                                <input id="new_department_readings_global_{{ $section->id }}" type="number" name="readings_count" min="1" max="10" value="2" required>
                                            </div>
                                        </div>
                                        <div class="actions" style="margin-top:10px;">
                                            <p class="hint">I tipi di punto sono specifici della sezione corrente.</p>
                                            <button type="submit">Aggiungi tipo di punto</button>
                                        </div>
                                    </form>

                                    <div class="department-table">
                                        @forelse ($section->departments as $department)
                                            <form class="department-row" action="{{ route('monitoraggi.departments.update', [$section, $department]) }}" method="POST">
                                                @csrf
                                                @method('PATCH')

                                                <div class="field">
                                                    <label for="department_name_global_{{ $section->id }}_{{ $department->id }}">Tipo di campionamento</label>
                                                    <input id="department_name_global_{{ $section->id }}_{{ $department->id }}" type="text" name="name" maxlength="120" value="{{ $department->name }}" required @disabled($department->trashed())>
                                                </div>

                                                <div class="field">
                                                    <label for="department_code_global_{{ $section->id }}_{{ $department->id }}">Codice</label>
                                                    <input id="department_code_global_{{ $section->id }}_{{ $department->id }}" type="text" name="code" maxlength="50" value="{{ $department->code }}" @disabled($department->trashed())>
                                                </div>

                                                <div class="field">
                                                    <label for="department_readings_global_{{ $section->id }}_{{ $department->id }}">Numero letture</label>
                                                    <input id="department_readings_global_{{ $section->id }}_{{ $department->id }}" type="number" name="readings_count" min="1" max="10" value="{{ $department->readings_count }}" required @disabled($department->trashed())>
                                                </div>

                                                <div class="field">
                                                    <label for="department_active_global_{{ $section->id }}_{{ $department->id }}">Attivo</label>
                                                    <select id="department_active_global_{{ $section->id }}_{{ $department->id }}" name="is_active" @disabled($department->trashed())>
                                                        <option value="1" @selected($department->is_active)>Si</option>
                                                        <option value="0" @selected(! $department->is_active)>No</option>
                                                    </select>
                                                </div>

                                                <div class="department-move">
                                                    @if ($department->trashed())
                                                        <span class="badge soft">Eliminato</span>
                                                        <button type="submit" class="btn-small" formaction="{{ route('monitoraggi.departments.restore', [$section, $department]) }}">Ripristina</button>
                                                    @else
                                                        <button type="submit" class="btn-small" title="Sposta su" name="direction" value="up" formaction="{{ route('monitoraggi.departments.move', [$section, $department]) }}">↑</button>
                                                        <button type="submit" class="btn-small" title="Sposta giu" name="direction" value="down" formaction="{{ route('monitoraggi.departments.move', [$section, $department]) }}">↓</button>
                                                        @if ($department->is_active)
                                                            <button type="submit" class="btn-small soft-btn" name="quick_action" value="hide">Oscura per operatori</button>
                                                        @else
                                                            <button type="submit" class="btn-small soft-btn" name="quick_action" value="show">Riattiva</button>
                                                        @endif
                                                        <button type="submit" class="btn-small danger-btn" name="quick_action" value="delete" data-admin-confirm data-confirm-title="Eliminare il tipo di punto?" data-confirm-text="Il tipo di punto sara rimosso dai dati operativi e potra essere recuperato solo dal pulsante Ripristina.">Elimina (ripristinabile)</button>
                                                    @endif
                                                </div>

                                                @if (! $department->trashed())
                                                    <button type="submit" class="btn-small">Salva tipo di punto</button>
                                                @endif
                                            </form>
                                        @empty
                                            <div class="department-row">
                                                <p class="hint" style="grid-column: 1 / -1; margin: 0;">Nessun tipo di punto configurato per questa sezione.</p>
                                            </div>
                                        @endforelse
                                    </div>
                                </div>
                            </details>
                        @endforeach
                    </div>
                </details>
        @endif

        @if ($currentView === 'nuovo' || $currentView === 'gestione-punti')
            @if (auth()->user()?->isOperatore() && $currentView === 'nuovo' && in_array($currentEnvironment, ['produzione', 'clean_room'], true) && $samplingSession)
                <form id="session-phase-actions" action="{{ route('monitoraggi.sessions.phase.update', $samplingSession) }}" method="POST" class="actions session-phase-actions" data-session-phase-form data-session-has-editable-sections="{{ $sessionPhaseHasEditableSections ? 'true' : 'false' }}">
                    @csrf
                    <input type="hidden" name="entry_phase" value="{{ $productionPhase }}">
                    @if ($currentEnvironment === 'operatori')
                        <input type="hidden" name="operator_section" value="{{ $operatorSectionId }}">
                    @endif
                    <p class="hint">Salvataggio unico della fase per tutti i reparti della sessione.</p>
                    <div class="field" data-session-reopen-reason hidden>
                        <label for="session_reopening_reason">Motivazione riapertura</label>
                        <textarea id="session_reopening_reason" name="reopening_reason" maxlength="1000"></textarea>
                    </div>
                    @if ($productionPhase === 'sampling' && $samplingFieldLocksByCheck->isNotEmpty())
                        <div class="field">
                            <label for="sampling_correction_reason">Motivazione correzione dati salvati</label>
                            <textarea id="sampling_correction_reason" name="correction_reason" maxlength="1000">{{ old('correction_reason') }}</textarea>
                            <span class="hint">Per modificare un dato salvato, indica la motivazione e abilita le correzioni. Solo chi ha salvato il dato può modificarlo.</span>
                            <button type="button" class="soft-btn" data-enable-sampling-corrections>Abilita correzioni</button>
                        </div>
                    @endif
                    <button type="submit" data-session-save>Salva {{ $productionPhases[$productionPhase] }}</button>
                    <button type="submit" name="sign_phase" value="1" data-session-sign>Firma {{ $productionPhases[$productionPhase] }} per tutti</button>
                    <button type="submit" name="reopen_phase" value="1" data-session-reopen hidden>Riapri {{ $productionPhases[$productionPhase] }} per tutti</button>
                </form>
            @endif
            @forelse ($filteredSections as $section)
                @php
                    $groupedPoints = collect();
                    foreach ($section->departments as $department) {
                        $departmentPoints = $section->samplingPoints
                            ->where('monitoring_department_id', $department->id);

                        if ($departmentPoints->isNotEmpty()) {
                            $groupedPoints->put($department->name, $departmentPoints);
                        }
                    }

                    $unassignedPoints = $section->samplingPoints
                        ->filter(fn ($point) => ! $section->departments->contains('id', $point->monitoring_department_id));

                    if ($unassignedPoints->isNotEmpty()) {
                        $groupedPoints->put('Senza tipo di campionamento', $unassignedPoints);
                    }
                    if ($currentView === 'nuovo' && $currentEnvironment === 'operatori') {
                        $groupedPoints = collect(['Punti' => $groupedPoints->collapse()]);
                    }
                    $sectionMaximumReadings = max(1, (int) $section->departments->max('readings_count'));
                    $sectionProductionPhases = ['sampling' => 'Fase campionamento'];
                    foreach (range(1, $sectionMaximumReadings) as $readingNumber) {
                        $sectionProductionPhases["reading_{$readingNumber}"] = "Lettura {$readingNumber}";
                    }
                    $currentReadingNumber = preg_match('/^reading_([1-9][0-9]*)$/', $productionPhase, $readingMatches) ? (int) $readingMatches[1] : null;
                    $sectionSupportsProductionPhase = ! $currentReadingNumber || $currentReadingNumber <= $sectionMaximumReadings;
                    if ($currentReadingNumber) {
                        $groupedPoints = $groupedPoints->map(fn ($points) => $points->filter(
                            fn ($point) => $currentReadingNumber <= (int) ($point->department?->readings_count ?? 2)
                        ))->filter(fn ($points) => $points->isNotEmpty());
                    }
                    $sectionSampleKind = $section->samplingPoints
                        ->where('legacy_code', 'not like', 'NEG%')
                        ->pluck('sample_kind')
                        ->filter()
                        ->first() ?? $section->samplingPoints->pluck('sample_kind')->filter()->first();
                    $sectionCheck = $sessionChecksBySection->get($section->id);
                    $isEditingSection = filled($sectionCheck);
                    $headerCheck = $sectionCheck ?: ($samplingSession ? (object) $samplingSession->header : null);
                    $editingPointResults = $sectionCheck ? $sectionCheck->pointResults->keyBy('sampling_point_id') : collect();
                    $samplingLocks = $samplingFieldLocksByCheck->get($sectionCheck?->id, collect())
                        ->map(function ($lock) use ($editingPointResults) {
                            $value = data_get($editingPointResults->get($lock->sampling_point_id), $lock->field);
                            if ($value !== null && in_array($lock->field, ['sampled_at', 'exposure_ended_at'], true)) {
                                $value = substr((string) $value, 0, 5);
                            }
                            if ($value !== null && $lock->field === 'is_operational') {
                                $value = $value ? '1' : '0';
                            }
                            return ['point' => $lock->sampling_point_id, 'field' => $lock->field, 'owner' => $lock->saved_by_user_id, 'value' => $value];
                        })->values();
                    if ($currentReadingNumber) {
                        $groupedPoints = $groupedPoints->map(fn ($points) => $points->filter(
                            fn ($point) => $editingPointResults->has($point->id)
                        ))->filter(fn ($points) => $points->isNotEmpty());
                    }
                    $phaseStates = $sectionCheck ? $sectionCheck->phaseStates->keyBy('phase') : collect();
                    $checkClosed = $samplingSession?->closed_at
                        || ($sectionCheck && ! $sectionCheck->sampling_session_id && $sectionCheck->phaseIsSigned('responsible'));
                    $activePhaseState = $phaseStates->get($productionPhase);
                    $phaseSignerId = $activePhaseState?->signed_by_user_id;
                    $phaseReopenedAt = $activePhaseState?->reopened_at;
                    $phaseSigned = filled($phaseSignerId);
                    $productionPhaseReopenable = ! $checkClosed && $isEditingSection && $phaseSigned && ! filled($phaseReopenedAt) && (int) $phaseSignerId === (int) auth()->id();
                    $phaseSignerInitials = $activePhaseState?->signer?->name
                        ? collect(preg_split('/\s+/', trim($activePhaseState->signer->name)))
                            ->filter()
                            ->map(fn (string $namePart) => strtoupper(substr($namePart, 0, 1)))
                            ->join('')
                        : null;
                    $productionPhaseLocked = $checkClosed || ($isEditingSection && $phaseSigned && (! filled($phaseReopenedAt) || (int) $phaseSignerId !== (int) auth()->id()));
                    $isOperatorSectionPicker = $currentView === 'nuovo' && $currentEnvironment === 'operatori' && auth()->user()?->isOperatore();
                @endphp
                @if ($isOperatorSectionPicker)
                    <div class="operator-section-panel" data-operator-section-panel="{{ $section->id }}" @if ($operatorSectionId !== (int) $section->id) hidden @endif>
                @else
                    <details class="section" @if($isEditingSection) open @endif>
                        <summary>
                            <div>
                                <p class="section-title">{{ $section->name }}</p>
                                <p class="section-desc">{{ $section->description }}</p>
                            </div>
                            <div style="display:flex; gap:8px; flex-wrap:wrap; justify-content:flex-end;">
                                <span class="badge soft">{{ $section->departments->count() }} reparti</span>
                                <span class="badge">{{ $section->samplingPoints->count() }} punti</span>
                            </div>
                        </summary>
                @endif

                    <div class="section-body">
                        @if ($isOperatorSectionPicker)
                            @include('monitoraggi.partials.operator-session-header')
                        @endif

                        @if ($isOperatorSectionPicker)
                            <div class="env-switch production-phase-switch" aria-label="Fase di inserimento">
                                @foreach ($sectionProductionPhases as $phaseKey => $phaseLabel)
                                    @php($previousPhaseKey = $phaseKey === 'sampling' ? null : ($phaseKey === 'reading_1' ? 'sampling' : 'reading_'.((int) str_replace('reading_', '', $phaseKey) - 1)))
                                    @if (! $previousPhaseKey || filled($phaseStates->get($previousPhaseKey)?->signed_by_user_id))
                                        <a class="env-link @if ($productionPhase === $phaseKey) active @endif" href="{{ route('monitoraggi.index', array_filter(['view' => 'nuovo', 'env' => $currentEnvironment, 'phase' => $phaseKey, 'edit_check' => $isEditingSection ? $sectionCheck->id : null, 'session' => $samplingSessionId, 'operator_section' => $section->id])) }}">{{ $phaseLabel }}</a>
                                    @else
                                        <span class="env-link" aria-disabled="true">{{ $phaseLabel }}</span>
                                    @endif
                                @endforeach
                            </div>
                        @endif

                        @if ($currentView === 'nuovo' && auth()->user()?->isOperatore() && in_array($currentEnvironment, ['produzione', 'clean_room', 'acque'], true) && ($section->image_path || $section->images->isNotEmpty()))
                            @php($sectionImagePaths = collect([$section->image_path])->filter()->merge($section->images->pluck('image_path')))
                            <details class="department-image">
                                <summary>{{ $currentEnvironment === 'produzione' ? 'Visualizza foto reparto' : ($currentEnvironment === 'clean_room' ? 'Visualizza foto clean room' : 'Visualizza foto sezione acque') }}</summary>
                                @foreach ($sectionImagePaths as $sectionImagePath)
                                    <img src="{{ Storage::disk('public')->url($sectionImagePath) }}" alt="{{ $currentEnvironment === 'produzione' ? 'Foto del reparto' : ($currentEnvironment === 'clean_room' ? 'Foto della clean room' : 'Foto della sezione acque') }} {{ $section->name }}">
                                @endforeach
                            </details>
                        @endif

                        @if ($currentView === 'gestione-punti' && auth()->user()?->isAdmin())
                            <details class="point-creator">
                                <summary>
                                    <span class="creator-title">Definisci nuovo punto campionamento</span>
                                </summary>
                                <div class="creator-body">
                                    <form action="{{ route('monitoraggi.points.store', $section) }}" method="POST">
                                        @csrf
                                        <div class="creator-grid">
                                            <div class="field">
                                                <label for="new_legacy_{{ $section->id }}">ID legacy (opzionale)</label>
                                                <input id="new_legacy_{{ $section->id }}" type="text" name="legacy_code" maxlength="50" placeholder="es. 999">
                                            </div>
                                            <div class="field" style="grid-column: span 2;">
                                                <label for="new_title_{{ $section->id }}">Descrizione punto</label>
                                                <input id="new_title_{{ $section->id }}" type="text" name="title" maxlength="255" required placeholder="Nuovo punto campionamento">
                                            </div>
                                            <div class="field">
                                                <label for="new_department_{{ $section->id }}">Tipo di campionamento</label>
                                                <select id="new_department_{{ $section->id }}" name="monitoring_department_id" data-department-select data-section-id="{{ $section->id }}">
                                                    <option value="">Senza tipo di campionamento</option>
                                                    @foreach ($section->departments as $department)
                                                        @if ($department->is_active)
                                                            <option value="{{ $department->id }}">{{ $department->name }}</option>
                                                        @endif
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="field">
                                                <label for="new_area_{{ $section->id }}">{{ $currentEnvironment === 'acque' ? 'Locale (opzionale)' : 'Area dettagliata (opzionale)' }}</label>
                                                <input id="new_area_{{ $section->id }}" type="text" name="area_label" maxlength="255" placeholder="es. {{ $section->name }}">
                                            </div>
                                            <div class="field">
                                                <label for="new_alert_limit_{{ $section->id }}">Limite di allerta (opzionale)</label>
                                                <input id="new_alert_limit_{{ $section->id }}" type="text" name="alert_limit" maxlength="255">
                                            </div>
                                            <div class="field">
                                                <label for="new_action_limit_{{ $section->id }}">Limite di azione (opzionale)</label>
                                                <input id="new_action_limit_{{ $section->id }}" type="text" name="action_limit" maxlength="255">
                                            </div>
                                            @if ($currentEnvironment === 'acque')
                                                <fieldset class="water-analyses">
                                                    <legend>Analisi</legend>
                                                    @foreach (\App\Models\SamplingPoint::WATER_ANALYSES as $analysis => $label)
                                                        <label><input type="checkbox" name="water_analyses[]" value="{{ $analysis }}" checked> {{ $label }}</label>
                                                    @endforeach
                                                </fieldset>
                                            @else
                                            <div class="field">
                                                <label for="new_kind_{{ $section->id }}">Tipologia specifica</label>
                                                <select id="new_kind_{{ $section->id }}" name="sample_kind" data-sample-kind-select>
                                                    <option value="air_passive">Aria passiva</option>
                                                    <option value="air_active">Aria attiva</option>
                                                    <option value="surface_contact">Superficie contact plate</option>
                                                    <option value="surface_swab">Superficie swab</option>
                                                    <option value="water">Acqua</option>
                                                </select>
                                            </div>
                                            <div class="field" data-sample-setting="volume">
                                                <label for="new_volume_{{ $section->id }}">Volume standard (L)</label>
                                                <input id="new_volume_{{ $section->id }}" type="number" min="0" name="default_volume_liters" placeholder="1000">
                                            </div>
                                            <div class="field" data-sample-setting="exposure">
                                                <label for="new_exposure_{{ $section->id }}">Tempo di esposizione</label>
                                                <select id="new_exposure_{{ $section->id }}" name="default_exposure_hours">
                                                    <option value="">Seleziona</option>
                                                    <option value="3">3 ore</option>
                                                    <option value="4">4 ore</option>
                                                </select>
                                            </div>
                                            <div class="field">
                                                <label for="new_op_{{ $section->id }}">Richiede stato operativo</label>
                                                <select id="new_op_{{ $section->id }}" name="requires_operational_status">
                                                    <option value="1" selected>Si</option>
                                                    <option value="0">No</option>
                                                </select>
                                            </div>
                                            <div class="field">
                                                <label for="new_lot_{{ $section->id }}">Richiede lotto prodotto</label>
                                                <select id="new_lot_{{ $section->id }}" name="requires_product_lot">
                                                    <option value="1" selected>Si</option>
                                                    <option value="0">No</option>
                                                </select>
                                            </div>
                                            @endif
                                            <div class="field">
                                                <label for="new_pos_{{ $section->id }}">Posizione</label>
                                                <select id="new_pos_{{ $section->id }}" name="insert_position">
                                                    <option value="end" selected>In fondo</option>
                                                    <option value="before">Prima del punto selezionato</option>
                                                    <option value="after">Dopo il punto selezionato</option>
                                                </select>
                                            </div>
                                            <div class="field" style="grid-column: span 2;">
                                                <label for="new_anchor_{{ $section->id }}">Punto riferimento (per prima/dopo)</label>
                                                <select id="new_anchor_{{ $section->id }}" name="anchor_point_id" data-anchor-select data-section-id="{{ $section->id }}">
                                                    <option value="">Nessuno (usa in fondo)</option>
                                                    @foreach ($section->samplingPoints->where('is_active', true) as $point)
                                                        <option value="{{ $point->id }}" data-department-id="{{ $point->monitoring_department_id ?? '' }}">{{ $point->department?->name ?: 'Senza tipo di campionamento' }}: {{ $point->title }} {{ $sampleKindLabels[$point->sample_kind] ?? $point->sample_kind }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                        <div class="actions" style="margin-top:10px;">
                                            <p class="hint">Creazione nuovi punti direttamente da interfaccia.</p>
                                            <button type="submit">Aggiungi punto</button>
                                        </div>
                                    </form>

                                    <div class="department-table" style="margin-top: 16px;">
                                        @forelse ($section->samplingPoints as $point)
                                            <form class="department-row" action="{{ route('monitoraggi.points.update', [$section, $point]) }}" method="POST">
                                                @csrf
                                                @method('PATCH')

                                                <div class="field">
                                                    <label for="point_legacy_{{ $section->id }}_{{ $point->id }}">ID legacy</label>
                                                    <input id="point_legacy_{{ $section->id }}_{{ $point->id }}" type="text" name="legacy_code" maxlength="50" value="{{ $point->legacy_code }}">
                                                </div>

                                                <div class="field">
                                                    <label for="point_title_{{ $section->id }}_{{ $point->id }}">Descrizione</label>
                                                    <input id="point_title_{{ $section->id }}_{{ $point->id }}" type="text" name="title" maxlength="255" value="{{ $point->title }}" required>
                                                </div>

                                                <div class="field">
                                                    <label for="point_department_{{ $section->id }}_{{ $point->id }}">Tipo di campionamento</label>
                                                    <select id="point_department_{{ $section->id }}_{{ $point->id }}" name="monitoring_department_id">
                                                        <option value="">Senza tipo di campionamento</option>
                                                        @foreach ($section->departments as $department)
                                                            <option value="{{ $department->id }}" @selected((int) $point->monitoring_department_id === (int) $department->id)>
                                                                {{ $department->name }}@if (! $department->is_active) (inattivo) @endif
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>

                                                <div class="field">
                                                    <label for="point_area_{{ $section->id }}_{{ $point->id }}">{{ $currentEnvironment === 'acque' ? 'Locale' : 'Area' }}</label>
                                                    <input id="point_area_{{ $section->id }}_{{ $point->id }}" type="text" name="area_label" maxlength="255" value="{{ $point->area_label }}">
                                                </div>
                                                <div class="field">
                                                    <label for="point_alert_limit_{{ $section->id }}_{{ $point->id }}">Limite di allerta</label>
                                                    <input id="point_alert_limit_{{ $section->id }}_{{ $point->id }}" type="text" name="alert_limit" maxlength="255" value="{{ $point->alert_limit }}">
                                                </div>
                                                <div class="field">
                                                    <label for="point_action_limit_{{ $section->id }}_{{ $point->id }}">Limite di azione</label>
                                                    <input id="point_action_limit_{{ $section->id }}_{{ $point->id }}" type="text" name="action_limit" maxlength="255" value="{{ $point->action_limit }}">
                                                </div>

                                                <div class="field">
                                                    <label for="point_kind_{{ $section->id }}_{{ $point->id }}">Tipo</label>
                                                    <select id="point_kind_{{ $section->id }}_{{ $point->id }}" name="sample_kind" data-sample-kind-select>
                                                        <option value="air_passive" @selected($point->sample_kind === 'air_passive')>Aria passiva</option>
                                                        <option value="air_active" @selected($point->sample_kind === 'air_active')>Aria attiva</option>
                                                        <option value="surface_contact" @selected($point->sample_kind === 'surface_contact')>Superficie contact plate</option>
                                                        <option value="surface_swab" @selected($point->sample_kind === 'surface_swab')>Superficie swab</option>
                                                        <option value="water" @selected($point->sample_kind === 'water')>Acqua</option>
                                                    </select>
                                                </div>

                                                <div class="field" data-sample-setting="volume">
                                                    <label for="point_volume_{{ $section->id }}_{{ $point->id }}">Volume (L)</label>
                                                    <input id="point_volume_{{ $section->id }}_{{ $point->id }}" type="number" min="0" name="default_volume_liters" value="{{ $point->default_volume_liters }}">
                                                </div>
                                                <div class="field" data-sample-setting="exposure">
                                                    <label for="point_exposure_{{ $section->id }}_{{ $point->id }}">Tempo di esposizione</label>
                                                    <select id="point_exposure_{{ $section->id }}_{{ $point->id }}" name="default_exposure_hours">
                                                        <option value="">Seleziona</option>
                                                        <option value="3" @selected((int) $point->default_exposure_hours === 3)>3 ore</option>
                                                        <option value="4" @selected((int) $point->default_exposure_hours === 4)>4 ore</option>
                                                    </select>
                                                </div>

                                                @if ($currentEnvironment === 'acque')
                                                    <fieldset class="water-analyses">
                                                        <legend>Analisi</legend>
                                                        @foreach (\App\Models\SamplingPoint::WATER_ANALYSES as $analysis => $label)
                                                            <label><input type="checkbox" name="water_analyses[]" value="{{ $analysis }}" @checked(in_array($analysis, $point->waterAnalyses(), true))> {{ $label }}</label>
                                                        @endforeach
                                                    </fieldset>
                                                @else
                                                <div class="field">
                                                    <label for="point_operational_{{ $section->id }}_{{ $point->id }}">Richiede stato operativo</label>
                                                    <select id="point_operational_{{ $section->id }}_{{ $point->id }}" name="requires_operational_status">
                                                        <option value="1" @selected($point->requires_operational_status)>Si</option>
                                                        <option value="0" @selected(! $point->requires_operational_status)>No</option>
                                                    </select>
                                                </div>
                                                <div class="field">
                                                    <label for="point_product_lot_{{ $section->id }}_{{ $point->id }}">Richiede lotto prodotto</label>
                                                    <select id="point_product_lot_{{ $section->id }}_{{ $point->id }}" name="requires_product_lot">
                                                        <option value="1" @selected($point->requires_product_lot)>Si</option>
                                                        <option value="0" @selected(! $point->requires_product_lot)>No</option>
                                                    </select>
                                                </div>
                                                @endif

                                                <div class="field">
                                                    <label for="point_active_{{ $section->id }}_{{ $point->id }}">Attivo</label>
                                                    <select id="point_active_{{ $section->id }}_{{ $point->id }}" name="is_active">
                                                        <option value="1" @selected($point->is_active)>Si</option>
                                                        <option value="0" @selected(! $point->is_active)>No</option>
                                                    </select>
                                                </div>

                                                <div class="department-move">
                                                    <button type="submit" class="btn-small" title="Sposta su" name="direction" value="up" formaction="{{ route('monitoraggi.points.move', [$section, $point]) }}">↑</button>
                                                    <button type="submit" class="btn-small" title="Sposta giu" name="direction" value="down" formaction="{{ route('monitoraggi.points.move', [$section, $point]) }}">↓</button>
                                                </div>

                                                <div class="department-move">
                                                    @if ($point->is_active)
                                                        <button type="submit" class="btn-small soft-btn" name="quick_action" value="hide">Oscura</button>
                                                    @else
                                                        <button type="submit" class="btn-small soft-btn" name="quick_action" value="show">Riattiva</button>
                                                    @endif
                                                    <button type="submit" class="btn-small danger-btn" name="quick_action" value="delete" data-admin-confirm data-confirm-title="Eliminare il punto?" data-confirm-text="Se e presente nello storico verra solo oscurato.">Elimina</button>
                                                </div>

                                                <button type="submit" class="btn-small">Salva punto</button>
                                            </form>
                                        @empty
                                            <div class="department-row">
                                                <p class="hint" style="grid-column: 1 / -1; margin: 0;">Nessun punto configurato per questa sezione.</p>
                                            </div>
                                        @endforelse
                                    </div>
                                </div>
                            </details>
                        @endif

                        @if ($currentEnvironment === 'clean_room' && auth()->user()?->isOperatore() && $currentView === 'nuovo')
                            <form class="sampling-section-form" @if ($productionPhase === 'sampling') data-sampling-locks="{{ $samplingLocks->toJson() }}" @endif @if ($sectionSupportsProductionPhase && ! $productionPhaseLocked) data-batch-section-id="{{ $section->id }}" @endif @if ($sectionSupportsProductionPhase && $productionPhaseReopenable) data-batch-reopen-section-id="{{ $section->id }}" @endif action="{{ $isEditingSection ? route('monitoraggi.checks.update', [$section, $sectionCheck]) : route('monitoraggi.checks.store', $section) }}" method="POST">
                                @csrf
                                @if ($isEditingSection)
                                    @method('PATCH')
                                @endif

                                <input type="hidden" name="sampling_session_id" value="{{ $isEditingSection ? $sectionCheck->sampling_session_id : $samplingSessionId }}">

                                <input type="hidden" name="entry_phase" value="{{ $productionPhase }}">

                                <fieldset @disabled($checkClosed) style="display: contents;">
                                <div class="meta-grid">
                                    <div class="field">
                                        <label for="sampled_on_{{ $section->id }}">Data prelievo / inizio incubazione</label>
                                        <input id="sampled_on_{{ $section->id }}" type="date" name="sampled_on" value="{{ old('sampled_on', $headerCheck?->sampled_on ?: now()->toDateString()) }}" required>
                                    </div>
                                    <div class="field">
                                        <label for="operator_name_{{ $section->id }}">Operatore in clean room</label>
                                        <input id="operator_name_{{ $section->id }}" type="text" name="operator_name" value="{{ old('operator_name', $headerCheck?->operator_name) }}" maxlength="120">
                                    </div>
                                    <div class="field">
                                        <label for="cq_operator_name_{{ $section->id }}">Operatore CQ</label>
                                        <input id="cq_operator_name_{{ $section->id }}" type="text" name="cq_operator_name" value="{{ old('cq_operator_name', $headerCheck?->cq_operator_name) }}" maxlength="120">
                                    </div>
                                    <div class="field">
                                        <label for="product_lot_{{ $section->id }}">Lotto prodotto</label>
                                        <input id="product_lot_{{ $section->id }}" type="text" name="product_batch" value="{{ old('product_batch', $headerCheck?->product_batch) }}" maxlength="120">
                                    </div>
                                    @if ($sectionSampleKind === 'surface_swab')
                                        <div class="field">
                                            <label for="swab_lot_{{ $section->id }}">Lotto provette</label>
                                            <input id="swab_lot_{{ $section->id }}" type="text" name="swab_lot" value="{{ old('swab_lot', $headerCheck?->swab_lot) }}" maxlength="120">
                                        </div>
                                    @else
                                        <div class="field">
                                            <label for="media_lot_{{ $section->id }}">Lotto piastre</label>
                                            <input id="media_lot_{{ $section->id }}" type="text" name="media_lot" value="{{ old('media_lot', $headerCheck?->media_lot) }}" maxlength="120">
                                        </div>
                                    @endif
                                </div>

                                    <div class="env-switch production-phase-switch" aria-label="Fase di inserimento">
                                        @foreach ($sectionProductionPhases as $phaseKey => $phaseLabel)
                                            @php($previousPhaseKey = $phaseKey === 'sampling' ? null : ($phaseKey === 'reading_1' ? 'sampling' : 'reading_'.((int) str_replace('reading_', '', $phaseKey) - 1)))
                                            @if (! $previousPhaseKey || filled($phaseStates->get($previousPhaseKey)?->signed_by_user_id))
                                                <a class="env-link @if ($productionPhase === $phaseKey) active @endif" href="{{ route('monitoraggi.index', array_filter(['view' => 'nuovo', 'env' => 'clean_room', 'sub' => $currentSubEnvironment, 'phase' => $phaseKey, 'edit_check' => $isEditingSection ? $sectionCheck->id : null, 'session' => $samplingSessionId])) }}">{{ $phaseLabel }}</a>
                                            @else
                                                <span class="env-link" aria-disabled="true">{{ $phaseLabel }}</span>
                                            @endif
                                        @endforeach
                                    </div>

                                    <div class="table-scroll @if ($productionPhaseLocked) production-phase-locked @endif">
                                    <table>
                                        <thead>
                                            @if ($productionPhase === 'sampling' && $sectionSampleKind === 'air_passive')
                                            <tr>
                                                <th>ID legacy</th>
                                                <th>Locale / macchina</th>
                                                <th>Grado</th>
                                                <th>Ora apertura</th>
                                                <th>Ora chiusura</th>
                                            </tr>
                                        @elseif ($productionPhase === 'sampling')
                                            <tr>
                                                <th>ID legacy</th>
                                                <th>Locale / macchina</th>
                                                <th>Grado</th>
                                                <th>Ora campionamento</th>
                                            </tr>
                                        @elseif ($sectionSampleKind === 'surface_swab')
                                            <tr><th>ID legacy</th><th>Locale / macchina</th><th>Grado</th><th>Lettura {{ $currentReadingNumber }}</th><th>Limite di allerta</th><th>Limite di azione</th></tr>
                                        @else
                                            <tr><th>ID legacy</th><th>Locale / macchina</th><th>Grado</th><th>UFC lettura {{ $currentReadingNumber }}</th><th>Limite di allerta</th><th>Limite di azione</th></tr>
                                        @endif
                                        </thead>
                                        <tbody>
                                        @foreach ($groupedPoints as $departmentName => $points)
                                            @foreach ($points as $point)
                                                <tr>
                                                    <td>{{ $point->legacy_code ?: '-' }}</td>
                                                    <td>
                                                        {{ $point->title }}
                                                        <div class="kind">{{ $sampleKindLabels[$point->sample_kind] ?? $point->sample_kind }}</div>
                                                    </td>
                                                    <td>{{ $point->area_label ?: '-' }}</td>
                                                    @php($pointResult = $editingPointResults->get($point->id))
                                                    @php($pointReading = $currentReadingNumber && $pointResult ? $pointResult->readings->firstWhere('reading_number', $currentReadingNumber) : null)
                                                    @if ($productionPhase === 'sampling')
                                                        <td>
                                                            <input type="time" name="points[{{ $point->id }}][sampled_at]" value="{{ substr((string) old("points.{$point->id}.sampled_at", data_get($editingPointResults->get($point->id), 'sampled_at')), 0, 5) }}">
                                                        </td>
                                                    @endif
                                                    @if ($productionPhase === 'sampling' && $sectionSampleKind === 'air_passive')
                                                        <td>
                                                            <input type="time" name="points[{{ $point->id }}][exposure_ended_at]" value="{{ substr((string) old("points.{$point->id}.exposure_ended_at", data_get($editingPointResults->get($point->id), 'exposure_ended_at')), 0, 5) }}">
                                                        </td>
                                                    @elseif ($currentReadingNumber && $sectionSampleKind === 'surface_swab')
                                                        <td>
                                                            <select name="points[{{ $point->id }}][reading_growth_result]"><option value="">-</option><option value="growth" @selected(old("points.{$point->id}.reading_growth_result", $pointReading?->growth_result) === 'growth')>Crescita</option><option value="no_growth" @selected(old("points.{$point->id}.reading_growth_result", $pointReading?->growth_result) === 'no_growth')>Non crescita</option></select>
                                                        </td>
                                                    @elseif ($currentReadingNumber)
                                                        <td>
                                                            <input type="number" min="0" name="points[{{ $point->id }}][reading_cfu_count]" value="{{ old("points.{$point->id}.reading_cfu_count", $pointReading?->cfu_count) }}">
                                                        </td>
                                                    @endif
                                                    @if ($currentReadingNumber)
                                                        <td>{{ filled($point->alert_limit) ? $point->alert_limit : '-' }}</td>
                                                        <td>{{ filled($point->action_limit) ? $point->action_limit : '-' }}</td>
                                                    @endif
                                                </tr>
                                            @endforeach
                                        @endforeach
                                        </tbody>
                                    </table>
                                </div>

                                <div class="field @if ($productionPhaseLocked) production-phase-locked @endif" style="margin-top: 12px;">
                                    <label for="notes_{{ $section->id }}">Note sezione</label>
                                    <textarea id="notes_{{ $section->id }}" name="notes">{{ old('notes', $isEditingSection ? $sectionCheck->notes : null) }}</textarea>
                                </div>

                                @if ($productionPhaseLocked)
                                    <p class="hint" style="margin-top: 12px;">{{ $checkClosed ? 'Sezione chiusa: solo un admin puo riaprirla.' : ($productionPhaseReopenable ? 'Fase firmata e bloccata. Usa il comando di riapertura in alto.' : "Fase firmata e bloccata. Solo l'operatore che l'ha firmata puo riaprirla.") }}</p>
                                @endif
                                </fieldset>

                            </form>
                        @elseif (auth()->user()?->isOperatore() && $currentView === 'nuovo')
                            <form class="sampling-section-form" @if ($currentEnvironment === 'produzione' && $productionPhase === 'sampling') data-sampling-locks="{{ $samplingLocks->toJson() }}" @endif @if ($sectionSupportsProductionPhase && ! $productionPhaseLocked) data-batch-section-id="{{ $section->id }}" @endif @if ($sectionSupportsProductionPhase && $productionPhaseReopenable) data-batch-reopen-section-id="{{ $section->id }}" @endif action="{{ $isEditingSection ? route('monitoraggi.checks.update', [$section, $sectionCheck]) : route('monitoraggi.checks.store', $section) }}" method="POST">
                                @csrf
                                @if ($isEditingSection)
                                    @method('PATCH')
                                @endif

                                <input type="hidden" name="sampling_session_id" value="{{ $isEditingSection ? $sectionCheck->sampling_session_id : $samplingSessionId }}">

                                <fieldset @disabled($checkClosed) style="display: contents;">
                                @if (in_array($currentEnvironment, ['produzione', 'operatori'], true))
                                    <input type="hidden" name="entry_phase" value="{{ $productionPhase }}">
                                @endif
                                @if ($currentEnvironment === 'operatori')
                                    <input type="hidden" name="notes" value="">
                                @endif

                                @if ($currentEnvironment === 'acque')
                                    @include('monitoraggi.partials.water-sampling-sheet')
                                @elseif ($currentEnvironment !== 'operatori')
                                <div class="meta-grid">
                                    <div class="field">
                                        <label for="sampled_on_{{ $section->id }}">Data prelievo</label>
                                        <input id="sampled_on_{{ $section->id }}" type="date" name="sampled_on" value="{{ old('sampled_on', $headerCheck?->sampled_on ?: now()->toDateString()) }}" required>
                                    </div>
                                    @if ($currentEnvironment === 'acque')
                                        <div class="field">
                                            <label for="sampled_time_{{ $section->id }}">Ora prelievo</label>
                                            <input id="sampled_time_{{ $section->id }}" type="time" name="sampled_time" value="{{ old('sampled_time', $headerCheck?->sampled_time) }}">
                                        </div>
                                    @endif
                                    <div class="field" @if ($currentEnvironment === 'acque') data-water-step-content="results" @endif>
                                        <label for="incubation_started_on_{{ $section->id }}">Inizio incubazione</label>
                                        <input id="incubation_started_on_{{ $section->id }}" type="date" name="incubation_started_on" value="{{ old('incubation_started_on', $headerCheck?->incubation_started_on) }}">
                                    </div>
                                    @if (! in_array($currentEnvironment, ['produzione', 'operatori'], true))
                                        <div class="field" @if ($currentEnvironment === 'acque') data-water-step-content="results" @endif>
                                            <label for="first_reading_on_{{ $section->id }}">1a lettura</label>
                                            <input id="first_reading_on_{{ $section->id }}" type="date" name="first_reading_on" value="{{ old('first_reading_on', $headerCheck?->first_reading_on) }}">
                                        </div>
                                        <div class="field" @if ($currentEnvironment === 'acque') data-water-step-content="results" @endif>
                                            <label for="second_reading_on_{{ $section->id }}">2a lettura</label>
                                            <input id="second_reading_on_{{ $section->id }}" type="date" name="second_reading_on" value="{{ old('second_reading_on', $headerCheck?->second_reading_on) }}">
                                        </div>
                                    @endif
                                    <div class="field">
                                        <label for="operator_name_{{ $section->id }}">Firma campionatore</label>
                                        <input id="operator_name_{{ $section->id }}" type="text" name="operator_name" value="{{ old('operator_name', $headerCheck?->operator_name ?: auth()->user()?->name) }}" maxlength="120">
                                    </div>
                                    <div class="field" @if ($currentEnvironment === 'acque') data-water-step-content="results" @endif>
                                        <label for="cq_operator_name_{{ $section->id }}">Operatore CQ</label>
                                        <input id="cq_operator_name_{{ $section->id }}" type="text" name="cq_operator_name" value="{{ old('cq_operator_name', $headerCheck?->cq_operator_name) }}" maxlength="120">
                                    </div>
                                    @if ($currentEnvironment === 'acque')
                                        <div class="field" data-water-step-content="results">
                                            <label for="incubation_started_signature_{{ $section->id }}">Firma inizio incubazione</label>
                                            <input id="incubation_started_signature_{{ $section->id }}" type="text" name="incubation_started_signature" value="{{ old('incubation_started_signature', $isEditingSection ? $sectionCheck->incubation_started_signature : null) }}" maxlength="120">
                                        </div>
                                        <div class="field" data-water-step-content="results">
                                            <label for="incubation_finished_signature_{{ $section->id }}">Firma fine incubazione</label>
                                            <input id="incubation_finished_signature_{{ $section->id }}" type="text" name="incubation_finished_signature" value="{{ old('incubation_finished_signature', $isEditingSection ? $sectionCheck->incubation_finished_signature : null) }}" maxlength="120">
                                        </div>
                                        <div class="field" data-water-step-content="results">
                                            <label for="membrane_lot_{{ $section->id }}">Membrana filtrante lotto</label>
                                            <input id="membrane_lot_{{ $section->id }}" type="text" name="membrane_lot" value="{{ old('membrane_lot', $isEditingSection ? $sectionCheck->membrane_lot : null) }}" maxlength="120">
                                        </div>
                                        <div class="field" data-water-step-content="results">
                                            <label for="bottle_sterilization_lot_{{ $section->id }}">Lotto sterilizzazione flaconi</label>
                                            <input id="bottle_sterilization_lot_{{ $section->id }}" type="text" name="bottle_sterilization_lot" value="{{ old('bottle_sterilization_lot', $isEditingSection ? $sectionCheck->bottle_sterilization_lot : null) }}" maxlength="120">
                                        </div>
                                        <div class="field" data-water-step-content="results">
                                            <label for="r2a_agar_lot_{{ $section->id }}">R2A Agar Lotto</label>
                                            <input id="r2a_agar_lot_{{ $section->id }}" type="text" name="r2a_agar_lot" value="{{ old('r2a_agar_lot', $isEditingSection ? $sectionCheck->r2a_agar_lot : null) }}" maxlength="120">
                                        </div>
                                        <div class="field" data-water-step-content="results">
                                            <label for="coliform_agar_lot_{{ $section->id }}">Chromatic Coliform Agar ISO / TTC Lotto</label>
                                            <input id="coliform_agar_lot_{{ $section->id }}" type="text" name="coliform_agar_lot" value="{{ old('coliform_agar_lot', $isEditingSection ? $sectionCheck->coliform_agar_lot : null) }}" maxlength="120">
                                        </div>
                                        <div class="field" data-water-step-content="results">
                                            <label for="pseudomonas_cn_lot_{{ $section->id }}">Pseudomonas CN Agar Lotto</label>
                                            <input id="pseudomonas_cn_lot_{{ $section->id }}" type="text" name="pseudomonas_cn_lot" value="{{ old('pseudomonas_cn_lot', $isEditingSection ? $sectionCheck->pseudomonas_cn_lot : null) }}" maxlength="120">
                                        </div>
                                        <div class="field" data-water-step-content="results">
                                            <label for="slanetz_bartley_lot_{{ $section->id }}">Slanetz and Bartley Medium lotto</label>
                                            <input id="slanetz_bartley_lot_{{ $section->id }}" type="text" name="slanetz_bartley_lot" value="{{ old('slanetz_bartley_lot', $isEditingSection ? $sectionCheck->slanetz_bartley_lot : null) }}" maxlength="120">
                                        </div>
                                    @else
                                        <div class="field">
                                            <label for="media_lot_{{ $section->id }}">Lotto piastre</label>
                                            <input id="media_lot_{{ $section->id }}" type="text" name="media_lot" value="{{ old('media_lot', $headerCheck?->media_lot) }}" maxlength="120">
                                        </div>
                                        <div class="field">
                                            <label for="swab_lot_{{ $section->id }}">Lotto provette/swab</label>
                                            <input id="swab_lot_{{ $section->id }}" type="text" name="swab_lot" value="{{ old('swab_lot', $headerCheck?->swab_lot) }}" maxlength="120">
                                        </div>
                                    @endif
                                </div>
                                @endif

                                @if ($currentEnvironment === 'acque')
                                    <div class="water-wizard" data-water-wizard data-section-id="{{ $section->id }}">
                                        <div class="water-wizard-head">
                                            <div>
                                                <p class="water-wizard-title">Campionamento acqua</p>
                                                <p class="hint">Registra prima il prelievo e la firma del campionatore, poi completa terreni, incubazione e risultati dei punti.</p>
                                            </div>
                                            <span class="water-step-indicator" data-water-step-indicator>1 di 2</span>
                                        </div>
                                        <div class="actions">
                                            <button type="button" data-water-next>Continua ai punti</button>
                                            <button type="button" class="soft-btn" data-water-previous hidden>Modifica dati prelievo</button>
                                        </div>
                                    </div>
                                @endif

                                @if ($currentEnvironment === 'acque')
                                    <div class="water-point-list" data-water-step-content="results">
                                        @foreach ($groupedPoints as $departmentName => $points)
                                            <p class="kind">Tipo di campionamento: {{ $departmentName }}</p>
                                            @foreach ($points as $point)
                                                @php($pointResult = $editingPointResults->get($point->id))
                                                <button type="button" class="water-point-card" data-water-open="water_point_{{ $section->id }}_{{ $point->id }}">
                                                    <span class="water-point-name">
                                                        <strong>{{ $point->legacy_code ?: '-' }}</strong>
                                                        <span>{{ $point->title }}</span>
                                                    </span>
                                                    @foreach (\App\Models\SamplingPoint::WATER_MICROBIOLOGY as $analysis => $fields)
                                                        @if (in_array($analysis, $point->waterAnalyses(), true))
                                                            <span class="water-point-summary"><span>{{ \App\Models\SamplingPoint::WATER_ANALYSES[$analysis] }}</span><span data-water-summary="{{ $analysis }}">-</span></span>
                                                        @endif
                                                    @endforeach
                                                    <span class="water-point-summary"><span>Esito</span><span data-water-summary="final">-</span></span>
                                                </button>

                                                <dialog id="water_point_{{ $section->id }}_{{ $point->id }}" class="water-point-dialog" data-water-dialog data-point-id="{{ $point->id }}">
                                                    <div class="water-dialog-body">
                                                        <div class="water-dialog-head">
                                                            <div>
                                                                <h3>{{ $point->legacy_code ?: 'Punto' }} - {{ $point->title }}</h3>
                                                                <p class="hint">Inserisci i risultati riportati nel modulo di analisi acqua.</p>
                                                            </div>
                                                            <button type="button" class="soft-btn" data-water-close aria-label="Chiudi">Chiudi</button>
                                                        </div>

                                                        <div class="field">
                                                            <label for="water_analysis_{{ $section->id }}_{{ $point->id }}">Inserisci risultato analisi</label>
                                                            <select id="water_analysis_{{ $section->id }}_{{ $point->id }}" data-water-analysis-select>
                                                                <option value="">Seleziona analisi</option>
                                                                @foreach (\App\Models\SamplingPoint::WATER_ANALYSES as $analysis => $label)
                                                                    @if (in_array($analysis, $point->waterAnalyses(), true))
                                                                        <option value="{{ $analysis }}">{{ $label }}</option>
                                                                    @endif
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                        @if (in_array('appearance', $point->waterAnalyses(), true))
                                                            @php($appearance = old("points.{$point->id}.appearance_result", data_get($pointResult, 'appearance_result') ? [data_get($pointResult, 'appearance_result')] : []))
                                                            <fieldset class="water-result-group" data-water-analysis="appearance">
                                                                <legend>Aspetto</legend>
                                                                <input type="hidden" name="points[{{ $point->id }}][appearance_present]" value="1">
                                                                @foreach (['conforme' => 'Conforme', 'non_conforme' => 'Non conforme'] as $value => $label)
                                                                    <label><input type="checkbox" data-water-appearance data-water-result-input name="points[{{ $point->id }}][appearance_result][]" value="{{ $value }}" @checked(in_array($value, (array) $appearance, true))> {{ $label }}</label>
                                                                @endforeach
                                                            </fieldset>
                                                        @endif
                                                        @if (in_array('ph', $point->waterAnalyses(), true))
                                                            <fieldset class="water-result-group" data-water-analysis="ph">
                                                                <legend>pH</legend>
                                                                <div class="field">
                                                                    <label for="water_ph_{{ $section->id }}_{{ $point->id }}">pH</label>
                                                                    <input id="water_ph_{{ $section->id }}_{{ $point->id }}" type="number" min="0" step="0.1" data-water-result-input name="points[{{ $point->id }}][ph_value]" value="{{ old("points.{$point->id}.ph_value", data_get($pointResult, 'ph_value')) }}">
                                                                </div>
                                                            </fieldset>
                                                        @endif
                                                        @foreach (\App\Models\SamplingPoint::WATER_MICROBIOLOGY as $analysis => $fields)
                                                            @if (in_array($analysis, $point->waterAnalyses(), true))
                                                                <fieldset class="water-result-group" data-water-analysis="{{ $analysis }}">
                                                                    <legend>{{ \App\Models\SamplingPoint::WATER_ANALYSES[$analysis] }}</legend>
                                                                    <div class="water-modal-grid">
                                                                        <div class="field"><label>UFC/piastra <input type="number" min="0" max="4294967295" step="1" data-water-result-input @if (! $fields['confirmed']) data-water-calculation-source @endif name="points[{{ $point->id }}][{{ $fields['plate'] }}]" value="{{ old("points.{$point->id}.{$fields['plate']}", data_get($pointResult, $fields['plate'])) }}"></label></div>
                                                                        @if ($fields['confirmed'])
                                                                            <div class="field"><label>UFC/confermate <input type="number" min="0" max="4294967295" step="1" data-water-result-input data-water-calculation-source name="points[{{ $point->id }}][{{ $fields['confirmed'] }}]" value="{{ old("points.{$point->id}.{$fields['confirmed']}", data_get($pointResult, $fields['confirmed'])) }}"></label></div>
                                                                        @endif
                                                                        <div class="field"><label>UFC/ml <input type="number" step="0.01" data-water-calculation-result value="{{ data_get($pointResult, $fields['per_ml']) }}" readonly></label></div>
                                                                        <div class="field"><label>Fine incubazione <input type="date" data-water-result-input name="points[{{ $point->id }}][{{ $fields['date'] }}]" value="{{ old("points.{$point->id}.{$fields['date']}", data_get($pointResult, $fields['date'])) }}"></label></div>
                                                                    </div>
                                                                </fieldset>
                                                            @endif
                                                        @endforeach

                                                        <div class="water-modal-grid">
                                                            <div class="field">
                                                                <label>Risultato finale</label>
                                                                <select data-water-result-input name="points[{{ $point->id }}][final_result]">
                                                                    <option value="">-</option>
                                                                    <option value="conforme" @selected(old("points.{$point->id}.final_result", data_get($pointResult, 'final_result')) === 'conforme')>Conforme</option>
                                                                    <option value="non_conforme" @selected(old("points.{$point->id}.final_result", data_get($pointResult, 'final_result')) === 'non_conforme')>Non conforme</option>
                                                                </select>
                                                            </div>
                                                        </div>

                                                        <div class="actions">
                                                            <span class="hint">I dati restano modificabili fino al salvataggio del campionamento.</span>
                                                            <button type="button" data-water-close>Conferma punto</button>
                                                        </div>
                                                    </div>
                                                </dialog>
                                            @endforeach
                                        @endforeach
                                    </div>
                                @else
                                @if ($currentEnvironment === 'produzione')
                                    <div class="env-switch production-phase-switch" aria-label="Fase di inserimento">
                                        @foreach ($sectionProductionPhases as $phaseKey => $phaseLabel)
                                            @php($previousPhaseKey = $phaseKey === 'sampling' ? null : ($phaseKey === 'reading_1' ? 'sampling' : 'reading_'.((int) str_replace('reading_', '', $phaseKey) - 1)))
                                            @if (! $previousPhaseKey || filled($phaseStates->get($previousPhaseKey)?->signed_by_user_id))
                                                <a class="env-link @if ($productionPhase === $phaseKey) active @endif" href="{{ route('monitoraggi.index', array_filter(['view' => 'nuovo', 'env' => $currentEnvironment, 'phase' => $phaseKey, 'edit_check' => $isEditingSection ? $sectionCheck->id : null, 'session' => $samplingSessionId, 'operator_section' => $currentEnvironment === 'operatori' ? $section->id : null])) }}">{{ $phaseLabel }}</a>
                                            @else
                                                <span class="env-link" aria-disabled="true">{{ $phaseLabel }}</span>
                                            @endif
                                        @endforeach
                                    </div>
                                @endif

                                @if ($currentEnvironment === 'operatori' && $productionPhase === 'sampling')
                                @elseif ($currentReadingNumber && $groupedPoints->isEmpty())
                                    <p class="hint">Non risultano campionamenti effettuati.</p>
                                @else
                                <div class="table-scroll @if ($currentEnvironment === 'operatori') operator-reading-table @endif @if (in_array($currentEnvironment, ['produzione', 'operatori'], true) && $productionPhaseLocked) production-phase-locked @endif">
                                    <table>
                                        <thead>
                                        @if ($currentEnvironment === 'acque')
                                            <tr>
                                                <th rowspan="2">Punto</th>
                                                <th colspan="2">Microrganismi Aerobi Totali</th>
                                                <th colspan="3">Coliformi Totali</th>
                                                <th colspan="3"><em>Pseudomonas aeruginosa</em></th>
                                                <th colspan="3">Enterococchi</th>
                                                <th rowspan="2">pH</th>
                                                <th rowspan="2">Aspetto</th>
                                                <th rowspan="2">Risultato finale</th>
                                            </tr>
                                            <tr>
                                                <th>UFC/piastra</th>
                                                <th>UFC/ml</th>
                                                <th>UFC/piastra</th>
                                                <th>UFC confermate</th>
                                                <th>UFC/100 ml</th>
                                                <th>UFC/piastra</th>
                                                <th>UFC confermate</th>
                                                <th>UFC/100 ml</th>
                                                <th>UFC/piastra</th>
                                                <th>UFC confermate</th>
                                                <th>UFC/100 ml</th>
                                            </tr>
                                        @elseif ($currentEnvironment === 'operatori')
                                            <tr>
                                                <th>Punto</th>
                                                <th>UFC Piastra {{ $currentReadingNumber }}a Lettura</th>
                                                <th>Limite di allerta</th>
                                                <th>Limite di azione</th>
                                            </tr>
                                        @elseif (in_array($currentEnvironment, ['produzione', 'operatori'], true))
                                            <tr>
                                                <th>ID legacy</th>
                                                <th>Descrizione punto</th>
                                                <th>Area dettagliata</th>
                                                @if ($productionPhase === 'sampling')
                                                    <th>Ora</th>
                                                    @if ($currentEnvironment === 'produzione')
                                                        <th>Operativo</th>
                                                        <th>Lotto prodotto</th>
                                                    @endif
                                                @elseif ($currentReadingNumber)
                                                    @if ($sectionSampleKind === 'surface_swab')
                                                        <th>Esito lettura {{ $currentReadingNumber }}</th>
                                                    @else
                                                    <th>{{ $currentEnvironment === 'produzione' ? 'UFC/m3' : 'UFC/piastra' }} (lettura {{ $currentReadingNumber }})</th>
                                                    @endif
                                                    <th>Limite di allerta</th>
                                                    <th>Limite di azione</th>
                                                @else
                                                    <th>Valore lettura</th>
                                                @endif
                                            </tr>
                                        @else
                                            <tr>
                                                <th>ID legacy</th>
                                                <th>Descrizione punto</th>
                                                <th>Area dettagliata</th>
                                                <th>Ora</th>
                                                <th>Operativo</th>
                                                <th>Lotto prodotto</th>
                                                <th>Parametro campionamento</th>
                                                <th>CFU</th>
                                                <th>Note</th>
                                            </tr>
                                        @endif
                                        </thead>
                                        <tbody>
                                        @foreach ($groupedPoints as $departmentName => $points)
                                            @if ($currentEnvironment === 'acque')
                                                <tr class="group-row">
                                                    <td colspan="15">Tipo di campionamento: {{ $departmentName }}</td>
                                                </tr>
                                            @endif

                                            @foreach ($points as $point)
                                                <tr>
                                                    @if ($currentEnvironment === 'acque')
                                                        <td>
                                                            <strong>{{ $point->legacy_code ?: '-' }}</strong>
                                                            <div class="kind">{{ $point->title }}</div>
                                                        </td>
                                                        <td>
                                                            <input type="number" min="0" name="points[{{ $point->id }}][aerobic_plate_cfu]" value="{{ old("points.{$point->id}.aerobic_plate_cfu", data_get($editingPointResults->get($point->id), 'aerobic_plate_cfu')) }}">
                                                        </td>
                                                        <td>
                                                            <input type="number" min="0" name="points[{{ $point->id }}][aerobic_cfu_per_ml]" value="{{ old("points.{$point->id}.aerobic_cfu_per_ml", data_get($editingPointResults->get($point->id), 'aerobic_cfu_per_ml')) }}">
                                                        </td>
                                                        <td>
                                                            <input type="number" min="0" name="points[{{ $point->id }}][coliform_plate_cfu]" value="{{ old("points.{$point->id}.coliform_plate_cfu", data_get($editingPointResults->get($point->id), 'coliform_plate_cfu')) }}">
                                                        </td>
                                                        <td>
                                                            <input type="number" min="0" name="points[{{ $point->id }}][coliform_confirmed_cfu]" value="{{ old("points.{$point->id}.coliform_confirmed_cfu", data_get($editingPointResults->get($point->id), 'coliform_confirmed_cfu')) }}">
                                                        </td>
                                                        <td>
                                                            <input type="number" min="0" name="points[{{ $point->id }}][coliform_cfu_per_100ml]" value="{{ old("points.{$point->id}.coliform_cfu_per_100ml", data_get($editingPointResults->get($point->id), 'coliform_cfu_per_100ml')) }}">
                                                        </td>
                                                        <td>
                                                            <input type="number" min="0" name="points[{{ $point->id }}][pseudomonas_plate_cfu]" value="{{ old("points.{$point->id}.pseudomonas_plate_cfu", data_get($editingPointResults->get($point->id), 'pseudomonas_plate_cfu')) }}">
                                                        </td>
                                                        <td>
                                                            <input type="number" min="0" name="points[{{ $point->id }}][pseudomonas_confirmed_cfu]" value="{{ old("points.{$point->id}.pseudomonas_confirmed_cfu", data_get($editingPointResults->get($point->id), 'pseudomonas_confirmed_cfu')) }}">
                                                        </td>
                                                        <td>
                                                            <input type="number" min="0" name="points[{{ $point->id }}][pseudomonas_cfu_per_100ml]" value="{{ old("points.{$point->id}.pseudomonas_cfu_per_100ml", data_get($editingPointResults->get($point->id), 'pseudomonas_cfu_per_100ml')) }}">
                                                        </td>
                                                        <td>
                                                            <input type="number" min="0" name="points[{{ $point->id }}][enterococci_plate_cfu]" value="{{ old("points.{$point->id}.enterococci_plate_cfu", data_get($editingPointResults->get($point->id), 'enterococci_plate_cfu')) }}">
                                                        </td>
                                                        <td>
                                                            <input type="number" min="0" name="points[{{ $point->id }}][enterococci_confirmed_cfu]" value="{{ old("points.{$point->id}.enterococci_confirmed_cfu", data_get($editingPointResults->get($point->id), 'enterococci_confirmed_cfu')) }}">
                                                        </td>
                                                        <td>
                                                            <input type="number" min="0" name="points[{{ $point->id }}][enterococci_cfu_per_100ml]" value="{{ old("points.{$point->id}.enterococci_cfu_per_100ml", data_get($editingPointResults->get($point->id), 'enterococci_cfu_per_100ml')) }}">
                                                        </td>
                                                        <td>
                                                            <input type="text" name="points[{{ $point->id }}][ph_value]" value="{{ old("points.{$point->id}.ph_value", data_get($editingPointResults->get($point->id), 'ph_value')) }}" maxlength="20">
                                                        </td>
                                                        <td>
                                                            <select name="points[{{ $point->id }}][appearance_result]">
                                                                <option value="">-</option>
                                                                <option value="conforme" @selected(old("points.{$point->id}.appearance_result", data_get($editingPointResults->get($point->id), 'appearance_result')) === 'conforme')>Conforme</option>
                                                                <option value="non_conforme" @selected(old("points.{$point->id}.appearance_result", data_get($editingPointResults->get($point->id), 'appearance_result')) === 'non_conforme')>Non conforme</option>
                                                            </select>
                                                        </td>
                                                        <td>
                                                            <select name="points[{{ $point->id }}][final_result]">
                                                                <option value="">-</option>
                                                                <option value="conforme" @selected(old("points.{$point->id}.final_result", data_get($editingPointResults->get($point->id), 'final_result')) === 'conforme')>Conforme</option>
                                                                <option value="non_conforme" @selected(old("points.{$point->id}.final_result", data_get($editingPointResults->get($point->id), 'final_result')) === 'non_conforme')>Non conforme</option>
                                                            </select>
                                                        </td>
                                                    @elseif ($currentEnvironment === 'operatori')
                                                        <td>{{ $point->title }} ({{ $loop->iteration }})</td>
                                                        @php($pointResult = $editingPointResults->get($point->id))
                                                        @php($pointReading = $currentReadingNumber && $pointResult ? $pointResult->readings->firstWhere('reading_number', $currentReadingNumber) : null)
                                                        <td>
                                                            <input type="number" min="0" name="points[{{ $point->id }}][reading_cfu_count]" value="{{ old("points.{$point->id}.reading_cfu_count", $pointReading?->cfu_count) }}">
                                                        </td>
                                                        <td>{{ filled($point->alert_limit) ? $point->alert_limit : '-' }}</td>
                                                        <td>{{ filled($point->action_limit) ? $point->action_limit : '-' }}</td>
                                                    @elseif (in_array($currentEnvironment, ['produzione', 'operatori'], true))
                                                        <td>{{ $point->legacy_code ?: '-' }}</td>
                                                        <td>
                                                            {{ $point->title }}
                                                            <div class="kind">{{ $sampleKindLabels[$point->sample_kind] ?? $point->sample_kind }}</div>
                                                        </td>
                                                        <td>{{ $point->area_label ?: '-' }}</td>
                                                        @php($pointResult = $editingPointResults->get($point->id))
                                                        @php($pointReading = $currentReadingNumber && $pointResult ? $pointResult->readings->firstWhere('reading_number', $currentReadingNumber) : null)
                                                        @if ($productionPhase === 'sampling')
                                                            <td>
                                                                <input type="time" name="points[{{ $point->id }}][sampled_at]" value="{{ substr((string) old("points.{$point->id}.sampled_at", data_get($editingPointResults->get($point->id), 'sampled_at')), 0, 5) }}">
                                                            </td>
                                                            @if ($currentEnvironment === 'produzione')
                                                                <td>
                                                                    @if ($point->requires_operational_status)
                                                                        <select name="points[{{ $point->id }}][is_operational]" data-production-operational>
                                                                            <option value="">-</option>
                                                                            <option value="1" @selected((string) old("points.{$point->id}.is_operational", data_get($editingPointResults->get($point->id), 'is_operational')) === '1')>Si</option>
                                                                            <option value="0" @selected((string) old("points.{$point->id}.is_operational", data_get($editingPointResults->get($point->id), 'is_operational')) === '0')>No</option>
                                                                        </select>
                                                                    @else
                                                                        -
                                                                    @endif
                                                                </td>
                                                                <td data-production-product-lot hidden>
                                                                    @if ($point->requires_product_lot && $point->requires_operational_status)
                                                                        <input type="text" name="points[{{ $point->id }}][product_lot]" value="{{ old("points.{$point->id}.product_lot", data_get($editingPointResults->get($point->id), 'product_lot')) }}" maxlength="120" disabled>
                                                                    @else
                                                                        -
                                                                    @endif
                                                                </td>
                                                            @endif
                                                        @elseif ($currentReadingNumber && $point->sample_kind === 'surface_swab')
                                                            <td>
                                                                <select name="points[{{ $point->id }}][reading_growth_result]">
                                                                    <option value="">-</option>
                                                                    <option value="growth" @selected(old("points.{$point->id}.reading_growth_result", $pointReading?->growth_result) === 'growth')>Crescita</option>
                                                                    <option value="no_growth" @selected(old("points.{$point->id}.reading_growth_result", $pointReading?->growth_result) === 'no_growth')>Non crescita</option>
                                                                </select>
                                                            </td>
                                                        @elseif ($currentReadingNumber)
                                                            <td>
                                                                <input type="number" min="0" name="points[{{ $point->id }}][reading_cfu_count]" value="{{ old("points.{$point->id}.reading_cfu_count", $pointReading?->cfu_count) }}">
                                                            </td>
                                                        @endif
                                                        @if ($currentReadingNumber)
                                                            <td>{{ filled($point->alert_limit) ? $point->alert_limit : '-' }}</td>
                                                            <td>{{ filled($point->action_limit) ? $point->action_limit : '-' }}</td>
                                                        @endif
                                                    @else
                                                        <td>{{ $point->legacy_code ?: '-' }}</td>
                                                        <td>
                                                            {{ $point->title }}
                                                            <div class="kind">{{ $sampleKindLabels[$point->sample_kind] ?? $point->sample_kind }}</div>
                                                        </td>
                                                        <td>{{ $point->area_label ?: '-' }}</td>
                                                        <td>
                                                            <input type="time" name="points[{{ $point->id }}][sampled_at]" value="{{ old("points.{$point->id}.sampled_at", data_get($editingPointResults->get($point->id), 'sampled_at')) }}">
                                                        </td>
                                                        <td>
                                                            @if ($point->requires_operational_status)
                                                                <select name="points[{{ $point->id }}][is_operational]">
                                                                    <option value="">-</option>
                                                                    <option value="1" @selected((string) old("points.{$point->id}.is_operational", data_get($editingPointResults->get($point->id), 'is_operational')) === '1')>Si</option>
                                                                    <option value="0" @selected((string) old("points.{$point->id}.is_operational", data_get($editingPointResults->get($point->id), 'is_operational')) === '0')>No</option>
                                                                </select>
                                                            @else
                                                                -
                                                            @endif
                                                        </td>
                                                        <td>
                                                            @if ($point->requires_product_lot)
                                                                <input type="text" name="points[{{ $point->id }}][product_lot]" value="{{ old("points.{$point->id}.product_lot", data_get($editingPointResults->get($point->id), 'product_lot')) }}" maxlength="120">
                                                            @else
                                                                -
                                                            @endif
                                                        </td>
                                                        <td>
                                                            @if ($point->sample_kind === 'air_passive')
                                                                {{ $point->default_exposure_hours ? $point->default_exposure_hours . ' h' : '-' }}
                                                            @elseif ($point->sample_kind === 'air_active')
                                                                {{ $point->default_volume_liters ? $point->default_volume_liters . ' L' : '-' }}
                                                            @else
                                                                -
                                                            @endif
                                                        </td>
                                                        <td>
                                                            <input type="number" min="0" name="points[{{ $point->id }}][cfu_count]" value="{{ old("points.{$point->id}.cfu_count", data_get($editingPointResults->get($point->id), 'cfu_count')) }}">
                                                        </td>
                                                        <td>
                                                            <input type="text" name="points[{{ $point->id }}][notes]" value="{{ old("points.{$point->id}.notes", data_get($editingPointResults->get($point->id), 'notes')) }}" maxlength="500">
                                                        </td>
                                                    @endif
                                                </tr>
                                            @endforeach
                                        @endforeach
                                        </tbody>
                                    </table>
                                </div>
                                @endif
                                @endif

                                @if ($currentEnvironment !== 'operatori')
                                    <div class="field @if (in_array($currentEnvironment, ['produzione', 'operatori'], true) && $productionPhaseLocked) production-phase-locked @endif" style="margin-top: 12px;" @if ($currentEnvironment === 'acque') data-water-step-content="results" @endif>
                                        <label for="notes_{{ $section->id }}">Note sezione</label>
                                        <textarea id="notes_{{ $section->id }}" name="notes">{{ old('notes', $isEditingSection ? $sectionCheck->notes : null) }}</textarea>
                                    </div>
                                @endif

                                @if (in_array($currentEnvironment, ['produzione', 'operatori'], true) && $productionPhaseLocked)
                                    <p class="hint" style="margin-top: 12px;">{{ $checkClosed ? 'Sezione chiusa: solo un admin puo riaprirla.' : ($productionPhaseReopenable ? 'Fase firmata e bloccata. Usa il comando di riapertura in alto.' : "Fase firmata e bloccata. Solo l'operatore che l'ha firmata puo riaprirla.") }}</p>
                                @endif

                                @if ($phaseSignerInitials)
                                    <p class="hint" style="margin: 12px 0 0;">Firmata da: {{ $phaseSignerInitials }}</p>
                                @endif

                                @if (! in_array($currentEnvironment, ['produzione', 'operatori'], true))
                                    <div class="actions" @if ($currentEnvironment === 'acque') data-water-step-content="results" @endif>
                                        <p class="hint">Salvataggio puntuale per singola sezione.</p>
                                        <button type="submit">{{ $isEditingSection ? 'Aggiorna sezione' : 'Salva sezione' }}</button>
                                    </div>
                                @endif
                                </fieldset>
                                @if ($checkClosed && $currentEnvironment === 'acque')
                                    <p class="hint">Sezione chiusa: solo un admin puo riaprirla.</p>
                                @endif
                            </form>
                            @if ($isOperatorSectionPicker && $samplingSession && $sectionSupportsProductionPhase)
                                <form action="{{ route('monitoraggi.sessions.phase.update', $samplingSession) }}" method="POST" class="actions session-phase-actions" data-session-phase-form data-session-has-editable-sections="{{ ! $productionPhaseLocked ? 'true' : 'false' }}">
                                    @csrf
                                    <input type="hidden" name="entry_phase" value="{{ $productionPhase }}">
                                    <input type="hidden" name="operator_section" value="{{ $section->id }}">
                                    <p class="hint">Salvataggio della fase per il reparto selezionato.</p>
                                    <div class="field" data-session-reopen-reason hidden>
                                        <label for="session_reopening_reason_{{ $section->id }}">Motivazione riapertura</label>
                                        <textarea id="session_reopening_reason_{{ $section->id }}" name="reopening_reason" maxlength="1000"></textarea>
                                    </div>
                                    <button type="submit" data-session-save>Salva {{ $productionPhases[$productionPhase] }}</button>
                                    <button type="submit" name="sign_phase" value="1" data-session-sign>Firma {{ $productionPhases[$productionPhase] }}</button>
                                    <button type="submit" name="reopen_phase" value="1" data-session-reopen hidden>Riapri {{ $productionPhases[$productionPhase] }}</button>
                                </form>
                            @endif
                        @elseif ($currentView === 'nuovo')
                            <div class="actions" style="margin-top:12px;">
                                <p class="hint">La compilazione del campionamento e consentita solo agli utenti con ruolo operatore.</p>
                            </div>
                        @endif
                    </div>
                @if ($isOperatorSectionPicker)
                    </div>
                @else
                    </details>
                @endif
            @empty
                <details class="section" open>
                    <summary>
                        <div>
                            <p class="section-title">{{ $hasDeletedSessionSections ? 'Nessuna sezione disponibile' : 'Nessuna sezione configurata' }}</p>
                            <p class="section-desc">{{ $hasDeletedSessionSections ? 'Le sezioni eliminate possono essere ripristinate da un admin nell’archivio.' : "Nessun template trovato per l'ambiente selezionato." }}</p>
                        </div>
                        <span class="badge">0 punti</span>
                    </summary>
                </details>
            @endforelse
        @endif
    </section>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-operator-section-select]').forEach(function (select) {
            select.addEventListener('change', function () {
                var currentPanel = select.closest('[data-operator-section-panel]');
                var nextPanel = document.querySelector('[data-operator-section-panel="' + select.value + '"]');
                var currentForm = select.form;
                var nextForm = nextPanel.querySelector('.operator-session-form');

                Array.from(currentForm.elements).forEach(function (field) {
                    if (field.name && nextForm.elements[field.name] && field.name !== '_token' && field.name !== '_method') {
                        nextForm.elements[field.name].value = field.value;
                    }
                });

                currentPanel.hidden = true;
                nextPanel.hidden = false;
            });
        });

        document.querySelectorAll('[data-session-phase-form]').forEach(function (sessionPhaseForm) {
            var sectionScope = sessionPhaseForm.closest('[data-operator-section-panel]') || document;
            var editableSectionForms = sectionScope.querySelectorAll('[data-batch-section-id]');
            var reopenableSectionForms = sectionScope.querySelectorAll('[data-batch-reopen-section-id]');
            var saveButton = sessionPhaseForm.querySelector('[data-session-save]');
            var signButton = sessionPhaseForm.querySelector('[data-session-sign]');
            var reopenButton = sessionPhaseForm.querySelector('[data-session-reopen]');
            var reopenReasonField = sessionPhaseForm.querySelector('[data-session-reopen-reason]');

            if (! editableSectionForms.length && sessionPhaseForm.dataset.sessionHasEditableSections !== 'true') {
                saveButton.hidden = true;
                signButton.hidden = true;
            }

            if (reopenableSectionForms.length) {
                reopenButton.hidden = false;
                reopenReasonField.hidden = false;
            }

            if (! editableSectionForms.length && ! reopenableSectionForms.length) {
                sessionPhaseForm.querySelector('.hint').textContent = sessionPhaseForm.querySelector('input[name="operator_section"]')
                    ? 'La fase selezionata è già firmata per questo reparto. Non hai un reparto che puoi riaprire.'
                    : 'La fase selezionata è già firmata per tutte le sezioni. Non hai sezioni che puoi riaprire.';
            }

            sessionPhaseForm.addEventListener('submit', function (event) {
                var isReopening = event.submitter && event.submitter.name === 'reopen_phase';
                var sectionForms = Array.from(sectionScope.querySelectorAll(
                    isReopening ? '[data-batch-reopen-section-id]' : '[data-batch-section-id]'
                ));

                if (isReopening) {
                    var reopeningReason = reopenReasonField.querySelector('textarea');

                    if (! reopeningReason.value.trim()) {
                        event.preventDefault();
                        reopeningReason.focus();
                        reopeningReason.reportValidity();
                        return;
                    }
                }

                var invalidForm = sectionForms.find(function (sectionForm) {
                    return !sectionForm.reportValidity();
                });

                if (invalidForm) {
                    event.preventDefault();
                    invalidForm.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    return;
                }

                event.preventDefault();
                sessionPhaseForm.querySelectorAll('[data-generated-phase-input]').forEach(function (input) {
                    input.remove();
                });

                if (event.submitter && event.submitter.name === 'sign_phase') {
                    var signInput = document.createElement('input');
                    signInput.type = 'hidden';
                    signInput.name = 'sign_phase';
                    signInput.value = '1';
                    signInput.dataset.generatedPhaseInput = 'true';
                    sessionPhaseForm.appendChild(signInput);
                }

                if (isReopening) {
                    var reopenInput = document.createElement('input');
                    reopenInput.type = 'hidden';
                    reopenInput.name = 'reopen_phase';
                    reopenInput.value = '1';
                    reopenInput.dataset.generatedPhaseInput = 'true';
                    sessionPhaseForm.appendChild(reopenInput);
                }

                sectionForms.forEach(function (sectionForm) {
                    var sectionId = isReopening
                        ? sectionForm.dataset.batchReopenSectionId
                        : sectionForm.dataset.batchSectionId;

                    new FormData(sectionForm).forEach(function (value, name) {
                        var pointMatch = name.match(/^points\[([^\]]+)\]\[([^\]]+)\]$/);
                        var fieldName = name === 'notes'
                            ? 'checks[' + sectionId + '][notes]'
                            : pointMatch
                                ? 'checks[' + sectionId + '][points][' + pointMatch[1] + '][' + pointMatch[2] + ']'
                                : null;

                        if (!fieldName) {
                            return;
                        }

                        var input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = fieldName;
                        input.value = value;
                        input.dataset.generatedPhaseInput = 'true';
                        sessionPhaseForm.appendChild(input);
                    });
                });

                sessionPhaseForm.submit();
            });
        });

        var serverTime = document.body.dataset.serverTime;

        document.addEventListener('focusin', function (event) {
            var timeInput = event.target;

            if (timeInput.matches('input[type="time"]') && timeInput.value === '') {
                timeInput.value = serverTime;
            }
        });

        document.addEventListener('click', function (event) {
            var button = event.target.closest('[data-admin-confirm]');

            if (!button || !button.form) {
                return;
            }

            event.preventDefault();

            Swal.fire({
                title: button.dataset.confirmTitle,
                text: button.dataset.confirmText,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Elimina',
                cancelButtonText: 'Annulla',
                confirmButtonColor: '#b83232',
            }).then(function (result) {
                if (result.isConfirmed) {
                    button.form.requestSubmit(button);
                }
            });
        });

        var trendFilter = document.querySelector('[data-trend-filter]');
        if (trendFilter) {
            var selectAllButton = trendFilter.querySelector('[data-trend-select-all]');
            var updateTrendGroupSelectionCounts = function () {
                trendFilter.querySelectorAll('[data-trend-points-group]').forEach(function (group) {
                    var pointInputs = group.querySelectorAll('input[name="trend_points[]"]');
                    var selectedCount = Array.from(pointInputs).filter(function (input) { return input.checked; }).length;
                    var countNode = group.querySelector('[data-trend-selected-count]');

                    if (countNode) {
                        countNode.textContent = selectedCount + ' di ' + pointInputs.length + ' selezionati';
                    }
                });

                if (selectAllButton) {
                    var allPointInputs = trendFilter.querySelectorAll('input[name="trend_points[]"]');
                    var hasUnselectedPoint = Array.from(allPointInputs).some(function (input) { return !input.checked; });
                    selectAllButton.textContent = hasUnselectedPoint ? 'Seleziona tutti' : 'Deseleziona tutti';
                }
            };

            trendFilter.querySelectorAll('input[name="trend_points[]"]').forEach(function (input) {
                input.addEventListener('change', updateTrendGroupSelectionCounts);
            });

            trendFilter.querySelectorAll('input[name="trend_environments[]"]').forEach(function (environmentInput) {
                environmentInput.addEventListener('change', function () {
                    var group = trendFilter.querySelector('[data-trend-points-group][data-trend-environment="' + environmentInput.value + '"]');

                    if (!group) {
                        return;
                    }

                    group.querySelectorAll('input[name="trend_points[]"]').forEach(function (pointInput) {
                        pointInput.checked = environmentInput.checked;
                    });

                    if (!environmentInput.checked) {
                        group.open = false;
                    }

                    updateTrendGroupSelectionCounts();
                });
            });

            if (selectAllButton) {
                selectAllButton.addEventListener('click', function () {
                    var pointInputs = trendFilter.querySelectorAll('input[name="trend_points[]"]');
                    var shouldSelect = Array.from(pointInputs).some(function (input) { return !input.checked; });

                    pointInputs.forEach(function (input) {
                        input.checked = shouldSelect;
                    });

                    selectAllButton.textContent = shouldSelect ? 'Deseleziona tutti' : 'Seleziona tutti';
                    updateTrendGroupSelectionCounts();
                });
            }

            updateTrendGroupSelectionCounts();
        }

        var trendSeriesNode = document.querySelector('[data-trend-series]');
        var trendCanvas = document.querySelector('[data-trend-chart]');
        if (trendSeriesNode && trendCanvas && window.Chart) {
            var trendSeries = JSON.parse(trendSeriesNode.textContent);
            var hasScrolledToTrendChart = false;
            var scrollToTrendChart = function () {
                if (hasScrolledToTrendChart) {
                    return;
                }

                hasScrolledToTrendChart = true;
                var chartSection = document.querySelector('[data-trend-chart-section]');
                if (!chartSection) {
                    return;
                }

                chartSection.scrollIntoView({
                    behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
                    block: 'start',
                });
            };
            var trendChart = new Chart(trendCanvas, {
                type: 'line',
                data: {
                    labels: trendSeries.labels,
                    datasets: trendSeries.datasets.map(function (dataset) {
                        return Object.assign({
                            tension: 0.25,
                            borderWidth: 2,
                            pointRadius: 3,
                            pointHoverRadius: 5,
                            spanGaps: true,
                        }, dataset);
                    }),
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: {
                        onComplete: scrollToTrendChart,
                    },
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { position: 'bottom', labels: { boxWidth: 12, usePointStyle: true } },
                        tooltip: { enabled: true },
                    },
                    scales: {
                        x: { title: { display: true, text: 'Data campionamento' }, ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 10 } },
                        y: { beginAtZero: true, title: { display: true, text: 'Valore rilevato' } },
                    },
                },
            });

            var exportButton = document.querySelector('[data-trend-export-pdf]');
            if (exportButton && window.loadJsPdf) {
                exportButton.addEventListener('click', function () {
                    var from = document.querySelector('#trend_from').value;
                    var to = document.querySelector('#trend_to').value;
                    var image = trendChart.toBase64Image();

                    window.loadJsPdf().then(function (JsPdf) {
                        var documentPdf = new JsPdf({ orientation: 'landscape', unit: 'mm', format: 'a4' });
                        documentPdf.setFontSize(16);
                        documentPdf.text('Trend campionamenti', 14, 16);
                        documentPdf.setFontSize(10);
                        documentPdf.text('Intervallo: ' + from + ' - ' + to, 14, 23);
                        documentPdf.addImage(image, 'PNG', 12, 29, 272, 145);
                        documentPdf.save('trend-campionamenti-' + from + '-' + to + '.pdf');
                    });
                });
            }
        }

        document.querySelectorAll('[data-department-select]').forEach(function (departmentSelect) {
            var sectionId = departmentSelect.getAttribute('data-section-id');
            var anchorSelect = document.querySelector('[data-anchor-select][data-section-id="' + sectionId + '"]');

            if (!anchorSelect) {
                return;
            }

            var syncAnchorOptions = function () {
                var selectedDepartmentId = departmentSelect.value;

                Array.from(anchorSelect.options).forEach(function (option, index) {
                    if (index === 0) {
                        option.hidden = false;
                        return;
                    }

                    var optionDepartmentId = option.getAttribute('data-department-id') || '';
                    var visible = selectedDepartmentId === '' || optionDepartmentId === selectedDepartmentId;
                    option.hidden = !visible;
                });

                if (anchorSelect.selectedIndex > 0 && anchorSelect.options[anchorSelect.selectedIndex].hidden) {
                    anchorSelect.value = '';
                }
            };

            departmentSelect.addEventListener('change', syncAnchorOptions);
            syncAnchorOptions();
        });

        document.querySelectorAll('[data-sample-kind-select]').forEach(function (sampleKindSelect) {
            var form = sampleKindSelect.closest('form');
            var volumeField = form ? form.querySelector('[data-sample-setting="volume"]') : null;
            var exposureField = form ? form.querySelector('[data-sample-setting="exposure"]') : null;

            var syncSampleSettings = function () {
                var showVolume = sampleKindSelect.value === 'air_active';
                var showExposure = sampleKindSelect.value === 'air_passive';

                [
                    [volumeField, showVolume],
                    [exposureField, showExposure],
                ].forEach(function (setting) {
                    var field = setting[0];
                    var isVisible = setting[1];

                    if (!field) {
                        return;
                    }

                    field.hidden = !isVisible;
                    field.querySelectorAll('input, select').forEach(function (input) {
                        input.disabled = !isVisible;
                    });
                });
            };

            sampleKindSelect.addEventListener('change', syncSampleSettings);
            syncSampleSettings();
        });

        var samplingCorrectionButton = document.querySelector('[data-enable-sampling-corrections]');
        if (samplingCorrectionButton) {
            var samplingCorrectionReason = document.querySelector('#sampling_correction_reason');
            var samplingLockedControls = [];
            var currentUserId = @json(auth()->id());

            document.querySelectorAll('[data-sampling-locks][data-batch-section-id]').forEach(function (form) {
                JSON.parse(form.dataset.samplingLocks).forEach(function (lock) {
                    var name = 'points[' + lock.point + '][' + lock.field + ']';
                    var control = Array.from(form.elements).find(function (element) { return element.name === name; });
                    if (!control) {
                        return;
                    }

                    control.value = lock.value === null ? '' : String(lock.value);
                    control.title = 'Dato salvato: modificabile solo da chi lo ha inserito, indicando una motivazione.';
                    control.classList.add('sampling-field-protected');
                    var mirror = null;
                    if (control.tagName === 'SELECT') {
                        mirror = document.createElement('input');
                        mirror.type = 'hidden';
                        mirror.name = control.name;
                        mirror.value = control.value;
                        control.insertAdjacentElement('afterend', mirror);
                        control.disabled = true;
                    } else {
                        control.readOnly = true;
                    }
                    samplingLockedControls.push({ control: control, mirror: mirror, owner: lock.owner });
                });
            });

            samplingCorrectionButton.addEventListener('click', function () {
                if (!samplingCorrectionReason.value.trim()) {
                    samplingCorrectionReason.focus();
                    samplingCorrectionReason.setCustomValidity('Indica la motivazione della correzione.');
                    samplingCorrectionReason.reportValidity();
                    samplingCorrectionReason.setCustomValidity('');
                    return;
                }

                samplingLockedControls.forEach(function (locked) {
                    if (Number(locked.owner) !== Number(currentUserId) || locked.owner === null) {
                        return;
                    }
                    if (locked.mirror) {
                        locked.mirror.remove();
                        locked.control.disabled = false;
                    } else {
                        locked.control.readOnly = false;
                    }
                    locked.control.title = '';
                    locked.control.classList.remove('sampling-field-protected');
                });
            });
        }

        document.querySelectorAll('[data-production-operational]').forEach(function (operationalSelect) {
            var row = operationalSelect.closest('tr');
            var productLotCell = row ? row.querySelector('[data-production-product-lot]') : null;

            if (!productLotCell) {
                return;
            }

            var productLotInput = productLotCell.querySelector('input');
            var syncProductLot = function () {
                var isOperational = operationalSelect.value === '1';

                productLotCell.hidden = !isOperational;

                if (productLotInput) {
                    productLotInput.disabled = !isOperational;

                    if (!isOperational) {
                        productLotInput.value = '';
                    }
                }
            };

            operationalSelect.addEventListener('change', syncProductLot);
            syncProductLot();
        });

        document.querySelectorAll('[data-water-wizard]').forEach(function (wizard) {
            var form = wizard.closest('form');
            var nextButton = wizard.querySelector('[data-water-next]');
            var previousButton = wizard.querySelector('[data-water-previous]');
            var indicator = wizard.querySelector('[data-water-step-indicator]');
            var resultFields = form.querySelectorAll('[data-water-step-content="results"]');

            form.noValidate = true;

            form.addEventListener('submit', function (event) {
                var invalidField = Array.from(form.elements).find(function (field) {
                    return field.willValidate && !field.validity.valid;
                });

                if (!invalidField) {
                    return;
                }

                event.preventDefault();

                var dialog = invalidField.closest('[data-water-dialog]');

                if (dialog && !dialog.open) {
                    dialog.showModal();
                }

                var analysisGroup = invalidField.closest('[data-water-analysis]');
                if (analysisGroup) {
                    var analysisSelect = dialog.querySelector('[data-water-analysis-select]');
                    analysisSelect.value = analysisGroup.getAttribute('data-water-analysis');
                    analysisSelect.dispatchEvent(new Event('change'));
                }

                invalidField.focus();
                invalidField.reportValidity();
            });

            var setStep = function (step) {
                var isResultsStep = step === 'results';

                resultFields.forEach(function (field) {
                    field.hidden = !isResultsStep;
                });

                nextButton.hidden = isResultsStep;
                previousButton.hidden = !isResultsStep;
                indicator.textContent = isResultsStep ? '2 di 2' : '1 di 2';
            };

            nextButton.addEventListener('click', function () {
                var requiredInput = form.querySelector('[name="sampled_on"]');

                if (!requiredInput.reportValidity()) {
                    return;
                }

                setStep('results');
            });

            previousButton.addEventListener('click', function () {
                setStep('sampling');
            });

            setStep('sampling');
        });

        document.querySelectorAll('[data-water-dialog]').forEach(function (dialog) {
            var pointId = dialog.getAttribute('data-point-id');
            var card = document.querySelector('[data-water-open="' + dialog.id + '"]');

            if (!card) {
                return;
            }

            var resultLabel = function (field) {
                var input = dialog.querySelector('[name="points[' + pointId + '][' + field + ']"]');

                if (!input || input.value === '') {
                    return '-';
                }

                return input.value === 'conforme' ? 'Conforme' : 'Non conforme';
            };

            var analysisSelect = dialog.querySelector('[data-water-analysis-select]');
            var analysisGroups = dialog.querySelectorAll('[data-water-analysis]');
            var updateAnalysisVisibility = function () {
                analysisGroups.forEach(function (group) {
                    group.hidden = group.getAttribute('data-water-analysis') !== analysisSelect.value;
                });
            };
            analysisSelect.addEventListener('change', updateAnalysisVisibility);
            updateAnalysisVisibility();

            var updateSummary = function () {
                dialog.querySelectorAll('[data-water-calculation-source]').forEach(function (source) {
                    var group = source.closest('[data-water-analysis]');
                    var result = group.querySelector('[data-water-calculation-result]');
                    var number = Number(source.value);
                    result.value = source.value !== '' && Number.isInteger(number) && number >= 0
                        ? (number / 100).toFixed(2)
                        : '';
                    var summary = card.querySelector('[data-water-summary="' + group.getAttribute('data-water-analysis') + '"]');
                    summary.textContent = 'UFC/ml: ' + (result.value || '-');
                });
                card.querySelector('[data-water-summary="final"]').textContent = resultLabel('final_result');
            };

            card.addEventListener('click', function () {
                dialog.showModal();
            });

            dialog.querySelectorAll('[data-water-close]').forEach(function (button) {
                button.addEventListener('click', function () {
                    dialog.close();
                });
            });

            dialog.querySelectorAll('[data-water-result-input]').forEach(function (input) {
                input.addEventListener('input', updateSummary);
                input.addEventListener('change', updateSummary);
            });

            dialog.querySelectorAll('[data-water-appearance]').forEach(function (input) {
                input.addEventListener('change', function () {
                    if (input.checked) {
                        dialog.querySelectorAll('[data-water-appearance]').forEach(function (other) {
                            if (other !== input) {
                                other.checked = false;
                            }
                        });
                    }
                });
            });

            updateSummary();
        });
    });
</script>
</body>
</html>
