<?php
/**
 * Test invio email follow-up con discriminazione Wine Club
 * 
 * Questo script testa l'invio di email di follow-up differenti per:
 * - Non membri Wine Club (con invito al Wine Club)
 * - Membri Wine Club attivi (senza invito, solo ringraziamento)
 */

// Carica configurazione
define('BASEPATH', __DIR__);
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/email/EmailManager.php';

// Test 1: Email per NON membro Wine Club (con invito)
echo "<h2>Test 1: Email per NON membro Wine Club</h2>\n";
$emailMgr = new EmailManager();

$bookingData_nonMember = [
    'user_name' => 'Mario Rossi',
    'user_email' => 'test.nonmember@example.com',
    'event_title' => 'Degustazione Barolo',
    'experience_title' => 'Degustazione Barolo',
    'language' => 'it',
    'selected_language' => 'it',
    'is_wine_club_member' => false // NON membro
];

echo "<pre>";
echo "Dati booking:\n";
print_r($bookingData_nonMember);
echo "\n";

$result1 = $emailMgr->sendBookingFollowUpEmail(
    $bookingData_nonMember['user_email'],
    $bookingData_nonMember
);

echo "\nRisultato invio:\n";
print_r($result1);
echo "</pre>";

echo "<p><strong>Template usato:</strong> " . ($result1['template_used'] ?? 'N/A') . "</p>";
echo "<p><strong>È membro Wine Club:</strong> " . ($result1['is_wine_club_member'] ? 'SI' : 'NO') . "</p>";
echo "<p><strong>Contenuto:</strong> Email con <span style='color:green;font-weight:bold;'>INVITO AL WINE CLUB</span></p>";

echo "<hr style='margin: 30px 0;'>";

// Test 2: Email per membro Wine Club attivo (senza invito)
echo "<h2>Test 2: Email per membro Wine Club ATTIVO</h2>\n";

$bookingData_member = [
    'user_name' => 'Giulia Bianchi',
    'user_email' => 'test.member@example.com',
    'event_title' => 'Visita in Vigna',
    'experience_title' => 'Visita in Vigna',
    'language' => 'en',
    'selected_language' => 'en',
    'is_wine_club_member' => true // È membro attivo
];

echo "<pre>";
echo "Dati booking:\n";
print_r($bookingData_member);
echo "\n";

$result2 = $emailMgr->sendBookingFollowUpEmail(
    $bookingData_member['user_email'],
    $bookingData_member
);

echo "\nRisultato invio:\n";
print_r($result2);
echo "</pre>";

echo "<p><strong>Template usato:</strong> " . ($result2['template_used'] ?? 'N/A') . "</p>";
echo "<p><strong>È membro Wine Club:</strong> " . ($result2['is_wine_club_member'] ? 'SI' : 'NO') . "</p>";
echo "<p><strong>Contenuto:</strong> Email <span style='color:blue;font-weight:bold;'>SENZA invito al Wine Club</span> (ringraziamento per essere membro)</p>";

echo "<hr style='margin: 30px 0;'>";

// Riepilogo template disponibili
echo "<h2>Template disponibili</h2>\n";
echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>";
echo "<tr><th>Tipo utente</th><th>Lingua IT</th><th>Lingua EN</th><th>Contenuto</th></tr>";
echo "<tr>";
echo "<td><strong>Non membro</strong></td>";
echo "<td>booking_followup.html</td>";
echo "<td>booking_followup_en.html</td>";
echo "<td>Con invito Wine Club</td>";
echo "</tr>";
echo "<tr>";
echo "<td><strong>Membro attivo</strong></td>";
echo "<td>booking_followup_member.html</td>";
echo "<td>booking_followup_member_en.html</td>";
echo "<td>Senza invito Wine Club</td>";
echo "</tr>";
echo "</table>";

echo "<hr style='margin: 30px 0;'>";

// Verifica condizioni Wine Club
echo "<h2>Verifica condizioni Wine Club</h2>\n";
echo "<p>Un utente è considerato <strong>membro attivo del Wine Club</strong> quando:</p>";
echo "<ul>";
echo "<li><code>wine_club = 'iscritto'</code></li>";
echo "<li><code>wine_club_status = 'attivo'</code></li>";
echo "</ul>";
echo "<p>Questa verifica viene fatta in <code>admin/api/booking_actions.php</code> linea 303:</p>";
echo "<pre style='background: #f5f5f5; padding: 10px; border-radius: 5px;'>";
echo htmlspecialchars('$is_wine_club_member = ($booking[\'user_wine_club\'] === \'iscritto\' && ($booking[\'user_wine_club_status\'] ?? \'\') === \'attivo\');');
echo "</pre>";

?>

