<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1">
    <title><?= htmlspecialchars($data['judul'] ?? 'LitReview — Scopus & arXiv Literature Analytics'); ?></title>

    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Source+Sans+Pro:ital,wght@0,400;0,600;0,700;1,400&family=Spectral:ital,wght@0,400;0,600;0,700;1,400&display=swap">

    <style>
        :root {
            --doaj-coral: #fd5a3b;
            --doaj-coral-dark: #d94326;
            --doaj-rust: #982e0a;
            --doaj-blush: #fa9a87;
            --doaj-ink: #1b1b1b;
            --doaj-dark-bg: #141414;
            --doaj-surface: #ffffff;
            --doaj-warm-bg: #f7f4f0;
            --doaj-border: #e5dfd7;
            --doaj-muted: #5c5852;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Source Sans Pro', -apple-system, BlinkMacSystemFont, sans-serif;
            color: var(--doaj-ink);
            background-color: var(--doaj-warm-bg);
            line-height: 1.6;
        }
        h1, h2, h3, .font-serif-doaj {
            font-family: 'Spectral', Georgia, serif;
        }
        a { color: inherit; text-decoration: none; }

        .doaj-wrap { max-width: 1180px; margin: 0 auto; padding: 0 20px; }

        /* Top Bar & Primary Nav */
        .doaj-topbar {
            background: var(--doaj-surface);
            border-bottom: 1px solid var(--doaj-border);
            position: sticky;
            top: 0;
            z-index: 60;
        }
        .doaj-nav-inner {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 14px 0;
        }
        .doaj-brand {
            display: inline-flex;
            align-items: center;
            gap: 12px;
        }
        .doaj-brand-title {
            font-family: 'Spectral', Georgia, serif;
            font-size: 1.5rem;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: var(--doaj-ink);
        }
        .doaj-brand-sub {
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            font-weight: 700;
            color: var(--doaj-rust);
            line-height: 1.15;
            border-left: 2px solid var(--doaj-coral);
            padding-left: 10px;
        }
        .doaj-nav-menu {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }
        .doaj-nav-link {
            font-size: 0.92rem;
            font-weight: 600;
            padding: 8px 14px;
            border-radius: 3px;
            color: var(--doaj-ink);
            border: 1px solid transparent;
            transition: all 0.15s ease;
        }
        .doaj-nav-link:hover {
            border-color: var(--doaj-coral);
            color: var(--doaj-rust);
        }
        .doaj-nav-link.is-active {
            background: var(--doaj-coral);
            color: #ffffff;
        }

        /* Hero Section */
        .doaj-hero {
            background: linear-gradient(135deg, #161616 0%, #2a1813 55%, #461b0e 100%);
            color: #ffffff;
            padding: 54px 0 46px;
            border-bottom: 4px solid var(--doaj-coral);
        }
        .doaj-eyebrow {
            display: inline-block;
            font-size: 0.78rem;
            font-weight: 700;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: var(--doaj-blush);
            margin-bottom: 10px;
        }
        .doaj-hero h1 {
            font-size: clamp(2rem, 4vw, 3rem);
            font-weight: 700;
            line-height: 1.15;
            margin-bottom: 24px;
            max-width: 780px;
        }
        .doaj-search-box {
            background: var(--doaj-surface);
            color: var(--doaj-ink);
            padding: 20px;
            border-radius: 4px;
            box-shadow: 0 14px 32px rgba(0, 0, 0, 0.28);
        }
        .doaj-radio-row {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 18px;
            margin-bottom: 14px;
            font-size: 0.92rem;
            font-weight: 600;
        }
        .doaj-radio-row label {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
        }
        .doaj-input-grid {
            display: grid;
            grid-template-columns: 2.2fr 1fr 0.7fr auto;
            gap: 10px;
        }
        .doaj-control, .doaj-select {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #cfc8be;
            border-radius: 3px;
            font-family: 'Source Sans Pro', sans-serif;
            font-size: 0.98rem;
            color: var(--doaj-ink);
            background: #ffffff;
        }
        .doaj-control:focus, .doaj-select:focus {
            outline: none;
            border-color: var(--doaj-coral);
            box-shadow: 0 0 0 2px rgba(253, 90, 59, 0.2);
        }
        .doaj-btn-primary {
            background: var(--doaj-coral);
            color: #ffffff;
            border: none;
            padding: 12px 22px;
            font-weight: 700;
            font-size: 0.95rem;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            border-radius: 3px;
            cursor: pointer;
            transition: background 0.15s ease;
        }
        .doaj-btn-primary:hover { background: var(--doaj-coral-dark); }

        .doaj-extra-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 14px;
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px dashed var(--doaj-border);
            font-size: 0.86rem;
            align-items: center;
        }

        /* Stats Strip */
        .doaj-stats-strip {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 18px;
            margin-top: 32px;
            padding-top: 24px;
            border-top: 1px solid rgba(255, 255, 255, 0.16);
        }
        .doaj-stat-num {
            display: block;
            font-family: 'Spectral', Georgia, serif;
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--doaj-blush);
            line-height: 1.1;
        }
        .doaj-stat-desc {
            font-size: 0.85rem;
            color: #e6e0d8;
        }

        /* Sections & Cards */
        .doaj-section-dark {
            background: var(--doaj-dark-bg);
            color: #f5f2ed;
            padding: 46px 0;
        }
        .doaj-section-light {
            background: var(--doaj-surface);
            padding: 46px 0;
            border-bottom: 1px solid var(--doaj-border);
        }
        .doaj-label {
            display: inline-block;
            font-size: 0.76rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.12em;
            color: var(--doaj-coral);
            margin-bottom: 12px;
        }
        .doaj-cards-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }
        .doaj-paper-card {
            background: var(--doaj-surface);
            border: 1px solid var(--doaj-border);
            border-top: 3px solid var(--doaj-coral);
            border-radius: 3px;
            padding: 20px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .doaj-paper-card:hover {
            border-color: var(--doaj-rust);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.06);
        }
        .doaj-badge {
            display: inline-block;
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            padding: 3px 8px;
            border-radius: 2px;
        }
        .doaj-badge-scopus { background: #fde8e3; color: var(--doaj-rust); }
        .doaj-badge-arxiv { background: #1f2937; color: #ffffff; }

        .doaj-btn-dark {
            background: var(--doaj-ink);
            color: #ffffff;
            border: none;
            padding: 9px 14px;
            font-size: 0.84rem;
            font-weight: 700;
            border-radius: 3px;
            cursor: pointer;
        }
        .doaj-btn-dark:hover { background: #000000; }
        .doaj-btn-outline {
            background: transparent;
            color: var(--doaj-ink);
            border: 1px solid #bdb5aa;
            padding: 8px 12px;
            font-size: 0.84rem;
            font-weight: 600;
            border-radius: 3px;
            cursor: pointer;
            display: inline-block;
            text-align: center;
        }
        .doaj-btn-outline:hover { border-color: var(--doaj-coral); color: var(--doaj-rust); }

        .doaj-hidden { display: none !important; }

        /* Footer */
        .doaj-footer {
            background: var(--doaj-dark-bg);
            color: #d6d0c7;
            padding: 44px 0 28px;
            border-top: 4px solid var(--doaj-coral);
            font-size: 0.9rem;
        }
        .doaj-footer-grid {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr;
            gap: 28px;
            padding-bottom: 28px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.12);
        }
        .doaj-footer h3 {
            color: #ffffff;
            font-size: 1rem;
            margin-bottom: 10px;
        }
        .doaj-footer ul { list-style: none; }
        .doaj-footer li { margin-bottom: 6px; }
        .doaj-footer a:hover { color: var(--doaj-blush); text-decoration: underline; }

        @media (max-width: 900px) {
            .doaj-input-grid { grid-template-columns: 1fr; }
            .doaj-extra-grid { grid-template-columns: 1fr; }
            .doaj-stats-strip { grid-template-columns: repeat(2, 1fr); }
            .doaj-cards-grid { grid-template-columns: 1fr; }
            .doaj-footer-grid { grid-template-columns: 1fr 1fr; }
        }
        @media (max-width: 560px) {
            .doaj-footer-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<?php $menu = $data['active_menu'] ?? 'miner'; ?>
<header class="doaj-topbar">
    <div class="doaj-wrap doaj-nav-inner">
        <a href="<?= BASEURL; ?>/miner" class="doaj-brand">
            <img src="<?= BASEURL; ?>/logo.png" alt="Logo LitReview / CV. Mitra Utama Teknologi" style="height:40px; width:auto; object-fit:contain; display:block;">
            <span class="doaj-brand-title">LitReview</span>
            <span class="doaj-brand-sub">Scopus + arXiv<br>Analytics</span>
        </a>

        <nav class="doaj-nav-menu" aria-label="Navigasi Utama">
            <a href="<?= BASEURL; ?>/miner" class="doaj-nav-link <?= $menu === 'miner' ? 'is-active' : ''; ?>">Pencarian Gabungan</a>
            <a href="<?= BASEURL; ?>/arxiv" class="doaj-nav-link <?= $menu === 'arxiv_download' ? 'is-active' : ''; ?>">Unduh PDF arXiv</a>
            <a href="<?= BASEURL; ?>/arxiv/explorer" class="doaj-nav-link <?= $menu === 'arxiv_explorer' ? 'is-active' : ''; ?>">Explorer &amp; RIS/ZIP</a>
        </nav>
    </div>
</header>
