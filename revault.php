<?php
session_start();
include "database/DB_connection.php";
include "database/app/Model/Task.php";
include "database/app/Model/User.php";

$text = "All Documents";


// Author formatting function: First M. Last, Suffix
if (!function_exists('display_author')) {
    function display_author(array $author): string {
        $name = $author['first'] ?? '';
        if (!empty($author['middle'])) {
            $name .= ' ' . strtoupper(mb_substr($author['middle'], 0, 1)) . '.';
        }
        $name .= ' ' . ($author['last'] ?? '');
        if (!empty($author['suffix'])) {
            $name .= ' ' . $author['suffix'];
        }
        return trim($name);
    }
}



// Capture filters from GET
$collegeFilter = isset($_GET['college']) ? trim($_GET['college']) : '';
$authorFilter = isset($_GET['author']) ? trim($_GET['author']) : '';
$yearFilter   = isset($_GET['year']) ? trim($_GET['year']) : '';
$searchTerm   = isset($_GET['search']) ? trim($_GET['search']) : '';
$page         = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit        = 5; // documents per page
$offset       = ($page - 1) * $limit;

// Pending documents
if (isset($_GET['doc_status']) && $_GET['doc_status'] === 'pending') {
    $text  = "Pending Documents";
    $tasks = get_all_pending_tasks($conn);
    $num_task = count($tasks);
} else {
    $tables = ['faculty_documents', 'student_document', 'collab_documents'];
    $union_queries = [];
    $params = [];

    foreach ($tables as $table) {
        $sql_part = "SELECT t.*, '$table' AS source_table FROM `$table` t LEFT JOIN stat s ON t.id = s.document_id LEFT JOIN library_document_choices ldc ON t.id = ldc.document_id LEFT JOIN registrar_document_choices rdc ON t.id = rdc.document_id WHERE t.is_archived = 0 AND (t.status = 1 OR (s.completed_date IS NOT NULL OR s.presented_date IS NOT NULL OR s.published_date IS NOT NULL OR s.utilized_date IS NOT NULL) OR ldc.choice = 'accepted' OR rdc.choice = 'accepted'";
        if ($table === 'student_document') {
            $sql_part .= " OR (EXISTS (SELECT 1 FROM document_approvals da_admin WHERE da_admin.pending_document_id = t.id AND da_admin.approver_role = 'admin' AND da_admin.status = 'accepted') AND EXISTS (SELECT 1 FROM document_approvals da_agri WHERE da_agri.pending_document_id = t.id AND da_agri.approver_role = 'agri_admin' AND da_agri.status = 'accepted'))";
        }
        $sql_part .= ")";
        $part_params = [];
        
        if (!empty($collegeFilter)) {
            $sql_part .= " AND t.description = ?";
            $part_params[] = $collegeFilter;
        }

        if (!empty($authorFilter)) {
    $sql_part .= " AND (
        JSON_UNQUOTE(JSON_EXTRACT(t.author, '$[*].first')) LIKE ? 
        OR JSON_UNQUOTE(JSON_EXTRACT(t.author, '$[*].last')) LIKE ?
    )";
    $part_params[] = "%$authorFilter%";
    $part_params[] = "%$authorFilter%";
}



        if (!empty($yearFilter)) {
    $sql_part .= " AND YEAR(accepted_date) = ?";
    $part_params[] = $yearFilter;
}

// Search term (title, files, author JSON, keywords)
    if (!empty($searchTerm)) {
        $sql_part .= " AND (
            title LIKE ? OR 
            files LIKE ? OR 
            JSON_UNQUOTE(JSON_EXTRACT(author, '$[*].first')) LIKE ? OR 
            JSON_UNQUOTE(JSON_EXTRACT(author, '$[*].last')) LIKE ? OR
            keywords LIKE ?
        )";
        $searchWildcard = "%$searchTerm%";
        $part_params[] = $searchWildcard; // title
        $part_params[] = $searchWildcard; // files
        $part_params[] = $searchWildcard; // author first
        $part_params[] = $searchWildcard; // author last
        $part_params[] = $searchWildcard; // keywords
    }

        $union_queries[] = "($sql_part)";
        $params = array_merge($params, $part_params);
    }

    $sql = implode(" UNION ALL ", $union_queries);
    $sql .= " ORDER BY accepted_date DESC";

    $stmt = $conn->prepare($sql);

    if ($stmt) {
        $stmt->execute($params);
        $tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        // Handle prepare error
        $tasks = [];
        // Optionally log error or display a message
    }
    $num_task = count($tasks);
    $pagedTasks = array_slice($tasks, $offset, $limit);

    if (!empty($searchTerm)) {
        $text = "Search Results for: " . htmlspecialchars($searchTerm);
    } elseif (!empty($collegeFilter) || !empty($authorFilter) || !empty($yearFilter)) {
        $text = "Filtered Documents";
    }
}
$totalPages = ceil($num_task / $limit);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>NEUST-Gabaldon ReVault</title>
<link href='https://unpkg.com/boxicons@2.0.9/css/boxicons.min.css' rel='stylesheet'>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link rel="stylesheet" href="database/css/style.css" />
<link rel="stylesheet" href="database/css/breadcrumbs.css">
<link rel="icon" type="image/png" href="neust_logo-1.png" />
<style>
.banner-content h1, .banner-content p {
    text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.5);
}
.floating-message {
    position: fixed;
    top: 85px;
    left: 50%;
    transform: translateX(-50%);
    background-color: #4CAF50;
    color: white;
    padding: 5px 15px;
    border-radius: 5px;
    z-index: 1000;
    opacity: 0;
    transition: opacity 0.5s ease-in-out, top 0.5s ease-in-out;
}
.floating-message.show {
    opacity: 1;
}
</style>
</head>
<body>
<?php
if (isset($_SESSION['signup_success'])) {
    echo '<div id="floating-message" class="floating-message">' . $_SESSION['signup_success'] . '</div>';
    unset($_SESSION['signup_success']);
}
?>

<input type="checkbox" id="checkbox">
<header class="header">
    <div class="logo-container">
       <img src="neust_logo-1.png" class="logo" alt="Logo">
        <h2 class="u-name">ReVault</h2>
    </div>
    <div class="spacer"></div>
    <div class="login-container">
        <button class="login-button"><b>Log In</b> <i class="fas fa-caret-down"></i></button>
        <div class="dropdown-login">
            <form method="POST" action="/Copy%20of%20Login_ReVault/database/app/loginscript.php">
                <?php if (!empty($_GET['error'])): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars(stripcslashes($_GET['error'])) ?></div>
                <?php endif; ?>
                <?php if (!empty($_GET['success'])): ?>
                    <div class="alert alert-success"><?= htmlspecialchars(stripcslashes($_GET['success'])) ?></div>
                <?php endif; ?>
                <input type="text" name="user_name" placeholder="Email" required autocomplete="username">
                <input type="password" name="password" placeholder="Password" required autocomplete="current-password">
                <div class="form-buttons">
                    <button type="submit" name="signIn" class="btn-login">Sign In</button>
                    <a href="signup.php" class="btn-signup">Sign Up</a>
                </div>
            </form>
        </div>
    </div>
</header>

<div class="banner-area">
    <div class="banner-content">
        <h1>NEUST-Gabaldon ReVault</h1>
        <p>Where Research Lives, Ideas Grow, and Knowledge is Shared — a center of academic excellence
             committed to fostering innovation, promoting
              scholarly inquiry, and preserving the intellectual heritage of NEUST.
               It is a place where ideas are cultivated, discoveries inspire progress,
                and every researcher contributes to building a future guided by
                 knowledge and purpose.</p>
        <button class="explore-button" id="explore-documents-button">Explore Documents</button>
    </div>
</div>

<div class="main-content-wrapper">
    <div class="container page-layout">
        <aside class="sidebar-area card">
            <h3>Filter By</h3>
            <form method="GET" action="revault.php" class="filter-form">
                <div class="form-group">
                    <label for="college-filter">College</label>
                    <select name="college" id="college-filter" class="form-control">
                        <option value="" <?= $collegeFilter === '' ? 'selected' : '' ?>>All</option>
                        <option value="College of Education" <?= $collegeFilter === 'College of Education' ? 'selected' : '' ?>>Education</option>
                        <option value="College of Information Technology" <?= $collegeFilter === 'College of Information Technology' ? 'selected' : '' ?>>Information & Communication Studies</option>
                        <option value="College of Hospitality Management" <?= $collegeFilter === 'College of Hospitality Management' ? 'selected' : '' ?>>Hotel Management</option>
                        <option value="College of Agriculture" <?= $collegeFilter === 'College of Agriculture' ? 'selected' : '' ?>>Agriculture</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="year-filter">Year</label>
                    <select name="year" id="year-filter" class="form-control">
                        <option value="" <?= $yearFilter === '' ? 'selected' : '' ?>>All</option>
                        <?php for ($y = date("Y"); $y >= 2000; $y--): ?>
                            <option value="<?= $y ?>" <?= $yearFilter == $y ? 'selected' : '' ?>><?= $y ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="author-filter">Author</label>
                    <input type="text" name="author" id="author-filter" class="form-control" placeholder="Enter author name" value="<?= htmlspecialchars($authorFilter) ?>">
                </div>
                <button type="submit" class="filter-button primary-button">Apply Filters</button>
            </form>
        </aside>

        <main class="content-area">
            <div class="search-container card">
                <form action="revault.php" method="GET" class="search-bar">
                    <input type="text" name="search" class="search-input form-control" placeholder="Search the repository..." value="<?= htmlspecialchars($searchTerm) ?>">
                    <button type="submit" class="search-button primary-button">Search</button>
                </form>
            </div>
            <h2 class="list-title section-title" id="documents-section"><?= $text ?> (<?= $num_task ?>)</h2>

            <?php if (!empty($tasks)): ?>
                <?php foreach ($pagedTasks as $task): ?>
                    <article class="doc-card card">
                        <h4 class="card-title">
                            <a href="view.php?id=<?= $task['id'] ?>&source_table=<?= $task['source_table'] ?>"><?= htmlspecialchars($task['title']) ?></a>
                        </h4>
                        <div class="card-meta">
                            <p><span class="meta-label">College:</span> <?= htmlspecialchars($task['description']) ?></p>
                            <?php
                            // Decode author JSON
                            $authorsRaw = json_decode($task['author'], true);
                            $authorNames = [];

                            if (json_last_error() === JSON_ERROR_NONE && is_array($authorsRaw)) {
                                foreach ($authorsRaw as $author) {
                                    if (is_array($author)) {
                                        $authorNames[] = display_author($author);
                                    } else {
                                        $authorNames[] = $author;
                                    }
                                }
                            } else {
                                $authorNames[] = $task['author'];
                            }
                            ?>
                            <p><span class="meta-label">Author(s):</span> <?= htmlspecialchars(implode(", ", $authorNames)) ?></p>
                            <p><span class="meta-label">Date:</span> <?= !empty($task['accepted_date']) ? date("M d, Y", strtotime($task['accepted_date'])) : 'N/A' ?></p>
                        </div>
                        <div class="card-actions">
                            <a href="view.php?id=<?= $task['id'] ?>&source_table=<?= $task['source_table'] ?>" class="action-link secondary-button">View Details</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="text-center no-documents-message">No documents found.</p>
            <?php endif; ?>

            <?php if ($totalPages > 1): ?>
                <nav class="pagination-nav">
                    <ul class="pagination-list">
                        <?php if ($page > 1): ?>
                            <li class="pagination-item">
                                <a class="pagination-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">Previous</a>
                            </li>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <li class="pagination-item <?= $i == $page ? 'active' : '' ?>">
                                <a class="pagination-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>

                        <?php if ($page < $totalPages): ?>
                            <li class="pagination-item">
                                <a class="pagination-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">Next</a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        </main>
    </div>
</div>
<footer class="site-footer">
  <div class="footer-container">
    <!-- Logo & Description -->
    <div class="footer-section footer-about">
      <img src="neust_logo-1.png" alt="NEUST Gabaldon Logo" class="footer-logo">
      <p>
        ReVault is the official research repository of 
        <strong>Nueva Ecija University of Science and Technology – Gabaldon Campus</strong>, 
        providing access to faculty and student research outputs, publications, and scholarly works.
      </p>
    </div>

    <!-- Quick Links -->
    <div class="footer-section footer-links">
      <h4>Quick Links</h4>
      <ul>
        <li><a href="revault.php">Home</a></li>
        <li><a href="https://neust.edu.ph/gabaldon-campus/">About NEUST Gabaldon</a></li>
      </ul>
    </div>

    <!-- Contact Info -->
    <div class="footer-section footer-contact">
      <h4>Contact Us</h4>
      <p>Address: NEUST Gabaldon Campus, Gabaldon, Nueva Ecija, Philippines</p>
      <p>Email: <a href="mailto:revaultgabaldon@gmail.com">revaultgabaldon@gmail.com</a></p>
      <p>Phone: (+63) 87 123 4567</p>
    </div>
  </div>

  <!-- Bottom Note -->
  <div class="footer-bottom">
    <p>&copy; <?= date("Y") ?> Nueva Ecija University of Science and Technology – Gabaldon Campus. All rights reserved.</p>
  </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function() {
  const loginButton = document.querySelector(".login-button");
  const loginDropdown = document.querySelector(".dropdown-login");

  loginButton.addEventListener("click", function(e) {
    e.stopPropagation();
    loginDropdown.classList.toggle("show");
  });

  document.addEventListener("click", function(e) {
    if (!loginDropdown.contains(e.target) && !loginButton.contains(e.target)) {
      loginDropdown.classList.remove("show");
    }
  });

  <?php if (isset($_GET['error'])): ?>
    loginDropdown.classList.add("show");
  <?php endif; ?>

  const floatingMessage = document.getElementById('floating-message');
  if (floatingMessage) {
    setTimeout(() => {
      floatingMessage.classList.add('show');
      setTimeout(() => {
        floatingMessage.classList.remove('show');
      }, 3000);
    }, 100);
    }
});

document.getElementById('explore-documents-button').addEventListener('click', function() {
    const targetElement = document.querySelector('.search-container');
    if (targetElement) {
        window.scrollTo({
            top: targetElement.offsetTop - 70, // Adjust for fixed header if any, or other spacing
            behavior: 'smooth'
        });
    }
});

// Scroll to search bar if filters or search term are applied
document.addEventListener("DOMContentLoaded", function() {
    const urlParams = new URLSearchParams(window.location.search);
    const collegeFilter = urlParams.get('college');
    const authorFilter = urlParams.get('author');
    const yearFilter = urlParams.get('year');
    const searchTerm = urlParams.get('search');

    if (collegeFilter || authorFilter || yearFilter || searchTerm) {
        const searchContainer = document.querySelector('.search-container');
        if (searchContainer) {
            window.scrollTo({
                top: searchContainer.offsetTop - 70, // Adjust for fixed header if any
                behavior: 'smooth'
            });
        }
    }
});
</script>
</body>
</html>
