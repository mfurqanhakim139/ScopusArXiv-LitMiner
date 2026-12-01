<?php
$folders = $data['folders'] ?? [];
$activeFolder = $data['active_folder'] ?? '';
$papers = $data['papers'] ?? [];
?>
<section class="doaj-hero" style="padding:38px 0 34px;">
    <div class="doaj-wrap" style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:flex-end; gap:16px;">
        <div>
            <span class="doaj-eyebrow">arXiv Repository &amp; Citation Archive</span>
            <h1 style="margin-bottom:8px; font-size:clamp(1.75rem,3.4vw,2.5rem);">PDF &amp; RIS File Explorer</h1>
            <p style="color:#e6e0d8; font-size:0.98rem;">Jelajahi folder unduhan makalah PDF, unduh arsip ZIP per topik, atau ekspor sitasi ke format RIS.</p>
        </div>
        <a href="<?= BASEURL; ?>/arxiv" class="doaj-btn-primary">+ Unduh Batch Baru</a>
    </div>
</section>

<section class="doaj-section-light" style="min-height:60vh;">
    <div class="doaj-wrap">
        <div style="display:grid; grid-template-columns:280px 1fr; gap:28px; align-items:start;">
            <aside style="background:var(--doaj-warm-bg); border:1px solid var(--doaj-border); border-top:3px solid var(--doaj-rust); border-radius:3px; padding:18px;">
                <span class="doaj-label">Kategori / Folder</span>
                <h2 style="font-size:1.15rem; margin-bottom:14px;">Daftar Folder</h2>

                <?php if (empty($folders)): ?>
                    <p style="font-size:0.9rem; color:var(--doaj-muted);">Belum ada folder unduhan arXiv.</p>
                <?php else: ?>
                    <ul style="list-style:none; display:flex; flex-direction:column; gap:6px;">
                        <?php foreach ($folders as $f): ?>
                            <?php $isActive = ($activeFolder === $f); ?>
                            <li>
                                <a href="<?= BASEURL; ?>/arxiv/explorer?folder=<?= urlencode($f); ?>"
                                   style="display:block; padding:9px 12px; border-radius:3px; font-size:0.92rem; font-weight:<?= $isActive ? '700' : '600'; ?>; background:<?= $isActive ? 'var(--doaj-coral)' : '#ffffff'; ?>; color:<?= $isActive ? '#ffffff' : 'var(--doaj-ink)'; ?>; border:1px solid <?= $isActive ? 'var(--doaj-coral)' : 'var(--doaj-border)'; ?>;">
                                    <?= htmlspecialchars($f); ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </aside>

            <div>
                <?php if ($activeFolder === ''): ?>
                    <div style="background:var(--doaj-warm-bg); border:1px solid var(--doaj-border); border-radius:3px; padding:42px 24px; text-align:center;">
                        <h2 style="font-size:1.35rem; margin-bottom:8px;">Pilih Folder di Panel Kiri</h2>
                        <p style="color:var(--doaj-muted);">Pilih salah satu folder kategori untuk melihat daftar makalah PDF, mengunduh arsip ZIP, atau mengekspor sitasi RIS.</p>
                    </div>
                <?php elseif (empty($papers)): ?>
                    <div style="background:var(--doaj-warm-bg); border:1px solid var(--doaj-border); border-radius:3px; padding:42px 24px; text-align:center;">
                        <h2 style="font-size:1.35rem; margin-bottom:8px;">Folder Kosong</h2>
                        <p style="color:var(--doaj-muted);">Tidak ada berkas PDF pada folder <strong><?= htmlspecialchars($activeFolder); ?></strong>.</p>
                    </div>
                <?php else: ?>
                    <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:14px; padding-bottom:18px; margin-bottom:22px; border-bottom:1px solid var(--doaj-border);">
                        <div>
                            <span class="doaj-label">Folder Aktif</span>
                            <h2 style="font-size:1.5rem;"><?= htmlspecialchars($activeFolder); ?></h2>
                            <p style="font-size:0.88rem; color:var(--doaj-muted);">Menampilkan <?= count($papers); ?> dokumen tersimpan.</p>
                        </div>
                        <div style="display:flex; flex-wrap:wrap; gap:8px;">
                            <a href="<?= BASEURL; ?>/arxiv/explorer?folder=<?= urlencode($activeFolder); ?>&export_ris=<?= urlencode($activeFolder); ?>" class="doaj-btn-outline">Export RIS</a>
                            <a href="<?= BASEURL; ?>/arxiv/explorer?folder=<?= urlencode($activeFolder); ?>&download_zip=<?= urlencode($activeFolder); ?>" class="doaj-btn-dark">Download ZIP</a>
                        </div>
                    </div>

                    <div class="doaj-cards-grid" style="grid-template-columns:repeat(auto-fill, minmax(280px, 1fr));">
                        <?php foreach ($papers as $p): ?>
                            <article class="doaj-paper-card">
                                <div>
                                    <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:10px;">
                                        <span class="doaj-badge doaj-badge-arxiv">arXiv PDF</span>
                                        <?php if (!empty($p['tahun'])): ?>
                                            <span style="font-size:0.82rem; font-weight:700; color:var(--doaj-muted);"><?= htmlspecialchars($p['tahun']); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <h3 style="font-size:1.05rem; line-height:1.35; margin-bottom:8px;"><?= htmlspecialchars($p['judul']); ?></h3>
                                    <p style="font-size:0.85rem; color:var(--doaj-muted); margin-bottom:12px;"><?= htmlspecialchars($p['penulis']); ?></p>
                                    <?php if (!empty($p['kata_kunci'])): ?>
                                        <p style="font-size:0.78rem; color:var(--doaj-rust); font-weight:600; margin-bottom:12px;">Topik: <?= htmlspecialchars($p['kata_kunci']); ?></p>
                                    <?php endif; ?>
                                </div>
                                <div style="display:flex; gap:8px; padding-top:10px; border-top:1px solid #eee9e2;">
                                    <?php if (!empty($p['file_path'])): ?>
                                        <a href="<?= BASEURL . '/' . ltrim($p['file_path'], '/'); ?>" target="_blank" class="doaj-btn-dark" style="flex:1; text-align:center;">Buka PDF</a>
                                    <?php endif; ?>
                                    <?php if (!empty($p['url_pdf']) && $p['url_pdf'] !== '#'): ?>
                                        <a href="<?= htmlspecialchars($p['url_pdf']); ?>" target="_blank" class="doaj-btn-outline">Link arXiv</a>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
