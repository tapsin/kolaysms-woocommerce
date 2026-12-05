# KolaySMS for WooCommerce

[KolaySMS](https://kolaysms.com.tr) üzerinden WooCommerce sipariş durumu SMS’i ve OTP doğrulaması gönderen bir WordPress eklentisi.

A WordPress plugin that sends WooCommerce order-status SMS and OTP verifications through [KolaySMS](https://kolaysms.com.tr).

**Bir KolaySMS hesabı ve API anahtarı gerekir.** Bu eklenti SATARIZ TEKNOLOJI’nin KolaySMS hizmetini kullanır; WooCommerce veya Automattic ile bağlı değildir.

A **KolaySMS account and API token are required**. This plugin is not affiliated with WooCommerce or Automattic.

---

## Türkçe

### Nedir?

KolaySMS for WooCommerce, sipariş durumu değişince müşteriye SMS gönderir, yeni siparişte yöneticiye SMS iletebilir ve kayıt / klasik ödeme sırasında telefonu tek kullanımlık kod (OTP) ile doğrulayabilir.

### Özellikler

- Sipariş durumu bildirimleri (ör. işleniyor, tamamlandı, bekletildi, iptal, iade) ve durum başına düzenlenebilir şablonlar
- Yeni sipariş için yönetici SMS’i
- Takip numarası alanı; şablonlarda kullanılabilir
- Türk cep numaralarını `905XXXXXXXXX` biçimine çevirme (`0532…`, `+90`, `0090…`)
- Kayıt ve **klasik** WooCommerce ödeme OTP’si (süre, bekleme, deneme sınırı)
- WooCommerce HPOS uyumu
- Gönderim günlüğü (OTP metni günlükte saklanmaz) ve saklama süresi
- Türkçe çeviri dosyaları
- **ASCII kipi varsayılan olarak açık:** Türkçe karakterler gönderilmeden önce ASCII’ye çevrilir. KolaySMS UTF-8 kabul eder; bazı operatörler Türkçe karakterli iletileri teslim etmeyebilir. Teslimatı doğruladıysanız ayardan kapatabilirsiniz.

### Gereksinimler

- WordPress 5.8+, PHP 7.4+, WooCommerce
- https://kolaysms.com.tr hesabı, API anahtarı ve kredi

### Kurulum

1. GitHub Sürümler sayfasındaki `kolaysms-for-woocommerce.zip` dosyasını indirin (veya kaynak ağacı `wp-content/plugins/` altına kopyalayın).
2. Eklentiler menüsünden **KolaySMS for WooCommerce** eklentisini etkinleştirin.
3. **WooCommerce → KolaySMS** sayfasına gidin.

### Yapılandırma

1. API anahtarını girin.
2. Hangi sipariş durumlarının SMS tetikleyeceğini seçin ve şablonları düzenleyin.
3. İsterseniz yönetici yeni sipariş SMS’ini ve kayıt / ödeme OTP’sini açın.
4. ASCII kipini gözden geçirip kaydedin.

### Kullanım ve yer tutucular

Şablonlarda kullanabileceğiniz yer tutucular: `{order_id}`, `{total}`, `{status}`, `{customer_name}`, `{tracking_number}`.

API `https://kolaysms.com.tr/api/send` adresine `token`, `numara` ve `mesaj` gönderir. Başarı: HTTP 2xx **ve** gövdede `ID:<ileti kimliği>`. Anahtar günlüğe yazılmaz.

### Durum / Status

Bu sürüm **1.0.1**’dir. Bu çalışma ortamında birim testleri (PHPUnit: 117 test, 339 iddia) ve PHPCS temizdir. Duman testleri HTTP katmanını taklit eder. **Gerçek SMS gönderimi test edilmedi.** Eklenti WordPress.org’a gönderilmedi.

### Lisans

GPLv2 veya sonrası. Ayrıntı için `readme.txt` dosyasına bakın.

---

## English

### What it is

KolaySMS for WooCommerce sends customers an SMS when an order status changes, can notify an administrator of new orders, and can verify a phone number with a one-time password at registration or classic checkout.

### Features

- Order-status SMS with editable per-status templates
- Admin SMS for new orders
- Tracking-number field on the order screen, usable in templates
- Turkish mobile numbers normalised to `905XXXXXXXXX`
- OTP at registration and **classic** WooCommerce checkout (expiry, cooldown, rate limits). Block checkout OTP is not included.
- HPOS compatible
- Message log (OTP codes are not stored) with configurable retention
- Turkish translations
- **ASCII mode on by default.** KolaySMS accepts UTF-8, but some operators may not deliver Turkish characters. Turn the option off only after you have confirmed delivery.

### Requirements

- WordPress 5.8+, PHP 7.4+, WooCommerce
- A KolaySMS account, API token and credits at https://kolaysms.com.tr

### Installation

1. Download `kolaysms-for-woocommerce.zip` from GitHub Releases (or copy the plugin folder into `wp-content/plugins/`).
2. Activate **KolaySMS for WooCommerce**.
3. Open **WooCommerce → KolaySMS**.

### Configuration

Enter the API token, choose which order statuses send SMS, edit templates, optionally enable admin new-order SMS and OTP, review ASCII mode, then save.

### Usage and placeholders

Placeholders: `{order_id}`, `{total}`, `{status}`, `{customer_name}`, `{tracking_number}`.

Requests go to `https://kolaysms.com.tr/api/send` with `token`, `numara` and `mesaj`. Success is HTTP 2xx **and** a body matching `ID:<message id>`. The token is never written to the log.

### Durum / Status

Version **1.0.1**. In this workspace, PHPUnit (117 tests, 339 assertions) and PHPCS were clean. Smoke tests mock HTTP. **Real SMS sending was not tested.** The plugin has not been submitted to WordPress.org.

### License

GPLv2 or later. See `readme.txt`.

---

## 💝 Destekle / Support

Eğer bu proje sana yararlı olduysa, lütfen destekle:

- **Bağış**: [nowpayments.io/donation/tapsin](https://nowpayments.io/donation/tapsin)
- **GitHub Sponsor**: [Sponsor olmak için tıkla](https://github.com/sponsors/tapsin)
- **Ko-fi**: [Ko-fi.com/tapsin](https://ko-fi.com/tapsin)
- ⭐ **GitHub'da yıldız ver** — Gratis ve yardımcı! 
