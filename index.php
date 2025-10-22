<?php
session_start();
require_once './classes/Database.php';
require_once './classes/ExcelReader.php';
require_once './classes/TempStorage.php';

$db = new Database();
$excelReader = new ExcelReader();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['upload'])) {
        $file = $_FILES['excelFile'];

        if ($file['error'] === UPLOAD_ERR_OK) {
            $targetPath = 'uploads/' . basename($file['name']);
            move_uploaded_file($file['tmp_name'], $targetPath);

            try {
                $data = $excelReader->readExcel($targetPath);
                TempStorage::saveData($data);
            } catch (Exception $e) {
                echo "<p style='color:red;'>Error reading file: {$e->getMessage()}</p>";
            }
        } else {
            echo "<p style='color:red;'>Upload failed!</p>";
        }
    }

    if (isset($_POST['addToDB'])) {
        $data = TempStorage::getData();

        if (!empty($data)) {
            // Example assumes columns are name | email | age
            $stmt = $db->pdo->prepare("INSERT INTO users (name, email, age) VALUES (?, ?, ?)");

            foreach (array_slice($data, 1) as $row) { // Skip header
                $stmt->execute([$row[0] ?? '', $row[1] ?? '', $row[2] ?? null]);
            }

            TempStorage::clearData();
            echo "<p style='color: green;'>Data successfully added to database!</p>";
        }
    }
}

$data = TempStorage::getData();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Excel Import (No Composer)</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; }
        table { border-collapse: collapse; width: 80%; margin-top: 20px; }
        th, td { border: 1px solid #aaa; padding: 8px; text-align: center; }
        th { background-color: #f2f2f2; }
        form { margin-top: 20px; }
        button { padding: 8px 15px; margin-top: 10px; cursor: pointer; }
    </style>
</head>
<body>
    <h2>Excel Import Demo (OOP + PDO, No Composer)</h2>

    <form method="POST" enctype="multipart/form-data">
        <input type="file" name="excelFile" required accept=".xlsx">
        <button type="submit" name="upload">Upload & Preview</button>
    </form>

    <?php if (!empty($data)): ?>
        <h3>Preview Excel Data</h3>
        <table>
            <tr>
                <?php foreach ($data[0] as $header): ?>
                    <th><?= htmlspecialchars($header) ?></th>
                <?php endforeach; ?>
            </tr>
            <?php foreach (array_slice($data, 1) as $row): ?>
                <tr>
                    <?php foreach ($row as $cell): ?>
                        <td><?= htmlspecialchars($cell) ?></td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
        </table>

        <form method="POST">
            <button type="submit" name="addToDB">Add to Database</button>
        </form>
    <?php endif; ?>
</body>
</html>
