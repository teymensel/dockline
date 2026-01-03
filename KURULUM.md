# Dockline Kurulum Kılavuzu

## 📋 Gereksinimler

- Windows 10/11
- Yönetici yetkileri (servisleri başlatmak için)
- Apache, MySQL ve PHP binary dosyaları

## 📥 İlk Kurulum (Binary Dosyalar)

### Yöntem 1: XAMPP'ten Kopyalama (En Kolay)

Eğer sisteminizde XAMPP kuruluysa:

1. **Otomatik Kopyalama**: `kurulum.bat` dosyasını çalıştırın
   - Bu script XAMPP'i otomatik bulur ve dosyaları kopyalar

2. **Manuel Kopyalama**: XAMPP klasöründen dosyaları kopyalayın:
   ```batch
   xcopy "C:\xampp\apache\*" "C:\dockline\apache\" /E /I /Y
   xcopy "C:\xampp\mysql\*" "C:\dockline\mysql\" /E /I /Y
   xcopy "C:\xampp\php\*" "C:\dockline\php\" /E /I /Y
   ```

### Yöntem 2: Manuel İndirme

XAMPP yoksa binary dosyalarını manuel indirmeniz gerekir:

- **Apache**: https://www.apachelounge.com/download/
- **MySQL**: https://dev.mysql.com/downloads/mysql/
- **PHP**: https://windows.php.net/download/

📖 **Detaylı kurulum bilgisi için `BINARY_KURULUM.md` dosyasına bakın**

## 🚀 Hızlı Başlangıç

### 1. Servisleri Başlatma

Çift tıklayarak `start.bat` dosyasını çalıştırın. Bu dosya:
- Apache web sunucusunu başlatır
- MySQL veritabanını başlatır
- Servislerin durumunu kontrol eder

### 2. Web Tarayıcısında Test

Tarayıcınızda şu adreslere gidin:
- **Ana Sayfa**: http://localhost
- **phpMyAdmin**: http://localhost/phpmyadmin
- **PHP Bilgisi**: http://localhost/phpinfo.php

### 3. Servisleri Durdurma

Servisleri durdurmak için `stop.bat` dosyasını çalıştırın.

## 📁 Klasör Yapısı

```
dockline/
├── apache/              # Apache web sunucusu
│   ├── bin/            # Çalıştırılabilir dosyalar
│   ├── conf/           # Yapılandırma dosyaları
│   ├── logs/           # Apache log dosyaları
│   └── modules/        # Apache modülleri
│
├── mysql/              # MySQL veritabanı
│   ├── bin/            # MySQL çalıştırılabilir dosyaları
│   ├── data/           # Veritabanı dosyaları
│   └── backup/         # Yedek dosyalar
│
├── php/                # PHP
│   └── ext/            # PHP uzantıları
│
├── htdocs/             # Web dosyaları (Document Root)
│   ├── dockline/       # Ana proje klasörü
│   └── phpmyadmin/     # phpMyAdmin
│
├── tomcat/             # Apache Tomcat (Java)
├── filezilla/          # FileZilla FTP Server
├── perl/               # Perl interpreter
├── mercury/            # Mercury Mail Server
├── temp/               # Geçici dosyalar
└── logs/               # Genel log dosyaları
```

## ⚙️ Yapılandırma

### Apache Ayarları
Dosya: `apache/conf/httpd.conf`
- Port: 80
- Document Root: `C:/dockline/htdocs`

### MySQL Ayarları
Dosya: `mysql/my.ini`
- Port: 3306
- Karakter Seti: utf8mb4

### PHP Ayarları
Dosya: `php/php.ini`
- Zaman Dilimi: Europe/Istanbul
- Memory Limit: 256M
- Upload Max: 64M

## 🔧 Sorun Giderme

### Port 80 kullanımda hatası
- Başka bir web sunucusu çalışıyor olabilir
- IIS'i durdurun veya Apache portunu değiştirin

### MySQL başlamıyor
- `mysql/data/` klasörünün boş olduğundan emin olun
- Yönetici olarak çalıştırın

### PHP çalışmıyor
- `php/php.ini` dosyasının doğru yolda olduğundan emin olun
- Apache'yi yeniden başlatın

## 📝 Notlar

- Tüm yollar `C:/dockline/` olarak ayarlanmıştır
- Farklı bir konuma kurulum yaparsanız yapılandırma dosyalarını güncelleyin
- Log dosyaları `logs/` klasöründe saklanır
- Yedekler `mysql/backup/` klasörüne alınabilir

## 🎯 Sonraki Adımlar

1. **Binary Dosyaları Kurun**: `kurulum.bat` çalıştırın veya manuel kurulum yapın
2. **Servisleri Başlatın**: `start.bat` dosyasını çalıştırın
3. **phpMyAdmin Kurun**: `htdocs/phpmyadmin/` klasörüne phpMyAdmin'i indirin
4. **Projelerinizi Ekleyin**: Projelerinizi `htdocs/` klasörüne yerleştirin
5. **Veritabanı Yedekleri**: Düzenli olarak `mysql/backup/` klasörüne yedek alın
6. **Güvenlik**: Varsayılan şifreleri değiştirin

## ⚠️ Önemli Notlar

- İlk kurulumda binary dosyalar (Apache, MySQL, PHP) eksik olabilir
- `start.bat` çalıştırdığınızda dosya bulunamazsa `kurulum.bat` çalıştırın
- XAMPP yoksa `BINARY_KURULUM.md` dosyasındaki adımları takip edin

