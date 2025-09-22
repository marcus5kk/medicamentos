<?php
// Configuração do Banco de Dados
// Compatível com PostgreSQL e MySQL

// Configurações do banco - MySQL personalizado
define('DB_TYPE', 'mysql'); // 'mysql' ou 'pgsql'
define('DB_HOST', 'localhost');
define('DB_NAME', 'sql_medicamentos');
define('DB_USER', 'sql_medicamentos');
define('DB_PASS', '554d05d29de2e8');
define('DB_PORT', 3306); // 3306 para MySQL, 5432 para PostgreSQL

// Configurações de sessão
session_start();

// Função para conectar ao banco
function conectarBanco() {
    try {
        // Configurar DSN baseado no tipo de banco
        if (DB_TYPE === 'pgsql') {
            $dsn = 'pgsql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME;
        } else {
            $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        }
        
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]);
        
        // Configurar charset e timezone após conexão
        if (DB_TYPE === 'pgsql') {
            $pdo->exec("SET NAMES 'UTF8'");
        } else {
            $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo->exec("SET time_zone = '+00:00'"); // Forçar UTC no MySQL
        }
        
        return $pdo;
    } catch (PDOException $e) {
        die("Erro de conexão com o banco: " . $e->getMessage());
    }
}

// Função para verificar se o usuário está logado
function verificarLogin() {
    if (!isset($_SESSION['usuario_id'])) {
        header('Location: login.php');
        exit;
    }
}

// Função para verificar se é admin master
function verificarAdminMaster() {
    if (!isset($_SESSION['nivel_acesso']) || $_SESSION['nivel_acesso'] != 1) {
        header('Location: login.php');
        exit;
    }
}

// Função para verificar se é admin de empresa
function verificarAdminEmpresa() {
    if (!isset($_SESSION['nivel_acesso']) || $_SESSION['nivel_acesso'] != 2) {
        header('Location: login.php');
        exit;
    }
}

// Função para verificar se é usuário comum
function verificarUsuario() {
    if (!isset($_SESSION['nivel_acesso']) || $_SESSION['nivel_acesso'] != 3) {
        header('Location: login.php');
        exit;
    }
}

// Função para verificar se é admin (manter compatibilidade)
function verificarAdmin() {
    if (!isset($_SESSION['nivel_acesso']) || $_SESSION['nivel_acesso'] != 1) {
        header('Location: login.php');
        exit;
    }
}

// Função para limpar dados de entrada
function limparInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Função para criptografar senha
function criptografarSenha($senha) {
    return password_hash($senha, PASSWORD_DEFAULT);
}

// Função para verificar senha
function verificarSenha($senha, $hash) {
    return password_verify($senha, $hash);
}

// Configurações de timezone
date_default_timezone_set('America/Sao_Paulo');

// Configurações de erro (desabilitar em produção)
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>