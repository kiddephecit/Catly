<?php
require_once 'conexao.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nome_interessado'])) {
    $gatoId = (int) ($_POST['gato_id'] ?? 0);
    $nome = trim($_POST['nome_interessado']);
    $telefone = trim($_POST['telefone'] ?? '');

    $stmt = $conn->prepare("INSERT INTO solicitacoes_adocao (id_gato, nome_interessado, contato_interessado) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $gatoId, $nome, $telefone);
    $stmt->execute();
    $stmt->close();

    echo "<script>alert('Solicitação enviada!'); window.location.href='adotar.php';</script>";
    exit;
}

$sql = "SELECT id, nome, idade_aproximada, sexo, descricao, foto_url
        FROM gatos
        WHERE status = 'disponivel'
        ORDER BY id DESC";
$resultado = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catly - Adotar</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: Arial, sans-serif; }
        body { min-height: 100vh; display: flex; flex-direction: column; color: #222; }
        header { padding: 20px 30px; border-bottom: 2px solid #ccc; font-size: 26px; font-weight: bold; }
        header span { color: #3498db; }

        /* Menu lateral e lista de animais */
        .container { display: flex; flex: 1; }
        aside { width: 170px; border-right: 2px solid #ccc; display: flex; flex-direction: column; }
        aside a { padding: 15px; text-align: center; text-decoration: none; color: #222; border-bottom: 1px solid #ccc; }
        aside a:hover { background: #eef5fc; }
        aside a.ativo { background: #99ccff; font-weight: bold; }
        .direita { flex: 1; display: flex; flex-direction: column; }
        main { flex: 1; display: flex; flex-direction: column; }
        .item { flex: 1; display: flex; align-items: center; justify-content: space-between; padding: 20px 35px; border-bottom: 2px solid #ccc; gap: 20px; }
        .item:last-child { border-bottom: none; }
        .info { display: flex; align-items: center; gap: 25px; }
        .info img { width: 110px; height: 110px; object-fit: cover; border-radius: 20px; border: 2px solid #222; }
        .info h2 { margin-bottom: 6px; }
        .info p { color: #555; font-size: 15px; }
        .btn-adotar { min-width: 140px; padding: 14px 22px; border: 2px solid #222; border-radius: 16px; background: #fff; font-weight: bold; font-size: 16px; cursor: pointer; transition: 0.2s; }
        .btn-adotar:hover:not(:disabled) { background: #99ccff; }
        .btn-adotar:disabled { background: #ace8b4; cursor: default; }
        footer { border-top: 2px solid #ccc; padding: 15px; text-align: center; background: #99ccff; font-size: 14px; color: #555; }

        /* Modal de solicitação de adoção */
        .modal { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.4); align-items: center; justify-content: center; }
        .modal-box { background: #fff; border: 2px solid #222; border-radius: 16px; padding: 24px; width: 320px; display: flex; flex-direction: column; gap: 12px; }
        .modal-box input { padding: 8px; border: 1px solid #999; border-radius: 6px; }
        .modal-acoes { display: flex; justify-content: flex-end; gap: 10px; }
        .modal-acoes button { padding: 8px 14px; border: 1.5px solid #222; border-radius: 8px; cursor: pointer; background: #fff; font-weight: bold; }
    </style>
</head>

<body>
    <header>Cat<span>ly</span> 🐾</header>
    <div class="container">
        <aside>
            <a href="index.html">Home</a>
            <a href="doar.php">Doar</a>
            <a href="adotar.php" class="ativo">Adotar</a>
            <a href="adm.php">ADM</a>
        </aside>
        <div class="direita">
            <main>
                <?php while ($gato = $resultado->fetch_assoc()): ?>
                    <?php
                        $nome = htmlspecialchars($gato['nome']);
                        $sexo = $gato['sexo'] === 'M' ? 'Macho' : 'Fêmea';
                        $idade = $gato['idade_aproximada'] ?: 'Idade a consultar';
                        $descricao = $gato['descricao'] ?: 'Sem descrição.';
                        $foto = $gato['foto_url'] ?: 'img/cinza.png';
                        $nomeJs = htmlspecialchars(json_encode($gato['nome']), ENT_QUOTES, 'UTF-8');
                    ?>
                    <div class="item">
                        <div class="info">
                            <img src="<?= htmlspecialchars($foto) ?>" alt="<?= $nome ?>">
                            <div>
                                <h2><?= $nome ?></h2>
                                <p><?= $sexo ?> • <?= htmlspecialchars($idade) ?> • <?= htmlspecialchars($descricao) ?></p>
                            </div>
                        </div>
                        <button class="btn-adotar" onclick='abrirModal(this, <?= (int)$gato['id'] ?>, <?= $nomeJs ?>)'>Adotar</button>
                    </div>
                <?php endwhile; ?>
            </main>
            <footer>Rua dos Felinos, 123 - Centro | Contato: (11) 99999-9999 | CNPJ: 00.000.000/0001-00</footer>
        </div>
    </div>

    <div class="modal" id="modalAdocao">
        <form class="modal-box" method="POST">
            <h3 id="tituloModal">Adotar</h3>
            <input type="hidden" name="gato_id" id="idGatoModal">
            <input type="text" name="nome_interessado" placeholder="Seu nome completo" required>
            <input type="tel" name="telefone" placeholder="Seu telefone / WhatsApp" required>
            <div class="modal-acoes">
                <button type="button" onclick="fecharModal()">Cancelar</button>
                <button type="submit" style="background:#99ccff;">Confirmar</button>
            </div>
        </form>
    </div>

    <script>
        function abrirModal(botao, idGato, nomeGato) {
            document.getElementById('idGatoModal').value = idGato;
            document.getElementById('tituloModal').innerText = 'Adotar ' + nomeGato;
            document.getElementById('modalAdocao').style.display = 'flex';
        }

        function fecharModal() {
            document.getElementById('modalAdocao').style.display = 'none';
        }
    </script>
</body>
</html>