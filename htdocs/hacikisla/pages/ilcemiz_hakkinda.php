<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hendek Tarihi</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            padding: 20px;
            background-color: #f4f4f4;
        }
        .container {
            max-width: 800px;
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }
        h1 {
            text-align: center;
            color: #333;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Hendek Tarihi</h1>
        <div id="history-content"></div>
    </div>
    
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            // Admin panelinden alınan içerik (bu JSON veritabanından geliyor gibi düşünelim)
            let adminContent = `
                <p>Hendek İlçesinin bilinen tarihi 12. asıra dayanmaktadır. 12. asırda Türkistan’ın Gürcan bölgesinden göç eden Türk kabilelerinin bir kısmının bu günkü Hendek İlçesinin bulunduğu yere gelerek yerleştikleri ve buraya Handok adını verdikleri, Handok’un zamanla Hendek olarak değiştiği sanılmaktadır.</p>
                <p>Hendek 1800’lü yıllarda Kocaeli Sancağına bağlı bir yerleşme yeri iken, 93 harbi de denen 1876 Osmanlı-Rus Savaşından sonra Kafkaslardan göç eden Gürcü, Abaza, Çerkez ve Lazların bölgeye yerleşmesiyle önemi artarak, 1890 yılında Nahiye olmuştur. İlk belediye teşkilatı 1907 yılında kurulmuştur. Kurtuluş Savaşı sonunda Balkanlardan göç eden Türk halkından bir kısmı ilçeye yerleştirilmiştir.</p>
                <p>Hendek İlçesi, Cumhuriyetten sonra 1924 yılında Kocaeli Mutasarrıflığına bağlı kaza haline getirilmiş olup, Sakarya’nın 1954 yılında İl yapılmasıyla birlikte, bu vilayete bağlanmıştır.</p>
            `;
            
            document.getElementById("history-content").innerHTML = adminContent;
        });
    </script>
</body>
</html>
