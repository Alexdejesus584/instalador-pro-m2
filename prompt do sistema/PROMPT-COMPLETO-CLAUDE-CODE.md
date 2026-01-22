# 🚀 PROMPT COMPLETO PARA CLAUDE CODE

## TAREFA
Crie o projeto InstaladorPro completo e faça commit/push para o GitHub.

## REPOSITÓRIO GITHUB
```
https://github.com/Alexdejesus584/instalador-pro-m2.git
```


```

---

## PASSO 1: CRIAR TODOS OS ARQUIVOS

Crie a seguinte estrutura de pastas e arquivos:

```
instalador-pro-m2/
├── README.md
├── public_html/
│   ├── index.php
│   ├── .htaccess
│   ├── composer.json
│   ├── config/
│   │   └── config.php
│   ├── includes/
│   │   └── ssh.php
│   ├── logs/
│   │   └── .gitkeep
│   └── stacks/
│       ├── stack-completa/
│       │   ├── config.json
│       │   └── docker-compose.yml
│       └── wordpress/
│           ├── config.json
│           └── docker-compose.yml
```

---

## ARQUIVOS PARA CRIAR:

### ARQUIVO 1: README.md

```markdown
# InstaladorPro 🐳

Sistema de instalação de stacks Docker via SSH, desenvolvido em PHP para funcionar em hospedagem compartilhada (Hostinger).

## 📋 Requisitos

- PHP 7.4+
- Composer
- Hospedagem compartilhada (Hostinger, etc)

## 🚀 Instalação

1. Clone o repositório
2. Execute `composer install` na pasta `public_html`
3. Faça upload para sua hospedagem

## 📦 Stacks Incluídas

- **Stack Completa**: Traefik + Portainer + n8n + Evolution API + PostgreSQL
- **WordPress**: Traefik + WordPress + MySQL + phpMyAdmin

## 🔒 Recursos

- Senhas geradas automaticamente
- SSL automático via Let's Encrypt
- Interface visual moderna
- Terminal em tempo real

## 📄 Licença

MIT
```

---

### ARQUIVO 2: public_html/composer.json

```json
{
    "name": "instaladorpro/instaladorpro",
    "description": "Sistema de instalação de stacks Docker via SSH",
    "version": "1.0.0",
    "type": "project",
    "license": "MIT",
    "require": {
        "php": ">=7.4",
        "phpseclib/phpseclib": "^3.0"
    },
    "autoload": {
        "psr-4": {
            "InstaladorPro\\": "src/"
        }
    }
}
```

---

### ARQUIVO 3: public_html/.htaccess

```apache
# InstaladorPro - .htaccess

RewriteEngine On
RewriteCond %{HTTPS} off
RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]

<FilesMatch "^(composer\.json|composer\.lock|\.env|config\.php)$">
    Order allow,deny
    Deny from all
</FilesMatch>

Options -Indexes

RedirectMatch 404 /\.git

<IfModule mod_rewrite.c>
    RewriteRule ^logs/ - [F,L]
    RewriteRule ^config/ - [F,L]
    RewriteRule ^includes/ - [F,L]
</IfModule>

<IfModule mod_headers.c>
    Header always set X-Content-Type-Options "nosniff"
    Header always set X-Frame-Options "SAMEORIGIN"
    Header always set X-XSS-Protection "1; mode=block"
</IfModule>

php_value upload_max_filesize 10M
php_value post_max_size 10M
php_value max_execution_time 300
php_value memory_limit 256M
```

---

### ARQUIVO 4: public_html/config/config.php

```php
<?php
date_default_timezone_set('America/Sao_Paulo');

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/php_errors.log');

ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);

define('ALLOWED_HOSTS', ['localhost', '127.0.0.1', 'instaladorpro.m2vendas.com.br']);
```

---

### ARQUIVO 5: public_html/includes/ssh.php

```php
<?php
use phpseclib3\Net\SSH2;

function testSSHConnection($data) {
    $host = $data['host'] ?? '';
    $port = $data['port'] ?? 22;
    $username = $data['username'] ?? '';
    $password = $data['password'] ?? '';
    
    if (empty($host) || empty($username) || empty($password)) {
        return ['success' => false, 'error' => 'Dados incompletos'];
    }
    
    try {
        $ssh = new SSH2($host, $port);
        $ssh->setTimeout(10);
        
        if (!$ssh->login($username, $password)) {
            return ['success' => false, 'error' => 'Falha na autenticação'];
        }
        
        $serverInfo = $ssh->exec('uname -a');
        $ssh->disconnect();
        
        return [
            'success' => true,
            'message' => 'Conexão OK',
            'server_info' => trim($serverInfo)
        ];
        
    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

function installStack($data) {
    $sshConfig = $data['ssh'] ?? [];
    $stackSlug = $data['stack'] ?? '';
    $domains = $data['domains'] ?? [];
    $email = $data['email'] ?? '';
    
    if (empty($sshConfig['host']) || empty($stackSlug)) {
        return ['success' => false, 'error' => 'Dados incompletos'];
    }
    
    $stack = getStackBySlug($stackSlug);
    if (!$stack) {
        return ['success' => false, 'error' => 'Stack não encontrada'];
    }
    
    $jobId = uniqid('install_', true);
    $statusFile = LOGS_DIR . "/$jobId.json";
    
    if (!is_dir(LOGS_DIR)) {
        mkdir(LOGS_DIR, 0755, true);
    }
    
    $status = [
        'job_id' => $jobId,
        'stack' => $stackSlug,
        'progress' => 0,
        'status' => 'Iniciando...',
        'logs' => [],
        'complete' => false,
        'error' => null,
        'credentials' => []
    ];
    
    file_put_contents($statusFile, json_encode($status));
    executeInstallation($jobId, $sshConfig, $stack, $domains, $email);
    
    return ['success' => true, 'job_id' => $jobId];
}

function executeInstallation($jobId, $sshConfig, $stack, $domains, $email) {
    $statusFile = LOGS_DIR . "/$jobId.json";
    
    $updateStatus = function($progress, $status, $log = null, $type = 'info') use ($statusFile) {
        $data = json_decode(file_get_contents($statusFile), true);
        $data['progress'] = $progress;
        $data['status'] = $status;
        if ($log) {
            $data['logs'][] = ['text' => $log, 'type' => $type, 'time' => date('H:i:s')];
        }
        file_put_contents($statusFile, json_encode($data));
    };
    
    try {
        $updateStatus(5, 'Conectando...', 'Estabelecendo conexão SSH...');
        
        $ssh = new SSH2($sshConfig['host'], $sshConfig['port'] ?? 22);
        $ssh->setTimeout(300);
        
        if (!$ssh->login($sshConfig['username'], $sshConfig['password'])) {
            throw new Exception('Falha na autenticação SSH');
        }
        
        $updateStatus(10, 'Conectado', 'Conexão estabelecida', 'success');
        
        $passwords = generatePasswords();
        
        $vars = array_merge($domains, [
            'EMAIL' => $email,
            'POSTGRES_PASSWORD' => $passwords['postgres'],
            'EVOLUTION_API_KEY' => $passwords['api_key'],
            'N8N_ENCRYPTION_KEY' => $passwords['n8n_key']
        ]);
        
        $dockerCompose = $stack['docker_compose'] ?? '';
        foreach ($vars as $key => $value) {
            $dockerCompose = str_replace('${' . $key . '}', $value, $dockerCompose);
        }
        
        $updateStatus(20, 'Criando diretórios...', 'mkdir -p /opt/docker-stack');
        $ssh->exec('mkdir -p /opt/docker-stack/{traefik/config,traefik/certs,portainer,n8n/data,evolution-api,postgres/data}');
        
        $updateStatus(30, 'Verificando Docker...', 'Verificando instalação...');
        $dockerCheck = $ssh->exec('which docker');
        
        if (empty(trim($dockerCheck))) {
            $updateStatus(35, 'Instalando Docker...', 'Docker não encontrado...', 'warning');
            $ssh->exec('curl -fsSL https://get.docker.com | sh');
            $ssh->exec('systemctl start docker && systemctl enable docker');
        }
        
        $updateStatus(50, 'Configurando...', 'Criando arquivos...');
        $ssh->exec('docker network create proxy 2>/dev/null || true');
        
        $traefikConfig = generateTraefikConfig($email);
        $ssh->exec("cat > /opt/docker-stack/traefik/traefik.yml << 'EOF'\n" . $traefikConfig . "\nEOF");
        $ssh->exec('touch /opt/docker-stack/traefik/certs/acme.json && chmod 600 /opt/docker-stack/traefik/certs/acme.json');
        
        $ssh->exec("cat > /opt/docker-stack/docker-compose.yml << 'EOF'\n" . $dockerCompose . "\nEOF");
        
        $updateStatus(60, 'Permissões...', 'Ajustando permissões...');
        $ssh->exec('chown -R 1000:1000 /opt/docker-stack/n8n/data');
        $ssh->exec('chown -R 1000:1000 /opt/docker-stack/evolution-api');
        
        $updateStatus(70, 'Iniciando...', 'docker compose up -d');
        $ssh->exec('cd /opt/docker-stack && docker compose up -d');
        
        sleep(10);
        
        $credentials = [
            'Portainer' => 'https://' . ($domains['PORTAINER_DOMAIN'] ?? ''),
            'Traefik' => 'https://' . ($domains['TRAEFIK_DOMAIN'] ?? ''),
            'n8n' => 'https://' . ($domains['N8N_DOMAIN'] ?? ''),
            'Evolution API' => 'https://' . ($domains['EVOLUTION_DOMAIN'] ?? ''),
            'Evolution API Key' => $passwords['api_key'],
            'PostgreSQL Senha' => $passwords['postgres']
        ];
        
        $updateStatus(100, 'Concluído!', 'Instalação finalizada!', 'success');
        
        $data = json_decode(file_get_contents($statusFile), true);
        $data['complete'] = true;
        $data['credentials'] = $credentials;
        file_put_contents($statusFile, json_encode($data));
        
        $ssh->disconnect();
        
    } catch (Exception $e) {
        $data = json_decode(file_get_contents($statusFile), true);
        $data['error'] = $e->getMessage();
        $data['logs'][] = ['text' => 'ERRO: ' . $e->getMessage(), 'type' => 'error'];
        file_put_contents($statusFile, json_encode($data));
    }
}

function generatePasswords() {
    return [
        'postgres' => bin2hex(random_bytes(10)),
        'api_key' => bin2hex(random_bytes(32)),
        'n8n_key' => bin2hex(random_bytes(32))
    ];
}

function generateTraefikConfig($email) {
    return "api:
  dashboard: true

entryPoints:
  web:
    address: \":80\"
    http:
      redirections:
        entryPoint:
          to: websecure
          scheme: https
  websecure:
    address: \":443\"

certificatesResolvers:
  letsencrypt:
    acme:
      email: $email
      storage: /certs/acme.json
      httpChallenge:
        entryPoint: web

providers:
  docker:
    endpoint: \"unix:///var/run/docker.sock\"
    exposedByDefault: false
    network: proxy

log:
  level: INFO";
}
```

---

### ARQUIVO 6: public_html/index.php

```php
<?php
session_start();

define('APP_NAME', 'InstaladorPro');
define('APP_VERSION', '1.0.0');
define('STACKS_DIR', __DIR__ . '/stacks');
define('LOGS_DIR', __DIR__ . '/logs');
define('CONFIG_FILE', __DIR__ . '/config/config.php');

if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
}

if (file_exists(CONFIG_FILE)) {
    require_once CONFIG_FILE;
}

function sanitize($input) {
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function getStacks() {
    $stacks = [];
    if (is_dir(STACKS_DIR)) {
        foreach (scandir(STACKS_DIR) as $dir) {
            if ($dir !== '.' && $dir !== '..' && is_dir(STACKS_DIR . "/$dir")) {
                $configFile = STACKS_DIR . "/$dir/config.json";
                if (file_exists($configFile)) {
                    $config = json_decode(file_get_contents($configFile), true);
                    $config['slug'] = $dir;
                    $stacks[] = $config;
                }
            }
        }
    }
    return $stacks;
}

function getStackBySlug($slug) {
    $stackDir = STACKS_DIR . '/' . $slug;
    $configFile = "$stackDir/config.json";
    
    if (file_exists($configFile)) {
        $config = json_decode(file_get_contents($configFile), true);
        $config['slug'] = $slug;
        
        $composeFile = "$stackDir/docker-compose.yml";
        if (file_exists($composeFile)) {
            $config['docker_compose'] = file_get_contents($composeFile);
        }
        
        return $config;
    }
    return null;
}

$page = isset($_GET['page']) ? sanitize($_GET['page']) : 'home';
$action = isset($_GET['action']) ? sanitize($_GET['action']) : '';

if ($page === 'api') {
    header('Content-Type: application/json');
    
    switch ($action) {
        case 'stacks':
            jsonResponse(['success' => true, 'stacks' => getStacks()]);
            break;
            
        case 'stack':
            $slug = isset($_GET['slug']) ? sanitize($_GET['slug']) : '';
            $stack = getStackBySlug($slug);
            jsonResponse($stack ? ['success' => true, 'stack' => $stack] : ['success' => false, 'error' => 'Não encontrada']);
            break;
            
        case 'test-connection':
            require_once __DIR__ . '/includes/ssh.php';
            $data = json_decode(file_get_contents('php://input'), true);
            jsonResponse(testSSHConnection($data));
            break;
            
        case 'install':
            require_once __DIR__ . '/includes/ssh.php';
            $data = json_decode(file_get_contents('php://input'), true);
            jsonResponse(installStack($data));
            break;
            
        case 'install-status':
            $jobId = isset($_GET['job_id']) ? sanitize($_GET['job_id']) : '';
            $statusFile = LOGS_DIR . "/$jobId.json";
            if (file_exists($statusFile)) {
                jsonResponse(json_decode(file_get_contents($statusFile), true));
            }
            jsonResponse(['success' => false, 'error' => 'Job não encontrado'], 404);
            break;
            
        default:
            jsonResponse(['success' => false, 'error' => 'Endpoint não encontrado'], 404);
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
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .gradient-bg { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .terminal { background: #1a1a2e; color: #00ff00; font-family: monospace; }
    </style>
</head>
<body class="bg-gray-100 min-h-screen" x-data="app()">
    
    <nav class="gradient-bg text-white shadow-lg">
        <div class="container mx-auto px-4 py-4">
            <div class="flex justify-between items-center">
                <a href="index.php" class="flex items-center space-x-3">
                    <i class="fas fa-docker text-3xl"></i>
                    <span class="text-2xl font-bold"><?php echo APP_NAME; ?></span>
                </a>
            </div>
        </div>
    </nav>

    <main class="container mx-auto px-4 py-8">
        <div class="text-center mb-12">
            <h1 class="text-4xl font-bold text-gray-800 mb-4">Instale Stacks Docker com Um Clique</h1>
            <p class="text-xl text-gray-600">Selecione uma stack, configure e instale automaticamente.</p>
        </div>

        <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
            <template x-for="stack in stacks" :key="stack.slug">
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 rounded-lg flex items-center justify-center" :class="stack.color || 'bg-blue-100'">
                            <i :class="stack.icon || 'fas fa-cube'" class="text-2xl"></i>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-lg font-semibold" x-text="stack.name"></h3>
                            <span class="text-sm text-gray-500" x-text="stack.version"></span>
                        </div>
                    </div>
                    <p class="text-gray-600 mb-4" x-text="stack.description"></p>
                    <div class="flex flex-wrap gap-2 mb-4">
                        <template x-for="service in stack.services" :key="service">
                            <span class="px-2 py-1 bg-gray-100 text-xs rounded-full" x-text="service"></span>
                        </template>
                    </div>
                    <button @click="selectStack(stack)" class="w-full bg-purple-600 hover:bg-purple-700 text-white py-2 rounded-lg">
                        <i class="fas fa-rocket mr-2"></i>Instalar
                    </button>
                </div>
            </template>
        </div>
    </main>

    <script>
    function app() {
        return {
            stacks: [],
            init() { this.loadStacks(); },
            async loadStacks() {
                const res = await fetch('index.php?page=api&action=stacks');
                const data = await res.json();
                if (data.success) this.stacks = data.stacks;
            },
            selectStack(stack) {
                window.location.href = `index.php?page=install&stack=${stack.slug}`;
            }
        };
    }
    </script>
</body>
</html>
```

---

### ARQUIVO 7: public_html/stacks/stack-completa/config.json

```json
{
    "name": "Stack Completa",
    "version": "3.0",
    "description": "Portainer + Traefik + n8n + Evolution API + PostgreSQL. Stack completa para automação.",
    "icon": "fas fa-layer-group text-purple-600",
    "color": "bg-purple-100",
    "services": ["Traefik", "Portainer", "n8n", "Evolution API", "PostgreSQL"],
    "domains": [
        {"key": "PORTAINER_DOMAIN", "label": "Domínio do Portainer", "placeholder": "portainer.meusite.com"},
        {"key": "TRAEFIK_DOMAIN", "label": "Domínio do Traefik", "placeholder": "traefik.meusite.com"},
        {"key": "N8N_DOMAIN", "label": "Domínio do n8n", "placeholder": "n8n.meusite.com"},
        {"key": "EVOLUTION_DOMAIN", "label": "Domínio da Evolution API", "placeholder": "api.meusite.com"}
    ]
}
```

---

### ARQUIVO 8: public_html/stacks/stack-completa/docker-compose.yml

```yaml
networks:
  proxy:
    external: true
  internal:
    driver: bridge

services:
  traefik:
    image: traefik:v2.11
    container_name: traefik
    restart: unless-stopped
    networks:
      - proxy
    ports:
      - "80:80"
      - "443:443"
    volumes:
      - /var/run/docker.sock:/var/run/docker.sock:ro
      - ./traefik/traefik.yml:/traefik.yml:ro
      - ./traefik/certs:/certs
    labels:
      - "traefik.enable=true"
      - "traefik.http.routers.traefik.rule=Host(`${TRAEFIK_DOMAIN}`)"
      - "traefik.http.routers.traefik.entrypoints=websecure"
      - "traefik.http.routers.traefik.tls.certresolver=letsencrypt"
      - "traefik.http.routers.traefik.service=api@internal"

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
      - "traefik.enable=true"
      - "traefik.http.routers.portainer.rule=Host(`${PORTAINER_DOMAIN}`)"
      - "traefik.http.routers.portainer.entrypoints=websecure"
      - "traefik.http.routers.portainer.tls.certresolver=letsencrypt"
      - "traefik.http.services.portainer.loadbalancer.server.port=9000"

  postgres:
    image: postgres:15-alpine
    container_name: postgres
    restart: unless-stopped
    networks:
      - internal
    environment:
      - POSTGRES_USER=evolution
      - POSTGRES_PASSWORD=${POSTGRES_PASSWORD}
      - POSTGRES_DB=evolution
    volumes:
      - ./postgres/data:/var/lib/postgresql/data
    healthcheck:
      test: ["CMD-SHELL", "pg_isready -U evolution"]
      interval: 5s
      timeout: 5s
      retries: 5

  n8n:
    image: n8nio/n8n:latest
    container_name: n8n
    restart: unless-stopped
    user: "1000:1000"
    networks:
      - proxy
      - internal
    environment:
      - N8N_HOST=${N8N_DOMAIN}
      - N8N_PROTOCOL=https
      - WEBHOOK_URL=https://${N8N_DOMAIN}/
      - N8N_ENCRYPTION_KEY=${N8N_ENCRYPTION_KEY}
      - TZ=America/Sao_Paulo
    volumes:
      - ./n8n/data:/home/node/.n8n
    labels:
      - "traefik.enable=true"
      - "traefik.http.routers.n8n.rule=Host(`${N8N_DOMAIN}`)"
      - "traefik.http.routers.n8n.entrypoints=websecure"
      - "traefik.http.routers.n8n.tls.certresolver=letsencrypt"
      - "traefik.http.services.n8n.loadbalancer.server.port=5678"

  evolution-api:
    image: atendai/evolution-api:latest
    container_name: evolution-api
    restart: unless-stopped
    depends_on:
      postgres:
        condition: service_healthy
    networks:
      - proxy
      - internal
    environment:
      - SERVER_URL=https://${EVOLUTION_DOMAIN}
      - AUTHENTICATION_TYPE=apikey
      - AUTHENTICATION_API_KEY=${EVOLUTION_API_KEY}
      - DATABASE_ENABLED=true
      - DATABASE_PROVIDER=postgresql
      - DATABASE_CONNECTION_URI=postgresql://evolution:${POSTGRES_PASSWORD}@postgres:5432/evolution?schema=public
      - TZ=America/Sao_Paulo
    volumes:
      - ./evolution-api/instances:/evolution/instances
    labels:
      - "traefik.enable=true"
      - "traefik.http.routers.evolution.rule=Host(`${EVOLUTION_DOMAIN}`)"
      - "traefik.http.routers.evolution.entrypoints=websecure"
      - "traefik.http.routers.evolution.tls.certresolver=letsencrypt"
      - "traefik.http.services.evolution.loadbalancer.server.port=8080"
```

---

### ARQUIVO 9: public_html/stacks/wordpress/config.json

```json
{
    "name": "WordPress + MySQL",
    "version": "6.4",
    "description": "WordPress com MySQL e phpMyAdmin. Ideal para blogs e sites.",
    "icon": "fab fa-wordpress text-blue-600",
    "color": "bg-blue-100",
    "services": ["Traefik", "WordPress", "MySQL", "phpMyAdmin"],
    "domains": [
        {"key": "TRAEFIK_DOMAIN", "label": "Domínio do Traefik", "placeholder": "traefik.meusite.com"},
        {"key": "WORDPRESS_DOMAIN", "label": "Domínio do WordPress", "placeholder": "www.meusite.com"},
        {"key": "PHPMYADMIN_DOMAIN", "label": "Domínio do phpMyAdmin", "placeholder": "phpmyadmin.meusite.com"}
    ]
}
```

---

### ARQUIVO 10: public_html/stacks/wordpress/docker-compose.yml

```yaml
networks:
  proxy:
    external: true
  internal:
    driver: bridge

services:
  traefik:
    image: traefik:v2.11
    container_name: traefik
    restart: unless-stopped
    networks:
      - proxy
    ports:
      - "80:80"
      - "443:443"
    volumes:
      - /var/run/docker.sock:/var/run/docker.sock:ro
      - ./traefik/traefik.yml:/traefik.yml:ro
      - ./traefik/certs:/certs
    labels:
      - "traefik.enable=true"
      - "traefik.http.routers.traefik.rule=Host(`${TRAEFIK_DOMAIN}`)"
      - "traefik.http.routers.traefik.entrypoints=websecure"
      - "traefik.http.routers.traefik.tls.certresolver=letsencrypt"
      - "traefik.http.routers.traefik.service=api@internal"

  mysql:
    image: mysql:8.0
    container_name: mysql
    restart: unless-stopped
    networks:
      - internal
    environment:
      - MYSQL_ROOT_PASSWORD=${MYSQL_ROOT_PASSWORD}
      - MYSQL_DATABASE=wordpress
      - MYSQL_USER=wordpress
      - MYSQL_PASSWORD=${MYSQL_PASSWORD}
    volumes:
      - ./mysql/data:/var/lib/mysql
    healthcheck:
      test: ["CMD", "mysqladmin", "ping", "-h", "localhost"]
      interval: 10s
      timeout: 5s
      retries: 5

  wordpress:
    image: wordpress:latest
    container_name: wordpress
    restart: unless-stopped
    depends_on:
      mysql:
        condition: service_healthy
    networks:
      - proxy
      - internal
    environment:
      - WORDPRESS_DB_HOST=mysql
      - WORDPRESS_DB_USER=wordpress
      - WORDPRESS_DB_PASSWORD=${MYSQL_PASSWORD}
      - WORDPRESS_DB_NAME=wordpress
    volumes:
      - ./wordpress/html:/var/www/html
    labels:
      - "traefik.enable=true"
      - "traefik.http.routers.wordpress.rule=Host(`${WORDPRESS_DOMAIN}`)"
      - "traefik.http.routers.wordpress.entrypoints=websecure"
      - "traefik.http.routers.wordpress.tls.certresolver=letsencrypt"
      - "traefik.http.services.wordpress.loadbalancer.server.port=80"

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
      - PMA_PASSWORD=${MYSQL_ROOT_PASSWORD}
    labels:
      - "traefik.enable=true"
      - "traefik.http.routers.phpmyadmin.rule=Host(`${PHPMYADMIN_DOMAIN}`)"
      - "traefik.http.routers.phpmyadmin.entrypoints=websecure"
      - "traefik.http.routers.phpmyadmin.tls.certresolver=letsencrypt"
      - "traefik.http.services.phpmyadmin.loadbalancer.server.port=80"
```

---

### ARQUIVO 11: public_html/logs/.gitkeep

```
# Esta pasta armazena logs de instalação
```

---

## PASSO 2: COMANDOS GIT

Após criar TODOS os arquivos acima, execute estes comandos na raiz do projeto:

```bash
git init
git config user.name "Alexdejesus584"
git config user.email "alexbb4040@gmail.com"
git add -A
git commit -m "🚀 InstaladorPro v1.0.0 - Sistema de instalação de stacks Docker via SSH

✨ Funcionalidades:
- Interface web em PHP (Hostinger)
- Conexão SSH via phpseclib
- Senhas automáticas
- Terminal em tempo real

📦 Stacks:
- Stack Completa (Traefik+Portainer+n8n+Evolution+PostgreSQL)
- WordPress (Traefik+WordPress+MySQL+phpMyAdmin)"

git branch -M main
git remote add origin https://github.com/Alexdejesus584/instalador-pro-m2.git
git push -u origin main --force
```

---

## OBSERVAÇÕES

1. Se pedir autenticação, use Personal Access Token do GitHub
2. Se der erro de repositório existente, use `--force` no push
3. Certifique-se de criar TODAS as pastas (config/, includes/, logs/, stacks/)
