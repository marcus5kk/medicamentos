// Sistema de Envio Automático de Mensagens via WhatsApp Web
// Requer: npm install whatsapp-web.js qrcode-terminal

const { Client, LocalAuth } = require('whatsapp-web.js');
const qrcode = require('qrcode-terminal');
const fs = require('fs');

class WhatsAppService {
    constructor() {
        this.client = new Client({
            authStrategy: new LocalAuth({
                clientId: "medicamentos-bot",
                dataPath: './whatsapp-session'
            }),
            puppeteer: {
                headless: true,
                args: [
                    '--no-sandbox',
                    '--disable-setuid-sandbox',
                    '--disable-dev-shm-usage',
                    '--disable-accelerated-2d-canvas',
                    '--no-first-run',
                    '--no-zygote',
                    '--single-process',
                    '--disable-gpu',
                    '--disable-web-security',
                    '--disable-features=VizDisplayCompositor',
                    '--disable-background-timer-throttling',
                    '--disable-backgrounding-occluded-windows',
                    '--disable-renderer-backgrounding'
                ],
                executablePath: process.env.CHROME_BIN || undefined
            }
        });
        
        this.isReady = false;
        this.setupEventListeners();
    }

    setupEventListeners() {
        // QR Code para autenticação
        this.client.on('qr', (qr) => {
            console.log('📱 Escaneie o QR Code com seu WhatsApp:');
            qrcode.generate(qr, { small: true });
            
            // Salvar QR code em arquivo para o painel admin
            fs.writeFileSync('qr-code.txt', qr);
        });

        // Cliente pronto
        this.client.on('ready', () => {
            console.log('✅ WhatsApp Web conectado com sucesso!');
            this.isReady = true;
            
            // Salvar status de conexão
            this.updateConnectionStatus('connected');
        });

        // Cliente autenticado
        this.client.on('authenticated', () => {
            console.log('🔐 WhatsApp autenticado!');
        });

        // Falha na autenticação
        this.client.on('auth_failure', (msg) => {
            console.error('❌ Falha na autenticação:', msg);
            this.updateConnectionStatus('error');
        });

        // Cliente desconectado
        this.client.on('disconnected', (reason) => {
            console.log('📴 WhatsApp desconectado:', reason);
            this.isReady = false;
            this.updateConnectionStatus('disconnected');
        });

        // Mensagem recebida (opcional - para interação)
        this.client.on('message', async (message) => {
            if (message.body.toLowerCase() === 'status medicamentos') {
                await this.sendMedicationStatus(message.from);
            }
        });
    }

    // Inicializar cliente
    async initialize() {
        try {
            console.log('🚀 Iniciando WhatsApp Web...');
            console.log('🔍 Verificando ambiente do servidor...');
            
            // Verificar se está em ambiente de servidor sem GUI
            if (process.platform === 'linux' && !process.env.DISPLAY) {
                console.log('🖥️  Detectado: Servidor Linux sem interface gráfica');
                console.log('⚙️  Configurações otimizadas para VPS aplicadas');
            }
            
            await this.client.initialize();
            console.log('✅ WhatsApp Web iniciado com sucesso!');
            
        } catch (error) {
            console.error('❌ Erro ao inicializar WhatsApp:', error);
            console.error('\n🔧 SOLUÇÃO PARA VPS/SERVIDOR:');
            console.error('1. Execute: chmod -R 755 node_modules');  
            console.error('2. Execute: ./fix-chrome-permissions.sh');
            console.error('3. Se persistir, instale: apt-get install -y google-chrome-stable');
            console.error('4. Ou use: apt-get install -y chromium-browser');
            console.error('5. Reinicie com: pm2 restart medicamentos\n');
            
            throw error;
        }
    }

    // Enviar mensagem
    async sendMessage(phoneNumber, message) {
        if (!this.isReady) {
            throw new Error('WhatsApp não está conectado');
        }

        try {
            // Formatar número (adicionar código do país se necessário)
            const formattedNumber = this.formatPhoneNumber(phoneNumber);
            
            await this.client.sendMessage(formattedNumber, message);
            console.log(`✅ Mensagem enviada para ${phoneNumber}: ${message}`);
            
            return { success: true, message: 'Mensagem enviada com sucesso' };
        } catch (error) {
            console.error(`❌ Erro ao enviar mensagem para ${phoneNumber}:`, error);
            return { success: false, error: error.message };
        }
    }

    // Formatar número de telefone
    formatPhoneNumber(phoneNumber) {
        // Remove caracteres não numéricos
        let formatted = phoneNumber.replace(/\D/g, '');
        
        // Adiciona código do país (55 para Brasil) se não tiver
        if (!formatted.startsWith('55') && formatted.length === 11) {
            formatted = '55' + formatted;
        }
        
        // Remove o "9" adicional dos celulares brasileiros se presente
        // Formato: 5531912345678 (13 dígitos) -> 5531812345678 (12 dígitos)
        if (formatted.startsWith('55') && formatted.length === 13) {
            const ddd = formatted.substring(2, 4);
            const firstDigit = formatted.substring(4, 5);
            const restNumber = formatted.substring(5);
            
            // Se o primeiro dígito após o DDD for 9, remove ele
            if (firstDigit === '9') {
                formatted = '55' + ddd + restNumber;
                console.log(`📱 Número ajustado: removido '9' extra -> +${formatted}`);
            }
        }
        
        return formatted + '@c.us';
    }

    // Enviar lembrete de medicamento
    async sendMedicationReminder(phoneNumber, medicationData) {
        const message = `🏥 *Lembrete de Medicamento*\n\n` +
                       `💊 *Medicamento:* ${medicationData.nome}\n` +
                       `⏰ *Horário:* ${medicationData.horario}\n` +
                       `💉 *Dosagem:* ${medicationData.dosagem}\n\n` +
                       `📋 Não se esqueça de tomar seu medicamento!\n\n` +
                       `_Enviado automaticamente pelo Sistema de Lembrete de Medicamentos_`;

        return await this.sendMessage(phoneNumber, message);
    }

    // Enviar alerta de estoque baixo
    async sendLowStockAlert(phoneNumber, medicationData) {
        const message = `⚠️ *Alerta de Estoque Baixo*\n\n` +
                       `💊 *Medicamento:* ${medicationData.nome}\n` +
                       `📦 *Estoque atual:* ${medicationData.quantidade_atual}\n` +
                       `🛒 *Estoque total:* ${medicationData.quantidade_total}\n\n` +
                       `🚨 Seu medicamento está acabando! Considere comprar mais.\n\n` +
                       `_Sistema de Lembrete de Medicamentos_`;

        return await this.sendMessage(phoneNumber, message);
    }

    // Atualizar status de conexão no arquivo
    updateConnectionStatus(status) {
        const statusData = {
            status: status,
            timestamp: new Date().toISOString(),
            isReady: this.isReady
        };
        
        fs.writeFileSync('whatsapp-status.json', JSON.stringify(statusData, null, 2));
    }

    // Obter informações do cliente
    async getClientInfo() {
        if (!this.isReady) {
            return null;
        }

        try {
            const info = this.client.info;
            return {
                name: info.pushname,
                phone: info.wid._serialized,
                platform: info.platform
            };
        } catch (error) {
            console.error('Erro ao obter informações do cliente:', error);
            return null;
        }
    }

    // Parar cliente
    async destroy() {
        await this.client.destroy();
        this.isReady = false;
        this.updateConnectionStatus('stopped');
    }
}

// Classe para verificar horários e enviar mensagens
class MedicationScheduler {
    constructor(whatsappService) {
        this.whatsapp = whatsappService;
        this.checkInterval = 60000; // Verificar a cada 1 minuto
        // Detectar URL base automaticamente
        this.baseUrl = this.detectBaseUrl();
    }
    
    detectBaseUrl() {
        // Tentar detectar a URL base a partir de variáveis de ambiente ou configuração
        if (process.env.BASE_URL) {
            return process.env.BASE_URL.replace(/\/$/, ''); // Remove / final
        }
        
        // Verificar se existe um arquivo de configuração local
        const fs = require('fs');
        if (fs.existsSync('./config_url.json')) {
            try {
                const config = JSON.parse(fs.readFileSync('./config_url.json', 'utf8'));
                if (config.base_url) {
                    return config.base_url.replace(/\/$/, '');
                }
            } catch (e) {
                console.log('⚠️ Erro ao ler config_url.json');
            }
        }
        
        // Lista de URLs para testar automaticamente
        const possibleUrls = [
            'https://medicamentos.mvsites.com.br',
            'http://medicamentos.mvsites.com.br', 
            'http://localhost',
            'https://localhost'
        ];
        
        return possibleUrls[0]; // Usar a primeira como padrão
    }
    
    async makeApiRequest(endpoint, options = {}) {
        const url = `${this.baseUrl}/${endpoint}`;
        
        try {
            console.log(`🔗 Fazendo requisição para: ${url}`);
            const response = await fetch(url, {
                timeout: 10000, // 10 segundos timeout
                ...options
            });
            
            // Verificar se a resposta é OK
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }
            
            // Obter texto da resposta primeiro
            const textResponse = await response.text();
            console.log(`📥 Resposta recebida (primeiros 100 chars): ${textResponse.substring(0, 100)}`);
            
            // Tentar fazer parse do JSON
            if (!textResponse.trim()) {
                throw new Error('Resposta vazia do servidor');
            }
            
            // Verificar se realmente é JSON
            if (!textResponse.trim().startsWith('{') && !textResponse.trim().startsWith('[')) {
                console.error('❌ Resposta não é JSON válido:', textResponse);
                throw new Error('Resposta do servidor não é JSON válido');
            }
            
            return JSON.parse(textResponse);
            
        } catch (error) {
            console.error(`❌ Erro na requisição para ${url}:`, error.message);
            
            // Se o primeiro URL falhar, tentar com HTTP em vez de HTTPS
            if (this.baseUrl.startsWith('https://') && !options._retry) {
                console.log('🔄 Tentando com HTTP em vez de HTTPS...');
                const originalBaseUrl = this.baseUrl;
                this.baseUrl = this.baseUrl.replace('https://', 'http://');
                const result = await this.makeApiRequest(endpoint, {...options, _retry: true});
                this.baseUrl = originalBaseUrl; // Restaurar URL original
                return result;
            }
            
            throw error;
        }
    }

    start() {
        console.log('📅 Iniciando verificador de horários...');
        setInterval(() => {
            this.checkScheduledMedications();
        }, this.checkInterval);
    }

    async checkScheduledMedications() {
        try {
            const currentTime = new Date().toTimeString().slice(0, 5); // HH:MM
            console.log(`🕐 Verificando medicamentos para ${currentTime}...`);
            
            // Buscar medicamentos que precisam de lembrete neste horário
            const data = await this.makeApiRequest('api_whatsapp.php?action=medicamentos_horario');
            
            if (data.success && data.medicamentos.length > 0) {
                console.log(`📋 Encontrados ${data.medicamentos.length} lembretes para enviar`);
                
                for (const medicamento of data.medicamentos) {
                    await this.enviarLembreteAutomatico(medicamento);
                    
                    // Aguardar 2 segundos entre envios para não sobrecarregar
                    await new Promise(resolve => setTimeout(resolve, 2000));
                }
            }
            
            // Verificar estoque baixo apenas das 10:00 às 20:00 (horário brasileiro)
            const agora = new Date();
            const minutos = agora.getMinutes();
            
            // Converter para horário brasileiro (UTC-3)
            const horarioBr = new Date(agora.toLocaleString("en-US", {timeZone: "America/Sao_Paulo"}));
            const horaBr = horarioBr.getHours();
            
            // Verificar apenas de hora em hora (minuto 0) e apenas das 10:00 às 20:00
            if (minutos === 0 && horaBr >= 10 && horaBr <= 20) {
                console.log(`📦 Verificando estoque baixo às ${horaBr}:00 (horário brasileiro)`);
                await this.verificarEstoqueBaixo();
            }
            
        } catch (error) {
            console.error('Erro ao verificar medicamentos agendados:', error);
        }
    }
    
    async enviarLembreteAutomatico(medicamento) {
        try {
            const quantidade = medicamento.quantidade_por_dose || 1;
            // Formatar números para remover zeros desnecessários
            const quantidadeFormatada = parseFloat(quantidade).toString();
            const estoqueFormatado = parseFloat(medicamento.quantidade_atual).toString();
            
            const unidadeMedida = medicamento.medida || 'comprimido(s)';
            const mensagem = `🏥 *Lembrete de Medicamento*\n\n` +
                           `💊 *Medicamento:* ${medicamento.nome_medicamento}\n` +
                           `⏰ *Horário:* ${medicamento.horario}\n` +
                           `💉 *Dosagem:* ${medicamento.dosagem}\n` +
                           `📝 *Quantidade:* ${quantidadeFormatada} ${unidadeMedida}\n\n` +
                           `📋 Olá ${medicamento.nome_completo}! Hora de tomar seu medicamento.\n` +
                           `📦 Restam: ${estoqueFormatado} ${unidadeMedida === 'gota(s)' ? 'mL' : unidadeMedida}\n\n` +
                           `_Enviado automaticamente pelo Sistema de Lembrete de Medicamentos_`;

            // Primeiro registrar o lembrete na base de dados
            const registroData = await this.makeApiRequest('api_whatsapp.php?action=criar_lembrete', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    usuario_id: medicamento.usuario_id,
                    medicamento_id: medicamento.medicamento_id,
                    tipo_mensagem: 'lembrete',
                    mensagem: mensagem,
                    telefone: medicamento.whatsapp
                })
            });
            
            if (registroData.success) {
                // Enviar a mensagem via WhatsApp
                const resultado = await this.whatsapp.sendMessage(medicamento.whatsapp, mensagem);
                
                // Marcar como enviado ou com erro
                await this.makeApiRequest('api_whatsapp.php?action=marcar_enviado', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        mensagem_id: registroData.id,
                        status: resultado.success ? 'enviado' : 'erro'
                    })
                });
                
                if (resultado.success) {
                    console.log(`✅ Lembrete enviado para ${medicamento.nome_completo}: ${medicamento.nome_medicamento}`);
                } else {
                    console.log(`❌ Erro ao enviar para ${medicamento.nome_completo}: ${resultado.error}`);
                }
            }
            
        } catch (error) {
            console.error('Erro ao enviar lembrete automático:', error);
        }
    }
    
    async verificarEstoqueBaixo() {
        try {
            console.log('📦 Verificando estoques baixos...');
            
            const data = await this.makeApiRequest('api_whatsapp.php?action=estoque_baixo');
            
            if (data.success && data.estoques_baixos.length > 0) {
                console.log(`⚠️ Encontrados ${data.estoques_baixos.length} medicamentos com estoque baixo`);
                
                for (const medicamento of data.estoques_baixos) {
                    // Formatar número para remover zeros desnecessários  
                    const estoqueFormatado = parseFloat(medicamento.quantidade_atual).toString();
                    
                    const unidadeEstoque = (medicamento.medida === 'gota(s)') ? 'mL' : (medicamento.medida || 'comprimido(s)');
                    const mensagem = `⚠️ *Alerta de Estoque Baixo*\n\n` +
                                   `💊 *Medicamento:* ${medicamento.nome_medicamento}\n` +
                                   `📦 *Estoque atual:* ${estoqueFormatado} ${unidadeEstoque}\n\n` +
                                   `🚨 Olá ${medicamento.nome_completo}! Seu medicamento está acabando.\n` +
                                   `🏪 Considere comprar mais antes que termine.\n\n` +
                                   `_Sistema de Lembrete de Medicamentos_`;

                    // Registrar alerta na base de dados
                    const registroData = await this.makeApiRequest('api_whatsapp.php?action=criar_lembrete', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            usuario_id: medicamento.usuario_id,
                            medicamento_id: medicamento.medicamento_id,
                            tipo_mensagem: 'estoque_baixo',
                            mensagem: mensagem,
                            telefone: medicamento.whatsapp
                        })
                    });

                    if (registroData.success) {
                        // Enviar a mensagem
                        const resultado = await this.whatsapp.sendMessage(medicamento.whatsapp, mensagem);
                        
                        // Marcar como enviado ou com erro
                        await this.makeApiRequest('api_whatsapp.php?action=marcar_enviado', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({
                                mensagem_id: registroData.id,
                                status: resultado.success ? 'enviado' : 'erro'
                            })
                        });
                        
                        if (resultado.success) {
                            console.log(`⚠️ Alerta de estoque baixo enviado para ${medicamento.nome_completo}: ${medicamento.nome_medicamento}`);
                        } else {
                            console.error(`❌ Erro ao enviar alerta de estoque baixo para ${medicamento.whatsapp}`);
                        }
                    }
                    
                    // Aguardar entre envios
                    await new Promise(resolve => setTimeout(resolve, 3000));
                }
            }
        } catch (error) {
            console.error('Erro ao verificar estoque baixo:', error);
        }
    }
}

// Executar se este arquivo for chamado diretamente
if (require.main === module) {
    console.log('🏥 Sistema de Lembrete de Medicamentos - WhatsApp Bot');
    console.log('='.repeat(50));
    
    const whatsappService = new WhatsAppService();
    const scheduler = new MedicationScheduler(whatsappService);
    
    // Inicializar WhatsApp
    whatsappService.initialize().then(() => {
        // Aguardar conexão antes de iniciar o scheduler
        const waitForConnection = setInterval(() => {
            if (whatsappService.isReady) {
                clearInterval(waitForConnection);
                scheduler.start();
                console.log('✅ Sistema totalmente operacional!');
            }
        }, 1000);
    });

    // Tratar encerramento graceful
    process.on('SIGINT', async () => {
        console.log('\n🛑 Encerrando sistema...');
        await whatsappService.destroy();
        process.exit(0);
    });
}

module.exports = { WhatsAppService, MedicationScheduler };