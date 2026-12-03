
<?php

require_once "conexao.php";

header("Content-Type: application/json; charset=UTF-8");

try {

    $dados = json_decode(file_get_contents("php://input"), true);

    if (
        !isset($dados["id_usuario"]) ||
        !isset($dados["id_cripto"]) ||
        !isset($dados["tipo"]) ||
        !isset($dados["quantidade"])
    ) {
        http_response_code(400);

        echo json_encode([
            "sucesso" => false,
            "mensagem" => "Informe todos os dados da transação."
        ]);

        exit;
    }

    $id_usuario = (int) $dados["id_usuario"];
    $id_cripto = (int) $dados["id_cripto"];
    $tipo = strtoupper($dados["tipo"]);
    $quantidade = (float) $dados["quantidade"];

    if (
        $id_usuario <= 0 ||
        $id_cripto <= 0 ||
        $quantidade <= 0 ||
        !in_array($tipo, ["COMPRA", "VENDA"], true)
    ) {
        http_response_code(400);

        echo json_encode([
            "sucesso" => false,
            "mensagem" => "Dados da transação inválidos."
        ]);

        exit;
    }

    $pdo->beginTransaction();

    // Verifica se o usuário está ativo e confirmou o e-mail.
    $sql = "
        SELECT id_usuario
        FROM usuarios
        WHERE id_usuario = :id_usuario
          AND status = 'ATIVO'
          AND email_confirmado = 1
        FOR UPDATE
    ";

    $consulta = $pdo->prepare($sql);
    $consulta->execute([":id_usuario" => $id_usuario]);

    if (!$consulta->fetch()) {
        throw new Exception(
            "Usuário não encontrado, inativo ou com e-mail não confirmado."
        );
    }

    // Consulta a conta e sua moeda.
    $sql = "
        SELECT saldo, moeda
        FROM contas
        WHERE id_usuario = :id_usuario
        FOR UPDATE
    ";

    $consulta = $pdo->prepare($sql);
    $consulta->execute([":id_usuario" => $id_usuario]);

    $conta = $consulta->fetch(PDO::FETCH_ASSOC);

    if (!$conta) {
        throw new Exception("Conta do usuário não encontrada.");
    }

    $moeda = $conta["moeda"];

    // Consulta o preço mais recente na moeda da conta.
    $sql = "
        SELECT valor_atual
        FROM historico_precos
        WHERE id_cripto = :id_cripto
          AND moeda = :moeda
        ORDER BY data_hora DESC, id_historico DESC
        LIMIT 1
    ";

    $consulta = $pdo->prepare($sql);
    $consulta->execute([
        ":id_cripto" => $id_cripto,
        ":moeda" => $moeda
    ]);

    $preco = $consulta->fetchColumn();

    if ($preco === false) {
        throw new Exception(
            "Não existe preço cadastrado para essa criptomoeda na moeda da conta."
        );
    }

    $preco = (float) $preco;
    $valor_total = round($preco * $quantidade, 2);

    if ($tipo === "COMPRA") {

        if ((float) $conta["saldo"] < $valor_total) {
            throw new Exception("Saldo insuficiente para realizar a compra.");
        }

        // Desconta o valor da conta.
        $sql = "
            UPDATE contas
            SET saldo = saldo - :valor
            WHERE id_usuario = :id_usuario
        ";

        $consulta = $pdo->prepare($sql);
        $consulta->execute([
            ":valor" => $valor_total,
            ":id_usuario" => $id_usuario
        ]);

        // Adiciona a quantidade à carteira.
        $sql = "
            INSERT INTO carteira_ativos
                (id_usuario, id_cripto, quantidade)
            VALUES
                (:id_usuario, :id_cripto, :quantidade)
            ON DUPLICATE KEY UPDATE
                quantidade = quantidade + VALUES(quantidade)
        ";

        $consulta = $pdo->prepare($sql);
        $consulta->execute([
            ":id_usuario" => $id_usuario,
            ":id_cripto" => $id_cripto,
            ":quantidade" => $quantidade
        ]);

    } else {

        // Verifica a quantidade disponível na carteira.
        $sql = "
            SELECT quantidade
            FROM carteira_ativos
            WHERE id_usuario = :id_usuario
              AND id_cripto = :id_cripto
            FOR UPDATE
        ";

        $consulta = $pdo->prepare($sql);
        $consulta->execute([
            ":id_usuario" => $id_usuario,
            ":id_cripto" => $id_cripto
        ]);

        $quantidade_atual = $consulta->fetchColumn();

        if (
            $quantidade_atual === false ||
            (float) $quantidade_atual < $quantidade
        ) {
            throw new Exception(
                "Quantidade insuficiente de criptomoedas para venda."
            );
        }

        // Retira a quantidade vendida da carteira.
        $sql = "
            UPDATE carteira_ativos
            SET quantidade = quantidade - :quantidade
            WHERE id_usuario = :id_usuario
              AND id_cripto = :id_cripto
        ";

        $consulta = $pdo->prepare($sql);
        $consulta->execute([
            ":quantidade" => $quantidade,
            ":id_usuario" => $id_usuario,
            ":id_cripto" => $id_cripto
        ]);

        // Adiciona o valor da venda à conta.
        $sql = "
            UPDATE contas
            SET saldo = saldo + :valor
            WHERE id_usuario = :id_usuario
        ";

        $consulta = $pdo->prepare($sql);
        $consulta->execute([
            ":valor" => $valor_total,
            ":id_usuario" => $id_usuario
        ]);
    }

    // Registra a transação realizada.
    $sql = "
        INSERT INTO transacoes
            (id_usuario, id_cripto, tipo, quantidade,
             preco_unitario, valor_total, moeda, data_hora)
        VALUES
            (:id_usuario, :id_cripto, :tipo, :quantidade,
             :preco_unitario, :valor_total, :moeda, NOW())
    ";

    $consulta = $pdo->prepare($sql);
    $consulta->execute([
        ":id_usuario" => $id_usuario,
        ":id_cripto" => $id_cripto,
        ":tipo" => $tipo,
        ":quantidade" => $quantidade,
        ":preco_unitario" => $preco,
        ":valor_total" => $valor_total,
        ":moeda" => $moeda
    ]);

    $pdo->commit();

    echo json_encode([
        "sucesso" => true,
        "mensagem" => "Transação realizada com sucesso!",
        "tipo" => $tipo,
        "quantidade" => $quantidade,
        "preco_unitario" => $preco,
        "valor_total" => $valor_total,
        "moeda" => $moeda
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $erro) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    http_response_code(400);

    echo json_encode([
        "sucesso" => false,
        "mensagem" => $erro->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}

?>
