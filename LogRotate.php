<?php
/**
 * Sistema automático de rotação de logs para evitar crescimento excessivo
 */

class LogRotate {

    private static $max_log_size = 5242880; // 5MB em bytes
    private static $max_log_files = 10; // Manter 10 arquivos de backup
    private static $log_directory = __DIR__ . '/logs/';

    /**
     * Verifica e rotaciona logs se necessário
     */
    public static function checkAndRotate($log_file_path) {
        if (!file_exists($log_file_path)) {
            return;
        }

        $file_size = filesize($log_file_path);

        if ($file_size > self::$max_log_size) {
            self::rotateFile($log_file_path);
        }
    }

    /**
     * Rotaciona um arquivo de log específico
     */
    private static function rotateFile($file_path) {
        $filename = basename($file_path);
        $dirname = dirname($file_path) . '/';

        // Renomear arquivos existentes para .1, .2, etc.
        for ($i = self::$max_log_files; $i > 0; $i--) {
            $old_file = $dirname . $filename . '.' . $i;
            $new_file = $dirname . $filename . '.' . ($i + 1);

            if (file_exists($old_file) && $i == self::$max_log_files) {
                // Deletar arquivo mais antigo
                unlink($old_file);
            } elseif (file_exists($old_file)) {
                rename($old_file, $new_file);
            }
        }

        // Renomear arquivo atual para .1
        $backup_file = $dirname . $filename . '.1';
        rename($file_path, $backup_file);

        // Criar novo arquivo de log
        touch($file_path);
        chmod($file_path, 0644);

        // Log da rotação
        self::logRotation("Log rotacionado: $filename (tamanho: " . filesize($backup_file) . " bytes)");
    }

    /**
     * Registra operação de rotação em log separado
     */
    private static function logRotation($message) {
        $rotation_log = self::$log_directory . 'rotation.log';
        $timestamp = date('Y-m-d H:i:s');
        error_log("[$timestamp] $message\n", 3, $rotation_log);
    }

    /**
     * Limpa logs antigos (função de manutenção)
     */
    public static function cleanup() {
        $log_files = glob(self::$log_directory . "*.log*");

        foreach ($log_files as $file) {
            $info = pathinfo($file);
            if (isset($info['extension'])) {
                $parts = explode('.', $info['basename']);
                $extension = end($parts);

                if (is_numeric($extension) && $extension > self::$max_log_files) {
                    unlink($file);
                    self::logRotation("Arquivo antigo removido: " . basename($file));
                }
            }
        }
    }

    /**
     * Obtém estatísticas dos logs
     */
    public static function getLogStats() {
        $stats = [];
        $log_files = glob(self::$log_directory . "*.log*");

        foreach ($log_files as $file) {
            $filename = basename($file);
            $stats[$filename] = [
                'size' => filesize($file),
                'modified' => date('Y-m-d H:i:s', filemtime($file))
            ];
        }

        return $stats;
    }
}
?>