# 🚀 PROMPT PARA CLAUDE CODE - INSTALADORPRO V2

## OBJETIVO
Criar o sistema InstaladorPro v2 que:
1. Puxa as stacks de configuração do GitHub
2. Gera scripts bash de instalação automaticamente
3. Usuário só copia e cola no SSH do servidor

## REPOSITÓRIO
```
https://github.com/Alexdejesus584/instalador-pro-m2.git
```

## COMO VAI FUNCIONAR

```
┌─────────────────────────────────────────────────────────────────┐
│                    GITHUB (este repositório)                     │
│  stacks/                                                         │
│    ├── basico/config.json + docker-compose.yml                  │
│    ├── evolution/config.json + docker-compose.yml               │
│    ├── n8n/config.json + docker-compose.yml                     │
│    ├── typebot/config.json + docker-compose.yml                 │
│    └── ... (novas stacks adicionadas aqui)                      │
└─────────────────────────────────────────────────────────────────┘
                              │
                              │ Frontend puxa via GitHub Raw
                              ▼
┌─────────────────────────────────────────────────────────────────┐
│            HOSTINGER (instaladorpro.m2vendas.com.br)            │
│  public_html/index.php                                           │
│                                                                  │
│  1. Lista stacks disponíveis do GitHub                          │
│  2. Mostra grid de stacks para usuário escolher                 │
│  3. Usuário preenche domínios e email                           │
│  4. Sistema puxa docker-compose.yml do GitHub                   │
│  5. Substitui variáveis + gera senhas automáticas               │
│  6. Monta script bash completo                                  │
│  7. Usuário copia script e cola no SSH do servidor              │
└─────────────────────────────────────────────────────────────────┘
```

## ESTRUTURA DE PASTAS A CRIAR

```
instalador-pro-m2/
├── README.md
├── public_html/
│   └── index.php              ← Frontend (vai para Hostinger)
└── stacks/
    ├── basico/
    │   ├── config.json
    │   ├── docker-compose.yml
    │   └── traefik.yml
    ├── evolution/
    │   ├── config.json
    │   ├── docker-compose.yml
    │   └── traefik.yml
    ├── n8n/
    │   ├── config.json
    │   ├── docker-compose.yml
    │   └── traefik.yml
    ├── typebot/
    │   ├── config.json
    │   ├── docker-compose.yml
    │   └── traefik.yml
    ├── n8n-queue/
    │   ├── config.json
    │   └── docker-compose.yml
    ├── wordpress/
    │   ├── config.json
    │   └── docker-compose.yml
    ├── chatwoot/
    │   ├── config.json
    │   └── docker-compose.yml
    └── completo/
        ├── config.json
        └── docker-compose.yml
```

---

## ARQUIVOS PARA CRIAR

### 1. README.md

```markdown
# InstaladorPro v2.0 🐳

Sistema de instalação automática de stacks Docker que puxa as configurações do GitHub.

## 🏗️ Arquitetura

- **Frontend**: `public_html/index.php` hospedado na Hostinger
- **Stacks**: Pasta `stacks/` neste repositório GitHub

## 🚀 Como Funciona

1. Frontend lista stacks disponíveis do GitHub
2. Usuário seleciona stack e preenche domínios
3. Sistema gera script bash com senhas automáticas
4. Usuário copia e cola no SSH do servidor VPS

## 📦 Adicionar Nova Stack

1. Crie pasta em `stacks/nome-da-stack/`
2. Adicione `config.json` com campos e configurações
3. Adicione `docker-compose.yml` com variáveis `${VARIAVEL}`
4. Faça commit - a stack aparece automaticamente!

## 🔧 Estrutura do config.json

```json
{
    "id": "nome-stack",
    "name": "Nome Exibido",
    "description": "Descrição curta",
    "icon": "fa-icone",
    "color": "#cor",
    "services": ["Serviço1", "Serviço2"],
    "fields": [
        {"name": "VARIAVEL", "label": "Label", "placeholder": "exemplo.com", "required": true}
    ],
    "autoGenerate": {
        "SENHA": 20,
        "API_KEY": 64
    }
}
```

## 📄 Licença

MIT
```

---

### 2. stacks/basico/config.json

```json
{
    "id": "basico",
    "name": "Básico",
    "description": "Portainer + Traefik",
    "icon": "fa-layer-group",
    "iconType": "fas",
    "color": "#3b82f6",
    "services": ["Portainer", "Traefik"],
    "fields": [
        {
            "name": "TRAEFIK_DOMAIN",
            "label": "Domínio do Traefik",
            "placeholder": "traefik.seudominio.com",
            "required": true
        },
        {
            "name": "PORTAINER_DOMAIN",
            "label": "Domínio do Portainer",
            "placeholder": "portainer.seudominio.com",
            "required": true
        },
        {
            "name": "EMAIL",
            "label": "E-mail",
            "placeholder": "seu@email.com",
            "type": "email",
            "required": true
        }
    ],
    "directories": [
        "traefik/certs",
        "portainer"
    ],
    "preInstall": [
        "touch traefik/certs/acme.json",
        "chmod 600 traefik/certs/acme.json"
    ]
}
```

---

### 3. stacks/basico/docker-compose.yml

```yaml
networks:
  proxy:
    external: true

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
```

---

### 4. stacks/basico/traefik.yml

```yaml
api:
  dashboard: true

entryPoints:
  web:
    address: ":80"
    http:
      redirections:
        entryPoint:
          to: websecure
          scheme: https
  websecure:
    address: ":443"

certificatesResolvers:
  letsencrypt:
    acme:
      email: ${EMAIL}
      storage: /certs/acme.json
      httpChallenge:
        entryPoint: web

providers:
  docker:
    endpoint: "unix:///var/run/docker.sock"
    exposedByDefault: false
    network: proxy

log:
  level: INFO
```

---

### 5. stacks/evolution/config.json

```json
{
    "id": "evolution",
    "name": "Evolution Stack",
    "description": "Apenas Evolution API",
    "icon": "fa-whatsapp",
    "iconType": "fab",
    "color": "#22c55e",
    "services": ["Evolution API", "PostgreSQL", "Redis"],
    "fields": [
        {
            "name": "EVOLUTION_DOMAIN",
            "label": "Domínio da Evolution API",
            "placeholder": "api.seudominio.com",
            "required": true
        },
        {
            "name": "EMAIL",
            "label": "E-mail",
            "placeholder": "seu@email.com",
            "type": "email",
            "required": true
        }
    ],
    "autoGenerate": {
        "POSTGRES_PASSWORD": 20,
        "REDIS_PASSWORD": 20,
        "EVOLUTION_API_KEY": 64
    },
    "directories": [
        "traefik/certs",
        "postgres/data",
        "redis/data",
        "evolution/instances"
    ],
    "permissions": [
        {"path": "evolution", "owner": "1000:1000"}
    ],
    "preInstall": [
        "touch traefik/certs/acme.json",
        "chmod 600 traefik/certs/acme.json"
    ]
}
```

---

### 6. stacks/evolution/docker-compose.yml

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
      - "traefik.http.routers.traefik.rule=Host(`traefik.${EVOLUTION_DOMAIN}`)"
      - "traefik.http.routers.traefik.entrypoints=websecure"
      - "traefik.http.routers.traefik.tls.certresolver=letsencrypt"
      - "traefik.http.routers.traefik.service=api@internal"

  postgres:
    image: postgres:15-alpine
    container_name: postgres
    restart: unless-stopped
    networks:
      - internal
    environment:
      - POSTGRES_USER=postgres
      - POSTGRES_PASSWORD=${POSTGRES_PASSWORD}
      - POSTGRES_DB=evolution
    volumes:
      - ./postgres/data:/var/lib/postgresql/data
    healthcheck:
      test: ["CMD-SHELL", "pg_isready -U postgres"]
      interval: 5s
      timeout: 5s
      retries: 5

  redis:
    image: redis:7-alpine
    container_name: redis
    restart: unless-stopped
    networks:
      - internal
    command: redis-server --requirepass ${REDIS_PASSWORD}
    volumes:
      - ./redis/data:/data

  evolution:
    image: atendai/evolution-api:latest
    container_name: evolution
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
      - AUTHENTICATION_EXPOSE_IN_FETCH_INSTANCES=true
      - DATABASE_ENABLED=true
      - DATABASE_PROVIDER=postgresql
      - DATABASE_CONNECTION_URI=postgresql://postgres:${POSTGRES_PASSWORD}@postgres:5432/evolution?schema=public
      - DATABASE_SAVE_DATA_INSTANCE=true
      - DATABASE_SAVE_DATA_NEW_MESSAGE=true
      - DATABASE_SAVE_MESSAGE_UPDATE=true
      - DATABASE_SAVE_DATA_CONTACTS=true
      - DATABASE_SAVE_DATA_CHATS=true
      - CACHE_REDIS_ENABLED=true
      - CACHE_REDIS_URI=redis://:${REDIS_PASSWORD}@redis:6379
      - LOG_LEVEL=ERROR
      - DEL_INSTANCE=false
      - LANGUAGE=pt-BR
      - TZ=America/Sao_Paulo
    volumes:
      - ./evolution/instances:/evolution/instances
    labels:
      - "traefik.enable=true"
      - "traefik.http.routers.evolution.rule=Host(`${EVOLUTION_DOMAIN}`)"
      - "traefik.http.routers.evolution.entrypoints=websecure"
      - "traefik.http.routers.evolution.tls.certresolver=letsencrypt"
      - "traefik.http.services.evolution.loadbalancer.server.port=8080"
```

---

### 7. stacks/evolution/traefik.yml

```yaml
api:
  dashboard: true

entryPoints:
  web:
    address: ":80"
    http:
      redirections:
        entryPoint:
          to: websecure
          scheme: https
  websecure:
    address: ":443"

certificatesResolvers:
  letsencrypt:
    acme:
      email: ${EMAIL}
      storage: /certs/acme.json
      httpChallenge:
        entryPoint: web

providers:
  docker:
    endpoint: "unix:///var/run/docker.sock"
    exposedByDefault: false
    network: proxy

log:
  level: INFO
```

---

### 8. stacks/n8n/config.json

```json
{
    "id": "n8n",
    "name": "N8N Stack",
    "description": "Apenas N8N",
    "icon": "fa-project-diagram",
    "iconType": "fas",
    "color": "#f97316",
    "services": ["N8N", "PostgreSQL"],
    "fields": [
        {
            "name": "N8N_DOMAIN",
            "label": "Domínio do N8N",
            "placeholder": "n8n.seudominio.com",
            "required": true
        },
        {
            "name": "EMAIL",
            "label": "E-mail",
            "placeholder": "seu@email.com",
            "type": "email",
            "required": true
        }
    ],
    "autoGenerate": {
        "POSTGRES_PASSWORD": 20,
        "N8N_ENCRYPTION_KEY": 64
    },
    "directories": [
        "traefik/certs",
        "postgres/data",
        "n8n/data"
    ],
    "permissions": [
        {"path": "n8n/data", "owner": "1000:1000"}
    ],
    "preInstall": [
        "touch traefik/certs/acme.json",
        "chmod 600 traefik/certs/acme.json"
    ]
}
```

---

### 9. stacks/n8n/docker-compose.yml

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
      - "traefik.http.routers.traefik.rule=Host(`traefik.${N8N_DOMAIN}`)"
      - "traefik.http.routers.traefik.entrypoints=websecure"
      - "traefik.http.routers.traefik.tls.certresolver=letsencrypt"
      - "traefik.http.routers.traefik.service=api@internal"

  postgres:
    image: postgres:15-alpine
    container_name: postgres
    restart: unless-stopped
    networks:
      - internal
    environment:
      - POSTGRES_USER=postgres
      - POSTGRES_PASSWORD=${POSTGRES_PASSWORD}
      - POSTGRES_DB=n8n
    volumes:
      - ./postgres/data:/var/lib/postgresql/data
    healthcheck:
      test: ["CMD-SHELL", "pg_isready -U postgres"]
      interval: 5s
      timeout: 5s
      retries: 5

  n8n:
    image: n8nio/n8n:latest
    container_name: n8n
    restart: unless-stopped
    user: "1000:1000"
    depends_on:
      postgres:
        condition: service_healthy
    networks:
      - proxy
      - internal
    environment:
      - N8N_HOST=${N8N_DOMAIN}
      - N8N_PORT=5678
      - N8N_PROTOCOL=https
      - NODE_ENV=production
      - WEBHOOK_URL=https://${N8N_DOMAIN}/
      - GENERIC_TIMEZONE=America/Sao_Paulo
      - TZ=America/Sao_Paulo
      - N8N_ENCRYPTION_KEY=${N8N_ENCRYPTION_KEY}
      - DB_TYPE=postgresdb
      - DB_POSTGRESDB_HOST=postgres
      - DB_POSTGRESDB_PORT=5432
      - DB_POSTGRESDB_DATABASE=n8n
      - DB_POSTGRESDB_USER=postgres
      - DB_POSTGRESDB_PASSWORD=${POSTGRES_PASSWORD}
    volumes:
      - ./n8n/data:/home/node/.n8n
    labels:
      - "traefik.enable=true"
      - "traefik.http.routers.n8n.rule=Host(`${N8N_DOMAIN}`)"
      - "traefik.http.routers.n8n.entrypoints=websecure"
      - "traefik.http.routers.n8n.tls.certresolver=letsencrypt"
      - "traefik.http.services.n8n.loadbalancer.server.port=5678"
```

---

### 10. stacks/n8n/traefik.yml

```yaml
api:
  dashboard: true

entryPoints:
  web:
    address: ":80"
    http:
      redirections:
        entryPoint:
          to: websecure
          scheme: https
  websecure:
    address: ":443"

certificatesResolvers:
  letsencrypt:
    acme:
      email: ${EMAIL}
      storage: /certs/acme.json
      httpChallenge:
        entryPoint: web

providers:
  docker:
    endpoint: "unix:///var/run/docker.sock"
    exposedByDefault: false
    network: proxy

log:
  level: INFO
```

---

### 11. stacks/typebot/config.json

```json
{
    "id": "typebot",
    "name": "Typebot Stack",
    "description": "Apenas Typebot",
    "icon": "fa-robot",
    "iconType": "fas",
    "color": "#8b5cf6",
    "services": ["Typebot Builder", "Typebot Viewer", "PostgreSQL", "MinIO"],
    "fields": [
        {
            "name": "TYPEBOT_DOMAIN",
            "label": "Domínio do Typebot Builder",
            "placeholder": "typebot.seudominio.com",
            "required": true
        },
        {
            "name": "BOT_DOMAIN",
            "label": "Domínio do Bot (Viewer)",
            "placeholder": "bot.seudominio.com",
            "required": true
        },
        {
            "name": "STORAGE_DOMAIN",
            "label": "Domínio do Storage",
            "placeholder": "storage.seudominio.com",
            "required": true
        },
        {
            "name": "EMAIL",
            "label": "E-mail",
            "placeholder": "seu@email.com",
            "type": "email",
            "required": true
        }
    ],
    "autoGenerate": {
        "POSTGRES_PASSWORD": 20,
        "MINIO_ROOT_PASSWORD": 20,
        "ENCRYPTION_SECRET": 64,
        "NEXTAUTH_SECRET": 64
    },
    "directories": [
        "traefik/certs",
        "postgres/data",
        "minio/data"
    ],
    "preInstall": [
        "touch traefik/certs/acme.json",
        "chmod 600 traefik/certs/acme.json"
    ]
}
```

---

### 12. stacks/typebot/docker-compose.yml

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
      - "traefik.http.routers.traefik.rule=Host(`traefik.${TYPEBOT_DOMAIN}`)"
      - "traefik.http.routers.traefik.entrypoints=websecure"
      - "traefik.http.routers.traefik.tls.certresolver=letsencrypt"
      - "traefik.http.routers.traefik.service=api@internal"

  postgres:
    image: postgres:15-alpine
    container_name: postgres
    restart: unless-stopped
    networks:
      - internal
    environment:
      - POSTGRES_USER=postgres
      - POSTGRES_PASSWORD=${POSTGRES_PASSWORD}
      - POSTGRES_DB=typebot
    volumes:
      - ./postgres/data:/var/lib/postgresql/data
    healthcheck:
      test: ["CMD-SHELL", "pg_isready -U postgres"]
      interval: 5s
      timeout: 5s
      retries: 5

  minio:
    image: minio/minio
    container_name: minio
    restart: unless-stopped
    networks:
      - proxy
      - internal
    command: server /data --console-address ":9001"
    environment:
      - MINIO_ROOT_USER=minio
      - MINIO_ROOT_PASSWORD=${MINIO_ROOT_PASSWORD}
    volumes:
      - ./minio/data:/data
    labels:
      - "traefik.enable=true"
      - "traefik.http.routers.minio.rule=Host(`${STORAGE_DOMAIN}`)"
      - "traefik.http.routers.minio.entrypoints=websecure"
      - "traefik.http.routers.minio.tls.certresolver=letsencrypt"
      - "traefik.http.services.minio.loadbalancer.server.port=9000"

  typebot-builder:
    image: baptistearno/typebot-builder:latest
    container_name: typebot-builder
    restart: unless-stopped
    depends_on:
      postgres:
        condition: service_healthy
    networks:
      - proxy
      - internal
    environment:
      - DATABASE_URL=postgresql://postgres:${POSTGRES_PASSWORD}@postgres:5432/typebot
      - NEXTAUTH_URL=https://${TYPEBOT_DOMAIN}
      - NEXT_PUBLIC_VIEWER_URL=https://${BOT_DOMAIN}
      - ENCRYPTION_SECRET=${ENCRYPTION_SECRET}
      - NEXTAUTH_SECRET=${NEXTAUTH_SECRET}
      - ADMIN_EMAIL=${EMAIL}
      - DISABLE_SIGNUP=false
      - S3_ACCESS_KEY=minio
      - S3_SECRET_KEY=${MINIO_ROOT_PASSWORD}
      - S3_BUCKET=typebot
      - S3_ENDPOINT=https://${STORAGE_DOMAIN}
    labels:
      - "traefik.enable=true"
      - "traefik.http.routers.typebot-builder.rule=Host(`${TYPEBOT_DOMAIN}`)"
      - "traefik.http.routers.typebot-builder.entrypoints=websecure"
      - "traefik.http.routers.typebot-builder.tls.certresolver=letsencrypt"
      - "traefik.http.services.typebot-builder.loadbalancer.server.port=3000"

  typebot-viewer:
    image: baptistearno/typebot-viewer:latest
    container_name: typebot-viewer
    restart: unless-stopped
    depends_on:
      postgres:
        condition: service_healthy
    networks:
      - proxy
      - internal
    environment:
      - DATABASE_URL=postgresql://postgres:${POSTGRES_PASSWORD}@postgres:5432/typebot
      - NEXTAUTH_URL=https://${TYPEBOT_DOMAIN}
      - NEXT_PUBLIC_VIEWER_URL=https://${BOT_DOMAIN}
      - ENCRYPTION_SECRET=${ENCRYPTION_SECRET}
    labels:
      - "traefik.enable=true"
      - "traefik.http.routers.typebot-viewer.rule=Host(`${BOT_DOMAIN}`)"
      - "traefik.http.routers.typebot-viewer.entrypoints=websecure"
      - "traefik.http.routers.typebot-viewer.tls.certresolver=letsencrypt"
      - "traefik.http.services.typebot-viewer.loadbalancer.server.port=3000"
```

---

### 13. stacks/typebot/traefik.yml

```yaml
api:
  dashboard: true

entryPoints:
  web:
    address: ":80"
    http:
      redirections:
        entryPoint:
          to: websecure
          scheme: https
  websecure:
    address: ":443"

certificatesResolvers:
  letsencrypt:
    acme:
      email: ${EMAIL}
      storage: /certs/acme.json
      httpChallenge:
        entryPoint: web

providers:
  docker:
    endpoint: "unix:///var/run/docker.sock"
    exposedByDefault: false
    network: proxy

log:
  level: INFO
```

---

### 14. public_html/index.php

Este é o arquivo principal do frontend. Crie ele com o seguinte conteúdo:

```php
<?php
/**
 * InstaladorPro v2.0 - Instalador Automático de Stacks Docker
 * Puxa stacks do GitHub e gera scripts de instalação
 */

session_start();
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Configurações - ALTERE AQUI SE NECESSÁRIO
define('APP_NAME', 'Instalador Automático');
define('APP_VERSION', '2.0.0');
define('GITHUB_USER', 'Alexdejesus584');
define('GITHUB_REPO', 'instalador-pro-m2');
define('GITHUB_BRANCH', 'main');
define('GITHUB_RAW_URL', 'https://raw.githubusercontent.com/' . GITHUB_USER . '/' . GITHUB_REPO . '/' . GITHUB_BRANCH);
define('GITHUB_API_URL', 'https://api.github.com/repos/' . GITHUB_USER . '/' . GITHUB_REPO . '/contents/stacks');

// Cache
define('CACHE_DIR', __DIR__ . '/cache');
define('CACHE_TIME', 300);

if (!is_dir(CACHE_DIR)) {
    @mkdir(CACHE_DIR, 0755, true);
}

// Funções de busca no GitHub
function fetchFromGitHub($path) {
    $url = GITHUB_RAW_URL . '/' . $path;
    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'header' => ['User-Agent: InstaladorPro/2.0'],
            'timeout' => 10
        ]
    ]);
    return @file_get_contents($url, false, $context);
}

function listStacksFromGitHub() {
    $cacheFile = CACHE_DIR . '/stacks_list.json';
    
    if (file_exists($cacheFile) && (time() - filemtime($cacheFile)) < CACHE_TIME) {
        return json_decode(file_get_contents($cacheFile), true);
    }
    
    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'header' => ['User-Agent: InstaladorPro/2.0', 'Accept: application/vnd.github.v3+json'],
            'timeout' => 10
        ]
    ]);
    
    $response = @file_get_contents(GITHUB_API_URL, false, $context);
    
    if ($response === false) {
        return ['basico', 'evolution', 'n8n', 'typebot'];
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
    
    file_put_contents($cacheFile, json_encode($stacks));
    return $stacks;
}

function getStackConfig($stackId) {
    $cacheFile = CACHE_DIR . "/stack_{$stackId}.json";
    
    if (file_exists($cacheFile) && (time() - filemtime($cacheFile)) < CACHE_TIME) {
        return json_decode(file_get_contents($cacheFile), true);
    }
    
    $content = fetchFromGitHub("stacks/{$stackId}/config.json");
    
    if ($content === false) {
        return null;
    }
    
    $config = json_decode($content, true);
    
    if ($config) {
        file_put_contents($cacheFile, $content);
    }
    
    return $config;
}

function getStackDockerCompose($stackId) {
    return fetchFromGitHub("stacks/{$stackId}/docker-compose.yml");
}

function getStackTraefikConfig($stackId) {
    $content = fetchFromGitHub("stacks/{$stackId}/traefik.yml");
    if (!$content) {
        return "api:\n  dashboard: true\n\nentryPoints:\n  web:\n    address: ':80'\n    http:\n      redirections:\n        entryPoint:\n          to: websecure\n          scheme: https\n  websecure:\n    address: ':443'\n\ncertificatesResolvers:\n  letsencrypt:\n    acme:\n      email: \${EMAIL}\n      storage: /certs/acme.json\n      httpChallenge:\n        entryPoint: web\n\nproviders:\n  docker:\n    endpoint: 'unix:///var/run/docker.sock'\n    exposedByDefault: false\n    network: proxy\n\nlog:\n  level: INFO";
    }
    return $content;
}

function loadAllStacks() {
    $stackIds = listStacksFromGitHub();
    $stacks = [];
    
    foreach ($stackIds as $stackId) {
        $config = getStackConfig($stackId);
        if ($config) {
            $config['id'] = $stackId;
            $stacks[$stackId] = $config;
        }
    }
    
    return $stacks;
}

function generatePassword($length = 32) {
    return bin2hex(random_bytes($length / 2));
}

function replaceVariables($template, $variables) {
    foreach ($variables as $key => $value) {
        $template = str_replace('${' . $key . '}', $value, $template);
    }
    return $template;
}

function generateInstallScript($stackId, $config, $userInputs) {
    $autoGenerated = [];
    if (isset($config['autoGenerate'])) {
        foreach ($config['autoGenerate'] as $key => $length) {
            $autoGenerated[$key] = generatePassword($length);
        }
    }
    
    $variables = array_merge($userInputs, $autoGenerated);
    
    $dockerCompose = getStackDockerCompose($stackId);
    $traefikConfig = getStackTraefikConfig($stackId);
    
    $dockerCompose = replaceVariables($dockerCompose, $variables);
    $traefikConfig = replaceVariables($traefikConfig, $variables);
    
    $script = "#!/bin/bash\n\n";
    $script .= "#===============================================================================\n";
    $script .= "# INSTALADOR AUTOMÁTICO - " . strtoupper($config['name']) . "\n";
    $script .= "# Gerado em: " . date('d/m/Y H:i:s') . "\n";
    $script .= "#===============================================================================\n\n";
    $script .= "set -e\n\n";
    $script .= "GREEN='\\033[0;32m'\nYELLOW='\\033[1;33m'\nNC='\\033[0m'\n\n";
    $script .= "echo -e \"\${GREEN}🚀 Iniciando instalação - {$config['name']}\${NC}\"\n\n";
    
    // Docker
    $script .= "if ! command -v docker &> /dev/null; then\n";
    $script .= "    echo -e \"\${YELLOW}📦 Instalando Docker...\${NC}\"\n";
    $script .= "    curl -fsSL https://get.docker.com | sh\n";
    $script .= "    systemctl start docker && systemctl enable docker\n";
    $script .= "fi\n\n";
    
    // Diretório
    $script .= "mkdir -p /opt/{$stackId}\ncd /opt/{$stackId}\n\n";
    
    // Subdiretórios
    if (isset($config['directories'])) {
        $script .= "mkdir -p " . implode(' ', $config['directories']) . "\n\n";
    }
    
    // Rede
    $script .= "docker network create proxy 2>/dev/null || true\n\n";
    
    // docker-compose.yml
    $script .= "cat > docker-compose.yml << 'EOFCOMPOSE'\n{$dockerCompose}\nEOFCOMPOSE\n\n";
    
    // traefik.yml
    $script .= "mkdir -p traefik\ncat > traefik/traefik.yml << 'EOFTRAEFIK'\n{$traefikConfig}\nEOFTRAEFIK\n\n";
    
    // Pre-install
    if (isset($config['preInstall'])) {
        foreach ($config['preInstall'] as $cmd) {
            $script .= "{$cmd}\n";
        }
        $script .= "\n";
    }
    
    // Permissões
    if (isset($config['permissions'])) {
        foreach ($config['permissions'] as $perm) {
            $script .= "mkdir -p {$perm['path']} && chown -R {$perm['owner']} {$perm['path']}\n";
        }
        $script .= "\n";
    }
    
    // Iniciar
    $script .= "docker compose up -d\n\n";
    $script .= "echo -e \"\${YELLOW}⏳ Aguardando serviços...\${NC}\"\nsleep 20\n\n";
    $script .= "docker ps\n\n";
    
    // Info final
    $script .= "echo ''\necho -e \"\${GREEN}✅ INSTALAÇÃO CONCLUÍDA!\${NC}\"\necho ''\n";
    $script .= "echo 'URLs:'\n";
    foreach ($userInputs as $key => $value) {
        if (strpos($key, 'DOMAIN') !== false) {
            $script .= "echo '  • https://{$value}'\n";
        }
    }
    $script .= "echo ''\necho 'Credenciais:'\n";
    foreach ($autoGenerated as $key => $value) {
        $script .= "echo '  • {$key}: {$value}'\n";
    }
    $script .= "echo ''\necho 'Diretório: /opt/{$stackId}'\n";
    
    return ['script' => $script, 'credentials' => $autoGenerated];
}

// API
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'generate') {
    header('Content-Type: application/json');
    
    $stackId = $_POST['stack'] ?? '';
    $stacks = loadAllStacks();
    
    if (!isset($stacks[$stackId])) {
        echo json_encode(['success' => false, 'error' => 'Stack não encontrada']);
        exit;
    }
    
    $config = $stacks[$stackId];
    $userInputs = [];
    
    foreach ($config['fields'] as $field) {
        if (isset($_POST[$field['name']])) {
            $userInputs[$field['name']] = trim($_POST[$field['name']]);
        }
    }
    
    $result = generateInstallScript($stackId, $config, $userInputs);
    echo json_encode(['success' => true, 'script' => $result['script'], 'credentials' => $result['credentials'], 'stack' => $config['name']]);
    exit;
}

if (isset($_GET['api']) && $_GET['api'] === 'clear-cache') {
    array_map('unlink', glob(CACHE_DIR . '/*'));
    header('Content-Type: application/json');
    echo json_encode(['success' => true]);
    exit;
}

$stacks = loadAllStacks();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= APP_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); min-height: 100vh; }
        .card { background: rgba(30, 41, 59, 0.8); border: 1px solid rgba(71, 85, 105, 0.5); transition: all 0.3s; }
        .card:hover { border-color: rgba(99, 102, 241, 0.5); transform: translateY(-2px); }
        .card.selected { border-color: #6366f1; box-shadow: 0 0 20px rgba(99, 102, 241, 0.3); }
        .input-dark { background: rgba(15, 23, 42, 0.8); border: 1px solid rgba(71, 85, 105, 0.5); color: #e2e8f0; }
        .input-dark:focus { border-color: #6366f1; outline: none; }
        .btn-primary { background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%); }
        .terminal { background: #0f172a; font-family: monospace; font-size: 12px; }
    </style>
</head>
<body class="text-gray-200">
    <header class="border-b border-slate-700 bg-slate-900/50 backdrop-blur-sm sticky top-0 z-50">
        <div class="container mx-auto px-4 py-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 bg-indigo-600 rounded-lg flex items-center justify-center">
                        <i class="fab fa-docker text-xl"></i>
                    </div>
                    <div>
                        <h1 class="text-xl font-bold text-white"><?= APP_NAME ?></h1>
                        <p class="text-xs text-slate-400">Configure e instale em segundos</p>
                    </div>
                </div>
                <a href="https://github.com/<?= GITHUB_USER ?>/<?= GITHUB_REPO ?>" target="_blank" class="text-slate-400 hover:text-white">
                    <i class="fab fa-github text-xl"></i>
                </a>
            </div>
        </div>
    </header>

    <main class="container mx-auto px-4 py-8">
        <div class="mb-8">
            <h2 class="text-lg font-semibold text-indigo-400 mb-2"><i class="fas fa-th-large mr-2"></i>Instalações Disponíveis</h2>
            <p class="text-slate-400 text-sm">Selecione o tipo de instalação desejada</p>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4 mb-8">
            <?php foreach ($stacks as $id => $stack): ?>
            <div class="card rounded-xl p-4 cursor-pointer" onclick="selectStack('<?= $id ?>')" id="stack-<?= $id ?>">
                <div class="flex flex-col items-center text-center">
                    <div class="w-14 h-14 rounded-xl flex items-center justify-center mb-3" style="background: <?= $stack['color'] ?? '#6366f1' ?>20;">
                        <i class="<?= $stack['iconType'] ?? 'fas' ?> <?= $stack['icon'] ?? 'fa-cube' ?> text-2xl" style="color: <?= $stack['color'] ?? '#6366f1' ?>;"></i>
                    </div>
                    <h3 class="font-semibold text-white text-sm mb-1"><?= $stack['name'] ?></h3>
                    <p class="text-xs text-slate-400"><?= $stack['description'] ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div id="config-form" class="hidden">
            <div class="card rounded-xl p-6">
                <h3 class="text-lg font-semibold text-white mb-4"><i class="fas fa-cog mr-2 text-indigo-400"></i>Configurações</h3>
                <form id="stack-form">
                    <input type="hidden" name="action" value="generate">
                    <input type="hidden" name="stack" id="selected-stack">
                    <div id="form-fields" class="grid md:grid-cols-2 gap-4"></div>
                    <div class="pt-4">
                        <button type="submit" class="btn-primary w-full py-3 rounded-lg font-semibold text-white" id="submit-btn">
                            <i class="fas fa-rocket mr-2"></i>Gerar Script
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div id="script-output" class="hidden mt-6">
            <div class="card rounded-xl p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-white"><i class="fas fa-terminal mr-2 text-green-400"></i>Script de Instalação</h3>
                    <button onclick="copyScript()" id="copy-btn" class="px-4 py-2 rounded-lg text-sm text-indigo-400 border border-indigo-400/30 hover:bg-indigo-400/10">
                        <i class="fas fa-copy mr-2"></i>Copiar
                    </button>
                </div>
                <div class="terminal rounded-lg p-4 max-h-96 overflow-auto">
                    <pre id="script-content" class="text-green-400 whitespace-pre-wrap text-xs"></pre>
                </div>
                <div class="mt-4 p-4 bg-amber-500/10 border border-amber-500/30 rounded-lg">
                    <p class="text-amber-400 text-sm"><i class="fas fa-info-circle mr-2"></i>Copie e cole no SSH do servidor como root.</p>
                </div>
                <div id="credentials-output" class="mt-4 p-4 bg-slate-800 rounded-lg hidden">
                    <h4 class="font-semibold text-white mb-3"><i class="fas fa-key mr-2 text-yellow-400"></i>Credenciais</h4>
                    <div id="credentials-list" class="space-y-2 text-sm font-mono"></div>
                </div>
            </div>
        </div>
    </main>

    <footer class="border-t border-slate-700 mt-12 py-6 text-center text-slate-400 text-sm">
        <?= APP_NAME ?> v<?= APP_VERSION ?>
    </footer>

    <script>
        const stacks = <?= json_encode($stacks) ?>;
        
        function selectStack(stackId) {
            const stack = stacks[stackId];
            document.querySelectorAll('.card').forEach(c => c.classList.remove('selected'));
            document.getElementById('stack-' + stackId).classList.add('selected');
            document.getElementById('config-form').classList.remove('hidden');
            document.getElementById('script-output').classList.add('hidden');
            document.getElementById('selected-stack').value = stackId;
            
            const fields = document.getElementById('form-fields');
            fields.innerHTML = '';
            
            stack.fields.forEach(f => {
                fields.innerHTML += `
                    <div>
                        <label class="block text-sm text-slate-300 mb-2"><i class="fas fa-${f.type === 'email' ? 'envelope' : 'globe'} mr-2 text-indigo-400"></i>${f.label}</label>
                        <input type="${f.type || 'text'}" name="${f.name}" placeholder="${f.placeholder || ''}" class="input-dark w-full px-4 py-3 rounded-lg" ${f.required ? 'required' : ''}>
                    </div>`;
            });
            
            document.getElementById('config-form').scrollIntoView({ behavior: 'smooth' });
        }

        document.getElementById('stack-form').addEventListener('submit', async function(e) {
            e.preventDefault();
            const btn = document.getElementById('submit-btn');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Gerando...';
            
            try {
                const res = await fetch('', { method: 'POST', body: new FormData(this) });
                const data = await res.json();
                
                if (data.success) {
                    document.getElementById('script-content').textContent = data.script;
                    document.getElementById('script-output').classList.remove('hidden');
                    
                    const creds = document.getElementById('credentials-list');
                    creds.innerHTML = '';
                    if (data.credentials) {
                        for (const [k, v] of Object.entries(data.credentials)) {
                            creds.innerHTML += `<div class="flex justify-between py-2 border-b border-slate-700"><span class="text-slate-400">${k}:</span><code class="text-green-400 bg-slate-900 px-2 py-1 rounded text-xs">${v}</code></div>`;
                        }
                        document.getElementById('credentials-output').classList.remove('hidden');
                    }
                    document.getElementById('script-output').scrollIntoView({ behavior: 'smooth' });
                }
            } catch (err) {
                alert('Erro: ' + err.message);
            }
            
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-rocket mr-2"></i>Gerar Script';
        });

        function copyScript() {
            navigator.clipboard.writeText(document.getElementById('script-content').textContent).then(() => {
                const btn = document.getElementById('copy-btn');
                btn.innerHTML = '<i class="fas fa-check mr-2"></i>Copiado!';
                setTimeout(() => btn.innerHTML = '<i class="fas fa-copy mr-2"></i>Copiar', 2000);
            });
        }
    </script>
</body>
</html>
```

---

## COMANDOS GIT PARA EXECUTAR

Após criar todos os arquivos, execute:

```bash
git add -A
git commit -m "🚀 InstaladorPro v2.0 - Sistema que puxa stacks do GitHub

Arquitetura:
- Frontend em public_html/index.php (para Hostinger)
- Stacks em stacks/ (GitHub)

Stacks incluídas:
- basico (Portainer + Traefik)
- evolution (Evolution API + PostgreSQL + Redis)
- n8n (N8N + PostgreSQL)
- typebot (Typebot Builder/Viewer + PostgreSQL + MinIO)

Funcionalidades:
- Puxa stacks automaticamente do GitHub
- Gera senhas automáticas
- Cache de 5 minutos
- Interface tema escuro"

git push origin main
```

---

## RESUMO

1. **Crie todos os arquivos** listados acima
2. **Faça commit e push** para o GitHub
3. **Copie `public_html/index.php`** para a Hostinger em `instaladorpro.m2vendas.com.br`
4. **Para adicionar novas stacks**: crie pasta em `stacks/`, adicione `config.json` e `docker-compose.yml`, faça commit
5. **As stacks aparecem automaticamente** no instalador!
