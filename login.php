<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (is_logged_in()) redirect('dashboard.php');

$error = '';
$email = '';

if (is_post()) {
    $email    = strtolower(post('email'));
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    if (login_blocked()) {
        $error = 'Too many failed attempts. Please wait a few minutes and try again.';
    } else {
        $stmt = $pdo->prepare('SELECT user_id, full_name, password FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // Always run password_verify so response time does not reveal whether the email exists.
        $ok = password_verify($password, $user['password'] ?? DUMMY_HASH) && $user;

        if ($ok) {
            session_regenerate_id(true);
            unset($_SESSION['login_fail']);
            $_SESSION['user_id']   = (int)$user['user_id'];
            $_SESSION['full_name'] = $user['full_name'];
            if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
                $pdo->prepare('UPDATE users SET password = ? WHERE user_id = ?')
                    ->execute([password_hash($password, PASSWORD_DEFAULT), $user['user_id']]);
            }
            redirect('dashboard.php');
        }
        login_failed();
        $error = 'Incorrect email or password.';
    }
}

$pageTitle = 'Log in';
require __DIR__ . '/includes/auth_header.php';
?>
  <h1>Welcome back</h1>
  <p class="muted">Log in to your student workspace.</p>

  <?php if ($error): ?><div class="alert error" role="alert"><?= e($error) ?></div><?php endif; ?>

  <form method="post" class="form-stack" novalidate>
    <?= csrf_field() ?>
    <label>Email address
      <input type="email" name="email" required autocomplete="email" autofocus value="<?= e($email) ?>">
    </label>
    <label>Password
      <input type="password" name="password" required autocomplete="current-password">
    </label>
    <button type="submit" class="btn btn-primary full-width">Log in</button>
  </form>

  <p class="auth-switch">New to UniFlow? <a href="<?= url('register.php') ?>">Create an account</a></p>
<?php require __DIR__ . '/includes/auth_footer.php'; ?>
