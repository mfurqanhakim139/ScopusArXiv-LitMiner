<?php
namespace App\Models;

use App\Core\Database;
use PDO;
use ZipArchive;

class ArxivModel {
    private $apiUrl = "https://export.arxiv.org/api/query";
    private $downloadDir;
    private $pdo;

    public function __construct() {
        $this->downloadDir = defined('ARXIV_DOWNLOAD_DIR')
            ? ARXIV_DOWNLOAD_DIR
            : (__DIR__ . '/../../public/downloads');
        if (!is_dir($this->downloadDir)) {
            @mkdir($this->downloadDir, 0775, true);
        }
        $this->pdo = Database::getConnection();
    }

    public function searchArxiv($query, $maxResults = 25, $start = 0, $sortBy = 'relevance') {
        $maxResults = max(1, min(100, (int)$maxResults));
        $start = max(0, (int)$start);

        $sortMap = ['relevance', 'lastUpdatedDate', 'submittedDate'];
        $sortParam = in_array($sortBy, $sortMap, true) ? $sortBy : 'relevance';

        $formattedQuery = trim($query);
        if (!preg_match('/\b(all|ti|au|abs|co|jr|cat|rn|id):/i', $formattedQuery)) {
            $terms = preg_split('/\s+/', $formattedQuery);
            $qStr = 'all:' . implode('+AND+all:', array_map('urlencode', $terms));
        } else {
            $qStr = urlencode($formattedQuery);
        }

        $url = $this->apiUrl . "?search_query=" . $qStr . "&start=" . $start . "&max_results=" . $maxResults . "&sortBy=" . $sortParam . "&sortOrder=descending";

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_USERAGENT, 'LitReviewAnalyticsPro/2.0 (mailto:mfurqanhakim139@gmail.com)');

        $xmlString = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($curlError) {
            return ['error' => "arXiv cURL Error: " . $curlError];
        }
        if ($httpCode !== 200 || empty($xmlString)) {
            return ['error' => "arXiv API HTTP Error: " . $httpCode];
        }

        libxml_use_internal_errors(true);
        $xml = simplexml_load_string($xmlString);
        if ($xml === false) {
            return ['error' => "Gagal memparsing feed XML dari arXiv API."];
        }

        $nsOpenSearch = $xml->children('http://a9.com/-/spec/opensearch/1.1/');
        $totalResults = isset($nsOpenSearch->totalResults) ? (int)$nsOpenSearch->totalResults : 0;

        $items = [];
        foreach ($xml->entry as $entry) {
            $rawId = (string)$entry->id;
            $arxivId = '';
            if (preg_match('~arxiv\.org/abs/([^\s?#]+)~i', $rawId, $m)) {
                $arxivId = $m[1];
            } else {
                $parts = explode('/abs/', $rawId);
                $arxivId = end($parts);
            }

            $title = preg_replace('/\s+/', ' ', trim((string)$entry->title));
            $abstract = preg_replace('/\s+/', ' ', trim((string)$entry->summary));
            $published = trim((string)$entry->published);
            $year = strlen($published) >= 4 ? substr($published, 0, 4) : '';

            $authors = [];
            foreach ($entry->author as $authorNode) {
                $name = trim((string)$authorNode->name);
                if ($name !== '') {
                    $authors[] = $name;
                }
            }

            $categories = [];
            foreach ($entry->category as $catNode) {
                $term = trim((string)$catNode['term']);
                if ($term !== '') {
                    $categories[] = $term;
                }
            }

            $arxivAttrs = $entry->children('http://arxiv.org/schemas/atom');
            $primaryCat = isset($arxivAttrs->primary_category['term'])
                ? (string)$arxivAttrs->primary_category['term']
                : ($categories[0] ?? '');

            $doi = isset($arxivAttrs->doi) ? trim((string)$arxivAttrs->doi) : '';

            $pdfUrl = '';
            $absUrl = $rawId;
            foreach ($entry->link as $linkNode) {
                $rel = (string)$linkNode['rel'];
                $href = (string)$linkNode['href'];
                $linkTitle = (string)$linkNode['title'];
                if ($linkTitle === 'pdf' || strpos($href, '/pdf/') !== false) {
                    $pdfUrl = $href;
                    if (substr($pdfUrl, -4) !== '.pdf') {
                        $pdfUrl .= '.pdf';
                    }
                } elseif ($rel === 'alternate') {
                    $absUrl = $href;
                }
            }
            if (empty($pdfUrl) && !empty($arxivId)) {
                $pdfUrl = "https://arxiv.org/pdf/" . $arxivId . ".pdf";
            }

            $venue = $primaryCat ? ("arXiv Preprint [" . $primaryCat . "]") : "arXiv Preprint";

            $items[] = [
                'id' => $arxivId ?: $rawId,
                'source' => 'arXiv',
                'title' => $title,
                'authors' => $authors,
                'authors_str' => implode(', ', $authors),
                'venue' => $venue,
                'year' => $year,
                'doi' => $doi,
                'arxiv_id' => $arxivId,
                'keywords' => $categories,
                'abstract' => $abstract,
                'url' => $absUrl,
                'pdf_url' => $pdfUrl,
                'local_pdf_url' => '',
                'open_access' => true
            ];
        }

        return [
            'source' => 'arxiv',
            'total_results' => $totalResults,
            'count' => count($items),
            'items' => $items
        ];
    }

    public function runBatchDownload($keyword, $limit = 5, $folderName = 'ArXiv_Batch') {
        $limit = max(1, min(50, (int)$limit));
        $cleanFolder = preg_replace('/[^a-zA-Z0-9_\- ]/', '', trim($folderName));
        $cleanFolder = trim(preg_replace('/\s+/', '_', $cleanFolder));
        if ($cleanFolder === '') {
            $cleanFolder = 'ArXiv_Batch';
        }

        $targetDir = $this->downloadDir . DIRECTORY_SEPARATOR . $cleanFolder;
        if (!is_dir($targetDir)) {
            @mkdir($targetDir, 0775, true);
        }

        $pyScript = defined('ARXIV_PYTHON_SCRIPT') ? ARXIV_PYTHON_SCRIPT : '';
        $pyBin = defined('ARXIV_PYTHON_BIN') ? ARXIV_PYTHON_BIN : 'python3';

        if (!empty($pyScript) && file_exists($pyScript) && function_exists('shell_exec')) {
            $cmd = escapeshellcmd($pyBin) . " " . escapeshellarg($pyScript)
                 . " " . escapeshellarg($keyword)
                 . " " . (int)$limit
                 . " " . escapeshellarg($targetDir)
                 . " " . escapeshellarg("downloads/" . $cleanFolder)
                 . " 2>&1";
            $output = @shell_exec($cmd);
            if (!empty($output)) {
                return [
                    'engine' => 'python',
                    'folder' => $cleanFolder,
                    'log' => $output
                ];
            }
        }

        $searchRes = $this->searchArxiv($keyword, $limit, 0, 'relevance');
        if (isset($searchRes['error'])) {
            return [
                'engine' => 'php_fallback',
                'folder' => $cleanFolder,
                'log' => "[ERROR] " . $searchRes['error']
            ];
        }

        $logs = ["[INFO] PHP Fallback Downloader untuk: '{$keyword}' (Max: {$limit})"];
        $idx = 0;
        foreach ($searchRes['items'] as $item) {
            $idx++;
            if (empty($item['pdf_url'])) continue;

            $safeTitle = preg_replace('/[^a-zA-Z0-9_\- ]/', '', $item['title']);
            $safeTitle = trim(preg_replace('/\s+/', '_', $safeTitle));
            $fileName = substr($safeTitle ?: ('arxiv_' . $idx), 0, 60) . ".pdf";
            $absFile = $targetDir . DIRECTORY_SEPARATOR . $fileName;
            $relFile = "downloads/" . $cleanFolder . "/" . $fileName;

            $ch = curl_init($item['pdf_url']);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 45);
            curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (compatible; LitReviewBot/2.0)');
            $pdfBytes = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($code === 200 && !empty($pdfBytes)) {
                file_put_contents($absFile, $pdfBytes);
                $this->saveMetadataToDb(
                    $item['title'], $item['authors_str'], $keyword, $cleanFolder,
                    $item['pdf_url'], $relFile, $item['arxiv_id'], $item['year'],
                    $item['abstract'], $item['doi']
                );
                $logs[] = "[{$idx}] [SUCCESS] {$relFile}";
            } else {
                $logs[] = "[{$idx}] [FAILED] HTTP {$code}: {$item['title']}";
            }
        }

        return [
            'engine' => 'php_fallback',
            'folder' => $cleanFolder,
            'log' => implode("\n", $logs)
        ];
    }

    public function saveMetadataToDb($title, $authors, $keyword, $folder, $pdfUrl, $filePath, $arxivId = '', $year = '', $abstract = '', $doi = '') {
        if (!$this->pdo) return false;
        try {
            $sql = "INSERT INTO jurnal_downloads
                    (judul, penulis, kata_kunci, folder_tujuan, url_pdf, file_path, arxiv_id, tahun, abstrak, doi)
                    VALUES (:judul, :penulis, :kata_kunci, :folder_tujuan, :url_pdf, :file_path, :arxiv_id, :tahun, :abstrak, :doi)";
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([
                ':judul' => $title,
                ':penulis' => $authors,
                ':kata_kunci' => $keyword,
                ':folder_tujuan' => $folder,
                ':url_pdf' => $pdfUrl,
                ':file_path' => $filePath,
                ':arxiv_id' => $arxivId,
                ':tahun' => $year,
                ':abstrak' => $abstract,
                ':doi' => $doi
            ]);
        } catch (\Exception $e) {
            return false;
        }
    }

    public function getFolders() {
        $folders = [];
        if ($this->pdo) {
            try {
                $stmt = $this->pdo->query("SELECT DISTINCT folder_tujuan FROM jurnal_downloads WHERE folder_tujuan != '' ORDER BY folder_tujuan ASC");
                $folders = $stmt->fetchAll(PDO::FETCH_COLUMN);
            } catch (\Exception $e) {}
        }

        if (is_dir($this->downloadDir)) {
            $fsDirs = glob($this->downloadDir . '/*', GLOB_ONLYDIR);
            if ($fsDirs) {
                foreach ($fsDirs as $dir) {
                    $base = basename($dir);
                    if (!in_array($base, $folders, true)) {
                        $folders[] = $base;
                    }
                }
            }
        }
        sort($folders);
        return $folders;
    }

    public function getPapersInFolder($folder) {
        $safeFolder = basename($folder);
        $papers = [];

        if ($this->pdo) {
            try {
                $stmt = $this->pdo->prepare("SELECT * FROM jurnal_downloads WHERE folder_tujuan = ? ORDER BY id DESC");
                $stmt->execute([$safeFolder]);
                $papers = $stmt->fetchAll();
            } catch (\Exception $e) {}
        }

        $targetDir = $this->downloadDir . DIRECTORY_SEPARATOR . $safeFolder;
        if (is_dir($targetDir)) {
            $existingPaths = array_column($papers, 'file_path');
            $files = glob($targetDir . '/*.pdf');
            foreach ($files as $file) {
                $fname = basename($file);
                $relPath = 'downloads/' . rawurlencode($safeFolder) . '/' . rawurlencode($fname);
                if (!in_array($relPath, $existingPaths, true)) {
                    $papers[] = [
                        'id' => 0,
                        'judul' => $fname,
                        'penulis' => 'Metadata file lokal',
                        'kata_kunci' => $safeFolder,
                        'folder_tujuan' => $safeFolder,
                        'url_pdf' => '#',
                        'file_path' => $relPath,
                        'arxiv_id' => '',
                        'tahun' => date('Y', filemtime($file)),
                        'abstrak' => '',
                        'doi' => '',
                        'created_at' => date('Y-m-d H:i:s', filemtime($file))
                    ];
                }
            }
        }

        return $papers;
    }

    public function streamFolderZip($folder) {
        $safeFolder = basename($folder);
        $targetDir = $this->downloadDir . DIRECTORY_SEPARATOR . $safeFolder;
        if (!is_dir($targetDir)) return false;

        $files = glob($targetDir . '/*.pdf');
        if (empty($files)) return false;

        $cleanZipName = 'ArXiv_' . preg_replace('/[^a-zA-Z0-9_\-]/', '_', $safeFolder) . '.zip';
        $zipPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid('arxiv_') . '_' . $cleanZipName;

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) return false;

        foreach ($files as $f) {
            $zip->addFile($f, basename($f));
        }
        $zip->close();

        if (!file_exists($zipPath)) return false;

        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $cleanZipName . '"');
        header('Content-Length: ' . filesize($zipPath));
        readfile($zipPath);
        @unlink($zipPath);
        exit;
    }

    public function streamFolderRis($folder) {
        $safeFolder = basename($folder);
        $papers = $this->getPapersInFolder($safeFolder);
        if (empty($papers)) return false;

        $ris = "";
        foreach ($papers as $p) {
            $ris .= "TY  - RPRT\r\n";
            $ris .= "TI  - " . str_replace(["\r", "\n"], " ", $p['judul']) . "\r\n";
            foreach (explode(',', $p['penulis'] ?? '') as $au) {
                if (trim($au) !== '') $ris .= "AU  - " . trim($au) . "\r\n";
            }
            if (!empty($p['tahun'])) $ris .= "PY  - " . trim($p['tahun']) . "\r\n";
            if (!empty($p['kata_kunci'])) $ris .= "KW  - " . str_replace(["\r", "\n"], " ", $p['kata_kunci']) . "\r\n";
            if (!empty($p['doi'])) $ris .= "DO  - " . trim($p['doi']) . "\r\n";
            if (!empty($p['url_pdf']) && $p['url_pdf'] !== '#') $ris .= "UR  - " . trim($p['url_pdf']) . "\r\n";
            if (!empty($p['abstrak'])) $ris .= "AB  - " . str_replace(["\r", "\n"], " ", $p['abstrak']) . "\r\n";
            $ris .= "ER  - \r\n\r\n";
        }

        $cleanRisName = 'ArXiv_' . preg_replace('/[^a-zA-Z0-9_\-]/', '_', $safeFolder) . '.ris';
        header('Content-Type: application/x-research-info-systems; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $cleanRisName . '"');
        header('Content-Length: ' . strlen($ris));
        echo $ris;
        exit;
    }
}
