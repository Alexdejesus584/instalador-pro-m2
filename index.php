<?php
/**
 * InstaladorPro - Sistema de Instalação de Stacks Docker via SSH
 * 
 * Desenvolvido para funcionar em hospedagem compartilhada (Hostinger)
 * Usa phpseclib para conexão SSH (não requer extensão ssh2)
 * 
 * @author InstaladorPro
 * @version 1.0.0
 */

session_start();

// Configurações
define('APP_NAME', 'InstaladorPro');
define('APP_VERSION', '1.0.0');
define('STACKS_DIR', __DIR__ . '/stacks');
define('LOGS_DIR', __DIR__ . '/logs');
define('CONFIG_FILE', __DIR__ . '/config/config.php');

// Autoload do Composer (phpseclib)
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
}

// Carregar configurações
if (file_exists(CONFIG_FILE)) {
    require_once CONFIG_FILE;
}

// Funções auxiliares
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
    $stacksDir = STACKS_DIR;
    
    if (is_dir($stacksDir)) {
        $dirs = scandir($stacksDir);
        foreach ($dirs as $dir) {
            if ($dir !== '.' && $dir !== '..' && is_dir("$stacksDir/$dir")) {
                $configFile = "$stacksDir/$dir/config.json";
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
        
        // Carregar docker-compose.yml
        $composeFile = "$stackDir/docker-compose.yml";
        if (file_exists($composeFile)) {
            $config['docker_compose'] = file_get_contents($composeFile);
        }
        
        // Carregar install.sh
        $installFile = "$stackDir/install.sh";
        if (file_exists($installFile)) {
            $config['install_script'] = file_get_contents($installFile);
        }
        
        return $config;
    }
    
    return null;
}

// Roteamento simples
$page = isset($_GET['page']) ? sanitize($_GET['page']) : 'home';
$action = isset($_GET['action']) ? sanitize($_GET['action']) : '';

// API Endpoints
if ($page === 'api') {
    header('Content-Type: application/json');
    
    switch ($action) {
        case 'stacks':
            jsonResponse(['success' => true, 'stacks' => getStacks()]);
            break;
            
        case 'stack':
            $slug = isset($_GET['slug']) ? sanitize($_GET['slug']) : '';
            $stack = getStackBySlug($slug);
            if ($stack) {
                jsonResponse(['success' => true, 'stack' => $stack]);
            } else {
                jsonResponse(['success' => false, 'error' => 'Stack não encontrada'], 404);
            }
            break;
            
        case 'test-connection':
            require_once __DIR__ . '/includes/ssh.php';
            $data = json_decode(file_get_contents('php://input'), true);
            $result = testSSHConnection($data);
            jsonResponse($result);
            break;
            
        case 'install':
            require_once __DIR__ . '/includes/ssh.php';
            $data = json_decode(file_get_contents('php://input'), true);
            $result = installStack($data);
            jsonResponse($result);
            break;
            
        case 'install-status':
            $jobId = isset($_GET['job_id']) ? sanitize($_GET['job_id']) : '';
            $statusFile = LOGS_DIR . "/$jobId.json";
            if (file_exists($statusFile)) {
                $status = json_decode(file_get_contents($statusFile), true);
                jsonResponse($status);
            } else {
                jsonResponse(['success' => false, 'error' => 'Job não encontrado'], 404);
            }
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
    <title><?php echo APP_NAME; ?> - Instalador de Stacks Docker</title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        body { font-family: 'Inter', sans-serif; }
        .gradient-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .card-hover:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        .terminal {
            background: #1a1a2e;
            color: #00ff00;
            font-family: 'Fira Code', 'Monaco', monospace;
        }
        .terminal-output {
            max-height: 400px;
            overflow-y: auto;
        }
        .pulse-dot {
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }
    </style>
</head>
<body class="bg-gray-100 min-h-screen" x-data="app()">
    
    <!-- Navbar -->
    <nav class="gradient-bg text-white shadow-lg">
        <div class="container mx-auto px-4 py-4">
            <div class="flex justify-between items-center">
                <a href="index.php" class="flex items-center space-x-3">
                    <i class="fas fa-docker text-3xl"></i>
                    <span class="text-2xl font-bold"><?php echo APP_NAME; ?></span>
                </a>
                <div class="flex items-center space-x-6">
                    <a href="index.php" class="hover:text-gray-200 transition">
                        <i class="fas fa-home mr-2"></i>Início
                    </a>
                    <a href="index.php?page=stacks" class="hover:text-gray-200 transition">
                        <i class="fas fa-layer-group mr-2"></i>Stacks
                    </a>
                    <a href="index.php?page=docs" class="hover:text-gray-200 transition">
                        <i class="fas fa-book mr-2"></i>Documentação
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="container mx-auto px-4 py-8">
        
        <?php if ($page === 'home'): ?>
        <!-- Home Page -->
        <div class="text-center mb-12">
            <h1 class="text-4xl font-bold text-gray-800 mb-4">
                Instale Stacks Docker com Um Clique
            </h1>
            <p class="text-xl text-gray-600 max-w-2xl mx-auto">
                Selecione uma stack, configure seus domínios e deixe o InstaladorPro fazer o resto.
                Instalação automática via SSH com certificados SSL inclusos.
            </p>
        </div>

        <!-- Features -->
        <div class="grid md:grid-cols-3 gap-8 mb-12">
            <div class="bg-white rounded-xl p-6 shadow-lg card-hover transition duration-300">
                <div class="w-14 h-14 bg-blue-100 rounded-lg flex items-center justify-center mb-4">
                    <i class="fas fa-bolt text-2xl text-blue-600"></i>
                </div>
                <h3 class="text-xl font-semibold mb-2">Instalação Rápida</h3>
                <p class="text-gray-600">Configure e instale em minutos. Sem comandos complicados.</p>
            </div>
            
            <div class="bg-white rounded-xl p-6 shadow-lg card-hover transition duration-300">
                <div class="w-14 h-14 bg-green-100 rounded-lg flex items-center justify-center mb-4">
                    <i class="fas fa-lock text-2xl text-green-600"></i>
                </div>
                <h3 class="text-xl font-semibold mb-2">SSL Automático</h3>
                <p class="text-gray-600">Certificados Let's Encrypt configurados automaticamente.</p>
            </div>
            
            <div class="bg-white rounded-xl p-6 shadow-lg card-hover transition duration-300">
                <div class="w-14 h-14 bg-purple-100 rounded-lg flex items-center justify-center mb-4">
                    <i class="fas fa-key text-2xl text-purple-600"></i>
                </div>
                <h3 class="text-xl font-semibold mb-2">Senhas Seguras</h3>
                <p class="text-gray-600">Todas as senhas são geradas automaticamente.</p>
            </div>
        </div>

        <!-- Stacks Grid -->
        <h2 class="text-2xl font-bold text-gray-800 mb-6">
            <i class="fas fa-layer-group mr-2 text-purple-600"></i>
            Stacks Disponíveis
        </h2>
        
        <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6" x-show="stacks.length > 0">
            <template x-for="stack in stacks" :key="stack.slug">
                <div class="bg-white rounded-xl shadow-lg overflow-hidden card-hover transition duration-300">
                    <div class="p-6">
                        <div class="flex items-center mb-4">
                            <div class="w-12 h-12 rounded-lg flex items-center justify-center" 
                                 :class="stack.color || 'bg-blue-100'">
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
                                <span class="px-2 py-1 bg-gray-100 text-gray-700 text-xs rounded-full" 
                                      x-text="service"></span>
                            </template>
                        </div>
                        <button @click="selectStack(stack)" 
                                class="w-full bg-purple-600 hover:bg-purple-700 text-white py-2 rounded-lg transition">
                            <i class="fas fa-rocket mr-2"></i>Instalar
                        </button>
                    </div>
                </div>
            </template>
        </div>

        <div x-show="stacks.length === 0" class="text-center py-12">
            <i class="fas fa-spinner fa-spin text-4xl text-purple-600 mb-4"></i>
            <p class="text-gray-600">Carregando stacks...</p>
        </div>

        <?php elseif ($page === 'install'): ?>
        <!-- Install Page -->
        <div x-show="currentStep === 1">
            <div class="max-w-2xl mx-auto">
                <div class="bg-white rounded-xl shadow-lg p-8">
                    <h2 class="text-2xl font-bold mb-6">
                        <i class="fas fa-server mr-2 text-purple-600"></i>
                        Conexão SSH
                    </h2>
                    
                    <form @submit.prevent="testConnection">
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    IP ou Hostname do Servidor
                                </label>
                                <input type="text" x-model="sshConfig.host" 
                                       class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500"
                                       placeholder="192.168.1.100 ou servidor.com" required>
                            </div>
                            
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Porta SSH</label>
                                    <input type="number" x-model="sshConfig.port" 
                                           class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500"
                                           placeholder="22" required>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Usuário</label>
                                    <input type="text" x-model="sshConfig.username" 
                                           class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500"
                                           placeholder="root" required>
                                </div>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Senha</label>
                                <input type="password" x-model="sshConfig.password" 
                                       class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500"
                                       placeholder="••••••••" required>
                            </div>
                        </div>
                        
                        <div class="mt-6 flex space-x-4">
                            <button type="submit" 
                                    class="flex-1 bg-purple-600 hover:bg-purple-700 text-white py-3 rounded-lg transition"
                                    :disabled="testing">
                                <span x-show="!testing">
                                    <i class="fas fa-plug mr-2"></i>Testar Conexão
                                </span>
                                <span x-show="testing">
                                    <i class="fas fa-spinner fa-spin mr-2"></i>Testando...
                                </span>
                            </button>
                        </div>
                        
                        <div x-show="connectionStatus" class="mt-4 p-4 rounded-lg" 
                             :class="connectionStatus === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'">
                            <i :class="connectionStatus === 'success' ? 'fas fa-check-circle' : 'fas fa-times-circle'" class="mr-2"></i>
                            <span x-text="connectionMessage"></span>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div x-show="currentStep === 2">
            <div class="max-w-2xl mx-auto">
                <div class="bg-white rounded-xl shadow-lg p-8">
                    <h2 class="text-2xl font-bold mb-6">
                        <i class="fas fa-globe mr-2 text-purple-600"></i>
                        Configurar Domínios
                    </h2>
                    
                    <div class="mb-6 p-4 bg-blue-50 rounded-lg">
                        <p class="text-blue-700">
                            <i class="fas fa-info-circle mr-2"></i>
                            Instalando: <strong x-text="selectedStack?.name"></strong>
                        </p>
                    </div>
                    
                    <form @submit.prevent="startInstallation">
                        <div class="space-y-4">
                            <template x-for="(domain, index) in domains" :key="index">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1" 
                                           x-text="domain.label"></label>
                                    <input type="text" x-model="domain.value" 
                                           class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500"
                                           :placeholder="domain.placeholder" required>
                                </div>
                            </template>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    Email para SSL (Let's Encrypt)
                                </label>
                                <input type="email" x-model="sslEmail" 
                                       class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500"
                                       placeholder="seu@email.com" required>
                            </div>
                        </div>
                        
                        <div class="mt-6 flex space-x-4">
                            <button type="button" @click="currentStep = 1" 
                                    class="px-6 py-3 border border-gray-300 rounded-lg hover:bg-gray-50 transition">
                                <i class="fas fa-arrow-left mr-2"></i>Voltar
                            </button>
                            <button type="submit" 
                                    class="flex-1 bg-green-600 hover:bg-green-700 text-white py-3 rounded-lg transition">
                                <i class="fas fa-rocket mr-2"></i>Iniciar Instalação
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div x-show="currentStep === 3">
            <div class="max-w-4xl mx-auto">
                <div class="bg-white rounded-xl shadow-lg p-8">
                    <h2 class="text-2xl font-bold mb-6">
                        <i class="fas fa-terminal mr-2 text-purple-600"></i>
                        Instalação em Progresso
                    </h2>
                    
                    <!-- Progress Bar -->
                    <div class="mb-6">
                        <div class="flex justify-between mb-2">
                            <span class="text-sm text-gray-600" x-text="installStatus"></span>
                            <span class="text-sm text-gray-600" x-text="installProgress + '%'"></span>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-3">
                            <div class="bg-purple-600 h-3 rounded-full transition-all duration-500" 
                                 :style="'width: ' + installProgress + '%'"></div>
                        </div>
                    </div>
                    
                    <!-- Terminal Output -->
                    <div class="terminal rounded-lg p-4 terminal-output" x-ref="terminal">
                        <template x-for="(line, index) in terminalOutput" :key="index">
                            <div class="py-1" :class="line.type === 'error' ? 'text-red-400' : line.type === 'success' ? 'text-green-400' : 'text-gray-300'">
                                <span class="text-purple-400">$</span> <span x-text="line.text"></span>
                            </div>
                        </template>
                        <div x-show="installing" class="py-1">
                            <span class="text-purple-400">$</span> 
                            <span class="pulse-dot">▊</span>
                        </div>
                    </div>
                </div>
                
                <!-- Credentials (shown after installation) -->
                <div x-show="installComplete" class="mt-6 bg-white rounded-xl shadow-lg p-8">
                    <h3 class="text-xl font-bold mb-4 text-green-600">
                        <i class="fas fa-check-circle mr-2"></i>
                        Instalação Concluída!
                    </h3>
                    
                    <div class="bg-gray-50 rounded-lg p-6">
                        <h4 class="font-semibold mb-4">Credenciais de Acesso:</h4>
                        <div class="space-y-3" x-html="credentialsHtml"></div>
                    </div>
                    
                    <div class="mt-6">
                        <button @click="downloadCredentials" 
                                class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg transition">
                            <i class="fas fa-download mr-2"></i>Baixar Credenciais
                        </button>
                        <button @click="resetInstaller" 
                                class="ml-4 border border-gray-300 px-6 py-3 rounded-lg hover:bg-gray-50 transition">
                            <i class="fas fa-redo mr-2"></i>Nova Instalação
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <?php endif; ?>
        
    </main>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white py-8 mt-12">
        <div class="container mx-auto px-4 text-center">
            <p>&copy; <?php echo date('Y'); ?> <?php echo APP_NAME; ?> v<?php echo APP_VERSION; ?></p>
            <p class="text-gray-400 text-sm mt-2">
                Instalador automático de stacks Docker via SSH
            </p>
        </div>
    </footer>

    <script>
    function app() {
        return {
            stacks: [],
            selectedStack: null,
            currentStep: 1,
            
            // SSH Config
            sshConfig: {
                host: '',
                port: 22,
                username: 'root',
                password: ''
            },
            
            // Connection
            testing: false,
            connectionStatus: null,
            connectionMessage: '',
            
            // Domains
            domains: [],
            sslEmail: '',
            
            // Installation
            installing: false,
            installProgress: 0,
            installStatus: 'Preparando...',
            terminalOutput: [],
            installComplete: false,
            credentialsHtml: '',
            credentials: {},
            
            init() {
                this.loadStacks();
                
                // Check if we're on install page with a stack
                const urlParams = new URLSearchParams(window.location.search);
                if (urlParams.get('page') === 'install' && urlParams.get('stack')) {
                    this.loadStackForInstall(urlParams.get('stack'));
                }
            },
            
            async loadStacks() {
                try {
                    const response = await fetch('index.php?page=api&action=stacks');
                    const data = await response.json();
                    if (data.success) {
                        this.stacks = data.stacks;
                    }
                } catch (error) {
                    console.error('Erro ao carregar stacks:', error);
                }
            },
            
            async loadStackForInstall(slug) {
                try {
                    const response = await fetch(`index.php?page=api&action=stack&slug=${slug}`);
                    const data = await response.json();
                    if (data.success) {
                        this.selectedStack = data.stack;
                        this.setupDomains();
                    }
                } catch (error) {
                    console.error('Erro ao carregar stack:', error);
                }
            },
            
            selectStack(stack) {
                this.selectedStack = stack;
                window.location.href = `index.php?page=install&stack=${stack.slug}`;
            },
            
            setupDomains() {
                if (this.selectedStack && this.selectedStack.domains) {
                    this.domains = this.selectedStack.domains.map(d => ({
                        ...d,
                        value: ''
                    }));
                }
            },
            
            async testConnection() {
                this.testing = true;
                this.connectionStatus = null;
                
                try {
                    const response = await fetch('index.php?page=api&action=test-connection', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(this.sshConfig)
                    });
                    
                    const data = await response.json();
                    
                    if (data.success) {
                        this.connectionStatus = 'success';
                        this.connectionMessage = 'Conexão estabelecida com sucesso! Servidor: ' + (data.server_info || '');
                        setTimeout(() => {
                            this.currentStep = 2;
                        }, 1500);
                    } else {
                        this.connectionStatus = 'error';
                        this.connectionMessage = data.error || 'Falha na conexão';
                    }
                } catch (error) {
                    this.connectionStatus = 'error';
                    this.connectionMessage = 'Erro de rede: ' + error.message;
                }
                
                this.testing = false;
            },
            
            async startInstallation() {
                this.currentStep = 3;
                this.installing = true;
                this.installProgress = 0;
                this.terminalOutput = [];
                
                const installData = {
                    ssh: this.sshConfig,
                    stack: this.selectedStack.slug,
                    domains: this.domains.reduce((acc, d) => {
                        acc[d.key] = d.value;
                        return acc;
                    }, {}),
                    email: this.sslEmail
                };
                
                this.addTerminalLine('Iniciando instalação...', 'info');
                this.addTerminalLine(`Stack: ${this.selectedStack.name}`, 'info');
                
                try {
                    const response = await fetch('index.php?page=api&action=install', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(installData)
                    });
                    
                    const data = await response.json();
                    
                    if (data.success) {
                        // Poll for status updates
                        this.pollInstallStatus(data.job_id);
                    } else {
                        this.addTerminalLine('ERRO: ' + data.error, 'error');
                        this.installing = false;
                    }
                } catch (error) {
                    this.addTerminalLine('ERRO: ' + error.message, 'error');
                    this.installing = false;
                }
            },
            
            async pollInstallStatus(jobId) {
                const poll = async () => {
                    try {
                        const response = await fetch(`index.php?page=api&action=install-status&job_id=${jobId}`);
                        const data = await response.json();
                        
                        if (data.logs) {
                            data.logs.forEach(log => {
                                if (!this.terminalOutput.find(l => l.text === log.text)) {
                                    this.addTerminalLine(log.text, log.type);
                                }
                            });
                        }
                        
                        this.installProgress = data.progress || 0;
                        this.installStatus = data.status || 'Instalando...';
                        
                        if (data.complete) {
                            this.installing = false;
                            this.installComplete = true;
                            this.credentials = data.credentials || {};
                            this.formatCredentials();
                        } else if (!data.error) {
                            setTimeout(poll, 2000);
                        }
                    } catch (error) {
                        console.error('Erro ao verificar status:', error);
                        setTimeout(poll, 5000);
                    }
                };
                
                poll();
            },
            
            addTerminalLine(text, type = 'info') {
                this.terminalOutput.push({ text, type });
                this.$nextTick(() => {
                    if (this.$refs.terminal) {
                        this.$refs.terminal.scrollTop = this.$refs.terminal.scrollHeight;
                    }
                });
            },
            
            formatCredentials() {
                let html = '';
                for (const [key, value] of Object.entries(this.credentials)) {
                    html += `<div class="flex justify-between py-2 border-b">
                        <span class="font-medium">${key}:</span>
                        <code class="bg-gray-200 px-2 py-1 rounded">${value}</code>
                    </div>`;
                }
                this.credentialsHtml = html;
            },
            
            downloadCredentials() {
                let text = `=== CREDENCIAIS - ${this.selectedStack.name} ===\n\n`;
                text += `Data: ${new Date().toLocaleString()}\n\n`;
                
                for (const [key, value] of Object.entries(this.credentials)) {
                    text += `${key}: ${value}\n`;
                }
                
                const blob = new Blob([text], { type: 'text/plain' });
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = `credenciais-${this.selectedStack.slug}.txt`;
                a.click();
                URL.revokeObjectURL(url);
            },
            
            resetInstaller() {
                this.currentStep = 1;
                this.selectedStack = null;
                this.domains = [];
                this.sslEmail = '';
                this.terminalOutput = [];
                this.installComplete = false;
                this.installProgress = 0;
                this.credentials = {};
                window.location.href = 'index.php';
            }
        };
    }
    </script>
</body>
</html>
