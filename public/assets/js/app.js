$(document).ready(function() {
    const baseUrl = window.location.origin + window.location.pathname.replace(/\/(miner|arxiv)(\/.*)?$/, '');
    let currentLiteratureData = [];

    function downloadBlob(content, filename, contentType) {
        const blob = new Blob([content], { type: contentType });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
    }

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;');
    }

    function sanitizeCsvCell(val) {
        if (val === null || val === undefined) return '""';
        let str = String(val);
        if (/^[=+\-@]/.test(str)) str = "'" + str;
        return '"' + str.replace(/"/g, '""') + '"';
    }

    $('#formArxivDownload').on('submit', function() {
        $('#btnArxivRun').prop('disabled', true).text('Mengeksekusi Mesin arXiv...');
    });

    $('#formSearch').on('submit', function(e) {
        e.preventDefault();
        const query = $('#query').val().trim();
        const count = $('#count').val();
        const source = $('input[name="source"]:checked').val() || 'hybrid';
        const sortMode = $('#sort_mode').val() || 'default';
        const byokKey = $('#byok_key').val();
        const deduplicate = $('#deduplicate').is(':checked') ? 1 : 0;

        if (!query) return alert('Kata kunci tidak boleh kosong.');

        $('#dashboardArea').addClass('doaj-hidden');
        $('#warningBanner').addClass('doaj-hidden').empty();
        $('#loading').removeClass('doaj-hidden');

        const btnSearch = $('#btnSearch');
        const originalText = btnSearch.text();
        btnSearch.prop('disabled', true).text('Searching...');

        $.ajax({
            url: baseUrl + '/miner/analyze',
            type: 'POST',
            data: { query, count, source, byok_key: byokKey, deduplicate },
            dataType: 'json',
            success: function(response) {
                $('#loading').addClass('doaj-hidden');
                btnSearch.prop('disabled', false).text(originalText);

                if (response.error) return alert("Gagal: " + response.error);

                if (response.warnings && response.warnings.length > 0) {
                    $('#warningBanner')
                        .html('<strong>Catatan Sumber:</strong> ' + response.warnings.map(escapeHtml).join(' | '))
                        .removeClass('doaj-hidden');
                }

                let items = Array.isArray(response.items) ? response.items.slice() : [];
                if (items.length === 0) return alert("Tidak ada dokumen yang cocok ditemukan.");

                if (sortMode === 'year_desc') {
                    items.sort((a, b) => (parseInt(b.year || 0, 10) - parseInt(a.year || 0, 10)));
                } else if (sortMode === 'year_asc') {
                    items.sort((a, b) => (parseInt(a.year || 9999, 10) - parseInt(b.year || 9999, 10)));
                }

                currentLiteratureData = items;
                const c = response.counts || {};
                const removedCount = Math.max(0, (c.total_before_dedup ?? items.length) - (c.total_after_dedup ?? items.length));

                $('#statTotal').text(items.length);
                $('#statScopus').text(c.scopus ?? 0);
                $('#statArxiv').text(c.arxiv ?? 0);
                $('#statDedup').text(removedCount);
                $('#countResult').text(items.length);

                let keywordFrequency = {};
                items.forEach(doc => {
                    (Array.isArray(doc.keywords) ? doc.keywords : []).forEach(k => {
                        let cleanK = String(k).trim().toLowerCase();
                        if (cleanK.length > 1) keywordFrequency[cleanK] = (keywordFrequency[cleanK] || 0) + 1;
                    });
                });

                let sortedKeywords = Object.keys(keywordFrequency)
                    .map(key => ({ term: key, count: keywordFrequency[key] }))
                    .sort((a, b) => b.count - a.count);

                $('#keywordCloud').html(sortedKeywords.length > 0
                    ? sortedKeywords.slice(0, 30).map(kw =>
                        `<span style="display:inline-flex; align-items:center; gap:6px; padding:5px 10px; background:#f7f4f0; border:1px solid #ded7cd; border-radius:2px; font-size:0.84rem; font-weight:600;">${escapeHtml(kw.term)} <strong style="color:#982e0a;">(${kw.count})</strong></span>`
                    ).join('')
                    : '<span style="color:#6b655e; font-style:italic;">Metadata kata kunci tidak tersedia.</span>');

                $('#resultsArea').html(items.map(doc => {
                    const isArxiv = (doc.source || '').toLowerCase() === 'arxiv';
                    const badgeClass = isArxiv ? 'doaj-badge-arxiv' : 'doaj-badge-scopus';
                    const sourceLabel = isArxiv ? 'arXiv Open' : 'Scopus';
                    const title = doc.title || 'Judul Tidak Tersedia';
                    const venue = doc.venue || 'Sumber Tidak Diketahui';
                    const authors = doc.authors_str || (Array.isArray(doc.authors) ? doc.authors.join(', ') : 'Penulis anonim');
                    const year = doc.year || 'N/A';
                    const doi = doc.doi || '';
                    const arxivId = doc.arxiv_id || '';
                    const kwText = (Array.isArray(doc.keywords) && doc.keywords.length > 0) ? doc.keywords.join(', ') : '-';
                    const linkUrl = doc.url || '#';
                    const pdfUrl = doc.pdf_url || '';

                    return `
                        <article class="doaj-paper-card">
                            <div>
                                <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:10px;">
                                    <span class="doaj-badge ${badgeClass}">${escapeHtml(sourceLabel)}</span>
                                    <span style="font-size:0.82rem; font-weight:700; color:#5c5852;">${escapeHtml(year)}</span>
                                </div>
                                <h3 style="font-size:1.08rem; line-height:1.35; margin-bottom:8px; color:#1b1b1b;">${escapeHtml(title)}</h3>
                                <p style="font-size:0.88rem; font-weight:700; color:#982e0a; margin-bottom:4px;">${escapeHtml(venue)}</p>
                                <p style="font-size:0.84rem; color:#5c5852; margin-bottom:10px;">${escapeHtml(authors)}</p>
                                ${doi ? `<p style="font-size:0.78rem; color:#6b655e; margin-bottom:2px;">DOI: ${escapeHtml(doi)}</p>` : ''}
                                ${arxivId ? `<p style="font-size:0.78rem; color:#982e0a; margin-bottom:8px;">arXiv ID: ${escapeHtml(arxivId)}</p>` : ''}
                                <p style="font-size:0.8rem; color:#4b4742; border-top:1px solid #eee9e2; padding-top:8px; margin-bottom:14px;"><em>Keywords:</em> ${escapeHtml(kwText)}</p>
                            </div>
                            <div style="display:flex; gap:8px; padding-top:10px; border-top:1px solid #eee9e2;">
                                <a href="${escapeHtml(linkUrl)}" target="_blank" rel="noopener noreferrer" class="doaj-btn-outline" style="flex:1;">Lihat Sumber &rarr;</a>
                                ${pdfUrl ? `<a href="${escapeHtml(pdfUrl)}" target="_blank" rel="noopener noreferrer" class="doaj-btn-dark">PDF</a>` : ''}
                            </div>
                        </article>
                    `;
                }).join(''));

                $('#dashboardArea').removeClass('doaj-hidden');
            },
            error: function(xhr, status, error) {
                $('#loading').addClass('doaj-hidden');
                btnSearch.prop('disabled', false).text(originalText);
                alert("Kesalahan koneksi: " + error);
            }
        });
    });

    $('#btnExportRIS').on('click', function() {
        if (currentLiteratureData.length === 0) return alert('Tidak ada data untuk diekspor.');
        let risContent = '';
        currentLiteratureData.forEach(doc => {
            const isArxiv = (doc.source || '').toLowerCase() === 'arxiv';
            risContent += (isArxiv ? "TY  - RPRT\n" : "TY  - JOUR\n");
            if (doc.title) risContent += "TI  - " + String(doc.title).replace(/[\r\n]+/g, ' ') + "\n";
            (Array.isArray(doc.authors) ? doc.authors : String(doc.authors_str || '').split(',')).forEach(au => {
                if (String(au).trim() !== '') risContent += "AU  - " + String(au).trim() + "\n";
            });
            if (doc.venue) risContent += "JO  - " + String(doc.venue).replace(/[\r\n]+/g, ' ') + "\n";
            if (doc.year) risContent += "PY  - " + String(doc.year).trim() + "\n";
            if (doc.doi) risContent += "DO  - " + String(doc.doi).trim() + "\n";
            if (doc.arxiv_id) risContent += "AN  - arXiv:" + String(doc.arxiv_id).trim() + "\n";
            (Array.isArray(doc.keywords) ? doc.keywords : []).forEach(kw => {
                if (String(kw).trim() !== '') risContent += "KW  - " + String(kw).trim() + "\n";
            });
            if (doc.abstract) risContent += "AB  - " + String(doc.abstract).replace(/[\r\n]+/g, ' ') + "\n";
            if (doc.url && doc.url !== '#') risContent += "UR  - " + String(doc.url).trim() + "\n";
            risContent += "ER  - \n\n";
        });
        downloadBlob(risContent, 'Scopus_arXiv_Literature.ris', 'application/x-research-info-systems;charset=utf-8');
    });

    $('#btnExportCSV').on('click', function() {
        if (currentLiteratureData.length === 0) return alert('Tidak ada data untuk diekspor.');
        let csvContent = "\uFEFFSumber,Judul,Penulis,Jurnal_Venue,Tahun,DOI,arXiv_ID,URL_PDF,Kata_Kunci\n";
        currentLiteratureData.forEach(doc => {
            const kwJoined = Array.isArray(doc.keywords) ? doc.keywords.join('; ') : '';
            csvContent += [sanitizeCsvCell(doc.source || ''), sanitizeCsvCell(doc.title || ''), sanitizeCsvCell(doc.authors_str || ''), sanitizeCsvCell(doc.venue || ''), sanitizeCsvCell(doc.year || ''), sanitizeCsvCell(doc.doi || ''), sanitizeCsvCell(doc.arxiv_id || ''), sanitizeCsvCell(doc.pdf_url || ''), sanitizeCsvCell(kwJoined)].join(',') + "\n";
        });
        downloadBlob(csvContent, 'Scopus_arXiv_Literature.csv', 'text/csv;charset=utf-8;');
    });

    $('#btnExportJSON').on('click', function() {
        if (currentLiteratureData.length === 0) return alert('Tidak ada data untuk diekspor.');
        downloadBlob(JSON.stringify(currentLiteratureData, null, 2), 'Scopus_arXiv_Literature.json', 'application/json');
    });
});
