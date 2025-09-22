SISTEMA DE LEMBRETE DE MEDICAMENTOS
====================================

📋 DESCRIÇÃO
Sistema web completo para gerenciamento e lembrete de medicamentos, desenvolvido em PHP com integração opcional ao WhatsApp Web via Node.js.

🎯 FUNCIONALIDADES PRINCIPAIS
- Sistema de login e cadastro de usuários
- Cadastro completo de medicamentos
- Controle de estoque com alertas automáticos
- Horários personalizados para cada medicamento
- Painel administrativo (admin/admin)
- Integração com WhatsApp Web para lembretes automáticos
- Interface responsiva e intuitiva

🛠️ TECNOLOGIAS UTILIZADAS
- Backend: PHP 8.2 + PostgreSQL/MySQL
- Frontend: HTML5, CSS3, JavaScript
- WhatsApp: Node.js + whatsapp-web.js
- Banco de Dados: PostgreSQL (principal) / MySQL (compatível)

📁 ESTRUTURA DE ARQUIVOS
/
├── index.php                  # Página inicial/dashboard
├── login.php                  # Página de login
├── register.php               # Cadastro de usuários
├── logout.php                 # Logout
├── config.php                 # Configurações do banco
├── painel_admin.php           # Painel administrativo
├── cadastro_medicamentos.php  # Formulário de medicamentos
├── meus_medicamentos.php      # Lista de medicamentos
├── registrar_uso.php          # Registro de uso
├── reabastecer.php           # Reabastecimento
├── style.css                 # Estilos CSS
├── script.js                 # JavaScript
├── database.sql              # Estrutura do banco
├── whatsapp.js               # Bot do WhatsApp
├── package.json              # Dependências Node.js
└── README_INSTALACAO.txt     # Este arquivo

🔧 CONFIGURAÇÃO DO AMBIENTE

1. REQUISITOS MÍNIMOS
   - PHP 8.1 ou superior
   - PostgreSQL 12+ ou MySQL 8.0+
   - Node.js 16+ (para WhatsApp)
   - Servidor web (Apache/Nginx)

2. CONFIGURAÇÃO DO BANCO DE DADOS

   PostgreSQL (Recomendado):
   - Criar banco: CREATE DATABASE sistema_medicamentos;
   - Executar: psql -d sistema_medicamentos -f database.sql

   MySQL:
   - Criar banco: CREATE DATABASE sistema_medicamentos;
   - Executar: mysql -u root -p sistema_medicamentos < database.sql

3. CONFIGURAÇÃO PHP
   - Editar config.php com suas credenciais
   - Configurar: DB_HOST, DB_NAME, DB_USER, DB_PASS, DB_PORT
   - Para PostgreSQL: DB_TYPE = 'pgsql'
   - Para MySQL: DB_TYPE = 'mysql'

4. CONFIGURAÇÃO WHATSAPP (OPCIONAL)
   - Instalar Node.js no servidor
   - Executar: npm install
   - Iniciar bot: node whatsapp.js
   - Escanear QR Code com WhatsApp

🚀 INSTALAÇÃO PASSO A PASSO

1. UPLOAD DOS ARQUIVOS
   - Fazer upload de todos os arquivos para o servidor web
   - Definir permissões 755 para pastas, 644 para arquivos

2. CONFIGURAR BANCO
   - Criar banco de dados
   - Executar database.sql
   - Configurar config.php

3. TESTAR SISTEMA
   - Acessar: http://seudominio.com/
   - Login admin: usuário="admin", senha="admin"
   - Criar usuário teste via register.php

4. CONFIGURAR WHATSAPP (OPCIONAL)
   - npm install (na pasta do projeto)
   - node whatsapp.js
   - Escanear QR Code
   - Configurar cron job para execução automática

👥 CONTAS PADRÃO

ADMINISTRADOR:
- Usuário: admin
- Senha: admin
- Acesso: Painel completo + gerenciamento de usuários

USUÁRIOS:
- Criar via register.php
- Acesso: Dashboard pessoal + medicamentos

🔐 SEGURANÇA

- Senhas criptografadas com password_hash()
- Validação de entrada em todos os formulários
- Proteção contra SQL injection via PDO
- Sessões seguras
- Validação de permissões por página

📱 INTEGRAÇÃO WHATSAPP

1. INSTALAÇÃO
   npm install whatsapp-web.js qrcode-terminal

2. EXECUÇÃO
   node whatsapp.js

3. AUTENTICAÇÃO
   - QR Code gerado no terminal
   - Escanear com WhatsApp
   - Sessão salva automaticamente

4. FUNCIONALIDADES
   - Lembretes automáticos de medicamentos
   - Alertas de estoque baixo
   - Status de medicamentos via WhatsApp

⚙️ CONFIGURAÇÃO AVANÇADA

1. CRON JOBS (Para automação)
   # Verificar horários a cada minuto
   * * * * * /usr/bin/node /caminho/para/whatsapp.js

2. NGINX (Servidor web)
   server {
       listen 80;
       server_name seudominio.com;
       root /var/www/medicamentos;
       index index.php;
       
       location ~ \.php$ {
           fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
           fastcgi_index index.php;
           include fastcgi_params;
       }
   }

3. APACHE (.htaccess)
   RewriteEngine On
   RewriteCond %{REQUEST_FILENAME} !-f
   RewriteCond %{REQUEST_FILENAME} !-d
   RewriteRule ^(.*)$ index.php [L]

🛠️ MANUTENÇÃO

1. BACKUP REGULAR
   - Banco de dados: pg_dump ou mysqldump
   - Arquivos: backup completo da pasta

2. LOGS
   - PHP: Verificar error_log
   - WhatsApp: Logs no console/arquivo
   - Servidor: access.log e error.log

3. ATUALIZAÇÕES
   - Manter PHP atualizado
   - Atualizar dependências Node.js: npm update
   - Verificar logs de segurança

🐛 SOLUÇÃO DE PROBLEMAS

1. ERRO DE CONEXÃO BANCO
   - Verificar credenciais em config.php
   - Testar conexão manual
   - Verificar status do serviço PostgreSQL/MySQL

2. WHATSAPP NÃO CONECTA
   - Verificar Node.js instalado
   - npm install novamente
   - Deletar pasta whatsapp-session e reconectar

3. ERRO DE PERMISSÕES
   - Verificar permissões 755/644
   - Verificar usuário do servidor web

4. PÁGINAS EM BRANCO
   - Verificar error_log do PHP
   - Ativar display_errors para debug
   - Verificar sintaxe PHP

📞 SUPORTE

Para dúvidas técnicas:
1. Verificar logs de erro
2. Consultar documentação PHP/PostgreSQL
3. Testar em ambiente local primeiro
4. Verificar versões das dependências

🎉 PRONTO PARA USO!

O sistema está completo e pronto para produção. Inclui todas as funcionalidades solicitadas:
✅ Sistema completo de usuários
✅ Gerenciamento de medicamentos
✅ Controle de estoque
✅ Painel administrativo
✅ Integração WhatsApp Web
✅ Interface responsiva
✅ Código modular e documentado

Desenvolvido em 2024 - Sistema de Lembrete de Medicamentos