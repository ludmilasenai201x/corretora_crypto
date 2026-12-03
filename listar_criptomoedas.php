
<?php

require_once "conexao.php";

header("Content-Type: application/json; charset=UTF-8");

try {

    $sql = "
        SELECT
            c.id_cripto,
            c.nome,
            c.descricao,
            hp.valor_atual AS preco_atual,
            hp.moeda,
            hp.data_hora AS atualizado_em
        FROM criptomoedas c
        LEFT JOIN historico_precos hp
            ON hp.id_historico = (
                SELECT MAX(hp2.id_historico)
                FROM historico_precos hp2
                WHERE hp2.id_cripto = c.id_cripto
                  AND hp2.moeda = hp.moeda
            )
        ORDER BY c.id_cripto
    ";

    $consulta = $pdo->query($sql);

    $criptomoedas = $consulta->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "sucesso" => true,
        "total" => count($criptomoedas),
        "criptomoedas" => $criptomoedas
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $erro) {

    http_response_code(500);

    echo json_encode([
        "sucesso" => false,
        "mensagem" => "Erro ao listar criptomoedas."
    ], JSON_UNESCAPED_UNICODE);

}

?>
