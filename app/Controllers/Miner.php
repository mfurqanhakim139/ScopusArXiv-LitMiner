<?php
namespace App\Controllers;

use App\Core\Controller;

class Miner extends Controller {
    public function index() {
        $data['judul'] = 'LitReview Analytics Pro — Scopus & arXiv Literature Miner';
        $data['active_menu'] = 'miner';
        $this->view('layouts/header', $data);
        $this->view('miner/index', $data);
        $this->view('layouts/footer');
    }

    public function analyze() {
        header('Content-Type: application/json; charset=utf-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Invalid Request Method.']);
            return;
        }

        $query = trim($_POST['query'] ?? '');
        $count = (int)($_POST['count'] ?? 25);
        $source = strtolower(trim($_POST['source'] ?? 'hybrid'));
        $byokKey = trim($_POST['byok_key'] ?? '');
        $deduplicate = isset($_POST['deduplicate']) ? filter_var($_POST['deduplicate'], FILTER_VALIDATE_BOOLEAN) : true;

        if ($query === '') {
            echo json_encode(['error' => 'Kata kunci tidak boleh kosong.']);
            return;
        }

        $combinedItems = [];
        $errors = [];
        $metaCounts = ['scopus' => 0, 'arxiv' => 0, 'total_before_dedup' => 0, 'total_after_dedup' => 0];

        if ($source === 'scopus' || $source === 'hybrid') {
            $scopusModel = $this->model('ElsevierModel');
            $scopusRes = $scopusModel->searchLiterature($query, $count, 0, $byokKey);
            if (isset($scopusRes['error'])) {
                $errors[] = "Scopus: " . $scopusRes['error'];
            } else {
                $scopusItems = $scopusRes['items'] ?? [];
                $metaCounts['scopus'] = count($scopusItems);
                $combinedItems = array_merge($combinedItems, $scopusItems);
            }
        }

        if ($source === 'arxiv' || $source === 'hybrid') {
            $arxivModel = $this->model('ArxivModel');
            $arxivRes = $arxivModel->searchArxiv($query, $count, 0, 'relevance');
            if (isset($arxivRes['error'])) {
                $errors[] = "arXiv: " . $arxivRes['error'];
            } else {
                $arxivItems = $arxivRes['items'] ?? [];
                $metaCounts['arxiv'] = count($arxivItems);
                $combinedItems = array_merge($combinedItems, $arxivItems);
            }
        }

        $metaCounts['total_before_dedup'] = count($combinedItems);

        if ($deduplicate && !empty($combinedItems)) {
            $seen = [];
            $uniqueItems = [];
            foreach ($combinedItems as $item) {
                $doiKey = !empty($item['doi']) ? 'doi:' . strtolower(trim($item['doi'])) : '';
                $arxivKey = !empty($item['arxiv_id']) ? 'arxiv:' . strtolower(trim($item['arxiv_id'])) : '';
                $normTitle = preg_replace('/[^a-z0-9]/', '', strtolower($item['title'] ?? ''));
                $titleKey = $normTitle !== '' ? 'title:' . $normTitle : '';

                $isDup = ($doiKey !== '' && isset($seen[$doiKey]))
                      || ($arxivKey !== '' && isset($seen[$arxivKey]))
                      || ($titleKey !== '' && isset($seen[$titleKey]));

                if (!$isDup) {
                    if ($doiKey !== '') $seen[$doiKey] = true;
                    if ($arxivKey !== '') $seen[$arxivKey] = true;
                    if ($titleKey !== '') $seen[$titleKey] = true;
                    $uniqueItems[] = $item;
                }
            }
            $combinedItems = $uniqueItems;
        }

        $metaCounts['total_after_dedup'] = count($combinedItems);

        if (empty($combinedItems) && !empty($errors)) {
            echo json_encode(['error' => implode(" | ", $errors)]);
            return;
        }

        echo json_encode([
            'mode' => $source,
            'counts' => $metaCounts,
            'warnings' => $errors,
            'items' => $combinedItems
        ]);
    }
}
