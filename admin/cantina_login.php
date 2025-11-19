<?php
/**
 * Login Cantina - Accesso dedicato per la gestione cantina
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';

// Inizializza la sessione
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Se già loggato, reindirizza alla dashboard cantina
if (isset($_SESSION['cantina_user_id'])) {
    header('Location: cantina_dashboard.php');
    exit;
}

$error_message = '';
$success_message = '';

// Gestione login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error_message = 'Inserisci email e password';
    } else {
        // Verifica se è un utente cantina
        $sql = "SELECT id, email, password, name, role, is_active 
                FROM cantina_users 
                WHERE email = ? AND is_active = 1";
        
        $stmt = db_prepared_query($sql, 's', [$email]);
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        
        if ($user && password_verify($password, $user['password'])) {
            // Login riuscito
            $_SESSION['cantina_user_id'] = $user['id'];
            $_SESSION['cantina_user_email'] = $user['email'];
            $_SESSION['cantina_user_name'] = $user['name'];
            $_SESSION['cantina_user_role'] = $user['role'];
            
            // Log del login (senza user_id per evitare foreign key constraint)
            $log_sql = "INSERT INTO system_logs (user_id, action, details, ip_address, user_agent, created_at) 
                        VALUES (NULL, 'cantina_login', ?, ?, ?, ?)";
            
            $details = "Login cantina riuscito - Utente: " . $user['name'] . " (" . $user['email'] . ")";
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
            
            db_prepared_query($log_sql, 'ssss', [$details, $ip_address, $user_agent, date('Y-m-d H:i:s')]);
            
            header('Location: cantina_dashboard.php');
            exit;
        } else {
            $error_message = 'Credenziali non valide';
            
            // Log tentativo fallito (senza user_id)
            $log_sql = "INSERT INTO system_logs (user_id, action, details, ip_address, user_agent, created_at) 
                        VALUES (NULL, 'cantina_login_failed', ?, ?, ?, ?)";
            
            $details = "Tentativo login cantina fallito: $email";
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
            
            db_prepared_query($log_sql, 'ssss', [$details, $ip_address, $user_agent, date('Y-m-d H:i:s')]);
        }
    }
}

// Messaggio di successo dal logout
if (isset($_GET['message']) && $_GET['message'] === 'logout_success') {
    $success_message = 'Logout effettuato con successo';
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Cantina - Josetta Saffirio</title>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <style>
        /* CSS Variables - Josetta Saffirio Style */
        :root {
            --primary-beige: #EAE5D9;
            --accent-gold: #A39067;
            --text-dark: #333333;
            --text-light: #6B7280;
            --white: #FFFFFF;
            --border-light: #E5E7EB;
            --shadow-soft: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            --shadow-elegant: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }

        .login-section {
            position: relative;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 4rem 0;
            background-color: var(--white);
            overflow: hidden;
        }

        .login-bg {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: var(--white);
            opacity: 1;
            z-index: 1;
        }

        .login-container {
            position: relative;
            z-index: 2;
            width: 100%;
            max-width: 500px;
            margin: 0 auto;
            padding: 3rem;
            background: var(--white);
            border-radius: 16px;
            box-shadow: var(--shadow-elegant);
            border: 1px solid var(--border-light);
            animation: fadeIn 1s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .login-header {
            text-align: center;
            margin-bottom: 2.5rem;
        }

        .login-logo {
            margin-bottom: 1.5rem;
            width: 280px;
            height: auto;
            max-width: 100%;
            transition: all 0.3s ease;
        }

        .login-title {
            font-family: 'Playfair Display', serif;
            font-size: 2.2rem;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 1rem;
            line-height: 1.3;
            letter-spacing: -0.5px;
        }

        .login-subtitle {
            font-family: 'Inter', sans-serif;
            font-size: 1rem;
            font-weight: 400;
            color: var(--text-light);
            line-height: 1.6;
            margin-bottom: 2rem;
        }

        .login-form {
            margin-bottom: 2rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            display: block;
            font-family: 'Inter', sans-serif;
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
        }

        .input-with-icon {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-icon {
            position: absolute;
            left: 1rem;
            color: var(--text-light);
            z-index: 2;
        }

        .form-control {
            width: 100%;
            padding: 0.875rem 1rem 0.875rem 2.75rem;
            border: 1px solid var(--border-light);
            border-radius: 8px;
            font-family: 'Inter', sans-serif;
            font-size: 0.875rem;
            background: var(--white);
            color: var(--text-dark);
            transition: all 0.2s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--accent-gold);
            box-shadow: 0 0 0 3px rgba(163, 144, 103, 0.1);
        }

        .form-control::placeholder {
            color: var(--text-light);
        }

        /* Password Toggle Button - Elegant Style */
        .password-toggle {
            position: absolute;
            right: 0.75rem;
            top: 50%;
            transform: translateY(-50%);
            background: rgba(255, 255, 255, 0.9);
            border: 1px solid rgba(163, 144, 103, 0.2);
            cursor: pointer;
            padding: 0.5rem;
            border-radius: 8px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: 3;
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        .password-toggle:hover {
            background: rgba(163, 144, 103, 0.1);
            border-color: var(--accent-gold);
            transform: translateY(-50%) scale(1.05);
            box-shadow: 0 4px 12px rgba(163, 144, 103, 0.15);
        }

        .password-toggle:active {
            transform: translateY(-50%) scale(0.95);
        }

        .password-toggle:focus {
            outline: none;
            background: rgba(163, 144, 103, 0.1);
            border-color: var(--accent-gold);
            box-shadow: 0 0 0 3px rgba(163, 144, 103, 0.1);
        }

        .eye-icon {
            color: var(--text-light);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            width: 18px;
            height: 18px;
        }

        .password-toggle:hover .eye-icon {
            color: var(--accent-gold);
            transform: scale(1.1);
        }

        /* Adjust input padding when password toggle is present */
        .input-with-icon:has(.password-toggle) .form-control {
            padding-right: 3.5rem;
        }

        /* Animation for password toggle state change */
        .password-toggle.animating .eye-icon {
            animation: eyeBlink 0.3s ease-in-out;
        }

        @keyframes eyeBlink {
            0% { transform: scale(1); }
            50% { transform: scale(0.8); }
            100% { transform: scale(1); }
        }

        .login-btn {
            width: 100%;
            padding: 0.875rem 1.5rem;
            background: var(--accent-gold);
            color: var(--white);
            border: none;
            border-radius: 8px;
            font-family: 'Inter', sans-serif;
            font-size: 0.875rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            position: relative;
            overflow: hidden;
        }

        .login-btn:hover {
            background: #8B7A5A;
            transform: translateY(-1px);
        }

        .login-btn:active {
            transform: translateY(0);
        }

        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-family: 'Inter', sans-serif;
            font-size: 0.875rem;
            animation: alertFadeIn 0.3s ease-out;
        }

        @keyframes alertFadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .alert svg {
            flex-shrink: 0;
        }

        .alert-error {
            background: #FEF2F2;
            color: #991B1B;
            border: 1px solid #FECACA;
        }

        .alert-success {
            background: #F0FDF4;
            color: #166534;
            border: 1px solid #BBF7D0;
        }

        .back-link {
            text-align: center;
            margin-top: 1.5rem;
        }

        .back-link a {
            color: var(--accent-gold);
            text-decoration: none;
            font-family: 'Inter', sans-serif;
            font-size: 0.875rem;
            font-weight: 500;
            transition: color 0.2s ease;
        }

        .back-link a:hover {
            color: #8B7A5A;
        }

        .footer {
            text-align: center;
            margin-top: 2rem;
            padding-top: 1.5rem;
            border-top: 1px solid var(--border-light);
            color: var(--text-light);
            font-family: 'Inter', sans-serif;
            font-size: 0.75rem;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .login-logo {
                width: 240px;
            }
            
            .login-title {
                font-size: 2rem;
            }
        }
        
        @media (max-width: 576px) {
            .login-container {
                margin: 1rem;
                padding: 2rem;
            }

            .login-logo {
                width: 220px;
            }

            .login-title {
                font-size: 1.8rem;
            }
        }
        
        @media (max-width: 480px) {
            .login-logo {
                width: 200px;
            }
            
            .login-title {
                font-size: 1.6rem;
            }
        }
    </style>
</head>
<body>
    <section class="login-section">
        <div class="login-bg"></div>
        
        <div class="login-container">
            <div class="login-header">
                <img src="../public/images/JS_logo.png" alt="Josetta Saffirio" class="login-logo">
                <h1 class="login-title">Area Cantina</h1>
                <p class="login-subtitle">Gestione Esperienze e Prenotazioni</p>
            </div>
            
            <?php if ($error_message): ?>
                <div class="alert alert-error">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="8" x2="12" y2="12"></line>
                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                    </svg>
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success_message): ?>
                <div class="alert alert-success">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <polyline points="22 4 12 14.01 2 6"></polyline>
                    </svg>
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="login-form">
                <div class="form-group">
                    <label for="email" class="form-label">Email</label>
                    <div class="input-with-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="input-icon">
                            <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                            <polyline points="22,6 12,13 2,6"></polyline>
                        </svg>
                        <input 
                            type="email" 
                            id="email" 
                            name="email" 
                            class="form-control"
                            placeholder="cantina@josettasaffirio.it"
                            value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                            required
                        >
                    </div>
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">Password</label>
                    <div class="input-with-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="input-icon">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                        </svg>
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            class="form-control"
                            placeholder="••••••••"
                            required
                        >
                        <button type="button" class="password-toggle" onclick="togglePassword()">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="eye-icon" id="eyeIcon">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="form-group">
                    <button type="submit" class="login-btn">
                        Accedi
                    </button>
                </div>
            </form>
            
            <div class="footer">
                © 2025 Josetta Saffirio. Tutti i diritti riservati.
            </div>
        </div>
    </section>
    
    <script>
        // Funzione per mostrare/nascondere la password con animazione elegante
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const eyeIcon = document.getElementById('eyeIcon');
            const toggleButton = document.querySelector('.password-toggle');
            
            // Aggiungi animazione di blink
            toggleButton.classList.add('animating');
            
            // Rimuovi l'animazione dopo il completamento
            setTimeout(() => {
                toggleButton.classList.remove('animating');
            }, 300);
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                // Cambia l'icona a "occhio barrato" (nascondi)
                eyeIcon.innerHTML = `
                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                    <line x1="1" y1="1" x2="23" y2="23"></line>
                `;
            } else {
                passwordInput.type = 'password';
                // Cambia l'icona a "occhio normale" (mostra)
                eyeIcon.innerHTML = `
                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                    <circle cx="12" cy="12" r="3"></circle>
                `;
            }
        }
    </script>
</body>
</html> 