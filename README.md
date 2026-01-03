# 🚢 Dockline - Gelişmiş Web Geliştirme ve Sunucu Yönetim Ekosistemi

![Dockline Logo](icon.png)

Dockline, modern web geliştiricileri ve sistem yöneticileri için tasarlanmış, XAMPP benzeri ancak çok daha gelişmiş özelliklere sahip, kapsamlı bir yerel geliştirme ve sunucu yönetim platformudur. Geleneksel stack'lerin (Apache, MySQL, PHP) ötesine geçerek; güvenlik, otomasyon ve bulut entegrasyonu gibi kritik katmanları tek bir çatı altında birleştirir.

---

## 🚀 Temel Özellikler

### 🛠 Tam Entegre Web Stack
- **Apache Sunucusu**: Optimize edilmiş konfigürasyonlarla yüksek performanslı HTTP sunucusu.
- **MySQL Veritabanı**: Veri yönetimi için optimize edilmiş ilişkisel veritabanı.
- **PHP Modülleri**: En güncel kütüphanelerle birlikte gelen PHP çalışma ortamı.
- **phpMyAdmin**: Web tabanlı veritabanı yönetim arayüzü.
- **Tomcat & FileZilla**: Java uygulamaları ve FTP sunucu desteği.

### 🛡 Gelişmiş Güvenlik Katmanı
- **DDoS Koruması & API Rate Limiting**: Sunucunuzu aşırı isteklerden koruyan akıllı hız sınırlama motoru.
- **Gelişmiş Güvenlik Formları**: Sistem güvenliğini ve erişim izinlerini yönetmek için özel GUI araçları.
- **SSL Otomatik Yenileme**: Sertifika yönetimini otomatize eden araçlar.

### ⚙️ Akıllı Yönetim & İzleme
- **Sistem Monitoring**: Sunucu kaynaklarını, CPU ve RAM kullanımını gerçek zamanlı izleme.
- **Log Analiz Motoru**: Hataları ve güvenlik tehditlerini tespit eden gelişmiş log tarama sistemi.
- **Cron Görev Yönetimi**: Zamanlanmış görevleri kolayca planlayın ve takip edin.
- **Gelişmiş Bildirim Motoru**: Kritik sistem olaylarında anlık uyarılar.

### ☁️ Bulut ve Yedekleme
- **Cloud Backup Entegrasyonu**: Veritabanı ve dosyalarınızı buluta güvenle yedekleyin.
- **MySQL Yedekleme Sistemi**: Periyodik ve manuel yedekleme seçenekleri.

---

## 📂 Proje Yapısı

```
dockline/
├── DocklineGUI/            # C# ile geliştirilmiş gelişmiş yönetim arayüzü
├── apache/                 # Apache Web Sunucusu (conf, bin, modules)
├── mysql/                  # MySQL Veritabanı yönetim merkezi
├── php/                    # PHP Runtime ve eklentileri
├── htdocs/                 # Web projelerinizin ana dizini (Document Root)
├── dockline-dashboard/      # Modern yönetim paneli arayüzü
├── scripts/                # Otomasyon ve kurulum scriptleri
└── logs/                   # Merkezi log kayıtları
```

---

## 🛠 Kurulum ve Kullanım

### Ön Gereksinimler
- Windows işletim sistemi (GUI araçları için .NET Runtime)
- Binary dosyaların (Apache, MySQL, PHP) yerleşimi için XAMPP varlığı veya manuel indirme.

### Adım Adım Kurulum

1.  **Repoyu Klonlayın:**
    ```bash
    git clone https://github.com/teymensel/dockline.git
    cd dockline
    ```

2.  **Binary Dosyaları Hazırlayın:**
    Dockline, repo boyutunu optimize etmek için binary dosyaları (.exe, .dll) içermez. Hazır script ile kurulum yapabilirsiniz:
    ```batch
    kurulum.bat
    ```
    *Bu script, sisteminizde kurulu olan XAMPP'i bulur ve gerekli dosyaları otomatik olarak kopyalar.*

3.  **Yönetim Panelini Başlatın:**
    `DocklineGUI` klasörü altındaki `start-gui.bat` veya ana dizindeki `start.bat` dosyasını çalıştırarak tüm servisleri aktif hale getirin.

---

## 🖥 Ekran Görüntüleri ve GUI Kullanımı

Dockline, komut satırı ile uğraşmak istemeyen kullanıcılar için gelişmiş arayüzler sunar:
- **MainForm**: Tüm servislerin durumunu izleyin.
- **SecurityManager**: Güvenlik duvarı ve IP bazlı kısıtlamaları yönetin.
- **SystemMonitoring**: Performans grafiklerini canlı izleyin.

---

## 📬 İletişim ve Destek

Sorularınız, önerileriniz veya hata bildirimleriniz için:

📧 **E-posta:** teymensel@gmail.com
🌐 **GitHub:** [@teymensel](https://github.com/teymensel)

---

## 📄 Lisans

Bu proje açık kaynaklı bir yazılımdır ve topluluk kullanımına sunulmuştur. Detaylar için `LICENSE.txt` dosyasına bakabilirsiniz.

---
*Created with ❤️ by Dockline Team*
