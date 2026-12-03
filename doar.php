<?php
require_once 'conexao.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tipoForm = $_POST['tipo_form'] ?? '';

    if ($tipoForm === 'doacao') {
        $valor = (float) ($_POST['valor'] ?? 0);
        if ($valor > 0) {
            $stmt = $conn->prepare("INSERT INTO doacoes_financeiras (valor) VALUES (?)");
            $stmt->bind_param("d", $valor);
            $stmt->execute();
            $stmt->close();

            echo "<script>alert('Obrigado! Doação de R$ " . number_format($valor, 2, ',', '.') . " registrada com sucesso.'); window.location.href='doar.php';</script>";
            exit;
        }
    }

    if ($tipoForm === 'gato') {
        $nome = trim($_POST['nome'] ?? '');
        $idade = trim($_POST['idade_aproximada'] ?? '');
        $sexo = $_POST['sexo'] ?? null;
        $descricao = trim($_POST['descricao'] ?? '');
        $fotoUrl = 'img/cinza.png'; // Foto padrão caso não envie arquivo

        if (!empty($_FILES['foto']['name']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            $extensao = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
            $permitidas = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

            if (in_array($extensao, $permitidas, true)) {
                if (!is_dir('img')) {
                    mkdir('img', 0777, true);
                }

                $nomeArquivo = 'gato_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $extensao;
                $destino = 'img/' . $nomeArquivo;

                if (move_uploaded_file($_FILES['foto']['tmp_name'], $destino)) {
                    $fotoUrl = $destino;
                }
            }
        }

        $stmt = $conn->prepare("
            INSERT INTO gatos (nome, idade_aproximada, sexo, descricao, foto_url, status)
            VALUES (?, ?, ?, ?, ?, 'pendente_analise')
        ");
        $stmt->bind_param("sssss", $nome, $idade, $sexo, $descricao, $fotoUrl);
        $stmt->execute();
        $stmt->close();

        echo "<script>alert('Cadastro de \"" . addslashes($nome) . "\" enviado para análise do administrador!'); window.location.href='doar.php';</script>";
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catly - Doar</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: Arial, sans-serif; }
        body { min-height: 100vh; display: flex; flex-direction: column; color: #222; }
        header { padding: 20px 30px; border-bottom: 2px solid #ccc; font-size: 26px; font-weight: bold; }
        header span { color: #3498db; }

        /* Menu lateral e estrutura em colunas */
        .container { display: flex; flex: 1; }
        aside { width: 170px; border-right: 2px solid #ccc; display: flex; flex-direction: column; }
        aside a { padding: 15px; text-align: center; text-decoration: none; color: #222; border-bottom: 1px solid #ccc; }
        aside a:hover { background: #eef5fc; }
        aside a.ativo { background: #99ccff; font-weight: bold; }
        .direita { flex: 1; display: flex; flex-direction: column; }
        main { flex: 1; display: flex; }
        .col { flex: 1; padding: 30px 40px; display: flex; flex-direction: column; }
        .col:first-child { border-right: 2px solid #ccc; }

        /* Caixas, valores e botões */
        .titulo-box { align-self: center; border: 2px solid #222; border-radius: 15px; padding: 10px 28px; font-size: 18px; font-weight: bold; margin-bottom: 25px; }
        .valores { display: flex; flex-direction: column; gap: 10px; margin: 15px 0; }
        .valores button { width: 140px; padding: 8px; border: 1.5px solid #222; border-radius: 8px; background: #fff; cursor: pointer; text-align: left; font-size: 16px; }
        .valores button.selecionado, .valores button:hover { background: #99ccff; font-weight: bold; }
        .outro { margin: 15px 0 25px; font-size: 16px; }
        .outro input { border: none; border-bottom: 2px solid #222; width: 130px; padding: 4px; font-size: 16px; outline: none; }
        .form-box { border: 2px solid #222; border-radius: 28px; padding: 20px; display: flex; flex-direction: column; gap: 12px; margin: 12px 0 20px; }
        .form-box input, .form-box select, .form-box textarea { padding: 8px; border: 1px solid #aaa; border-radius: 6px; font-size: 14px; }
        .btn-acao { padding: 12px 24px; border: 2px solid #222; border-radius: 15px; background: #fff; font-weight: bold; cursor: pointer; transition: 0.2s; }
        .btn-acao:hover { background: #99ccff; }
        .btn-acao:active { transform: scale(0.97); }
        .btn-direita { align-self: flex-end; }
        .btn-esquerda { align-self: flex-start; }
        footer { border-top: 2px solid #ccc; padding: 15px; text-align: center; background: #99ccff; font-size: 14px; color: #555; }
        .label-foto { font-size: 13px; color: #555; }
        @media (max-width: 800px) { main { flex-direction: column; } .col:first-child { border-right: none; border-bottom: 2px solid #ccc; } }
    </style>
</head>
<body>
    <header>Cat<span>ly</span> 🐾</header>
    <div class="container">
        <aside>
            <a href="index.html">Home</a>
            <a href="doar.php" class="ativo">Doar</a>
            <a href="adotar.php">Adotar</a>
            <a href="adm.php">ADM</a>
        </aside>
        <div class="direita">
            <main>
                <section class="col">
                    <form method="POST" id="formDoacao" onsubmit="return validarDoacao()">
                        <input type="hidden" name="tipo_form" value="doacao">
                        <input type="hidden" name="valor" id="valorFinalDoacao">

                        <div class="titulo-box">Doar Financeiramente</div>
                        <p>Valores:</p>
                        <div class="valores" id="listaValores">
                            <button type="button" onclick="selecionarValor(this, 5)">R$ 5,00</button>
                            <button type="button" onclick="selecionarValor(this, 10)">R$ 10,00</button>
                            <button type="button" onclick="selecionarValor(this, 25)">R$ 25,00</button>
                            <button type="button" onclick="selecionarValor(this, 50)">R$ 50,00</button>
                        </div>
                        <div class="outro">
                            Outro valor: <input type="number" id="outroValor" min="1" step="0.01" placeholder="R$ 0,00" oninput="limparSelecao()">
                        </div>
                        <button type="submit" class="btn-acao btn-esquerda">Doar Agora</button>
                    </form>
                </section>

                <section class="col">
                    <div class="titulo-box">Doar um Gato</div>
                    <p>Formulário:</p>
                    <form id="formGato" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="tipo_form" value="gato">
                        <div class="form-box">
                            <input type="text" name="nome" id="nomeGato" placeholder="Nome do gato" required>
                            <input type="text" name="idade_aproximada" id="idadeGato" placeholder="Idade aproximada (ex: 1 ano)" required>
                            <select name="sexo" id="sexoGato" required>
                                <option value="">Selecione o sexo</option>
                                <option value="F">Fêmea</option>
                                <option value="M">Macho</option>
                            </select>
                            <textarea name="descricao" id="infoGato" rows="3" placeholder="Informações de saúde e temperamento" required></textarea>
                            <label for="fotoGato" class="label-foto">Foto do gato (opcional):</label>
                            <input type="file" name="foto" id="fotoGato" accept="image/*">
                        </div>
                        <button type="submit" class="btn-acao btn-direita">Enviar para análise</button>
                    </form>
                </section>
            </main>
            <footer>Rua dos Felinos, 123 - Centro | Contato: (11) 99999-9999 | CNPJ: 00.000.000/0001-00</footer>
        </div>
    </div>

    <script>
        let valorEscolhido = 0;

        function selecionarValor(botao, valor) {
            document.querySelectorAll('#listaValores button').forEach(b => b.classList.remove('selecionado'));
            botao.classList.add('selecionado');
            document.getElementById('outroValor').value = '';
            valorEscolhido = valor;
            document.getElementById('valorFinalDoacao').value = valor;
        }

        function limparSelecao() {
            document.querySelectorAll('#listaValores button').forEach(b => b.classList.remove('selecionado'));
            const val = Number(document.getElementById('outroValor').value);
            valorEscolhido = val;
            document.getElementById('valorFinalDoacao').value = val > 0 ? val : '';
        }

        // Garante que um valor positivo foi informado antes de enviar
        function validarDoacao() {
            if (!valorEscolhido || valorEscolhido <= 0) {
                alert('Selecione ou digite um valor válido para doar.');
                return false;
            }
            document.getElementById('valorFinalDoacao').value = valorEscolhido;
            return true;
        }
    </script>
</body>
</html>