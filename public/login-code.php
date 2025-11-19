<?php
/**
 * Pagina Login con Codice (OTP)
 */

define('BASEPATH', dirname(__DIR__));
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';

if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

$page_title = 'Accedi con Codice - ' . APP_NAME;
include BASEPATH . '/public/templates/header.php';
?>

<section class="login-section">
  <div class="login-container" style="max-width:560px;margin:0 auto;">
    <div class="login-header">
      <h1 class="login-title">Accedi con Codice</h1>
      <p class="login-subtitle">Ricevi un codice via email e usalo per accedere in modo sicuro.</p>
    </div>

    <div id="magicError" class="alert alert-error" style="display:none;margin-top:10px;"></div>
    <div id="magicSuccess" class="alert alert-success" style="display:none;margin-top:10px;"></div>

    <div id="stepEmail" class="card" style="padding:20px;border-radius:12px;border:1px solid #eee;background:#fff;">
      <label for="magicEmail" class="form-label">Email</label>
      <input type="email" id="magicEmail" class="form-control" placeholder="Inserisci la tua email">
      <button id="sendCodeBtn" class="login-btn" type="button" style="margin-top:12px;">
        Invia codice
      </button>
      <div style="margin-top:10px;text-align:center;">
        <a href="login.php" class="login-link">Preferisci usare la password?</a>
      </div>
    </div>

    <div id="stepCode" class="card" style="display:none;padding:20px;border-radius:12px;border:1px solid #eee;background:#fff;">
      <p style="margin:0 0 10px 0;color:#666;">Abbiamo inviato un codice a <strong id="confirmEmail"></strong></p>
      <label class="form-label">Inserisci il codice a 6 cifre</label>
      <div class="otp-row" id="otpRow" style="display:flex; gap:10px; justify-content:center;margin:8px 0 12px;">
        <input class="otp-input" type="text" inputmode="numeric" maxlength="1" aria-label="Codice 1" style="width:48px;height:52px;text-align:center;font-size:22px;border:2px solid #ddd;border-radius:8px;" />
        <input class="otp-input" type="text" inputmode="numeric" maxlength="1" aria-label="Codice 2" style="width:48px;height:52px;text-align:center;font-size:22px;border:2px solid #ddd;border-radius:8px;" />
        <input class="otp-input" type="text" inputmode="numeric" maxlength="1" aria-label="Codice 3" style="width:48px;height:52px;text-align:center;font-size:22px;border:2px solid #ddd;border-radius:8px;" />
        <input class="otp-input" type="text" inputmode="numeric" maxlength="1" aria-label="Codice 4" style="width:48px;height:52px;text-align:center;font-size:22px;border:2px solid #ddd;border-radius:8px;" />
        <input class="otp-input" type="text" inputmode="numeric" maxlength="1" aria-label="Codice 5" style="width:48px;height:52px;text-align:center;font-size:22px;border:2px solid #ddd;border-radius:8px;" />
        <input class="otp-input" type="text" inputmode="numeric" maxlength="1" aria-label="Codice 6" style="width:48px;height:52px;text-align:center;font-size:22px;border:2px solid #ddd;border-radius:8px;" />
      </div>
      <button id="verifyCodeBtn" class="login-btn" type="button">Verifica e accedi</button>
      <div style="display:flex;align-items:center;gap:12px;justify-content:center;margin-top:10px;">
        <button id="resendBtn" class="login-btn" type="button" disabled style="opacity:.7;">Reinvia codice (60s)</button>
        <a href="#" id="changeEmail" class="login-link">Cambia email</a>
      </div>
    </div>
  </div>
</section>

<?php include BASEPATH . '/public/templates/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
  const stepEmail = document.getElementById('stepEmail');
  const stepCode = document.getElementById('stepCode');
  const magicEmail = document.getElementById('magicEmail');
  const confirmEmail = document.getElementById('confirmEmail');
  const sendCodeBtn = document.getElementById('sendCodeBtn');
  const verifyCodeBtn = document.getElementById('verifyCodeBtn');
  const resendBtn = document.getElementById('resendBtn');
  const changeEmail = document.getElementById('changeEmail');
  const magicError = document.getElementById('magicError');
  const magicSuccess = document.getElementById('magicSuccess');
  const otpInputs = Array.from(document.querySelectorAll('.otp-input'));

  function showError(msg){ magicError.textContent = msg; magicError.style.display = 'block'; magicSuccess.style.display = 'none'; }
  function showSuccess(msg){ magicSuccess.textContent = msg; magicSuccess.style.display = 'block'; magicError.style.display = 'none'; }
  function combineOtp(){ return otpInputs.map(i => i.value.trim()).join(''); }
  function clearOtp(){ otpInputs.forEach(i => i.value = ''); }
  function focusFirst(){ const i = otpInputs.find(x => !x.value); (i||otpInputs[0]).focus(); }
  function startResendCountdown(sec){
    let left = sec;
    resendBtn.disabled = true; resendBtn.style.opacity = .7;
    resendBtn.textContent = `Reinvia codice (${left}s)`;
    const t = setInterval(() => {
      left -= 1;
      resendBtn.textContent = `Reinvia codice (${left}s)`;
      if (left <= 0) { clearInterval(t); resendBtn.disabled = false; resendBtn.style.opacity = 1; resendBtn.textContent = 'Reinvia codice'; }
    }, 1000);
  }

  sendCodeBtn.addEventListener('click', async () => {
    const email = magicEmail.value.trim();
    if (!email) { showError('Inserisci una email valida'); return; }
    try {
      const form = new FormData(); form.append('email', email);
      const res = await fetch('api/request-login-code.php', { method: 'POST', body: form });
      const json = await res.json();
      if (!json.success) { showError(json.error || 'Errore invio codice'); return; }
      showSuccess('Codice inviato. Controlla la tua email.');
      stepEmail.style.display = 'none';
      stepCode.style.display = 'block';
      confirmEmail.textContent = email;
      clearOtp(); focusFirst(); startResendCountdown(60);
    } catch (e) { showError('Errore di rete'); }
  });

  verifyCodeBtn.addEventListener('click', async () => {
    const email = confirmEmail.textContent;
    const code = combineOtp();
    if (!/^[0-9]{6}$/.test(code)) { showError('Inserisci un codice valido a 6 cifre'); return; }
    try {
      const form = new FormData();
      form.append('email', email);
      form.append('code', code);
      const res = await fetch('api/verify-login-code.php', { method: 'POST', body: form });
      const json = await res.json();
      if (!json.success) { showError(json.error || 'Codice non valido'); return; }
      showSuccess('Accesso effettuato. Reindirizzamento...');
      window.location.href = json.redirect || 'dashboard.php';
    } catch (e) { showError('Errore di rete'); }
  });

  resendBtn.addEventListener('click', async () => {
    const email = confirmEmail.textContent;
    try {
      const form = new FormData(); form.append('email', email);
      const res = await fetch('api/request-login-code.php', { method: 'POST', body: form });
      const json = await res.json();
      if (!json.success) { showError(json.error || 'Errore invio codice'); return; }
      showSuccess('Nuovo codice inviato.');
      clearOtp(); focusFirst(); startResendCountdown(60);
    } catch (e) { showError('Errore di rete'); }
  });

  changeEmail.addEventListener('click', (e) => {
    e.preventDefault();
    stepCode.style.display = 'none';
    stepEmail.style.display = 'block';
    magicEmail.focus();
  });

  // UX OTP
  otpInputs.forEach((input, idx) => {
    input.addEventListener('input', () => {
      input.value = input.value.replace(/\D/g, '').slice(0,1);
      if (input.value && idx < otpInputs.length - 1) otpInputs[idx+1].focus();
    });
    input.addEventListener('keydown', (e) => {
      if (e.key === 'Backspace' && !input.value && idx > 0) otpInputs[idx-1].focus();
      if (e.key === 'ArrowLeft' && idx > 0) otpInputs[idx-1].focus();
      if (e.key === 'ArrowRight' && idx < otpInputs.length - 1) otpInputs[idx+1].focus();
      if (e.key === 'Enter') verifyCodeBtn.click();
    });
  });
});
</script>
