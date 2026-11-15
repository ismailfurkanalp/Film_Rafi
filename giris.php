<?php
/* ==========================================================
   FİLM RAFI - ÜYE GİRİŞİ
   Form POST ile gönderilir. Parola password_verify() ile
   veritabanındaki özetle (hash) karşılaştırılır.
========================================================== */
$uyelik_sayfasi = true;          // bu sayfa girişsiz açılabilir
require_once 'baslat.php';

// Zaten giriş yapılmışsa doğrudan raflara
if (isset($_SESSION['kullanici'])) {
    yonlendir('index.php');
}

$kullanici_adi = '';
$hata = '';
$bekleme = girisBeklemeSuresi();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kullanici_adi = kucukHarf(trim($_POST['kullanici_adi'] ?? ''));
    $parola        = $_POST['parola'] ?? '';

    if (!csrfDogrula()) {
        $hata = 'Oturum süresi dolmuş olabilir, lütfen tekrar deneyin.';
    } elseif ($bekleme > 0) {
        $hata = 'Çok fazla hatalı deneme. ' . $bekleme . ' saniye sonra tekrar deneyin.';
    } else {
        $uye = kullaniciBul($pdo, $kullanici_adi);

        if ($uye !== null && password_verify($parola, $uye['parola_hash'])) {
            unset($_SESSION['giris_deneme']);
            oturumAc($uye);
            bildirimAyarla('basari', 'Tekrar hoş geldin, ' . $uye['ad'] . '!');
            if (yoneticiMi($uye)) {
                $_SESSION['admin_girisi'] = true;   // bir sonraki sayfada "Admin girişi yapıldı" şeridi çıkar
            }
            yonlendir(donusAdresi());
        }

        // Hangisinin yanlış olduğunu söylemiyoruz: kullanıcı adı tahminini zorlaştırır
        hataliGirisKaydet();
        $hata = 'Kullanıcı adı veya parola hatalı.';
        $bekleme = girisBeklemeSuresi();
    }
}

$demo_var = kullaniciBul($pdo, DEMO_KULLANICI) !== null;
$sayfa_basligi = 'Üye Girişi';
include 'parcalar/kapi_ust.php';
?>
    <section class="uye-karti">
        <p class="uye-karti-ust">ÜYE KARTI · NO. <?= date('Y') ?>-<?= str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT) ?></p>
        <h1>Üye girişi</h1>

        <?php if ($hata !== ''): ?>
            <p class="alan-hata" role="alert"><?= guvenli($hata) ?></p>
        <?php endif; ?>

        <form action="giris.php" method="post" class="uye-form">
            <?= csrfAlani() ?>
            <label class="alan">
                <span>Kullanıcı adı</span>
                <input type="text" name="kullanici_adi" value="<?= guvenli($kullanici_adi) ?>" autocomplete="username" required autofocus>
            </label>
            <label class="alan">
                <span>Parola</span>
                <input type="password" name="parola" autocomplete="current-password" required>
            </label>
            <button type="submit" class="btn btn--ana" <?= $bekleme > 0 ? 'disabled' : '' ?>>Kartı okut ▸</button>
        </form>

        <p class="uye-gecis">Kartın yok mu? <a href="kayit.php">Üye ol</a></p>
        <p class="uye-gecis uye-gecis--misafir"><a href="index.php">← Üye olmadan siteye göz at</a></p>

        <?php if ($demo_var): ?>
            <p class="uye-demo">Deneme hesabı: <code><?= DEMO_KULLANICI ?></code> / <code><?= DEMO_PAROLA ?></code></p>
        <?php endif; ?>
    </section>
<?php include 'parcalar/kapi_alt.php'; ?>
