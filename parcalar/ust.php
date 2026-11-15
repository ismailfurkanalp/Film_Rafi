<?php
/* ==========================================================
   ORTAK ÜST BÖLÜM (her sayfada include edilir)
   Bu dosyayı çağıran sayfa $sayfa_basligi değişkenini tanımlar.
========================================================== */
$ust_sayac = istatistikHesapla($arsiv, $durumlar);
$ust_bildirim = $kullanici !== null ? okunmamisBildirimSayisi($pdo, $kullanici['id']) : 0;
$bildirim  = bildirimAl();
$yonetici  = yoneticiMi($kullanici);

/* Yönetici az önce giriş yaptıysa bir kez gösterilecek bilgi şeridi */
$admin_seridi = !empty($_SESSION['admin_girisi']) && $yonetici;
unset($_SESSION['admin_girisi']);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= guvenli($sayfa_basligi) ?> · Film Rafı</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bungee&family=Oswald:wght@500;600&family=Rubik:wght@400;500;600&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
    <link rel="icon" href="assets/img/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="<?= guvenli($govde_sinifi ?? '') ?>">

<header class="ust-bar">
    <a class="logo" href="index.php" aria-label="Film Rafı ana sayfa">
        <svg class="logo-kaset" viewBox="0 0 48 30" aria-hidden="true">
            <rect x="1" y="1" width="46" height="28" rx="3" fill="#1a1410" stroke="currentColor" stroke-width="2"/>
            <rect x="9" y="8" width="30" height="12" rx="6" fill="#f2e6d0"/>
            <circle cx="16" cy="14" r="4" fill="#1a1410"/>
            <circle cx="32" cy="14" r="4" fill="#1a1410"/>
            <rect x="14" y="23" width="20" height="4" rx="1" fill="currentColor"/>
        </svg>
        <span>Film<em>Rafı</em></span>
    </a>

    <!-- Menü: <details> etiketi sayesinde JavaScript olmadan açılıp kapanır -->
    <details class="menu">
        <summary aria-label="Menü"><span class="menu-simge" aria-hidden="true">☰</span><span class="menu-yazi"> Menü</span></summary>
        <nav class="menu-liste">
            <a href="index.php">Tüm Raflar</a>
            <a href="kesfet.php">Keşfet: Vizyonda ve Popüler</a>
            <a href="enler.php">En İyi 50</a>
            <a href="oneri.php">Bu Akşam Ne İzlesem?</a>
            <!-- Rehber ve istatistik kişisel rafa dayanır; misafire kilit simgesiyle gösterilir -->
            <a href="rehber.php">Haftalık TV Rehberi<?= $kullanici === null ? ' 🔒' : '' ?></a>
            <a href="istatistik.php">İstatistikler<?= $kullanici === null ? ' 🔒' : '' ?></a>
            <a href="listeler.php">Listelerim<?= $kullanici === null ? ' 🔒' : '' ?></a>
            <a href="akis.php">Takip Akışı<?= $kullanici === null ? ' 🔒' : '' ?></a>
            <a href="uyeler.php">Üyeler</a>
            <a href="arama.php">Ara: film, oyuncu, üye</a>
            <a href="gelismis.php">Gelişmiş Arama</a>
            <?php if ($yonetici): ?>
                <a href="yonetim.php" class="menu-yonetim">⚙ Yönetim</a>
            <?php endif; ?>
            <span class="menu-baslik">Türler</span>
            <?php foreach ($kategoriler as $kategori): ?>
                <a href="index.php?kategori=<?= urlencode($kategori) ?>"><?= guvenli($kategori) ?></a>
            <?php endforeach; ?>
            <hr>
            <a class="menu-ekle" href="ekle.php">+ Rafa Kaset Ekle</a>
        </nav>
    </details>

    <!-- Genel arama (GET): film, dizi, oyuncu, üye ve listelerde arar -->
    <form class="arama" action="arama.php" method="get" role="search">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5" fill="none" stroke="currentColor" stroke-width="2"/><path d="M15.5 15.5 21 21" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
        <input type="search" name="q" value="<?= guvenli(basename($_SERVER['SCRIPT_NAME']) === 'arama.php' ? ($_GET['q'] ?? '') : '') ?>" placeholder="Film, dizi, oyuncu, üye ara..." aria-label="Sitede ara">
    </form>

<?php if ($kullanici !== null): ?>
    <a class="watchlist" href="index.php?durum=izlenecek" title="İzlenecekler listesi">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h12v18l-6-4-6 4z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><path d="M12 7v6M9 10h6" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
        <span class="watchlist-yazi">Watchlist</span> <span class="rozet-sayi"><?= $ust_sayac['izlenecek'] ?></span>
    </a>
<?php endif; ?>

<?php if ($kullanici !== null): ?>
    <!-- Bildirim zili: okunmamış bildirim sayısı -->
    <a class="zil <?= $ust_bildirim > 0 ? 'zil--yeni' : '' ?>" href="bildirimler.php"
       title="Bildirimler" aria-label="Bildirimler<?= $ust_bildirim > 0 ? ' (' . $ust_bildirim . ' yeni)' : '' ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 16V11a6 6 0 0 1 12 0v5l2 2H4z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><path d="M10 20a2 2 0 0 0 4 0" fill="none" stroke="currentColor" stroke-width="2"/></svg>
        <?php if ($ust_bildirim > 0): ?><span class="rozet-sayi"><?= $ust_bildirim > 9 ? '9+' : $ust_bildirim ?></span><?php endif; ?>
    </a>
<?php endif; ?>

    <!-- Ses efektlerini açıp kapatır (tercih tarayıcıda saklanır) -->
    <button type="button" class="ses-dugme" data-ses-dugme aria-pressed="false" aria-label="Ses efektleri"><span class="ses-simge" aria-hidden="true">🔇</span><span class="ses-yazi"> Ses</span></button>

<?php if ($kullanici !== null): ?>
    <!-- Giriş yapan üye: baş harfler, ad ve çıkış (çıkış da POST + CSRF) -->
    <details class="profil">
        <summary>
            <span class="avatar"><?= guvenli(basHarfler($kullanici['ad'])) ?></span>
            <span class="profil-ad"><?= guvenli($kullanici['ad']) ?></span>
            <?php if ($yonetici): ?><span class="etiket-yonetici etiket-admin" title="Yönetici hesabı">ADMIN</span><?php endif; ?>
        </summary>
        <div class="profil-menu">
            <p class="profil-uye">Üye kartı: <strong>@<?= guvenli($kullanici['kullanici_adi']) ?></strong>
                <?php if ($yonetici): ?><br>Rol: <strong class="admin-yazi">Yönetici (admin)</strong><?php endif; ?></p>
            <?php if ($yonetici): ?><a class="profil-link admin-yazi" href="yonetim.php">⚙ Yönetim paneli</a><?php endif; ?>
            <a class="profil-link" href="uye.php?u=<?= urlencode($kullanici['kullanici_adi']) ?>">Profilim</a>
            <a class="profil-link" href="listeler.php">Listelerim</a>
            <a class="profil-link" href="akis.php">Takip akışı</a>
            <a class="profil-link" href="bildirimler.php">Bildirimler<?= $ust_bildirim > 0 ? ' (' . $ust_bildirim . ')' : '' ?></a>
            <form action="cikis.php" method="post">
                <?= csrfAlani() ?>
                <button type="submit" class="btn btn--ikincil">Çıkış yap</button>
            </form>
        </div>
    </details>
<?php else: ?>
    <!-- Misafir: giriş isteğe bağlıdır, yalnızca kişisel raf için gerekir -->
    <div class="giris-alani">
        <a class="btn btn--ana giris-dugme" href="giris.php">Giriş yap</a>
        <a class="giris-kayit" href="kayit.php">Üye ol</a>
    </div>
<?php endif; ?>
</header>

<main class="sayfa">
<?php if ($admin_seridi): ?>
    <!-- Yönetici girişinden sonra bir kez gösterilen bilgi şeridi -->
    <div class="admin-seridi" role="status">
        <span class="admin-seridi-simge" aria-hidden="true">🛡</span>
        <p><strong>Admin girişi yapıldı.</strong> Yönetici yetkilerin açık: eleştirileri gizleyip silebilir, üyeleri yönetebilirsin.</p>
        <a class="btn btn--ana" href="yonetim.php">⚙ Yönetim paneli</a>
    </div>
<?php endif; ?>
<?php if ($bildirim !== null): ?>
    <!-- Bildirim: kapak penceresinin de üstünde görünür, 6 saniyede kaybolur -->
    <div class="bildirim bildirim--toast bildirim--<?= guvenli($bildirim['tur']) ?>" role="status">
        <?= $bildirim['tur'] === 'basari' ? '✓' : '!' ?>
        <?= guvenli($bildirim['mesaj']) ?>
    </div>
<?php endif; ?>
