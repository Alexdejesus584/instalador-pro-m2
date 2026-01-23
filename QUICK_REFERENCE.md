# 📝 Quick Reference - InstaladorPro v2.1

## ⚡ Comandos Rápidos

### Limpar Cache
```bash
# Via browser
https://seu-dominio.com/?api=clear-cache

# Via terminal
rm -rf cache/*
```

### Verificar Cache
```bash
ls -la cache/
```

### Ver Status
```bash
git status
git log --oneline | head -5
```

---

## 🔧 Configuração (início de index.php)

```php
define('GITHUB_USER', 'Alexdejesus584');        // Seu usuário GitHub
define('GITHUB_REPO', 'instalador-pro-m2');     // Seu repositório
define('GITHUB_BRANCH', 'main');                // Seu branch
define('CACHE_TIME', 300);                      // TTL em segundos
```

---

## 📦 Estrutura de Pasta

```
instalador-pro/
├── index.php                    ← Main (upload isto!)
├── cache/                       ← Criado automaticamente
│   ├── stacks_list.json
│   └── stack_*.json
├── CHANGELOG.md                 ← Histórico
├── IMPLEMENTATION_GUIDE.md      ← Guia completo
├── TECHNICAL_SPEC.md            ← Especificação
├── README_v2.1.md               ← Resumo executivo
└── QUICK_REFERENCE.md           ← Este arquivo
```

---

## 🚀 Deploy em 3 Passos

```bash
# 1. Upload
scp index.php user@host:/var/www/html/

# 2. Permissão
ssh user@host 'chmod 644 /var/www/html/index.php'

# 3. Teste
open https://seu-dominio.com
```

---

## 📋 Adicionar Stack em 5 Passos

```bash
# 1. Fork
git clone https://github.com/SEU_USUARIO/instalador-pro-m2

# 2. Criar pasta
mkdir -p stacks/minha-stack

# 3. Criar config.json
cat > stacks/minha-stack/config.json << 'EOF'
{
  "id": "minha-stack",
  "name": "Minha Stack",
  "fields": [{"name": "DOMAIN", "required": true}],
  "autoGenerate": {"SECRET": 64}
}
EOF

# 4. Criar docker-compose.yml
cat > stacks/minha-stack/docker-compose.yml << 'EOF'
services:
  app:
    image: meu-app:latest
    environment:
      - DOMAIN=${DOMAIN}
      - SECRET=${SECRET}
EOF

# 5. Push
git add . && git commit -m "Add minha-stack" && git push
```

---

## 🧪 Testar Localmente

```bash
# Sem GitHub (apenas stacks embutidas)
# Funciona 100%!

# Com GitHub (se disponível)
# Carrega do cache após 5 minutos
```

---

## 📊 Arquivos Principais

| Arquivo | Propósito | Tamanho |
|---------|-----------|--------|
| index.php | Main + HTML/CSS/JS | ~2500 linhas |
| CHANGELOG.md | Histórico v2.0 → v2.1 | 200+ linhas |
| IMPLEMENTATION_GUIDE.md | Guia prático | 500+ linhas |
| TECHNICAL_SPEC.md | Especificação técnica | 400+ linhas |
| README_v2.1.md | Resumo executivo | 300+ linhas |

---

## 🔐 Senhas Geradas

Todas as senhas são:
- ✅ Criptograficamente seguras
- ✅ Geradas localmente
- ✅ Customizáveis via config.json
- ✅ Mostradas após gerar script

Exemplo:
```
POSTGRES_PASSWORD: 20 caracteres hex
REDIS_PASSWORD: 20 caracteres hex
API_KEY: 64 caracteres hex
```

---

## 📡 GitHub API

**URL Base**:
```
https://api.github.com/repos/Alexdejesus584/instalador-pro-m2/contents/stacks
```

**Limites**:
- Sem token: 60 req/hora por IP
- Com token: 5000 req/hora
- Cache: 50x mais rápido

---

## 🐛 Troubleshooting Rápido

| Problema | Solução |
|----------|---------|
| Stacks não carregam | `?api=clear-cache` |
| JSON inválido | https://jsonlint.com/ |
| Variáveis não substituem | Use `${VAR}` não `$VAR` |
| Cache lento | Aguarde 5 minutos ou limpe |
| GitHub offline | Funciona com stacks embutidas |

---

## 🎯 Funções Principais

```php
loadAllStacks()                      // Combina embutidas + GitHub
listStacksFromGitHub()               // Lista com cache
getStackConfigFromGitHub($id)        // Carrega config.json
generateInstallScript($id, $cfg, $vars)  // Gera script bash
replaceVariables($template, $vars)   // Substitui ${VAR}
generatePassword($length)            // Gera senha aleatória
```

---

## 📈 Monitoramento

```bash
# Ver requisições
tail -f /var/log/apache2/access.log

# Ver erros PHP
tail -f /var/log/php-fpm.log

# Verificar disco
du -sh ./cache/

# Verificar permissões
ls -la index.php cache/
```

---

## 🔄 Ciclo de Vida

```
1. Usuário acessa index.php
   ├─ Carrega stacks embutidas
   ├─ Tenta listar do GitHub (com cache)
   └─ Exibe grid de stacks

2. Usuário seleciona uma stack
   ├─ Exibe formulário dinâmico
   └─ Aguarda input

3. Usuário preenche e clica "Gerar"
   ├─ Coleta inputs
   ├─ Gera senhas
   ├─ Substitui variáveis
   ├─ Monta script bash
   └─ Retorna JSON

4. Usuário copia script
   ├─ Seleciona no navegador
   ├─ Ctrl+C
   └─ Cola no SSH

5. Script executa no servidor
   ├─ Instala Docker
   ├─ Cria diretórios
   ├─ Monta containers
   ├─ Aguarda iniciar
   └─ Mostra credenciais
```

---

## 📞 Suporte Rápido

**Documentação**:
- IMPLEMENTATION_GUIDE.md → Como usar
- TECHNICAL_SPEC.md → O que mudou
- README_v2.1.md → Visão geral

**GitHub**:
- Issues: reportar bugs
- Discussions: ideias
- Wiki: documentação extra

---

## ✅ Checklist Final

- [ ] index.php uploadado
- [ ] Cache criado automaticamente
- [ ] Stacks aparecem
- [ ] GitHub integration testada
- [ ] Script gerado com sucesso
- [ ] Credenciais aparecem
- [ ] Documentação revisada
- [ ] Backup feito

---

## 🚀 Uma Coisa que Funciona Sempre

```bash
# Quando tudo falhar:
1. rm -rf cache/*
2. Recarregue a página
3. Funciona!
```

---

**Versão**: 2.1.0 | **Status**: ✅ Production Ready
