<?php
session_start();

// Senha do administrador
$senhaCorreta = 'admin';

// Se clicou em Sair, encerra a sessão e volta para o login
if (isset($_GET['sair'])) {
    session_destroy();
    header("Location: adm.php");
    exit;
}

$erroLogin = '';

// Verifica o envio do formulário de senha
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'login') {
    $senhaDigitada = $_POST['senha'] ?? '';
    if ($senhaDigitada === $senhaCorreta) {
        $_SESSION['adm_logado'] = true;
        header("Location: adm.php");
        exit;
    } else {
        $erroLogin = 'Senha incorreta. Tente novamente.';
    }
}

// Se não estiver logado, exibe apenas a tela de senha e interrompe o restante da página
if (empty($_SESSION['adm_logado'])) {
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catly - Acesso ADM</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: Arial, sans-serif; }
        body { min-height: 100vh; display: flex; flex-direction: column; color: #222; }
        header { padding: 20px 30px; border-bottom: 2px solid #ccc; font-size: 26px; font-weight: bold; }
        header span { color: #3498db; }
        main { flex: 1; display: flex; align-items: center; justify-content: center; padding: 20px; }
        .login-box { width: 100%; max-width: 360px; border: 2px solid #222; border-radius: 22px; padding: 30px; text-align: center; }
        .login-box h2 { margin-bottom: 18px; font-size: 20px; }
        .login-box input { width: 100%; padding: 10px; border: 1.5px solid #222; border-radius: 8px; font-size: 15px; margin-bottom: 14px; }
        .login-box button { width: 100%; padding: 10px; border: 2px solid #222; border-radius: 12px; background: #99ccff; font-weight: bold; font-size: 15px; cursor: pointer; }
        .login-box button:hover { background: #7ab8f5; }
        .erro { color: #c00; font-size: 14px; margin-bottom: 12px; }
        .voltar { display: inline-block; margin-top: 14px; color: #555; font-size: 14px; text-decoration: none; }
        .voltar:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <header>Cat<span>ly</span> 🐾</header>
    <main>
        <form class="login-box" method="POST">
            <input type="hidden" name="acao" value="login">
            <h2>Área Restrita - ADM</h2>
            <?php if ($erroLogin): ?>
                <p class="erro"><?= htmlspecialchars($erroLogin) ?></p>
            <?php endif; ?>
            <input type="password" name="senha" placeholder="Digite a senha de administrador" required autofocus>
            <button type="submit">Entrar</button>
            <a href="index.html" class="voltar">← Voltar para o site</a>
        </form>
    </main>
</body>
</html>
<?php
    exit;
}

require_once 'conexao.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';
    $idGato = (int) ($_POST['id_gato'] ?? 0);

    if ($acao === 'aprovar' && $idGato > 0) {
        $stmt = $conn->prepare("UPDATE gatos SET status = 'disponivel' WHERE id = ?");
        $stmt->bind_param("i", $idGato);
        $stmt->execute();
        $stmt->close();
    } elseif ($acao === 'editar' && $idGato > 0) {
        $novoNome = trim($_POST['novo_nome'] ?? '');
        if ($novoNome !== '') {
            $stmt = $conn->prepare("UPDATE gatos SET nome = ? WHERE id = ?");
            $stmt->bind_param("si", $novoNome, $idGato);
            $stmt->execute();
            $stmt->close();
        }
    } elseif ($acao === 'excluir' && $idGato > 0) {
        $stmt = $conn->prepare("DELETE FROM gatos WHERE id = ?");
        $stmt->bind_param("i", $idGato);
        $stmt->execute();
        $stmt->close();
    }

    header("Location: adm.php");
    exit;
}

$totalDisponiveis = (int) $conn->query("SELECT COUNT(*) AS qtd FROM gatos WHERE status = 'disponivel'")->fetch_assoc()['qtd'];
$adocoesPendentes = (int) $conn->query("SELECT COUNT(*) AS qtd FROM solicitacoes_adocao WHERE status = 'pendente'")->fetch_assoc()['qtd'];
$gatosPendentes   = (int) $conn->query("SELECT COUNT(*) AS qtd FROM gatos WHERE status = 'pendente_analise'")->fetch_assoc()['qtd'];
$totalDoacoesFin  = (float) $conn->query("SELECT COALESCE(SUM(valor), 0) AS soma FROM doacoes_financeiras")->fetch_assoc()['soma'];
$gatos = $conn->query("SELECT id, nome, status FROM gatos ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catly - ADM</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: Arial, sans-serif; }
        body { min-height: 100vh; display: flex; flex-direction: column; color: #222; }
        header { padding: 20px 30px; border-bottom: 2px solid #ccc; font-size: 26px; font-weight: bold; }
        header span { color: #3498db; }
        .container { display: flex; flex: 1; }
        aside { width: 170px; border-right: 2px solid #ccc; display: flex; flex-direction: column; }
        aside a { padding: 15px; text-align: center; text-decoration: none; color: #222; border-bottom: 1px solid #ccc; }
        aside a:hover { background: #eef5fc; }
        aside a.ativo { background: #99ccff; font-weight: bold; }
        .direita { flex: 1; display: flex; flex-direction: column; }
        .barra-adm { display: flex; justify-content: space-between; padding: 12px 24px; border-bottom: 2px solid #ccc; }
        .barra-adm button { background: none; border: none; font-size: 15px; cursor: pointer; font-weight: bold; }
        .corpo-adm { flex: 1; display: flex; }
        .submenu { width: 180px; border-right: 2px solid #ccc; display: flex; flex-direction: column; }
        .submenu button { padding: 14px; border: none; border-bottom: 1px solid #ccc; background: #fff; cursor: pointer; font-size: 15px; }
        .submenu button.ativo { background: #99ccff; font-weight: bold; }
        main { flex: 1; display: flex; flex-direction: column; }
        .cards { display: flex; justify-content: space-around; gap: 20px; padding: 25px; border-bottom: 2px solid #ccc; flex-wrap: wrap; }
        .card { width: 200px; padding: 20px 15px; border: 2px solid #222; border-radius: 22px; text-align: center; }
        .card.azul { background: #99ccff; }
        .card strong { display: block; font-size: 22px; margin-top: 6px; }
        .linha { flex: 1; display: flex; align-items: center; justify-content: space-between; padding: 18px 30px; border-bottom: 2px solid #ccc; }
        .linha:last-child { border-bottom: none; }
        .gato-info { display: flex; align-items: center; gap: 20px; }
        .foto { width: 110px; height: 80px; border: 2px solid #222; border-radius: 18px; display: flex; align-items: center; justify-content: center; font-weight: bold; text-align: center; }
        .amarelo { background: #f9e699; }
        .verde { background: #ace8b4; }
        .acoes { display: flex; flex-direction: column; gap: 6px; }
        .acoes button { background: none; border: none; font-size: 15px; cursor: pointer; text-align: right; text-decoration: underline; }
        .acoes button.del { color: #c00; }
        footer { border-top: 2px solid #ccc; padding: 15px; text-align: center; background: #99ccff; font-size: 14px; color: #555; }
        .card small { display: block; margin-top: 6px; color: #444; }
        .acoes form { display: inline; }
        .acoes button.aprovar { color: #1b6e28; font-weight: bold; }
    </style>
</head>
<body>
    <header>Cat<span>ly</span> 🐾</header>
    <div class="container">
        <aside>
            <a href="index.html">Home</a>
            <a href="doar.php">Doar</a>
            <a href="adotar.php">Adotar</a>
            <a href="adm.php" class="ativo">ADM</a>
        </aside>
        <div class="direita">
            <div class="barra-adm">
                <span>☰ Usuário Administrador</span>
                <button onclick="if(confirm('Deseja sair do painel?')) location.href='adm.php?sair=1'">Sair</button>
            </div>
            <div class="corpo-adm">
                <div class="submenu">
                    <button id="tabDash" class="ativo" onclick="mudarAba('dash')">Dashboard</button>
                    <button id="tabGatos" onclick="mudarAba('gatos')">Gerenciar Gatos</button>
                </div>
                <main>
                    <div class="cards" id="areaCards">
                        <div class="card">Total de Gatos para Adoção:<strong id="totalGatos"><?= str_pad((string)$totalDisponiveis, 2, '0', STR_PAD_LEFT) ?></strong><small>Doações: R$ <?= number_format($totalDoacoesFin, 2, ',', '.') ?></small></div>
                        <div class="card azul">Adoções Pendentes de Aprovação:<strong><?= str_pad((string)$adocoesPendentes, 2, '0', STR_PAD_LEFT) ?></strong></div>
                        <div class="card">Doações de Gatos Pendentes:<strong><?= str_pad((string)$gatosPendentes, 2, '0', STR_PAD_LEFT) ?></strong></div>
                    </div>

                    <div id="listaGatos" style="flex:1; display:flex; flex-direction:column;">
                        <?php while ($gato = $gatos->fetch_assoc()): ?>
                            <?php
                                $id = (int) $gato['id'];
                                $nomeEsc = htmlspecialchars($gato['nome']);
                                $nomeJs = htmlspecialchars(json_encode($gato['nome']), ENT_QUOTES, 'UTF-8');
                                $status = $gato['status'];

                                if ($status === 'pendente_analise') {
                                    $corFoto = 'amarelo';
                                    $textoStatus = 'Pendente de aprovação';
                                } elseif ($status === 'disponivel') {
                                    $corFoto = 'verde';
                                    $textoStatus = 'Disponível para adoção';
                                } else {
                                    $corFoto = '';
                                    $textoStatus = 'Adotado';
                                }
                            ?>
                            <div class="linha">
                                <div class="gato-info">
                                    <div class="foto <?= $corFoto ?>">Foto<br>animal</div>
                                    <div><strong class="nome"><?= $nomeEsc ?></strong><p>Status: <?= $textoStatus ?></p></div>
                                </div>
                                <div class="acoes">
                                    <?php if ($status === 'pendente_analise'): ?>
                                        <form method="POST">
                                            <input type="hidden" name="acao" value="aprovar">
                                            <input type="hidden" name="id_gato" value="<?= $id ?>">
                                            <button type="submit" class="aprovar">Aprovar</button>
                                        </form>
                                    <?php endif; ?>
                                    <button type="button" onclick='editarGato(<?= $id ?>, <?= $nomeJs ?>)'>Editar</button>
                                    <form method="POST" onsubmit="return confirm('Remover este registro?')">
                                        <input type="hidden" name="acao" value="excluir">
                                        <input type="hidden" name="id_gato" value="<?= $id ?>">
                                        <button type="submit" class="del">Excluir</button>
                                    </form>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                    <form id="formEditar" method="POST" style="display:none;">
                        <input type="hidden" name="acao" value="editar">
                        <input type="hidden" name="id_gato" id="editIdGato">
                        <input type="hidden" name="novo_nome" id="editNovoNome">
                    </form>
                </main>
            </div>
            <footer>Rua dos Felinos, 123 - Centro | Contato: (11) 99999-9999 | CNPJ: 00.000.000/0001-00</footer>
        </div>
    </div>

    <script>
        function mudarAba(aba) {
            document.getElementById('tabDash').classList.toggle('ativo', aba === 'dash');
            document.getElementById('tabGatos').classList.toggle('ativo', aba === 'gatos');
            document.getElementById('areaCards').style.display = aba === 'dash' ? 'flex' : 'none';
        }

            function editarGato(id, nomeAtual) {
        const novoNome = prompt('Novo nome do gato:', nomeAtual);
        if (novoNome && novoNome.trim()) {
            document.getElementById('editIdGato').value = id;
            document.getElementById('editNovoNome').value = novoNome.trim();
            document.getElementById('formEditar').submit();
            }
        }
    </script>
</body>
</html>