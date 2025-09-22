-- Migration: Separar Dosagem de Quantidade por Dose
-- Execute este SQL no seu banco MySQL de produção
-- IMPORTANTE: Faça backup do banco antes de executar!

-- Adicionar nova coluna quantidade_por_dose com valor padrão 1.00
-- Isso mantém compatibilidade com dados existentes
ALTER TABLE medicamentos 
ADD COLUMN quantidade_por_dose DECIMAL(10,2) NOT NULL DEFAULT 1.00 
AFTER dosagem;

-- Verificar se a coluna foi adicionada corretamente
-- SELECT nome_medicamento, dosagem, quantidade_por_dose FROM medicamentos LIMIT 5;

-- Comentários:
-- - DEFAULT 1.00: garante que medicamentos existentes continuem funcionando
-- - DECIMAL(10,2): permite valores como 0.25, 0.5, 1, 2, etc.
-- - NOT NULL: obriga preenchimento em novos cadastros
-- - AFTER dosagem: coloca a nova coluna logo após o campo dosagem