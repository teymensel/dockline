<?php
session_start();
if(!isset($_SESSION['logged_in'])) {
    header("Location: login.php");
    exit();
}

// Ayarları kaydetme işlemi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save_settings'])) {
        // Burada veritabanı güncelleme işlemleri yapılacak
        $_SESSION['success_message'] = "Ayarlar başarıyla güncellendi!";
        header("Location: ayarlar.php");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kişisel Ayarlar - Yönetim Paneli</title>
    <!-- Favicon -->
    <link rel="icon" href="<?php echo (isset($basePath) ? $basePath : '') . '/' . ltrim((isset($site['favicon']) ? $site['favicon'] : 'icon.ico'), '/'); ?>" type="image/x-icon">
    <link rel="shortcut icon" href="<?php echo (isset($basePath) ? $basePath : '') . '/' . ltrim((isset($site['favicon']) ? $site['favicon'] : 'icon.ico'), '/'); ?>" type="image/x-icon">

    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Mevcut CSS dosyasını dahil et -->
    <link href="style.css" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #34495e;
            --accent-color: #3498db;
            --success-color: #2ecc71;
            --warning-color: #f1c40f;
            --danger-color: #e74c3c;
            --gray-dark: #2c3e50;
            --gray-light: #f5f6fa;
            --card-bg: #ffffff;
            --text-color: #2c3e50;
        }

        body {
            background-color: #f0f2f5;
            color: var(--text-color);
            font-family: 'Segoe UI', sans-serif;
        }

        /* Özel Scrollbar */
        ::-webkit-scrollbar {
            width: 10px;
            height: 10px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 5px;
        }

        ::-webkit-scrollbar-thumb {
            background: var(--accent-color);
            border-radius: 5px;
            transition: all 0.3s ease;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #2980b9;
        }

        .settings-card {
            background: var(--card-bg);
            border-radius: 15px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.05);
            margin-bottom: 25px;
            border: 1px solid rgba(0,0,0,0.05);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .settings-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .settings-header {
            padding: 20px 25px;
            border-bottom: 1px solid rgba(0,0,0,0.05);
            background-color: rgba(52, 152, 219, 0.05);
            border-radius: 15px 15px 0 0;
        }

        .settings-header h5 {
            color: var(--primary-color);
            font-weight: 600;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .settings-header h5 i {
            color: var(--accent-color);
        }

        .settings-body {
            padding: 25px;
            background: linear-gradient(to bottom, rgba(52, 152, 219, 0.02), transparent);
        }

        .settings-section {
            margin-bottom: 25px;
        }

        .form-label {
            font-weight: 500;
            color: var(--gray-dark);
            margin-bottom: 8px;
        }

        .form-select, .form-control {
            border: 1px solid rgba(0,0,0,0.1);
            border-radius: 8px;
            padding: 10px 15px;
            transition: all 0.3s ease;
        }

        .form-select:focus, .form-control:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }

        .form-switch .form-check-input {
            width: 45px;
            height: 24px;
            margin-top: 0;
        }

        .form-switch .form-check-input:checked {
            background-color: var(--accent-color);
            border-color: var(--accent-color);
        }

        .form-switch .form-check-label {
            padding-left: 10px;
            color: var(--gray-dark);
        }

        .color-picker-wrapper {
            display: flex;
            align-items: center;
            gap: 15px;
            background: rgba(52, 152, 219, 0.05);
            padding: 10px;
            border-radius: 8px;
        }

        .color-preview {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            border: 2px solid rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }

        input[type="color"] {
            width: 100px;
            height: 40px;
            padding: 2px;
            border-radius: 8px;
            border: 1px solid rgba(0,0,0,0.1);
        }

        .btn {
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background-color: var(--accent-color);
            border: none;
        }

        .btn-primary:hover {
            background-color: #2980b9;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(52, 152, 219, 0.2);
        }

        .btn-warning {
            background-color: var(--warning-color);
            border: none;
            color: var(--gray-dark);
        }

        .alert {
            border-radius: 10px;
            border: none;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        /* Animasyonlar */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .settings-card {
            animation: fadeIn 0.5s ease forwards;
        }

        .settings-card:nth-child(2) { animation-delay: 0.1s; }
        .settings-card:nth-child(3) { animation-delay: 0.2s; }
        .settings-card:nth-child(4) { animation-delay: 0.3s; }

        /* Responsive Düzenlemeler */
        @media (max-width: 768px) {
            .settings-body {
                padding: 15px;
            }

            .settings-header {
                padding: 15px 20px;
            }

            .btn {
                width: 100%;
                margin-bottom: 10px;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <?php include 'sidebar.php'; ?>

    <!-- Top Bar -->
    <?php include 'topbar.php'; ?>

    <!-- Main Content -->
    <div class="main-content">
        <div class="container-fluid">
            <!-- Başlık -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="mb-0">Kişisel Ayarlar</h4>
            </div>

            <?php if(isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php 
                echo $_SESSION['success_message'];
                unset($_SESSION['success_message']);
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <form method="POST" action="" enctype="multipart/form-data">
                <!-- Genel Ayarlar -->
                <div class="settings-card">
                    <div class="settings-header">
                        <h5 class="mb-0"><i class="fas fa-cog me-2"></i>Genel Ayarlar</h5>
                    </div>
                    <div class="settings-body">
                        <div class="settings-section">
                            <div class="mb-3">
                                <label class="form-label">Dil Seçimi</label>
                                <select class="form-select">
                                    <option value="tr">Türkçe</option>
                                    <option value="en">English</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Zaman Dilimi</label>
                                <select class="form-select">
                                    <option value="Europe/Istanbul">Türkiye (UTC+3)</option>
                                    <option value="UTC">UTC</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Tarih Formatı</label>
                                <select class="form-select">
                                    <option value="d.m.Y">DD.MM.YYYY</option>
                                    <option value="Y-m-d">YYYY-MM-DD</option>
                                    <option value="d/m/Y">DD/MM/YYYY</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Görünüm Ayarları -->
                <div class="settings-card">
                    <div class="settings-header">
                        <h5 class="mb-0"><i class="fas fa-paint-brush me-2"></i>Görünüm Ayarları</h5>
                    </div>
                    <div class="settings-body">
                        <div class="settings-section">
                            <div class="mb-3">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="darkMode">
                                    <label class="form-check-label" for="darkMode">Koyu Mod</label>
                                </div>
                            </div>
                            <div class="mb-3">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="compactMode">
                                    <label class="form-check-label" for="compactMode">Kompakt Görünüm</label>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Tema Rengi</label>
                                <div class="color-picker-wrapper">
                                    <input type="color" class="form-control form-control-color" value="#3498db">
                                    <div class="color-preview" style="background-color: #3498db"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Bildirim Ayarları -->
                <div class="settings-card">
                    <div class="settings-header">
                        <h5 class="mb-0"><i class="fas fa-bell me-2"></i>Bildirim Ayarları</h5>
                    </div>
                    <div class="settings-body">
                        <div class="settings-section">
                            <div class="mb-3">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="emailNotif" checked>
                                    <label class="form-check-label" for="emailNotif">E-posta Bildirimleri</label>
                                </div>
                            </div>
                            <div class="mb-3">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="browserNotif">
                                    <label class="form-check-label" for="browserNotif">Tarayıcı Bildirimleri</label>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Bildirim Sıklığı</label>
                                <select class="form-select">
                                    <option value="instant">Anında</option>
                                    <option value="hourly">Saatlik Özet</option>
                                    <option value="daily">Günlük Özet</option>
                                    <option value="weekly">Haftalık Özet</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Güvenlik Ayarları -->
                <div class="settings-card">
                    <div class="settings-header">
                        <h5 class="mb-0"><i class="fas fa-shield-alt me-2"></i>Güvenlik Ayarları</h5>
                    </div>
                    <div class="settings-body">
                        <div class="settings-section">
                            <div class="mb-3">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="twoFactor">
                                    <label class="form-check-label" for="twoFactor">İki Faktörlü Doğrulama</label>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Oturum Zaman Aşımı</label>
                                <select class="form-select">
                                    <option value="30">30 dakika</option>
                                    <option value="60">1 saat</option>
                                    <option value="120">2 saat</option>
                                    <option value="240">4 saat</option>
                                </select>
                            </div>
<!-- Şifre değiştirme butonunu güncelliyoruz -->
<div class="mb-3">
    <button type="button" class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#changePasswordModal">
        <i class="fas fa-key me-2"></i>Şifre Değiştir
    </button>
</div>

<!-- Şifre Değiştirme Modalı -->
<div class="modal fade" id="changePasswordModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="passwordChangeForm" onsubmit="return validatePasswordForm(event)">
                <div class="modal-header bg-light">
                    <h5 class="modal-title">
                        <i class="fas fa-key text-warning me-2"></i>
                        Şifre Değiştir
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="password-requirements mb-3 p-3 bg-light rounded">
                        <small class="text-muted">
                            <i class="fas fa-info-circle me-1"></i>
                            Şifre gereksinimleri:
                        </small>
                        <ul class="small text-muted mb-0 mt-1">
                            <li>En az 8 karakter uzunluğunda</li>
                            <li>En az 1 büyük harf</li>
                            <li>En az 1 küçük harf</li>
                            <li>En az 1 sayı</li>
                            <li>En az 1 özel karakter</li>
                        </ul>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Mevcut Şifre</label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="currentPassword" required>
                            <button class="btn btn-outline-secondary toggle-password" type="button" data-target="currentPassword">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Yeni Şifre</label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="newPassword" required>
                            <button class="btn btn-outline-secondary toggle-password" type="button" data-target="newPassword">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div class="password-strength mt-2 d-none">
                            <div class="progress" style="height: 5px;">
                                <div class="progress-bar" role="progressbar" style="width: 0%"></div>
                            </div>
                            <small class="text-muted">Şifre gücü: <span class="strength-text">Zayıf</span></small>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Yeni Şifre (Tekrar)</label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="confirmPassword" required>
                            <button class="btn btn-outline-secondary toggle-password" type="button" data-target="confirmPassword">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-2"></i>İptal
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-check me-2"></i>Şifreyi Değiştir
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

                        </div>
                    </div>
                </div>

                <!-- Kaydet Butonu -->
                <div class="text-end mb-4">
                    <button type="submit" name="save_settings" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>Ayarları Kaydet
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
     <script>
        // Renk seçici için önizleme ve animasyon
        document.querySelector('input[type="color"]').addEventListener('input', function(e) {
            const preview = document.querySelector('.color-preview');
            preview.style.backgroundColor = e.target.value;
            preview.style.transform = 'scale(1.1)';
            setTimeout(() => preview.style.transform = 'scale(1)', 200);
        });

        // Form değişikliklerini izleme
        const form = document.querySelector('form');
        const originalFormState = new FormData(form);
        const saveButton = document.querySelector('button[name="save_settings"]');

        form.addEventListener('change', function() {
            const currentFormState = new FormData(form);
            let hasChanges = false;

            for (let pair of currentFormState.entries()) {
                if (originalFormState.get(pair[0]) !== pair[1]) {
                    hasChanges = true;
                    break;
                }
            }

            if (hasChanges) {
                saveButton.classList.add('pulse');
                saveButton.style.transform = 'scale(1.05)';
                setTimeout(() => saveButton.style.transform = 'scale(1)', 200);
            }
        });

        // Smooth scroll behavior
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                document.querySelector(this.getAttribute('href')).scrollIntoView({
                    behavior: 'smooth'
                });
            });
        });
    </script>
    
</body>
</html>