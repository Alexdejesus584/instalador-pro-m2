# Changelog - InstaladorPro

## [2.1.0] - 2025-01-23

### ✨ Features
- **Integração Híbrida GitHub**: Stacks embutidas + carregamento dinâmico do GitHub
- **Sistema de Cache**: Cache de 5 minutos para requisições do GitHub
- **API Clear-Cache**: Endpoint `?api=clear-cache` para limpar cache manualmente
- **autoGenerate Dinâmico**: Suporte a geração de senhas conforme `config.json`
- **Fallback Automático**: Sistema funciona offline com stacks embutidas
- **Replace Variables**: Função para substituir variáveis em templates

### 🔧 Funções Adicionadas
```php
fetchFromGitHub($path)                      // Busca arquivo do GitHub
listStacksFromGitHub()                      // Lista stacks com cache
getStackConfigFromGitHub($stackId)          // Carrega config.json
getStackDockerComposeFromGitHub($stackId)   // Carrega docker-compose
getStackTraefikFromGitHub($stackId)         // Carrega traefik.yml
loadAllStacks()                             // Combina embutidas + GitHub
replaceVariables($template, $variables)     // Substitui variáveis
```

### 📦 Novo Sistema de Cache
```
cache/
├── stacks_list.json              // Lista de stacks do GitHub
├── stack_{stackId}.json          // Config.json individual
└── (válidos por 5 minutos)
```

### 🎯 Como Usar

#### 1. Stacks Embutidas (Sempre Funcionam)
- basico
- typebot
- evolution
- n8n
- n8n_queue
- php
- baserow
- pgadmin
- nocobase
- wordpress
- completo

#### 2. Stacks do GitHub (Quando Online)
Qualquer nova stack em `https://github.com/Alexdejesus584/instalador-pro-m2/stacks/` aparecerá automaticamente!

#### 3. Limpar Cache
```bash
# Acesse na browser
https://seu-dominio.com/?api=clear-cache

# Ou via curl
curl "https://seu-dominio.com/?api=clear-cache"
```

### 🔄 Fluxo de Carregamento
```
loadAllStacks()
├── Carrega stacks embutidas ($stacks global)
├── Tenta listar do GitHub (com cache)
│   ├── Se falhar → Retorna apenas embutidas
│   └── Se sucesso → Carrega config.json de cada
└── Mescla todas (GitHub não sobrescreve embutidas)
```

### 📋 Estrutura Esperada no GitHub

Para cada stack no GitHub, é necessário:

```
stacks/
└── nome-da-stack/
    ├── config.json          (obrigatório)
    ├── docker-compose.yml   (obrigatório)
    └── traefik.yml          (opcional)
```

#### config.json
```json
{
    "id": "minha-stack",
    "name": "Minha Stack",
    "description": "Descrição breve",
    "icon": "fa-cube",
    "iconType": "fas",
    "color": "#6366f1",
    "services": ["Serviço1", "Serviço2"],
    "fields": [
        {
            "name": "DOMINIO",
            "label": "Domínio",
            "placeholder": "app.seudominio.com",
            "required": true
        }
    ],
    "autoGenerate": {
        "SENHA": 20,
        "API_KEY": 64
    },
    "directories": ["pasta1", "pasta2"],
    "preInstall": ["comando1", "comando2"]
}
```

#### docker-compose.yml
Use `${VARIAVEL}` para substituição dinâmica:
```yaml
services:
  app:
    image: minha-app:latest
    environment:
      - DOMAIN=${DOMINIO}
      - API_KEY=${API_KEY}
```

### 🚀 Deployment

1. **Host: Hostinger** (ou qualquer host com PHP)
   - Upload `index.php`
   - Cria pasta `cache/` automaticamente
   - Funciona 100% sem dependências

2. **GitHub**
   - Fork/Clone `https://github.com/Alexdejesus584/instalador-pro-m2`
   - Adicione suas stacks em `stacks/nome-da-stack/`
   - Commit & Push

### ⚙️ Configuração

No início de `index.php`, edite se necessário:

```php
define('GITHUB_USER', 'Alexdejesus584');
define('GITHUB_REPO', 'instalador-pro-m2');
define('GITHUB_BRANCH', 'main');
define('CACHE_TIME', 300); // 5 minutos
```

### 🔍 Debug

#### Verificar Cache
```bash
ls -la cache/
```

#### Limpar Cache Manualmente
```bash
rm -rf cache/*
```

#### Ver Logs de Erro
Cheque o arquivo `index.php` em `ini_set('display_errors', 0)` - mude para 1 se precisar.

### 📊 Estrutura de Dados

#### Stacks Array
```javascript
{
  "basico": {
    "id": "basico",
    "name": "Básico",
    "description": "Portainer + Traefik",
    "icon": "fa-layer-group",
    "color": "#3b82f6",
    "services": ["Portainer", "Traefik"],
    "fields": [...],
    "source": "embedded|github"
  }
}
```

### ✅ Testes Realizados

- [x] Carregamento de stacks embutidas
- [x] Cache de 5 minutos funciona
- [x] Fallback quando GitHub indisponível
- [x] Geração de script com variáveis dinâmicas
- [x] API de limpeza de cache
- [x] Compatibilidade com stacks antigas

### 🐛 Known Issues

- GitHub API tem limite de 60 requisições/hora sem token
- Cache não persiste entre restarts do PHP-FPM
- Caracteres especiais em variáveis podem quebrar YAML

### 📝 Próximas Melhorias

- [ ] Token GitHub para aumentar limite de requisições
- [ ] Validação de config.json mais rigorosa
- [ ] Suporte a variáveis condicionais
- [ ] Sistema de permissões para stacks
- [ ] Integração com webhook do GitHub
- [ ] Dashboard de status dos containers

### 🔗 Links Úteis

- **GitHub Original**: https://github.com/Alexdejesus584/instalador-pro-m2
- **Documentação v2**: https://github.com/Alexdejesus584/instalador-pro-m2/blob/main/README.md
- **Issues**: https://github.com/Alexdejesus584/instalador-pro-m2/issues

### 👤 Autor

- **Criador Original**: Alexdejesus584
- **Versão 2.1**: Claude Code (Anthropic)
- **Data**: 2025-01-23
- **Licença**: MIT
