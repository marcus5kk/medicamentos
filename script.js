// Sistema de Lembrete de Medicamentos - JavaScript

document.addEventListener('DOMContentLoaded', function() {
    // Auto-refresh para dashboards a cada 5 minutos
    if (window.location.pathname === '/index.php' || window.location.pathname === '/') {
        setInterval(function() {
            // Verificar se há atualizações de estoque baixo
            checkLowStock();
        }, 300000); // 5 minutos
    }
    
    // Configurar notificações do navegador
    if ('Notification' in window) {
        if (Notification.permission === 'default') {
            Notification.requestPermission();
        }
    }
    
    // Destacar estoque baixo
    highlightLowStock();
    
    // Configurar tooltips
    setupTooltips();
});

// Função para verificar estoque baixo
function checkLowStock() {
    const estoquesBaixos = document.querySelectorAll('.estoque-baixo');
    
    if (estoquesBaixos.length > 0 && Notification.permission === 'granted') {
        new Notification('Sistema de Medicamentos', {
            body: `Você tem ${estoquesBaixos.length} medicamento(s) com estoque baixo!`,
            icon: '💊'
        });
    }
}

// Destacar elementos com estoque baixo
function highlightLowStock() {
    const alertas = document.querySelectorAll('.alerta-estoque');
    alertas.forEach(alerta => {
        alerta.style.animation = 'pulse 2s infinite';
    });
}

// Configurar tooltips
function setupTooltips() {
    const tooltipElements = document.querySelectorAll('[data-tooltip]');
    
    tooltipElements.forEach(element => {
        element.addEventListener('mouseenter', function() {
            showTooltip(this, this.getAttribute('data-tooltip'));
        });
        
        element.addEventListener('mouseleave', function() {
            hideTooltip();
        });
    });
}

// Mostrar tooltip
function showTooltip(element, text) {
    const tooltip = document.createElement('div');
    tooltip.className = 'tooltip';
    tooltip.textContent = text;
    
    document.body.appendChild(tooltip);
    
    const rect = element.getBoundingClientRect();
    tooltip.style.left = rect.left + (rect.width / 2) - (tooltip.offsetWidth / 2) + 'px';
    tooltip.style.top = rect.top - tooltip.offsetHeight - 10 + 'px';
}

// Esconder tooltip
function hideTooltip() {
    const tooltip = document.querySelector('.tooltip');
    if (tooltip) {
        tooltip.remove();
    }
}

// Função para confirmar ações importantes
function confirmarAcao(mensagem) {
    return confirm(mensagem);
}

// Validação de formulários em tempo real
function setupFormValidation() {
    const forms = document.querySelectorAll('form');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            if (!validateForm(this)) {
                e.preventDefault();
            }
        });
    });
}

// Validar formulário
function validateForm(form) {
    const requiredFields = form.querySelectorAll('[required]');
    let isValid = true;
    
    requiredFields.forEach(field => {
        if (!field.value.trim()) {
            field.classList.add('error');
            isValid = false;
        } else {
            field.classList.remove('error');
        }
    });
    
    return isValid;
}

// Função para formatar horários
function formatarHorario(horario) {
    const [horas, minutos] = horario.split(':');
    return `${horas.padStart(2, '0')}:${minutos.padStart(2, '0')}`;
}

// Função para calcular próximo horário
function proximoHorario(horarios) {
    const agora = new Date();
    const horaAtual = agora.getHours() * 60 + agora.getMinutes();
    
    const proximosHorarios = horarios
        .map(h => {
            const [horas, minutos] = h.split(':');
            return parseInt(horas) * 60 + parseInt(minutos);
        })
        .filter(h => h > horaAtual)
        .sort((a, b) => a - b);
    
    if (proximosHorarios.length > 0) {
        const proximo = proximosHorarios[0];
        const horas = Math.floor(proximo / 60);
        const minutos = proximo % 60;
        return `${horas.toString().padStart(2, '0')}:${minutos.toString().padStart(2, '0')}`;
    }
    
    return null;
}

// Animação para elementos importantes
function animateElement(element, animation = 'bounce') {
    element.style.animation = `${animation} 0.5s ease-in-out`;
    
    setTimeout(() => {
        element.style.animation = '';
    }, 500);
}

// CSS dinâmico para animações
const style = document.createElement('style');
style.textContent = `
    @keyframes pulse {
        0% { opacity: 1; }
        50% { opacity: 0.7; }
        100% { opacity: 1; }
    }
    
    @keyframes bounce {
        0%, 20%, 60%, 100% { transform: translateY(0); }
        40% { transform: translateY(-10px); }
        80% { transform: translateY(-5px); }
    }
    
    .tooltip {
        position: absolute;
        background: #333;
        color: white;
        padding: 8px 12px;
        border-radius: 4px;
        font-size: 14px;
        z-index: 1000;
        pointer-events: none;
    }
    
    .error {
        border-color: #dc3545 !important;
        box-shadow: 0 0 0 3px rgba(220, 53, 69, 0.2) !important;
    }
`;
document.head.appendChild(style);