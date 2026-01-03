<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Dockline - Advanced Dashboard</title>
    <meta name="description" content="Dockline Gelişmiş Dashboard" />
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #000000;
            color: #ffffff;
            overflow-x: hidden;
        }

        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #000000;
        }

        ::-webkit-scrollbar-thumb {
            background: #000000;
            border-radius: 4px;
            border: 1px solid #333;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #f97316;
            border: 1px solid #f97316;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
        }

        .glow-orange {
            box-shadow: 0 0 15px rgba(249, 115, 22, 0.3);
        }

        .pulse {
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% {
                box-shadow: 0 0 0 0 rgba(249, 115, 22, 0.4);
            }
            70% {
                box-shadow: 0 0 0 10px rgba(249, 115, 22, 0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(249, 115, 22, 0);
            }
        }

        .fade-in {
            animation: fadeIn 0.5s ease-in;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .code-block {
            background-color: #0f0f0f;
            border: 1px solid #333;
            border-radius: 6px;
            padding: 12px;
            font-family: 'Courier New', monospace;
            font-size: 0.85rem;
            overflow-x: auto;
        }
        
        .code-comment {
            color: #6a9955;
        }
        
        .code-function {
            color: #dcdcaa;
        }
        
        .code-variable {
            color: #9cdcfe;
        }
        
        .code-string {
            color: #ce9178;
        }
        
        .location-permission {
            background: linear-gradient(135deg, #f97316, #ea580c);
            border-radius: 8px;
            padding: 12px;
            margin-bottom: 16px;
            animation: pulse 2s infinite;
        }
        
        .location-source {
            font-size: 0.75rem;
            color: #a1a1aa;
            margin-top: 4px;
        }
    </style>
</head>

<body class="min-h-screen bg-black text-white selection:bg-orange-500/30 selection:text-orange-200 p-4 md:p-6 relative overflow-y-auto">

    <!-- Background Elements -->
    <div class="fixed top-0 left-0 w-full h-full overflow-hidden pointer-events-none z-0">
        <div class="absolute top-[-10%] left-[20%] w-[500px] h-[500px] bg-orange-600/10 rounded-full blur-[120px]"></div>
        <div class="absolute bottom-[-10%] right-[20%] w-[400px] h-[400px] bg-neutral-800/20 rounded-full blur-[100px]"></div>
    </div>

    <div class="relative z-10 w-full max-w-7xl mx-auto space-y-8 fade-in">

        <!-- Header -->
        <header class="text-center space-y-6">
            <h1 class="text-5xl md:text-7xl font-bold tracking-tight">
                Dock<span class="text-orange-500">line</span>
            </h1>
            <p class="text-xl text-neutral-400 font-light max-w-lg mx-auto">
                Gelişmiş Web Geliştirme Ortamı
            </p>
        </header>

        <!-- System Status Cards -->
        <div class="stats-grid">
            <div class="flex items-center space-x-4 p-4 rounded-xl border border-neutral-800 bg-neutral-900/50 hover:border-orange-500/30 transition-all duration-300">
                <div class="p-2 bg-neutral-950 rounded-lg border border-neutral-800 text-orange-500">
                    <i data-lucide="server" class="w-5 h-5"></i>
                </div>
                <div class="flex flex-col">
                    <span class="text-neutral-500 text-xs font-medium uppercase tracking-wider">Apache</span>
                    <span class="text-neutral-200 font-mono text-sm">Apache/2.4.58 (Unix)</span>
                </div>
            </div>

            <div class="flex items-center space-x-4 p-4 rounded-xl border border-neutral-800 bg-neutral-900/50 hover:border-orange-500/30 transition-all duration-300">
                <div class="p-2 bg-neutral-950 rounded-lg border border-neutral-800 text-orange-500">
                    <i data-lucide="cpu" class="w-5 h-5"></i>
                </div>
                <div class="flex flex-col">
                    <span class="text-neutral-500 text-xs font-medium uppercase tracking-wider">PHP Versiyonu</span>
                    <span class="text-neutral-200 font-mono text-sm">8.3.2</span>
                </div>
            </div>

            <div class="flex items-center space-x-4 p-4 rounded-xl border border-neutral-800 bg-neutral-900/50 hover:border-orange-500/30 transition-all duration-300">
                <div class="p-2 bg-neutral-950 rounded-lg border border-neutral-800 text-orange-500">
                    <i data-lucide="clock" class="w-5 h-5"></i>
                </div>
                <div class="flex flex-col">
                    <span class="text-neutral-500 text-xs font-medium uppercase tracking-wider">Sunucu Zamanı</span>
                    <span class="text-neutral-200 font-mono text-sm" id="time-display">--:--:--</span>
                </div>
            </div>

            <div class="flex items-center space-x-4 p-4 rounded-xl border border-neutral-800 bg-neutral-900/50 hover:border-orange-500/30 transition-all duration-300">
                <div class="p-2 bg-neutral-950 rounded-lg border border-neutral-800 text-orange-500">
                    <i data-lucide="hard-drive" class="w-5 h-5"></i>
                </div>
                <div class="flex flex-col">
                    <span class="text-neutral-500 text-xs font-medium uppercase tracking-wider">Document Root</span>
                    <span class="text-neutral-200 font-mono text-sm">/var/www/html</span>
                </div>
            </div>
        </div>

        <!-- Detailed Information Section -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Server Information -->
            <div class="bg-neutral-900/50 rounded-xl border border-neutral-800 p-6">
                <h2 class="text-xl font-bold text-white mb-4 flex items-center">
                    <i data-lucide="server" class="w-5 h-5 mr-2 text-orange-500"></i>
                    Sunucu Bilgileri
                </h2>
                <div class="space-y-4">
                    <div class="flex justify-between items-center py-2 border-b border-neutral-800">
                        <span class="text-neutral-400">IP Adresi</span>
                        <span class="text-white font-mono" id="ip-address">Yükleniyor...</span>
                    </div>
                    <div class="flex justify-between items-center py-2 border-b border-neutral-800">
                        <span class="text-neutral-400">Konum (IP'den)</span>
                        <div class="text-right">
                            <span class="text-white" id="ip-location">Yükleniyor...</span>
                            <div class="location-source">IP adresinden çözülen konum</div>
                        </div>
                    </div>
                    <div class="flex justify-between items-center py-2 border-b border-neutral-800">
                        <span class="text-neutral-400">Tespit Edilen Konum</span>
                        <div class="text-right">
                            <span class="text-white" id="detected-location">Konum izni bekleniyor...</span>
                            <div class="location-source">GPS ile tespit edilen konum</div>
                        </div>
                    </div>
                    <div class="flex justify-between items-center py-2 border-b border-neutral-800">
                        <span class="text-neutral-400">Koordinatlar</span>
                        <span class="text-white font-mono text-sm" id="coordinates">Yükleniyor...</span>
                    </div>
                    <div class="flex justify-between items-center py-2 border-b border-neutral-800">
                        <span class="text-neutral-400">İşletim Sistemi</span>
                        <span class="text-white" id="os-info">Tespit ediliyor...</span>
                    </div>
                    <div class="flex justify-between items-center py-2">
                        <span class="text-neutral-400">Sunucu Yazılımı</span>
                        <span class="text-white" id="server-software">Apache/2.4.58 (Unix)</span>
                    </div>
                </div>
                
                <!-- Konum İzni Butonu -->
                <div id="location-permission-section" class="location-permission mt-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h4 class="text-white font-semibold">Konum Erişimi</h4>
                            <p class="text-white/80 text-sm">Tam konum bilgisi için izin verin</p>
                        </div>
                        <button id="location-permission-btn" class="bg-white text-orange-600 px-4 py-2 rounded-lg font-medium hover:bg-orange-50 transition-colors">
                            İzin Ver
                        </button>
                    </div>
                </div>
            </div>

            <!-- Date & Time Information -->
            <div class="bg-neutral-900/50 rounded-xl border border-neutral-800 p-6">
                <h2 class="text-xl font-bold text-white mb-4 flex items-center">
                    <i data-lucide="calendar" class="w-5 h-5 mr-2 text-orange-500"></i>
                    Tarih & Zaman
                </h2>
                <div class="space-y-4">
                    <div class="flex justify-between items-center py-2 border-b border-neutral-800">
                        <span class="text-neutral-400">Tarih</span>
                        <span class="text-white" id="date-display">Yükleniyor...</span>
                    </div>
                    <div class="flex justify-between items-center py-2 border-b border-neutral-800">
                        <span class="text-neutral-400">Gün</span>
                        <span class="text-white" id="day-display">Yükleniyor...</span>
                    </div>
                    <div class="flex justify-between items-center py-2 border-b border-neutral-800">
                        <span class="text-neutral-400">Saat</span>
                        <span class="text-white font-mono" id="time-with-milliseconds">--:--:--.---</span>
                    </div>
                    <div class="flex justify-between items-center py-2 border-b border-neutral-800">
                        <span class="text-neutral-400">Saat Dilimi</span>
                        <span class="text-white" id="timezone">Yükleniyor...</span>
                    </div>
                    <div class="flex justify-between items-center py-2">
                        <span class="text-neutral-400">Zaman Damgası</span>
                        <span class="text-white font-mono text-sm" id="timestamp">Yükleniyor...</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Access Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <a href="/phpmyadmin"
                class="group relative flex flex-col p-6 rounded-2xl bg-neutral-900 border border-neutral-800 hover:border-orange-500 transition-all duration-300 hover:glow-orange">
                <div class="absolute top-4 right-4 text-neutral-700 group-hover:text-orange-500 transition-colors">
                    <i data-lucide="arrow-up-right" class="w-5 h-5"></i>
                </div>
                <div class="mb-4 text-white group-hover:text-orange-400 transition-colors">
                    <i data-lucide="database" class="w-8 h-8"></i>
                </div>
                <h3 class="text-xl font-bold text-white mb-1">phpMyAdmin</h3>
                <p class="text-sm text-neutral-400 group-hover:text-neutral-300 transition-colors">
                    Veritabanı Yönetimi
                </p>
            </a>

            <a href="/dockline"
                class="group relative flex flex-col p-6 rounded-2xl bg-neutral-900 border border-neutral-800 hover:border-orange-500 transition-all duration-300 hover:glow-orange">
                <div class="absolute top-4 right-4 text-neutral-700 group-hover:text-orange-500 transition-colors">
                    <i data-lucide="arrow-up-right" class="w-5 h-5"></i>
                </div>
                <div class="mb-4 text-white group-hover:text-orange-400 transition-colors">
                    <i data-lucide="folder-open" class="w-8 h-8"></i>
                </div>
                <h3 class="text-xl font-bold text-white mb-1">Projeler</h3>
                <p class="text-sm text-neutral-400 group-hover:text-neutral-300 transition-colors">
                    Dosya Dizini
                </p>
            </a>

            <a href="phpinfo.php"
                class="group relative flex flex-col p-6 rounded-2xl bg-neutral-900 border border-neutral-800 hover:border-orange-500 transition-all duration-300 hover:glow-orange">
                <div class="absolute top-4 right-4 text-neutral-700 group-hover:text-orange-500 transition-colors">
                    <i data-lucide="arrow-up-right" class="w-5 h-5"></i>
                </div>
                <div class="mb-4 text-white group-hover:text-orange-400 transition-colors">
                    <i data-lucide="info" class="w-8 h-8"></i>
                </div>
                <h3 class="text-xl font-bold text-white mb-1">PHP Bilgisi</h3>
                <p class="text-sm text-neutral-400 group-hover:text-neutral-300 transition-colors">
                    Yapılandırma Detayları
                </p>
            </a>
        </div>

        <!-- PHP Code Examples -->
        <div class="bg-neutral-900/50 rounded-xl border border-neutral-800 p-6">
            <h2 class="text-xl font-bold text-white mb-4 flex items-center">
                <i data-lucide="code" class="w-5 h-5 mr-2 text-orange-500"></i>
                PHP ile Bilgi Alma
            </h2>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div>
                    <h3 class="text-lg font-semibold text-white mb-2">IP Adresi Alma</h3>
                    <div class="code-block">
                        <span class="code-comment">// Kullanıcının IP adresini alma</span><br>
                        <span class="code-function">function</span> <span class="code-variable">getUserIP</span>() {<br>
                        &nbsp;&nbsp;<span class="code-variable">$ip</span> = '';<br>
                        &nbsp;&nbsp;<span class="code-keyword">if</span> (!empty(<span class="code-variable">$_SERVER</span>['HTTP_CLIENT_IP'])) {<br>
                        &nbsp;&nbsp;&nbsp;&nbsp;<span class="code-variable">$ip</span> = <span class="code-variable">$_SERVER</span>['HTTP_CLIENT_IP'];<br>
                        &nbsp;&nbsp;} <span class="code-keyword">elseif</span> (!empty(<span class="code-variable">$_SERVER</span>['HTTP_X_FORWARDED_FOR'])) {<br>
                        &nbsp;&nbsp;&nbsp;&nbsp;<span class="code-variable">$ip</span> = <span class="code-variable">$_SERVER</span>['HTTP_X_FORWARDED_FOR'];<br>
                        &nbsp;&nbsp;} <span class="code-keyword">else</span> {<br>
                        &nbsp;&nbsp;&nbsp;&nbsp;<span class="code-variable">$ip</span> = <span class="code-variable">$_SERVER</span>['REMOTE_ADDR'];<br>
                        &nbsp;&nbsp;}<br>
                        &nbsp;&nbsp;<span class="code-keyword">return</span> <span class="code-variable">$ip</span>;<br>
                        }<br><br>
                        <span class="code-comment">// IP adresini ekrana yazdırma</span><br>
                        <span class="code-keyword">echo</span> <span class="code-string">"IP Adresiniz: "</span> . <span class="code-variable">getUserIP</span>();
                    </div>
                </div>
                <div>
                    <h3 class="text-lg font-semibold text-white mb-2">Konum Bilgisi Alma</h3>
                    <div class="code-block">
                        <span class="code-comment">// IP adresinden konum bilgisi alma (ipapi servisi kullanarak)</span><br>
                        <span class="code-function">function</span> <span class="code-variable">getLocationFromIP</span>(<span class="code-variable">$ip</span>) {<br>
                        &nbsp;&nbsp;<span class="code-variable">$url</span> = <span class="code-string">"https://ipapi.co/{$ip}/json/"</span>;<br>
                        &nbsp;&nbsp;<span class="code-variable">$response</span> = <span class="code-function">file_get_contents</span>(<span class="code-variable">$url</span>);<br>
                        &nbsp;&nbsp;<span class="code-variable">$data</span> = <span class="code-function">json_decode</span>(<span class="code-variable">$response</span>, true);<br>
                        &nbsp;&nbsp;<span class="code-keyword">return</span> <span class="code-variable">$data</span>;<br>
                        }<br><br>
                        <span class="code-comment">// Konum bilgisini kullanma</span><br>
                        <span class="code-variable">$ip</span> = <span class="code-variable">getUserIP</span>();<br>
                        <span class="code-variable">$location</span> = <span class="code-variable">getLocationFromIP</span>(<span class="code-variable">$ip</span>);<br>
                        <span class="code-keyword">echo</span> <span class="code-string">"Şehir: "</span> . <span class="code-variable">$location</span>['city'] . <span class="code-string">"&lt;br&gt;"</span>;<br>
                        <span class="code-keyword">echo</span> <span class="code-string">"Ülke: "</span> . <span class="code-variable">$location</span>['country_name'] . <span class="code-string">"&lt;br&gt;"</span>;<br>
                        <span class="code-keyword">echo</span> <span class="code-string">"Koordinatlar: "</span> . <span class="code-variable">$location</span>['latitude'] . <span class="code-string">", "</span> . <span class="code-variable">$location</span>['longitude'];
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <footer class="pt-8 border-t border-neutral-900">
            <div class="bg-neutral-900/50 rounded-lg p-6 border border-neutral-800 flex items-start space-x-4">
                <div class="p-2 bg-orange-500/10 rounded-md text-orange-500 mt-1">
                    <i data-lucide="terminal" class="w-5 h-5"></i>
                </div>
                <div>
                    <h4 class="text-white font-semibold mb-1">Hızlı Başlangıç</h4>
                    <p class="text-neutral-400 text-sm leading-relaxed">
                        Web dosyalarınızı <code
                            class="bg-neutral-950 border border-neutral-800 px-1.5 py-0.5 rounded text-orange-300 font-mono text-xs">htdocs/</code>
                        klasörüne yerleştirin.
                        Projelerinize erişmek için tarayıcınızda <code
                            class="bg-neutral-950 border border-neutral-800 px-1.5 py-0.5 rounded text-orange-300 font-mono text-xs">http://localhost</code>
                        adresini kullanabilirsiniz.
                    </p>
                </div>
            </div>

            <div class="mt-8 text-center text-neutral-600 text-xs">
                &copy; <span id="copyright-year"></span> Dockline Development Environment. Localhost Only.
            </div>
        </footer>

    </div>

    <script>
        // Initialize Lucide icons
        lucide.createIcons();

        // Update clock function with milliseconds
        function updateClock() {
            const now = new Date();
            
            // Time with milliseconds
            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');
            const seconds = String(now.getSeconds()).padStart(2, '0');
            const milliseconds = String(now.getMilliseconds()).padStart(3, '0');
            
            const timeString = `${hours}:${minutes}:${seconds}`;
            const timeWithMs = `${hours}:${minutes}:${seconds}.${milliseconds}`;
            
            document.getElementById('time-display').textContent = timeString;
            document.getElementById('time-with-milliseconds').textContent = timeWithMs;
            
            // Date
            const dateString = now.toLocaleDateString('tr-TR');
            document.getElementById('date-display').textContent = dateString;
            
            // Day
            const days = ['Pazar', 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi'];
            const dayString = days[now.getDay()];
            document.getElementById('day-display').textContent = dayString;
            
            // Timestamp
            document.getElementById('timestamp').textContent = now.getTime();
            
            // Copyright year
            document.getElementById('copyright-year').textContent = now.getFullYear();
        }

        // Update clock every 50ms for smooth milliseconds display
        setInterval(updateClock, 50);
        updateClock();

        // Detect operating system
        function detectOS() {
            const userAgent = navigator.userAgent;
            let os = "Bilinmeyen";
            
            if (userAgent.indexOf("Win") !== -1) os = "Windows";
            if (userAgent.indexOf("Mac") !== -1) os = "macOS";
            if (userAgent.indexOf("Linux") !== -1) os = "Linux";
            if (userAgent.indexOf("Android") !== -1) os = "Android";
            if (userAgent.indexOf("like Mac") !== -1) os = "iOS";
            
            document.getElementById('os-info').textContent = os;
        }

        // Fetch IP and location information
        async function fetchIPInfo() {
            try {
                // Using a free IP geolocation API
                const response = await fetch('https://ipapi.co/json/');
                const data = await response.json();
                
                document.getElementById('ip-address').textContent = data.ip;
                
                if (data.city && data.country_name) {
                    document.getElementById('ip-location').textContent = `${data.city}, ${data.country_name}`;
                } else {
                    document.getElementById('ip-location').textContent = 'Bilinmiyor';
                }
                
                document.getElementById('timezone').textContent = data.timezone || 'UTC';
            } catch (error) {
                console.error('IP bilgisi alınamadı:', error);
                document.getElementById('ip-address').textContent = '127.0.0.1';
                document.getElementById('ip-location').textContent = 'Yerel Sunucu';
                document.getElementById('timezone').textContent = 'UTC';
            }
        }

        // Get precise location using Geolocation API
        function getPreciseLocation() {
            if (!"geolocation" in navigator) {
                document.getElementById('detected-location').textContent = 'Konum servisi desteklenmiyor';
                document.getElementById('location-permission-section').style.display = 'none';
                return;
            }

            // Show permission button
            document.getElementById('location-permission-btn').addEventListener('click', function() {
                navigator.geolocation.getCurrentPosition(
                    function(position) {
                        const lat = position.coords.latitude;
                        const lng = position.coords.longitude;
                        
                        // Update coordinates
                        document.getElementById('coordinates').textContent = `${lat.toFixed(6)}, ${lng.toFixed(6)}`;
                        
                        // Try to get address from coordinates
                        fetch(`https://api.bigdatacloud.net/data/reverse-geocode-client?latitude=${lat}&longitude=${lng}&localityLanguage=tr`)
                            .then(response => response.json())
                            .then(data => {
                                let locationText = '';
                                if (data.city) {
                                    locationText = data.city;
                                    if (data.countryName) {
                                        locationText += `, ${data.countryName}`;
                                    }
                                } else if (data.locality) {
                                    locationText = data.locality;
                                    if (data.countryName) {
                                        locationText += `, ${data.countryName}`;
                                    }
                                } else {
                                    locationText = `${lat.toFixed(4)}, ${lng.toFixed(4)}`;
                                }
                                
                                document.getElementById('detected-location').textContent = locationText;
                                
                                // Hide permission section after successful location detection
                                document.getElementById('location-permission-section').style.display = 'none';
                            })
                            .catch(error => {
                                console.error('Konum detayları alınamadı:', error);
                                document.getElementById('detected-location').textContent = `${lat.toFixed(4)}, ${lng.toFixed(4)}`;
                                document.getElementById('location-permission-section').style.display = 'none';
                            });
                    },
                    function(error) {
                        console.error('Konum izni reddedildi veya alınamadı:', error);
                        let errorMessage = 'Konum alınamadı';
                        
                        switch(error.code) {
                            case error.PERMISSION_DENIED:
                                errorMessage = 'Konum izni reddedildi';
                                break;
                            case error.POSITION_UNAVAILABLE:
                                errorMessage = 'Konum bilgisi mevcut değil';
                                break;
                            case error.TIMEOUT:
                                errorMessage = 'Konum alma zaman aşımına uğradı';
                                break;
                        }
                        
                        document.getElementById('detected-location').textContent = errorMessage;
                        document.getElementById('location-permission-section').innerHTML = `
                            <div class="flex items-center">
                                <i data-lucide="map-pin" class="w-5 h-5 mr-2 text-white"></i>
                                <span class="text-white">${errorMessage}</span>
                            </div>
                        `;
                        lucide.createIcons();
                    },
                    {
                        enableHighAccuracy: true,
                        timeout: 10000,
                        maximumAge: 0
                    }
                );
            });
        }

        // Initialize all data
        fetchIPInfo();
        detectOS();
        getPreciseLocation();

        // Add fade-in animation to elements as they come into view
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('fade-in');
                }
            });
        }, observerOptions);

        // Observe all cards and sections
        document.querySelectorAll('.stats-grid > div, .grid > div, .bg-neutral-900\\/50').forEach(el => {
            observer.observe(el);
        });
    </script>
</body>
</html>