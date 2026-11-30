<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">

    <!-- Título fixo -->
    <title inertia>{{ config('app.name', 'Tools Forms - Micro SaaS para Escritórios') }}</title>

    <!-- ======================================================
         🔥 SEO ESSENCIAL (FIXO)
    ======================================================= -->
    <meta name="title" content="Tools Forms - Micro SaaS para Escritórios">
    <meta name="description" content="Tools Forms é um micro SaaS em formato de Web App que oferece ferramentas inteligentes para serviços administrativos e de escritório, formulários automáticos, documentos, organização e produtividade corporativa.">
    <meta name="keywords" content="micro saas, forms, escritório, automação, formulários online, produtividade, workflow, documentos, ferramentas corporativas, web app, serviços administrativos">

    <meta name="application-name" content="Tools Forms">
    <meta name="category" content="Business Software, Office Productivity">
    <meta name="classification" content="Business, SaaS, Office Tools">
    <meta name="subject" content="Micro SaaS Web App para serviços de escritório">
    <meta name="rating" content="safe for work">
    <meta name="robots" content="index, follow">

    <meta name="author" content="Nanosistecck">
    <meta name="owner" content="Tools Forms">
    <meta name="copyright" content="2025 Tools Forms">

    <!-- ======================================================
         🔵 OPEN GRAPH (FIXO)
    ======================================================= -->
    <meta property="og:type" content="website">
    <meta property="og:title" content="Tools Forms - Micro SaaS para Escritórios">
    <meta property="og:description" content="Web App com ferramentas automatizadas para serviços de escritório: formulários, documentos, organização, produtividade e fluxos de trabalho.">
    <meta property="og:site_name" content="Tools Forms">
    <meta property="og:url" content="https://toolsforms.com.br/">
    <meta property="og:image" content="/pwa-512x512.png">

    <!-- ======================================================
         🐦 TWITTER CARDS (FIXO)
    ======================================================= -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Tools Forms - Micro SaaS para Escritórios">
    <meta name="twitter:description" content="Ferramentas e automações para serviços administrativos e escritório. Web App moderno e eficiente.">
    <meta name="twitter:image" content="/pwa-512x512.png">

    <!-- ======================================================
         📱 PWA
    ======================================================= -->
    <meta name="theme-color" content="#ffffff">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">

    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <link rel="icon" href="/favicon.ico">

    <title>Deploy do Projeto</title>
</head>
<body>
    <h1>Deploy do Projeto</h1>

    <!-- Formulário para acionar o deploy -->
    <form method="POST" action="">
        <button type="submit" name="deploy">Realizar Deploy Manual</button>
    </form>
    <br>
    <br>

<?php

// Obtém o payload enviado pelo GitHub
$json = file_get_contents('php://input');
$data = json_decode($json, true);

// Verifica se o evento é um "push"
if ($data['ref'] === 'refs/heads/App_Tools') { // Certifique-se de que este é o branch correto
    // Caminho do seu projeto na Hostinger
    //$repo_path = '/home/u234567638/public_html/ferramentasExternas';
    $repo_path = 'public_html/ferramentasExternas';

    // Comandos de atualização do repositório
    $output = shell_exec("cd {$repo_path} && git pull origin App_Tools");
    //cd public_html/ferramentasExternas && git pull origin App_Tools

    // Salva o log (opcional)
    file_put_contents($repo_path . "public/deploy.log", date('Y-m-d H:i:s') . "\n" . $output . "\n", FILE_APPEND);

    echo "Deploy realizado!";
} else {
    echo "[ Nenhum deploy Automático necessário. ] <br><br>";
}

function executarDeploy() {
    try {
        // Caminho do repositório
        $repo_path = 'public_html/ferramentasExternas';
        
        // Comando git para puxar as atualizações
        $output = shell_exec("cd {$repo_path} && git pull origin App_Tools");
    
        // Verifique se o comando foi bem-sucedido
        if ($output === null) {
            echo "Erro ao executar o comando git pull. <br>";
        }
    
        // Caminho completo para o arquivo de log
        $log_file = $repo_path . "/public/deploy.log";
    
        // Verifica se o diretório existe e tem permissões de escrita
        if (!is_dir($repo_path . "/public")) {
            mkdir($repo_path . "/public", 0777, true);  // Cria o diretório, se necessário
        }
    
        if (!is_writable($log_file)) {
            throw new Exception("Erro: O arquivo de log não tem permissões de escrita.");
        }
    
        // Grava o log com a data e o output do comando git
        file_put_contents($log_file, date('Y-m-d H:i:s') . "\n" . $output . "\n", FILE_APPEND);
    
        // Mensagem de sucesso
        echo "Deploy manual realizado!";
        
    } catch (Exception $e) {
        // Em caso de erro, grava a mensagem no log
        $log_file = $repo_path . "/public/deploy.log";
        file_put_contents($log_file, date('Y-m-d H:i:s') . " - Erro: " . $e->getMessage() . "\n", FILE_APPEND);
    
        // Exibe a mensagem de erro para depuração
        echo "Erro durante o deploy: " . $e->getMessage();
    }
}

// Verifica se o botão de deploy foi pressionado
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['deploy'])) {
    executarDeploy();
}

?>


</body>
</html>