<?php
// service/gambar_koleksi.php : Mencocokkan judul koleksi (atau nama file gambar) dengan file di folder images/
function ambil_gambar_koleksi($judul_koleksi, $file_db = '') {
    $file_db = trim((string) $file_db);
    if ($file_db !== '' && file_exists(__DIR__ . '/../images/' . $file_db)) {
        return 'images/' . $file_db;
    }

    $peta = [
        'Relief Wayang Batu Ramayana'         => 'images/relief_wayang_batu_ramayana.jpg',
        'Topeng Patih'                        => 'images/topeng_patih.jpg',
        'Topeng Bapang'                       => 'images/topeng_bapang.jpg',
        'Topeng Klana'                        => 'images/topeng_klana.jpg',
        'Topeng Panji Malangan'               => 'images/topeng_panji_malangan.jpg',
        'Wayang Golek Rahwana'                => 'images/wayang_golek_rahwana.jpg',
        'Wayang Golek Dewi Sinta'             => 'images/wayang_golek_dewi_sinta.jpg',
        'Wayang Golek Rama'                   => 'images/wayang_golek_rama.jpg',
        'Wayang Golek Cepot'                  => 'images/wayang_golek_cepot.jpg',
        'Wayang Kulit Bima'                   => 'images/wayang_kulit_bima.jpg',
        'Wayang Kulit Kresna'                 => 'images/wayang_kulit_kresna.jpg',
        'Wayang Kulit Semar'                  => 'images/wayang_kulit_semar.jpg',
        'Wayang Kulit Gatotkaca'              => 'images/wayang_kulit_gatotkaca.jpg',
        'Wayang Kulit Arjuna Gaya Yogyakarta' => 'images/wayang_kulit_arjuna_gaya_yogyakarta.jpg',
        'Arca Batu Punakawan'                 => 'images/arca_batu_punakawan.jpg',
    ];

    $kunci = trim($judul_koleksi);
    if (isset($peta[$kunci]) && file_exists(__DIR__ . '/../' . $peta[$kunci])) {
        return $peta[$kunci];
    }

    // Cadangan otomatis: ubah judul menjadi huruf kecil + underscore, cek .jpg, .png, .webp, .jpeg
    $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', $kunci));
    $slug = trim($slug, '_');
    foreach (['jpg', 'png', 'webp', 'jpeg'] as $ext) {
        $path_otomatis = 'images/' . $slug . '.' . $ext;
        if (file_exists(__DIR__ . '/../' . $path_otomatis)) {
            return $path_otomatis;
        }
    }

    return '';
}
