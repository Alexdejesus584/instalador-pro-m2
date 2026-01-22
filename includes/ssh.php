<?php
/**
 * SSH Handler - Gerencia conexões SSH usando phpseclib
 * 
 * phpseclib é uma biblioteca PHP pura que não requer extensões
 * Funciona em qualquer hospedagem compartilhada
 */

use phpseclib3\Net\SSH2;
use phpseclib3\Crypt\PublicKeyLoader;

/**
 * Testa conexão SSH
 */
function testSSHConnection($data) {
    $host = $data['host'] ?? '';
    $port = $data['port'] ?? 22;
    $username = $data['username'] ?? '';
    $password = $data['password'] ?? '';
    
    if (empty($host) || empty($username) || empty($password)) {
        return ['success' => false, 'error' => 'Dados de conexão incompletos'];
    }
    
    try {
        $ssh = new SSH2($host, $port);
        $ssh->setTimeout(10);
        
        if (!$ssh->login($username, $password)) {
            return ['success' => false, 'error' => 'Falha na autenticação. Verifique usuário e senha.'];
        }
        
        // Obter informações do servidor
        $serverInfo = $ssh->exec('uname -a');
        $ssh->disconnect();
        
        return [
            'success' => true,
            'message' => 'Conexão estabelecida com sucesso',
            'server_info' => trim($serverInfo)
        ];
        
    } catch (Exception $e) {
        return ['success' => false, 'error' => 'Erro de conexão: ' . $e->getMessage()];
    }
}

/**
 * Instala uma stack no servidor remoto
 */
function installStack($data) {
    $sshConfig = $data['ssh'] ?? [];
    $stackSlug = $data['stack'] ?? '';
    $domains = $data['domains'] ?? [];
    $email = $data['email'] ?? '';
    
    // Validações
    if (empty($sshConfig['host']) || empty($sshConfig['username']) || empty($sshConfig['password'])) {
        return ['success' => false, 'error' => 'Dados SSH incompletos'];
    }
    
    if (empty($stackSlug)) {
        return ['success' => false, 'error' => 'Stack não especificada'];
    }
    
    // Carregar stack
    $stack = getStackBySlug($stackSlug);
    if (!$stack) {
        return ['success' => false, 'error' => 'Stack não encontrada'];
    }
    
    // Criar job ID único
    $jobId = uniqid('install_', true);
    
    // Criar arquivo de status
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
    
    // Executar instalação em background (se possível) ou diretamente
    // Em hospedagem compartilhada, vamos executar diretamente
    executeInstallation($jobId, $sshConfig, $stack, $domains, $email);
    
    return [
        'success' => true,
        'job_id' => $jobId,
        'message' => 'Instalação iniciada'
    ];
}

/**
 * Executa a instalação
 */
function executeInstallation($jobId, $sshConfig, $stack, $domains, $email) {
    $statusFile = LOGS_DIR . "/$jobId.json";
    
    // Função para atualizar status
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
        // Conectar via SSH
        $updateStatus(5, 'Conectando ao servidor...', 'Estabelecendo conexão SSH...');
        
        $ssh = new SSH2($sshConfig['host'], $sshConfig['port'] ?? 22);
        $ssh->setTimeout(300); // 5 minutos timeout
        
        if (!$ssh->login($sshConfig['username'], $sshConfig['password'])) {
            throw new Exception('Falha na autenticação SSH');
        }
        
        $updateStatus(10, 'Conectado', 'Conexão SSH estabelecida', 'success');
        
        // Gerar senhas automáticas
        $passwords = generatePasswords();
        
        // Preparar variáveis
        $vars = array_merge($domains, [
            'EMAIL' => $email,
            'POSTGRES_PASSWORD' => $passwords['postgres'],
            'EVOLUTION_API_KEY' => $passwords['api_key'],
            'N8N_ENCRYPTION_KEY' => $passwords['n8n_key'],
            'TRAEFIK_PASSWORD' => $passwords['traefik']
        ]);
        
        // Substituir variáveis no docker-compose
        $dockerCompose = $stack['docker_compose'] ?? '';
        foreach ($vars as $key => $value) {
            $dockerCompose = str_replace('${' . $key . '}', $value, $dockerCompose);
            $dockerCompose = str_replace('$' . $key, $value, $dockerCompose);
        }
        
        // Criar diretórios
        $updateStatus(15, 'Criando diretórios...', 'mkdir -p /opt/docker-stack');
        $ssh->exec('mkdir -p /opt/docker-stack/{traefik/config,traefik/certs,portainer,n8n/data,evolution-api/instances,evolution-api/store,postgres/data}');
        
        // Verificar/Instalar Docker
        $updateStatus(20, 'Verificando Docker...', 'Verificando instalação do Docker...');
        $dockerCheck = $ssh->exec('which docker');
        
        if (empty(trim($dockerCheck))) {
            $updateStatus(25, 'Instalando Docker...', 'Docker não encontrado. Instalando...', 'warning');
            
            // Instalar Docker
            $ssh->exec('apt-get update && apt-get install -y ca-certificates curl gnupg');
            $ssh->exec('install -m 0755 -d /etc/apt/keyrings');
            $ssh->exec('curl -fsSL https://download.docker.com/linux/ubuntu/gpg | gpg --dearmor -o /etc/apt/keyrings/docker.gpg');
            $ssh->exec('chmod a+r /etc/apt/keyrings/docker.gpg');
            $ssh->exec('echo "deb [arch=$(dpkg --print-architecture) signed-by=/etc/apt/keyrings/docker.gpg] https://download.docker.com/linux/ubuntu $(. /etc/os-release && echo "$VERSION_CODENAME") stable" | tee /etc/apt/sources.list.d/docker.list > /dev/null');
            $ssh->exec('apt-get update && apt-get install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin');
            $ssh->exec('systemctl start docker && systemctl enable docker');
            
            $updateStatus(35, 'Docker instalado', 'Docker instalado com sucesso', 'success');
        } else {
            $updateStatus(30, 'Docker OK', 'Docker já está instalado', 'success');
        }
        
        // Criar rede Docker
        $updateStatus(40, 'Criando rede Docker...', 'docker network create proxy');
        $ssh->exec('docker network create proxy 2>/dev/null || true');
        
        // Criar arquivo traefik.yml
        $updateStatus(45, 'Configurando Traefik...', 'Criando arquivo de configuração do Traefik...');
        $traefikConfig = generateTraefikConfig($email);
        $ssh->exec("cat > /opt/docker-stack/traefik/traefik.yml << 'TRAEFIKEOF'\n" . $traefikConfig . "\nTRAEFIKEOF");
        
        // Criar middlewares
        $middlewaresConfig = generateMiddlewaresConfig();
        $ssh->exec("cat > /opt/docker-stack/traefik/config/middlewares.yml << 'MWEOF'\n" . $middlewaresConfig . "\nMWEOF");
        
        // Criar acme.json
        $ssh->exec('touch /opt/docker-stack/traefik/certs/acme.json && chmod 600 /opt/docker-stack/traefik/certs/acme.json');
        
        // Criar docker-compose.yml
        $updateStatus(55, 'Criando Docker Compose...', 'Gerando docker-compose.yml...');
        $ssh->exec("cat > /opt/docker-stack/docker-compose.yml << 'COMPOSEEOF'\n" . $dockerCompose . "\nCOMPOSEEOF");
        
        // Corrigir permissões
        $updateStatus(60, 'Corrigindo permissões...', 'Ajustando permissões de arquivos...');
        $ssh->exec('chown -R 1000:1000 /opt/docker-stack/n8n/data');
        $ssh->exec('chown -R 1000:1000 /opt/docker-stack/evolution-api');
        
        // Iniciar containers
        $updateStatus(70, 'Iniciando containers...', 'docker compose up -d');
        $output = $ssh->exec('cd /opt/docker-stack && docker compose up -d 2>&1');
        $updateStatus(80, 'Containers iniciados', $output);
        
        // Aguardar containers ficarem prontos
        $updateStatus(85, 'Aguardando serviços...', 'Verificando status dos containers...');
        sleep(10);
        
        $containersStatus = $ssh->exec('docker ps --format "{{.Names}}: {{.Status}}"');
        $updateStatus(90, 'Verificando containers', $containersStatus);
        
        // Verificar se todos estão rodando
        $psOutput = $ssh->exec('docker ps --format "{{.Names}}"');
        $runningContainers = array_filter(explode("\n", trim($psOutput)));
        
        $requiredContainers = ['traefik', 'portainer', 'n8n', 'postgres', 'evolution-api'];
        $allRunning = true;
        
        foreach ($requiredContainers as $container) {
            if (!in_array($container, $runningContainers)) {
                $allRunning = false;
                $updateStatus(90, 'Aviso', "Container $container não está rodando", 'warning');
            }
        }
        
        // Preparar credenciais
        $credentials = [
            'Portainer URL' => 'https://' . ($domains['PORTAINER_DOMAIN'] ?? 'portainer.exemplo.com'),
            'Traefik URL' => 'https://' . ($domains['TRAEFIK_DOMAIN'] ?? 'traefik.exemplo.com'),
            'n8n URL' => 'https://' . ($domains['N8N_DOMAIN'] ?? 'n8n.exemplo.com'),
            'Evolution API URL' => 'https://' . ($domains['EVOLUTION_DOMAIN'] ?? 'api.exemplo.com'),
            'Evolution Manager' => 'https://' . ($domains['EVOLUTION_DOMAIN'] ?? 'api.exemplo.com') . '/manager',
            'Evolution API Key' => $passwords['api_key'],
            'PostgreSQL Senha' => $passwords['postgres'],
            'n8n Encryption Key' => $passwords['n8n_key']
        ];
        
        // Salvar credenciais no servidor
        $credentialsText = "=== CREDENCIAIS DO SISTEMA ===\n\n";
        $credentialsText .= "Data: " . date('Y-m-d H:i:s') . "\n\n";
        foreach ($credentials as $key => $value) {
            $credentialsText .= "$key: $value\n";
        }
        $ssh->exec("cat > /opt/docker-stack/CREDENCIAIS.txt << 'CREDEOF'\n" . $credentialsText . "\nCREDEOF");
        $ssh->exec('chmod 600 /opt/docker-stack/CREDENCIAIS.txt');
        
        // Finalizar
        $updateStatus(100, 'Instalação concluída!', 'Instalação finalizada com sucesso!', 'success');
        
        // Atualizar status final
        $data = json_decode(file_get_contents($statusFile), true);
        $data['complete'] = true;
        $data['credentials'] = $credentials;
        file_put_contents($statusFile, json_encode($data));
        
        $ssh->disconnect();
        
    } catch (Exception $e) {
        $data = json_decode(file_get_contents($statusFile), true);
        $data['error'] = $e->getMessage();
        $data['logs'][] = ['text' => 'ERRO: ' . $e->getMessage(), 'type' => 'error', 'time' => date('H:i:s')];
        file_put_contents($statusFile, json_encode($data));
    }
}

/**
 * Gera senhas aleatórias
 */
function generatePasswords() {
    return [
        'postgres' => bin2hex(random_bytes(10)),
        'api_key' => bin2hex(random_bytes(32)),
        'n8n_key' => bin2hex(random_bytes(32)),
        'traefik' => bin2hex(random_bytes(8))
    ];
}

/**
 * Gera configuração do Traefik
 */
function generateTraefikConfig($email) {
    return <<<YAML
api:
  dashboard: true
  insecure: false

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
      email: $email
      storage: /certs/acme.json
      httpChallenge:
        entryPoint: web

providers:
  docker:
    endpoint: "unix:///var/run/docker.sock"
    exposedByDefault: false
    network: proxy
  file:
    directory: /config
    watch: true

log:
  level: INFO
  format: common

accessLog:
  format: common
YAML;
}

/**
 * Gera configuração de middlewares
 */
function generateMiddlewaresConfig() {
    return <<<YAML
http:
  middlewares:
    default-headers:
      headers:
        browserXssFilter: true
        contentTypeNosniff: true
        forceSTSHeader: true
        stsIncludeSubdomains: true
        stsPreload: true
        stsSeconds: 15552000
        customFrameOptionsValue: SAMEORIGIN
        customRequestHeaders:
          X-Forwarded-Proto: https

    rate-limit:
      rateLimit:
        average: 100
        burst: 50
YAML;
}
