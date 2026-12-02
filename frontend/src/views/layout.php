<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo) ?> | GP4</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<?php if (isset($_SESSION['usuario'])): ?>
    <div class="estrutura">
        <aside>
            <span class="marca"><b aria-hidden="true">✓</b> GP4 <small>Controle de Qualidade</small></span>
            <details class="menu" open><summary>Menu</summary><nav aria-label="Menu principal">
                <?php foreach ($menu as $chave => $nome): ?>
                    <a href="<?= e(url($chave)) ?>" <?= $pagina === $chave ? 'aria-current="page"' : '' ?>><?= e($nome) ?></a>
                <?php endforeach; ?>
            </nav></details>
        </aside>
        <div class="area">
            <header class="barra">
                <span><?= e($_SESSION['usuario']['nome']) ?> <small><?= e($_SESSION['usuario']['perfil']) ?></small></span>
                <form method="post" action="<?= e(url('sair')) ?>"><?php csrf(); ?><button class="secundario">Sair</button></form>
            </header>
            <main id="conteudo">
                <?php if ($aviso): ?><p role="status" class="card"><?= e($aviso) ?></p><?php endif; ?>
                <?php if ($erro): ?><p role="alert" class="card erro"><?= e($erro) ?></p><?php endif; ?>
                <?= $conteudo ?>
            </main>
        </div>
    </div>
<?php else: ?>
    <main class="entrada">
        <section class="entrada-marca"><span class="marca"><b aria-hidden="true">✓</b> GP4 <small>Controle de Qualidade</small></span>
            <h1>Acompanhe a qualidade de cada lote</h1><p>Inspeções, checklists e evidências.</p>
        </section>
        <section class="entrada-form"><form method="post" action="<?= e(url('login')) ?>">
            <h2>Entrar no sistema</h2>
            <?php if ($erro): ?><p role="alert" class="erro"><?= e($erro) ?></p><?php endif; ?>
            <?php csrf();
            campo('email', 'E-mail', $_POST['email'] ?? '', 'email', 'required autocomplete="username"');
            campo('senha', 'Senha', '', 'password', 'required autocomplete="current-password"'); ?>
            <button>Entrar</button>
        </form></section>
    </main>
<?php endif; ?>
</body>
</html>
