<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Üye Ol - Hacıkışla Köyü Derneği</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #034f84;
            --secondary: #92a8d1;
            --accent: #f7786b;
            --text: #333;
            --light: #f8f9fa;
            --dark: #343a40;
            --gradient: linear-gradient(135deg, var(--primary), var(--secondary));
        }

        body {
            background-color: var(--light);
            font-family: 'Segoe UI', sans-serif;
        }

        .form-container {
            max-width: 800px;
            margin: 2rem auto;
            padding: 2rem;
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }

        .page-title {
            color: var(--primary);
            text-align: center;
            margin-bottom: 2rem;
            position: relative;
            padding-bottom: 1rem;
        }

        .page-title:after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 100px;
            height: 3px;
            background: var(--accent);
        }

        .form-label {
            font-weight: 500;
            color: var(--dark);
            margin-bottom: 0.5rem;
        }

        .form-control {
            border: 2px solid #e9ecef;
            border-radius: 8px;
            padding: 0.8rem;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 0.2rem rgba(3, 79, 132, 0.1);
        }

        .btn-primary {
            background: var(--primary);
            border: none;
            padding: 0.8rem 2rem;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            background: #023e6a;
            transform: translateY(-2px);
        }

        .section-title {
            color: var(--primary);
            margin-bottom: 1.5rem;
            font-size: 1.2rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--secondary);
        }

        .requirements {
            background: var(--light);
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 2rem;
        }

        .requirements ul {
            margin-bottom: 0;
        }

        .requirements li {
            margin-bottom: 0.5rem;
        }

        .form-text {
            font-size: 0.9rem;
            color: #6c757d;
        }

        @media (max-width: 768px) {
            .form-container {
                margin: 1rem;
                padding: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="form-container">
            <h1 class="page-title">
                <i class="fas fa-user-plus"></i>
                Dernek Üyelik Başvurusu
            </h1>

            <div class="requirements mb-4">
                <h5 class="section-title">Üyelik Şartları</h5>
                <ul>
                    <li>18 yaşını doldurmuş olmak</li>
                    <li>Medeni haklara sahip olmak</li>
                    <li>Dernek amaçlarını ve tüzüğünü benimsemek</li>
                    <li>Yıllık üyelik aidatını ödemeyi taahhüt etmek</li>
                </ul>
            </div>

            <form id="membershipForm" onsubmit="return validateForm()">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Ad*</label>
                        <input type="text" class="form-control" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Soyad*</label>
                        <input type="text" class="form-control" required>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">T.C. Kimlik No*</label>
                        <input type="text" class="form-control" maxlength="11" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Doğum Tarihi*</label>
                        <input type="date" class="form-control" required>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">E-posta*</label>
                        <input type="email" class="form-control" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Telefon*</label>
                        <input type="tel" class="form-control" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Adres*</label>
                    <textarea class="form-control" rows="3" required></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">Meslek</label>
                    <input type="text" class="form-control">
                </div>

                <div class="mb-3">
                    <label class="form-label">Köy ile Bağlantınız</label>
                    <select class="form-control">
                        <option value="">Seçiniz</option>
                        <option value="dogumlu">Köy Doğumluyum</option>
                        <option value="ikamet">Köyde İkamet Ediyorum</option>
                        <option value="akraba">Akrabalık Bağım Var</option>
                        <option value="diger">Diğer</option>
                    </select>
                </div>

                <div class="mb-4">
                    <label class="form-label">Derneğe Katkı Sağlayabileceğiniz Alanlar</label>
                    <textarea class="form-control" rows="3" placeholder="Örneğin: Organizasyon, eğitim, sağlık, teknik destek vb."></textarea>
                </div>

                <div class="mb-4">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" required>
                        <label class="form-check-label">
                            Dernek tüzüğünü okudum ve kabul ediyorum.*
                        </label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" required>
                        <label class="form-check-label">
                            Kişisel verilerimin işlenmesine izin veriyorum.*
                        </label>
                    </div>
                </div>

                <div class="text-center">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-paper-plane me-2"></i>Başvuruyu Gönder
                    </button>
                </div>

                <div class="mt-3 text-center">
                    <small class="form-text">* işaretli alanların doldurulması zorunludur.</small>
                    <div class="mt-3 small text-muted">
                        <a href="privacy-policy.php" class="text-muted text-decoration-none me-2">Gizlilik Politikası</a> |
                        <a href="cookie-policy.php" class="text-muted text-decoration-none mx-2">Çerez Politikası</a> |
                        <a href="terms-of-policy.php" class="text-muted text-decoration-none ms-2">Kullanım Koşulları</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        function validateForm() {
            // Form validation logic here
            return true;
        }
    </script>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>