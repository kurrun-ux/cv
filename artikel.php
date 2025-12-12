<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Artikel - Khairunisa Sekarwani</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Work+Sans:wght@400;500&display=swap" rel="stylesheet">
</head>
<body>

    <div class="main-grid">
        <header class="left-column">
            <div class="header-content">
                <h1><a href="index.html" style="text-decoration: none; color: inherit;">Khairunisa Sekarwani</a></h1>
                <nav class="navbar">
                    <ul class="nav-links">
                        <li><a href="index.html">Beranda</a></li>
                        <li><a href="artikel.php" class="active">Artikel</a></li>
                        <li><a href="portfolio.php">Portfolio</a></li>
                    </ul>
                </nav>
            </div>
        </header>

        <main class="right-column">
            <section id="artikel" class="content-section">
                <h2>Artikel</h2>
                <div class="article-list">
                    <?php
                    require 'config.php';
                    $sql = "SELECT id, title, content, image, created_at FROM articles ORDER BY created_at DESC";
                    $result = $conn->query($sql);

                    if ($result->num_rows > 0) {
                        while($row = $result->fetch_assoc()) {
                            echo "<article class='timeline-item'>";
                            echo "<h3>" . htmlspecialchars($row['title']) . "</h3>";
                            echo "<p><small>Dipublikasikan pada " . date('d F Y', strtotime($row['created_at'])) . "</small></p>";
                            if (!empty($row['image'])) {
                                echo "<img src='" . htmlspecialchars($row['image']) . "' alt='Gambar Artikel' style='max-width: 100%; height: auto; margin-bottom: 1rem;'>";
                            }
                            echo "<div>" . $row['content'] . "</div>";
                            echo "</article>";
                        }
                    } else {
                        echo "<p>Belum ada artikel yang dipublikasikan.</p>";
                    }
                    $conn->close();
                    ?>
                </div>
            </section>
        </main>
    </div>

</body>
</html>
