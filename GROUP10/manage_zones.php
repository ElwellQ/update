<?php
session_start();
require_once 'db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$message = '';
$zones = [];

// Get existing zones
try {
    $stmt = $pdo->query("SELECT id, location, current_db FROM zones ORDER BY id DESC");
    $zones = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $message = "Error loading zones: " . $e->getMessage();
}

// Add new zone
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['location'])) {
    $location = trim($_POST['location']);
    if ($location) {
        try {
            $stmt = $pdo->prepare("INSERT INTO zones (location, current_db) VALUES (?, 0)");
            $stmt->execute([$location]);
            $message = "Zone added successfully!";
            
            // Refresh zones list
            $stmt = $pdo->query("SELECT id, location, current_db FROM zones ORDER BY id DESC");
            $zones = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $message = "Error adding zone: " . $e->getMessage();
        }
    }
}

// Delete zone
if (isset($_GET['delete'])) {
    $zone_id = intval($_GET['delete']);
    try {
        $stmt = $pdo->prepare("DELETE FROM zones WHERE id = ?");
        $stmt->execute([$zone_id]);
        $message = "Zone deleted successfully!";
        
        // Refresh zones list
        $stmt = $pdo->query("SELECT id, location, current_db FROM zones ORDER BY id DESC");
        $zones = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $message = "Error deleting zone: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Zones</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body class="admin-page">
<header>
    <div class="brand-wrapper">
        <div class="brand">
            <div class="brand-text">
                <div class="brand-name">Manage Zones</div>
            </div>
        </div>
    </div>
</header>

<div class="container">
    <div class="card">
        <h2>Add New Zone</h2>
        <?php if ($message): ?>
            <div style="padding: 15px; background: #d4edda; border: 1px solid #c3e6cb; border-radius: 4px; margin-bottom: 20px;">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" style="display: flex; gap: 10px;">
            <input type="text" name="location" placeholder="Zone name (e.g., Living Room)" required style="flex: 1; padding: 10px; border: 1px solid #ddd; border-radius: 4px;">
            <button type="submit" class="button" style="background: #0fa47f;">Add Zone</button>
        </form>
    </div>

    <div class="card">
        <h2>Existing Zones (<?= count($zones) ?>)</h2>
        <?php if (count($zones) > 0): ?>
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="background: #f5f5f5; border-bottom: 2px solid #0fa47f;">
                        <th style="padding: 12px; text-align: left;">Zone Name</th>
                        <th style="padding: 12px; text-align: left;">Current Noise (dB)</th>
                        <th style="padding: 12px; text-align: left;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($zones as $zone): ?>
                        <tr style="border-bottom: 1px solid #ddd;">
                            <td style="padding: 12px;"><?= htmlspecialchars($zone['location']) ?></td>
                            <td style="padding: 12px;"><?= $zone['current_db'] ?? 0 ?> dB</td>
                            <td style="padding: 12px;">
                                <a href="?delete=<?= $zone['id'] ?>" onclick="return confirm('Delete this zone?');" style="color: #d32f2f; text-decoration: none; font-weight: bold;">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p style="color: #666; text-align: center; padding: 20px;">No zones yet. Add one above!</p>
        <?php endif; ?>
    </div>

    <div style="margin-top: 20px;">
        <a href="userdashboard.php" class="button" style="background: #0fa47f;">Back to Dashboard</a>
    </div>
</div>

</body>
</html>
