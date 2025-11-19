<?php
/**
 * Database Module
 * 
 * Gestisce la connessione al database e fornisce funzioni di utilità per le query
 * 
 * @version 1.0
 * 
 * Dipendenze: config.php
 * 
 * TODO: Implementare prepared statements per tutte le query
 * TODO: Aggiungere sistema di logging per query fallite
 */

// Impedisce l'accesso diretto al file
if (!defined('BASEPATH')) {
    define('BASEPATH', dirname(__DIR__));
    require_once BASEPATH . '/src/config.php';
}

/**
 * Crea una connessione al database
 * 
 * @return mysqli Connessione al database
 */
function db_connect() {
    static $conn;
    
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        
        if ($conn->connect_error) {
            if (DEBUG_MODE) {
                die('Errore di connessione al database: ' . $conn->connect_error);
            } else {
                die('Si è verificato un errore. Contattare l\'amministratore.');
            }
        }
        
        $conn->set_charset(DB_CHARSET);
    }
    
    return $conn;
}

/**
 * Esegue una query SQL
 * 
 * @param string $sql Query SQL da eseguire
 * @return mysqli_result|bool Risultato della query
 */
function db_query($sql) {
    $conn = db_connect();
    $result = $conn->query($sql);
    
    if (!$result && DEBUG_MODE) {
        die('Errore nella query: ' . $conn->error . '<br>Query: ' . $sql);
    }
    
    return $result;
}

/**
 * Esegue una query preparata
 * 
 * @param string $sql Query SQL con placeholders
 * @param string $types Tipi di parametri (s = string, i = integer, d = double, b = blob)
 * @param array $params Array di parametri
 * @return mysqli_stmt|bool Statement preparato
 */
function db_prepared_query($sql, $types, $params) {
    $conn = db_connect();
    $GLOBALS['DB_LAST_ERROR_CODE'] = null;
    $GLOBALS['DB_LAST_ERROR_MSG'] = null;

    try {
        $stmt = $conn->prepare($sql);
    } catch (mysqli_sql_exception $e) {
        $GLOBALS['DB_LAST_ERROR_CODE'] = $e->getCode();
        $GLOBALS['DB_LAST_ERROR_MSG'] = $e->getMessage();
        if (DEBUG_MODE) {
            error_log('DB prepare error (' . $e->getCode() . '): ' . $e->getMessage() . ' SQL: ' . $sql);
        }
        return false;
    }
    
    if (!$stmt) {
        if (DEBUG_MODE) {
            error_log('Errore nella preparazione della query: ' . $conn->error . ' SQL: ' . $sql);
        }
        return false;
    }
    
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    
    try {
        $stmt->execute();
    } catch (mysqli_sql_exception $e) {
        $GLOBALS['DB_LAST_ERROR_CODE'] = $e->getCode();
        $GLOBALS['DB_LAST_ERROR_MSG'] = $e->getMessage();
        if (DEBUG_MODE) {
            error_log('DB execute error (' . $e->getCode() . '): ' . $e->getMessage() . ' SQL: ' . $sql);
        }
        // Non generiamo fatal: lasciamo gestire al chiamante
        if ($stmt) { $stmt->close(); }
        return false;
    }
    
    if ($stmt->error) {
        $GLOBALS['DB_LAST_ERROR_CODE'] = $stmt->errno;
        $GLOBALS['DB_LAST_ERROR_MSG'] = $stmt->error;
        if (DEBUG_MODE) {
            error_log('DB statement error (' . $stmt->errno . '): ' . $stmt->error . ' SQL: ' . $sql);
        }
        $stmt->close();
        return false;
    }
    
    return $stmt;
}

/**
 * Recupera un singolo record dal database
 * 
 * @param string $sql Query SQL
 * @param array $params Parametri per query preparate (opzionale)
 * @param string $types Tipi di parametri (opzionale)
 * @return array|null Record come array associativo o null se non trovato
 */
function db_fetch_assoc($sql, $params = [], $types = '') {
    $conn = db_connect();
    
    if (empty($params)) {
        // Query semplice senza parametri
        $result = $conn->query($sql);
        if (!$result && DEBUG_MODE) {
            die('Errore nella query: ' . $conn->error . '<br>Query: ' . $sql);
        }
    } else {
        // Query con parametri preparati
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            if (DEBUG_MODE) {
                die('Errore nella preparazione: ' . $conn->error . '<br>Query: ' . $sql);
            }
            return null;
        }
        
        if (!empty($types)) {
            $stmt->bind_param($types, ...$params);
        } else {
            // Auto-detect types se non specificati
            $types = str_repeat('s', count($params));
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        if (!$result && DEBUG_MODE) {
            die('Errore nell\'esecuzione: ' . $stmt->error . '<br>Query: ' . $sql);
        }
    }
    
    if ($result && $result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    
    return null;
}

/**
 * Recupera tutti i record dal database
 * 
 * @param string $sql Query SQL
 * @return array Array di record come array associativi
 */
function db_fetch_all($sql, $params = [], $types = '') {
    $conn = db_connect();
    
    if (empty($params)) {
        // Query semplice senza parametri
        $result = $conn->query($sql);
        if (!$result && DEBUG_MODE) {
            die('Errore nella query: ' . $conn->error . '<br>Query: ' . $sql);
        }
    } else {
        // Query con parametri preparati
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            if (DEBUG_MODE) {
                die('Errore nella preparazione: ' . $conn->error . '<br>Query: ' . $sql);
            }
            return [];
        }
        
        if (!empty($types)) {
            $stmt->bind_param($types, ...$params);
        } else {
            // Auto-detect types se non specificati
            $types = str_repeat('s', count($params));
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        if (!$result && DEBUG_MODE) {
            die('Errore nell\'esecuzione: ' . $stmt->error . '<br>Query: ' . $sql);
        }
    }
    
    $rows = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
    }
    
    return $rows;
}

/**
 * Inserisce un record nel database
 * 
 * @param string $table Nome della tabella
 * @param array $data Dati da inserire come array associativo
 * @return int|bool ID dell'ultimo record inserito o false in caso di errore
 */
function db_insert($table, $data) {
    $conn = db_connect();
    
    $columns = implode(', ', array_keys($data));
    $placeholders = implode(', ', array_fill(0, count($data), '?'));
    $types = '';
    $values = [];
    
    foreach ($data as $value) {
        if (is_int($value)) {
            $types .= 'i';
        } elseif (is_float($value)) {
            $types .= 'd';
        } elseif (is_string($value)) {
            $types .= 's';
        } else {
            $types .= 'b';
        }
        
        $values[] = $value;
    }
    
    $sql = "INSERT INTO $table ($columns) VALUES ($placeholders)";
    $stmt = db_prepared_query($sql, $types, $values);
    
    if ($stmt) {
        $insert_id = $conn->insert_id;
        $stmt->close();
        return $insert_id;
    }
    
    // Se qui, l'inserimento è fallito. Se è un errore di chiave duplicata (1062), restituiamo false senza fatal.
    if (!empty($GLOBALS['DB_LAST_ERROR_CODE']) && (int)$GLOBALS['DB_LAST_ERROR_CODE'] === 1062) {
        return false;
    }
    
    return false;
}

/**
 * Aggiorna un record nel database
 * 
 * @param string $table Nome della tabella
 * @param array $data Dati da aggiornare come array associativo
 * @param string $where Condizione WHERE
 * @param string $types_where Tipi di parametri per la condizione WHERE
 * @param array $params_where Parametri per la condizione WHERE
 * @return bool True se l'aggiornamento è riuscito, false altrimenti
 */
function db_update($table, $data, $where, $types_where, $params_where) {
    $conn = db_connect();
    
    $set = [];
    $types = '';
    $values = [];
    
    foreach ($data as $column => $value) {
        $set[] = "$column = ?";
        
        if (is_int($value)) {
            $types .= 'i';
        } elseif (is_float($value)) {
            $types .= 'd';
        } elseif (is_string($value)) {
            $types .= 's';
        } else {
            $types .= 'b';
        }
        
        $values[] = $value;
    }
    
    $set_clause = implode(', ', $set);
    $sql = "UPDATE $table SET $set_clause WHERE $where";
    
    // Combina i tipi e i parametri
    $types .= $types_where;
    $params = array_merge($values, $params_where);
    
    $stmt = db_prepared_query($sql, $types, $params);
    
    if ($stmt) {
        $affected_rows = $stmt->affected_rows;
        $stmt->close();
        // Restituisci true anche se affected_rows è 0 (valori identici) - significa che la query è stata eseguita con successo
        // affected_rows = 0 significa che i valori sono identici, ma la query è stata eseguita correttamente
        // affected_rows > 0 significa che le righe sono state effettivamente aggiornate
        // affected_rows = -1 significa che c'è stato un errore
        return $affected_rows >= 0;
    }
    
    // Se la preparazione dello statement è fallita, verifica l'errore
    if ($conn->error) {
        error_log("DB_UPDATE ERROR: " . $conn->error . " - SQL: " . $sql);
    }
    
    return false;
}

/**
 * Elimina un record dal database
 * 
 * @param string $table Nome della tabella
 * @param string $where Condizione WHERE
 * @param string $types Tipi di parametri
 * @param array $params Parametri
 * @return bool True se l'eliminazione è riuscita, false altrimenti
 */
function db_delete($table, $where, $types, $params) {
    $conn = db_connect();
    
    $sql = "DELETE FROM $table WHERE $where";
    $stmt = db_prepared_query($sql, $types, $params);
    
    if ($stmt) {
        $affected_rows = $stmt->affected_rows;
        $stmt->close();
        return $affected_rows > 0;
    }
    
    return false;
}

/**
 * Conta i record in una tabella
 * 
 * @param string $table Nome della tabella
 * @param string $where Condizione WHERE (opzionale)
 * @return int Numero di record
 */
function db_count($table, $where = '') {
    $sql = "SELECT COUNT(*) as count FROM $table";
    
    if (!empty($where)) {
        $sql .= " WHERE $where";
    }
    
    $result = db_fetch_assoc($sql);
    
    return $result ? (int)$result['count'] : 0;
}

/**
 * Sanitizza una stringa per prevenire SQL injection
 * 
 * @param string|null $string Stringa da sanitizzare
 * @return string Stringa sanitizzata
 */
function db_escape($string) {
    if ($string === null) {
        return '';
    }
    $conn = db_connect();
    return $conn->real_escape_string((string)$string);
}

/**
 * Chiude la connessione al database
 */
function db_close() {
    $conn = db_connect();
    $conn->close();
}

/**
 * Inizia una transazione
 * 
 * @return bool True se la transazione è iniziata con successo, false altrimenti
 */
function db_begin_transaction() {
    $conn = db_connect();
    return $conn->begin_transaction();
}

/**
 * Esegue il commit di una transazione
 * 
 * @return bool True se il commit è riuscito, false altrimenti
 */
function db_commit() {
    $conn = db_connect();
    return $conn->commit();
}

/**
 * Esegue il rollback di una transazione
 * 
 * @return bool True se il rollback è riuscito, false altrimenti
 */
function db_rollback() {
    $conn = db_connect();
    return $conn->rollback();
}

/**
 * Ottiene l'ultimo ID inserito
 * 
 * @return int Ultimo ID inserito
 */
function db_last_insert_id() {
    $conn = db_connect();
    return $conn->insert_id;
}

/**
 * Ottiene il numero di righe interessate dall'ultima query
 * 
 * @return int Numero di righe
 */
function db_affected_rows() {
    $conn = db_connect();
    return $conn->affected_rows;
}

/**
 * Verifica se una tabella esiste
 * 
 * @param string $table Nome della tabella
 * @return bool True se la tabella esiste, false altrimenti
 */
function db_table_exists($table) {
    $sql = "SHOW TABLES LIKE '$table'";
    $result = db_query($sql);
    
    return $result && $result->num_rows > 0;
}
