# Katkı rehberi / Contributing

1. Büyük bir değişiklikten önce bir issue açın.
2. Repoyu fork edin, yeni bir branch oluşturun: `git checkout -b ozellik/kisa-ad`
3. Yerelde test edin: `php -S localhost:8000 -t public`
4. Pull request açın; ne değiştiğini ve nasıl test ettiğinizi yazın.

Kurallar: bağımlılık eklemeyin, SQL için prepared statement kullanın, çıktıları `e()` ile kaçırın,
POST formlarında CSRF alanını unutmayın. Güvenlik açığını herkese açık issue yerine bakımcıya özel bildirin.

## Fikirler
- Markdown desteği
- Etiketler
- Dışa aktarma
- İngilizce arayüz
