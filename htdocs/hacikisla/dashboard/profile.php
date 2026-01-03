<?php
require_once 'config.php';
$page = 'profile';
require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<h3 class="fw-bold text-dark mb-4">Profil Bilgilerim</h3>
<div class="row">
    <div class="col-lg-4 mb-4 mb-lg-0">
        <div class="card border-0 shadow-sm text-center p-4">
            <div class="position-relative d-inline-block mx-auto mb-3">
                <img src="<?php echo htmlspecialchars($user['avatar']); ?>" class="rounded-circle border border-3 border-light shadow-sm" width="120" height="120" style="object-fit:cover;">
                <button class="btn btn-sm btn-primary rounded-circle position-absolute bottom-0 end-0 shadow-sm" title="Fotoğrafı Değiştir"><i class="fas fa-camera"></i></button>
            </div>
            <h5 class="fw-bold mb-1"><?php echo htmlspecialchars($user['name']); ?></h5>
            <p class="text-muted mb-2"><?php echo htmlspecialchars($user['role']); ?></p>
            <p class="text-muted small mb-3"><i class="far fa-calendar-alt me-1"></i> Üyelik Tarihi: 15 Ocak 2024</p>
            
            <div class="d-flex justify-content-center gap-2 mb-4">
                <span class="badge bg-success bg-opacity-10 text-success px-3 py-2 rounded-pill">Aktif Üye</span>
                <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-2 rounded-pill">Aidat Ödendi</span>
            </div>
            
            <div class="d-grid gap-2">
                <button class="btn btn-outline-primary btn-sm"><i class="fas fa-key me-2"></i>Şifre Değiştir</button>
                <button class="btn btn-outline-danger btn-sm"><i class="fas fa-sign-out-alt me-2"></i>Çıkış Yap</button>
            </div>
        </div>
    </div>
    
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom-0 py-3">
                <h5 class="mb-0 fw-bold text-primary"><i class="fas fa-user-edit me-2"></i>Kişisel Bilgileri Düzenle</h5>
            </div>
            <div class="card-body p-4">
                <form>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-muted">Ad Soyad</label>
                            <input type="text" class="form-control bg-light border-0" value="<?php echo htmlspecialchars($user['name']); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-muted">E-posta Adresi</label>
                            <input type="email" class="form-control bg-light border-0" value="<?php echo htmlspecialchars($user['email']); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-muted">Telefon Numarası</label>
                            <input type="tel" class="form-control bg-light border-0" value="0555 123 4567">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-muted">Meslek</label>
                            <input type="text" class="form-control bg-light border-0" value="Mühendis">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-muted">Doğum Tarihi</label>
                            <input type="date" class="form-control bg-light border-0" value="1990-05-15">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-muted">Kan Grubu</label>
                            <select class="form-select bg-light border-0">
                                <option>A Rh+</option>
                                <option>A Rh-</option>
                                <option>B Rh+</option>
                                <option selected>0 Rh+</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold small text-muted">Adres</label>
                            <textarea class="form-control bg-light border-0" rows="3">İstanbul, Türkiye</textarea>
                        </div>
                        <div class="col-12 mt-4 text-end">
                            <button type="button" class="btn btn-light me-2">İptal</button>
                            <button type="submit" class="btn btn-primary px-4 shadow-sm"><i class="fas fa-save me-2"></i>Değişiklikleri Kaydet</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>