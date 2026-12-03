<?php

require_once "conexao.php";

header("Content-Type: application/json; charset=UTF-8");

try {

    if (!isset($_GET["id_usuario"])) {
        http_response_code(400);

        echo json_encode([
            "sucesso" => false,
            "mensagem" => "Informe o ID do usuário."
        ]);

        exit;
    }

    $id_usuario = (int) $_GET["id_usuario"];

    $sql = "
        SELECT
            c.nome AS criptomoeda,
            ca.quantidade
        FROM carteira_ativos ca
        INNER JOIN criptomoedas c
            ON ca.id_cripto = c.id_cripto
        WHERE ca.id_usuario = :id_usuario
    ";

    $consulta = $pdo->prepare($sql);

    $consulta->execute([
        ":id_usuario" => $id_usuario
    ]);

    $carteira = $consulta->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "sucesso" => true,
        "carteira" => $carteira
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $erro) {

    http_response_code(500);

    echo json_encode([
        "sucesso" => false,
        "mensagem" => "Erro ao consultar carteira."
    ], JSON_UNESCAPED_UNICODE);

}

?>