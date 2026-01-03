# Dockline Binary Dosyaları Kurulum Kılavuzu

## ⚠️ Önemli Not

Dockline yapısı oluşturulmuştur ancak Apache ve MySQL binary dosyalarını manuel olarak kurmanız gerekmektedir.

## 📥 Apache Kurulumu

### Yöntem 1: Apache Lounge'dan İndirme (Önerilen)

1. **Apache İndir**: https://www.apachelounge.com/download/
   - Windows için Apache 2.4.x sürümünü indirin
   - VC++ Redistributable'ın kurulu olduğundan emin olun

2. **Kurulum Adımları**:
   ```
   1. İndirilen zip dosyasını açın
   2. İçindeki "Apache24" klasörünün içeriğini kopyalayın
   3. Tüm dosyaları C:\dockline\apache\ klasörüne yapıştırın
   4. httpd.exe dosyası apache\bin\ klasöründe olmalı
   ```

3. **Doğrulama**:
   - `apache\bin\httpd.exe` dosyasının varlığını kontrol edin
   - Komut satırından test: `apache\bin\httpd.exe -v`

### Yöntem 2: XAMPP'ten Kopyalama

Eğer sisteminizde XAMPP kuruluysa:

```batch
xcopy "C:\xampp\apache\*" "C:\dockline\apache\" /E /I /Y
```

## 📥 MySQL Kurulumu

### Yöntem 1: MySQL Community Server

1. **MySQL İndir**: https://dev.mysql.com/downloads/mysql/
   - Windows için "ZIP Archive" sürümünü seçin
   - "No thanks, just start my download" ile indirin

2. **Kurulum Adımları**:
   ```
   1. İndirilen zip dosyasını açın
   2. İçindeki tüm dosyaları C:\dockline\mysql\ klasörüne kopyalayın
   3. mysqld.exe dosyası mysql\bin\ klasöründe olmalı
   ```

3. **İlk Kurulum**:
   ```batch
   cd C:\dockline\mysql\bin
   mysqld.exe --initialize-insecure --datadir=C:\dockline\mysql\data
   ```

### Yöntem 2: XAMPP'ten Kopyalama

Eğer sisteminizde XAMPP kuruluysa:

```batch
xcopy "C:\xampp\mysql\*" "C:\dockline\mysql\" /E /I /Y
```

## 📥 PHP Kurulumu

### Yöntem 1: PHP Windows İndirme

1. **PHP İndir**: https://windows.php.net/download/
   - Thread Safe sürümünü seçin
   - En son PHP 8.x sürümünü indirin

2. **Kurulum Adımları**:
   ```
   1. İndirilen zip dosyasını açın
   2. İçindeki tüm dosyaları C:\dockline\php\ klasörüne kopyalayın
   3. php.exe dosyası php\ klasöründe olmalı
   ```

3. **Apache PHP Modülü**:
   - PHP zip dosyasında `php8apache2_4.dll` dosyası olmalı
   - Bu dosya `php\` klasöründe olmalı

### Yöntem 2: XAMPP'ten Kopyalama

```batch
xcopy "C:\xampp\php\*" "C:\dockline\php\" /E /I /Y
```

## 🔧 Hızlı Kurulum Scripti

Aşağıdaki script'i `kurulum.bat` olarak kaydedin ve XAMPP kuruluysa çalıştırın:

```batch
@echo off
chcp 65001 >nul
echo Dockline - XAMPP'ten Dosya Kopyalama
echo.

set XAMPP_PATH=C:\xampp
set DOCKLINE_PATH=C:\dockline

if not exist "%XAMPP_PATH%" (
    echo XAMPP bulunamadı: %XAMPP_PATH%
    echo Lütfen XAMPP yolunu düzenleyin veya manuel kurulum yapın.
    pause
    exit
)

echo XAMPP bulundu: %XAMPP_PATH%
echo.

echo [1/3] Apache kopyalanıyor...
xcopy "%XAMPP_PATH%\apache\*" "%DOCKLINE_PATH%\apache\" /E /I /Y /Q
echo     ✅ Apache kopyalandı

echo [2/3] MySQL kopyalanıyor...
xcopy "%XAMPP_PATH%\mysql\*" "%DOCKLINE_PATH%\mysql\" /E /I /Y /Q
echo     ✅ MySQL kopyalandı

echo [3/3] PHP kopyalanıyor...
xcopy "%XAMPP_PATH%\php\*" "%DOCKLINE_PATH%\php\" /E /I /Y /Q
echo     ✅ PHP kopyalandı

echo.
echo ========================================
echo    ✅ Kurulum tamamlandı!
echo ========================================
echo.
echo Şimdi start.bat dosyasını çalıştırabilirsiniz.
pause
```

## ✅ Kurulum Doğrulama

Kurulum sonrası şu dosyaların varlığını kontrol edin:

- ✅ `apache\bin\httpd.exe`
- ✅ `mysql\bin\mysqld.exe`
- ✅ `php\php.exe`
- ✅ `php\php8apache2_4.dll` (veya ilgili sürüm)

## 🚀 İlk Başlatma

1. `start.bat` dosyasını çalıştırın
2. Hata mesajı yoksa tarayıcıda `http://localhost` adresine gidin
3. Ana sayfa görünüyorsa kurulum başarılıdır!

## 📝 Notlar

- Tüm yollar `C:\dockline\` olarak ayarlanmıştır
- Farklı bir konuma kurulum yaparsanız yapılandırma dosyalarını güncelleyin
- İlk MySQL kurulumunda veritabanı klasörü boş olmalıdır
- Apache için VC++ Redistributable gerekebilir

## 🆘 Sorun Giderme

### Apache başlamıyor
- Port 80 kullanımda olabilir: `netstat -ano | findstr :80`
- VC++ Redistributable kurulu mu kontrol edin
- Yönetici olarak çalıştırın

### MySQL başlamıyor
- `mysql\data\` klasörünü silip yeniden initialize edin
- Yönetici olarak çalıştırın
- Port 3306 kullanımda olabilir

### PHP çalışmıyor
- `php\php.ini` dosyasının doğru yolda olduğundan emin olun
- Apache'yi yeniden başlatın

