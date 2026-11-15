<?php
/* ==========================================================
   FİLM RAFI - ÜYE OL
   Form POST ile gönderilir, PHP'de doğrulanır. Parola
   password_hash() ile saklanır. Yeni üyenin rafı boş başlar.
========================================================== */
$uyelik_sayfasi = true;
require_once 'baslat.php';

if (isset($_SESSION['kullanici'])) {
    yonlendir('index.php');
}

$veri = ['ad' => '', 'kullanici_adi' => '', 'parola' => '', 'parola_tekrar' => ''];
$hatalar = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $veri['ad']            = trim($_POST['ad'] ?? '');
    $veri['kullanici_adi'] = kucukHarf(trim($_POST['kullanici_adi'] ?? ''));
    $veri['parola']        = $_POST['parola'] ?? '';
    $veri['parola_tekrar'] = $_POST['parola_tekrar'] ?? '';

    $hatalar = csrfDogrula() ? [] : ['genel' => 'Oturum süresi dolmuş olabilir, formu tekrar gönderin.'];
    $hatalar += kayitFormunuDogrula($veri, $pdo);

    if (count($hatalar) === 0) {
        $yeni_id = kullaniciOlustur($pdo, $veri['kullanici_adi'], $veri['ad'], $veri['parola']);
        // Yeni üyenin rafı boş başlar: rafa yalnızca kendi eklediği kasetler girer

        oturumAc(['id' => $yeni_id, 'kullanici_adi' => $veri['kullanici_adi'], 'ad' => $veri['ad']]);
        bildirimAyarla('basari', 'Hoş geldin ' . $veri['ad'] . '! Rafın şimdilik boş. Beğendiğin kasete tıkla, "Rafıma ekle" ile kendi arşivini kur.');
        yonlendir(donusAdresi());
    }
}

/* Alan altında hata gösteren küçük yardımcı (yalnızca bu sayfada) */
$hataGoster = function (string $alan) use ($hatalar): string {
    return isset($hatalar[$alan]) ? '<p class="alan-hata">' . guvenli($hatalar[$alan]) . '</p>' : '';
};

$sayfa_basligi = 'Üye Ol';
include 'parcalar/kapi_ust.php';
?>
    <section class="uye-karti">
        <p class="uye-karti-ust">YENİ ÜYELİK BAŞVURUSU</p>
        <h1>Kartını çıkaralım</h1>

        <?= $hataGoster('genel') ?>

        <form action="kayit.php" method="post" class="uye-form" novalidate>
            <?= csrfAlani() ?>
            <label class="alan <?= isset($hatalar['ad']) ? 'alan--hata' : '' ?>">
                <span>Adın soyadın</span>
                <input type="text" name="ad" value="<?= guvenli($veri['ad']) ?>" maxlength="60" autocomplete="name" required>
                <?= $hataGoster('ad') ?>
            </label>
            <label class="alan <?= isset($hatalar['kullanici_adi']) ? 'alan--hata' : '' ?>">
                <span>Kullanıcı adı <small>(küçük harf, rakam, _)</small></span>
                <input type="text" name="kullanici_adi" value="<?= guvenli($veri['kullanici_adi']) ?>" maxlength="30" autocomplete="username" required>
                <?= $hataGoster('kullanici_adi') ?>
            </label>
            <label class="alan <?= isset($hatalar['parola']) ? 'alan--hata' : '' ?>">
                <span>Parola <small>(en az 8 karakter)</small></span>
                <input type="password" name="parola" autocomplete="new-password" required>
                <?= $hataGoster('parola') ?>
            </label>
            <label class="alan <?= isset($hatalar['parola_tekrar']) ? 'alan--hata' : '' ?>">
                <span>Parola (tekrar)</span>
                <input type="password" name="parola_tekrar" autocomplete="new-password" required>
                <?= $hataGoster('parola_tekrar') ?>
            </label>
            <p class="uye-demo">Puanların, eleştirilerin ve listelerin profilinde herkese açık görünür. Notların yalnızca sana özeldir.</p>
            <button type="submit" class="btn btn--ana">Kartı bas ▸</button>
        </form>

        <p class="uye-gecis">Zaten üye misin? <a href="giris.php">Giriş yap</a></p>
        <p class="uye-gecis uye-gecis--misafir"><a href="index.php">← Üye olmadan siteye göz at</a></p>
    </section>
<?php include 'parcalar/kapi_alt.php'; ?>
