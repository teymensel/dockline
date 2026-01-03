<?php
require_once 'config.php';
$page = 'requests';
require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div class="row">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white border-bottom-0 py-3 d-flex justify-content-between align-items-center">
                <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-list me-2 text-primary"></i>Talep & Şikayetlerim</h5>
                <span class="badge bg-light text-dark border">Toplam: 2</span>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    <div class="list-group-item p-4 border-light">
                        <div class="d-flex w-100 justify-content-between align-items-center mb-2">
                            <h6 class="mb-0 fw-bold text-dark">Köy Konağı Rezervasyonu</h6>
                            <span class="badge bg-warning bg-opacity-10 text-warning px-3 py-2 rounded-pill">İşlemde</span>
                        </div>
                        <p class="mb-2 text-muted">15 Mart 2025 tarihi için köy konağının nişan merasimi için tahsis edilmesini talep ediyorum.</p>
                        <div class="d-flex justify-content-between align-items-center">
                            <small class="text-muted"><i class="far fa-clock me-1"></i> 10.02.2025</small>
                            <button class="btn btn-sm btn-light text-primary fw-bold">Detaylar</button>
                        </div>
                    </div>
                    
                    <div class="list-group-item p-4 border-light">
                        <div class="d-flex w-100 justify-content-between align-items-center mb-2">
                            <h6 class="mb-0 fw-bold text-dark">Yol Aydınlatması Arızası</h6>
                            <span class="badge bg-success bg-opacity-10 text-success px-3 py-2 rounded-pill">Çözüldü</span>
                        </div>
                        <p class="mb-2 text-muted">Cami yanındaki 3 numaralı sokak lambası yanmıyor, akşamları çok karanlık oluyor.</p>
                        <div class="d-flex justify-content-between align-items-center">
                            <small class="text-muted"><i class="far fa-clock me-1"></i> 01.01.2025</small>
                            <button class="btn btn-sm btn-light text-primary fw-bold">Detaylar</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm sticky-top" style="top: 100px;">
            <div class="card-header bg-white border-bottom-0 py-3">
                <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-plus-circle me-2 text-success"></i>Yeni Talep Oluştur</h5>
            </div>
            <div class="card-body p-4">
                <form>
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">Kategori</label>
                        <select class="form-select bg-light border-0">
                            <option selected disabled>Seçiniz</option>
                            <option>Şikayet</option>
                            <option>Öneri</option>
                            <option>Talep</option>
                            <option>Teşekkür</option>
                            <option>Diğer</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">Başlık</label>
                        <input type="text" class="form-control bg-light border-0" placeholder="Konuyu kısaca özetleyin">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">Mesajınız</label>
                        <textarea class="form-control bg-light border-0" rows="5" placeholder="Detaylı açıklama..."></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">Dosya Ekle (İsteğe Bağlı)</label>
                        <input type="file" class="form-control bg-light border-0">
                        <div class="form-text small">Maksimum 5MB (JPG, PNG, PDF)</div>
                    </div>
                    <div class="d-grid pt-2">
                        <button type="submit" class="btn btn-primary shadow-sm py-2 fw-bold">
                            <i class="fas fa-paper-plane me-2"></i>Talebi Gönder
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>