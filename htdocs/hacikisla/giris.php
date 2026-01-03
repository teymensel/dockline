<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giriş Yap - Hacıkışla Köyü Derneği</title>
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
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-container {
            max-width: 450px;
            width: 100%;
            margin: 2rem auto;
            padding: 2.5rem;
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
            width: 100%;
        }
        .btn-primary:hover {
            background: #023e6a;
            transform: translateY(-2px);
        }
        .btn-outline-secondary {
            border: 2px solid var(--secondary);
            color: var(--primary);
            padding: 0.8rem 2rem;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
            background-color: transparent;
            width: 100%;
        }
        .btn-outline-secondary:hover {
            background-color: var(--secondary);
            color: white;
            transform: translateY(-2px);
        }
        .form-text {
            font-size: 0.9rem;
            color: #6c757d;
        }
        .login-footer {
            text-align: center;
            margin-top: 2rem;
            color: var(--text);
        }
        .login-footer a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
        }
        .login-footer a:hover {
            text-decoration: underline;
        }
        .social-login {
            margin: 1.5rem 0;
            position: relative;
            text-align: center;
        }
        .social-login:before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background-color: #e9ecef;
            z-index: 1;
        }
        .social-login span {
            display: inline-block;
            padding: 0 1rem;
            background-color: white;
            position: relative;
            z-index: 2;
            color: #6c757d;
        }
        .social-buttons {
            display: flex;
            justify-content: center;
            gap: 1rem;
            margin-top: 1rem;
        }
        .social-button {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
            transition: all 0.3s ease;
        }
        .social-button:hover {
            transform: translateY(-3px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .facebook {
            background-color: #3b5998;
        }
        .google {
            background-color: #db4437;
        }
        .remember-me {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        .form-check-label {
            color: var(--text);
            font-size: 0.9rem;
        }
        .forgot-password {
            font-size: 0.9rem;
            color: var(--primary);
            text-decoration: none;
        }
        .forgot-password:hover {
            text-decoration: underline;
        }
        @media (max-width: 576px) {
            .login-container {
                margin: 1rem;
                padding: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="login-container">
            <h1 class="page-title">
                <i class="fas fa-sign-in-alt"></i>
                Üye Girişi
            </h1>
            <form id="loginForm" onsubmit="return validateLoginForm()">
                <div class="mb-3">
                    <label for="email" class="form-label">E-posta Adresi</label>
                    <input type="email" class="form-control" id="email" required>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Şifre</label>
                    <input type="password" class="form-control" id="password" required>
                </div>
                <div class="remember-me">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="rememberMe">
                        <label class="form-check-label" for="rememberMe">
                            Beni hatırla
                        </label>
                    </div>
                    <a href="sifremi-unuttum.php" class="forgot-password">Şifremi unuttum</a>
                </div>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-lock me-2"></i>Giriş Yap
                </button>
                
                <div class="social-login">
                    <span>veya şununla giriş yap</span>
                </div>
                
                <div class="social-buttons">
                    <a href="#" class="social-button facebook">
                        <i class="fab fa-facebook-f"></i>
                    </a>
                    <a href="#" class="social-button google">
                        <i class="fab fa-google"></i>
                    </a>
                </div>
                
                <div class="login-footer">
                    Henüz üye değil misiniz? <a href="uyeol.php">Hemen üye olun</a>
                    <div class="mt-3 text-center small text-muted">
                        <a href="privacy-policy.php" class="text-muted text-decoration-none me-2">Gizlilik Politikası</a> |
                        <a href="cookie-policy.php" class="text-muted text-decoration-none mx-2">Çerez Politikası</a> |
                        <a href="terms-of-policy.php" class="text-muted text-decoration-none ms-2">Kullanım Koşulları</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function validateLoginForm() {
            // Form validation logic here
            return true;
        }
    </script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>