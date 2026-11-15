<?php
/* Giriş ve kayıt sayfalarının ortak üst kısmı (menü yok, üye kartı görünümü).
   Çağıran sayfa $sayfa_basligi tanımlar. */
$bildirim = bildirimAl();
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
<body class="kapi">
<main class="kapi-sahne">
    <a class="logo kapi-logo" href="index.php">FİLM RAFI</a>
    <p class="kapi-slogan">Film ve dizi rehberi · Puanla · Eleştir · Arşivle</p>
<?php if ($bildirim !== null): ?>
    <div class="bildirim bildirim--<?= guvenli($bildirim['tur']) ?>" role="status">
        <?= $bildirim['tur'] === 'basari' ? '✓' : '!' ?> <?= guvenli($bildirim['mesaj']) ?>
    </div>
<?php endif; ?>
