<?php
require_once 'config.php';
$page = 'notifications';
require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold text-dark">Duyurular & Bildirimler</h3>
    <button class="btn btn-outline-secondary btn-sm">
        <i class="fas fa-check-double me-2"></i>Tümünü Okundu İşaretle
    </button>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-0">
        <div class="list-group list-group-flush">
            <!-- Duyuru 1 -->
            <div class="list-group-item p-4 border-light notification-item unread position-relative">
                <span class="position-absolute top-0 start-0 mt-4 ms-2 translate-middle p-1 bg-danger border border-light rounded-circle">
                    <span class="visually-hidden">Yeni bildirim</span>
                </span>
                <div class="d-flex w-100 justify-content-between mb-2 align-items-center">
                    <h5 class="mb-0 text-primary fw-bold">
                        <i class="fas fa-bullhorn me-2 bg-primary bg-opacity-10 p-2 rounded-circle"></i>Genel Kurul Toplantısı
                    </h5>
                    <small class="text-muted fw-bold">3 gün önce</small>
                </div>
                <div class="ps-5">
                    <p class="mb-2 text-dark">Değerli üyelerimiz, yıllık olağan genel kurul toplantımız 15 Mart 2025 tarihinde köy konağında yapılacaktır. Toplantı gündemi aşağıdadır:</p>
                    <ul class="mb-3 text-muted small bg-light p-3 rounded-3 list-unstyled">
                        <li class="mb-1"><i class="fas fa-angle-right me-2 text-primary"></i> Açılış ve Yoklama</li>
                        <li class="mb-1"><i class="fas fa-angle-right me-2 text-primary"></i> Faaliyet Raporunun Okunması</li>
                        <li class="mb-1"><i class="fas fa-angle-right me-2 text-primary"></i> Denetim Kurulu Raporunun Okunması</li>
                        <li><i class="fas fa-angle-right me-2 text-primary"></i> Yeni Yönetim Kurulu Seçimi</li>
                    </ul>
                    <div class="d-flex gap-2">
                        <button class="btn btn-sm btn-primary px-3 rounded-pill">Katılacağım</button>
                        <button class="btn btn-sm btn-light px-3 rounded-pill text-muted">Okundu</button>
                    </div>
                </div>
            </div>
            
            <!-- Duyuru 2 -->
            <div class="list-group-item p-4 border-light notification-item">
                <div class="d-flex w-100 justify-content-between mb-2 align-items-center">
                    <h5 class="mb-0 text-warning fw-bold">
                        <i class="fas fa-exclamation-triangle me-2 bg-warning bg-opacity-10 p-2 rounded-circle"></i>Aidat Hatırlatması
                    </h5>
                    <small class="text-muted">1 hafta önce</small>
                </div>
                <div class="ps-5">
                    <p class="mb-2 text-muted">2025 yılı üyelik aidat ödemeleri başlamıştır. Web sitemiz üzerinden veya dernek merkezimizden ödemelerinizi 31 Mart tarihine kadar gerçekleştirebilirsiniz.</p>
                    <a href="?page=payments" class="btn btn-sm btn-link text-decoration-none ps-0 fw-bold">Ödeme Yap <i class="fas fa-arrow-right ms-1"></i></a>
                </div>
            </div>
            
            <!-- Duyuru 3 -->
            <div class="list-group-item p-4 border-light notification-item">
                <div class="d-flex w-100 justify-content-between mb-2 align-items-center">
                    <h5 class="mb-0 text-success fw-bold">
                        <i class="fas fa-calendar-check me-2 bg-success bg-opacity-10 p-2 rounded-circle"></i>Köy İftarı Daveti
                    </h5>
                    <small class="text-muted">2 hafta önce</small>
                </div>
                <div class="ps-5">
                    <p class="mb-1 text-muted">Ramazan ayının ilk günü (1 Mart 2025) düzenlenecek olan geleneksel köy iftarımıza tüm halkımız ve üyelerimiz davetlidir.</p>
                </div>
            </div>
        </div>
    </div>
    <div class="card-footer bg-white border-top-0 py-4">
        <nav aria-label="Page navigation">
            <ul class="pagination justify-content-center mb-0 pagination-sm">
                <li class="page-item disabled"><a class="page-link rounded-pill border-0 bg-light mx-1" href="#">Önceki</a></li>
                <li class="page-item active"><a class="page-link rounded-pill border-0 mx-1 shadow-sm" href="#">1</a></li>
                <li class="page-item"><a class="page-link rounded-pill border-0 bg-light mx-1" href="#">2</a></li>
                <li class="page-item"><a class="page-link rounded-pill border-0 bg-light mx-1" href="#">Sonraki</a></li>
            </ul>
        </nav>
    </div>
</div>

<style>
    .notification-item {
        transition: background-color 0.2s;
    }
    .notification-item:hover {
        background-color: #f8f9fa;
    }
    .notification-item.unread {
        background-color: rgba(var(--primary-rgb), 0.02);
    }
    .page-link {
        color: var(--dark);
    }
    .page-item.active .page-link {
        background-color: var(--primary);
        color: white;
    }
</style>

<?php require_once 'includes/footer.php'; ?>