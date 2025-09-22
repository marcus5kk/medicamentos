-- Migration: Corrigir colunas de quantidade para DECIMAL
-- Execute este SQL no seu banco MySQL de produção
-- IMPORTANTE: Faça backup do banco antes de executar!

-- Alterar colunas na tabela medicamentos para DECIMAL(10,2)
-- Isso permite valores fracionários como 0.5, 0.25, 29.5, etc.

ALTER TABLE medicamentos 
MODIFY COLUMN quantidade_total DECIMAL(10,2) DEFAULT 0.00;

ALTER TABLE medicamentos 
MODIFY COLUMN quantidade_atual DECIMAL(10,2) DEFAULT 0.00;

-- Alterar colunas na tabela controle_estoque para DECIMAL(10,2)
-- Isso corrige o histórico para mostrar quantidades fracionárias corretamente

ALTER TABLE controle_estoque 
MODIFY COLUMN quantidade_anterior DECIMAL(10,2);

ALTER TABLE controle_estoque 
MODIFY COLUMN quantidade_atual DECIMAL(10,2);

-- Verificar se as alterações foram aplicadas corretamente
-- DESCRIBE medicamentos;
-- DESCRIBE controle_estoque;

-- Comentários:
-- - DECIMAL(10,2): permite até 8 dígitos antes da vírgula e 2 depois (ex: 99999999.99)
-- - Valores existentes serão mantidos (25 vira 25.00)
-- - Novos registros já funcionarão com decimais (0.5, 0.25, etc.)
-- - O histórico passará a mostrar: Quantidade: -0.5, Saldo: 26 → 25.5