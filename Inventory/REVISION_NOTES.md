# Inventory Revizyon Notları

## Karşılaştırma sonucu

Yeni Inventory ZIP’i, eski arşivde bulunan dokuz Blade ekranını içeriyordu; eski view dosyalarıyla karşılaştırıldığında ana ekranların görsel akışları korunmuştu. Ancak yeni modülde stok kategori, stok satırı ve stok hareketi modelleri bulunmuyordu. Bu sınıflar ana uygulama `App\\Models` namespace’ine bağımlıydı.

## Uygulanan düzeltmeler

InventoryCategory, Inventory ve StockMovement modelleri `Modules\\Inventory\\Models` namespace’i altında oluşturuldu. Mevcut cihaz, bakım, kalibrasyon, cihaz aksiyonu, cihaz lokasyonu, ekipman ve malzeme modelleri de modül namespace’ine taşındı. Shared User ve Definition modeli açık `App\\Models` referanslarıyla korundu.

Stok Hareketleri view’ında `$mov` döngüsü içinde yanlışlıkla kullanılan `$item` değişkeni düzeltildi. Bu hata ekran açılışında `Undefined variable $item` oluşturuyordu.

Aktif şube global scope’u, kayıt oluşturma/güncelleme branch koruması ve QMS/Planning modüllerindeki desenle uyumlu InventoryBranchAccess middleware’i eklendi. Route’lar aktif şube ve permission seviyesine göre korunuyor.

Inventory tablolarına branch_id ekleyen migration oluşturuldu. Ayrıca controller’ların kullandığı ancak ilk migration’da bulunmayan `stock_movements`, `device_actions` ve `device_user` tabloları için migration eklendi.

DeviceController’daki `$request->all()` kullanımları kontrollü alan listeleriyle değiştirildi. Stok çıkışında pasif malzeme kontrolü, FEFO sırasında satır kilitleme ve işlem sırasında stok değişikliği kontrolü eklendi. Toplu sayımda negatif ve geçersiz miktarlar reddediliyor.

## Deployment

```bash
cd /var/www/projem
rm -rf modules/Inventory
unzip Inventory_revised_v1.zip -d modules
composer dump-autoload -o
php artisan migrate --force
php artisan optimize:clear
```

Mevcut üretim kayıtlarının branch_id değeri otomatik tahmin edilmez. Canlı stok, malzeme ve cihaz kayıtlarını doğru şubelerle eşleştiren kontrollü bir backfill yapılmalıdır. Backfill tamamlanana kadar aktif şube scope’u eski kayıtlarda kayıtları göstermeyebilir; bu fail-closed güvenlik davranışıdır.
