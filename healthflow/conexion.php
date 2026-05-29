<?php
// Configuración de las credenciales de la base de datos.
define('DB_HOST',    'localhost');
define('DB_NAME',    'healthflow');
define('DB_USER',    'root');   
define('DB_PASS',    '');       
define('DB_CHARSET', 'utf8mb4');

function getDB(): PDO
{
    static $pdo = null;

    // Retorna la conexión existente si ya fue creada.
    if ($pdo !== null) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=%s',
        DB_HOST, DB_NAME, DB_CHARSET
    );

    // Permite que PDO maneje los resultados de los procedimientos almacenados.
    $opciones = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => true,          
        PDO::MYSQL_ATTR_INIT_COMMAND =>
            "SET NAMES utf8mb4 COLLATE utf8mb4_spanish_ci",
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $opciones);
    } catch (PDOException $e) {
        // Detiene la ejecución del script si la conexión falla.
        http_response_code(500);
        die(json_encode([
            'error'   => true,
            'mensaje' => 'No se pudo conectar a la base de datos.',
        ]));
    }

    return $pdo;
}
