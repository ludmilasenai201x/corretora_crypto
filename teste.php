

<?php

require_once "conexao.php";

header("Content-Type: application/json; charset=UTF-8");

echo json_encode([
    "sucesso" => true,
    "mensagem" => "Backend conectado ao banco de dados!"
]);

?>
