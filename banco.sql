-- =====================================================================
-- Sistema de Votação Eletrônica — Projeto Final
-- Programação para a Internet
--
-- Este script cria o banco do zero e já deixa dados de teste prontos:
--   1 administrador + 9 eleitores
--   3 eleições, uma em cada situação do ciclo de vida:
--     - Eleição 1: ENCERRADA, com votos (testem o boletim / resultado.php)
--     - Eleição 2: ABERTA, com 2 votos já registrados (testem "já votei"
--       com esses dois e votem normalmente com os outros)
--     - Eleição 3: PREPARAÇÃO, sem zerésima emitida ainda (testem o
--       fluxo de emitir a zerésima e só depois liberar "Iniciar votação")
--
-- Senhas de teste (texto puro — hash de senha é o desafio opcional):
--   admin@votacao.edu   / admin123   (ADMIN)
--   aluno1@teste.com .. aluno9@teste.com / aluno123  (ELEITOR)
-- =====================================================================

DROP DATABASE IF EXISTS votacao;
CREATE DATABASE votacao CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE votacao;

-- ---------------------------------------------------------------------
-- Limpeza (ordem inversa às dependências — não falha em banco vazio)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS votos;
DROP TABLE IF EXISTS comparecimentos;
DROP TABLE IF EXISTS candidatos;
DROP TABLE IF EXISTS eleicoes;
DROP TABLE IF EXISTS usuarios;

-- =====================================================================
-- TABELAS
-- =====================================================================

-- Administradores e eleitores. Um único login serve para os dois perfis;
-- quem decide o que a pessoa pode ver é a coluna `perfil`.
CREATE TABLE usuarios (
    id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome    VARCHAR(120)                NOT NULL,
    email   VARCHAR(150)                NOT NULL,
    senha   VARCHAR(255)                NOT NULL,
    perfil  ENUM('ADMIN', 'ELEITOR')    NOT NULL,
    CONSTRAINT uk_usuarios_email UNIQUE (email)
) ENGINE=InnoDB;

-- Cada eleição percorre PREPARACAO -> ABERTA -> ENCERRADA, sempre nessa
-- ordem. As três datas registram quando cada transição aconteceu — todas
-- começam NULL e vão sendo preenchidas conforme o administrador avança
-- a eleição (emitir zerésima, iniciar votação, encerrar votação).
CREATE TABLE eleicoes (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    titulo       VARCHAR(150)                                    NOT NULL,
    cargo        VARCHAR(100)                                    NOT NULL,
    situacao     ENUM('PREPARACAO', 'ABERTA', 'ENCERRADA')       NOT NULL DEFAULT 'PREPARACAO',
    zeresima_em  DATETIME NULL,
    iniciada_em  DATETIME NULL,
    encerrada_em DATETIME NULL
) ENGINE=InnoDB;

-- Candidatos de uma eleição específica. O número (10-99) só precisa ser
-- único DENTRO da mesma eleição — o mesmo número pode aparecer em
-- eleições diferentes (ex.: o 12 existir tanto na eleição 1 quanto na 2).
CREATE TABLE candidatos (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    eleicao_id INT UNSIGNED        NOT NULL,
    numero     TINYINT UNSIGNED    NOT NULL,
    nome       VARCHAR(120)        NOT NULL,
    chapa      VARCHAR(120)        NOT NULL,
    foto       VARCHAR(255)        NULL,
    CONSTRAINT fk_candidatos_eleicao
        FOREIGN KEY (eleicao_id) REFERENCES eleicoes(id)
        ON DELETE CASCADE,
    CONSTRAINT uk_candidatos_eleicao_numero UNIQUE (eleicao_id, numero),
    CONSTRAINT ck_candidatos_numero CHECK (numero BETWEEN 10 AND 99)
) ENGINE=InnoDB;

-- Registra QUEM votou em QUAL eleição, sem dizer em quem. É a prova de
-- comparecimento. UNIQUE garante, no próprio banco, que ninguém vota
-- duas vezes na mesma eleição — mesmo que o PHP falhe em checar antes.
CREATE TABLE comparecimentos (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    eleicao_id INT UNSIGNED  NOT NULL,
    usuario_id INT UNSIGNED  NOT NULL,
    data_hora  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_comparecimentos_eleicao
        FOREIGN KEY (eleicao_id) REFERENCES eleicoes(id)
        ON DELETE CASCADE,
    -- RESTRICT de propósito: não deixa apagar um eleitor que já votou
    -- (regra 4.2), mesmo que a tela de exclusão do painel não confira isso.
    CONSTRAINT fk_comparecimentos_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
        ON DELETE RESTRICT,
    CONSTRAINT uk_comparecimentos_eleicao_usuario UNIQUE (eleicao_id, usuario_id)
) ENGINE=InnoDB;

-- O voto em si — secreto por construção: não existe usuario_id aqui.
-- Não dá para ligar uma linha desta tabela a uma linha de
-- `comparecimentos`, porque nenhuma delas guarda uma chave em comum.
-- candidato_id fica NULL em voto BRANCO ou NULO.
CREATE TABLE votos (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    eleicao_id   INT UNSIGNED                        NOT NULL,
    candidato_id INT UNSIGNED                        NULL,
    tipo         ENUM('NOMINAL', 'BRANCO', 'NULO')   NOT NULL,
    CONSTRAINT fk_votos_eleicao
        FOREIGN KEY (eleicao_id) REFERENCES eleicoes(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_votos_candidato
        FOREIGN KEY (candidato_id) REFERENCES candidatos(id)
        ON DELETE RESTRICT,
    -- trava de consistência: voto NOMINAL tem que ter candidato;
    -- BRANCO/NULO tem que estar com candidato_id vazio.
    CONSTRAINT ck_votos_tipo_candidato CHECK (
        (tipo = 'NOMINAL' AND candidato_id IS NOT NULL) OR
        (tipo IN ('BRANCO', 'NULO') AND candidato_id IS NULL)
    )
) ENGINE=InnoDB;

-- =====================================================================
-- DADOS DE TESTE
-- =====================================================================

-- ---------- usuarios (id 1 = admin, id 2..10 = eleitores) ----------
INSERT INTO usuarios (nome, email, senha, perfil) VALUES
('Administrador do Sistema', 'admin@votacao.edu',  'admin123', 'ADMIN'),
('Ana Beatriz Souza',        'aluno1@teste.com',   'aluno123', 'ELEITOR'),
('Bruno Carvalho',           'aluno2@teste.com',   'aluno123', 'ELEITOR'),
('Camila Duarte',            'aluno3@teste.com',   'aluno123', 'ELEITOR'),
('Diego Fontes',             'aluno4@teste.com',   'aluno123', 'ELEITOR'),
('Elisa Gomes',              'aluno5@teste.com',   'aluno123', 'ELEITOR'),
('Felipe Araujo',            'aluno6@teste.com',   'aluno123', 'ELEITOR'),
('Gabriela Nunes',           'aluno7@teste.com',   'aluno123', 'ELEITOR'),
('Henrique Silva',           'aluno8@teste.com',   'aluno123', 'ELEITOR'),
('Isabela Martins',          'aluno9@teste.com',   'aluno123', 'ELEITOR');

-- ---------- eleicoes ----------
-- 1: ENCERRADA (com resultado para testar o boletim)
-- 2: ABERTA (com 2 votos já dados, pra testar "você já votou")
-- 3: PREPARACAO (zerésima ainda NAO emitida, pra testar o bloqueio do botão "Iniciar votação")
INSERT INTO eleicoes (titulo, cargo, situacao, zeresima_em, iniciada_em, encerrada_em) VALUES
('Eleição de Representante de Turma 2026',  'Representante de Turma',               'ENCERRADA', '2026-11-03 07:45:00', '2026-11-03 08:00:00', '2026-11-03 17:00:00'),
('Eleição do Grêmio Estudantil 2026',       'Presidente do Grêmio Estudantil',       'ABERTA',    '2026-11-10 07:30:00', '2026-11-10 08:00:00', NULL),
('Eleição para Monitor de Laboratório 2026','Monitor de Laboratório de Informática', 'PREPARACAO', NULL,                 NULL,                  NULL);

-- ---------- candidatos ----------
-- eleição 1 (id 1..4)
INSERT INTO candidatos (eleicao_id, numero, nome, chapa, foto) VALUES
(1, 12, 'Ana Souza',    'Chapa Integração',   NULL),
(1, 27, 'Bruno Lima',   'Chapa Inovação',     NULL),
(1, 45, 'Carla Mendes', 'Chapa Participação', NULL),
(1, 90, 'Diego Rocha',  'Chapa Renovação',    NULL);

-- eleição 2 (id 5..7)
INSERT INTO candidatos (eleicao_id, numero, nome, chapa, foto) VALUES
(2, 15, 'Fernanda Ribeiro', 'Vida Estudantil',    NULL),
(2, 33, 'Gustavo Pires',    'Grêmio em Ação',     NULL),
(2, 71, 'Helena Costa',     'Juntos Somos Mais',  NULL);

-- eleição 3 (id 8..9) — já tem os 2 candidatos mínimos para poder ser iniciada depois
INSERT INTO candidatos (eleicao_id, numero, nome, chapa, foto) VALUES
(3, 14, 'Igor Tanaka',    'Turno Manhã', NULL),
(3, 56, 'Juliana Prado',  'Turno Noite', NULL);

-- ---------- comparecimentos + votos da eleição 1 (ENCERRADA) ----------
-- 9 eleitores aptos, 8 compareceram (Isabela/id 10 se absteve).
-- Ana (12) = 3 nominais, Bruno (27) = 2, Carla (45) = 1, Diego (90) = 0,
-- 1 branco, 1 nulo -> total apurado = 8 = comparecimento (bate certinho).
INSERT INTO comparecimentos (eleicao_id, usuario_id, data_hora) VALUES
(1, 2, '2026-11-03 08:05:00'),
(1, 3, '2026-11-03 08:07:00'),
(1, 4, '2026-11-03 08:10:00'),
(1, 5, '2026-11-03 08:12:00'),
(1, 6, '2026-11-03 08:15:00'),
(1, 7, '2026-11-03 08:20:00'),
(1, 8, '2026-11-03 08:25:00'),
(1, 9, '2026-11-03 08:30:00');

INSERT INTO votos (eleicao_id, candidato_id, tipo) VALUES
(1, 1, 'NOMINAL'),  -- Ana Souza (12)
(1, 1, 'NOMINAL'),  -- Ana Souza (12)
(1, 1, 'NOMINAL'),  -- Ana Souza (12)
(1, 2, 'NOMINAL'),  -- Bruno Lima (27)
(1, 2, 'NOMINAL'),  -- Bruno Lima (27)
(1, 3, 'NOMINAL'),  -- Carla Mendes (45)
(1, NULL, 'BRANCO'),
(1, NULL, 'NULO');

-- ---------- comparecimentos + votos da eleição 2 (ABERTA) ----------
-- Só Ana (id 2) e Henrique (id 9) já votaram -- os outros 7 ficam livres
-- para votar ao vivo na demonstração.
INSERT INTO comparecimentos (eleicao_id, usuario_id, data_hora) VALUES
(2, 2, '2026-11-10 08:10:00'),
(2, 9, '2026-11-10 08:40:00');

INSERT INTO votos (eleicao_id, candidato_id, tipo) VALUES
(2, 5, 'NOMINAL'),  -- Fernanda Ribeiro (15), votada pela Ana (id 2)
(2, NULL, 'BRANCO'); -- voto do Henrique (id 9)

-- eleição 3 (PREPARACAO): nenhum comparecimento/voto -- ainda nem abriu.

-- =====================================================================
-- CONSULTAS DE CONFERÊNCIA (descomentar para rodar manualmente)
-- Usadas para validar este script antes de entregar -- deixe aqui como
-- referência de como o resultado.php deve calcular cada número.
-- =====================================================================

-- -- 1) "Prova real do boletim": nominais + brancos + nulos = comparecimento
-- SELECT
--   e.id, e.titulo,
--   (SELECT COUNT(*) FROM comparecimentos c WHERE c.eleicao_id = e.id) AS comparecimento,
--   (SELECT COUNT(*) FROM votos v WHERE v.eleicao_id = e.id) AS total_votos
-- FROM eleicoes e;

-- -- 2) Boletim da eleição 1, do mais votado para o menos votado, incluindo 0 votos
-- SELECT c.numero, c.nome, c.chapa, COUNT(v.id) AS votos
-- FROM candidatos c
-- LEFT JOIN votos v ON v.candidato_id = c.id AND v.tipo = 'NOMINAL'
-- WHERE c.eleicao_id = 1
-- GROUP BY c.id
-- ORDER BY votos DESC;

-- -- 3) Totalização da eleição 1 (nominais / brancos / nulos / total)
-- SELECT
--   SUM(tipo = 'NOMINAL') AS nominais,
--   SUM(tipo = 'BRANCO')  AS brancos,
--   SUM(tipo = 'NULO')    AS nulos,
--   COUNT(*)              AS total_apurado
-- FROM votos WHERE eleicao_id = 1;

-- -- 4) Eleitores aptos / abstenções da eleição 1
-- SELECT
--   (SELECT COUNT(*) FROM usuarios WHERE perfil = 'ELEITOR') AS aptos,
--   (SELECT COUNT(*) FROM comparecimentos WHERE eleicao_id = 1) AS compareceram,
--   (SELECT COUNT(*) FROM usuarios WHERE perfil = 'ELEITOR')
--     - (SELECT COUNT(*) FROM comparecimentos WHERE eleicao_id = 1) AS abstencoes;
