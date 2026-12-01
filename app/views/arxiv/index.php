<section class="doaj-hero">
    <div class="doaj-wrap">
        <span class="doaj-eyebrow">arXiv Open Preprint Batch Engine</span>
        <h1>Download open access arXiv PDFs &amp; archive metadata.</h1>
        <p style="color:#e6e0d8; max-width:720px; font-size:1.02rem;">
            Unduh makalah PDF terbuka dari arXiv ke folder terstruktur di server sekaligus mencatat metadatanya ke database <code>mitra432_litreview</code> untuk kebutuhan SLR dan arsip riset.
        </p>
    </div>
</section>

<section class="doaj-section-light">
    <div class="doaj-wrap" style="max-width:860px;">
        <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:12px; margin-bottom:20px;">
            <div>
                <span class="doaj-label">Batch Downloader</span>
                <h2 style="font-size:1.65rem;">Konfigurasi Unduhan arXiv</h2>
            </div>
            <a href="<?= BASEURL; ?>/arxiv/explorer" class="doaj-btn-outline">Buka PDF &amp; RIS Explorer &rarr;</a>
        </div>

        <?php if (!empty($data['message'])): ?>
            <div style="padding:14px 18px; border-radius:3px; margin-bottom:20px; font-weight:600; border:1px solid <?= $data['message_type'] === 'success' ? '#86efac; background:#f0fdf4; color:#166534;' : '#fca5a5; background:#fef2f2; color:#991b1b;'; ?>">
                <?= htmlspecialchars($data['message']); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="" id="formArxivDownload" class="doaj-search-box" style="box-shadow:none; border:1px solid var(--doaj-border);">
            <input type="hidden" name="action" value="download">

            <div style="margin-bottom:16px;">
                <label for="keyword" style="display:block; font-size:0.84rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:var(--doaj-rust); margin-bottom:6px;">
                    Kata Kunci Pencarian (Topik / Kategori arXiv)
                </label>
                <input type="text" id="keyword" name="keyword" class="doaj-control"
                       value="<?= htmlspecialchars($data['keyword'] ?? ''); ?>" required>
            </div>

            <div style="display:grid; grid-template-columns:2fr 1fr; gap:14px; margin-bottom:20px;">
                <div>
                    <label for="folder_name" style="display:block; font-size:0.84rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:var(--doaj-rust); margin-bottom:6px;">
                        Nama Folder Tujuan (di dalam public/downloads)
                    </label>
                    <input type="text" id="folder_name" name="folder_name" class="doaj-control"
                           value="<?= htmlspecialchars($data['folder_name'] ?? ''); ?>" required>
                </div>

                <div>
                    <label for="limit" style="display:block; font-size:0.84rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:var(--doaj-rust); margin-bottom:6px;">
                        Maksimal PDF
                    </label>
                    <input type="number" id="limit" name="limit" class="doaj-control"
                           value="<?= (int)($data['limit'] ?? 5); ?>" min="1" max="50">
                </div>
            </div>

            <button type="submit" id="btnArxivRun" class="doaj-btn-primary" style="width:100%;">
                Jalankan Mesin Unduh arXiv
            </button>
        </form>
    </div>
</section>

<?php if (!empty($data['output_log'])): ?>
<section class="doaj-section-dark">
    <div class="doaj-wrap" style="max-width:860px;">
        <span class="doaj-label">Execution Log</span>
        <h2 style="font-size:1.4rem; color:#ffffff; margin-bottom:14px;">Terminal Output</h2>
        <pre style="background:#0c0c0c; color:#f5f2ed; border:1px solid rgba(255,255,255,0.14); border-radius:3px; padding:18px; font-size:0.85rem; white-space:pre-wrap; overflow-x:auto; line-height:1.55;"><?= htmlspecialchars($data['output_log']); ?></pre>
    </div>
</section>
<?php endif; ?>
