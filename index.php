<?php
/**
 * InstaladorPro v2.0 - Instalador Automático de Stacks Docker
 *
 * Híbrido: Stacks embutidas + Carregamento dinâmico do GitHub
 * Suporta múltiplas arquiteturas com cache inteligente
 */

session_start();
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Configurações
define('APP_NAME', 'Instalador Automático');
define('APP_VERSION', '2.1.0');
define('GITHUB_USER', 'Alexdejesus584');
define('GITHUB_REPO', 'instalador-pro-m2');
define('GITHUB_BRANCH', 'main');
define('GITHUB_RAW_URL', 'https://raw.githubusercontent.com/' . GITHUB_USER . '/' . GITHUB_REPO . '/' . GITHUB_BRANCH);
define('GITHUB_API_URL', 'https://api.github.com/repos/' . GITHUB_USER . '/' . GITHUB_REPO . '/contents/stacks');

// Cache
define('CACHE_DIR', __DIR__ . '/cache');
define('CACHE_TIME', 300); // 5 minutos

// Criar pasta de cache
if (!is_dir(CACHE_DIR)) {
    mkdir(CACHE_DIR, 0755, true);
}

/**
 * Busca arquivo do GitHub com contexto HTTP
 */
function fetchFromGitHub($path) {
    $url = GITHUB_RAW_URL . '/' . $path;

    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'header' => [
                'User-Agent: InstaladorPro/2.1',
                'Accept: application/vnd.github.v3+json'
            ],
            'timeout' => 10
        ]
    ]);

    $content = @file_get_contents($url, false, $context);
    return $content;
}

/**
 * Lista stacks do GitHub com cache
 */
function listStacksFromGitHub() {
    $cacheFile = CACHE_DIR . '/stacks_list.json';

    // Verificar cache
    if (file_exists($cacheFile) && (time() - filemtime($cacheFile)) < CACHE_TIME) {
        $cached = json_decode(file_get_contents($cacheFile), true);
        return $cached ?: [];
    }

    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'header' => [
                'User-Agent: InstaladorPro/2.1',
                'Accept: application/vnd.github.v3+json'
            ],
            'timeout' => 10
        ]
    ]);

    $response = @file_get_contents(GITHUB_API_URL, false, $context);

    if ($response === false) {
        return [];
    }

    $data = json_decode($response, true);
    $stacks = [];

    if (is_array($data)) {
        foreach ($data as $item) {
            if ($item['type'] === 'dir') {
                $stacks[] = $item['name'];
            }
        }
    }

    // Salvar no cache
    if (!empty($stacks)) {
        file_put_contents($cacheFile, json_encode($stacks));
    }

    return $stacks;
}

/**
 * Busca config.json de uma stack do GitHub
 */
function getStackConfigFromGitHub($stackId) {
    $cacheFile = CACHE_DIR . "/stack_{$stackId}.json";

    // Verificar cache
    if (file_exists($cacheFile) && (time() - filemtime($cacheFile)) < CACHE_TIME) {
        $cached = json_decode(file_get_contents($cacheFile), true);
        return $cached ?: null;
    }

    $configContent = fetchFromGitHub("stacks/{$stackId}/config.json");

    if ($configContent === false) {
        return null;
    }

    $config = json_decode($configContent, true);

    if ($config) {
        // Salvar no cache
        file_put_contents($cacheFile, $configContent);
        return $config;
    }

    return null;
}

/**
 * Busca docker-compose.yml de uma stack do GitHub
 */
function getStackDockerComposeFromGitHub($stackId) {
    return fetchFromGitHub("stacks/{$stackId}/docker-compose.yml");
}

/**
 * Busca traefik.yml de uma stack do GitHub
 */
function getStackTraefikFromGitHub($stackId) {
    return fetchFromGitHub("stacks/{$stackId}/traefik.yml");
}

/**
 * Gera senha aleatória
 */
function generatePassword($length = 32) {
    return bin2hex(random_bytes($length / 2));
}

/**
 * Gera API Key aleatória
 */
function generateApiKey() {
    return bin2hex(random_bytes(32));
}

// Stacks disponíveis
$stacks = [
    'basico' => [
        'name' => 'Básico',
        'description' => 'Portainer + Traefik',
        'icon' => 'fa-layer-group',
        'color' => '#3b82f6',
        'services' => ['Portainer', 'Traefik'],
        'fields' => [
            ['name' => 'traefik_domain', 'label' => 'Domínio do Traefik', 'placeholder' => 'traefik.seudominio.com'],
            ['name' => 'portainer_domain', 'label' => 'Domínio do Portainer', 'placeholder' => 'portainer.seudominio.com'],
            ['name' => 'email', 'label' => 'E-mail', 'placeholder' => 'seu@email.com', 'type' => 'email']
        ]
    ],
    'typebot' => [
        'name' => 'Typebot Stack',
        'description' => 'Apenas Typebot',
        'icon' => 'fa-robot',
        'color' => '#8b5cf6',
        'services' => ['Typebot Builder', 'Typebot Viewer', 'PostgreSQL', 'MinIO'],
        'fields' => [
            ['name' => 'typebot_builder_domain', 'label' => 'Domínio do Typebot Builder', 'placeholder' => 'typebot.seudominio.com'],
            ['name' => 'typebot_viewer_domain', 'label' => 'Domínio do Bot (Viewer)', 'placeholder' => 'bot.seudominio.com'],
            ['name' => 'storage_domain', 'label' => 'Domínio do Storage', 'placeholder' => 'storage.seudominio.com'],
            ['name' => 'email', 'label' => 'E-mail', 'placeholder' => 'seu@email.com', 'type' => 'email']
        ]
    ],
    'evolution' => [
        'name' => 'Evolution Stack',
        'description' => 'Apenas Evolution API',
        'icon' => 'fa-whatsapp',
        'iconType' => 'fab',
        'color' => '#22c55e',
        'services' => ['Evolution API', 'PostgreSQL', 'Redis'],
        'fields' => [
            ['name' => 'evolution_domain', 'label' => 'Domínio da Evolution API', 'placeholder' => 'api.seudominio.com'],
            ['name' => 'email', 'label' => 'E-mail', 'placeholder' => 'seu@email.com', 'type' => 'email']
        ]
    ],
    'n8n' => [
        'name' => 'N8N Stack',
        'description' => 'Apenas N8N',
        'icon' => 'fa-project-diagram',
        'color' => '#f97316',
        'services' => ['N8N', 'PostgreSQL', 'Redis'],
        'fields' => [
            ['name' => 'n8n_domain', 'label' => 'Domínio do N8N', 'placeholder' => 'n8n.seudominio.com'],
            ['name' => 'email', 'label' => 'E-mail', 'placeholder' => 'seu@email.com', 'type' => 'email']
        ]
    ],
    'n8n_queue' => [
        'name' => 'N8N Queue Stack',
        'description' => 'N8N com modo fila',
        'icon' => 'fa-list-check',
        'color' => '#f97316',
        'services' => ['N8N Main', 'N8N Worker', 'PostgreSQL', 'Redis'],
        'fields' => [
            ['name' => 'n8n_domain', 'label' => 'Domínio do N8N', 'placeholder' => 'n8n.seudominio.com'],
            ['name' => 'workers', 'label' => 'Número de Workers', 'placeholder' => '2', 'type' => 'number'],
            ['name' => 'email', 'label' => 'E-mail', 'placeholder' => 'seu@email.com', 'type' => 'email']
        ]
    ],
    'php' => [
        'name' => 'PHP Stack',
        'description' => 'PHP + MySQL + phpMyAdmin',
        'icon' => 'fa-php',
        'iconType' => 'fab',
        'color' => '#6366f1',
        'services' => ['PHP', 'MySQL', 'phpMyAdmin'],
        'fields' => [
            ['name' => 'php_domain', 'label' => 'Domínio do PHP', 'placeholder' => 'app.seudominio.com'],
            ['name' => 'phpmyadmin_domain', 'label' => 'Domínio do phpMyAdmin', 'placeholder' => 'phpmyadmin.seudominio.com'],
            ['name' => 'email', 'label' => 'E-mail', 'placeholder' => 'seu@email.com', 'type' => 'email']
        ]
    ],
    'baserow' => [
        'name' => 'Baserow Stack',
        'description' => 'Apenas Baserow',
        'icon' => 'fa-table',
        'color' => '#06b6d4',
        'services' => ['Baserow', 'PostgreSQL', 'Redis'],
        'fields' => [
            ['name' => 'baserow_domain', 'label' => 'Domínio do Baserow', 'placeholder' => 'baserow.seudominio.com'],
            ['name' => 'email', 'label' => 'E-mail', 'placeholder' => 'seu@email.com', 'type' => 'email']
        ]
    ],
    'pgadmin' => [
        'name' => 'PgAdmin Stack',
        'description' => 'Apenas PgAdmin',
        'icon' => 'fa-database',
        'color' => '#0ea5e9',
        'services' => ['PgAdmin'],
        'fields' => [
            ['name' => 'pgadmin_domain', 'label' => 'Domínio do PgAdmin', 'placeholder' => 'pgadmin.seudominio.com'],
            ['name' => 'pgadmin_email', 'label' => 'E-mail do Admin', 'placeholder' => 'admin@seudominio.com', 'type' => 'email']
        ]
    ],
    'nocobase' => [
        'name' => 'Nocobase Stack',
        'description' => 'Apenas Nocobase',
        'icon' => 'fa-cubes',
        'color' => '#ec4899',
        'services' => ['Nocobase', 'PostgreSQL'],
        'fields' => [
            ['name' => 'nocobase_domain', 'label' => 'Domínio do Nocobase', 'placeholder' => 'nocobase.seudominio.com'],
            ['name' => 'email', 'label' => 'E-mail', 'placeholder' => 'seu@email.com', 'type' => 'email']
        ]
    ],
    'wordpress' => [
        'name' => 'WordPress Stack',
        'description' => 'WordPress com SQLite',
        'icon' => 'fa-wordpress',
        'iconType' => 'fab',
        'color' => '#3b82f6',
        'services' => ['WordPress', 'SQLite'],
        'fields' => [
            ['name' => 'wordpress_domain', 'label' => 'Domínio do WordPress', 'placeholder' => 'www.seudominio.com'],
            ['name' => 'email', 'label' => 'E-mail', 'placeholder' => 'seu@email.com', 'type' => 'email']
        ]
    ],
    'completo' => [
        'name' => 'Stack Completa',
        'description' => 'Traefik + Portainer + N8N + Evolution + Typebot',
        'icon' => 'fa-server',
        'color' => '#8b5cf6',
        'services' => ['Traefik', 'Portainer', 'N8N', 'Evolution API', 'Typebot', 'PostgreSQL', 'Redis'],
        'fields' => [
            ['name' => 'traefik_domain', 'label' => 'Domínio do Traefik', 'placeholder' => 'traefik.seudominio.com'],
            ['name' => 'portainer_domain', 'label' => 'Domínio do Portainer', 'placeholder' => 'portainer.seudominio.com'],
            ['name' => 'n8n_domain', 'label' => 'Domínio do N8N', 'placeholder' => 'n8n.seudominio.com'],
            ['name' => 'evolution_domain', 'label' => 'Domínio da Evolution', 'placeholder' => 'api.seudominio.com'],
            ['name' => 'typebot_domain', 'label' => 'Domínio do Typebot', 'placeholder' => 'typebot.seudominio.com'],
            ['name' => 'bot_domain', 'label' => 'Domínio do Bot', 'placeholder' => 'bot.seudominio.com'],
            ['name' => 'email', 'label' => 'E-mail', 'placeholder' => 'seu@email.com', 'type' => 'email']
        ]
    ]
];

/**
 * Substitui variáveis no template
 */
function replaceVariables($template, $variables) {
    foreach ($variables as $key => $value) {
        $template = str_replace('${' . $key . '}', $value, $template);
        $template = str_replace('$' . $key, $value, $template);
    }
    return $template;
}

/**
 * Carrega todas as stacks (embutidas + GitHub)
 */
function loadAllStacks() {
    global $stacks;

    // Começar com stacks embutidas
    $allStacks = $stacks;

    // Tentar carregar do GitHub
    $githubStackIds = listStacksFromGitHub();

    foreach ($githubStackIds as $stackId) {
        // Não sobrescrever stacks embutidas
        if (isset($allStacks[$stackId])) {
            continue;
        }

        $config = getStackConfigFromGitHub($stackId);
        if ($config) {
            $config['id'] = $stackId;
            $config['source'] = 'github';
            $allStacks[$stackId] = $config;
        }
    }

    return $allStacks;
}

// API: Limpar cache
if (isset($_GET['api']) && $_GET['api'] === 'clear-cache') {
    $files = glob(CACHE_DIR . '/*');
    foreach ($files as $file) {
        if (is_file($file)) {
            unlink($file);
        }
    }
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => 'Cache limpo']);
    exit;
}

// API para gerar script
if (isset($_POST['action']) && $_POST['action'] === 'generate') {
    header('Content-Type: application/json');

    $stackId = $_POST['stack'] ?? '';
    $allStacks = loadAllStacks();

    if (!isset($allStacks[$stackId])) {
        echo json_encode(['success' => false, 'error' => 'Stack não encontrada']);
        exit;
    }

    $stackConfig = $allStacks[$stackId];
    $source = $stackConfig['source'] ?? 'embedded';

    // Coletar inputs do usuário
    $userInputs = [];
    if (isset($stackConfig['fields']) && is_array($stackConfig['fields'])) {
        foreach ($stackConfig['fields'] as $field) {
            $key = $field['name'];
            if (isset($_POST[$key])) {
                $userInputs[$key] = trim($_POST[$key]);
            }
        }
    }

    // Gerar senhas automáticas
    $autoGenerated = [];
    if (isset($stackConfig['autoGenerate']) && is_array($stackConfig['autoGenerate'])) {
        foreach ($stackConfig['autoGenerate'] as $key => $length) {
            $autoGenerated[$key] = generatePassword($length);
        }
    } else {
        // Padrão para stacks embutidas
        $autoGenerated = [
            'POSTGRES_PASSWORD' => generatePassword(20),
            'REDIS_PASSWORD' => generatePassword(20),
            'MYSQL_PASSWORD' => generatePassword(20),
            'MYSQL_ROOT_PASSWORD' => generatePassword(20),
            'EVOLUTION_API_KEY' => generateApiKey(),
            'N8N_ENCRYPTION_KEY' => generateApiKey(),
            'MINIO_ROOT_PASSWORD' => generatePassword(20),
            'TYPEBOT_ENCRYPTION_SECRET' => generateApiKey(),
            'NEXTAUTH_SECRET' => generateApiKey()
        ];
    }

    // Combinar variáveis
    $variables = array_merge($userInputs, $autoGenerated);

    // Gerar script (será implementado abaixo)
    $result = generateInstallScript($stackId, $stackConfig, $variables);

    echo json_encode([
        'success' => true,
        'script' => $result['script'],
        'credentials' => $result['credentials'],
        'stack' => $stackConfig['name'],
        'source' => $source
    ]);
    exit;
}

// Função para gerar script de instalação
function generateInstallScript($stackId, $config, $passwords) {
    $email = $config['email'] ?? 'admin@exemplo.com';
    
    $script = "#!/bin/bash\n\n";
    $script .= "#===============================================================================\n";
    $script .= "# INSTALADOR AUTOMÁTICO - " . strtoupper($stackId) . "\n";
    $script .= "# Gerado em: " . date('d/m/Y H:i:s') . "\n";
    $script .= "#===============================================================================\n\n";
    
    $script .= "set -e\n\n";
    
    $script .= "echo '🚀 Iniciando instalação...'\n\n";
    
    // Instalar Docker se não existir
    $script .= "# Verificar/Instalar Docker\n";
    $script .= "if ! command -v docker &> /dev/null; then\n";
    $script .= "    echo '📦 Instalando Docker...'\n";
    $script .= "    curl -fsSL https://get.docker.com | sh\n";
    $script .= "    systemctl start docker && systemctl enable docker\n";
    $script .= "fi\n\n";
    
    // Criar diretórios
    $script .= "# Criar diretórios\n";
    $script .= "mkdir -p /opt/{$stackId}\n";
    $script .= "cd /opt/{$stackId}\n\n";
    
    // Criar rede
    $script .= "# Criar rede Docker\n";
    $script .= "docker network create proxy 2>/dev/null || true\n\n";
    
    // Gerar docker-compose baseado na stack
    $script .= "# Criar docker-compose.yml\n";
    $script .= "cat > docker-compose.yml << 'DOCKERCOMPOSE'\n";
    $script .= generateDockerCompose($stackId, $config, $passwords);
    $script .= "\nDOCKERCOMPOSE\n\n";
    
    // Criar configuração do Traefik se necessário
    if (in_array($stackId, ['basico', 'completo']) || isset($config['traefik_domain'])) {
        $script .= "# Criar configuração do Traefik\n";
        $script .= "mkdir -p traefik/config traefik/certs\n";
        $script .= "cat > traefik/traefik.yml << 'TRAEFIKCONFIG'\n";
        $script .= generateTraefikConfig($email);
        $script .= "\nTRAEFIKCONFIG\n\n";
        $script .= "touch traefik/certs/acme.json && chmod 600 traefik/certs/acme.json\n\n";
    }
    
    // Corrigir permissões
    $script .= "# Corrigir permissões\n";
    if (strpos($stackId, 'n8n') !== false || $stackId === 'completo') {
        $script .= "mkdir -p n8n/data && chown -R 1000:1000 n8n/data\n";
    }
    if (strpos($stackId, 'evolution') !== false || $stackId === 'completo') {
        $script .= "mkdir -p evolution/instances && chown -R 1000:1000 evolution\n";
    }
    $script .= "\n";
    
    // Iniciar containers
    $script .= "# Iniciar containers\n";
    $script .= "docker compose up -d\n\n";
    
    // Aguardar
    $script .= "echo '⏳ Aguardando serviços iniciarem...'\n";
    $script .= "sleep 15\n\n";
    
    // Verificar
    $script .= "# Verificar status\n";
    $script .= "docker ps\n\n";
    
    // Mostrar credenciais
    $script .= "echo ''\n";
    $script .= "echo '✅ ============================================'\n";
    $script .= "echo '✅ INSTALAÇÃO CONCLUÍDA!'\n";
    $script .= "echo '✅ ============================================'\n";
    $script .= "echo ''\n";
    $script .= "echo '📋 URLS DE ACESSO:'\n";
    
    foreach ($config as $key => $value) {
        if (strpos($key, 'domain') !== false && !empty($value)) {
            $label = ucfirst(str_replace(['_domain', '_'], ['', ' '], $key));
            $script .= "echo '   {$label}: https://{$value}'\n";
        }
    }
    
    $script .= "echo ''\n";
    $script .= "echo '🔑 CREDENCIAIS:'\n";
    
    if (isset($passwords['EVOLUTION_API_KEY'])) {
        $script .= "echo '   Evolution API Key: {$passwords['EVOLUTION_API_KEY']}'\n";
    }
    if (isset($passwords['POSTGRES_PASSWORD'])) {
        $script .= "echo '   PostgreSQL Password: {$passwords['POSTGRES_PASSWORD']}'\n";
    }
    
    $script .= "echo ''\n";
    $script .= "echo '📁 Diretório: /opt/{$stackId}'\n";
    $script .= "echo ''\n";

    // Extrair credenciais importantes
    $credentials = [];
    $importantKeys = ['EVOLUTION_API_KEY', 'POSTGRES_PASSWORD', 'N8N_ENCRYPTION_KEY', 'MINIO_ROOT_PASSWORD', 'REDIS_PASSWORD', 'MYSQL_ROOT_PASSWORD'];

    foreach ($passwords as $key => $value) {
        if (in_array($key, $importantKeys)) {
            $credentials[$key] = $value;
        }
    }

    return [
        'script' => $script,
        'credentials' => $credentials
    ];
}

// Função para gerar docker-compose
function generateDockerCompose($stackId, $config, $passwords) {
    $yaml = "networks:\n  proxy:\n    external: true\n  internal:\n    driver: bridge\n\nservices:\n";
    
    // Traefik
    if (isset($config['traefik_domain'])) {
        $yaml .= generateTraefikService($config['traefik_domain']);
    }
    
    // Portainer
    if (isset($config['portainer_domain'])) {
        $yaml .= generatePortainerService($config['portainer_domain']);
    }
    
    // PostgreSQL
    if (in_array($stackId, ['evolution', 'n8n', 'n8n_queue', 'typebot', 'baserow', 'nocobase', 'completo'])) {
        $yaml .= generatePostgresService($passwords['POSTGRES_PASSWORD']);
    }
    
    // Redis
    if (in_array($stackId, ['evolution', 'n8n_queue', 'baserow', 'completo'])) {
        $yaml .= generateRedisService($passwords['REDIS_PASSWORD']);
    }
    
    // N8N
    if (isset($config['n8n_domain'])) {
        $yaml .= generateN8nService($config['n8n_domain'], $passwords);
    }
    
    // Evolution
    if (isset($config['evolution_domain'])) {
        $yaml .= generateEvolutionService($config['evolution_domain'], $passwords);
    }
    
    // Typebot
    if (isset($config['typebot_builder_domain']) || isset($config['typebot_domain'])) {
        $builderDomain = $config['typebot_builder_domain'] ?? $config['typebot_domain'];
        $viewerDomain = $config['typebot_viewer_domain'] ?? $config['bot_domain'] ?? str_replace('typebot', 'bot', $builderDomain);
        $storageDomain = $config['storage_domain'] ?? str_replace('typebot', 'storage', $builderDomain);
        $yaml .= generateTypebotServices($builderDomain, $viewerDomain, $storageDomain, $passwords);
    }
    
    // WordPress
    if (isset($config['wordpress_domain'])) {
        $yaml .= generateWordPressService($config['wordpress_domain']);
    }
    
    // MySQL (para PHP stack)
    if (isset($config['php_domain'])) {
        $yaml .= generateMySQLService($passwords);
        $yaml .= generatePhpMyAdminService($config['phpmyadmin_domain'] ?? '', $passwords);
    }
    
    // Baserow
    if (isset($config['baserow_domain'])) {
        $yaml .= generateBaserowService($config['baserow_domain'], $passwords);
    }
    
    // Nocobase
    if (isset($config['nocobase_domain'])) {
        $yaml .= generateNocobaseService($config['nocobase_domain'], $passwords);
    }
    
    // PgAdmin
    if (isset($config['pgadmin_domain'])) {
        $yaml .= generatePgAdminService($config['pgadmin_domain'], $config['pgadmin_email'] ?? 'admin@admin.com');
    }
    
    return $yaml;
}

// Funções para gerar serviços individuais
function generateTraefikService($domain) {
    return "
  traefik:
    image: traefik:v2.11
    container_name: traefik
    restart: unless-stopped
    networks:
      - proxy
    ports:
      - '80:80'
      - '443:443'
    volumes:
      - /var/run/docker.sock:/var/run/docker.sock:ro
      - ./traefik/traefik.yml:/traefik.yml:ro
      - ./traefik/certs:/certs
    labels:
      - 'traefik.enable=true'
      - 'traefik.http.routers.traefik.rule=Host(\`{$domain}\`)'
      - 'traefik.http.routers.traefik.entrypoints=websecure'
      - 'traefik.http.routers.traefik.tls.certresolver=letsencrypt'
      - 'traefik.http.routers.traefik.service=api@internal'
";
}

function generatePortainerService($domain) {
    return "
  portainer:
    image: portainer/portainer-ce:latest
    container_name: portainer
    restart: unless-stopped
    networks:
      - proxy
    volumes:
      - /var/run/docker.sock:/var/run/docker.sock:ro
      - ./portainer:/data
    labels:
      - 'traefik.enable=true'
      - 'traefik.http.routers.portainer.rule=Host(\`{$domain}\`)'
      - 'traefik.http.routers.portainer.entrypoints=websecure'
      - 'traefik.http.routers.portainer.tls.certresolver=letsencrypt'
      - 'traefik.http.services.portainer.loadbalancer.server.port=9000'
";
}

function generatePostgresService($password) {
    return "
  postgres:
    image: postgres:15-alpine
    container_name: postgres
    restart: unless-stopped
    networks:
      - internal
    environment:
      - POSTGRES_USER=postgres
      - POSTGRES_PASSWORD={$password}
      - POSTGRES_MULTIPLE_DATABASES=n8n,evolution,typebot,baserow,nocobase
    volumes:
      - ./postgres/data:/var/lib/postgresql/data
    healthcheck:
      test: ['CMD-SHELL', 'pg_isready -U postgres']
      interval: 5s
      timeout: 5s
      retries: 5
";
}

function generateRedisService($password) {
    return "
  redis:
    image: redis:7-alpine
    container_name: redis
    restart: unless-stopped
    networks:
      - internal
    command: redis-server --requirepass {$password}
    volumes:
      - ./redis/data:/data
";
}

function generateN8nService($domain, $passwords) {
    return "
  n8n:
    image: n8nio/n8n:latest
    container_name: n8n
    restart: unless-stopped
    user: '1000:1000'
    networks:
      - proxy
      - internal
    environment:
      - N8N_HOST={$domain}
      - N8N_PROTOCOL=https
      - WEBHOOK_URL=https://{$domain}/
      - N8N_ENCRYPTION_KEY={$passwords['N8N_ENCRYPTION_KEY']}
      - DB_TYPE=postgresdb
      - DB_POSTGRESDB_HOST=postgres
      - DB_POSTGRESDB_DATABASE=n8n
      - DB_POSTGRESDB_USER=postgres
      - DB_POSTGRESDB_PASSWORD={$passwords['POSTGRES_PASSWORD']}
      - TZ=America/Sao_Paulo
    volumes:
      - ./n8n/data:/home/node/.n8n
    labels:
      - 'traefik.enable=true'
      - 'traefik.http.routers.n8n.rule=Host(\`{$domain}\`)'
      - 'traefik.http.routers.n8n.entrypoints=websecure'
      - 'traefik.http.routers.n8n.tls.certresolver=letsencrypt'
      - 'traefik.http.services.n8n.loadbalancer.server.port=5678'
    depends_on:
      postgres:
        condition: service_healthy
";
}

function generateEvolutionService($domain, $passwords) {
    return "
  evolution:
    image: atendai/evolution-api:latest
    container_name: evolution
    restart: unless-stopped
    networks:
      - proxy
      - internal
    environment:
      - SERVER_URL=https://{$domain}
      - AUTHENTICATION_TYPE=apikey
      - AUTHENTICATION_API_KEY={$passwords['EVOLUTION_API_KEY']}
      - DATABASE_ENABLED=true
      - DATABASE_PROVIDER=postgresql
      - DATABASE_CONNECTION_URI=postgresql://postgres:{$passwords['POSTGRES_PASSWORD']}@postgres:5432/evolution?schema=public
      - CACHE_REDIS_ENABLED=true
      - CACHE_REDIS_URI=redis://:{$passwords['REDIS_PASSWORD']}@redis:6379
      - TZ=America/Sao_Paulo
    volumes:
      - ./evolution/instances:/evolution/instances
    labels:
      - 'traefik.enable=true'
      - 'traefik.http.routers.evolution.rule=Host(\`{$domain}\`)'
      - 'traefik.http.routers.evolution.entrypoints=websecure'
      - 'traefik.http.routers.evolution.tls.certresolver=letsencrypt'
      - 'traefik.http.services.evolution.loadbalancer.server.port=8080'
    depends_on:
      postgres:
        condition: service_healthy
";
}

function generateTypebotServices($builderDomain, $viewerDomain, $storageDomain, $passwords) {
    return "
  minio:
    image: minio/minio
    container_name: minio
    restart: unless-stopped
    networks:
      - proxy
      - internal
    command: server /data --console-address ':9001'
    environment:
      - MINIO_ROOT_USER=minio
      - MINIO_ROOT_PASSWORD={$passwords['MINIO_ROOT_PASSWORD']}
    volumes:
      - ./minio/data:/data
    labels:
      - 'traefik.enable=true'
      - 'traefik.http.routers.storage.rule=Host(\`{$storageDomain}\`)'
      - 'traefik.http.routers.storage.entrypoints=websecure'
      - 'traefik.http.routers.storage.tls.certresolver=letsencrypt'
      - 'traefik.http.services.storage.loadbalancer.server.port=9000'

  typebot-builder:
    image: baptistearno/typebot-builder:latest
    container_name: typebot-builder
    restart: unless-stopped
    networks:
      - proxy
      - internal
    environment:
      - DATABASE_URL=postgresql://postgres:{$passwords['POSTGRES_PASSWORD']}@postgres:5432/typebot
      - NEXTAUTH_URL=https://{$builderDomain}
      - NEXT_PUBLIC_VIEWER_URL=https://{$viewerDomain}
      - ENCRYPTION_SECRET={$passwords['TYPEBOT_ENCRYPTION_SECRET']}
      - NEXTAUTH_SECRET={$passwords['NEXTAUTH_SECRET']}
      - S3_ACCESS_KEY=minio
      - S3_SECRET_KEY={$passwords['MINIO_ROOT_PASSWORD']}
      - S3_BUCKET=typebot
      - S3_ENDPOINT=https://{$storageDomain}
    labels:
      - 'traefik.enable=true'
      - 'traefik.http.routers.typebot-builder.rule=Host(\`{$builderDomain}\`)'
      - 'traefik.http.routers.typebot-builder.entrypoints=websecure'
      - 'traefik.http.routers.typebot-builder.tls.certresolver=letsencrypt'
      - 'traefik.http.services.typebot-builder.loadbalancer.server.port=3000'
    depends_on:
      postgres:
        condition: service_healthy

  typebot-viewer:
    image: baptistearno/typebot-viewer:latest
    container_name: typebot-viewer
    restart: unless-stopped
    networks:
      - proxy
      - internal
    environment:
      - DATABASE_URL=postgresql://postgres:{$passwords['POSTGRES_PASSWORD']}@postgres:5432/typebot
      - NEXTAUTH_URL=https://{$builderDomain}
      - NEXT_PUBLIC_VIEWER_URL=https://{$viewerDomain}
      - ENCRYPTION_SECRET={$passwords['TYPEBOT_ENCRYPTION_SECRET']}
    labels:
      - 'traefik.enable=true'
      - 'traefik.http.routers.typebot-viewer.rule=Host(\`{$viewerDomain}\`)'
      - 'traefik.http.routers.typebot-viewer.entrypoints=websecure'
      - 'traefik.http.routers.typebot-viewer.tls.certresolver=letsencrypt'
      - 'traefik.http.services.typebot-viewer.loadbalancer.server.port=3000'
    depends_on:
      postgres:
        condition: service_healthy
";
}

function generateWordPressService($domain) {
    return "
  wordpress:
    image: wordpress:latest
    container_name: wordpress
    restart: unless-stopped
    networks:
      - proxy
    environment:
      - WORDPRESS_DB_HOST=sqlite
    volumes:
      - ./wordpress/html:/var/www/html
    labels:
      - 'traefik.enable=true'
      - 'traefik.http.routers.wordpress.rule=Host(\`{$domain}\`)'
      - 'traefik.http.routers.wordpress.entrypoints=websecure'
      - 'traefik.http.routers.wordpress.tls.certresolver=letsencrypt'
      - 'traefik.http.services.wordpress.loadbalancer.server.port=80'
";
}

function generateMySQLService($passwords) {
    return "
  mysql:
    image: mysql:8.0
    container_name: mysql
    restart: unless-stopped
    networks:
      - internal
    environment:
      - MYSQL_ROOT_PASSWORD={$passwords['MYSQL_ROOT_PASSWORD']}
      - MYSQL_DATABASE=app
      - MYSQL_USER=app
      - MYSQL_PASSWORD={$passwords['MYSQL_PASSWORD']}
    volumes:
      - ./mysql/data:/var/lib/mysql
";
}

function generatePhpMyAdminService($domain, $passwords) {
    return "
  phpmyadmin:
    image: phpmyadmin:latest
    container_name: phpmyadmin
    restart: unless-stopped
    networks:
      - proxy
      - internal
    environment:
      - PMA_HOST=mysql
      - PMA_USER=root
      - PMA_PASSWORD={$passwords['MYSQL_ROOT_PASSWORD']}
    labels:
      - 'traefik.enable=true'
      - 'traefik.http.routers.phpmyadmin.rule=Host(\`{$domain}\`)'
      - 'traefik.http.routers.phpmyadmin.entrypoints=websecure'
      - 'traefik.http.routers.phpmyadmin.tls.certresolver=letsencrypt'
      - 'traefik.http.services.phpmyadmin.loadbalancer.server.port=80'
";
}

function generateBaserowService($domain, $passwords) {
    return "
  baserow:
    image: baserow/baserow:latest
    container_name: baserow
    restart: unless-stopped
    networks:
      - proxy
      - internal
    environment:
      - BASEROW_PUBLIC_URL=https://{$domain}
      - DATABASE_HOST=postgres
      - DATABASE_NAME=baserow
      - DATABASE_USER=postgres
      - DATABASE_PASSWORD={$passwords['POSTGRES_PASSWORD']}
      - REDIS_HOST=redis
      - REDIS_PASSWORD={$passwords['REDIS_PASSWORD']}
    volumes:
      - ./baserow/data:/baserow/data
    labels:
      - 'traefik.enable=true'
      - 'traefik.http.routers.baserow.rule=Host(\`{$domain}\`)'
      - 'traefik.http.routers.baserow.entrypoints=websecure'
      - 'traefik.http.routers.baserow.tls.certresolver=letsencrypt'
      - 'traefik.http.services.baserow.loadbalancer.server.port=80'
    depends_on:
      postgres:
        condition: service_healthy
";
}

function generateNocobaseService($domain, $passwords) {
    return "
  nocobase:
    image: nocobase/nocobase:latest
    container_name: nocobase
    restart: unless-stopped
    networks:
      - proxy
      - internal
    environment:
      - DB_DIALECT=postgres
      - DB_HOST=postgres
      - DB_DATABASE=nocobase
      - DB_USER=postgres
      - DB_PASSWORD={$passwords['POSTGRES_PASSWORD']}
    volumes:
      - ./nocobase/storage:/app/nocobase/storage
    labels:
      - 'traefik.enable=true'
      - 'traefik.http.routers.nocobase.rule=Host(\`{$domain}\`)'
      - 'traefik.http.routers.nocobase.entrypoints=websecure'
      - 'traefik.http.routers.nocobase.tls.certresolver=letsencrypt'
      - 'traefik.http.services.nocobase.loadbalancer.server.port=13000'
    depends_on:
      postgres:
        condition: service_healthy
";
}

function generatePgAdminService($domain, $email) {
    return "
  pgadmin:
    image: dpage/pgadmin4:latest
    container_name: pgadmin
    restart: unless-stopped
    networks:
      - proxy
      - internal
    environment:
      - PGADMIN_DEFAULT_EMAIL={$email}
      - PGADMIN_DEFAULT_PASSWORD=admin123
    volumes:
      - ./pgadmin/data:/var/lib/pgadmin
    labels:
      - 'traefik.enable=true'
      - 'traefik.http.routers.pgadmin.rule=Host(\`{$domain}\`)'
      - 'traefik.http.routers.pgadmin.entrypoints=websecure'
      - 'traefik.http.routers.pgadmin.tls.certresolver=letsencrypt'
      - 'traefik.http.services.pgadmin.loadbalancer.server.port=80'
";
}

function generateTraefikConfig($email) {
    return "api:
  dashboard: true

entryPoints:
  web:
    address: ':80'
    http:
      redirections:
        entryPoint:
          to: websecure
          scheme: https
  websecure:
    address: ':443'

certificatesResolvers:
  letsencrypt:
    acme:
      email: {$email}
      storage: /certs/acme.json
      httpChallenge:
        entryPoint: web

providers:
  docker:
    endpoint: 'unix:///var/run/docker.sock'
    exposedByDefault: false
    network: proxy

log:
  level: INFO";
}

// Carregar todas as stacks (embutidas + GitHub)
$allStacks = loadAllStacks();

// Preparar stacks para o JavaScript
foreach ($allStacks as &$stack) {
    if (!isset($stack['iconType'])) {
        $stack['iconType'] = 'fas';
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            min-height: 100vh;
        }
        .card {
            background: rgba(30, 41, 59, 0.8);
            border: 1px solid rgba(71, 85, 105, 0.5);
            transition: all 0.3s ease;
        }
        .card:hover {
            border-color: rgba(99, 102, 241, 0.5);
            transform: translateY(-2px);
        }
        .card.selected {
            border-color: #6366f1;
            box-shadow: 0 0 20px rgba(99, 102, 241, 0.3);
        }
        .input-dark {
            background: rgba(15, 23, 42, 0.8);
            border: 1px solid rgba(71, 85, 105, 0.5);
            color: #e2e8f0;
        }
        .input-dark:focus {
            border-color: #6366f1;
            outline: none;
            box-shadow: 0 0 0 2px rgba(99, 102, 241, 0.2);
        }
        .input-dark::placeholder {
            color: #64748b;
        }
        .btn-primary {
            background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
        }
        .terminal {
            background: #0f172a;
            font-family: 'Monaco', 'Menlo', monospace;
            font-size: 13px;
        }
        .copy-btn {
            transition: all 0.2s ease;
        }
        .copy-btn:hover {
            background: rgba(99, 102, 241, 0.2);
        }
    </style>
</head>
<body class="text-gray-200">
    
    <!-- Header -->
    <header class="border-b border-slate-700 bg-slate-900/50 backdrop-blur-sm sticky top-0 z-50">
        <div class="container mx-auto px-4 py-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 bg-indigo-600 rounded-lg flex items-center justify-center">
                        <i class="fab fa-docker text-xl"></i>
                    </div>
                    <div>
                        <h1 class="text-xl font-bold text-white"><?php echo APP_NAME; ?></h1>
                        <p class="text-xs text-slate-400">Configure e instale seus serviços em segundos</p>
                    </div>
                </div>
                <nav class="flex items-center space-x-1">
                    <button onclick="showTab('stacks')" id="tab-stacks" class="tab-btn px-4 py-2 rounded-lg text-sm font-medium bg-indigo-600 text-white">
                        <i class="fas fa-th-large mr-2"></i>Instalações Disponíveis
                    </button>
                    <button onclick="showTab('networks')" id="tab-networks" class="tab-btn px-4 py-2 rounded-lg text-sm font-medium text-slate-400 hover:text-white hover:bg-slate-800">
                        <i class="fas fa-network-wired mr-2"></i>Gerenciamento de Redes
                    </button>
                    <button onclick="showTab('tutorial')" id="tab-tutorial" class="tab-btn px-4 py-2 rounded-lg text-sm font-medium text-slate-400 hover:text-white hover:bg-slate-800">
                        <i class="fas fa-graduation-cap mr-2"></i>Tutorial
                    </button>
                </nav>
            </div>
        </div>
    </header>

    <main class="container mx-auto px-4 py-8">
        
        <!-- Stacks Tab -->
        <div id="content-stacks">
            <div class="mb-8">
                <h2 class="text-lg font-semibold text-indigo-400 mb-2">
                    <i class="fas fa-th-large mr-2"></i>Instalações Disponíveis
                </h2>
                <p class="text-slate-400 text-sm">Selecione o tipo de instalação desejada</p>
            </div>

            <!-- Stacks Grid -->
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4 mb-8">
                <?php foreach ($allStacks as $id => $stack): ?>
                <div class="card rounded-xl p-4 cursor-pointer" onclick="selectStack('<?php echo $id; ?>')" id="stack-<?php echo $id; ?>">
                    <div class="flex flex-col items-center text-center">
                        <div class="w-14 h-14 rounded-xl flex items-center justify-center mb-3" style="background: <?php echo $stack['color']; ?>20;">
                            <i class="<?php echo isset($stack['iconType']) ? $stack['iconType'] : 'fas'; ?> <?php echo $stack['icon']; ?> text-2xl" style="color: <?php echo $stack['color']; ?>;"></i>
                        </div>
                        <h3 class="font-semibold text-white text-sm mb-1"><?php echo $stack['name']; ?></h3>
                        <p class="text-xs text-slate-400"><?php echo $stack['description']; ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Configuration Form -->
            <div id="config-form" class="hidden">
                <div class="card rounded-xl p-6">
                    <h3 class="text-lg font-semibold text-white mb-4">
                        <i class="fas fa-cog mr-2 text-indigo-400"></i>Configurações Básicas
                    </h3>
                    
                    <form id="stack-form" class="space-y-4">
                        <input type="hidden" name="stack" id="selected-stack">
                        <div id="form-fields" class="grid md:grid-cols-2 gap-4">
                            <!-- Fields will be inserted here -->
                        </div>
                        
                        <div class="pt-4">
                            <button type="submit" class="btn-primary w-full py-3 rounded-lg font-semibold text-white">
                                <i class="fas fa-rocket mr-2"></i>Gerar Script de Instalação
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Generated Script -->
            <div id="script-output" class="hidden mt-6">
                <div class="card rounded-xl p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-semibold text-white">
                            <i class="fas fa-terminal mr-2 text-green-400"></i>Script de Instalação
                        </h3>
                        <button onclick="copyScript()" class="copy-btn px-4 py-2 rounded-lg text-sm font-medium text-indigo-400 border border-indigo-400/30">
                            <i class="fas fa-copy mr-2"></i>Copiar Script
                        </button>
                    </div>
                    
                    <div class="terminal rounded-lg p-4 max-h-96 overflow-auto">
                        <pre id="script-content" class="text-green-400 whitespace-pre-wrap"></pre>
                    </div>
                    
                    <div class="mt-4 p-4 bg-amber-500/10 border border-amber-500/30 rounded-lg">
                        <p class="text-amber-400 text-sm">
                            <i class="fas fa-info-circle mr-2"></i>
                            <strong>Como usar:</strong> Copie o script acima e cole no terminal SSH do seu servidor (como root).
                        </p>
                    </div>
                    
                    <div id="credentials-output" class="mt-4 p-4 bg-slate-800 rounded-lg hidden">
                        <h4 class="font-semibold text-white mb-3">
                            <i class="fas fa-key mr-2 text-yellow-400"></i>Credenciais Geradas
                        </h4>
                        <div id="credentials-list" class="space-y-2 text-sm font-mono"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Networks Tab -->
        <div id="content-networks" class="hidden">
            <div class="card rounded-xl p-6">
                <h2 class="text-lg font-semibold text-white mb-4">
                    <i class="fas fa-network-wired mr-2 text-indigo-400"></i>Gerenciamento de Redes Docker
                </h2>
                <p class="text-slate-400 mb-4">Gerencie as redes Docker do seu servidor.</p>
                
                <div class="terminal rounded-lg p-4">
                    <p class="text-green-400 mb-2"># Listar redes</p>
                    <code class="text-slate-300">docker network ls</code>
                    <p class="text-green-400 mt-4 mb-2"># Criar rede proxy</p>
                    <code class="text-slate-300">docker network create proxy</code>
                    <p class="text-green-400 mt-4 mb-2"># Inspecionar rede</p>
                    <code class="text-slate-300">docker network inspect proxy</code>
                </div>
            </div>
        </div>

        <!-- Tutorial Tab -->
        <div id="content-tutorial" class="hidden">
            <div class="card rounded-xl p-6">
                <h2 class="text-lg font-semibold text-white mb-4">
                    <i class="fas fa-graduation-cap mr-2 text-indigo-400"></i>Tutorial de Uso
                </h2>
                
                <div class="space-y-6">
                    <div class="flex items-start space-x-4">
                        <div class="w-8 h-8 bg-indigo-600 rounded-full flex items-center justify-center flex-shrink-0">
                            <span class="font-bold">1</span>
                        </div>
                        <div>
                            <h3 class="font-semibold text-white">Configure os DNS</h3>
                            <p class="text-slate-400 text-sm">Aponte todos os domínios/subdomínios para o IP do seu servidor (registro tipo A).</p>
                        </div>
                    </div>
                    
                    <div class="flex items-start space-x-4">
                        <div class="w-8 h-8 bg-indigo-600 rounded-full flex items-center justify-center flex-shrink-0">
                            <span class="font-bold">2</span>
                        </div>
                        <div>
                            <h3 class="font-semibold text-white">Selecione a Stack</h3>
                            <p class="text-slate-400 text-sm">Escolha qual aplicação deseja instalar no grid acima.</p>
                        </div>
                    </div>
                    
                    <div class="flex items-start space-x-4">
                        <div class="w-8 h-8 bg-indigo-600 rounded-full flex items-center justify-center flex-shrink-0">
                            <span class="font-bold">3</span>
                        </div>
                        <div>
                            <h3 class="font-semibold text-white">Preencha os Domínios</h3>
                            <p class="text-slate-400 text-sm">Informe os domínios e seu e-mail para os certificados SSL.</p>
                        </div>
                    </div>
                    
                    <div class="flex items-start space-x-4">
                        <div class="w-8 h-8 bg-indigo-600 rounded-full flex items-center justify-center flex-shrink-0">
                            <span class="font-bold">4</span>
                        </div>
                        <div>
                            <h3 class="font-semibold text-white">Copie e Execute</h3>
                            <p class="text-slate-400 text-sm">Copie o script gerado e cole no terminal SSH do seu servidor como root.</p>
                        </div>
                    </div>
                    
                    <div class="flex items-start space-x-4">
                        <div class="w-8 h-8 bg-green-600 rounded-full flex items-center justify-center flex-shrink-0">
                            <i class="fas fa-check"></i>
                        </div>
                        <div>
                            <h3 class="font-semibold text-white">Pronto!</h3>
                            <p class="text-slate-400 text-sm">Aguarde a instalação e acesse seus serviços pelos domínios configurados.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
    </main>

    <!-- Footer -->
    <footer class="border-t border-slate-700 mt-12 py-6">
        <div class="container mx-auto px-4 text-center text-slate-400 text-sm">
            <p><?php echo APP_NAME; ?> v<?php echo APP_VERSION; ?> - Gerador de scripts de instalação Docker</p>
        </div>
    </footer>

    <script>
        const stacks = <?php echo json_encode($allStacks); ?>;
        let selectedStack = null;

        function showTab(tab) {
            // Hide all content
            document.querySelectorAll('[id^="content-"]').forEach(el => el.classList.add('hidden'));
            // Show selected content
            document.getElementById('content-' + tab).classList.remove('hidden');
            
            // Update tab buttons
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('bg-indigo-600', 'text-white');
                btn.classList.add('text-slate-400', 'hover:text-white', 'hover:bg-slate-800');
            });
            document.getElementById('tab-' + tab).classList.remove('text-slate-400', 'hover:text-white', 'hover:bg-slate-800');
            document.getElementById('tab-' + tab).classList.add('bg-indigo-600', 'text-white');
        }

        function selectStack(stackId) {
            selectedStack = stackId;
            
            // Update visual selection
            document.querySelectorAll('.card').forEach(card => card.classList.remove('selected'));
            document.getElementById('stack-' + stackId).classList.add('selected');
            
            // Show config form
            document.getElementById('config-form').classList.remove('hidden');
            document.getElementById('script-output').classList.add('hidden');
            
            // Generate form fields
            const stack = stacks[stackId];
            const fieldsContainer = document.getElementById('form-fields');
            fieldsContainer.innerHTML = '';
            
            document.getElementById('selected-stack').value = stackId;
            
            stack.fields.forEach(field => {
                const div = document.createElement('div');
                div.innerHTML = `
                    <label class="block text-sm font-medium text-slate-300 mb-2">
                        <i class="fas fa-${field.type === 'email' ? 'envelope' : 'globe'} mr-2 text-indigo-400"></i>
                        ${field.label}
                    </label>
                    <input type="${field.type || 'text'}" 
                           name="${field.name}" 
                           placeholder="${field.placeholder}"
                           class="input-dark w-full px-4 py-3 rounded-lg"
                           required>
                `;
                fieldsContainer.appendChild(div);
            });
            
            // Scroll to form
            document.getElementById('config-form').scrollIntoView({ behavior: 'smooth', block: 'start' });
        }

        document.getElementById('stack-form').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            formData.append('action', 'generate');
            
            // Get all config values
            const config = {};
            formData.forEach((value, key) => {
                if (key !== 'action' && key !== 'stack') {
                    config[key] = value;
                }
            });
            
            formData.append('config', JSON.stringify(config));
            
            try {
                const response = await fetch('', {
                    method: 'POST',
                    body: new URLSearchParams({
                        action: 'generate',
                        stack: formData.get('stack'),
                        ...Object.fromEntries(
                            Array.from(formData.entries())
                                .filter(([key]) => key !== 'action')
                                .map(([key, value]) => ['config[' + key + ']', value])
                        )
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    document.getElementById('script-content').textContent = data.script;
                    document.getElementById('script-output').classList.remove('hidden');
                    
                    // Show credentials
                    const credentialsList = document.getElementById('credentials-list');
                    credentialsList.innerHTML = '';
                    
                    const importantKeys = ['EVOLUTION_API_KEY', 'POSTGRES_PASSWORD', 'N8N_ENCRYPTION_KEY', 'MINIO_ROOT_PASSWORD'];
                    
                    for (const [key, value] of Object.entries(data.passwords)) {
                        if (importantKeys.includes(key)) {
                            const div = document.createElement('div');
                            div.className = 'flex justify-between items-center py-2 border-b border-slate-700';
                            div.innerHTML = `
                                <span class="text-slate-400">${key}:</span>
                                <code class="text-green-400 bg-slate-900 px-2 py-1 rounded">${value}</code>
                            `;
                            credentialsList.appendChild(div);
                        }
                    }
                    
                    document.getElementById('credentials-output').classList.remove('hidden');
                    
                    // Scroll to output
                    document.getElementById('script-output').scrollIntoView({ behavior: 'smooth', block: 'start' });
                } else {
                    alert('Erro: ' + data.error);
                }
            } catch (error) {
                alert('Erro ao gerar script: ' + error.message);
            }
        });

        function copyScript() {
            const script = document.getElementById('script-content').textContent;
            navigator.clipboard.writeText(script).then(() => {
                const btn = event.target.closest('button');
                const originalText = btn.innerHTML;
                btn.innerHTML = '<i class="fas fa-check mr-2"></i>Copiado!';
                btn.classList.add('text-green-400', 'border-green-400/30');
                setTimeout(() => {
                    btn.innerHTML = originalText;
                    btn.classList.remove('text-green-400', 'border-green-400/30');
                }, 2000);
            });
        }
    </script>
</body>
</html>
