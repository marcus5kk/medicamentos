# 📱 Como Ativar WhatsApp Web no Replit

## ✅ **O que JÁ está pronto:**

1. ✅ **Arquivos criados**: `whatsapp.js` e `package.json`
2. ✅ **Node.js instalado** no ambiente Replit
3. ✅ **Script completo** para WhatsApp Web

## 🚀 **Passos para Ativar no Replit:**

### **1. Instalar Dependências**
No Terminal do Replit, execute:
```bash
npm install whatsapp-web.js qrcode-terminal
```

### **2. Executar o Bot WhatsApp**
```bash
node whatsapp.js
```

### **3. Escanear QR Code**
- O QR Code aparecerá no terminal
- Abra WhatsApp no seu celular
- Vá em "Dispositivos Conectados" > "Conectar Dispositivo"
- Escaneie o QR Code

### **4. Bot Conectado! 🎉**
Quando conectar, você verá:
```
✅ WhatsApp Web conectado com sucesso!
📅 Iniciando verificador de horários...
✅ Sistema totalmente operacional!
```

## 🔧 **Configuração Avançada (Opcional):**

### **Para Envios Automáticos:**
1. **Configurar um Workflow** separado para o WhatsApp:
   - Nome: "WhatsApp Bot"
   - Comando: `node whatsapp.js`
   - Deixar rodando 24h

2. **Integrar com o Sistema PHP:**
   - O arquivo `whatsapp.js` já está preparado
   - Você pode fazer requisições HTTP do PHP para o Node.js

### **Teste Manual:**
Para testar se está funcionando, envie uma mensagem para o número conectado:
```
status medicamentos
```

O bot deve responder com informações dos medicamentos.

## 📋 **Comandos Úteis:**

```bash
# Instalar dependências
npm install

# Iniciar bot
npm start

# Ou diretamente
node whatsapp.js
```

## ⚠️ **Importante:**

1. **Conexão temporária**: No Replit free, a conexão WhatsApp pode ser perdida quando o ambiente hiberna
2. **Para produção**: Use um servidor dedicado ou VPS
3. **Backup da sessão**: O WhatsApp salva a sessão automaticamente

## 🎯 **Status Atual:**

- ✅ Sistema PHP funcionando 100%
- ✅ Banco PostgreSQL configurado
- ✅ Login admin/admin funcionando
- ✅ Arquivos WhatsApp prontos
- ⏳ Apenas falta instalar dependências npm e executar

**Próximo passo:** Execute `npm install whatsapp-web.js qrcode-terminal` no terminal!