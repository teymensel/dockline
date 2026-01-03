<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hacıkışla Köyü Derneği Dokümantasyon</title>
    <!-- Favicon -->
    <link rel="icon" href="<?php echo (isset($basePath) ? $basePath : '') . '/' . ltrim((isset($site['favicon']) ? $site['favicon'] : 'icon.ico'), '/'); ?>" type="image/x-icon">
    <link rel="shortcut icon" href="<?php echo (isset($basePath) ? $basePath : '') . '/' . ltrim((isset($site['favicon']) ? $site['favicon'] : 'icon.ico'), '/'); ?>" type="image/x-icon">

    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/js/all.min.js"></script>
    <style>
        :root {
            --primary: #2563eb;
            --secondary: #475569;
            --accent: #3b82f6;
            --background: #f8fafc;
            --text: #1e293b;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: system-ui, -apple-system, sans-serif;
            line-height: 1.6;
            color: var(--text);
            background: var(--background);
        }

        .navbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            background: white;
            padding: 1rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            z-index: 1000;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .sidebar {
            position: fixed;
            left: 0;
            top: 60px;
            bottom: 0;
            width: 250px;
            background: white;
            padding: 1rem;
            overflow-y: auto;
            border-right: 1px solid #e2e8f0;
        }

        .main-content {
            margin-left: 250px;
            margin-top: 60px;
            padding: 2rem;
            max-width: 1200px;
        }

        .nav-list {
            list-style: none;
        }

        .nav-item {
            margin: 0.5rem 0;
        }

        .nav-link {
            color: var(--secondary);
            text-decoration: none;
            display: block;
            padding: 0.5rem;
            border-radius: 0.375rem;
            transition: all 0.2s;
        }

        .nav-link:hover {
            background: var(--background);
            color: var(--primary);
        }

        .nav-link.active {
            background: var(--primary);
            color: white;
        }

        .section {
            margin-bottom: 2rem;
            padding: 1rem;
            background: white;
            border-radius: 0.5rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }

        h1, h2, h3 {
            color: var(--primary);
            margin-bottom: 1rem;
        }

        .shortcut-box {
            background: #f1f5f9;
            padding: 0.5rem 1rem;
            border-radius: 0.375rem;
            margin: 0.5rem 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .shortcut-key {
            background: white;
            padding: 0.25rem 0.5rem;
            border-radius: 0.25rem;
            font-family: monospace;
            box-shadow: 0 1px 2px rgba(0,0,0,0.1);
        }

        .tooltip {
            position: fixed;
            background: #334155;
            color: white;
            padding: 0.5rem;
            border-radius: 0.25rem;
            display: none;
            z-index: 1000;
            pointer-events: none;
        }

        .search-box {
            padding: 0.5rem;
            border: 1px solid #e2e8f0;
            border-radius: 0.375rem;
            width: 300px;
            margin-right: 1rem;
        }

        .theme-toggle {
            background: none;
            border: none;
            cursor: pointer;
            padding: 0.5rem;
            border-radius: 0.375rem;
            color: var(--secondary);
        }

        .theme-toggle:hover {
            background: var(--background);
        }

        [data-theme="dark"] {
            --primary: #60a5fa;
            --secondary: #94a3b8;
            --accent: #3b82f6;
            --background: #1e293b;
            --text: #f1f5f9;
        }

        [data-theme="dark"] .section,
        [data-theme="dark"] .sidebar,
        [data-theme="dark"] .navbar {
            background: #0f172a;
        }

        [data-theme="dark"] .shortcut-box {
            background: #334155;
        }

        [data-theme="dark"] .shortcut-key {
            background: #1e293b;
            color: white;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <input type="text" class="search-box" placeholder="Dokümantasyonda ara..." id="searchInput">
        <button class="theme-toggle" id="themeToggle">
            <i class="fas fa-moon"></i>
        </button>
    </nav>

    <aside class="sidebar">
        <ul class="nav-list" id="navList">
            <!-- Dinamik olarak doldurulacak -->
        </ul>
    </aside>

    <main class="main-content" id="mainContent">
        <!-- Dinamik olarak doldurulacak -->
    </main>

    <div class="tooltip" id="tooltip"></div>

    <script>
        const sections = [
            { id: 'giris', title: 'Giriş', content: '...' },
            { id: 'sistem-gereksinimleri', title: 'Sistem Gereksinimleri', content: '...' },
            { id: 'giris-yapma', title: 'Giriş Yapma ve Güvenlik', content: '...' },
            // Diğer bölümler...
        ];

        const shortcuts = {
            'alt+h': { action: 'Ana Sayfa', description: 'Ana sayfaya git' },
            'alt+s': { action: 'Arama', description: 'Arama kutusuna odaklan' },
            'alt+t': { action: 'Tema', description: 'Tema değiştir' },
            'alt+b': { action: 'Bölümler', description: 'Bölümler menüsünü aç/kapat' },
            'alt+k': { action: 'Kısayollar', description: 'Klavye kısayolları listesi' },
            'esc': { action: 'Kapat', description: 'Açık menüleri kapat' }
        };

        // Tema değiştirme
        const themeToggle = document.getElementById('themeToggle');
        themeToggle.addEventListener('click', () => {
            document.body.dataset.theme = document.body.dataset.theme === 'dark' ? 'light' : 'dark';
            themeToggle.innerHTML = document.body.dataset.theme === 'dark' ? 
                '<i class="fas fa-sun"></i>' : '<i class="fas fa-moon"></i>';
        });

        // Klavye kısayolları
        document.addEventListener('keydown', (e) => {
            const key = e.key.toLowerCase();
            const alt = e.altKey;
            
            if (alt && shortcuts[`alt+${key}`]) {
                e.preventDefault();
                const shortcut = shortcuts[`alt+${key}`];
                handleShortcut(shortcut.action);
            } else if (key === 'escape') {
                handleShortcut('Kapat');
            }
        });

        function handleShortcut(action) {
            switch(action) {
                case 'Ana Sayfa':
                    window.scrollTo(0, 0);
                    break;
                case 'Arama':
                    document.getElementById('searchInput').focus();
                    break;
                case 'Tema':
                    themeToggle.click();
                    break;
                case 'Bölümler':
                    document.querySelector('.sidebar').classList.toggle('active');
                    break;
                case 'Kısayollar':
                    showShortcutsModal();
                    break;
                case 'Kapat':
                    // Açık modları kapat
                    break;
            }
        }

        // Tooltip gösterme
        const tooltip = document.getElementById('tooltip');
        document.addEventListener('mousemove', (e) => {
            const target = e.target;
            if (target.dataset.tooltip) {
                tooltip.textContent = target.dataset.tooltip;
                tooltip.style.display = 'block';
                tooltip.style.left = e.pageX + 10 + 'px';
                tooltip.style.top = e.pageY + 10 + 'px';
            } else {
                tooltip.style.display = 'none';
            }
        });

        // Arama fonksiyonu
        const searchInput = document.getElementById('searchInput');
        searchInput.addEventListener('input', (e) => {
            const searchTerm = e.target.value.toLowerCase();
            const sections = document.querySelectorAll('.section');
            sections.forEach(section => {
                const text = section.textContent.toLowerCase();
                section.style.display = text.includes(searchTerm) ? 'block' : 'none';
            });
        });

        // Sayfa yüklendiğinde içeriği oluştur
        document.addEventListener('DOMContentLoaded', () => {
            createNavigation();
            createContent();
            createShortcutsSection();
        });

        function createNavigation() {
            const navList = document.getElementById('navList');
            sections.forEach(section => {
                const li = document.createElement('li');
                li.className = 'nav-item';
                li.innerHTML = `
                    <a href="#${section.id}" class="nav-link">
                        ${section.title}
                    </a>
                `;
                navList.appendChild(li);
            });
        }

        function createContent() {
            const mainContent = document.getElementById('mainContent');
            sections.forEach(section => {
                const div = document.createElement('div');
                div.className = 'section';
                div.id = section.id;
                div.innerHTML = `
                    <h2>${section.title}</h2>
                    ${section.content}
                `;
                mainContent.appendChild(div);
            });
        }

        function createShortcutsSection() {
            const shortcutsSection = document.createElement('div');
            shortcutsSection.className = 'section';
            shortcutsSection.innerHTML = `
                <h2>Klavye Kısayolları</h2>
                ${Object.entries(shortcuts).map(([key, value]) => `
                    <div class="shortcut-box">
                        <span class="shortcut-key">${key}</span>
                        <span>${value.description}</span>
                    </div>
                `).join('')}
            `;
            document.getElementById('mainContent').appendChild(shortcutsSection);
        }
    </script>
</body>
</html>