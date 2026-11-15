<?php /* MySQL'e bağlanılamadığında gösterilen sayfa (baslat.php çağırır) */ ?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Veritabanına bağlanılamadı · Film Rafı</title>
    <link rel="icon" href="assets/img/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<main class="sayfa">
    <div class="uye-karti uye-karti--hata">
        <p class="uye-karti-ust">FİLM RAFI · TEKNİK ARIZA</p>
        <h1>Veritabanına ulaşılamıyor</h1>
        <p>Veritabanına (MySQL) bağlanılamadı. Çözmek için:</p>
        <ol>
            <li>XAMPP Control Panel'i açın.</li>
            <li><strong>MySQL</strong> satırındaki <strong>Start</strong> düğmesine basın.</li>
            <li>Bu sayfayı yenileyin. Veritabanı ve tablolar otomatik oluşturulur.</li>
        </ol>
        <p>MySQL'in parolası ya da portu farklıysa <code>ayarlar.php</code> içinde <code>VT_PAROLA</code> / <code>VT_PORT</code> tanımlayın.
           Ayrıntılı kontrol için: <a href="kontrol.php">kurulum kontrolü</a>.</p>
        <p class="nerede-not">Teknik ayrıntı: <?= htmlspecialchars($sebep, ENT_QUOTES, 'UTF-8') ?></p>
    </div>
</main>
</body>
</html>
