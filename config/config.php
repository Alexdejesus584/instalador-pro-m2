<?php
/**
 * Configurações do InstaladorPro
 */

// Timezone
date_default_timezone_set('America/Sao_Paulo');

// Error reporting (desabilitar em produção)
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/php_errors.log');

// Session
ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);

// GitHub Repository para stacks (opcional)
define('GITHUB_REPO', '');
define('GITHUB_TOKEN', '');

// Configurações de segurança
define('ALLOWED_HOSTS', ['localhost', '127.0.0.1', 'instaladorpro.m2vendas.com.br']);

// Verificar host permitido
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
if (!in_array($host, ALLOWED_HOSTS) && !empty(ALLOWED_HOSTS[0])) {
    // Adicionar host atual à lista se necessário
    // die('Host não permitido');
}
