<?php
namespace App\Models;

class ElsevierModel {
    private $defaultApiKey;
    private $baseUrl = "https://api.elsevier.com/content";

    public function __construct() {
        $this->defaultApiKey = defined('ELSEVIER_API_KEY') ? ELSEVIER_API_KEY : '';
    }

    public function searchLiterature($query, $count = 25, $start = 0, $byokKey = '') {
        $activeKey = !empty(trim($byokKey)) ? trim($byokKey) : $this->defaultApiKey;
        if (empty($activeKey)) {
            return ['error' => 'API Key Elsevier belum dikonfigurasi.'];
        }

        $count = max(1, min(200, (int)$count));
        $start = max(0, (int)$start);
        $url = $this->baseUrl . "/search/scopus?query=" . urlencode($query)
             . "&count=" . $count . "&start=" . $start . "&view=STANDARD";

        $raw = $this->request($url, $activeKey);
        $activeKey = null;
        unset($activeKey);

        if (isset($raw['error'])) return $raw;

        $entries = $raw['search-results']['entry'] ?? [];
        $totalResults = (int)($raw['search-results']['opensearch:totalResults'] ?? count($entries));

        $normalized = [];
        foreach ($entries as $index => $doc) {
            $doi = $doc['prism:doi'] ?? '';
            $title = $doc['dc:title'] ?? 'Judul Tidak Tersedia';
            $creator = $doc['dc:creator'] ?? 'Penulis anonim';
            $pubName = $doc['prism:publicationName'] ?? 'Jurnal Tidak Diketahui';
            $dateRaw = $doc['prism:coverDisplayDate'] ?? ($doc['prism:coverDate'] ?? '');
            $year = $dateRaw ? substr(trim($dateRaw), 0, 4) : '';
            $rawKeywords = $doc['authkeywords'] ?? '';
            $keywordsArray = [];
            if (!empty($rawKeywords)) {
                foreach (explode('|', $rawKeywords) as $kw) {
                    if (trim($kw) !== '') $keywordsArray[] = trim($kw);
                }
            }
            $urlItem = !empty($doi) ? ("https://doi.org/" . $doi) : ($doc['prism:url'] ?? '#');

            $normalized[] = [
                'id' => $doc['dc:identifier'] ?? ('scopus_' . ($start + $index)),
                'source' => 'Scopus',
                'title' => $title,
                'authors' => [$creator],
                'authors_str' => $creator,
                'venue' => $pubName,
                'year' => $year,
                'doi' => $doi,
                'arxiv_id' => '',
                'keywords' => $keywordsArray,
                'abstract' => $doc['dc:description'] ?? '',
                'url' => $urlItem,
                'pdf_url' => '',
                'local_pdf_url' => '',
                'open_access' => ($doc['openaccess'] ?? '0') === '1',
                'raw' => $doc
            ];
        }

        return [
            'source' => 'scopus',
            'total_results' => $totalResults,
            'count' => count($normalized),
            'items' => $normalized
        ];
    }

    private function request($url, $apiKey) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "X-ELS-APIKey: " . $apiKey,
            "Accept: application/json"
        ]);
        $result = curl_exec($ch);
        $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) return ['error' => "cURL Error: " . $error];
        if ($httpcode !== 200) {
            $errJson = json_decode($result, true);
            $msg = $errJson['service-error']['status']['statusText'] ?? (is_string($result) ? strip_tags($result) : 'Tidak ada detail');
            return ['error' => "HTTP Error $httpcode: $msg"];
        }
        $decoded = json_decode($result, true);
        return is_array($decoded) ? $decoded : ['error' => "Respons JSON Elsevier tidak valid."];
    }
}
