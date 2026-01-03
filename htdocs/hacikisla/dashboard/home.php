<?php
require_once 'config.php';
$page = 'home';
require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold text-dark">Genel Bakış</h3>
    <a href="payments.php" class="btn btn-primary btn-sm rounded-pill px-3">
        <i class="fas fa-plus me-2"></i>Yeni Bağış Yap
    </a>
</div>

<div class="row g-4 mb-4">
    <div class="col-12 col-md-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2">Toplam Bağışım</h6>
                        <h3 class="fw-bold mb-0 text-primary">₺1,250</h3>
                    </div>
                    <div class="bg-primary bg-opacity-10 p-3 rounded-3 text-primary">
                        <i class="fas fa-hand-holding-usd fa-lg"></i>
                    </div>
                </div>
                <div class="mt-3 pt-2 border-top border-light">
                    <small class="text-muted">Son bağış: 15.02.2025</small>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-12 col-md-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2">Aidat Durumu</h6>
                        <h3 class="fw-bold mb-0 text-success">Ödendi</h3>
                    </div>
                    <div class="bg-success bg-opacity-10 p-3 rounded-3 text-success">
                        <i class="fas fa-check-circle fa-lg"></i>
                    </div>
                </div>
                <div class="mt-3 pt-2 border-top border-light">
                    <small class="text-muted">2025 Yılı Aidatı</small>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-12 col-md-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2">Bekleyen Talep</h6>
                        <h3 class="fw-bold mb-0 text-warning">1</h3>
                    </div>
                    <div class="bg-warning bg-opacity-10 p-3 rounded-3 text-warning">
                        <i class="fas fa-clock fa-lg"></i>
                    </div>
                </div>
                <div class="mt-3 pt-2 border-top border-light">
                    <small class="text-muted"><a href="requests.php" class="text-decoration-none text-muted">Tümünü gör</a></small>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-12 col-md-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2">Duyurular</h6>
                        <h3 class="fw-bold mb-0 text-danger">3</h3>
                    </div>
                    <div class="bg-danger bg-opacity-10 p-3 rounded-3 text-danger">
                        <i class="fas fa-bullhorn fa-lg"></i>
                    </div>
                </div>
                <div class="mt-3 pt-2 border-top border-light">
                    <small class="text-muted">Okunmamış 1 duyuru</small>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Sol Taraf: Son Duyurular -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom-0 py-3">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-bullhorn me-2 text-primary"></i>Son Duyurular</h5>
                    <a href="notifications.php" class="btn btn-link btn-sm text-decoration-none">Tümünü Gör</a>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    <a href="#" class="list-group-item list-group-item-action p-3 border-light">
                        <div class="d-flex w-100 justify-content-between">
                            <h6 class="mb-1 fw-bold text-primary">Genel Kurul Toplantısı</h6>
                            <small class="text-muted">3 gün önce</small>
                        </div>
                        <p class="mb-1 text-muted small">Yıllık olağan genel kurul toplantımız 15 Mart 2025 tarihinde yapılacaktır.</p>
                        <small class="text-primary"><i class="fas fa-eye me-1"></i>Detaylar</small>
                    </a>
                    <a href="#" class="list-group-item list-group-item-action p-3 border-light">
                        <div class="d-flex w-100 justify-content-between">
                            <h6 class="mb-1 fw-bold text-warning">Aidat Hatırlatması</h6>
                            <small class="text-muted">1 hafta önce</small>
                        </div>
                        <p class="mb-1 text-muted small">2025 yılı aidat ödemeleri başlamıştır. Lütfen ödemelerinizi geciktirmeyiniz.</p>
                    </a>
                    <a href="#" class="list-group-item list-group-item-action p-3 border-light">
                        <div class="d-flex w-100 justify-content-between">
                            <h6 class="mb-1 fw-bold text-success">Köy İftarı Daveti</h6>
                            <small class="text-muted">2 hafta önce</small>
                        </div>
                        <p class="mb-1 text-muted small">Ramazan ayının ilk günü düzenlenecek köy iftarımıza tüm halkımız davetlidir.</p>
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Sağ Taraf: Hızlı İşlemler ve Profil Özeti -->
    <div class="col-lg-4">
        <!-- H��zlı İşlemler -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white border-bottom-0 py-3">
                <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-bolt me-2 text-warning"></i>Hızlı İşlemler</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <button class="btn btn-light text-start py-2 px-3 border-0 shadow-sm mb-2">
                        <i class="fas fa-money-bill-wave text-success me-2"></i> Aidat Öde
                    </button>
                    <button class="btn btn-light text-start py-2 px-3 border-0 shadow-sm mb-2">
                        <i class="fas fa-comment-medical text-primary me-2"></i> Talep Oluştur
                    </button>
                    <button class="btn btn-light text-start py-2 px-3 border-0 shadow-sm">
                        <i class="fas fa-user-edit text-info me-2"></i> Bilgilerimi Güncelle
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Son Aktiviteler -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom-0 py-3">
                <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-history me-2 text-secondary"></i>Geçmiş İşlemler</h5>
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                    <li class="list-group-item border-light px-3 py-2">
                        <div class="d-flex align-items-center">
                            <div class="bg-success bg-opacity-10 p-2 rounded-circle me-3 text-success">
                                <i class="fas fa-check small"></i>
                            </div>
                            <div>
                                <h6 class="mb-0 small fw-bold">Bağış Yapıldı</h6>
                                <small class="text-muted" style="font-size: 0.75rem;">15.02.2025 - 250 TL</small>
                            </div>
                        </div>
                    </li>
                    <li class="list-group-item border-light px-3 py-2">
                        <div class="d-flex align-items-center">
                            <div class="bg-primary bg-opacity-10 p-2 rounded-circle me-3 text-primary">
                                <i class="fas fa-user small"></i>
                            </div>
                            <div>
                                <h6 class="mb-0 small fw-bold">Profil Güncellendi</h6>
                                <small class="text-muted" style="font-size: 0.75rem;">10.01.2025</small>
                            </div>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>