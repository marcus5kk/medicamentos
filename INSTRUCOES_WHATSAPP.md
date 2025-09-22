# 📱 Como Ativar os Lembretes Automáticos no WhatsApp

## Passo a Passo para Configurar o Sistema Completo

### 1. Primeiro, configure seu número no sistema web:
1. Faça login no sistema em http://localhost/
2. Clique em "📱 WhatsApp" no menu
3. Digite seu número de celular (apenas números com DDD)
4. Clique em "Salvar Configuração"

### 2. Para ativar o envio automático pelo WhatsApp:

#### No Terminal/Prompt de Comando:
1. Navegue até a pasta do projeto
2. Execute o comando:
   ```bash
   node whatsapp.js
   ```

3. **IMPORTANTE**: Um QR Code aparecerá no terminal
4. Abra o WhatsApp no seu celular
5. Vá em Menu (três pontinhos) > Dispositivos conectados
6. Clique em "Conectar um dispositivo"
7. Escaneie o QR Code que aparece no terminal

### 3. Após conectar:
- ✅ O sistema mostrará "WhatsApp Web conectado com sucesso!"
- ✅ Automaticamente começará a verificar os horários dos medicamentos
- ✅ Enviará lembretes automáticos para o seu WhatsApp

### 4. Como funciona:
- **Lembretes de Medicamentos**: Enviados automaticamente nos horários cadastrados
- **Alertas de Estoque Baixo**: Enviados quando restam 5 ou menos unidades
- **Verificação**: O sistema verifica a cada 1 minuto se há lembretes para enviar

### 5. Exemplo de mensagem que você receberá:
```
🏥 Lembrete de Medicamento

💊 Medicamento: Dipirona 500mg
⏰ Horário: 08:00
💉 Dosagem: 1 comprimido

📋 Olá João! Hora de tomar seu medicamento.
📦 Restam: 15 unidades

Enviado automaticamente pelo Sistema de Lembrete de Medicamentos
```

### 6. Para parar o sistema WhatsApp:
- No terminal onde está rodando, pressione `Ctrl + C`

### 7. Dicas importantes:
- ⚠️ Mantenha o terminal aberto enquanto quiser receber lembretes
- ⚠️ Se fechar o terminal, pare de receber as mensagens
- ⚠️ O QR Code expira em alguns minutos, se não conectar a tempo, reinicie o comando
- ✅ Depois de conectado uma vez, na próxima não precisará escanear novamente (salva a sessão)

---

**Pronto! Agora você receberá lembretes automáticos no seu WhatsApp! 🎉**