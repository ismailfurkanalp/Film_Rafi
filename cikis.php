<?php
/* ==========================================================
   FİLM RAFI - ÇIKIŞ
   Yalnızca POST + geçerli CSRF jetonuyla çalışır; böylece başka
   bir sitedeki bağlantı kullanıcıyı habersizce çıkaramaz.
========================================================== */
$uyelik_sayfasi = true;
require_once 'baslat.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrfDogrula()) {
    yonlendir('index.php');
}

// Oturum verilerini ve çerezi temizle, yeni boş oturum aç
$_SESSION = [];
session_destroy();
session_start();
session_regenerate_id(true);

bildirimAyarla('basari', 'Çıkış yapıldı. Görüşmek üzere!');
yonlendir('index.php');
