<?php
namespace App\Controllers;

use App\Core\Controller;

class Arxiv extends Controller {
    public function index() {
        $arxivModel = $this->model('ArxivModel');
        $message = '';
        $messageType = '';
        $outputLog = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'download') {
            $keyword = trim($_POST['keyword'] ?? '');
            $folderName = trim($_POST['folder_name'] ?? 'ArXiv_Batch');
            $limit = (int)($_POST['limit'] ?? 5);

            if ($keyword === '') {
                $message = "Kata kunci pencarian tidak boleh kosong.";
                $messageType = "error";
            } else {
                $res = $arxivModel->runBatchDownload($keyword, $limit, $folderName);
                $outputLog = $res['log'] ?? '';
                $message = !empty($outputLog)
                    ? "Eksekusi selesai via engine (" . htmlspecialchars($res['engine'] ?? 'auto') . ")."
                    : "Tidak ada output yang dihasilkan.";
                $messageType = !empty($outputLog) ? "success" : "error";
            }
        }

        $data = [
            'judul' => 'arXiv Batch Downloader — LitReview Analytics Pro',
            'active_menu' => 'arxiv_download',
            'message' => $message,
            'message_type' => $messageType,
            'output_log' => $outputLog,
            'keyword' => $_POST['keyword'] ?? 'Internal Quality Assurance System',
            'folder_name' => $_POST['folder_name'] ?? 'SPMI_Docs',
            'limit' => (int)($_POST['limit'] ?? 5)
        ];

        $this->view('layouts/header', $data);
        $this->view('arxiv/index', $data);
        $this->view('layouts/footer');
    }

    public function explorer() {
        $arxivModel = $this->model('ArxivModel');

        if (isset($_GET['download_zip']) && !empty($_GET['download_zip'])) {
            if (!$arxivModel->streamFolderZip($_GET['download_zip'])) {
                http_response_code(404);
                die("Folder tidak ditemukan atau belum memiliki berkas PDF.");
            }
        }

        if (isset($_GET['export_ris']) && !empty($_GET['export_ris'])) {
            if (!$arxivModel->streamFolderRis($_GET['export_ris'])) {
                http_response_code(404);
                die("Folder tidak ditemukan atau kosong.");
            }
        }

        $folders = $arxivModel->getFolders();
        $activeFolder = isset($_GET['folder']) ? basename(trim($_GET['folder'])) : '';
        $papers = $activeFolder !== '' ? $arxivModel->getPapersInFolder($activeFolder) : [];

        $data = [
            'judul' => 'arXiv PDF & Metadata Explorer — LitReview Analytics Pro',
            'active_menu' => 'arxiv_explorer',
            'folders' => $folders,
            'active_folder' => $activeFolder,
            'papers' => $papers
        ];

        $this->view('layouts/header', $data);
        $this->view('arxiv/explorer', $data);
        $this->view('layouts/footer');
    }
}
