
const formulario = document.getElementById("formTransacao");

formulario.addEventListener("submit", function(event) {
    event.preventDefault();

    const operacao = document.getElementById("operacao").value;
    const criptomoeda = document.getElementById("cripto").value;
    const quantidade = document.getElementById("quantidade").value;

    if (quantidade === "" || Number(quantidade) <= 0) {
        alert("Informe uma quantidade válida!");
        return;
    }

    alert(
        "Operação preenchida com sucesso!\n\n" +
        "Tipo: " + operacao + "\n" +
        "Criptomoeda: " + criptomoeda + "\n" +
        "Quantidade: " + quantidade + "\n\n" +
        "Esta é apenas uma demonstração. A operação real será feita pelo backend PHP."
    );

    formulario.reset();
});

async function carregarCriptomoedas() {
    const tabela = document.getElementById("lista-criptomoedas");

    try {
        const resposta = await fetch("listar_criptomoedas.php");
        const dados = await resposta.json();

        if (!dados.sucesso) {
            throw new Error("Não foi possível carregar as criptomoedas.");
        }

        tabela.innerHTML = "";

        dados.criptomoedas.forEach(cripto => {
            const linha = document.createElement("tr");

            const preco = cripto.preco_atual !== null
                ? Number(cripto.preco_atual).toLocaleString("pt-BR", {
                    style: "currency",
                    currency: cripto.moeda || "BRL"
                })
                : "Preço indisponível";

            linha.innerHTML = `
                <td>
                    <strong>${cripto.nome}</strong>
                </td>
                <td>${preco}</td>
                <td>--</td>
            `;

            tabela.appendChild(linha);
        });

    } catch (erro) {
        tabela.innerHTML = `
            <tr>
                <td colspan="3">Erro ao carregar criptomoedas.</td>
            </tr>
        `;

        console.error(erro);
    }
}

carregarCriptomoedas();
