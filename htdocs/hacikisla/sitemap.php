<?php
require 'config.php';
require 'database.php';

header("Content-Type: application/xml; charset=utf-8");

$baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]" . (isset($config['base_path']) ? $config['base_path'] : '');

echo '<?xml version="1.0" encoding="UTF-8"?>';
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <!-- Statik Sayfalar -->
    <url>
        <loc><?php echo $baseUrl; ?>/</loc>
        <changefreq>daily</changefreq>
        <priority>1.0</priority>
    </url>
    <url>
        <loc><?php echo $baseUrl; ?>/hakkimizda.php</loc>
        <changefreq>monthly</changefreq>
        <priority>0.8</priority>
    </url>
    <url>
        <loc><?php echo $baseUrl; ?>/tuzuk.php</loc>
        <changefreq>yearly</changefreq>
        <priority>0.6</priority>
    </url>
    <url>
        <loc><?php echo $baseUrl; ?>/tarihce.php</loc>
        <changefreq>yearly</changefreq>
        <priority>0.6</priority>
    </url>
    <url>
        <loc><?php echo $baseUrl; ?>/iletisim.php</loc>
        <changefreq>monthly</changefreq>
        <priority>0.7</priority>
    </url>
    <url>
        <loc><?php echo $baseUrl; ?>/bagis.php</loc>
        <changefreq>monthly</changefreq>
        <priority>0.9</priority>
    </url>
    <url>
        <loc><?php echo $baseUrl; ?>/haberler.php</loc>
        <changefreq>daily</changefreq>
        <priority>0.9</priority>
    </url>
    <url>
        <loc><?php echo $baseUrl; ?>/etkinlikler.php</loc>
        <changefreq>weekly</changefreq>
        <priority>0.8</priority>
    </url>
    <url>
        <loc><?php echo $baseUrl; ?>/projeler.php</loc>
        <changefreq>monthly</changefreq>
        <priority>0.8</priority>
    </url>
    <url>
        <loc><?php echo $baseUrl; ?>/galeri.php</loc>
        <changefreq>weekly</changefreq>
        <priority>0.7</priority>
    </url>
    <url>
        <loc><?php echo $baseUrl; ?>/privacy-policy.php</loc>
        <changefreq>yearly</changefreq>
        <priority>0.3</priority>
    </url>
    <url>
        <loc><?php echo $baseUrl; ?>/cookie-policy.php</loc>
        <changefreq>yearly</changefreq>
        <priority>0.3</priority>
    </url>
    <url>
        <loc><?php echo $baseUrl; ?>/terms-of-policy.php</loc>
        <changefreq>yearly</changefreq>
        <priority>0.3</priority>
    </url>

    <!-- Dinamik Sayfalar: Haberler -->
    <?php
    $news = $conn->query("SELECT id, date FROM news WHERE active = 1 ORDER BY date DESC");
    if ($news) {
        while ($row = $news->fetch_assoc()) {
            echo '<url>';
            echo '<loc>' . $baseUrl . '/haber-detay.php?id=' . $row['id'] . '</loc>';
            echo '<lastmod>' . date('Y-m-d', strtotime($row['date'])) . '</lastmod>';
            echo '<changefreq>monthly</changefreq>';
            echo '<priority>0.7</priority>';
            echo '</url>';
        }
    }
    ?>

    <!-- Dinamik Sayfalar: Etkinlikler -->
    <?php
    $events = $conn->query("SELECT id, date FROM events WHERE active = 1 ORDER BY date DESC");
    if ($events) {
        while ($row = $events->fetch_assoc()) {
            echo '<url>';
            echo '<loc>' . $baseUrl . '/etkinlik-detay.php?id=' . $row['id'] . '</loc>';
            echo '<lastmod>' . date('Y-m-d', strtotime($row['date'])) . '</lastmod>';
            echo '<changefreq>monthly</changefreq>';
            echo '<priority>0.6</priority>';
            echo '</url>';
        }
    }
    ?>

    <!-- Dinamik Sayfalar: Projeler -->
    <?php
    $projects = $conn->query("SELECT id FROM projects WHERE active = 1 ORDER BY id DESC");
    if ($projects) {
        while ($row = $projects->fetch_assoc()) {
            echo '<url>';
            echo '<loc>' . $baseUrl . '/proje-detay.php?id=' . $row['id'] . '</loc>';
            echo '<changefreq>monthly</changefreq>';
            echo '<priority>0.7</priority>';
            echo '</url>';
        }
    }
    ?>
</urlset>
