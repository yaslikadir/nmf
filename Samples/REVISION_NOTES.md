# Samples Modülü Revizyon Notları

## Uygulanan değişiklikler

Samples modülünde numune, transfer, ön işlem, imha, işlem geçmişi, depo lokasyonu ve ölçüm planı kayıtları aktif şube kapsamına alınmıştır.

`Modules\Samples\Support\BranchScoped` trait'i ile model sorguları `session('active_branch_id')` üzerinden otomatik filtrelenir. Aktif şube seçilmemişse sorgular güvenli varsayılan olarak kayıt döndürmez. Yeni kayıt oluşturulurken `branch_id` değeri istemciden alınmaz; aktif şubeden sunucu tarafında atanır.

`Modules\Samples\Support\BranchAuthorization` trait'i ile controller seviyesinde görüntüleme, oluşturma, güncelleme ve silme permission kontrolleri eklenmiştir.

Sales modülüne taşınan `Offer` ve `OfferItem` sınıflarına kalan eski `App\Models` referansları güncellenmiştir. Sample modelindeki Offer ilişkisi artık `Modules\Sales\Models\Offer` sınıfını kullanır.

`2026_08_22_000002_add_branch_id_to_sample_tables.php` migration'ı samples, sample_transfers, sample_preparations, sample_disposals, sample_transactions, storage_locations ve measurement_plans tablolarına eksik `branch_id` alanını ekler. Mevcut sample, child process ve measurement plan kayıtlarının branch_id değerleri mümkün olduğunda ilişkili offer/sample kayıtlarından doldurulur.

Kabul ve transfer akışlarında `exists` validasyonunun başka şubeden kayıt seçmeye izin vermemesi için ilgili Eloquent modelleri üzerinden tekrar doğrulama yapılmıştır.

## Kurulum

Modülü `modules/Samples` konumuna yerleştirin ve ana proje kökünde çalıştırın:

```bash
composer dump-autoload -o
php artisan migrate --force
php artisan optimize:clear
```

Migration dosyaları modül içindedir ve `SampleServiceProvider` tarafından `loadMigrationsFrom()` ile yüklenir.

## Not

Tam Laravel entegrasyon testi ana uygulama, veritabanı ve dış bağımlılıklar arşivde bulunmadığı için çalıştırılamamıştır. Tüm modül PHP dosyaları PHP 8.4 üzerinde syntax kontrolünden geçirilmelidir.
## Transfer şeması ek düzeltmesi

`sample_transfers` tablosunda controller tarafından kullanılan ancak eski migration’da bulunmayan `requested_by`, `received_by`, `transfer_date`, `received_date`, `condition_check_result` ve `transport_conditions` alanları da aynı modül migration’ına geriye uyumlu olarak eklendi. Alanlar mevcutsa tekrar oluşturulmaz.
