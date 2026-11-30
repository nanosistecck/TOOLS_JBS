<?php

/**
 * Instalador oculto para hospedagem compartilhada.
 *
 * Fail-closed: sem INSTALL_TOKEN (mínimo 16 caracteres) a página responde 404.
 * Nenhum comando do visitante é executado: apenas etapas de uma lista fixa.
 */

declare(strict_types=1);

$basePath = dirname(__DIR__);

/**
 * Lê somente a chave INSTALL_TOKEN do .env, sem carregar ou expor as demais.
 */
function installer_token(string $basePath): string
{
    $fromEnv = getenv('INSTALL_TOKEN');
    if (is_string($fromEnv) && $fromEnv !== '') {
        return $fromEnv;
    }

    $envFile = $basePath . '/.env';
    if (!is_readable($envFile)) {
        return '';
    }

    foreach (file($envFile, FILE_IGNORE_NEW_LINES) as $line) {
        if (preg_match('/^\s*INSTALL_TOKEN\s*=\s*(.*)$/', $line, $matches) === 1) {
            $value = trim($matches[1]);
            $value = trim($value, "\"'");
            return $value;
        }
    }

    return '';
}

$token = installer_token($basePath);

if ($token === '' || strlen($token) < 16) {
    http_response_code(404);
    exit;
}

$steps = [
    'env' => [
        'label' => 'Criar .env a partir de .env.example (se não existir)',
        'run' => static function () use ($basePath): array {
            $source = $basePath . '/.env.example';
            $target = $basePath . '/.env';
            if (file_exists($target)) {
                return [0, '.env já existe — nada foi alterado.'];
            }
            if (!is_readable($source)) {
                return [1, '.env.example não encontrado.'];
            }
            return copy($source, $target)
                ? [0, '.env criado. Configure DB_*, APP_URL e APP_DEBUG antes de continuar.']
                : [1, 'Não foi possível criar .env (permissão negada).'];
        },
    ],
    'composer' => [
        'label' => 'Instalar dependências (composer install)',
        'args' => ['composer', 'install', '--no-interaction', '--prefer-dist', '--optimize-autoloader'],
    ],
    'key' => [
        'label' => 'Gerar APP_KEY',
        'args' => [PHP_BINARY, 'artisan', 'key:generate', '--force'],
    ],
    'migrate' => [
        'label' => 'Rodar migrations',
        'args' => [PHP_BINARY, 'artisan', 'migrate', '--force'],
    ],
    'storage' => [
        'label' => 'Criar link de storage',
        'args' => [PHP_BINARY, 'artisan', 'storage:link'],
    ],
    'clear' => [
        'label' => 'Limpar caches',
        'args' => [PHP_BINARY, 'artisan', 'config:clear'],
        'extra' => [
            [PHP_BINARY, 'artisan', 'cache:clear'],
            [PHP_BINARY, 'artisan', 'route:clear'],
            [PHP_BINARY, 'artisan', 'view:clear'],
        ],
    ],
];

/**
 * Executa um argumento whitelisted com proc_open, sem shell.
 */
function installer_run(array $args, string $basePath): array
{
    $descriptors = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];
    $pipes = [];
    $process = @proc_open($args, $descriptors, $pipes, $basePath, null, ['bypass_shell' => true]);

    if (!is_resource($process)) {
        return [1, 'Não foi possível iniciar o comando.'];
    }

    fclose($pipes[0]);
    $output = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exitCode = proc_close($process);

    if (strlen($output) > 8000) {
        $output = mb_substr($output, 0, 8000) . "\n... (saída truncada)";
    }

    return [$exitCode, $output];
}

$results = [];
$error = '';
$removed = false;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $postedToken = (string) ($_POST['token'] ?? '');

    if (!hash_equals($token, $postedToken)) {
        http_response_code(403);
        exit;
    }

    if (isset($_POST['remove'])) {
        $removed = @unlink(__FILE__);
    } else {
        $selected = $_POST['steps'] ?? [];
        if (!is_array($selected)) {
            $selected = [];
        }

        foreach ($steps as $key => $step) {
            if (!isset($selected[$key])) {
                continue;
            }

            if (isset($step['run'])) {
                $results[$key] = $step['run']();
                continue;
            }

            $commands = array_merge([$step['args']], $step['extra'] ?? []);
            $combined = [0, ''];
            foreach ($commands as $args) {
                [$code, $output] = installer_run($args, $basePath);
                $combined[0] = $combined[0] === 0 ? $code : $combined[0];
                $combined[1] .= $output . "\n";
            }
            $results[$key] = $combined;
        }
    }
}

?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="robots" content="noindex,nofollow">
<title>Instalação</title>
<style>
body { font-family: system-ui, sans-serif; margin: 0; background: #f3f6fb; color: #10223b; }
main { max-width: 720px; margin: 40px auto; padding: 24px; background: #fff; border: 1px solid #d7e0ef; border-radius: 14px; }
h1 { margin-top: 0; font-size: 1.4rem; }
label { display: block; margin: 10px 0; }
input[type="password"] { width: 100%; box-sizing: border-box; padding: 10px; border: 1px solid #b9c7dd; border-radius: 8px; }
button { margin-top: 16px; padding: 11px 18px; border: 0; border-radius: 8px; background: #003366; color: #fff; cursor: pointer; }
pre { white-space: pre-wrap; background: #f3f6fb; padding: 12px; border-radius: 8px; overflow-x: auto; font-size: .85rem; }
.ok { color: #0a7d3c; } .fail { color: #c62828; }
small { color: #4a5b73; }
</style>
</head>
<body>
<main>
<?php if ($removed): ?>
    <h1>Instalador removido</h1>
    <p>O arquivo <code>.install.php</code> foi apagado.</p>
<?php else: ?>
    <h1>Instalação da aplicação</h1>
    <small>Página protegida por token. Apague este arquivo após o uso.</small>

    <?php if ($error !== ''): ?><p class="fail"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

    <?php if ($results): ?>
        <h2>Resultado</h2>
        <?php foreach ($results as $key => [$code, $output]): ?>
            <p><strong><?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>:</strong>
                <span class="<?= $code === 0 ? 'ok' : 'fail' ?>"><?= $code === 0 ? 'OK' : 'Falha (' . (int) $code . ')' ?></span>
            </p>
            <?php if (trim((string) $output) !== ''): ?>
                <pre><?= htmlspecialchars((string) $output, ENT_QUOTES, 'UTF-8') ?></pre>
            <?php endif; ?>
        <?php endforeach; ?>
    <?php endif; ?>

    <form method="post">
        <label>Token
            <input type="password" name="token" required autocomplete="off">
        </label>

        <fieldset>
            <legend>Etapas</legend>
            <?php foreach ($steps as $key => $step): ?>
                <label><input type="checkbox" name="steps[<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>]" value="1">
                    <?= htmlspecialchars($step['label'], ENT_QUOTES, 'UTF-8') ?></label>
            <?php endforeach; ?>
        </fieldset>

        <button type="submit">Executar etapas selecionadas</button>
    </form>

    <form method="post" onsubmit="return confirm('Apagar o instalador?');">
        <label>Token para remover o instalador
            <input type="password" name="token" required autocomplete="off">
        </label>
        <button type="submit" name="remove" value="1">Remover instalador</button>
    </form>
<?php endif; ?>
</main>
</body>
</html>
