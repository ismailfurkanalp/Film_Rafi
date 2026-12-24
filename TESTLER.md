# Film Rafı – Testler

Her hafta yapılan testler, adımları ve sonuçlarıyla bu dosyaya eklenir.
Testler `kurulum.sql` ile kurulmuş temiz bir veritabanında yapılmıştır. 2. hafta testlerinde
sayfaların kullandığı fonksiyonlar doğrudan çağrılmış, 3. hafta testlerinde ise site bir web
sunucusunda çalıştırılıp sayfalara gerçek istekler (giriş, GET, POST) gönderilmiştir
(test hesapları: `demo` 5 kayıt, `deneme` 3 kayıt).

## 1. hafta – Veritabanı ve tablo

| # | Test | Adım | Beklenen | Sonuç |
|---|---|---|---|---|
| 1.1 | Kurulum | `kurulum.sql` phpMyAdmin → SQL sekmesinde çalıştırılır | Hata yok, 10 tablo oluşur | Geçti |
| 1.2 | Örnek kayıtlar | `SELECT … FROM kayitlar ORDER BY id` | En az 3 kayıt (8 kayıt) görünür | Geçti |
| 1.3 | Id ile sorgu | `SELECT * FROM kayitlar WHERE id = 1` | Yalnızca id'si 1 olan kayıt gelir | Geçti |
| 1.4 | Tekrar çalıştırma | `kurulum.sql` ikinci kez çalıştırılır | Kayıtlar çoğalmaz (`INSERT IGNORE`) | Geçti |

## 2. hafta – PDO bağlantısı, listeleme ve ekleme

| # | Test | Adım | Beklenen | Sonuç |
|---|---|---|---|---|
| 2.1 | PDO bağlantısı | `veritabani()` çağrılır | `film_rafi` veritabanına bağlanır | Geçti |
| 2.2 | Tek bağlantı | `veritabani()` iki kez çağrılır | Aynı PDO nesnesi döner | Geçti |
| 2.3 | Hata modu | Bağlantı özelliği okunur | `ERRMODE_EXCEPTION` | Geçti |
| 2.4 | Hatalı parola | `VT_PAROLA` yanlış verilir | `PDOException` fırlatılır (`baslat.php` bunu yakalayıp `parcalar/vt_hatasi.php` uyarısını gösterir) | Geçti |
| 2.5 | Listeleme (demo) | `arsivGetir()` `demo` hesabının id'siyle çağrılır | 5 kayıt MySQL'den gelir | Geçti |
| 2.6 | Listeleme (deneme) | `arsivGetir()` `deneme` hesabının id'siyle çağrılır | 3 kayıt gelir | Geçti |
| 2.7 | Zorunlu alan boş | `formuDogrula()` yapım ve durum boşken çağrılır | "Lütfen raftan bir yapım seçin." ve "Lütfen izleme durumunu seçin." çıkar, kayıt yazılmaz | Geçti |
| 2.8 | Geçersiz puan | Puan 11 gönderilir | "Puan 1 ile 10 arasında bir sayı olmalıdır." | Geçti |
| 2.9 | Mükerrer kayıt | Raftaki Interstellar tekrar eklenir | "Interstellar zaten rafınızda." | Geçti |
| 2.10 | Geçerli ekleme | The Matrix, Tamamlandı, puan 9 | Kayıt sayısı 1 artar, yeni kayıt rafta görünür | Geçti |
| 2.11 | Tırnaklı metin | Not: `<script>alert(1)</script> Neo'nun "seçimi"` | Prepared statement ile metin bozulmadan saklanır | Geçti |
| 2.12 | Güvenli çıktı | Aynı not ekrana basılır | `&lt;script&gt;…` olarak görünür, kod çalışmaz | Geçti |
| 2.13 | Başka hesap | Ekleme sonrası `deneme` rafı | Hâlâ 3 kayıt; yeni kayıt görünmez | Geçti |

Sonuç: 2. hafta testlerinin 13'ü de geçti.

## 3. hafta – Güncelleme ve silme

`demo` hesabıyla giriş yapıldı. Örnekteki numaralar temiz kurulumdakilerdir: Fury #3 (`demo`), Scarface #6 (`deneme`).

| # | Test | Adım | Beklenen | Sonuç |
|---|---|---|---|---|
| 3.1 | Düzenleme sayfası | `guncelle.php?id=3` açılır | Fury'nin formu mevcut değerlerle (İzleniyor) dolu gelir | Geçti |
| 3.2 | Geçerli güncelleme | Tamamlandı, puan 8, yeni not → Kaydet | `UPDATE` ile tabloda değişir | Geçti |
| 3.3 | Başarı mesajı | Kaydetten sonra | "Fury güncellendi." bildirimi | Geçti |
| 3.4 | Hatalı güncelleme | Durum İzlenecek + puan 7 | "Henüz izlemediğiniz bir yapıma puan veremezsiniz." çıkar, kayıt değişmez, seçilen değerler formda kalır | Geçti |
| 3.5 | Geçersiz id | `guncelle.php?id=abc`, `?id=-3`, id'siz | 404 + "Geçersiz kayıt numarası…" mesajı | Geçti |
| 3.6 | Olmayan id | `guncelle.php?id=99999` | 404 + "Kaset #99999 bulunamadı…" | Geçti |
| 3.7 | Başka üyenin kaydı (sayfa) | `demo` ile `guncelle.php?id=6` | 404, Scarface bilgileri gösterilmez | Geçti |
| 3.8 | Başka üyenin kaydı (POST) | `demo` ile id=6 için güncelleme formu gönderilir | `deneme`'nin kaydı değişmez | Geçti |
| 3.9 | Ana sayfada geçersiz id | `index.php?film=abc` | "Geçersiz kaset numarası…" bildirimi | Geçti |
| 3.10 | Ana sayfada olmayan id | `index.php?film=99999` | "Kaset #99999 rafta bulunamadı…" bildirimi | Geçti |
| 3.11 | Düzenleme bağlantısı | `index.php?film=3` | Pencerede "Düzenleme sayfasında aç" bağlantısı var | Geçti |
| 3.12 | Pencereden güncelleme | Kapak penceresindeki form gönderilir | Kayıt güncellenir | Geçti |
| 3.13 | GET ile silme | `sil.php?id=3` adres çubuğundan açılır | Silme yapılmaz, uyarı çıkar | Geçti |
| 3.14 | CSRF jetonsuz silme | Jetonsuz POST | Reddedilir, kayıt durur | Geçti |
| 3.15 | Başka üyenin kaydını silme | `demo` ile id=6 için POST | Silinmez, "bulunamadı" mesajı | Geçti |
| 3.16 | Geçersiz id ile silme | `id=abc` POST | "Geçersiz kayıt numarası; silme yapılmadı." | Geçti |
| 3.17 | Geçerli silme | "Raftan Kaldır" (POST, id=3) | `DELETE` ile tablodan silinir, kayıt sayısı 1 azalır, "Fury raftan kaldırıldı." | Geçti |
| 3.18 | Tekrar silme | Aynı id tekrar silinir | "Kaset #3 bulunamadı…" | Geçti |
| 3.19 | Silinen kaydı düzenleme | `guncelle.php?id=3` | 404 + "bulunamadı" mesajı | Geçti |
| 3.20 | Girişsiz erişim | Oturum açmadan `guncelle.php?id=6` | Giriş sayfasına yönlendirilir | Geçti |

Sonuç: 3. hafta testlerinin hepsi geçti (3.5'teki üç adres dahil 22 kontrol). Bu değişikliklerden sonra 2. hafta testleri yeniden çalıştırıldı ve yine hepsi geçti.

## 4. hafta – Arama, filtreleme ve sıralama

Site web sunucusunda çalıştırıldı; `demo` ve `deneme` hesaplarıyla giriş yapılıp `index.php` adresine farklı
arama, filtre ve sıralama değerleriyle istek gönderildi, raflarda görünen kasetler ve sıraları kontrol edildi.
Kendi kasetlerini ayırmak için çoğu testte Durum = "Sadece rafımdakiler" (`durum=rafim`) seçildi.

| # | Test | Adım | Beklenen | Sonuç |
|---|---|---|---|---|
| 4.1 | Kelimeyle arama | `q=inter` | Yalnızca Interstellar | Geçti |
| 4.2 | Büyük/küçük harf | `q=GODFATHER` | The Godfather | Geçti |
| 4.3 | Türkçe karakter (tür) | `q=suç` | The Godfather, Breaking Bad | Geçti |
| 4.4 | Durum filtresi | `durum=tamamlandi` | Godfather, Interstellar, Breaking Bad | Geçti |
| 4.5 | Kategori filtresi | `kategori=Bilim Kurgu` | Interstellar, Inception | Geçti |
| 4.6 | Arama + durum | `q=the` + Tamamlandı | Yalnızca The Godfather | Geçti |
| 4.7 | Arama + tür + durum | `q=in` + Bilim Kurgu + İzlenecek | Yalnızca Inception | Geçti |
| 4.8 | Ada göre | Suç rafı, Ad, artan / azalan | Breaking Bad → Godfather / tersi | Geçti |
| 4.9 | Yıla göre | Bilim Kurgu, Yapım yılı, artan / azalan | Inception (2010) → Interstellar (2014) / tersi | Geçti |
| 4.10 | id'ye göre | Suç rafı, Kaset no, artan / azalan | #1 → #5 / #5 → #1 | Geçti |
| 4.11 | Eklenme tarihine göre | Tarihler id sırasının tersine ayarlandı, artan / azalan | Tarihe göre sıralanır (id'ye göre değil) | Geçti |
| 4.12 | Puana göre | Bilim Kurgu, Puan, artan | Puansız Inception en sonda | Geçti |
| 4.13 | Sonuç yok (arama) | `q=zzzz` | "Sonuç bulunamadı: "zzzz" aramasına uyan kaset yok…" | Geçti |
| 4.14 | Sonuç yok (arama + filtre) | `q=godfather` + Korku / Gerilim | "…aramasına ve seçilen filtrelere uyan kaset yok…" | Geçti |
| 4.15 | Sonuç yok (filtre) | Korku / Gerilim + Tamamlandı | "Sonuç bulunamadı: seçilen filtrelere uyan kaset yok." | Geçti |
| 4.16 | Değerler korunur | `q=the`, Suç, Tamamlandı, Yapım yılı, Azalan → Uygula | Beşi de formda seçili kalır | Geçti |
| 4.17 | Listede olmayan sıralama | `sirala=baslik; DROP TABLE kayitlar`, `yon=yukari` | Yok sayılır, varsayılan sıralama; tablo sağlam | Geçti |
| 4.18 | SQL enjeksiyonu | `q=' OR 1=1 -- ` | Sonuç yok, hata yok, tablo sağlam | Geçti |
| 4.19 | Joker karakter | `q=%` | Her şeyi getirmez, sonuç yok | Geçti |
| 4.20 | Başka hesabın kaydı | `deneme` ile `q=godfather` (rafım) | `demo`'nun kaydı çıkmaz | Geçti |
| 4.21 | Güvenli çıktı | `q=<script>alert(1)</script>` | Kod çalışmaz, metin olarak görünür | Geçti |
| 4.22 | Misafir araması | Giriş yapmadan `q=godfather` | Vitrinde The Godfather | Geçti |
| 4.23 | Katalogda arama | `demo`, Tüm katalog, `q=scarface` | Rafta olmayan Scarface soluk kaset olarak çıkar | Geçti |
| 4.24 | Türkçe notta arama | `deneme`, `q=cadılar` ve `q=CADILAR` | The Shining ("Cadılar Bayramı…" notu) | Geçti |

Sonuç: 4. hafta testlerinin hepsi geçti (4.24 iki kelimeyle denendiği için 25 kontrol). Ardından 2. ve 3. hafta testleri temiz veritabanında yeniden çalıştırıldı ve yine hepsi geçti.
