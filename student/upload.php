<?php
// student/upload.php
// Programmer Team
// Dataset upload form and processing

require_once '../config/db.php';

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Collect form data
    $title       = trim($_POST['title']);
    $description = trim($_POST['description']);
    $keywords    = trim($_POST['keywords']);
    $methodology = $_POST['methodology'];
    $sample_size = (int)$_POST['sample_size'];
    $year        = (int)$_POST['year'];
    $topic_id    = (int)$_POST['topic_id'];
    $student_id  = 1; // Hardcoded for PoC

    // File validation
    $file     = $_FILES['dataset_file'];
    $ext      = strtolower(
                    pathinfo($file['name'],
                    PATHINFO_EXTENSION)
                );
    $allowed  = ['csv', 'xlsx', 'sav', 'dta'];

    if (empty($title)) {
        $message = "Error: Title is required.";
        $message_type = "error";

    } elseif (!in_array($ext, $allowed)) {
        $message = "Error: Only CSV, Excel, SPSS,
                    and Stata files are allowed.";
        $message_type = "error";

    } elseif ($file['size'] > 500 * 1024 * 1024) {
        $message = "Error: File exceeds 500MB limit.";
        $message_type = "error";

    } elseif ($file['error'] !== UPLOAD_ERR_OK) {
        $message = "Error: File upload failed.
                    Please try again.";
        $message_type = "error";

    } else {

        // Generate unique filename to avoid overwriting
        $filename = time() . '_' . basename($file['name']);
        $filepath = 'uploads/datasets/' . $filename;

        $physical_path = '../' . $filepath;
        if (move_uploaded_file($file['tmp_name'], $physical_path)) {

            try {
                // Begin transaction - either everything
                // saves or nothing does
                $pdo->beginTransaction();

                // Insert into DATASET table
                $stmt = $pdo->prepare("
                    INSERT INTO DATASET
                        (title, upload_date, status,
                         access_level, contains_pii,
                         student_id)
                    VALUES
                        (?, CURDATE(), 'DRAFT',
                         'SCHOOL_ONLY', FALSE, ?)
                ");
                $stmt->execute([$title, $student_id]);
                $dataset_id = $pdo->lastInsertId();

                // Insert into DATASET_FILE table
                $stmt2 = $pdo->prepare("
                    INSERT INTO DATASET_FILE
                        (dataset_id, file_name,
                         file_type, file_path, file_size)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt2->execute([
                    $dataset_id,
                    $file['name'],
                    $ext,
                    $filepath,
                    $file['size']
                ]);

                // Insert into METADATA table
                $stmt3 = $pdo->prepare("
                    INSERT INTO METADATA
                        (dataset_id, description,
                         methodology, keywords,
                         sample_size, year, topic_id)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt3->execute([
                    $dataset_id,
                    $description,
                    $methodology,
                    $keywords,
                    $sample_size,
                    $year,
                    $topic_id
                ]);

                // Commit all three inserts together
                $pdo->commit();

                $message = "Dataset uploaded successfully!
                            Your dataset ID is: $dataset_id";
                $message_type = "success";

            } catch (PDOException $e) {
                // If anything fails, undo everything
                $pdo->rollBack();
                $message = "Database error: "
                           . $e->getMessage();
                $message_type = "error";
            }

        } else {
            $message = "Error: Could not save file.
                        Check uploads/datasets/ folder exists.";
            $message_type = "error";
        }
    }
}

// Load research topics for the dropdown
$topics = $pdo->query("SELECT * FROM RESEARCH_TOPIC")
              ->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Upload Dataset - VCSDR</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 700px;
            margin: 40px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        h2 {
            color: #2c3e50;
            border-bottom: 2px solid #2c3e50;
            padding-bottom: 10px;
        }
        .success {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-top: 15px;
            font-weight: bold;
            color: #333;
        }
        input[type="text"],
        input[type="number"],
        textarea,
        select {
            width: 100%;
            padding: 8px;
            margin-top: 5px;
            border: 1px solid #ccc;
            border-radius: 4px;
            box-sizing: border-box;
        }
        textarea { height: 120px; }
        input[type="file"] {
            margin-top: 5px;
        }
        button {
            margin-top: 25px;
            background: #2c3e50;
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
        }
        button:hover { background: #1a252f; }
    </style>
</head>
<body>

    <h2>Upload Dataset — VCSDR</h2>
    <p>School of Statistics and Planning</p>

    <?php if ($message): ?>
        <div class="<?= $message_type ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">

        <label>Dataset Title *</label>
        <input type="text" name="title"
               placeholder="Enter a unique dataset title"
               required>

        <label>Research Topic *</label>
        <select name="topic_id" required>
            <option value="">-- Select Topic --</option>
            <?php foreach ($topics as $topic): ?>
                <option value="<?= $topic['topic_id'] ?>">
                    <?= htmlspecialchars($topic['topic_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Methodology *</label>
        <select name="methodology" required>
            <option value="">-- Select Methodology --</option>
            <option value="SURVEY">Survey</option>
            <option value="CENSUS">Census</option>
            <option value="EXPERIMENTAL">Experimental</option>
            <option value="OBSERVATIONAL">Observational</option>
            <option value="SECONDARY">Secondary Analysis</option>
            <option value="MIXED">Mixed</option>
        </select>

        <label>Description *</label>
        <textarea name="description"
                  placeholder="Plain language summary of the
                  dataset and how it was collected"
                  required></textarea>

        <label>Keywords * (comma separated, minimum 3)</label>
        <input type="text" name="keywords"
               placeholder="e.g. health, Uganda, 2024,
               survey, malaria"
               required>

        <label>Sample Size *</label>
        <input type="number" name="sample_size"
               min="1" placeholder="e.g. 500" required>

        <label>Year of Data Collection *</label>
        <input type="number" name="year"
               min="2000" max="2026"
               placeholder="e.g. 2024" required>

        <label>Dataset File * (CSV, Excel, SPSS, Stata
               — max 500MB)</label>
        <input type="file" name="dataset_file"
               accept=".csv,.xlsx,.sav,.dta" required>

        <button type="submit">Upload Dataset</button>

    </form>

</body>
</html>