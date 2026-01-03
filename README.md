# Dockline - Gelişmiş Web Geliştirme Ortamı

Dockline, XAMPP benzeri profesyonel bir web geliştirme ortamıdır. Apache, MySQL, PHP ve diğer araçları içerir.

## Özellikler

- **Apache Web Sunucusu**: Modern web uygulamaları için güçlü HTTP sunucusu
- **MySQL Veritabanı**: İlişkisel veritabanı yönetim sistemi
- **PHP**: Sunucu tarafı programlama dili
- **phpMyAdmin**: Web tabanlı MySQL yönetim arayüzü
- **Tomcat**: Java web uygulamaları için servlet container
- **FileZilla FTP**: FTP sunucu desteği
- **Mercury Mail**: E-posta sunucusu

## Klasör Yapısı

```
dockline/
├── apache/          # Apache web sunucusu
│   ├── bin/         # Çalıştırılabilir dosyalar
│   ├── conf/        # Yapılandırma dosyaları
│   ├── logs/        # Log dosyaları
│   └── modules/      # Apache modülleri
├── mysql/           # MySQL veritabanı
│   ├── bin/         # MySQL çalıştırılabilir dosyaları
│   ├── data/        # Veritabanı dosyaları
│   └── backup/      # Yedek dosyalar
├── php/             # PHP
│   └── ext/         # PHP uzantıları
├── htdocs/          # Web dosyaları (Document Root)
│   ├── dockline/    # Ana proje klasörü
│   └── phpmyadmin/  # phpMyAdmin
├── tomcat/          # Apache Tomcat
├── filezilla/       # FileZilla FTP Server
├── perl/            # Perl interpreter
├── mercury/         # Mercury Mail Server
├── temp/            # Geçici dosyalar
└── logs/            # Genel log dosyaları
```

## Kurulum

### İlk Kurulum (Binary Dosyalar)

**ÖNEMLİ**: Dockline yapısı hazır ancak Apache, MySQL ve PHP binary dosyalarını kurmanız gerekiyor.

#### Yöntem 1: XAMPP'ten Kopyalama (Önerilen)
```batch
kurulum.bat
```
Bu script XAMPP'i otomatik bulur ve gerekli dosyaları kopyalar.

#### Yöntem 2: Manuel İndirme
Detaylı bilgi için `BINARY_KURULUM.md` dosyasına bakın.

### Servisleri Başlatma

1. Binary dosyaları kurduktan sonra `start.bat` dosyasını çalıştırın
2. Web tarayıcınızda `http://localhost` adresine gidin
3. phpMyAdmin için `http://localhost/phpmyadmin` adresine gidin

### Servisleri Durdurma

`stop.bat` dosyasını çalıştırın.

## Varsayılan Ayarlar

- **Apache Port**: 80
- **MySQL Port**: 3306
- **phpMyAdmin**: http://localhost/phpmyadmin
- **Document Root**: htdocs/

## Dokümantasyon

- **README.md** - Genel bilgiler (bu dosya)
- **KURULUM.md** - Detaylı kurulum kılavuzu
- **BINARY_KURULUM.md** - Binary dosyaları kurulum rehberi
- **CHANGELOG.md** - Değişiklik günlüğü

## Sorun Giderme

Eğer `start.bat` çalıştırdığınızda "dosya bulunamadı" hatası alıyorsanız:

1. `kurulum.bat` dosyasını çalıştırın (XAMPP varsa)
2. Veya `BINARY_KURULUM.md` dosyasındaki adımları takip edin

## Lisans

Bu proje açık kaynaklıdır ve özgürce kullanılabilir.

