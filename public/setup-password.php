<?php
/**
 * Pagina Setup Password
 * 
 * Permette agli utenti di impostare una password tramite verifica email
 */

define('BASEPATH', dirname(__DIR__));
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';

if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

$page_title = 'Imposta Password - ' . APP_NAME;
include BASEPATH . '/public/templates/header.php';
?>

<section class="login-section">
  <div class="login-container" style="max-width:560px;margin:0 auto;">
    <div class="login-header">
      <h1 class="login-title">Imposta la tua Password</h1>
      <p class="login-subtitle">Inserisci la tua email per ricevere un codice di verifica e impostare una password sicura.</p>
    </div>

    <div id="setupError" class="alert alert-error" style="display:none;margin-top:10px;"></div>
    <div id="setupSuccess" class="alert alert-success" style="display:none;margin-top:10px;"></div>

    <!-- Step 1: Email -->
    <div id="stepEmail" class="card" style="padding:20px;border-radius:12px;border:1px solid #eee;background:#fff;">
      <label for="setupEmail" class="form-label">Email</label>
      <input type="email" id="setupEmail" class="form-control" placeholder="Inserisci la tua email">
      <button id="sendSetupCodeBtn" class="login-btn" type="button" style="margin-top:12px;">
        Invia codice di verifica
      </button>
      <div style="margin-top:15px;text-align:center;display:flex;flex-direction:column;gap:8px;">
        <a href="login.php" class="login-link">Torna al login</a>
        <a href="forgot-password.php" class="login-link">Hai dimenticato la password?</a>
        <a href="support.php" class="login-link">Serve aiuto? Contatta il nostro supporto.</a>
      </div>
    </div>

    <!-- Step 2: Codice -->
    <div id="stepCode" class="card" style="display:none;padding:20px;border-radius:12px;border:1px solid #eee;background:#fff;">
      <p style="margin:0 0 10px 0;color:#666;">Abbiamo inviato un codice a <strong id="confirmSetupEmail"></strong></p>
      <label class="form-label">Inserisci il codice a 6 cifre</label>
      <div class="otp-row" id="setupOtpRow" style="display:flex; gap:10px; justify-content:center;margin:8px 0 12px;">
        <input class="otp-input" type="text" inputmode="numeric" maxlength="1" aria-label="Codice 1" style="width:48px;height:52px;text-align:center;font-size:22px;border:2px solid #ddd;border-radius:8px;" />
        <input class="otp-input" type="text" inputmode="numeric" maxlength="1" aria-label="Codice 2" style="width:48px;height:52px;text-align:center;font-size:22px;border:2px solid #ddd;border-radius:8px;" />
        <input class="otp-input" type="text" inputmode="numeric" maxlength="1" aria-label="Codice 3" style="width:48px;height:52px;text-align:center;font-size:22px;border:2px solid #ddd;border-radius:8px;" />
        <input class="otp-input" type="text" inputmode="numeric" maxlength="1" aria-label="Codice 4" style="width:48px;height:52px;text-align:center;font-size:22px;border:2px solid #ddd;border-radius:8px;" />
        <input class="otp-input" type="text" inputmode="numeric" maxlength="1" aria-label="Codice 5" style="width:48px;height:52px;text-align:center;font-size:22px;border:2px solid #ddd;border-radius:8px;" />
        <input class="otp-input" type="text" inputmode="numeric" maxlength="1" aria-label="Codice 6" style="width:48px;height:52px;text-align:center;font-size:22px;border:2px solid #ddd;border-radius:8px;" />
      </div>
      <button id="verifySetupCodeBtn" class="login-btn" type="button">Verifica codice</button>
      <div style="display:flex;align-items:center;gap:12px;justify-content:center;margin-top:10px;">
        <button id="resendSetupBtn" class="login-btn" type="button" disabled style="opacity:.7;">Reinvia codice (60s)</button>
        <a href="#" id="changeSetupEmail" class="login-link">Cambia email</a>
      </div>
    </div>

    <!-- Step 3: Password -->
    <div id="stepPassword" class="card" style="display:none;padding:20px;border-radius:12px;border:1px solid #eee;background:#fff;">
      <h3 style="margin:0 0 15px 0;color:#333;">Imposta la tua password</h3>
      <p style="margin:0 0 20px 0;color:#666;font-size:14px;">Scegli una password sicura per accedere al tuo account.</p>
      
      <div class="form-group" style="margin-bottom:15px;">
        <label for="newPassword" class="form-label">Nuova password</label>
        <div style="position:relative;">
          <input type="password" id="newPassword" class="form-control" placeholder="Inserisci password (min. 8 caratteri)" minlength="8" required>
          <button type="button" id="togglePassword" style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:#666;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
              <circle cx="12" cy="12" r="3"></circle>
            </svg>
          </button>
        </div>
      </div>
      
      <div class="form-group" style="margin-bottom:20px;">
        <label for="confirmPassword" class="form-label">Conferma password</label>
        <input type="password" id="confirmPassword" class="form-control" placeholder="Conferma la password" minlength="8" required>
        <div id="passwordMatch" style="margin-top:8px;font-size:12px;"></div>
      </div>
      
      <button id="setPasswordBtn" class="login-btn" type="button">Imposta password e accedi</button>
    </div>
  </div>
</section>

<?php include BASEPATH . '/public/templates/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
  const stepEmail = document.getElementById('stepEmail');
  const stepCode = document.getElementById('stepCode');
  const stepPassword = document.getElementById('stepPassword');
  const setupEmail = document.getElementById('setupEmail');
  const confirmSetupEmail = document.getElementById('confirmSetupEmail');
  const sendSetupCodeBtn = document.getElementById('sendSetupCodeBtn');
  const verifySetupCodeBtn = document.getElementById('verifySetupCodeBtn');
  const resendSetupBtn = document.getElementById('resendSetupBtn');
  const changeSetupEmail = document.getElementById('changeSetupEmail');
  const setupError = document.getElementById('setupError');
  const setupSuccess = document.getElementById('setupSuccess');
  const setupOtpInputs = Array.from(document.querySelectorAll('#setupOtpRow .otp-input'));
  const newPassword = document.getElementById('newPassword');
  const confirmPassword = document.getElementById('confirmPassword');
  const togglePassword = document.getElementById('togglePassword');
  const setPasswordBtn = document.getElementById('setPasswordBtn');
  const passwordMatch = document.getElementById('passwordMatch');

  let currentEmail = '';
  let isPasswordVisible = false;

  function showError(msg){ 
    setupError.textContent = msg; 
    setupError.style.display = 'block'; 
    setupSuccess.style.display = 'none'; 
  }
  
  function showSuccess(msg){ 
    setupSuccess.textContent = msg; 
    setupSuccess.style.display = 'block'; 
    setupError.style.display = 'none'; 
  }
  
  function combineOtp(){ 
    return setupOtpInputs.map(i => i.value.trim()).join(''); 
  }
  
  function clearOtp(){ 
    setupOtpInputs.forEach(i => i.value = ''); 
  }
  
  function focusFirst(){ 
    const i = setupOtpInputs.find(x => !x.value); 
    (i||setupOtpInputs[0]).focus(); 
  }
  
  function startResendCountdown(sec){
    let left = sec;
    resendSetupBtn.disabled = true; 
    resendSetupBtn.style.opacity = .7;
    resendSetupBtn.textContent = `Reinvia codice (${left}s)`;
    const t = setInterval(() => {
      left -= 1;
      resendSetupBtn.textContent = `Reinvia codice (${left}s)`;
      if (left <= 0) { 
        clearInterval(t); 
        resendSetupBtn.disabled = false; 
        resendSetupBtn.style.opacity = 1; 
        resendSetupBtn.textContent = 'Reinvia codice'; 
      }
    }, 1000);
  }


  function checkPasswordMatch() {
    const match = newPassword.value === confirmPassword.value;
    if (confirmPassword.value.length > 0) {
      passwordMatch.innerHTML = match ? 
        '<span style="color:#16a34a;">✓ Le password coincidono</span>' : 
        '<span style="color:#dc2626;">✗ Le password non coincidono</span>';
    } else {
      passwordMatch.innerHTML = '';
    }
    return match;
  }

  // Toggle password visibility
  togglePassword.addEventListener('click', function() {
    isPasswordVisible = !isPasswordVisible;
    newPassword.type = isPasswordVisible ? 'text' : 'password';
    togglePassword.innerHTML = isPasswordVisible ? 
      '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>' :
      '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>';
  });

  // Password match checking
  newPassword.addEventListener('input', function() {
    checkPasswordMatch();
  });

  confirmPassword.addEventListener('input', function() {
    checkPasswordMatch();
  });

  // Send setup code
  sendSetupCodeBtn.addEventListener('click', async () => {
    const email = setupEmail.value.trim();
    if (!email) { showError('Inserisci una email valida'); return; }
    try {
      const form = new FormData(); 
      form.append('email', email);
      form.append('action', 'setup_password');
      const res = await fetch('api/request-login-code.php', { method: 'POST', body: form });
      const json = await res.json();
      if (!json.success) { showError(json.error || 'Errore invio codice'); return; }
      showSuccess('Codice inviato. Controlla la tua email.');
      currentEmail = email;
      stepEmail.style.display = 'none';
      stepCode.style.display = 'block';
      confirmSetupEmail.textContent = email;
      clearOtp(); 
      focusFirst(); 
      startResendCountdown(60);
    } catch (e) { showError('Errore di rete'); }
  });

  // Verify setup code
  verifySetupCodeBtn.addEventListener('click', async () => {
    const email = confirmSetupEmail.textContent;
    const code = combineOtp();
    if (!/^[0-9]{6}$/.test(code)) { showError('Inserisci un codice valido a 6 cifre'); return; }
    try {
      const form = new FormData();
      form.append('email', email);
      form.append('code', code);
      form.append('action', 'setup_password');
      const res = await fetch('api/verify-login-code.php', { method: 'POST', body: form });
      const json = await res.json();
      if (!json.success) { showError(json.error || 'Codice non valido'); return; }
      showSuccess('Codice verificato! Ora imposta la tua password.');
      stepCode.style.display = 'none';
      stepPassword.style.display = 'block';
      newPassword.focus();
    } catch (e) { showError('Errore di rete'); }
  });

  // Set password
  setPasswordBtn.addEventListener('click', async () => {
    const password = newPassword.value;
    const confirm = confirmPassword.value;
    
    if (!password || !confirm) {
      showError('Inserisci e conferma la password');
      return;
    }
    
    if (password !== confirm) {
      showError('Le password non coincidono');
      return;
    }
    
    if (password.length < 8) {
      showError('La password deve essere di almeno 8 caratteri');
      return;
    }
    
    try {
      const form = new FormData();
      form.append('email', currentEmail);
      form.append('password', password);
      const res = await fetch('api/setup-password.php', { method: 'POST', body: form });
      const json = await res.json();
      if (!json.success) { showError(json.error || 'Errore nell\'impostazione della password'); return; }
      showSuccess('Password impostata con successo! Reindirizzamento...');
      setTimeout(() => {
        window.location.href = json.redirect || 'dashboard.php';
      }, 1500);
    } catch (e) { showError('Errore di rete'); }
  });

  // Resend setup code
  resendSetupBtn.addEventListener('click', async () => {
    const email = confirmSetupEmail.textContent;
    try {
      const form = new FormData(); 
      form.append('email', email);
      form.append('action', 'setup_password');
      const res = await fetch('api/request-login-code.php', { method: 'POST', body: form });
      const json = await res.json();
      if (!json.success) { showError(json.error || 'Errore invio codice'); return; }
      showSuccess('Nuovo codice inviato.');
      clearOtp(); 
      focusFirst(); 
      startResendCountdown(60);
    } catch (e) { showError('Errore di rete'); }
  });

  // Change email
  changeSetupEmail.addEventListener('click', (e) => {
    e.preventDefault();
    stepCode.style.display = 'none';
    stepEmail.style.display = 'block';
    setupEmail.focus();
  });

  // OTP UX
  setupOtpInputs.forEach((input, idx) => {
    input.addEventListener('input', () => {
      input.value = input.value.replace(/\D/g, '').slice(0,1);
      if (input.value && idx < setupOtpInputs.length - 1) setupOtpInputs[idx+1].focus();
    });
    input.addEventListener('keydown', (e) => {
      if (e.key === 'Backspace' && !input.value && idx > 0) setupOtpInputs[idx-1].focus();
      if (e.key === 'ArrowLeft' && idx > 0) setupOtpInputs[idx-1].focus();
      if (e.key === 'ArrowRight' && idx < setupOtpInputs.length - 1) setupOtpInputs[idx+1].focus();
      if (e.key === 'Enter') verifySetupCodeBtn.click();
    });
  });
});
</script>
