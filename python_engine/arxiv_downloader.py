import os
import re
import sys
import time
import arxiv
import requests
import mysql.connector

DB_CONFIG = {
    'host': 'localhost',
    'user': 'mitra432_root',
    'password': '20061996Lk#',
    'database': 'mitra432_litreview'
}

def simpan_ke_database(judul, penulis, kata_kunci, folder_tujuan, url_pdf, file_path, arxiv_id='', tahun='', abstrak='', doi=''):
    try:
        conn = mysql.connector.connect(**DB_CONFIG)
        cursor = conn.cursor()
        query = """
        INSERT INTO jurnal_downloads
        (judul, penulis, kata_kunci, folder_tujuan, url_pdf, file_path, arxiv_id, tahun, abstrak, doi)
        VALUES (%s, %s, %s, %s, %s, %s, %s, %s, %s, %s)
        """
        cursor.execute(query, (judul, penulis, kata_kunci, folder_tujuan, url_pdf, file_path, arxiv_id, tahun, abstrak, doi))
        conn.commit()
        cursor.close()
        conn.close()
    except Exception as db_err:
        print(f"    [DB WARNING] Gagal mencatat ke database: {db_err}")

def unduh_jurnal_otomatis(kata_kunci, jumlah_jurnal, target_dir, rel_folder):
    os.makedirs(target_dir, exist_ok=True)
    folder_label = os.path.basename(target_dir.rstrip('/\\'))

    print(f"Mencari {jumlah_jurnal} paper arXiv untuk topik: '{kata_kunci}'")
    print(f"Folder Tujuan: {target_dir}\n")

    client = arxiv.Client(page_size=min(jumlah_jurnal, 50), delay_seconds=1.5, num_retries=3)
    search = arxiv.Search(query=kata_kunci, max_results=jumlah_jurnal, sort_by=arxiv.SortCriterion.Relevance)
    headers = {'User-Agent': 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36'}

    count = 0
    for hasil in client.results(search):
        count += 1
        judul_asli = re.sub(r'\s+', ' ', hasil.title).strip()
        penulis_list = ", ".join([a.name for a in hasil.authors])
        url_pdf = hasil.pdf_url or ""
        arxiv_id = hasil.get_short_id() if hasattr(hasil, 'get_short_id') else ""
        tahun = str(hasil.published.year) if getattr(hasil, 'published', None) else ""
        abstrak = re.sub(r'\s+', ' ', hasil.summary).strip() if getattr(hasil, 'summary', None) else ""
        doi = getattr(hasil, 'doi', None) or ""

        clean_title = re.sub(r'[\\/:*?"<>|]', '-', judul_asli).strip()
        file_name = f"{clean_title[:60] or f'arxiv_{count}'}.pdf"
        file_path_abs = os.path.join(target_dir, file_name)
        file_path_rel = f"{rel_folder.rstrip('/')}/{file_name}"

        print(f"[{count}] {judul_asli[:65]}...")
        if not url_pdf:
            continue

        try:
            resp = requests.get(url_pdf, stream=True, headers=headers, timeout=45)
            if resp.status_code == 200:
                with open(file_path_abs, 'wb') as f:
                    for chunk in resp.iter_content(chunk_size=8192):
                        if chunk:
                            f.write(chunk)
                simpan_ke_database(judul_asli, penulis_list, kata_kunci, folder_label, url_pdf, file_path_rel, arxiv_id, tahun, abstrak, doi)
                print(f"    [SUCCESS] {file_path_rel}")
            else:
                print(f"    [FAILED] HTTP {resp.status_code}")
            time.sleep(1)
        except Exception as e:
            print(f"    [ERROR] {e}")

    print("\n[FINISHED] Seluruh proses pengunduhan selesai.")

if __name__ == "__main__":
    if len(sys.argv) >= 4:
        kw = sys.argv[1]
        lim = int(sys.argv[2])
        t_dir = sys.argv[3]
        if len(sys.argv) >= 5:
            r_dir = sys.argv[4]
        else:
            clean_t = t_dir.rstrip("/").rstrip("\\")
            r_dir = "downloads/" + os.path.basename(clean_t)
        unduh_jurnal_otomatis(kw, lim, t_dir, r_dir)
    else:
        default_dir = os.path.abspath(os.path.join(os.path.dirname(__file__), "..", "public", "downloads", "SPMI_Docs"))
        unduh_jurnal_otomatis("Internal Quality Assurance System", 5, default_dir, "downloads/SPMI_Docs")
