<?php
// search/search.php
// Programmer Team
// Dataset search and results page

require_once '../config/db.php';

$results = [];
$query   = '';
$searched = false;

if (isset($_GET['query'])) {
    $query   = trim($_GET['query']);
    $searched = true;

    if (!empty($query)) {
        $stmt = $pdo->prepare("
            SELECT
                d.dataset_id,
                d.title,
                d.upload_date,
                d.access_level,
                m.description,
                m.keywords,
                m.methodology,
                m.sample_size,
                m.year,
                rt.topic_name,
                f.file_name,
                f.file_path,
                f.file_type
            FROM DATASET d
            JOIN METADATA m
                ON d.dataset_id = m.dataset_id
            LEFT JOIN RESEARCH_TOPIC rt
                ON m.topic_id = rt.topic_id
            LEFT JOIN DATASET_FILE f
                ON d.dataset_id = f.dataset_id
            WHERE d.status = 'ARCHIVED'
              AND (
                  d.title        LIKE ?
               OR m.keywords     LIKE ?
               OR m.description  LIKE ?
               OR rt.topic_name  LIKE ?
              )
        ");

        $term = '%' . $query . '%';
        $stmt->execute([$term, $term, $term, $term]);
        $results = $stmt->fetchAll();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Search Datasets - VCSDR</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 40px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        h2 { color: #2c3e50; }
        .search-box {
            display: flex;
            gap: 10px;
            margin: 20px 0;
        }
        .search-box input {
            flex: 1;
            padding: 10px;
            font-size: 16px;
            border: 1px solid #ccc;
            border-radius: 4px;
        }
        .search-box button {
            padding: 10px 25px;
            background: #2c3e50;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
        }
        .result-card {
            background: white;
            padding: 20px;
            margin: 15px 0;
            border-radius: 6px;
            border-left: 4px solid #2c3e50;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .result-card h3 {
            margin: 0 0 10px 0;
            color: #2c3e50;
        }
        .result-card p {
            margin: 5px 0;
            color: #555;
            font-size: 14px;
        }
        .badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 12px;
            background: #e8f4fd;
            color: #2980b9;
            margin: 5px 5px 5px 0;
        }
        .download-btn {
            display: inline-block;
            margin-top: 10px;
            padding: 8px 20px;
            background: #27ae60;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            font-size: 14px;
        }
        .no-results {
            background: #fff3cd;
            padding: 20px;
            border-radius: 6px;
            color: #856404;
        }
        .nav {
            margin-bottom: 20px;
        }
        .nav a {
            color: #2c3e50;
            text-decoration: none;
            margin-right: 20px;
        }
    </style>
</head>
<body>

    <h2>VCSDR — Dataset Repository</h2>
    <p>School of Statistics and Planning,
       Makerere University</p>

    <div class="nav">
        <a href="../student/upload.php">Upload Dataset</a>
        <a href="search.php">Search Datasets</a>
    </div>

    <form method="GET" class="search-box">
        <input type="text"
               name="query"
               value="<?= htmlspecialchars($query) ?>"
               placeholder="Search by title, keyword,
               or topic...">
        <button type="submit">Search</button>
    </form>

    <?php if ($searched): ?>

        <?php if (!empty($results)): ?>
            <p><strong>
                <?= count($results) ?> result(s) found
                for "<?= htmlspecialchars($query) ?>"
            </strong></p>

            <?php foreach ($results as $row): ?>
                <div class="result-card">
                    <h3><?= htmlspecialchars($row['title']) ?></h3>

                    <p><?= htmlspecialchars($row['description']) ?></p>

                    <span class="badge">
                        📁 <?= htmlspecialchars($row['file_type']) ?>
                    </span>
                    <span class="badge">
                        🔬 <?= htmlspecialchars($row['methodology']) ?>
                    </span>
                    <span class="badge">
                        👥 Sample: <?= htmlspecialchars($row['sample_size']) ?>
                    </span>
                    <span class="badge">
                        📅 <?= htmlspecialchars($row['year']) ?>
                    </span>
                    <?php if ($row['topic_name']): ?>
                        <span class="badge">
                            🏷️ <?= htmlspecialchars($row['topic_name']) ?>
                        </span>
                    <?php endif; ?>

                    <br>
                    <small>Keywords:
                        <?= htmlspecialchars($row['keywords']) ?>
                    </small>

                    <br>
                    <a class="download-btn"
                        href="http://localhost/vcsdr/<?= $row['file_path'] ?>"
                        download>
                        ⬇ Download Dataset
                    </a>
                </div>
            <?php endforeach; ?>

        <?php else: ?>
            <div class="no-results">
                <strong>No results found for
                "<?= htmlspecialchars($query) ?>"</strong>
                <p>Try different keywords or
                browse all topics.</p>
            </div>
        <?php endif; ?>

    <?php endif; ?>

</body>
</html>