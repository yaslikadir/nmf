# Sales Modülü Revizyon Notları

Bu sürümde mevcut kaynak dosyalarındaki yorumlar ve yazar bilgileri korunarak Sales modülünün çalışma zamanı ve erişim güvenliği güçlendirilmiştir.

## Uygulanan değişiklikler

Satış modelleri `Modules\\Sales\\Models` namespace’ine bağlanmıştır. `OfferController`, `CustomerRequestController` ve `OfferTemplateController` içinde yanlış kalan `App\\Models\\Offer`, `OfferTemplate`, `CustomerRequest`, `Customer` ve `Contact` referansları düzeltilmiştir. View dosyalarındaki eski model referansları da güncellenmiştir.

Teklif, müşteri talebi ve teklif şablonu işlemlerinde aktif şube seçimi zorunlu hale getirilmiştir. Yeni kayıtların `branch_id` değeri istemciden değil sunucu tarafında aktif session şubesinden atanır. Müşteri, kontak ve teklif ilişkileri aynı şube kapsamında doğrulanır; çapraz şube kayıt bağlama girişimleri reddedilir.

Listeleme, görüntüleme, oluşturma, güncelleme, silme, tekliften talep dönüşümü, PDF/ODT indirme, Excel endpoint’i ve AJAX endpoint’lerine controller seviyesinde permission ve branch kontrolleri eklenmiştir. Kullanıcı arayüzündeki buton gizlemeleri artık tek güvenlik katmanı değildir.

`OfferItem` içindeki `ScopeParameter` ve `OfferRevision` içindeki `User` namespace hataları düzeltilmiş; `Offer` modeline eksik kalem, revizyon ve scope type ilişkileri; `CustomerRequest` modeline dönüştürülen teklif ilişkisi eklenmiştir. `OfferTemplate` modelinin controller ve editör tarafından kullanılan alanları fillable listesine alınmıştır. Eksik şablon `edit`, `update`, `show` ve `uploadAsset` metotları tamamlanmıştır.

## Doğrulama

Tüm PHP dosyaları PHP 8.3 CLI ile `php -l` sözdizimi kontrolünden geçirilmiştir. Tam Laravel entegrasyon testi ana uygulama, veritabanı, `HasBranch` trait’i ve çalışma ortamındaki middleware/service sınıfları arşivde bulunmadığı için bu paket dışında çalıştırılmalıdır.

## Ek düzeltme

`CustomerRequestController` içinde kullanılan `Offer::withTrashed()` çağrısının çalışabilmesi için `Offer` modeline `Illuminate\\Database\\Eloquent\\SoftDeletes` trait’i eklendi. Bu değişiklik, `offers` tablosunda `deleted_at` kolonu mevcutsa doğrudan çalışır; kolon mevcut değilse ayrıca migration gerekir.
