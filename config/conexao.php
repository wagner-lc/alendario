
<?php

// =========================================================
// CONFIGURAÇÕES GERAIS
// =========================================================

date_default_timezone_set('Europe/Lisbon');

// =========================================================
// DADOS DO BANCO DE DADOS
// =========================================================
/*
$host = 'sql206.infinityfree.com';
$banco = 'if0_38735832_alendario';
$usuario = 'if0_38735832';
$senha = 'Mclaren0000007';
*/


$host = 'localhost';
$dbname = 'alendario';
$user = 'root';
$pass = "";
// =========================================================
// CONEXÃO PDO
// =========================================================

try {

    $pdo = new PDO(
        "mysql:host={$host};dbname={$banco};charset=utf8mb4",
        $usuario,
        $senha,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );

} catch (PDOException $e) {

    error_log('Erro de conexão Alendário: ' . $e->getMessage());

    http_response_code(500);

    exit('Não foi possível estabelecer conexão com o banco de dados.');

}
