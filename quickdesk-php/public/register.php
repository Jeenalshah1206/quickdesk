
<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';

if (current_user()) {
    redirect('/dashboard.php');
}

$pageTitle = 'Create Your Account';

$errors = [];
$name = '';
$email = '';
$studentId = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $name = trim((string)($_POST['name'] ?? ''));
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $studentId = trim((string)($_POST['student_id'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $passwordConfirm = (string)($_POST['password_confirm'] ?? '');

    // Validate form fields
    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        $errors[] = 'Name must contain 2 to 100 characters.';
    }

    if (
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($email) > 190
    ) {
        $errors[] = 'Please enter a valid email address.';
    }

    if (mb_strlen($studentId) > 40) {
        $errors[] = 'Student ID cannot exceed 40 characters.';
    }

    if (strlen($password) < 8) {
        $errors[] = 'Password must contain at least 8 characters.';
    }

    if ($password !== $passwordConfirm) {
        $errors[] = 'Passwords do not match. Please type the same password twice.';
    }

    if (!$errors) {
        try {
            $pdo = db();

            // Check whether email already exists
            $check = $pdo->prepare(
                'SELECT id FROM users WHERE email = ? LIMIT 1'
            );
            $check->execute([$email]);

            if ($check->fetch()) {
                $errors[] = 'This email is already registered. Please log in instead.';
            } elseif ($studentId !== '' && (function () use ($pdo, $studentId) {
                $s = $pdo->prepare('SELECT id FROM users WHERE student_id = ? LIMIT 1');
                $s->execute([$studentId]);
                return (bool)$s->fetch();
            })()) {
                $errors[] = 'This student ID is already registered. Please log in, or check the ID you entered.';
            } else {
                // Create account
                $stmt = $pdo->prepare(
                    'INSERT INTO users
                    (name, email, student_id, password_hash, role)
                    VALUES (?, ?, ?, ?, ?)'
                );

                $stmt->execute([
                    $name,
                    $email,
                    $studentId !== '' ? $studentId : null,
                    password_hash($password, PASSWORD_DEFAULT),
                    'student'
                ]);

                $userId = (int)$pdo->lastInsertId();

                session_regenerate_id(true);
                unset($_SESSION['csrf_token']);

                $_SESSION['user'] = [
                    'id' => $userId,
                    'name' => $name,
                    'email' => $email,
                    'role' => 'student'
                ];

                flash(
                    'success',
                    'Your account has been created successfully!'
                );

                intended_redirect('/dashboard.php');
            }
        } catch (Throwable $e) {
            error_log(
                'QuickDesk registration error: ' . $e->getMessage()
            );

            $errors[] =
                'Registration failed. Please check the database setup.';
        }
    }
}

require ROOT_PATH . '/includes/header.php';
?>

<section class="auth-layout">

    <div class="auth-aside">
        <div class="eyebrow">WELCOME TO QUICK DESK</div>

        <h1>
            Your campus day,
            <br>
            <em>under control.</em>
        </h1>

        <p>
            Create your account to book college services,
            receive a token, and track your queue easily.
        </p>

        <div class="aside-stat">
            <strong>01</strong>
            <span>Book a service in a few clicks</span>
        </div>

        <div class="aside-stat">
            <strong>02</strong>
            <span>Track your token and booking status</span>
        </div>
    </div>

    <div class="form-panel">
        <div class="eyebrow">LET'S GET STARTED</div>

        <h2>Create your account</h2>

        <p class="muted">
            Enter your details to get started.
        </p>

        <?php if (!empty($errors)): ?>
            <div class="flash error">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('/register.php')) ?>" class="form-stack">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e(csrf_token()) ?>"
            >

            <label>
                Full name
                <input
                    type="text"
                    name="name"
                    value="<?= e($name) ?>"
                    required
                    minlength="2"
                    maxlength="100"
                    autocomplete="name"
                    placeholder="Your full name"
                >
            </label>

            <label>
                College email
                <input
                    type="email"
                    name="email"
                    value="<?= e($email) ?>"
                    required
                    maxlength="190"
                    autocomplete="email"
                    placeholder="you@example.com"
                >
            </label>

            <label>
                Student ID
                <span class="optional">(optional)</span>
                <input
                    type="text"
                    name="student_id"
                    value="<?= e($studentId) ?>"
                    maxlength="40"
                    placeholder="Your scholar number"
                >
            </label>

            <label>
                Password
                <input
                    type="password"
                    name="password"
                    required
                    minlength="8"
                    autocomplete="new-password"
                    placeholder="At least 8 characters"
                >
            </label>

            <label>
                Confirm password
                <input
                    type="password"
                    name="password_confirm"
                    required
                    minlength="8"
                    autocomplete="new-password"
                    placeholder="Type the same password again"
                >
            </label>

            <button
                class="btn btn-dark btn-full"
                type="submit"
            >
                Create account <span>↗</span>
            </button>

        </form>

        <p class="form-bottom">
            Already registered?
            <a href="<?= e(url('/login.php')) ?>">Log in</a>
        </p>
    </div>

</section>

<?php require ROOT_PATH . '/includes/footer.php'; ?>
