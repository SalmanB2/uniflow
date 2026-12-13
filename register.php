<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (is_logged_in()) redirect('dashboard.php');

$error = '';
$name  = '';
$email = '';

if (is_post()) {
    $name     = post('full_name');
    $email    = strtolower(post('email'));
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirm  = is_string($_POST['confirm'] ?? null) ? $_POST['confirm'] : '';

    if ($name === '' || str_len($name) > 100) {
        $error = 'Enter your full name (up to 100 characters).';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
        $error = 'Enter a valid email address.';
    } elseif (strlen($password) < 8 || strlen($password) > 72) {
        $error = 'Your password must be between 8 and 72 characters.';
    } elseif ($password !== $confirm) {
        $error = 'The two passwords do not match.';
    } else {
        try {
            $pdo->prepare('INSERT INTO users (full_name, email, password) VALUES (?, ?, ?)')
                ->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);

            session_regenerate_id(true);                     // new session id first, then store the user
            $_SESSION['user_id']   = (int)$pdo->lastInsertId();
            $_SESSION['full_name'] = $name;
            flash('success', 'Welcome to UniFlow! Start by adding your courses.');
            redirect('dashboard.php');
        } catch (PDOException $e) {
            if ((int)($e->errorInfo[1] ?? 0) === 1062) {     // duplicate key = email already used
                $error = 'That email address is already registered. Try logging in instead.';
            } else {
                error_log('UniFlow register error: ' . $e->getMessage());
                $error = 'Something went wrong while creating your account. Please try again.';
            }
        }
    }
}

$pageTitle = 'Create account';
require __DIR__ . '/includes/auth_header.php';
?>
  <h1>Create your account</h1>
  <p class="muted">Start organizing your university life.</p>

  <?php if ($error): ?><div class="alert error" role="alert"><?= e($error) ?></div><?php endif; ?>

  <form method="post" class="form-stack" novalidate>
    <?= csrf_field() ?>
    <label>Full name
      <input type="text" name="full_name" required maxlength="100" autocomplete="name" autofocus value="<?= e($name) ?>">
    </label>
    <label>Email address
      <input type="email" name="email" required maxlength="150" autocomplete="email" value="<?= e($email) ?>">
    </label>
    <label>Password
      <input type="password" name="password" required minlength="8" maxlength="72" autocomplete="new-password" aria-describedby="pwHelp">
      <small id="pwHelp" class="muted">At least 8 characters.</small>
    </label>
    <label>Confirm password
      <input type="password" name="confirm" required minlength="8" maxlength="72" autocomplete="new-password">
    </label>
    <button type="submit" class="btn btn-primary full-width">Create account</button>
  </form>

  <p class="auth-switch">Already registered? <a href="<?= url('login.php') ?>">Log in</a></p>
<?php require __DIR__ . '/includes/auth_footer.php'; ?>
