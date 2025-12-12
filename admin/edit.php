<?php
session_start();
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("location: login.php");
    exit;
}
require '../config.php';

$id = $_GET['id'];
$title = '';
$content = '';

// Proses Update Artikel
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id = $_POST['id'];
    $title = $_POST['title'];
    $content = $_POST['content'];
    $image = $_POST['current_image']; // Keep the existing image by default

    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $target_dir = "../uploads/";
        $target_file = $target_dir . basename($_FILES["image"]["name"]);
        if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
            $image = "uploads/" . basename($_FILES["image"]["name"]);
        } else {
            echo "Sorry, there was an error uploading your file.";
        }
    }

    $sql = "UPDATE articles SET title = ?, content = ?, image = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssi", $title, $content, $image, $id);
    $stmt->execute();
    $stmt->close();
    header("location: index.php");
    exit;
}

// Ambil data artikel yang akan diedit
$sql = "SELECT title, content, image FROM articles WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows == 1) {
    $row = $result->fetch_assoc();
    $title = $row['title'];
    $content = $row['content'];
    $image = $row['image'];
} else {
    echo "Artikel tidak ditemukan.";
    exit;
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Artikel</title>
    <link rel="stylesheet" href="../style.css">
     <style>
        main { padding: 2rem; }
        .edit-form { background: #f9f9f9; padding: 2rem; border-radius: 8px; }
        h2 { font-family: 'Playfair Display', serif; color: #b95c50; margin-bottom: 2rem; }
    </style>
</head>
<body>
    <main>
        <div class="edit-form">
            <h2>Edit Artikel</h2>
            <form action="edit.php" method="post" class="contact-form">
                <input type="hidden" name="id" value="<?php echo $id; ?>">
                <input type="hidden" name="current_image" value="<?php echo $image; ?>">
                <div class="form-group">
                    <label for="title">Judul</label>
                    <input type="text" id="title" name="title" value="<?php echo htmlspecialchars($title); ?>" required>
                </div>
                <div class="form-group full-width">
                    <label for="content">Konten</label>
                    <textarea id="content" name="content" rows="15" required><?php echo htmlspecialchars($content); ?></textarea>
                </div>
                <div class="form-group">
                    <label for="image">Gambar</label>
                    <input type="file" id="image" name="image">
                    <?php if ($image): ?>
                        <img src="../<?php echo $image; ?>" alt="Current Image" style="max-width: 200px; margin-top: 1rem;">
                    <?php endif; ?>
                </div>
                <button type="submit" class="contact-button">Update Artikel</button>
                <a href="index.php" style="margin-left: 1rem; color: #555;">Batal</a>
                <a href="../index.html" class="contact-button" style="margin-left: 1rem;">Beranda</a>
            </form>
        </div>
    </main>
</body>
</html>
