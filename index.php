<?php
session_start();
require_once './classes/Database.php';
require_once './classes/ExcelReader.php';
require_once './classes/TempStorage.php';

$db = new Database();
$excelReader = new ExcelReader();

function convertExcelDate($value) {
    // Check if numeric and plausible Excel serial date
    if (is_numeric($value)) {
        // Excel's base date (1900-01-01)
        $unix_date = ($value - 25569) * 86400; // Convert Excel serial to Unix timestamp
        return gmdate("Y-m-d", $unix_date);
    }

    // Try to normalize manually entered date formats (like MM/DD/YYYY or DD-MM-YYYY)
    $timestamp = strtotime($value);
    if ($timestamp) {
        return date("Y-m-d", $timestamp);
    }

    // Return null if invalid
    return null;
}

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
            $stmt = $db->pdo->prepare("
                INSERT INTO employees (
                    employee_id, station_code, last_name, first_name, middle_name,
                    gender, date_of_birth, civil_status, employee_status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            foreach (array_slice($data, 1) as $row) {
                // Convert date field (column 6)
                $dob = convertExcelDate($row[6] ?? '');

                $stmt->execute([
                    $row[0] ?? '',
                    $row[1] ?? '',
                    $row[2] ?? '',
                    $row[3] ?? '',
                    $row[4] ?? '',
                    $row[5] ?? '',
                    $dob, // converted date
                    $row[7] ?? '',
                    $row[8] ?? ''
                ]);
            }

            TempStorage::clearData();
            echo "<p style='color: green; padding: 5px 2px; background: lightgreen;'>Data successfully added to database!</p>";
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
        *{ margin: 0 auto; padding: 0; }
        body { font-family: Arial, sans-serif; margin: 40px; display: flex; place-items: center; flex-direction: column; justify-content: center; align-items: center; align-content: center; }
        table { border-collapse: collapse; width: 80%; margin-top: 20px; }
        th, td { border: 1px solid #aaa; padding: 8px; text-align: center; }
        th { background-color: #f2f2f2; }
        form { margin-top: 20px; }
        button { padding: 8px 15px; margin-top: 10px; cursor: pointer; }
    </style>
</head>
<body>
    <h2>Excel Import Employees (OOP + PDO, No Composer)</h2>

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
