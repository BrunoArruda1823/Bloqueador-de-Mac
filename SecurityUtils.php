<?php
/**
 * Utilitários de segurança para validação e sanitização de dados
 * Arquivo corrigido e completo - 28/08/2025
 */

class SecurityUtils {

    /**
     * Valida endereço IP com suporte a IPv4 e IPv6
     */
    public static function validateIP($ip) {
        if (empty($ip)) {
            return false;
        }

        // Remove caracteres perigosos
        $ip = trim($ip);
        $ip = filter_var($ip, FILTER_SANITIZE_STRING);

        // Valida formato de IP (IPv4 e IPv6)
        $ip = trim($ip);
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return false;
        }

        // Validação adicional para IPv6
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            return $ip; // IPv6 permitido sem restrições privadas
        }

        // Validação adicional para IPv4 (ranges privados já filtrados acima)
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $ipv4_private_ranges = [
                '/^127\./',      // Loopback
                '/^0\./'         // Current network
            ];

            foreach ($ipv4_private_ranges as $range) {
                if (preg_match($range, $ip)) {
                    return false;
                }
            }
        }

        return $ip;
    }

    /**
     * Valida e sanitiza nome de usuário SSH
     */
    public static function validateSSHUser($username) {
        if (empty($username)) {
            return false;
        }

        // Remove caracteres perigosos e limita tamanho
        $username = trim($username);
        $username = filter_var($username, FILTER_SANITIZE_STRING);
        $username = substr($username, 0, 32); // Limita tamanho

        // Permite apenas caracteres alfanuméricos, underscore e hífen
        if (!preg_match('/^[a-zA-Z0-9_-]+$/', $username)) {
            return false;
        }

        return $username;
    }

    /**
     * Sanitiza lista de MACs
     */
    public static function sanitizeMACs($macs_text) {
        if (empty($macs_text)) {
            return [];
        }

        $macs = explode("\n", $macs_text);
        $valid_macs = [];

        foreach ($macs as $mac) {
            $mac = trim($mac);
            if (empty($mac)) {
                continue;
            }

            // Remove caracteres não hexadecimais e formata
            $mac_clean = preg_replace('/[^a-fA-F0-9]/', '', $mac);

            // Aceita MACs com 12 caracteres hex (com ou sem separadores originais)
            if (strlen($mac_clean) !== 12) {
                continue; // Pula MACs inválidos silenciosamente
            }

            $valid_macs[] = $mac_clean;
        }

        return $valid_macs;
    }

    /**
     * Sanitiza comandos shell para impedir injeção
     */
    public static function sanitizeShellCommand($command) {
        return escapeshellcmd($command);
    }

    /**
     * Sanitiza argumentos do shell
     */
    public static function sanitizeShellArg($arg) {
        return escapeshellarg($arg);
    }

    /**
     * Valida tipo de CMTS permitido
     */
    public static function validateCMTSType($cmts_type) {
        $allowed_types = ['cisco', 'arris'];
        $cmts_type = strtolower(trim($cmts_type));

        if (!in_array($cmts_type, $allowed_types)) {
            return false;
        }

        return $cmts_type;
    }

    /**
     * Valida ação permitida
     */
    public static function validateAction($action) {
        $allowed_actions = ['block', 'unblock'];
        $action = trim($action);

        if (!in_array($action, $allowed_actions)) {
            return false;
        }

        return $action;
    }

    /**
     * Formata MAC address para exibição
     * De: "48bdce679703" para "48:bd:ce:67:97:03"
     */
    public static function formatMAC($mac) {
        if (empty($mac)) {
            return '';
        }

        // Remove todos os caracteres não hexadecimais
        $clean = preg_replace('/[^a-fA-F0-9]/', '', $mac);

        // Se tem 12 caracteres (formato padrão), formata com :
        if (strlen($clean) == 12) {
            return implode(':', str_split($clean, 2));
        }

        // Para outros formatos, retorna como está
        return $mac;
    }

    /**
     * Registra tentativas de acesso suspeitas
     */
    public static function logSecurityEvent($message, $level = 'WARNING') {
        $timestamp = date('Y-m-d H:i:s');
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'UNKNOWN';

        $log_entry = sprintf(
            "[%s] [%s] IP: %s - UA: %s - %s\n",
            $timestamp,
            $level,
            $ip,
            substr($user_agent, 0, 100),
            $message
        );

        error_log($log_entry, 3, __DIR__ . '/logs/security.log');
    }

    /**
     * Detecta tentativas básicas de ataque
     */
    public static function detectAttackPatterns($input) {
        $attack_patterns = [
            '/(\|\||&&|;|\$\(|\`)/', // Operadores shell
            '/(rm|del|format|shutdown)/i', // Comandos perigosos
            '/(\.\.|\/etc\/|\/bin\/)/', // Paths suspeitos
            '/(union|select|insert|drop)/i', // SQL injection básico
            '/(<script|javascript:|onload|onerror)/i' // XSS básico
        ];

        foreach ($attack_patterns as $pattern) {
            if (preg_match($pattern, $input)) {
                SecurityUtils::logSecurityEvent("Padrão de ataque detectado: $pattern em input: " . substr($input, 0, 100));
                return true;
            }
        }

        return false;
    }
}
?>