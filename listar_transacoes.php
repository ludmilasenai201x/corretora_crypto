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
            t.id_transacao,
            c.nome AS criptomoeda,
            t.tipo,
            t.quantidade,
            t.preco_unitario,
            t.valor_total,
            t.moeda,
            t.data_hora
        FROM transacoes t
        INNER JOIN criptomoedas c
            ON t.id_cripto = c.id_cripto
        WHERE t.id_usuario = :id_usuario
        ORDER BY t.data_hora DESC
    ";

    $consulta = $pdo->prepare($sql);

    $consulta->execute([
        ":id_usuario" => $id_usuario
    ]);

    $transacoes = $consulta->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "sucesso" => true,
        "total" => count($transacoes),
        "transacoes" => $transacoes
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $erro) {

    http_response_code(500);

    echo json_encode([
        "sucesso" => false,
        "mensagem" => "Erro ao listar transações."
    ], JSON_UNESCAPED_UNICODE);

}

?>