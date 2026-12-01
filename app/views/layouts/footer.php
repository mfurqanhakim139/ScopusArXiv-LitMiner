<footer class="doaj-footer">
    <div class="doaj-wrap">
        <div class="doaj-footer-grid">
            <div>
                <div style="margin-bottom:10px;"><img src="<?= BASEURL; ?>/logo.png" alt="Logo LitReview / CV. Mitra Utama Teknologi" style="height:40px; width:auto; object-fit:contain; display:block;"></div>
                <h3 class="font-serif-doaj">LitReview Analytics Pro</h3>
                <p style="color:#b8b0a6;">Platform pemetaan literatur ilmiah yang menggabungkan metadata terindeks <strong>Scopus</strong> (BYOK / stateless) dengan makalah terbuka <strong>arXiv</strong>, dilengkapi ekspor RIS/CSV/JSON serta unduhan batch PDF.</p>
            </div>
            <div>
                <h3>Fitur Pencarian</h3>
                <ul>
                    <li><a href="<?= BASEURL; ?>/miner">Hybrid Search (Scopus + arXiv)</a></li>
                    <li><a href="<?= BASEURL; ?>/arxiv">arXiv Batch PDF Engine</a></li>
                    <li><a href="<?= BASEURL; ?>/arxiv/explorer">PDF &amp; RIS Explorer</a></li>
                </ul>
            </div>
            <div>
                <h3>Format Ekspor</h3>
                <ul>
                    <li>RIS (Mendeley &amp; Zotero)</li>
                    <li>CSV (Formula-Safe UTF-8)</li>
                    <li>JSON &amp; Arsip ZIP PDF</li>
                </ul>
            </div>
            <div>
                <h3>Identitas Sistem</h3>
                <ul>
                    <li>Subdomain: litreview.mitrautamateknologi.or.id</li>
                    <li>Database arXiv: mitra432_litreview</li>
                    <li>CV. Mitra Utama Teknologi</li>
                </ul>
            </div>
        </div>
        <p style="padding-top:18px; font-size:0.82rem; color:#9c948a;">
            &copy; <?= date('Y'); ?> LitReview Analytics Pro — Desain terinspirasi tata letak editorial DOAJ.
        </p>
    </div>
</footer>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="<?= BASEURL; ?>/assets/js/app.js"></script>
</body>
</html>
