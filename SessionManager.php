<?php
/**
 * Gerenciador de sessões seguro para o sistema CMTS
 * Substitui LocalStorage do navegador por sessões PHP seguras
 */

class SessionManager {

    private static $session_name = 'CMTS_SESSION';
    private static $session_lifetime = 3600; // 1 hora
    private static $cookie_lifetime = 86400; // 24 horas

    /**
     * Inicializa a sessão com configurações seguras
     */
    public static function init() {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            // Configurações de cookie seguros
            ini_set('session.cookie_httponly', 1);
            ini_set('session.cookie_secure', isset($_SERVER['HTTPS']));
            ini_set('session.use_only_cookies', 1);
            ini_set('session.cookie_samesite', 'Strict');

            session_name(self::$session_name);
            session_set_cookie_params(self::$cookie_lifetime, '/', '', isset($_SERVER['HTTPS']), true);
            session_start();

            self::validateSession();
        }
    }

    /**
     * Valida a integridade da sessão
     */
    private static function validateSession() {
        if (!isset($_SESSION['init_time'])) {
            self::regenerateSession();
            $_SESSION['init_time'] = time();
        }

        // Regenerar ID da sessão periodicamente por segurança
        if (!isset($_SESSION['last_regeneration'])) {
            $_SESSION['last_regeneration'] = time();
        } elseif (time() - $_SESSION['last_regeneration'] > 300) { // 5 minutos
            self::regenerateSession();
        }

        // Verificar fingerprint da sessão
        $current_fingerprint = self::generateFingerprint();
        if (!isset($_SESSION['fingerprint'])) {
            $_SESSION['fingerprint'] = $current_fingerprint;
        } elseif ($_SESSION['fingerprint'] !== $current_fingerprint) {
            self::destroySession();
            SecurityUtils::logSecurityEvent("Sessão comprometida - fingerprint alterado");
            die("Sessão inválida. Faça login novamente.");
        }
    }

    /**
     * Gera fingerprint da sessão baseado em características do usuário
     */
    private static function generateFingerprint() {
        return md5(
            $_SERVER['HTTP_USER_AGENT'] .
            $_SERVER['HTTP_ACCEPT_LANGUAGE'] .
            $_SERVER['REMOTE_ADDR']
        );
    }

    /**
     * Regenera o ID da sessão por segurança
     */
    private static function regenerateSession() {
        session_regenerate_id(true);
        $_SESSION['last_regeneration'] = time();
    }

    /**
     * Armazena credenciais SSH de forma segura
     */
    public static function setSSHCredentials($username, $password) {
        self::init();

        // Criptografar senha antes de armazenar
        $key = hash('sha256', session_id(), true);
        $iv = openssl_random_pseudo_bytes(16);
        $encrypted = openssl_encrypt($password, 'AES-256-CBC', $key, 0, $iv);

        $_SESSION['ssh_user'] = $username;
        $_SESSION['ssh_pass'] = base64_encode($iv . $encrypted);
        $_SESSION['credentials_time'] = time();

        SecurityUtils::logSecurityEvent("Credenciais SSH armazenadas na sessão");
    }

    /**
     * Recupera credenciais SSH
     */
    public static function getSSHCredentials() {
        self::init();

        // Verificar se as credenciais expiraram (30 minutos)
        if (!isset($_SESSION['credentials_time']) ||
            (time() - $_SESSION['credentials_time']) > 1800) {
            self::clearSSHCredentials();
            return null;
        }

        if (!isset($_SESSION['ssh_user']) || !isset($_SESSION['ssh_pass'])) {
            return null;
        }

        try {
            $key = hash('sha256', session_id(), true);
            $encrypted = base64_decode($_SESSION['ssh_pass']);
            $iv = substr($encrypted, 0, 16);
            $ciphertext = substr($encrypted, 16);
            $password = openssl_decrypt($ciphertext, 'AES-256-CBC', $key, 0, $iv);

            return [
                'user' => $_SESSION['ssh_user'],
                'pass' => $password
            ];
        } catch (Exception $e) {
            SecurityUtils::logSecurityEvent("Erro ao descriptografar credenciais: " . $e->getMessage());
            self::clearSSHCredentials();
            return null;
        }
    }

    /**
     * Limpa credenciais SSH
     */
    public static function clearSSHCredentials() {
        if (isset($_SESSION['ssh_user'])) unset($_SESSION['ssh_user']);
        if (isset($_SESSION['ssh_pass'])) unset($_SESSION['ssh_pass']);
        if (isset($_SESSION['credentials_time'])) unset($_SESSION['credentials_time']);
    }

    /**
     * Destroi completamente a sessão
     */
    public static function destroySession() {
        self::init();
        self::clearSSHCredentials();
        session_unset();
        session_destroy();
    }

    /**
     * Verifica se há credenciais armazenadas
     */
    public static function hasSSHCredentials() {
        $credentials = self::getSSHCredentials();
        return $credentials !== null && !empty($credentials['user']);
    }

    /**
     * Obtém tempo restante das credenciais
     */
    public static function getCredentialsRemainingTime() {
        if (!isset($_SESSION['credentials_time'])) {
            return 0;
        }

        $elapsed = time() - $_SESSION['credentials_time'];
        $remaining = 1800 - $elapsed; // 30 minutos

        return max(0, $remaining);
    }
}
?>