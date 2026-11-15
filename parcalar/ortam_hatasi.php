<?php
/* PHP sürümü eski ya da MySQL eklentisi kapalıysa gösterilir (baslat.php çağırır).
   Bu dosya bilerek eski PHP'de de çalışacak kadar basit tutuldu. */
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Kurulum sorunu · Film Rafı</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<main class="sayfa">
    <div class="uye-karti uye-karti--hata">
        <p class="uye-karti-ust">FİLM RAFI · KURULUM SORUNU</p>
        <?php if ($sorun === 'php'): ?>
            <h1>PHP sürümü eski</h1>
            <p>Film Rafı <strong>PHP 8.0 veya üstü</strong> ister. Bu sunucuda PHP <?php echo htmlspecialchars(PHP_VERSION); ?> çalışıyor.</p>
            <p>Çözüm: XAMPP'ın güncel sürümünü (PHP 8.x) kurun.</p>
        <?php else: ?>
            <h1>MySQL eklentisi kapalı</h1>
            <p>PHP'nin <code>pdo_mysql</code> eklentisi etkin değil.</p>
            <ol>
                <li>XAMPP Control Panel → Apache satırında <strong>Config → PHP (php.ini)</strong>.</li>
                <li><code>;extension=pdo_mysql</code> satırının başındaki <code>;</code> işaretini silin.</li>
                <li>Apache'yi durdurup yeniden başlatın.</li>
            </ol>
        <?php endif; ?>
    </div>
</main>
</body>
</html>
