<?php
/**
 * Pagina Reset Password
 * 
 * Permette agli utenti di resettare la password tramite verifica email
 */

define('BASEPATH', dirname(__DIR__));
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';

if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

$page_title = 'Reset Password - ' . APP_NAME;
include BASEPATH . '/public/templates/header.php';
?>

<section class="login-section">
  <div class="login-container" style="max-width:560px;margin:0 auto;">
    <div class="login-header">
      <h1 class="login-title">Reset della Password</h1>
      <p class="login-subtitle">Inserisci la tua email per ricevere un codice di verifica e reimpostare la tua password. Se il tuo account esiste nei nostri sistemi, riceverai un'email.</p>
    </div>

    <div id="resetError" class="alert alert-error" style="display:none;margin-top:10px;"></div>
    <div id="resetSuccess" class="alert alert-success" style="display:none;margin-top:10px;"></div>

    <!-- Step 1: Email -->
    <div id="stepEmail" class="card" style="padding:20px;border-radius:12px;border:1px solid #eee;background:#fff;">
      <label for="resetEmail" class="form-label">Email</label>
      <input type="email" id="resetEmail" class="form-control" placeholder="Inserisci la tua email">
      <button id="sendResetCodeBtn" class="login-btn" type="button" style="margin-top:12px;">
        Invia codice di reset
      </button>
      <div style="margin-top:15px;text-align:center;display:flex;flex-direction:column;gap:8px;">
        <a href="login.php" class="login-link">Torna al login</a>
        <a href="setup-password.php" class="login-link">Non hai ancora la password?</a>
        <a href="support.php" class="login-link">Serve aiuto? Contatta il nostro supporto.</a>
      </div>
    </div>

    <!-- Step 2: Codice -->
    <div id="stepCode" class="card" style="display:none;padding:20px;border-radius:12px;border:1px solid #eee;background:#fff;">
      <p style="margin:0 0 10px 0;color:#666;">Abbiamo inviato un codice a <strong id="confirmResetEmail"></strong></p>
      <label class="form-label">Inserisci il codice a 6 cifre</label>
      <div class="otp-row" id="resetOtpRow" style="display:flex; gap:10px; justify-content:center;margin:8px 0 12px;">
        <input class="otp-input" type="text" inputmode="numeric" maxlength="1" aria-label="Codice 1" style="width:48px;height:52px;text-align:center;font-size:22px;border:2px solid #ddd;border-radius:8px;" />
        <input class="otp-input" type="text" inputmode="numeric" maxlength="1" aria-label="Codice 2" style="width:48px;height:52px;text-align:center;font-size:22px;border:2px solid #ddd;border-radius:8px;" />
        <input class="otp-input" type="text" inputmode="numeric" maxlength="1" aria-label="Codice 3" style="width:48px;height:52px;text-align:center;font-size:22px;border:2px solid #ddd;border-radius:8px;" />
        <input class="otp-input" type="text" inputmode="numeric" maxlength="1" aria-label="Codice 4" style="width:48px;height:52px;text-align:center;font-size:22px;border:2px solid #ddd;border-radius:8px;" />
        <input class="otp-input" type="text" inputmode="numeric" maxlength="1" aria-label="Codice 5" style="width:48px;height:52px;text-align:center;font-size:22px;border:2px solid #ddd;border-radius:8px;" />
        <input class="otp-input" type="text" inputmode="numeric" maxlength="1" aria-label="Codice 6" style="width:48px;height:52px;text-align:center;font-size:22px;border:2px solid #ddd;border-radius:8px;" />
      </div>
      <button id="verifyResetCodeBtn" class="login-btn" type="button">Verifica codice</button>
      <div style="display:flex;align-items:center;gap:12px;justify-content:center;margin-top:10px;">
        <button id="resendResetBtn" class="login-btn" type="button" disabled style="opacity:.7;">Reinvia codice (60s)</button>
        <a href="#" id="changeResetEmail" class="login-link">Cambia email</a>
      </div>
    </div>

    <!-- Step 3: Nuova Password -->
    <div id="stepPassword" class="card" style="display:none;padding:20px;border-radius:12px;border:1px solid #eee;background:#fff;">
      <h3 style="margin:0 0 15px 0;color:#333;">Imposta la nuova password</h3>
      <p style="margin:0 0 20px 0;color:#666;font-size:14px;">Scegli una nuova password sicura per il tuo account.</p>
      
      <div class="form-group" style="margin-bottom:15px;">
        <label for="newResetPassword" class="form-label">Nuova password</label>
        <div style="position:relative;">
          <input type="password" id="newResetPassword" class="form-control" placeholder="Inserisci nuova password (min. 8 caratteri)" minlength="8" required>
          <button type="button" id="toggleResetPassword" style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:#666;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
              <circle cx="12" cy="12" r="3"></circle>
            </svg>
          </button>
        </div>
      </div>
      
      <div class="form-group" style="margin-bottom:20px;">
        <label for="confirmResetPassword" class="form-label">Conferma password</label>
        <input type="password" id="confirmResetPassword" class="form-control" placeholder="Conferma la nuova password" minlength="8" required>
        <div id="resetPasswordMatch" style="margin-top:8px;font-size:12px;"></div>
      </div>
      
      <button id="resetPasswordBtn" class="login-btn" type="button">Reimposta password e accedi</button>
    </div>
  </div>
</section>

<?php include BASEPATH . '/public/templates/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
  const stepEmail = document.getElementById('stepEmail');
  const stepCode = document.getElementById('stepCode');
  const stepPassword = document.getElementById('stepPassword');
  const resetEmail = document.getElementById('resetEmail');
  const confirmResetEmail = document.getElementById('confirmResetEmail');
  const sendResetCodeBtn = document.getElementById('sendResetCodeBtn');
  const verifyResetCodeBtn = document.getElementById('verifyResetCodeBtn');
  const resendResetBtn = document.getElementById('resendResetBtn');
  const changeResetEmail = document.getElementById('changeResetEmail');
  const resetError = document.getElementById('resetError');
  const resetSuccess = document.getElementById('resetSuccess');
  const resetOtpInputs = Array.from(document.querySelectorAll('#resetOtpRow .otp-input'));
  const newResetPassword = document.getElementById('newResetPassword');
  const confirmResetPassword = document.getElementById('confirmResetPassword');
  const toggleResetPassword = document.getElementById('toggleResetPassword');
  const resetPasswordBtn = document.getElementById('resetPasswordBtn');
  const resetPasswordMatch = document.getElementById('resetPasswordMatch');

  let currentResetEmail = '';
  let currentResetCode = '';
  let isResetPasswordVisible = false;


  function showError(msg){ 
    resetError.textContent = msg; 
    resetError.style.display = 'block'; 
    resetSuccess.style.display = 'none'; 
  }
  
  function showSuccess(msg){ 
    resetSuccess.textContent = msg; 
    resetSuccess.style.display = 'block'; 
    resetError.style.display = 'none'; 
  }
  
  function combineOtp(){ 
    return resetOtpInputs.map(i => i.value.trim()).join(''); 
  }
  
  function clearOtp(){ 
    resetOtpInputs.forEach(i => i.value = ''); 
  }
  
  function focusFirst(){ 
    const i = resetOtpInputs.find(x => !x.value); 
    (i||resetOtpInputs[0]).focus(); 
  }
  
  function startResendCountdown(sec){
    let left = sec;
    resendResetBtn.disabled = true; 
    resendResetBtn.style.opacity = .7;
    resendResetBtn.textContent = `Reinvia codice (${left}s)`;
    const t = setInterval(() => {
      left -= 1;
      resendResetBtn.textContent = `Reinvia codice (${left}s)`;
      if (left <= 0) { 
        clearInterval(t); 
        resendResetBtn.disabled = false; 
        resendResetBtn.style.opacity = 1; 
        resendResetBtn.textContent = 'Reinvia codice'; 
      }
    }, 1000);
  }


  function checkPasswordMatch() {
    const match = newResetPassword.value === confirmResetPassword.value;
    if (confirmResetPassword.value.length > 0) {
      resetPasswordMatch.innerHTML = match ? 
        '<span style="color:#16a34a;">✓ Le password coincidono</span>' : 
        '<span style="color:#dc2626;">✗ Le password non coincidono</span>';
    } else {
      resetPasswordMatch.innerHTML = '';
    }
    return match;
  }

  // Toggle password visibility
  toggleResetPassword.addEventListener('click', function() {
    isResetPasswordVisible = !isResetPasswordVisible;
    newResetPassword.type = isResetPasswordVisible ? 'text' : 'password';
    toggleResetPassword.innerHTML = isResetPasswordVisible ? 
      '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>' :
      '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>';
  });

  // Password match checking
  newResetPassword.addEventListener('input', function() {
    checkPasswordMatch();
  });

  confirmResetPassword.addEventListener('input', function() {
    checkPasswordMatch();
  });

  // Send reset code
  sendResetCodeBtn.addEventListener('click', async () => {
    const email = resetEmail.value.trim();
    
    if (!email) { showError('Inserisci una email valida'); return; }
    
    try {
      const form = new FormData(); 
      form.append('email', email);
      form.append('action', 'reset_password');
      
      const res = await fetch('api/request-login-code.php', { method: 'POST', body: form });
      
      // Controlla se la risposta è JSON valido
      const responseText = await res.text();
      
      let json;
      try {
        json = JSON.parse(responseText);
      } catch (e) {
        showError('Errore del server: risposta non valida');
        return;
      }
      
      if (!json.success) { 
        showError(json.error || 'Errore invio codice'); 
        return; 
      }
      
      showSuccess('Se il tuo account esiste nei nostri sistemi, riceverai un\'email con il codice di accesso.');
      currentResetEmail = email;
      stepEmail.style.display = 'none';
      stepCode.style.display = 'block';
      confirmResetEmail.textContent = email;
      clearOtp(); 
      focusFirst(); 
      startResendCountdown(60);
    } catch (e) { 
      showError('Errore di rete: ' + e.message); 
    }
  });

  // Verify reset code
  verifyResetCodeBtn.addEventListener('click', async () => {
    const email = confirmResetEmail.textContent;
    const code = combineOtp();
    
    if (!/^[0-9]{6}$/.test(code)) { showError('Inserisci un codice valido a 6 cifre'); return; }
    
    try {
      const form = new FormData();
      form.append('email', email);
      form.append('code', code);
      form.append('action', 'reset_password');
      
      const res = await fetch('api/verify-login-code.php', { method: 'POST', body: form });
      
      // Controlla se la risposta è JSON valido
      const responseText = await res.text();
      
      let json;
      try {
        json = JSON.parse(responseText);
      } catch (e) {
        showError('Errore del server: risposta non valida');
        return;
      }
      
      if (!json.success) { 
        showError(json.error || 'Codice non valido'); 
        return; 
      }
      
      showSuccess('Codice verificato! Ora imposta la tua nuova password.');
      currentResetCode = code; // Memorizza il codice per il reset
      
      stepCode.style.display = 'none';
      stepPassword.style.display = 'block';
      newResetPassword.focus();
    } catch (e) { 
      showError('Errore di rete: ' + e.message); 
    }
  });

  // Reset password
  resetPasswordBtn.addEventListener('click', async () => {
    const password = newResetPassword.value;
    const confirm = confirmResetPassword.value;
    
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
    
    // Verifica che il codice sia presente
    if (!currentResetCode) {
      showError('Codice di verifica mancante. Torna al passo precedente.');
      return;
    }
    
    try {
      const form = new FormData();
      form.append('email', currentResetEmail);
      form.append('password', password);
      form.append('code', currentResetCode);
      form.append('action', 'reset_password');
      
      const res = await fetch('api/reset-password.php', { method: 'POST', body: form });
      
      // Controlla se la risposta è JSON valido
      const responseText = await res.text();
      
      let json;
      try {
        json = JSON.parse(responseText);
      } catch (e) {
        showError('Errore del server: risposta non valida');
        return;
      }
      
      if (!json.success) { 
        showError(json.error || 'Errore nel reset della password'); 
        return; 
      }
      
      showSuccess('Password reimpostata con successo! Reindirizzamento...');
      setTimeout(() => {
        window.location.href = json.redirect || 'dashboard.php';
      }, 1500);
    } catch (e) { 
      showError('Errore di rete: ' + e.message); 
    }
  });

  // Resend reset code
  resendResetBtn.addEventListener('click', async () => {
    const email = confirmResetEmail.textContent;
    try {
      const form = new FormData(); 
      form.append('email', email);
      form.append('action', 'reset_password');
      const res = await fetch('api/request-login-code.php', { method: 'POST', body: form });
      const json = await res.json();
      if (!json.success) { showError(json.error || 'Errore invio codice'); return; }
      showSuccess('Se il tuo account esiste nei nostri sistemi, riceverai un\'email con il nuovo codice di accesso.');
      clearOtp(); 
      focusFirst(); 
      startResendCountdown(60);
    } catch (e) { showError('Errore di rete'); }
  });

  // Change email
  changeResetEmail.addEventListener('click', (e) => {
    e.preventDefault();
    stepCode.style.display = 'none';
    stepEmail.style.display = 'block';
    resetEmail.focus();
  });

  // OTP UX
  resetOtpInputs.forEach((input, idx) => {
    input.addEventListener('input', () => {
      input.value = input.value.replace(/\D/g, '').slice(0,1);
      if (input.value && idx < resetOtpInputs.length - 1) resetOtpInputs[idx+1].focus();
    });
    input.addEventListener('keydown', (e) => {
      if (e.key === 'Backspace' && !input.value && idx > 0) resetOtpInputs[idx-1].focus();
      if (e.key === 'ArrowLeft' && idx > 0) resetOtpInputs[idx-1].focus();
      if (e.key === 'ArrowRight' && idx < resetOtpInputs.length - 1) resetOtpInputs[idx+1].focus();
      if (e.key === 'Enter') verifyResetCodeBtn.click();
    });
  });
});
</script>
