<?php
session_start();
include "database/DB_connection.php";
include "database/app/Model/User.php";
include "database/app/Model/Notification.php";

$error = '';
$success = '';

if (isset($_POST['signup'])) {

    function validate_input($data) {
        return htmlspecialchars(stripslashes(trim($data)));
    }

    $last_name      = validate_input($_POST['last_name']);
    $first_name     = validate_input($_POST['first_name']);
    $middle_initial = validate_input($_POST['middle_initial']);
    $suffix         = validate_input($_POST['suffix']);
    $username       = validate_input($_POST['email']); // email as username
    $role           = strtolower(validate_input($_POST['role']));
    $academic_rank  = validate_input($_POST['academic_rank']);
    $password       = $_POST['password'];
    $confirm_pass   = $_POST['confirm_password'];

    if ($password !== $confirm_pass) {
        $error = "Passwords do not match.";
    } else {
        // Check duplicate username/email
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->rowCount() > 0) {
            $error = "This email is already registered.";
        } else {

            // Handle profile picture
            $upload_dir = __DIR__ . "/upload/";
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            $pfp_path = "user.png"; // default
            if (!empty($_FILES['pfp']['name'])) {
                $file_name = time() . "_" . basename($_FILES['pfp']['name']);
                $target_file = $upload_dir . $file_name;
                if (move_uploaded_file($_FILES['pfp']['tmp_name'], $target_file)) {
                    $pfp_path = $file_name;
                }
            }

            // Prepare user data
            $data = [
                'username'       => $username,
                'password'       => $password, // secure hash
                'role'           => $role,
                'academic_rank'  => $academic_rank ?: null,
                'pfp'            => $pfp_path,
                'first_name'     => $first_name,
                'middle_initial' => $middle_initial ?: null,
                'last_name'      => $last_name,
                'suffix'         => $suffix ?: null,
                'status'         => 'pending',
                'user_id'        => rand(10000, 99999)
            ];

            try {
                $user_id = insert_user($conn, $data);

                // Notify all admins
                // Notify all admins
                $admin_stmt = $conn->prepare("SELECT id FROM users WHERE role='admin'");
                $admin_stmt->execute();
                $admins = $admin_stmt->fetchAll(PDO::FETCH_ASSOC);

                foreach ($admins as $admin) {
                    // Only send notification to general admins if the new user's role is NOT agri_faculty
                    if ($role !== 'agri_faculty') {
                        insert_notification(
                            $conn,
                            "New user signup request: {$last_name}, {$first_name} ({$role})",
                            $admin['id'],
                            "account_request",
                            $user_id
                        );
                    }
                }

                // If agri_faculty, also notify agri_admins
                if ($role === 'agri_faculty') {
                    $agri_admin_stmt = $conn->prepare("SELECT id FROM users WHERE role='agri_admin'");
                    $agri_admin_stmt->execute();
                    $agri_admins = $agri_admin_stmt->fetchAll(PDO::FETCH_ASSOC);

                    foreach ($agri_admins as $agri_admin) {
                        insert_notification(
                            $conn,
                            "New Agri Faculty signup request: {$last_name}, {$first_name}",
                            $agri_admin['id'],
                            "account_request",
                            $user_id
                        );
                    }
                }

                $_SESSION['signup_success'] = "Account Created. Waiting for Approval.";
                header("Location: revault.php");
                exit();

            } catch (PDOException $e) {
                $error = "Error creating account: " . $e->getMessage();
            }
        }
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Sign Up - ReVault</title>
    <link href='https://unpkg.com/boxicons@2.0.9/css/boxicons.min.css' rel='stylesheet'>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="database/css/style.css" />
    <link rel="stylesheet" href="database/css/breadcrumbs.css">
    <link rel="icon" type="image/png" href="neust_logo-1.png" />
    <link rel="stylesheet" href="signup.css" />
    <script src="https://kit.fontawesome.com/a2e0e6ad54.js" crossorigin="anonymous"></script>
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
        <a href="revault.php" class="logo-link">
           <img src="neust_logo-1.png" class="logo" alt="Logo">
            <h2 class="u-name">ReVault</h2>
        </a>
    </div>
</header>

<section class="signup-section">
    <div class="signup-container">
        <h2><b>ReVault SignUp</b></h2>
        <p>Please enter your details</p>

        <?php if (!empty($error)): ?>
            <div class="error"><?= $error ?></div>
        <?php elseif (!empty($success)): ?>
            <div class="success"><?= $success ?></div>
        <?php endif; ?>

        <?php if (empty($success)): // hide form after successful signup ?>
        <form action="" method="POST" enctype="multipart/form-data">
            <!-- Name Fields -->
            <div class="form-row form-row-4">
               
                <div class="form-group">
                    <label for="first_name">First Name</label>
                    <input type="text" name="first_name" id="first_name">
                    <span class="error-message" id="first_name-error"></span>
                </div>
                 <div class="form-group">
                    <label for="last_name">Last Name</label>
                    <input type="text" name="last_name" id="last_name">
                    <span class="error-message" id="last_name-error"></span>
                </div>
                <div class="form-group">
                    <label for="middle_initial">Middle Initial</label>
                    <input type="text" name="middle_initial" id="middle_initial" maxlength="1">
                </div>
                <div class="form-group">
                    <label for="suffix">Suffix</label>
                    <input type="text" name="suffix" id="suffix" placeholder="e.g. Jr., III">
                </div>
            </div>

            <!-- Email -->
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" name="email" id="email">
                <span class="error-message" id="email-error"></span>
            </div>

            <!-- Role -->
            <div class="form-group">
                <label for="role">Role</label>
                <select name="role" id="role">
                    <option value="" disabled selected>Select role</option>
                    <option value="faculty">Gabaldon Faculty</option>
                    <option value="agri_faculty">Agriculture Faculty</option>
                </select>
                <span class="error-message" id="role-error"></span>
            </div>

            <!-- Academic Rank -->
            <div class="form-group">
                <label for="academic_rank">Academic Rank</label>
                <select name="academic_rank" id="academic_rank">
                    <option value="" disabled selected>Select Academic Rank</option>
                    <option value="LOHB">LOHB</option>
                    <option value="Instructor I">Instructor I</option>
                    <option value="Instructor II">Instructor II</option>
                    <option value="Instructor III">Instructor III</option>
                    <option value="Assistant Professor I">Assistant Professor I</option>
                    <option value="Assistant Professor II">Assistant Professor II</option>
                    <option value="Assistant Professor III">Assistant Professor III</option>
                    <option value="Assistant Professor IV">Assistant Professor IV</option>
                    <option value="Associate Professor I">Associate Professor I</option>
                    <option value="Associate Professor II">Associate Professor II</option>
                    <option value="Associate Professor III">Associate Professor III</option>
                    <option value="Associate Professor IV">Associate Professor IV</option>
                    <option value="Associate Professor V">Associate Professor V</option>
                    <option value="Professor I">Professor I</option>
                    <option value="Professor II">Professor II</option>
                    <option value="Professor III">Professor III</option>
                    <option value="Professor IV">Professor IV</option>
                    <option value="Professor V">Professor V</option>
                    <option value="Professor VI">Professor VI</option>
                    <option value="University Professor">University Professor</option>
                </select>
                <span class="error-message" id="academic_rank-error"></span>
            </div>

            <!-- Password -->
            <div class="form-row">
                <div class="form-group password-group">
                    <label for="password">Password</label>
                    <input type="password" name="password" id="password">
                    <i class="fas fa-eye toggle-password" onclick="togglePassword('password', this)"></i>
                    <div id="password-error" class="password-validation-error"></div>
                    <span class="error-message" id="password-field-error"></span>
                </div>
                <div class="form-group password-group">
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" name="confirm_password" id="confirm_password">
                    <i class="fas fa-eye toggle-password" onclick="togglePassword('confirm_password', this)"></i>
                    <div id="confirm-password-error" class="password-validation-error"></div>
                    <span class="error-message" id="confirm_password-field-error"></span>
                </div>
            </div>

            <!-- Profile Picture -->
            <div class="form-group">
                <label for="pfp">Profile Picture</label>
                <input type="file" name="pfp" id="pfp" accept="image/*" onchange="previewImage(event)">
                <div class="pfp-preview">
                    <img id="preview-img" src="upload/user.png" alt="Preview">
                </div>
            </div>

            <div class="form-group checkbox-group">
                <input type="checkbox" id="agree_terms" name="agree_terms">
                <label for="agree_terms">I agree to the <a href="#" onclick="showTermsModal(event)">Terms and Conditions & Intellectual Rights</a></label>
            </div>
            <button type="submit" name="signup" class="btn-signup" id="signup_button">Sign Up</button>
        </form>
        <?php endif; ?>
    </div>
</section>

<!-- Terms and Conditions Modal -->
<div id="termsModal" class="modal">
    <div class="modal-content">
        <span class="close-button" onclick="closeTermsModal()">&times;</span>
        <h3>Terms and Conditions & Intellectual Rights</h3>
        <p>By signing up for ReVault, you agree to the following terms and conditions:</p>
        <ul>
            <li>All research papers, documents, and other materials uploaded to ReVault are the intellectual property of their respective authors and/or the university.</li>
            <li>Users are responsible for ensuring that they have the necessary rights and permissions to upload any content to the repository.</li>
            <li>Content uploaded to ReVault is intended for academic and research purposes only. Unauthorized distribution, reproduction, or commercial use of any material from this repository is strictly prohibited.</li>
            <li>ReVault reserves the right to review, approve, or reject any uploaded content to ensure compliance with academic standards and intellectual property laws.</li>
            <li>Users agree not to upload any content that is illegal, defamatory, obscene, or infringes upon the rights of others.</li>
            <li>The university and ReVault are not responsible for any misuse of the uploaded content by third parties.</li>
            <li>By proceeding, you acknowledge that you have read, understood, and agree to abide by these terms and conditions.</li>
        </ul>
        <button class="btn-close-modal" onclick="closeTermsModal()">Close</button>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
  const floatingMessage = document.getElementById('floating-message');
  if (floatingMessage) {
    setTimeout(() => {
      floatingMessage.classList.add('show');
      setTimeout(() => {
        floatingMessage.classList.remove('show');
      }, 3000);
    }, 100);
  }

  const agreeTermsCheckbox = document.getElementById('agree_terms');
  const signupButton = document.getElementById('signup_button');

  // Add event listener to the button for click
  signupButton.addEventListener('click', function(event) {
    if (!agreeTermsCheckbox.checked) {
      event.preventDefault(); // Prevent form submission
      alert("You must agree to the Terms and Conditions & Intellectual Rights to sign up.");
    }
  });

    const passwordInput = document.getElementById('password');
    const confirmPasswordInput = document.getElementById('confirm_password');
    const passwordError = document.getElementById('password-error'); // For password validation rules
    const confirmPasswordError = document.getElementById('confirm-password-error'); // For password match

    // Field-specific error messages
    const fieldErrors = {
        'last_name': document.getElementById('last_name-error'),
        'first_name': document.getElementById('first_name-error'),
        'email': document.getElementById('email-error'),
        'role': document.getElementById('role-error'),
        'academic_rank': document.getElementById('academic_rank-error'),
        'password': document.getElementById('password-field-error'), // For empty password field
        'confirm_password': document.getElementById('confirm_password-field-error') // For empty confirm password field
    };

    const requiredFields = [
        { id: 'last_name', message: 'Last Name is required.' },
        { id: 'first_name', message: 'First Name is required.' },
        { id: 'email', message: 'Email Address is required.' },
        { id: 'role', message: 'Role is required.' },
        { id: 'academic_rank', message: 'Academic Rank is required.' },
        { id: 'password', message: 'Password is required.' },
        { id: 'confirm_password', message: 'Confirm Password is required.' }
    ];

    function showFieldError(fieldId, message) {
        const errorSpan = fieldErrors[fieldId];
        if (errorSpan) {
            errorSpan.textContent = message;
            errorSpan.classList.add('show');
            document.getElementById(fieldId).classList.add('input-error'); // Optional: add a class to input for styling
        }
    }

    function hideFieldError(fieldId) {
        const errorSpan = fieldErrors[fieldId];
        if (errorSpan) {
            errorSpan.textContent = '';
            errorSpan.classList.remove('show');
            document.getElementById(fieldId).classList.remove('input-error');
        }
    }

    function validatePasswordRules() {
        const password = passwordInput.value;
        let messages = [];

        if (password.length < 8) {
            messages.push("Password must be at least 8 characters long.");
        }
        if (!/[0-9]/.test(password)) {
            messages.push("Password must contain at least one number.");
        }
        if (!/[^a-zA-Z0-9]/.test(password)) {
            messages.push("Password must contain at least one special character.");
        }

        if (messages.length > 0) {
            passwordError.innerHTML = messages.join('<br>');
            passwordError.style.display = 'block';
            return false;
        } else {
            passwordError.style.display = 'none';
            return true;
        }
    }

    function validateConfirmPasswordMatch() {
        const password = passwordInput.value;
        const confirmPassword = confirmPasswordInput.value;

        if (password !== confirmPassword) {
            confirmPasswordError.textContent = "Passwords do not match.";
            confirmPasswordError.style.display = 'block';
            return false;
        } else {
            confirmPasswordError.style.display = 'none';
            return true;
        }
    }

    // Add input event listeners to hide errors as user types
    requiredFields.forEach(field => {
        const inputElement = document.getElementById(field.id);
        if (inputElement) {
            inputElement.addEventListener('input', () => hideFieldError(field.id));
            if (field.id === 'password') {
                inputElement.addEventListener('input', validatePasswordRules);
                inputElement.addEventListener('input', validateConfirmPasswordMatch);
            }
            if (field.id === 'confirm_password') {
                inputElement.addEventListener('input', validateConfirmPasswordMatch);
            }
        }
    });


    signupButton.addEventListener('click', function(event) {
        let firstInvalidField = null;
        let formIsValid = true;

        // Clear all previous field errors
        Object.keys(fieldErrors).forEach(fieldId => hideFieldError(fieldId));
        passwordError.style.display = 'none';
        confirmPasswordError.style.display = 'none';


        // Validate required fields
        for (const field of requiredFields) {
            const inputElement = document.getElementById(field.id);
            let value = inputElement.value;

            // For select elements, check if the selected option has a value
            if (inputElement.tagName === 'SELECT' && inputElement.value === '') {
                value = ''; // Treat as empty if default "Select role/rank" is chosen
            }

            if (value.trim() === '') {
                showFieldError(field.id, field.message);
                formIsValid = false;
                if (!firstInvalidField) {
                    firstInvalidField = inputElement;
                }
            } else {
                hideFieldError(field.id);
            }
        }

        // Validate password rules
        const isPasswordRulesValid = validatePasswordRules();
        if (!isPasswordRulesValid) {
            formIsValid = false;
            if (!firstInvalidField) {
                firstInvalidField = passwordInput;
            }
        }

        // Validate confirm password match
        const isConfirmPasswordMatchValid = validateConfirmPasswordMatch();
        if (!isConfirmPasswordMatchValid) {
            formIsValid = false;
            if (!firstInvalidField) {
                firstInvalidField = confirmPasswordInput;
            }
        }

        // Validate terms and conditions checkbox
        const agreeTermsCheckbox = document.getElementById('agree_terms');
        if (!agreeTermsCheckbox.checked) {
            alert("You must agree to the Terms and Conditions & Intellectual Rights to sign up.");
            formIsValid = false;
            if (!firstInvalidField) {
                firstInvalidField = agreeTermsCheckbox;
            }
        }

        if (!formIsValid) {
            event.preventDefault(); // Prevent form submission
            if (firstInvalidField) {
                firstInvalidField.scrollIntoView({ behavior: 'smooth', block: 'start' }); // Changed to 'start' to scroll to the top of the field
                firstInvalidField.focus();
            }
        }
    });
});

function showTermsModal(event) {
    event.preventDefault(); // Prevent default link behavior
    document.getElementById('termsModal').style.display = 'block';
}

function closeTermsModal() {
    document.getElementById('termsModal').style.display = 'none';
}
</script>

<script>
function togglePassword(id, icon) {
    const input = document.getElementById(id);
    if (input.type === "password") {
        input.type = "text";
        icon.classList.replace("fa-eye", "fa-eye-slash");
    } else {
        input.type = "password";
        icon.classList.replace("fa-eye-slash", "fa-eye");
    }
}

function previewImage(event) {
    const input = event.target;
    const output = document.getElementById('preview-img');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            output.src = e.target.result;
        };
        reader.readAsDataURL(input.files[0]);
    } else {
        output.src = 'upload/user.png';
    }
}
</script>
</body>
</html>
