# Not Defteri

PHP ve SQLite ile yazılmış, kendi sunucunuzda çalışan basit bir not defteri.
*A minimal self-hosted notepad built with PHP and SQLite.*
(Erken sürüm, henüz test edilmedi)

## Özellikler
- Not ekleme, düzenleme, silme ve arama
- Parola korumalı tek kullanıcı girişi
- Koyu tema ve mobil uyum
- Framework ve bağımlılık yok

## Gereksinimler
PHP 8.1+ ve `pdo_sqlite` eklentisi.

## Kurulum
1. `config.example.php` dosyasını `config.php` olarak kopyalayın ve parola belirleyin.
2. `data/` klasörü PHP tarafından yazılabilir olmalı.
3. Yerelde: `php -S localhost:8000 -t public`
4. Sunucuda: web kök dizini (document root) **`public/`** olmalı. Plesk: Hosting Settings > Document root.

Canlı ortamda HTTPS kullanın.

## Katkı
[CONTRIBUTING.md](CONTRIBUTING.md) dosyasına bakın.

## Lisans
MIT
