<?php
session_start();
require_once 'common.php';

$message = '';
$msgType = '';

// Check for flash messages
if (isset($_SESSION['flash_message'])) {
    $message = $_SESSION['flash_message'];
    $msgType = $_SESSION['flash_type'] ?? 'info';
    unset($_SESSION['flash_message']);
    unset($_SESSION['flash_type']);
}

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conn = get_db_connection();
    $redirect = true;

    // Add Location
    if (isset($_POST['action']) && $_POST['action'] === 'add_location') {
        $city = trim($_POST['city']);
        if (!empty($city)) {
            // Geocode
            $geo = geocode_city($city);
            if ($geo) {
                // Insert
                $stmt = $conn->prepare("INSERT IGNORE INTO locations (name, lat, lon) VALUES (?, ?, ?)");
                $stmt->bind_param("sdd", $city, $geo['lat'], $geo['lon']);
                if ($stmt->execute()) {
                    if ($stmt->affected_rows > 0) {
                        $_SESSION['flash_message'] = "Location '$city' added successfully!";
                        $_SESSION['flash_type'] = 'success';
                    } else {
                        $_SESSION['flash_message'] = "Location '$city' already exists.";
                        $_SESSION['flash_type'] = 'error';
                    }
                } else {
                    $_SESSION['flash_message'] = "Error adding location: " . $stmt->error;
                    $_SESSION['flash_type'] = 'error';
                }
                $stmt->close();
            } else {
                $_SESSION['flash_message'] = "Could not geocode city: '$city'. Please check spelling.";
                $_SESSION['flash_type'] = 'error';
            }
        }
    }

    // Add API
    if (isset($_POST['action']) && $_POST['action'] === 'add_api') {
        $name = trim($_POST['api_name']);
        $url = trim($_POST['url_template']);
        $key = trim($_POST['api_key']);
        $apiKey = empty($key) ? null : $key;

        if (!empty($name) && !empty($url)) {
            $stmt = $conn->prepare("INSERT IGNORE INTO apis (name, url_template, api_key) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $name, $url, $apiKey);
            if ($stmt->execute()) {
                if ($stmt->affected_rows > 0) {
                    $_SESSION['flash_message'] = "API '$name' added successfully!";
                    $_SESSION['flash_type'] = 'success';
                } else {
                    $_SESSION['flash_message'] = "API '$name' already exists.";
                    $_SESSION['flash_type'] = 'error';
                }
            } else {
                $_SESSION['flash_message'] = "Error adding API: " . $stmt->error;
                $_SESSION['flash_type'] = 'error';
            }
            $stmt->close();
        }
    }

    // Delete All Data
    if (isset($_POST['action']) && $_POST['action'] === 'delete_all') {
        // Truncate tables. Foreign key constraints might be an issue, so delete in order.
        // weather_readings depends on locations (technically not FK enforced in current init.sql but logic implies it)
        // init.sql doesn't show FK constraints, so TRUNCATE should work or DELETE FROM.

        $conn->query("TRUNCATE TABLE weather_readings");
        $conn->query("DELETE FROM locations"); // DELETE to return count maybe, or TRUNCATE
        $conn->query("DELETE FROM apis");

        // Reset auto increments if needed, or just TRUNCATE everything if no FKs.
        $conn->query("TRUNCATE TABLE locations");
        $conn->query("TRUNCATE TABLE apis");

        $_SESSION['flash_message'] = "All data has been deleted.";
        $_SESSION['flash_type'] = 'success';
    }

    $conn->close();

    if ($redirect) {
        header("Location: index.php");
        exit;
    }
}

// Function to fetch readings with pagination
function get_readings($offset = 0, $limit = 10)
{
    $conn = get_db_connection();
    $sql = "
        SELECT r.*, l.name as location_name 
        FROM weather_readings r
        JOIN locations l ON r.location = l.name
        WHERE r.created_at >= NOW() - INTERVAL 1 DAY
        ORDER BY r.created_at DESC
        LIMIT ? OFFSET ?
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $limit, $offset);
    $stmt->execute();
    $result = $stmt->get_result();

    $readings = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $readings[] = $row;
        }
    }
    $stmt->close();
    $conn->close();

    return $readings;
}

// Handle AJAX Load More request
if (isset($_GET['action']) && $_GET['action'] === 'load_more') {
    $offset = isset($_GET['offset']) ? (int) $_GET['offset'] : 0;
    $limit = 10;
    $readings = get_readings($offset, $limit);

    // Check if there are more
    $conn = get_db_connection();
    $countSql = "SELECT COUNT(*) as cnt FROM weather_readings WHERE created_at >= NOW() - INTERVAL 1 DAY";
    $countRes = $conn->query($countSql);
    $total = $countRes->fetch_assoc()['cnt'];
    $conn->close();

    $hasMore = ($offset + count($readings)) < $total;

    // Render HTML
    ob_start();
    foreach ($readings as $reading) {
        // Reuse string interpolation or include partial. For simplicity, duplicating HTML logic here.
        ?>
        <div class="weather-card">
            <div class="location-name">
                <?php echo htmlspecialchars($reading['location_name']); ?>
            </div>
            <div class="weather-meta">
                <span>Source:
                    <?php echo htmlspecialchars($reading['source']); ?>
                </span>
                <span>
                    <?php echo htmlspecialchars($reading['date']); ?>
                </span>
            </div>
            <div class="weather-stats">
                <div class="temp">
                    <?php echo $reading['temperature_avg'] !== null ? round($reading['temperature_avg']) . '°C' : '--'; ?>
                </div>
                <div class="precip">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                        <path
                            d="M4.158 12.025a.5.5 0 0 1 .316.633l-.5 1.5a.5.5 0 0 1-.948-.316l.5-1.5a.5.5 0 0 1 .632-.317zm6 0a.5.5 0 0 1 .316.633l-.5 1.5a.5.5 0 0 1-.948-.316l.5-1.5a.5.5 0 0 1 .632-.317zm-3.5 1.5a.5.5 0 0 1 .316.633l-.5 1.5a.5.5 0 0 1-.948-.316l.5-1.5a.5.5 0 0 1 .632-.317zm6 0a.5.5 0 0 1 .316.633l-.5 1.5a.5.5 0 0 1-.948-.316l.5-1.5a.5.5 0 0 1 .632-.317zm.747-8.498a5.001 5.001 0 0 0-9.499-1.004A3.5 3.5 0 1 0 3.5 11H13a3 3 0 0 0 .405-5.973zM8.5 2a4 4 0 0 1 3.976 3.555.5.5 0 0 0 .5.445H13a2 2 0 0 1 0 4H3.5a2.5 2.5 0 1 1 .605-4.926.5.5 0 0 0 .596-.329A4.002 4.002 0 0 1 8.5 2z" />
                    </svg>
                    <?php echo $reading['precipitation_total'] !== null ? $reading['precipitation_total'] . 'mm' : '0mm'; ?>
                </div>
            </div>
        </div>
        <?php
    }
    $html = ob_get_clean();

    header('Content-Type: application/json');
    echo json_encode(['html' => $html, 'hasMore' => $hasMore]);
    exit;
}

// Initial Load
$readings = get_readings(0, 10);

// Determine initial hasMore
$conn = get_db_connection();
$countSql = "SELECT COUNT(*) as cnt FROM weather_readings WHERE created_at >= NOW() - INTERVAL 1 DAY";
$countRes = $conn->query($countSql);
$total = $countRes->fetch_assoc()['cnt'];
$conn->close();
$initialHasMore = count($readings) < $total;

include 'header.php';
?>

<main>
    <?php if ($message): ?>
        <div class="alert alert-<?php echo $msgType; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="weather-grid" id="weather-grid">
        <?php if (empty($readings)): ?>
            <p style="grid-column: 1/-1; text-align: center; color: var(--text-secondary);">
                No weather data available yet. Please wait for the fetcher to run.
            </p>
        <?php else: ?>
            <?php foreach ($readings as $reading): ?>
                <div class="weather-card">
                    <div class="location-name"><?php echo htmlspecialchars($reading['location_name']); ?></div>
                    <div class="weather-meta">
                        <span>Source: <?php echo htmlspecialchars($reading['source']); ?></span>
                        <span><?php echo htmlspecialchars($reading['date']); ?></span>
                    </div>
                    <div class="weather-stats">
                        <div class="temp">
                            <?php echo $reading['temperature_avg'] !== null ? round($reading['temperature_avg']) . '°C' : '--'; ?>
                        </div>
                        <div class="precip">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor"
                                viewBox="0 0 16 16">
                                <path
                                    d="M4.158 12.025a.5.5 0 0 1 .316.633l-.5 1.5a.5.5 0 0 1-.948-.316l.5-1.5a.5.5 0 0 1 .632-.317zm6 0a.5.5 0 0 1 .316.633l-.5 1.5a.5.5 0 0 1-.948-.316l.5-1.5a.5.5 0 0 1 .632-.317zm-3.5 1.5a.5.5 0 0 1 .316.633l-.5 1.5a.5.5 0 0 1-.948-.316l.5-1.5a.5.5 0 0 1 .632-.317zm6 0a.5.5 0 0 1 .316.633l-.5 1.5a.5.5 0 0 1-.948-.316l.5-1.5a.5.5 0 0 1 .632-.317zm.747-8.498a5.001 5.001 0 0 0-9.499-1.004A3.5 3.5 0 1 0 3.5 11H13a3 3 0 0 0 .405-5.973zM8.5 2a4 4 0 0 1 3.976 3.555.5.5 0 0 0 .5.445H13a2 2 0 0 1 0 4H3.5a2.5 2.5 0 1 1 .605-4.926.5.5 0 0 0 .596-.329A4.002 4.002 0 0 1 8.5 2z" />
                            </svg>
                            <?php echo $reading['precipitation_total'] !== null ? $reading['precipitation_total'] . 'mm' : '0mm'; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <?php if ($initialHasMore): ?>
        <div class="load-more-container">
            <button id="load-more" class="load-more-btn">Load More</button>
        </div>
    <?php endif; ?>

    <script>
        let offset = <?php echo count($readings); ?>;
        const loadMoreBtn = document.getElementById('load-more');
        const grid = document.getElementById('weather-grid');

        if (loadMoreBtn) {
            loadMoreBtn.addEventListener('click', function () {
                loadMoreBtn.innerText = 'Loading...';
                loadMoreBtn.disabled = true;

                fetch('index.php?action=load_more&offset=' + offset)
                    .then(response => response.json())
                    .then(data => {
                        grid.insertAdjacentHTML('beforeend', data.html);
                        offset += 10; // Or better, calculate based on returned items count if variable

                        if (!data.hasMore) {
                            loadMoreBtn.style.display = 'none';
                        } else {
                            loadMoreBtn.innerText = 'Load More';
                            loadMoreBtn.disabled = false;
                        }
                    })
                    .catch(err => {
                        console.error('Error loading more items:', err);
                        loadMoreBtn.innerText = 'Error - Try Again';
                        loadMoreBtn.disabled = false;
                    });
            });
        }
    </script>
</main>

<?php include 'footer.php'; ?>