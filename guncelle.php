<?php
/* ==========================================================
   FİLM RAFI - KAYIT GÜNCELLEME
   Kapak penceresindeki "Güncelle" formundan POST ile gelir.
   Kaydın durumunu, puanını ve notunu değiştirir.
========================================================== */
$giris_zorunlu = true;        // yalnızca üyeler
require_once 'baslat.php';   // oturum, veritabanı, giriş kontrolü, $arsiv ve $katalog

/* 1. Yalnızca POST kabul edilir */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    bildirimAyarla('hata', 'Güncelleme yalnızca kapak penceresindeki formla yapılabilir.');
    yonlendir('index.php');
}
if (!csrfDogrula()) {
    bildirimAyarla('hata', 'Oturum süresi dolmuş olabilir, lütfen tekrar deneyin.');
    yonlendir('index.php');
}

/* 2. Güncellenecek kaydı bul */
$id = (int) ($_POST['id'] ?? 0);
$kayit = kayitBul($arsiv, $id);

if ($kayit === null) {
    bildirimAyarla('hata', 'Güncellenmek istenen kaset rafta bulunamadı.');
    yonlendir('index.php');
}

/* 3. Form verilerini al ve ortak doğrulama fonksiyonuyla kontrol et */
$veri = [
    'durum' => trim($_POST['durum'] ?? ''),
    'puan'  => trim($_POST['puan'] ?? ''),
    'not'   => trim($_POST['not'] ?? ''),
];
$hatalar = durumPuanNotDogrula($veri, $durumlar);

if (count($hatalar) > 0) {
    // Hataları tek mesajda birleştir ve kapak penceresine geri dön
    bildirimAyarla('hata', 'Güncellenemedi: ' . implode(' ', $hatalar));
    yonlendir('index.php?film=' . $id);
}

/* 4. Veritabanındaki kaydı güncelle (yalnızca bu kullanıcının kaydı) */
$puan = $veri['puan'] === '' ? null : (int) $veri['puan'];
kayitGuncelle($pdo, $kullanici['id'], $id, $veri['durum'], $puan, $veri['not']);

bildirimAyarla('basari', '"' . $kayit['baslik'] . '" güncellendi.');
yonlendir('index.php?film=' . $id);
