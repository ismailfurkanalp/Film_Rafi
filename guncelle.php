<?php
/* ==========================================================
   FİLM RAFI - KAYIT DÜZENLEME
   GET  guncelle.php?id=5 → kayıt veritabanından id ile getirilir,
                            form mevcut değerlerle dolu açılır.
   POST guncelle.php      → durum, puan ve not doğrulanır,
                            UPDATE sorgusuyla kaydedilir.
   Ana sayfadaki kapak penceresinin küçük güncelleme formu da
   buraya POST eder (gizli alan: kaynak = pencere).
========================================================== */
$giris_zorunlu = true;        // yalnızca üyeler
require_once 'baslat.php';   // oturum, veritabanı, giriş kontrolü

$post = $_SERVER['REQUEST_METHOD'] === 'POST';
$pencereden = $post && ($_POST['kaynak'] ?? '') === 'pencere';

/* 1. CSRF kontrolü (yalnızca POST) */
if ($post && !csrfDogrula()) {
    bildirimAyarla('hata', 'Oturum süresi dolmuş olabilir, lütfen tekrar deneyin.');
    yonlendir('index.php');
}

/* 2. id'yi doğrula ve kaydı veritabanından getir.
      Sorgu kullanıcı kimliğini de içerdiği için başka üyenin kaydı bulunmaz. */
$id = idAl($post ? ($_POST['id'] ?? '') : ($_GET['id'] ?? ''));
$kayit = $id !== null ? kayitGetir($pdo, $kullanici['id'], $id) : null;

$id_hatasi = null;
if ($id === null) {
    $id_hatasi = 'Geçersiz kayıt numarası. Adresteki id pozitif bir tam sayı olmalıdır (ör. guncelle.php?id=5).';
} elseif ($kayit === null) {
    $id_hatasi = 'Kaset #' . $id . ' bulunamadı. Kayıt silinmiş olabilir ya da başka bir üyeye ait olabilir.';
}

if ($id_hatasi !== null && $pencereden) {
    bildirimAyarla('hata', $id_hatasi);
    yonlendir('index.php');
}

/* 3. Formda gösterilecek değerler: GET'te kayıttaki değerler, POST'ta gönderilenler */
$veri = [
    'durum' => $kayit['durum'] ?? '',
    'puan'  => isset($kayit['puan']) ? (string) $kayit['puan'] : '',
    'not'   => $kayit['not'] ?? '',
];
$hatalar = [];

if ($post && $kayit !== null) {
    $veri = [
        'durum' => trim($_POST['durum'] ?? ''),
        'puan'  => trim($_POST['puan'] ?? ''),
        'not'   => trim($_POST['not'] ?? ''),
    ];
    $hatalar = durumPuanNotDogrula($veri, $durumlar);

    if (count($hatalar) === 0) {
        /* 4. Veritabanındaki kaydı güncelle (prepared statement, yalnızca kendi kaydı) */
        $puan = $veri['puan'] === '' ? null : (int) $veri['puan'];
        kayitGuncelle($pdo, $kullanici['id'], $id, $veri['durum'], $puan, $veri['not']);

        bildirimAyarla('basari', '"' . $kayit['baslik'] . '" güncellendi.');
        yonlendir('index.php?film=' . $id);
    }

    if ($pencereden) {
        bildirimAyarla('hata', 'Güncellenemedi: ' . implode(' ', $hatalar));
        yonlendir('index.php?film=' . $id);
    }
}

if ($id_hatasi !== null) {
    http_response_code(404);
}

$sayfa_basligi = $kayit !== null ? 'Kaseti Düzenle' : 'Kaset Bulunamadı';
include 'parcalar/ust.php';
?>

<section class="form-sayfasi">
    <div class="form-baslik">
        <a href="index.php" class="geri">← Raflara dön</a>
        <h1><?= guvenli($sayfa_basligi) ?></h1>
        <?php if ($kayit !== null): ?>
            <p><strong><?= guvenli($kayit['baslik']) ?></strong> · <?= guvenli($kayit['tip']) ?> · <?= (int) $kayit['yil'] ?> · <?= guvenli($kayit['kategori']) ?> rafı · Kaset #<?= $kayit['id'] ?></p>
        <?php endif; ?>
    </div>

<?php if ($id_hatasi !== null): ?>
    <!-- Geçersiz ya da bulunamayan id: açık mesaj -->
    <div class="bildirim bildirim--hata" role="alert">
        <div>
            <strong>Bu kaset düzenlenemiyor.</strong>
            <p><?= guvenli($id_hatasi) ?></p>
            <p><a href="index.php" class="btn btn--ikincil">Raflara dön</a></p>
        </div>
    </div>
<?php else: ?>

    <?php if (count($hatalar) > 0): ?>
        <div class="bildirim bildirim--hata" role="alert">
            <div>
                <strong>Kaset güncellenemedi. Lütfen şunları düzeltin:</strong>
                <ul>
                    <?php foreach ($hatalar as $hata): ?>
                        <li><?= guvenli($hata) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    <?php endif; ?>

    <!-- novalidate: doğrulamayı tarayıcı değil PHP yapar -->
    <form class="form-kart" action="guncelle.php" method="post" novalidate>
        <?= csrfAlani() ?>
        <input type="hidden" name="id" value="<?= $kayit['id'] ?>">

        <fieldset class="alan <?= isset($hatalar['durum']) ? 'alan--hata' : '' ?>">
            <legend>İzleme durumu <span class="zorunlu">*</span></legend>
            <div class="secenekler">
                <?php foreach ($durumlar as $anahtar => $ad): ?>
                    <label class="secenek secenek--<?= $anahtar ?>">
                        <input type="radio" name="durum" value="<?= $anahtar ?>" <?= $veri['durum'] === $anahtar ? 'checked' : '' ?>>
                        <span><?= guvenli($ad) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <?php if (isset($hatalar['durum'])): ?>
                <p class="alan-hata"><?= guvenli($hatalar['durum']) ?></p>
            <?php endif; ?>
        </fieldset>

        <div class="alan alan--dar <?= isset($hatalar['puan']) ? 'alan--hata' : '' ?>">
            <label for="puan">Puan</label>
            <select id="puan" name="puan">
                <option value="">Puan vermedim</option>
                <?php for ($i = 10; $i >= 1; $i--): ?>
                    <option value="<?= $i ?>" <?= $veri['puan'] === (string) $i ? 'selected' : '' ?>>★ <?= $i ?> / 10</option>
                <?php endfor; ?>
            </select>
            <?php if (isset($hatalar['puan'])): ?>
                <p class="alan-hata"><?= guvenli($hatalar['puan']) ?></p>
            <?php endif; ?>
        </div>

        <div class="alan <?= isset($hatalar['not']) ? 'alan--hata' : '' ?>">
            <label for="not">Notun <small>(isteğe bağlı, en fazla 200 karakter)</small></label>
            <textarea id="not" name="not" rows="3"><?= guvenli($veri['not']) ?></textarea>
            <?php if (isset($hatalar['not'])): ?>
                <p class="alan-hata"><?= guvenli($hatalar['not']) ?></p>
            <?php endif; ?>
        </div>

        <div class="form-alt">
            <a href="index.php?film=<?= $kayit['id'] ?>" class="btn btn--ikincil">Vazgeç</a>
            <button type="submit" class="btn btn--ana">Kaydet</button>
        </div>
    </form>

    <!-- Silme: ayrı bir POST formu, sil.php'ye gider -->
    <form class="form-kart form-kart--sil" action="sil.php" method="post" data-onay="'<?= guvenli($kayit['baslik']) ?>' rafınızdan kaldırılsın mı?">
        <?= csrfAlani() ?>
        <input type="hidden" name="id" value="<?= $kayit['id'] ?>">
        <p>Bu kaseti rafından tamamen kaldırmak istersen:</p>
        <button type="submit" class="btn btn--tehlike">Raftan Kaldır</button>
    </form>
<?php endif; ?>
</section>

<?php include 'parcalar/alt.php'; ?>
