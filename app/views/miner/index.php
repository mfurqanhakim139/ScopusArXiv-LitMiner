<section class="doaj-hero" id="homepage-search">
    <div class="doaj-wrap">
        <span class="doaj-eyebrow">Scopus &amp; arXiv Literature Intelligence</span>
        <h1>Find indexed &amp; open access research metadata.</h1>

        <div class="doaj-search-box">
            <form id="formSearch">
                <div class="doaj-radio-row">
                    <span>Sumber:</span>
                    <label><input type="radio" name="source" value="hybrid" checked> Gabungan (Scopus + arXiv)</label>
                    <label><input type="radio" name="source" value="arxiv"> arXiv Saja (Open PDF)</label>
                    <label><input type="radio" name="source" value="scopus"> Scopus Saja (Elsevier API)</label>
                </div>

                <div class="doaj-input-grid">
                    <input type="text" id="query" name="query" class="doaj-control"
                           placeholder="Contoh: machine learning education atau TITLE-ABS-KEY(artificial intelligence)" required>

                    <select id="sort_mode" name="sort_mode" class="doaj-select" title="Urutan prioritas tampilan">
                        <option value="default" selected>Urutan: Asli / Relevansi</option>
                        <option value="year_desc">Tahun: Terbaru dulu</option>
                        <option value="year_asc">Tahun: Terlama dulu</option>
                    </select>

                    <input type="number" id="count" name="count" class="doaj-control" min="5" max="100" value="25" title="Maksimal hasil per sumber">

                    <button type="submit" id="btnSearch" class="doaj-btn-primary">Search</button>
                </div>

                <div class="doaj-extra-grid">
                    <div>
                        <input type="password" id="byok_key" name="byok_key" autocomplete="off" class="doaj-control"
                               style="padding:8px 12px; font-size:0.88rem;"
                               placeholder="BYOK Scopus API Key (opsional — kosongkan untuk memakai konfigurasi server)">
                    </div>
                    <div style="display:flex; align-items:center; justify-content:space-between; gap:10px;">
                        <label style="display:inline-flex; align-items:center; gap:6px; cursor:pointer;">
                            <input type="checkbox" id="deduplicate" name="deduplicate" checked>
                            <span>Deduplikasi otomatis</span>
                        </label>
                        <a href="<?= BASEURL; ?>/arxiv" style="color:var(--doaj-rust); font-weight:700; text-decoration:underline;">Batch PDF &rarr;</a>
                    </div>
                </div>
            </form>
        </div>

        <div class="doaj-stats-strip">
            <div>
                <span class="doaj-stat-num" id="statTotal">0</span>
                <span class="doaj-stat-desc">dokumen ditampilkan</span>
            </div>
            <div>
                <span class="doaj-stat-num" id="statScopus">0</span>
                <span class="doaj-stat-desc">rekaman Scopus</span>
            </div>
            <div>
                <span class="doaj-stat-num" id="statArxiv">0</span>
                <span class="doaj-stat-desc">rekaman arXiv (open)</span>
            </div>
            <div>
                <span class="doaj-stat-num" id="statDedup">0</span>
                <span class="doaj-stat-desc">duplikat disaring</span>
            </div>
        </div>
    </div>
</section>

<div class="doaj-wrap" style="margin-top:24px;">
    <div id="warningBanner" class="doaj-hidden" style="background:#fff7ed; border:1px solid #fdba74; color:#7c2d12; padding:14px 18px; border-radius:3px; margin-bottom:20px; font-size:0.92rem;"></div>

    <div id="loading" class="doaj-hidden" style="text-align:center; padding:48px 16px;">
        <p class="font-serif-doaj" style="font-size:1.25rem; font-weight:600; color:var(--doaj-rust);">Memproses metadata Scopus &amp; arXiv...</p>
    </div>
</div>

<div id="dashboardArea" class="doaj-hidden">
    <section class="doaj-section-light">
        <div class="doaj-wrap">
            <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:14px; margin-bottom:20px;">
                <div>
                    <span class="doaj-label">Ekspor &amp; Referensi</span>
                    <h2 style="font-size:1.5rem;">Unduh Hasil (<span id="countResult">0</span> Dokumen)</h2>
                </div>
                <div style="display:flex; flex-wrap:wrap; gap:8px;">
                    <button id="btnExportRIS" class="doaj-btn-dark">Export RIS</button>
                    <button id="btnExportCSV" class="doaj-btn-outline">Export CSV</button>
                    <button id="btnExportJSON" class="doaj-btn-outline">Export JSON</button>
                </div>
            </div>

            <span class="doaj-label">Top Keywords &amp; Categories</span>
            <div id="keywordCloud" style="display:flex; flex-wrap:wrap; gap:8px;"></div>
        </div>
    </section>

    <section class="doaj-section-dark">
        <div class="doaj-wrap">
            <span class="doaj-label">Katalog Literatur Terpadu</span>
            <h2 style="font-size:1.75rem; margin-bottom:24px; color:#ffffff;">Hasil Pencarian Literatur</h2>
            <div id="resultsArea" class="doaj-cards-grid"></div>
        </div>
    </section>
</div>
