<?php
/**
 * User Profile - Modifica dati e password
 */

define('BASEPATH', dirname(__DIR__));
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';

// Richiede login
require_login('/login.php');

// Inizializza
$errors = [];
$success = null;
$password_success = null;

// Verifica se c'è un messaggio di successo dalla sessione o dal parametro GET
if (!empty($_SESSION['profile_update_success']) || isset($_GET['success'])) {
    $success = 'Profilo aggiornato con successo';
    unset($_SESSION['profile_update_success']);
}

// Carica dati utente
$user = get_current_user_data();
if (!$user) {
    header('Location: /login.php');
    exit;
}

// Gestione POST profilo
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['form_type']) && $_POST['form_type'] === 'profile') {
        // Raccolta dati
        $data = [
            'first_name' => trim($_POST['first_name'] ?? ''),
            'last_name' => trim($_POST['last_name'] ?? ''),
            'phone' => trim($_POST['phone'] ?? ''),
            'address' => trim($_POST['address'] ?? ''),
            'city' => trim($_POST['city'] ?? ''),
            'postal_code' => trim($_POST['postal_code'] ?? ''),
            'country' => trim($_POST['country'] ?? ''),
            'email' => trim(strtolower($_POST['email'] ?? $user['email'])),
        ];

        if ($data['first_name'] === '' || $data['last_name'] === '') {
            $errors[] = 'Nome e cognome sono obbligatori';
        }
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Email non valida';
        }

        if (empty($errors)) {
            // Aggiorna profilo (email inclusa)
            $update = [
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'phone' => $data['phone'],
                'address' => $data['address'],
                'city' => $data['city'],
                'postal_code' => $data['postal_code'],
                'country' => $data['country'],
                'email' => $data['email'],
            ];

            if (update_logged_in_user($update)) {
                $_SESSION['profile_update_success'] = true;
                header('Location: dashboard.php?profile_updated=1');
                exit;
            } else {
                $errors[] = 'Errore durante l\'aggiornamento del profilo';
            }
        }
    }

    // Gestione cambio password
    if (isset($_POST['form_type']) && $_POST['form_type'] === 'password') {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if ($new_password === '' || strlen($new_password) < 6) {
            $errors[] = 'La nuova password deve avere almeno 6 caratteri';
        } elseif ($new_password !== $confirm_password) {
            $errors[] = 'Le password non coincidono';
        } else {
            if (change_password($current_password, $new_password)) {
                $password_success = 'Password aggiornata con successo';
            } else {
                $errors[] = 'Password attuale non corretta';
            }
        }
    }
}

$page_title = 'Il mio profilo - ' . APP_NAME;
include BASEPATH . '/public/templates/header.php';
?>

<style>
.profile-container { max-width: 820px; margin: 180px auto 32px; padding: 0 16px; }
.section-card { background: #fff; border-radius: 16px; padding: 24px; box-shadow: 0 10px 30px rgba(0,0,0,0.06); margin-bottom: 20px; }
.section-title { font-family: 'Playfair Display', serif; font-size: 1.6rem; margin: 0 0 12px; font-weight: 400; }
.row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
.row.single { grid-template-columns: 1fr; }
.field { display: flex; flex-direction: column; gap: 6px; }
.field label { color: #666; font-size: 0.9rem; }
.field input { border: 1px solid #e5e7eb; border-radius: 10px; padding: 12px 14px; font-size: 0.95rem; }
.actions { display: flex; gap: 12px; justify-content: flex-end; margin-top: 10px; }
.btn { border: 0; border-radius: 10px; padding: 12px 18px; cursor: pointer; font-weight: 600; }
.btn-primary { background: #C9A961; color: #fff; }
.btn-secondary { background: #f3f4f6; color: #111827; }
.alert { border-radius: 10px; padding: 12px 14px; margin-bottom: 16px; }
.alert-success { background: #ecfdf5; border: 1px solid #10B981; color: #065f46; }
.alert-error { background: #fef2f2; border: 1px solid #ef4444; color: #7f1d1d; }
@media (max-width: 768px) { 
  .row { grid-template-columns: 1fr; }
  .profile-container { margin-top: 80px !important; }
  .btn { font-size: 0.85rem; padding: 10px 14px; }
}
@media (max-width: 480px) { 
  .profile-container { margin-top: 70px !important; }
  .btn { font-size: 0.8rem; padding: 9px 12px; }
}
</style>

<div class="profile-container">
  <?php if ($success): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
  <?php endif; ?>
  <?php if ($password_success): ?>
    <div class="alert alert-success"><?= htmlspecialchars($password_success) ?></div>
  <?php endif; ?>
  <?php if (!empty($errors)): ?>
    <div class="alert alert-error">
      <?php foreach ($errors as $e): ?>
        <div><?= htmlspecialchars($e) ?></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <form method="post" class="section-card">
    <h2 class="section-title">Dati personali</h2>
    <input type="hidden" name="form_type" value="profile" />
    <div class="row">
      <div class="field">
        <label>Nome</label>
        <input name="first_name" value="<?= htmlspecialchars($user['first_name'] ?? '') ?>" required />
      </div>
      <div class="field">
        <label>Cognome</label>
        <input name="last_name" value="<?= htmlspecialchars($user['last_name'] ?? '') ?>" required />
      </div>
    </div>
    <div class="row">
      <div class="field">
        <label>Email</label>
        <input type="email" name="email" value="<?= htmlspecialchars($user['email'] ?? '') ?>" required />
      </div>
      <div class="field">
        <label>Telefono</label>
        <input name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" />
      </div>
    </div>
    <div class="row single">
      <div class="field">
        <label>Indirizzo</label>
        <input name="address" value="<?= htmlspecialchars($user['address'] ?? '') ?>" />
      </div>
    </div>
    <div class="row">
      <div class="field">
        <label>Città</label>
        <input name="city" value="<?= htmlspecialchars($user['city'] ?? '') ?>" />
      </div>
      <div class="field">
        <label>CAP</label>
        <input name="postal_code" value="<?= htmlspecialchars($user['postal_code'] ?? '') ?>" />
      </div>
    </div>
    <div class="row single">
      <div class="field">
        <label>Paese</label>
        <input name="country" value="<?= htmlspecialchars($user['country'] ?? '') ?>" />
      </div>
    </div>
    <div class="actions">
      <button type="submit" class="btn btn-primary">Salva profilo</button>
    </div>
  </form>

  <form method="post" class="section-card">
    <h2 class="section-title">Cambia password</h2>
    <input type="hidden" name="form_type" value="password" />
    <div class="row">
      <div class="field">
        <label>Password attuale</label>
        <input type="password" name="current_password" required />
      </div>
      <div class="field">
        <label>Nuova password</label>
        <input type="password" name="new_password" minlength="6" required />
      </div>
    </div>
    <div class="row single">
      <div class="field">
        <label>Conferma nuova password</label>
        <input type="password" name="confirm_password" minlength="6" required />
      </div>
    </div>
    <div class="actions">
      <button type="submit" class="btn btn-secondary">Aggiorna password</button>
    </div>
  </form>
</div>

<?php include BASEPATH . '/public/templates/footer.php'; ?>


