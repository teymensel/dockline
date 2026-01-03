<?php
require_once 'config.php';
$page = 'payments';
require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold text-dark">Aidat & Bağış Geçmişi</h3>
    <a href="../bagis.php" class="btn btn-success rounded-pill px-4 shadow-sm">
        <i class="fas fa-hand-holding-usd me-2"></i>Yeni Bağış Yap
    </a>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm bg-primary text-white h-100 position-relative overflow-hidden">
            <div class="card-body position-relative z-1">
                <h6 class="opacity-75">Toplam Bağış</h6>
                <h2 class="fw-bold mb-0">₺1,250.00</h2>
                <div class="mt-3 small opacity-75">
                    <i class="fas fa-check-circle me-1"></i> 5 işlem tamamlandı
                </div>
            </div>
            <i class="fas fa-coins position-absolute bottom-0 end-0 mb-n3 me-n3 opacity-25" style="font-size: 8rem;"></i>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card border-0 shadow-sm bg-white h-100 border-start border-4 border-success">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="text-muted mb-0">2025 Aidat Durumu</h6>
                    <span class="badge bg-success bg-opacity-10 text-success">Ödendi</span>
                </div>
                <h3 class="fw-bold text-dark mb-1">₺120.00</h3>
                <small class="text-muted">Ödeme Tarihi: 15.01.2025</small>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card border-0 shadow-sm bg-white h-100 border-start border-4 border-warning">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="text-muted mb-0">2026 Aidat Durumu</h6>
                    <span class="badge bg-warning bg-opacity-10 text-warning">Bekliyor</span>
                </div>
                <h3 class="fw-bold text-dark mb-1">₺150.00</h3>
                <small class="text-muted">Son Ödeme: 31.12.2025</small>
                <button class="btn btn-sm btn-outline-warning w-100 mt-3" data-bs-toggle="modal" data-bs-target="#paymentModal">Şimdi Öde</button>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white border-bottom-0 py-3">
        <div class="d-flex justify-content-between align-items-center">
            <h5 class="mb-0 fw-bold text-primary"><i class="fas fa-history me-2"></i>İşlem Geçmişi</h5>
            <div class="btn-group">
                <button class="btn btn-sm btn-outline-light text-dark active">Tümü</button>
                <button class="btn btn-sm btn-outline-light text-dark">Bağışlar</button>
                <button class="btn btn-sm btn-outline-light text-dark">Aidatlar</button>
            </div>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="bg-light">
                <tr>
                    <th class="border-0 ps-4">İşlem Kodu</th>
                    <th class="border-0">Tür</th>
                    <th class="border-0">Tarih</th>
                    <th class="border-0">Tutar</th>
                    <th class="border-0">Durum</th>
                    <th class="border-0 pe-4 text-end">Detay</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="ps-4 fw-bold text-primary">#TR-85492</td>
                    <td><span class="badge bg-info bg-opacity-10 text-info">Bağış</span></td>
                    <td class="text-muted">15.02.2025</td>
                    <td class="fw-bold">₺250.00</td>
                    <td><span class="badge bg-success rounded-pill">Başarılı</span></td>
                    <td class="pe-4 text-end"><button class="btn btn-sm btn-light text-muted"><i class="fas fa-file-alt"></i></button></td>
                </tr>
                <tr>
                    <td class="ps-4 fw-bold text-primary">#TR-81203</td>
                    <td><span class="badge bg-primary bg-opacity-10 text-primary">Aidat</span></td>
                    <td class="text-muted">15.01.2025</td>
                    <td class="fw-bold">₺120.00</td>
                    <td><span class="badge bg-success rounded-pill">Başarılı</span></td>
                    <td class="pe-4 text-end"><button class="btn btn-sm btn-light text-muted"><i class="fas fa-file-alt"></i></button></td>
                </tr>
                <tr>
                    <td class="ps-4 fw-bold text-primary">#TR-78564</td>
                    <td><span class="badge bg-info bg-opacity-10 text-info">Bağış</span></td>
                    <td class="text-muted">10.12.2024</td>
                    <td class="fw-bold">₺500.00</td>
                    <td><span class="badge bg-success rounded-pill">Başarılı</span></td>
                    <td class="pe-4 text-end"><button class="btn btn-sm btn-light text-muted"><i class="fas fa-file-alt"></i></button></td>
                </tr>
                <tr>
                    <td class="ps-4 fw-bold text-primary">#TR-75421</td>
                    <td><span class="badge bg-primary bg-opacity-10 text-primary">Aidat</span></td>
                    <td class="text-muted">12.01.2024</td>
                    <td class="fw-bold">₺100.00</td>
                    <td><span class="badge bg-success rounded-pill">Başarılı</span></td>
                    <td class="pe-4 text-end"><button class="btn btn-sm btn-light text-muted"><i class="fas fa-file-alt"></i></button></td>
                </tr>
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white border-top-0 py-3">
        <nav aria-label="Page navigation">
            <ul class="pagination justify-content-end mb-0">
                <li class="page-item disabled"><a class="page-link" href="#" tabindex="-1">Önceki</a></li>
                <li class="page-item active"><a class="page-link" href="#">1</a></li>
                <li class="page-item"><a class="page-link" href="#">2</a></li>
                <li class="page-item"><a class="page-link" href="#">3</a></li>
                <li class="page-item"><a class="page-link" href="#">Sonraki</a></li>
            </ul>
        </nav>
    </div>
</div>

<!-- PayTR Payment Modal -->
<div class="modal fade" id="paymentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-fullscreen-lg-down modal-xl">
        <div class="modal-content border-0 shadow-lg" style="min-height: 80vh;">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold text-primary"><i class="fas fa-credit-card me-2"></i>Güvenli Ödeme (PayTR)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button>
            </div>
            <div class="modal-body p-0">
                <div class="d-flex justify-content-center align-items-center bg-white" style="min-height: 500px;">
                    <div class="text-center">
                        <div class="spinner-border text-primary mb-3" role="status">
                            <span class="visually-hidden">Yükleniyor...</span>
                        </div>
                        <p class="text-muted">PayTR Ödeme Ekranı Yükleniyor...</p>
                        <!-- Gerçek entegrasyonda buraya iframe gelecektir -->
                        <iframe src="about:blank" style="width: 100%; height: 600px; border: none; display: none;" id="paytrIframe"></iframe>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const paymentModal = document.getElementById('paymentModal');
        const paytrIframe = document.getElementById('paytrIframe');
        const spinner = paymentModal.querySelector('.spinner-border');
        const loadingText = paymentModal.querySelector('p');

        paymentModal.addEventListener('shown.bs.modal', function () {
            // Spinner göster
            spinner.style.display = 'inline-block';
            loadingText.style.display = 'block';
            paytrIframe.style.display = 'none';
            
            // Token isteği
            fetch('paytr_token.php')
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'success') {
                        // Iframe src'sini güncelle
                        paytrIframe.src = 'https://www.paytr.com/odeme/guvenli/' + data.token;
                        
                        // Iframe yüklenince spinner'ı gizle
                        paytrIframe.onload = function() {
                            spinner.style.display = 'none';
                            loadingText.style.display = 'none';
                            paytrIframe.style.display = 'block';
                        };
                    } else {
                        loadingText.innerHTML = '<span class="text-danger">Hata: ' + data.message + '</span>';
                        spinner.style.display = 'none';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    loadingText.innerHTML = '<span class="text-danger">Bağlantı hatası oluştu.</span>';
                    spinner.style.display = 'none';
                });
        });
        
        paymentModal.addEventListener('hidden.bs.modal', function () {
            paytrIframe.style.display = 'none';
            paytrIframe.src = 'about:blank'; // src'yi sıfırla
            spinner.style.display = 'inline-block';
            loadingText.style.display = 'block';
            loadingText.innerHTML = 'PayTR Ödeme Ekranı Yükleniyor...'; // Mesajı sıfırla
        });
    });
</script>

<?php require_once 'includes/footer.php'; ?>