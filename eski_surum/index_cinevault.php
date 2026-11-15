<?php
session_start();

/* ==========================================================
   FORM İÇİN HAZIR LİSTELER (Açılır Menü Verileri)
========================================================== */
$populer_yapimlar = [
    "Inception", "Interstellar", "The Dark Knight", "The Matrix", "Fight Club",
    "Forrest Gump", "Pulp Fiction", "The Godfather", "The Lord of the Rings",
    "Avengers: Endgame", "Joker", "Spider-Man", "Avatar", "Gladiator",
    "Breaking Bad", "Game of Thrones", "Stranger Things", "Peaky Blinders",
    "The Witcher", "The Walking Dead", "Vikings", "Prison Break"
];
sort($populer_yapimlar); // Filmleri A'dan Z'ye alfabetik sıralar

$kategoriler = [
    "Aksiyon / Macera", "Bilim Kurgu", "Dram", "Komedi", 
    "Korku / Gerilim", "Romantik", "Tarihi / Savaş", "Fantastik"
];

/* ==========================================================
   3. HAFTA: KULLANICI TANIMLI FONKSİYONLAR
========================================================== */
function puanRozetiOlustur($puan) {
    if ($puan == '-' || empty($puan)) {
        return '<span style="color: var(--text-muted);">-</span>';
    }
    return '<span class="rating-badge" style="background: rgba(250, 204, 21, 0.1); color: #facc15; padding: 4px 8px; border-radius: 6px; font-size: 12px; font-weight: 600; display: inline-flex; align-items: center; gap: 4px;"><i class="fa-solid fa-star"></i> ' . htmlspecialchars($puan) . '/10</span>';
}

function durumRozetiOlustur($durum) {
    if ($durum == 'Tamamlandı') {
        return '<span class="badge bg-success" style="background: rgba(34, 197, 94, 0.1); color: #22c55e; padding: 6px 12px; border-radius: 6px; font-size: 12px; font-weight: 600; display: inline-flex; align-items: center; gap: 6px;"><i class="fa-solid fa-check"></i> Tamamlandı</span>';
    } elseif ($durum == 'İzleniyor') {
        return '<span class="badge bg-warning" style="background: rgba(234, 179, 8, 0.1); color: #eab308; padding: 6px 12px; border-radius: 6px; font-size: 12px; font-weight: 600; display: inline-flex; align-items: center; gap: 6px;"><i class="fa-solid fa-play"></i> İzleniyor</span>';
    } else {
        return '<span class="badge bg-info" style="background: rgba(56, 189, 248, 0.1); color: #38bdf8; padding: 6px 12px; border-radius: 6px; font-size: 12px; font-weight: 600; display: inline-flex; align-items: center; gap: 6px;"><i class="fa-solid fa-bookmark"></i> Bekliyor</span>';
    }
}

// Eski hatalı session verilerini temizleyici
if (isset($_SESSION['film_arsivi'])) {
    foreach ($_SESSION['film_arsivi'] as $film) {
        if (!isset($film['puan'])) { session_unset(); break; }
    }
}

// Başlangıç Verileri
if (!isset($_SESSION['film_arsivi'])) {
    $_SESSION['film_arsivi'] = [
        [ "id" => 1, "baslik" => "Vikings", "kategori" => "Tarihi / Savaş", "aciklama" => "6. Sezon 10. bölüme kadar izlendi.", "puan" => "9", "durum" => "İzleniyor" ],
        [ "id" => 2, "baslik" => "Gladiator", "kategori" => "Aksiyon / Macera", "aciklama" => "Sinemada vizyona girdiğinde izlenecek.", "puan" => "-", "durum" => "Listede" ],
        [ "id" => 3, "baslik" => "The Walking Dead", "kategori" => "Korku / Gerilim", "aciklama" => "11. Sezon ve tüm bölümler tamamlandı.", "puan" => "8", "durum" => "Tamamlandı" ]
    ];
}

$mesaj = "";
$mesaj_tur = "";

// 3. HAFTA: KAYIT SİLME İŞLEMİ (GET)
if (isset($_GET['sil'])) {
    $silinecek_id = (int)$_GET['sil'];
    foreach ($_SESSION['film_arsivi'] as $key => $film) {
        if ($film['id'] == $silinecek_id) {
            $silinen_baslik = $film['baslik'];
            unset($_SESSION['film_arsivi'][$key]);
            $mesaj = "Başarılı: '{$silinen_baslik}' arşivden silindi!";
            $mesaj_tur = "success";
            break;
        }
    }
    $_SESSION['film_arsivi'] = array_values($_SESSION['film_arsivi']);
}

// Form Ekleme İşlemi (POST)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['yeni_kayit'])) {
    $yeni_baslik = $_POST['baslik'] ?? '';
    $yeni_kategori = $_POST['kategori'] ?? '';
    $yeni_aciklama = trim($_POST['aciklama'] ?? '');
    $yeni_puan = $_POST['puan'] ?? '-';
    $yeni_durum = $_POST['durum'] ?? 'Listede';

    if (empty($yeni_baslik) || empty($yeni_kategori)) {
        $mesaj = "Hata: Lütfen Yapım Adı ve Tür seçiniz!";
        $mesaj_tur = "error";
    } else {
        $film_var_mi = false;
        foreach ($_SESSION['film_arsivi'] as $film) {
            if (strtolower($film['baslik']) == strtolower($yeni_baslik)) {
                $film_var_mi = true;
                break;
            }
        }

        if ($film_var_mi) {
            $mesaj = "Uyarı: '{$yeni_baslik}' zaten arşivinizde kayıtlı!";
            $mesaj_tur = "error";
        } else {
            $max_id = 0;
            foreach ($_SESSION['film_arsivi'] as $film) {
                if ($film['id'] > $max_id) { $max_id = $film['id']; }
            }
            $_SESSION['film_arsivi'][] = [
                "id" => $max_id + 1,
                "baslik" => htmlspecialchars($yeni_baslik),
                "kategori" => htmlspecialchars($yeni_kategori),
                "aciklama" => htmlspecialchars($yeni_aciklama),
                "puan" => htmlspecialchars($yeni_puan),
                "durum" => htmlspecialchars($yeni_durum)
            ];
            $mesaj = "Başarılı: '{$yeni_baslik}' arşive eklendi!";
            $mesaj_tur = "success";
        }
    }
}

// 3. HAFTA: ARAMA & FİLTRELEME İŞLEMİ
$gosterilecek_arsiv = $_SESSION['film_arsivi'];
$arama_kelimesi = "";

if (isset($_GET['arama']) && !empty(trim($_GET['arama']))) {
    $arama_kelimesi = trim($_GET['arama']);
    $aranan = strtolower($arama_kelimesi);
    $filtrelenmis_arsiv = [];
    
    foreach ($_SESSION['film_arsivi'] as $film) {
        if (strpos(strtolower($film['baslik']), $aranan) !== false || strpos(strtolower($film['kategori']), $aranan) !== false) {
            $filtrelenmis_arsiv[] = $film;
        }
    }
    $gosterilecek_arsiv = $filtrelenmis_arsiv;
}

// İstatistik Hesaplamaları
$toplam_film = count($_SESSION['film_arsivi']);
$tamamlanan = 0;
$izleniyor = 0;
$bekleyen = 0;

foreach ($_SESSION['film_arsivi'] as $film) {
    if ($film['durum'] == 'Tamamlandı') { $tamamlanan++; } 
    elseif ($film['durum'] == 'İzleniyor') { $izleniyor++; } 
    else { $bekleyen++; }
}

$yuzde = ($toplam_film > 0) ? round(($tamamlanan / $toplam_film) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CineVault - Gelişmiş Arşiv</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root { 
            --bg-dark: #09090b; --surface: #18181b; --border: #27272a; 
            --primary: #6366f1; --primary-hover: #4f46e5;
            --text-main: #f4f4f5; --text-muted: #a1a1aa; 
        }
        * { box-sizing: border-box; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: var(--bg-dark); color: var(--text-main); margin: 0; display: flex; height: 100vh; overflow: hidden; }
        
        .sidebar { width: 260px; background-color: var(--surface); border-right: 1px solid var(--border); padding: 24px; display: flex; flex-direction: column; }
        .logo { font-size: 24px; font-weight: 700; color: #fff; margin-bottom: 40px; display: flex; align-items: center; gap: 12px; }
        .logo i { color: var(--primary); }
        .nav-link { display: flex; align-items: center; gap: 12px; padding: 12px 16px; color: var(--text-muted); text-decoration: none; font-weight: 500; border-radius: 8px; margin-bottom: 8px; transition: all 0.2s; }
        .nav-link.active { background-color: rgba(99, 102, 241, 0.1); color: var(--primary); }
        
        .main-content { flex: 1; display: flex; flex-direction: column; overflow-y: auto; }
        .topbar { height: 70px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; padding: 0 40px; background-color: rgba(24, 24, 27, 0.8); position: sticky; top: 0; z-index: 10; }
        
        .search-form { display: flex; align-items: center; }
        .search-box { position: relative; width: 300px; }
        .search-box i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-muted); }
        .search-box input { width: 100%; background: var(--bg-dark); border: 1px solid var(--border); color: #fff; padding: 10px 10px 10px 40px; border-radius: 8px; outline: none; font-family: inherit; }
        .search-box input:focus { border-color: var(--primary); }
        
        .profile { display: flex; align-items: center; gap: 12px; font-weight: 600; cursor: pointer; }
        .avatar { width: 36px; height: 36px; background-color: var(--primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #fff; }
        
        .content-wrapper { padding: 40px; }
        .page-header { display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 30px; }
        .page-header h1 { margin: 0 0 8px 0; font-size: 28px; }
        .page-header p { margin: 0; color: var(--text-muted); }
        
        .alert { padding: 15px 20px; border-radius: 8px; margin-bottom: 20px; font-weight: 500; display: flex; align-items: center; gap: 10px; }
        .alert-success { background: rgba(34, 197, 94, 0.1); color: #22c55e; border: 1px solid rgba(34, 197, 94, 0.2); }
        .alert-error { background: rgba(239, 68, 68, 0.1); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.2); }
        .alert-info { background: rgba(56, 189, 248, 0.1); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.2); margin-bottom: 20px; }

        .form-card { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 24px; margin-bottom: 30px; }
        .form-card h3 { margin-top: 0; margin-bottom: 20px; font-size: 18px; border-bottom: 1px solid var(--border); padding-bottom: 15px; }
        .form-row { display: flex; gap: 20px; margin-bottom: 15px; }
        .form-group { flex: 1; display: flex; flex-direction: column; gap: 8px; }
        .form-group label { font-size: 13px; color: var(--text-muted); font-weight: 600; }
        .form-control { background: var(--bg-dark); border: 1px solid var(--border); color: #fff; padding: 12px 15px; border-radius: 8px; outline: none; font-family: inherit; cursor: pointer; }
        .form-control:focus { border-color: var(--primary); }
        input[type="text"].form-control { cursor: text; }
        .btn-primary { background-color: var(--primary); color: #fff; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 8px; font-family: inherit; margin-top: 10px; transition: 0.2s; }
        .btn-primary:hover { background-color: var(--primary-hover); }

        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 24px; }
        .stat-card .title { color: var(--text-muted); font-size: 14px; font-weight: 500; margin-bottom: 12px; display: block; }
        .stat-card .value { font-size: 32px; font-weight: 700; color: #fff; }
        .progress-container { margin-top: 15px; }
        .progress-bar-bg { width: 100%; height: 6px; background-color: var(--bg-dark); border-radius: 10px; overflow: hidden; }
        .progress-bar-fill { height: 100%; background-color: var(--primary); width: <?= $yuzde ?>%; border-radius: 10px; transition: width 0.5s; }
        
        .table-container { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; overflow: hidden; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 18px 24px; text-align: left; border-bottom: 1px solid var(--border); }
        th { background-color: rgba(255,255,255,0.02); color: var(--text-muted); font-size: 13px; text-transform: uppercase; }
        tr:hover td { background-color: rgba(255, 255, 255, 0.02); }
        
        .btn-delete { background: rgba(239, 68, 68, 0.1); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.2); width: 32px; height: 32px; border-radius: 6px; display: inline-flex; align-items: center; justify-content: center; text-decoration: none; transition: 0.2s; cursor: pointer; }
        .btn-delete:hover { background: #ef4444; color: #fff; }
        .btn-clear { background: var(--bg-dark); border: 1px solid var(--border); color: #fff; padding: 8px 16px; border-radius: 6px; text-decoration: none; font-size: 12px; margin-left: 10px; }
    </style>
</head>
<body>

    <aside class="sidebar">
        <div class="logo"><i class="fa-solid fa-compact-disc"></i> CineVault</div>
        <a href="index.php" class="nav-link active"><i class="fa-solid fa-border-all"></i> Kontrol Paneli</a>
        <a href="#" class="nav-link"><i class="fa-solid fa-list-ul"></i> Tüm Yapımlar</a>
    </aside>

    <main class="main-content">
        <header class="topbar">
            <!-- 3. HAFTA: ARAMA FORMU -->
            <form action="index.php" method="GET" class="search-form">
                <div class="search-box">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" name="arama" value="<?= htmlspecialchars($arama_kelimesi) ?>" placeholder="Film veya tür ara... (Enter'a bas)">
                </div>
            </form>
            <div class="profile"><div class="avatar">FA</div><span>Furkan Alp</span></div>
        </header>

        <div class="content-wrapper">
            <div class="page-header">
                <div><h1>Arşiv Özeti</h1><p>İzleme listeni ve istatistiklerini buradan takip edebilirsin.</p></div>
            </div>

            <?php if ($mesaj != ""): ?>
                <div class="alert <?= ($mesaj_tur == 'success') ? 'alert-success' : 'alert-error' ?>">
                    <i class="fa-solid <?= ($mesaj_tur == 'success') ? 'fa-circle-check' : 'fa-circle-exclamation' ?>"></i>
                    <?= $mesaj ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($arama_kelimesi)): ?>
                <div class="alert alert-info">
                    <i class="fa-solid fa-filter"></i> 
                    "<strong><?= htmlspecialchars($arama_kelimesi) ?></strong>" için arama sonuçları gösteriliyor. 
                    <a href="index.php" class="btn-clear">Filtreyi Temizle</a>
                </div>
            <?php endif; ?>

            <!-- Yeni Form (Açılır Menüler İle Seçim) -->
            <div class="form-card">
                <h3><i class="fa-solid fa-plus" style="color: var(--primary); margin-right: 8px;"></i> Yeni Yapım Ekle</h3>
                <form action="index.php" method="POST">
                    <div class="form-row">
                        
                        <!-- DİNAMİK YAPIM LİSTESİ -->
                        <div class="form-group">
                            <label>Yapım Adı *</label>
                            <select name="baslik" class="form-control" required>
                                <option value="">-- Popüler Yapımlardan Seç --</option>
                                <?php foreach($populer_yapimlar as $yapim): ?>
                                    <option value="<?= $yapim ?>"><?= $yapim ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <!-- DİNAMİK KATEGORİ LİSTESİ -->
                        <div class="form-group">
                            <label>Tür / Kategori *</label>
                            <select name="kategori" class="form-control" required>
                                <option value="">-- Kategori Seçin --</option>
                                <?php foreach($kategoriler as $tur): ?>
                                    <option value="<?= $tur ?>"><?= $tur ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group" style="flex: 0.5;">
                            <label>Durum</label>
                            <select name="durum" class="form-control">
                                <option value="Listede">Listede (Bekliyor)</option>
                                <option value="İzleniyor">İzleniyor</option>
                                <option value="Tamamlandı">Tamamlandı</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group" style="flex: 2;">
                            <label>Kısa Açıklama / Not (İsteğe Bağlı)</label>
                            <input type="text" name="aciklama" class="form-control" placeholder="Film ile ilgili notunuzu ekleyin...">
                        </div>
                        <div class="form-group" style="flex: 0.5;">
                            <label>Puan (1-10)</label>
                            <select name="puan" class="form-control">
                                <option value="-">Puan Yok</option>
                                <?php for($i=1; $i<=10; $i++): ?>
                                    <option value="<?= $i ?>"><?= $i ?> / 10</option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                    <button type="submit" name="yeni_kayit" class="btn-primary">
                        <i class="fa-solid fa-floppy-disk"></i> Arşive Kaydet
                    </button>
                </form>
            </div>

            <div class="stats-grid">
                <div class="stat-card"><span class="title">Toplam Yapım</span><span class="value"><?= $toplam_film ?></span></div>
                <div class="stat-card"><span class="title">Tamamlanan</span><span class="value" style="color: #22c55e;"><?= $tamamlanan ?></span></div>
                <div class="stat-card"><span class="title">İzlenen</span><span class="value" style="color: #eab308;"><?= $izleniyor ?></span></div>
                <div class="stat-card">
                    <span class="title">İlerleme</span><span class="value"><?= $yuzde ?>%</span>
                    <div class="progress-container"><div class="progress-bar-bg"><div class="progress-bar-fill"></div></div></div>
                </div>
            </div>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Yapım Adı</th>
                            <th>Tür</th>
                            <th>Puan</th>
                            <th>Açıklama / Not</th>
                            <th>Durum</th>
                            <th style="text-align: right;">İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($gosterilecek_arsiv) > 0): ?>
                            <?php foreach ($gosterilecek_arsiv as $film): ?>
                                <tr>
                                    <td style="color: var(--text-muted);">#<?= $film['id'] ?></td>
                                    <td><strong style="color: #fff;"><?= htmlspecialchars($film['baslik']) ?></strong></td>
                                    <td style="color: var(--text-muted);"><?= htmlspecialchars($film['kategori']) ?></td>
                                    <td><?= puanRozetiOlustur($film['puan']) ?></td>
                                    <td style="color: var(--text-muted);"><?= htmlspecialchars($film['aciklama']) ?></td>
                                    <td><?= durumRozetiOlustur($film['durum']) ?></td>
                                    <td style="text-align: right;">
                                        <a href="index.php?sil=<?= $film['id'] ?>" class="btn-delete" title="Bu kaydı sil" onclick="return confirm('Bu yapımı silmek istediğinize emin misiniz?');">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" style="text-align: center; color: var(--text-muted); padding: 30px;">Arşivinizde sonuç bulunamadı.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</body>
</html>