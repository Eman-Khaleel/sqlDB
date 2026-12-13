<?php
require 'config.php';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $age = (int)($_POST['age'] ?? 0);
    $rank = trim($_POST['rank'] ?? '');
    $image = $_FILES['image'] ?? null;
    if (!$image || $image['error'] !== UPLOAD_ERR_OK) {
        $message = 'Please select an image.';
    } else {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $ext = strtolower(pathinfo($image['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, $allowed)) {
            $message = 'Image type is not supported.';
        } else {
            if (!is_dir('uploads')) mkdir('uploads', 0777, true);

            $imageName = uniqid('img_', true) . '.' . $ext;
            $target = 'uploads/' . $imageName;

            if (move_uploaded_file($image['tmp_name'], $target)) {
                $stmt = $conn->prepare("INSERT INTO student (name,age,rank, image) VALUES (?, ?, ?, ?)");
                $stmt->bind_param('siss', $name, $age, $rank, $imageName);

                if ($stmt->execute()) {
                    $message = 'Item added successfully.';
                } else {
                    $message = 'Error saving data.';
                }
                $stmt->close();
            } else {
                $message = 'Failed to upload image.';
            }
        }
    }
}

$items = $conn->query("SELECT * FROM student ORDER BY rank ASC");
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add and Display Items</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="main-container">
   
    <?php if ($message): ?>
        <div class="message"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <div class="form-section">
        <h2 class="section-title">Add New Item</h2>
       
        <form action="index.php" method="POST" enctype="multipart/form-data" class="form-grid">
           
            <div class="input-group">
                <label>Name</label>
                <input type="text" name="name" placeholder="Enter name" required>
            </div>

            <div class="input-group">
                <label>age</label>
                <input type="number" name="age" placeholder="Enter age" min="1" required>
            </div>

            <div class="input-group">
                <label>rank</label>
                <input type="text" name="rank" placeholder="Enter rank" required>
            </div>

            <div class="input-group">
                <label>Image</label>
                <div class="custom-file-upload">
                    <input type="file" name="image" id="imageInput" accept="image/*" required>
                    <label for="imageInput">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><polyline points="21 15 16 10 5 21"></polyline></svg>
                        <span id="fileName">Choose Image</span>
                    </label>
                </div>
            </div>

            <button type="submit" class="submit-btn">+ Add</button>
        </form>
    </div>

    <hr class="divider">

    <div class="items-section">
        <h2 class="section-title">Added Items</h2>
       
        <div class="items-grid">
            <?php if ($items && $items->num_rows > 0): ?>
                <?php while ($row = $items->fetch_assoc()): ?>
                    <div class="item-card">
                        <img src="uploads/<?= htmlspecialchars($row['image']) ?>" alt="<?= htmlspecialchars($row['name']) ?>">
                        <h3><?= htmlspecialchars($row['name']) ?></h3>
                        <p>Age: <?= (int)$row['age'] ?></p>
                        <p>Rank: <?= $row['rank'] ?></p>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p class="no-items">No items added yet.</p>
            <?php endif; ?>
        </div>
    </div>

    <p class="footer-note">Illustration only, images are not user-uploaded.</p>
</div>

<script>
    document.getElementById('imageInput').addEventListener('change', function(e) {
        const fileName = e.target.files[0] ? e.target.files[0].name : 'Choose Image';
        document.getElementById('fileName').textContent = fileName;
    });
</script>

</body>
</html>
<?php $conn->close(); ?>
