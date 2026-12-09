# Sales Modülü Migration'ları

Bu modülün migration dosyaları ana uygulamadan bağımsız olarak aşağıdaki klasörde tutulur:

```text
modules/Sales/database/migrations
```

`SalesServiceProvider`, bu klasörü `loadMigrationsFrom()` ile otomatik olarak Laravel migration sistemine kaydeder.

## Mevcut migration'lar

`2026_08_22_000001_add_branch_id_to_sales_tables.php` dosyası `customer_requests`, `offers` ve `offer_templates` tablolarına eksik `branch_id` alanını ekler.

`2026_08_22_000002_add_created_by_to_offer_templates.php` dosyası `offer_templates` tablosuna eksik `created_by` alanını ekler. Dosya, kolon zaten mevcutsa tekrar ekleme yapmaz.

## Kurulum

Modül `modules/Sales` konumuna yerleştirildikten sonra ana proje kökünde şu komut çalıştırılmalıdır:

```bash
composer dump-autoload -o
php artisan migrate --force
php artisan optimize:clear
```

Migration durumunu kontrol etmek için:

```bash
php artisan migrate:status
```

Migration'ların modül içinden yüklenmesi için provider içinde şu kayıt bulunur:

```php
$this->loadMigrationsFrom(__DIR__ . '/../../database/migrations');
```
