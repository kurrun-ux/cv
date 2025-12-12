<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portfolio - Khairunisa Sekarwani</title>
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
                        <li><a href="artikel.php">Artikel</a></li>
                        <li><a href="portfolio.php" class="active">Portfolio</a></li>
                    </ul>
                </nav>
            </div>
        </header>

        <main class="right-column">
            <section id="portfolio" class="content-section">
                <h2>Portfolio</h2>
                <div class="article-list">
                    <?php
                    require 'config.php';
                    // Check if the table exists
                    $table_exists_query = "SHOW TABLES LIKE 'portfolio'";
                    $table_exists_result = $conn->query($table_exists_query);

                    if ($table_exists_result && $table_exists_result->num_rows > 0) {
                        // Query to get portfolio items
                        $sql = "SELECT id, title, description, image FROM portfolio ORDER BY id DESC";
                        $result = $conn->query($sql);

                        if ($result && $result->num_rows > 0) {
                            while($row = $result->fetch_assoc()) {
                                echo "<article class='timeline-item'>";
                                if (!empty($row['image'])) {
                                    echo "<img src='" . htmlspecialchars($row['image']) . "' alt='" . htmlspecialchars($row['title']) . "'>";
                                }
                                echo "<h3>" . htmlspecialchars($row['title']) . "</h3>";
                                echo "<div>" . nl2br(htmlspecialchars($row['description'])) . "</div>";
                                echo "</article>";
                            }
                        } else {
                            echo "<p>Belum ada item portfolio yang ditambahkan.</p>";
                        }
                    } else {
                        echo "<p>Fitur portfolio sedang dalam pengembangan. Silakan buat tabel 'portfolio' di database Anda.</p>";
                    }
                    $conn->close();
                    ?>
                </div>
            </section>
        </main>
    </div>

</body>
</html>
