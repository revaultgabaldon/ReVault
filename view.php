<?php
session_start();
include "database/DB_connection.php";
include "database/app/Model/Documents.php";

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    http_response_code(400);
    exit("Invalid document ID.");
}

$id = intval($_GET['id']);
$task = get_document_from_any_table($conn, $id);

if (!$task) {
    http_response_code(404);
    exit("Document not found.");
}

// ==========================
// Author helper functions
// ==========================

// Format author in APA style: Lastname, F. M., Suffix
function format_author_apa(array $author): string {
    $first  = trim($author['first'] ?? '');
    $middle = trim($author['middle'] ?? '');
    $last   = trim($author['last'] ?? '');
    $suffix = trim($author['suffix'] ?? '');

    // Build initials (E. M.)
    $initials = '';
    if ($first !== '') {
        $initials .= strtoupper(mb_substr($first, 0, 1)) . '.';
    }
    if ($middle !== '') {
        $initials .= ' ' . strtoupper(mb_substr($middle, 0, 1)) . '.';
    }

    // Lastname, F. M.
    $formatted = $last;
    if ($initials !== '') {
        $formatted .= ', ' . trim($initials);
    }

    // Suffix (e.g., Jr.)
    if ($suffix !== '') {
        $formatted .= ', ' . $suffix;
    }

    return $formatted;
}


// Display full author name: First M. Last, Suffix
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

// ==========================
// Decode authors from storage
// ==========================
$authorsArray = json_decode($task['author'], true);

$formattedAuthors = [];
$displayAuthors = [];

if (is_array($authorsArray)) {
    foreach ($authorsArray as $a) {
        if (!is_array($a)) continue; // skip invalid
        $formattedAuthors[] = format_author_apa($a);
        $displayAuthors[] = display_author($a);
    }
}

$displayAuthorsString = implode(', ', $displayAuthors);

// ==========================
// APA Citation generator
// ==========================
function generate_apa_citation($authors, $title, $description, $accepted_date) {
    $count = count($authors);
    if ($count === 0) return 'Unknown.';

    if ($count === 1) {
        $authorText = $authors[0];
    } elseif ($count === 2) {
        $authorText = $authors[0] . ' & ' . $authors[1];
    } elseif ($count <= 20) {
        $authorText = implode(', ', array_slice($authors, 0, -1)) . ', & ' . end($authors);
    } else {
        $authorText = implode(', ', array_slice($authors, 0, 19)) . ', ... ' . end($authors);
    }

    $year = !empty($accepted_date) ? date("Y", strtotime($accepted_date)) : 'n.d.';

    // APA: only first word + proper nouns capitalized
    $titleFormatted = ucfirst(strtolower($title));

    return "$authorText ($year). <em>$titleFormatted</em>. $description.";
}

$apaCitation = generate_apa_citation(
    $formattedAuthors,
    htmlspecialchars($task['title']),
    htmlspecialchars($task['description']),
    !empty($task['accepted_date']) ? $task['accepted_date'] : null
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title><?= htmlspecialchars($task['title']) ?> | ReVault</title>
  <link rel="icon" type="image/png" href="neust_logo-1.png" />
  <link href='https://unpkg.com/boxicons@2.0.9/css/boxicons.min.css' rel='stylesheet'>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <link rel="stylesheet" href="database/css/style.css" />
  <link rel="stylesheet" href="database/css/breadcrumbs.css">
  <link rel="stylesheet" href="database/css/modal.css">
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
        <a href="revault.php"><img src="neust_logo-1.png" class="logo" alt="Logo"></a>
        <h2 class="u-name"><a href="revault.php" style="text-decoration: none; color: inherit;">ReVault</a></h2>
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

<div class="document-view-page">
  <h1 class="research-title"><?= htmlspecialchars($task['title']) ?></h1>

  <div class="document-content-layout">
    <!-- Left Column: Main Academic Content -->
    <div class="main-academic-content">
      <div class="section-card abstract-section">
        <?php if (!empty($task['abstract'])): ?>
          <h4 class="section-title">Abstract</h4>
          <p class="abstract-text"><?= nl2br(htmlspecialchars($task['abstract'])) ?></p>
        <?php endif; ?>
      </div>

      <div class="section-card references-section mt-3">
        <h4 class="section-title">References</h4>
        <ol class="references-list">
        <?php
        if (!empty($task['reference'])) {
            $referencesArray = json_decode($task['reference'], true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($referencesArray)) {
                foreach ($referencesArray as $ref) {
                    echo '<li>' . htmlspecialchars($ref) . '</li>';
                }
            } else {
                echo '<li>' . nl2br(htmlspecialchars($task['reference'])) . '</li>';
            }
        } else {
            echo '<li>No references available.</li>';
        }
        ?>
        </ol>
      </div>
    </div>

    <!-- Right Column: Sidebar with Metadata and Preview -->
    <div class="sidebar-content">
      <div class="section-card metadata-section mb-3">
        <h4 class="section-title">Document Details</h4>
        <p class="metadata-item"><span class="metadata-label">Author:</span> <span class="metadata-value"><?= htmlspecialchars($displayAuthorsString) ?></span></p>
        <p class="metadata-item"><span class="metadata-label">College:</span> <span class="metadata-value"><?= htmlspecialchars($task['description']) ?></span></p>
        <p class="metadata-item"><span class="metadata-label">Date:</span> <span class="metadata-value"><?= !empty($task['accepted_date']) ? date("m-d-Y", strtotime($task['accepted_date'])) : 'N/A' ?></span></p>
      </div>

      <div class="section-card keywords-section mb-3">
        <h4 class="section-title">Keywords</h4>
        <p class="keywords-list">
          <?php
            if (!empty($task['keywords'])) {
                $keywordsArray = json_decode($task['keywords'], true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($keywordsArray)) {
                    echo htmlspecialchars(implode(", ", $keywordsArray));
                } else {
                    echo htmlspecialchars($task['keywords']);
                }
            } else {
                echo 'No keywords provided.';
            }
          ?>
        </p>
      </div>

      <div class="section-card citation-section mb-3">
        <h4 class="section-title">Citation (APA)</h4>
        <div class="d-flex align-items-center">
          <p id="citationText" class="citation-text mb-0 me-2"><?= $apaCitation ?></p>
          <button class="btn-copy-citation" onclick="copyCitation(this)">
              <i class="fas fa-copy"></i> Copy Citation
          </button>
        </div>
      </div>

      <div class="section-card preview-button-section mt-3">
        <button class="btn-show-preview">
          <i class="fas fa-eye"></i> Show Preview
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Preview Modal -->
<div id="previewModal" class="modal-overlay">
  <div class="modal-content-wrapper">
    <div class="custom-modal-header">
      <h5 class="custom-modal-title">
        <i class="fas fa-file-pdf me-2"></i> PDF Preview
      </h5>
      <div class="d-flex align-items-center gap-2">
        <a href="download.php?file=<?= urlencode($task['files']) ?>" class="custom-btn-success">
          <i class="fas fa-download"></i> Download PDF
        </a>
        <span class="close-modal-btn">&times;</span>
      </div>
    </div>
    <div class="custom-modal-body p-0">
      <iframe src="preview.php?id=<?= $task['id'] ?>" width="100%" height="600px" style="border: none;"></iframe>
    </div>
  </div>
</div>

<!-- Toast Notification -->
<div id="toast" class="toast-msg">Citation copied to clipboard!</div>

<script>
function copyCitation(button) {
  const citation = document.getElementById("citationText").innerText;
  navigator.clipboard.writeText(citation).then(() => {
    const originalText = button.innerHTML;
    button.innerHTML = '<i class="fas fa-check"></i> Copied!';
    button.classList.add('btn-copied'); // Add a class for styling if needed

    showToast(); // Show the toast notification

    setTimeout(() => {
      button.innerHTML = originalText;
      button.classList.remove('btn-copied');
    }, 2500); // Revert after 2.5 seconds
  });
}
function showToast() {
  const toast = document.getElementById("toast");
  toast.classList.add("show");
  setTimeout(() => {
    toast.classList.remove("show");
  }, 2500);
}

document.addEventListener("DOMContentLoaded", function() {
  console.log("DOM Content Loaded - view.php script running.");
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

  // Custom Modal Logic
  const previewModal = document.getElementById('previewModal');
  const btnShowPreview = document.querySelector('.btn-show-preview');
  const closeModalBtn = previewModal.querySelector('.close-modal-btn');

  btnShowPreview.addEventListener('click', function() {
    console.log("Show Preview button clicked!");
    previewModal.classList.add('is-active');
  });

  closeModalBtn.addEventListener('click', function() {
    previewModal.classList.remove('is-active');
  });

  // Close modal if clicked outside
  window.addEventListener('click', function(event) {
    if (event.target === previewModal) {
      previewModal.classList.remove('is-active');
    }
  });
});
</script>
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
</body>
</html>
