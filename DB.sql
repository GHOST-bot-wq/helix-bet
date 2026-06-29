-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Tempo de geração: 24/03/2026 às 22:00
-- Versão do servidor: 11.8.3-MariaDB-log
-- Versão do PHP: 7.2.34

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;



-- --------------------------------------------------------

--
-- Estrutura para tabela `codtec_admin_users`
--

CREATE TABLE `codtec_admin_users` (
  `id` int(11) NOT NULL,
  `nome` varchar(120) NOT NULL,
  `usuario` varchar(80) NOT NULL,
  `senha` varchar(255) NOT NULL,
  `status` enum('ativo','inativo') NOT NULL DEFAULT 'ativo',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Despejando dados para a tabela `codtec_admin_users`
--

INSERT INTO `codtec_admin_users` (`id`, `nome`, `usuario`, `senha`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Administrador', 'admin', '$2y$12$FaqskHqvilxfMpSdppvvSO.fcFAB3ZzWyyLeFLlwJUgY5TbrR4g8W', 'ativo', '2026-03-23 20:10:33', '2026-03-23 20:10:33');

-- --------------------------------------------------------

--
-- Estrutura para tabela `config`
--

CREATE TABLE `config` (
  `id` int(11) NOT NULL,
  `chave` varchar(100) NOT NULL,
  `valor` varchar(255) NOT NULL,
  `descricao` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `config`
--

INSERT INTO `config` (`id`, `chave`, `valor`, `descricao`, `created_at`, `updated_at`) VALUES
(1, 'multiplicador_meta', '2', 'Multiplicador meta para partidas reais (ex: 5 = valor inicial x 5)', '2026-03-21 07:06:24', '2026-03-21 07:20:35'),
(2, 'multiplicador_teste', '3.33', 'Multiplicador meta para rodada teste (3.00 -> 10.00)', '2026-03-21 07:06:24', '2026-03-21 07:06:24'),
(3, 'valor_teste_inicial', '3.00', 'Valor inicial da rodada teste grátis', '2026-03-21 07:06:24', '2026-03-21 07:06:24'),
(4, 'valor_teste_meta', '10.00', 'Valor meta da rodada teste grátis', '2026-03-21 07:06:24', '2026-03-21 07:06:24'),
(5, 'saque_minimo', '20.00', NULL, '2026-03-23 20:10:33', '2026-03-23 20:10:33'),
(6, 'deposito_valor_1', '2', NULL, '2026-03-23 20:10:33', '2026-03-23 20:10:33'),
(7, 'deposito_valor_2', '5', NULL, '2026-03-23 20:10:33', '2026-03-23 20:10:33'),
(8, 'deposito_valor_3', '10', NULL, '2026-03-23 20:10:33', '2026-03-23 20:10:33'),
(9, 'deposito_valor_4', '20', NULL, '2026-03-23 20:10:33', '2026-03-23 20:10:33');

-- --------------------------------------------------------

--
-- Estrutura para tabela `gateway_settings`
--

CREATE TABLE `gateway_settings` (
  `id` int(11) NOT NULL,
  `client_id` varchar(255) NOT NULL,
  `client_secret` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Despejando dados para a tabela `gateway_settings`
--

INSERT INTO `gateway_settings` (`id`, `client_id`, `client_secret`, `created_at`, `updated_at`) VALUES
(1, 'cli_9013f8d64356aa2419022ee0150f8249', 'sec_cd6bc17bc3ca302f23456f1bb54cc3577d2004120458f83ed899610213349eca', '2026-03-23 18:02:43', '2026-03-23 18:02:59');

-- --------------------------------------------------------

--
-- Estrutura para tabela `indicacao_comissoes`
--

CREATE TABLE `indicacao_comissoes` (
  `id` int(11) NOT NULL,
  `payment_external_id` varchar(100) NOT NULL,
  `beneficiario_id` int(11) NOT NULL,
  `indicado_id` int(11) NOT NULL,
  `nivel` tinyint(4) NOT NULL,
  `valor_deposito` decimal(12,2) NOT NULL DEFAULT 0.00,
  `percentual` decimal(10,2) NOT NULL DEFAULT 0.00,
  `valor_comissao` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` varchar(30) NOT NULL DEFAULT 'aprovado',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `indicacao_comissoes`
--

INSERT INTO `indicacao_comissoes` (`id`, `payment_external_id`, `beneficiario_id`, `indicado_id`, `nivel`, `valor_deposito`, `percentual`, `valor_comissao`, `status`, `created_at`) VALUES
(1, 'pedido_1774295072_4_937', 1, 4, 1, 10.00, 30.00, 3.00, 'aprovado', '2026-03-23 19:44:54');

-- --------------------------------------------------------

--
-- Estrutura para tabela `partidas`
--

CREATE TABLE `partidas` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `valor_inicial` decimal(10,2) NOT NULL,
  `valor_meta` decimal(10,2) NOT NULL,
  `valor_ganho` decimal(10,2) DEFAULT 0.00,
  `obstaculos_passados` int(11) DEFAULT 0,
  `resultado` enum('vitoria','derrota','em_andamento') DEFAULT 'em_andamento',
  `tipo_partida` enum('real','teste') DEFAULT 'real',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `finalizada_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `partidas`
--

INSERT INTO `partidas` (`id`, `usuario_id`, `valor_inicial`, `valor_meta`, `valor_ganho`, `obstaculos_passados`, `resultado`, `tipo_partida`, `created_at`, `finalizada_at`) VALUES
(1, 1, 2.00, 12.00, 0.00, 0, 'em_andamento', 'real', '2026-03-21 07:18:13', NULL),
(2, 1, 5.00, 10.00, 0.00, 0, 'em_andamento', 'real', '2026-03-21 07:20:47', NULL),
(3, 1, 5.00, 10.00, 0.00, 0, 'em_andamento', 'real', '2026-03-21 07:21:16', NULL),
(4, 1, 2.00, 4.00, 0.00, 0, 'em_andamento', 'real', '2026-03-21 07:31:12', NULL),
(5, 1, 2.00, 4.00, 0.00, 0, 'em_andamento', 'real', '2026-03-21 07:31:20', NULL),
(6, 1, 2.00, 4.00, 4.13, 14, 'vitoria', 'real', '2026-03-21 07:33:54', '2026-03-21 07:34:15'),
(7, 1, 2.00, 4.00, 5.58, 21, 'vitoria', 'real', '2026-03-21 15:37:19', '2026-03-21 15:37:54'),
(8, 1, 2.00, 4.00, 0.00, 1, 'derrota', 'real', '2026-03-21 20:57:42', '2026-03-21 20:57:58'),
(9, 1, 2.00, 4.00, 0.00, 32, 'derrota', 'real', '2026-03-21 20:58:09', '2026-03-21 20:58:47'),
(10, 1, 2.00, 4.00, 0.00, 0, 'em_andamento', 'real', '2026-03-21 20:59:01', NULL),
(11, 1, 5.00, 10.00, 0.00, 10, 'derrota', 'real', '2026-03-21 20:59:20', '2026-03-21 21:01:43'),
(12, 1, 5.00, 10.00, 0.00, 0, 'em_andamento', 'real', '2026-03-21 21:01:50', NULL);

-- --------------------------------------------------------

--
-- Estrutura para tabela `payments`
--

CREATE TABLE `payments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(11) NOT NULL,
  `external_id` varchar(120) NOT NULL,
  `gateway_transaction_id` varchar(120) DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` varchar(40) NOT NULL DEFAULT 'PENDENTE',
  `description` varchar(255) DEFAULT NULL,
  `qrcode_url` text DEFAULT NULL,
  `pix_code` longtext DEFAULT NULL,
  `credited` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Despejando dados para a tabela `payments`
--

INSERT INTO `payments` (`id`, `user_id`, `external_id`, `gateway_transaction_id`, `amount`, `status`, `description`, `qrcode_url`, `pix_code`, `credited`, `created_at`, `updated_at`) VALUES
(1, 1, 'pedido_1774288998_1_503', 'pedido_1774288998_1_503', 10.00, 'CANCELADO', 'Deposito do usuario teste123', 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=00020126850014br.gov.bcb.pix2563pix.onlyup.com.br%2Fqr%2Fv3%2Fat%2F943e399d-fe6d-426b-a544-366d373c52b75204000053039865802BR5925PROMISTIC_MARKETPLACE_LTD6007GOIANIA62070503***6304EAD7', '00020126850014br.gov.bcb.pix2563pix.onlyup.com.br/qr/v3/at/943e399d-fe6d-426b-a544-366d373c52b75204000053039865802BR5925PROMISTIC_MARKETPLACE_LTD6007GOIANIA62070503***6304EAD7', 0, '2026-03-23 18:03:18', '2026-03-23 18:03:36'),
(2, 1, 'pedido_1774289053_1_463', 'pedido_1774289053_1_463', 1.00, 'PAID', 'Deposito do usuario teste123', 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=00020126850014br.gov.bcb.pix2563pix.onlyup.com.br%2Fqr%2Fv3%2Fat%2F9e78b7c5-5086-477c-bf41-2367c71e92d15204000053039865802BR5925PROMISTIC_MARKETPLACE_LTD6007GOIANIA62070503***6304B006', '00020126850014br.gov.bcb.pix2563pix.onlyup.com.br/qr/v3/at/9e78b7c5-5086-477c-bf41-2367c71e92d15204000053039865802BR5925PROMISTIC_MARKETPLACE_LTD6007GOIANIA62070503***6304B006', 1, '2026-03-23 18:04:13', '2026-03-23 18:04:53'),
(3, 4, 'pedido_1774293940_4_244', 'pedido_1774293940_4_244', 10.00, 'PAID', 'Deposito do usuario teste555', 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=00020126850014br.gov.bcb.pix2563pix.onlyup.com.br%2Fqr%2Fv3%2Fat%2F2c748074-ab93-4ef2-a9ad-ca8a59213c3f5204000053039865802BR5925PROMISTIC_MARKETPLACE_LTD6007GOIANIA62070503***6304FE71', '00020126850014br.gov.bcb.pix2563pix.onlyup.com.br/qr/v3/at/2c748074-ab93-4ef2-a9ad-ca8a59213c3f5204000053039865802BR5925PROMISTIC_MARKETPLACE_LTD6007GOIANIA62070503***6304FE71', 1, '2026-03-23 19:25:40', '2026-03-23 19:44:32'),
(4, 4, 'pedido_1774295072_4_937', 'pedido_1774295072_4_937', 10.00, 'PAID', 'Deposito do usuario teste555', 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=00020126850014br.gov.bcb.pix2563pix.onlyup.com.br%2Fqr%2Fv3%2Fat%2F87abf779-5fb7-45c2-8e3b-c069be954c835204000053039865802BR5925PROMISTIC_MARKETPLACE_LTD6007GOIANIA62070503***630455F9', '00020126850014br.gov.bcb.pix2563pix.onlyup.com.br/qr/v3/at/87abf779-5fb7-45c2-8e3b-c069be954c835204000053039865802BR5925PROMISTIC_MARKETPLACE_LTD6007GOIANIA62070503***630455F9', 1, '2026-03-23 19:44:32', '2026-03-23 19:44:54'),
(5, 6, 'pedido_1774388323_6_671', 'pedido_1774388323_6_671', 10.00, 'PENDENTE', 'Deposito do usuario naplix', 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=00020126850014br.gov.bcb.pix2563pix.onlyup.com.br%2Fqr%2Fv3%2Fat%2Fa8c863b4-f8dc-4e22-a914-38744d00479a5204000053039865802BR5925PROMISTIC_MARKETPLACE_LTD6007GOIANIA62070503***630401A4', '00020126850014br.gov.bcb.pix2563pix.onlyup.com.br/qr/v3/at/a8c863b4-f8dc-4e22-a914-38744d00479a5204000053039865802BR5925PROMISTIC_MARKETPLACE_LTD6007GOIANIA62070503***630401A4', 0, '2026-03-24 21:38:43', '2026-03-24 21:51:56');

-- --------------------------------------------------------

--
-- Estrutura para tabela `saques`
--

CREATE TABLE `saques` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `nome_usuario` varchar(100) NOT NULL,
  `telefone_usuario` varchar(20) DEFAULT NULL,
  `valor` decimal(12,2) NOT NULL,
  `tipo_chave` enum('cpf','email','telefone') NOT NULL,
  `chave_pix` varchar(255) NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'pendente',
  `referencia` varchar(80) NOT NULL,
  `observacao` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Despejando dados para a tabela `saques`
--

INSERT INTO `saques` (`id`, `usuario_id`, `nome_usuario`, `telefone_usuario`, `valor`, `tipo_chave`, `chave_pix`, `status`, `referencia`, `observacao`, `created_at`, `updated_at`) VALUES
(1, 1, 'teste123', '11999999999', 4.71, 'email', 'teste@glai.com', 'pendente', 'SAQ-20260323182303-1-4736', NULL, '2026-03-23 18:23:03', '2026-03-23 18:23:03');

-- --------------------------------------------------------

--
-- Estrutura para tabela `transacoes`
--

CREATE TABLE `transacoes` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `tipo` enum('deposito','saque','ganho','aposta') NOT NULL,
  `valor` decimal(10,2) NOT NULL,
  `saldo_anterior` decimal(10,2) NOT NULL,
  `saldo_posterior` decimal(10,2) NOT NULL,
  `descricao` varchar(255) DEFAULT NULL,
  `status` enum('pendente','aprovado','rejeitado') DEFAULT 'aprovado',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `transacoes`
--

INSERT INTO `transacoes` (`id`, `usuario_id`, `tipo`, `valor`, `saldo_anterior`, `saldo_posterior`, `descricao`, `status`, `created_at`) VALUES
(1, 1, 'aposta', 2.00, 40.00, 38.00, 'Aposta em partida', 'aprovado', '2026-03-21 07:18:13'),
(2, 1, 'aposta', 5.00, 38.00, 33.00, 'Aposta em partida', 'aprovado', '2026-03-21 07:20:47'),
(3, 1, 'aposta', 5.00, 33.00, 28.00, 'Aposta em partida', 'aprovado', '2026-03-21 07:21:16'),
(4, 1, 'aposta', 2.00, 28.00, 26.00, 'Aposta em partida', 'aprovado', '2026-03-21 07:31:12'),
(5, 1, 'aposta', 2.00, 26.00, 24.00, 'Aposta em partida', 'aprovado', '2026-03-21 07:31:20'),
(6, 1, 'aposta', 2.00, 24.00, 22.00, 'Aposta em partida', 'aprovado', '2026-03-21 07:33:54'),
(7, 1, 'ganho', 4.13, 22.00, 26.13, 'Ganho em partida #6', 'aprovado', '2026-03-21 07:34:15'),
(8, 1, 'aposta', 2.00, 26.13, 24.13, 'Aposta em partida', 'aprovado', '2026-03-21 15:37:19'),
(9, 1, 'ganho', 5.58, 24.13, 29.71, 'Ganho em partida #7', 'aprovado', '2026-03-21 15:37:54'),
(10, 1, 'aposta', 2.00, 29.71, 27.71, 'Aposta em partida', 'aprovado', '2026-03-21 20:57:42'),
(11, 1, 'aposta', 2.00, 27.71, 25.71, 'Aposta em partida', 'aprovado', '2026-03-21 20:58:09'),
(12, 1, 'aposta', 2.00, 25.71, 23.71, 'Aposta em partida', 'aprovado', '2026-03-21 20:59:01'),
(13, 1, 'aposta', 5.00, 23.71, 18.71, 'Aposta em partida', 'aprovado', '2026-03-21 20:59:20'),
(14, 1, 'aposta', 5.00, 18.71, 13.71, 'Aposta em partida', 'aprovado', '2026-03-21 21:01:50');

-- --------------------------------------------------------

--
-- Estrutura para tabela `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL,
  `nome` varchar(100) NOT NULL,
  `telefone` varchar(20) NOT NULL,
  `senha` varchar(255) NOT NULL,
  `saldo` decimal(12,2) NOT NULL DEFAULT 0.00,
  `codigo_indicacao` varchar(30) DEFAULT NULL,
  `indicado_por_id` int(11) DEFAULT NULL,
  `indicacao_n1_percent` decimal(10,2) NOT NULL DEFAULT 30.00,
  `indicacao_n2_percent` decimal(10,2) NOT NULL DEFAULT 10.00,
  `nivel_jogo` enum('facil','medio','dificil') DEFAULT 'medio',
  `status` enum('ativo','inativo','bloqueado') DEFAULT 'ativo',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `usuarios`
--

INSERT INTO `usuarios` (`id`, `nome`, `telefone`, `senha`, `saldo`, `codigo_indicacao`, `indicado_por_id`, `indicacao_n1_percent`, `indicacao_n2_percent`, `nivel_jogo`, `status`, `created_at`, `updated_at`) VALUES
(1, 'teste123', '11999999999', '$2y$10$jzRIijOkC/HMiyAKvx6c4ufJoxYBaheejbb2fFeX.LMEdoDpya.6W', 13.00, '379B2564B2', NULL, 30.00, 10.00, 'medio', 'ativo', '2026-03-21 07:17:50', '2026-03-23 19:44:54'),
(4, 'teste555', '12999999999', '$2y$10$KaeMaCeLC2rK/mwd1mLLDeMy4tYG3ttQ4gLlscOG/1rQ.slsVLbWW', 20.00, '525A659DEF', 1, 30.00, 10.00, 'medio', 'ativo', '2026-03-23 19:25:29', '2026-03-23 19:44:54'),
(5, 'oeminem', '9498818181', '$2y$10$bgPox1sHeTKtlVggHAxOk.04YVqO7Ud.q0lcllGEPag96xQTDMr.q', 0.00, 'BB7F601B4E', NULL, 30.00, 10.00, 'medio', 'ativo', '2026-03-24 19:12:13', '2026-03-24 19:12:13'),
(6, 'naplix', '81981733912', '$2y$10$kgQ5X5rVDq3wLHti6yyM8eG9JOx97spGCJ4d3MMqkFarz7Wo5xRBW', 0.00, '8E20385DF0', NULL, 30.00, 10.00, 'medio', 'ativo', '2026-03-24 21:37:56', '2026-03-24 21:37:56');

--
-- Índices para tabelas despejadas
--

--
-- Índices de tabela `codtec_admin_users`
--
ALTER TABLE `codtec_admin_users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_codtec_admin_usuario` (`usuario`);

--
-- Índices de tabela `config`
--
ALTER TABLE `config`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `chave` (`chave`);

--
-- Índices de tabela `gateway_settings`
--
ALTER TABLE `gateway_settings`
  ADD PRIMARY KEY (`id`);

--
-- Índices de tabela `indicacao_comissoes`
--
ALTER TABLE `indicacao_comissoes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_indicacao_pagamento_nivel` (`payment_external_id`,`beneficiario_id`,`nivel`),
  ADD KEY `idx_indicacao_beneficiario` (`beneficiario_id`),
  ADD KEY `idx_indicacao_indicado` (`indicado_id`),
  ADD KEY `idx_indicacao_external` (`payment_external_id`);

--
-- Índices de tabela `partidas`
--
ALTER TABLE `partidas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_partidas_usuario` (`usuario_id`),
  ADD KEY `idx_partidas_resultado` (`resultado`);

--
-- Índices de tabela `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_payments_external_id` (`external_id`),
  ADD KEY `idx_payments_user_id` (`user_id`),
  ADD KEY `idx_payments_status` (`status`);

--
-- Índices de tabela `saques`
--
ALTER TABLE `saques`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_saques_referencia` (`referencia`),
  ADD KEY `idx_saques_usuario` (`usuario_id`),
  ADD KEY `idx_saques_status` (`status`),
  ADD KEY `idx_saques_data` (`created_at`);

--
-- Índices de tabela `transacoes`
--
ALTER TABLE `transacoes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_transacoes_usuario` (`usuario_id`),
  ADD KEY `idx_transacoes_tipo` (`tipo`);

--
-- Índices de tabela `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `telefone` (`telefone`),
  ADD KEY `idx_usuarios_telefone` (`telefone`);

--
-- AUTO_INCREMENT para tabelas despejadas
--

--
-- AUTO_INCREMENT de tabela `codtec_admin_users`
--
ALTER TABLE `codtec_admin_users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de tabela `config`
--
ALTER TABLE `config`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT de tabela `gateway_settings`
--
ALTER TABLE `gateway_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de tabela `indicacao_comissoes`
--
ALTER TABLE `indicacao_comissoes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de tabela `partidas`
--
ALTER TABLE `partidas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT de tabela `payments`
--
ALTER TABLE `payments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de tabela `saques`
--
ALTER TABLE `saques`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de tabela `transacoes`
--
ALTER TABLE `transacoes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT de tabela `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Restrições para tabelas despejadas
--

--
-- Restrições para tabelas `indicacao_comissoes`
--
ALTER TABLE `indicacao_comissoes`
  ADD CONSTRAINT `fk_indicacao_beneficiario` FOREIGN KEY (`beneficiario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_indicacao_indicado` FOREIGN KEY (`indicado_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Restrições para tabelas `partidas`
--
ALTER TABLE `partidas`
  ADD CONSTRAINT `partidas_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `transacoes`
--
ALTER TABLE `transacoes`
  ADD CONSTRAINT `transacoes_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

CREATE TABLE IF NOT EXISTS ganhadores_fake (
  id INT NOT NULL AUTO_INCREMENT,
  nome VARCHAR(120) NOT NULL,
  imagem VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS codtec_admin_users (
  id INT NOT NULL AUTO_INCREMENT,
  nome VARCHAR(120) NOT NULL,
  usuario VARCHAR(80) NOT NULL,
  senha VARCHAR(255) NOT NULL,
  status ENUM('ativo','inativo') NOT NULL DEFAULT 'ativo',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_codtec_admin_usuario (usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO codtec_admin_users (nome, usuario, senha, status)
SELECT 'Administrador', 'admin', '$2y$12$FaqskHqvilxfMpSdppvvSO.fcFAB3ZzWyyLeFLlwJUgY5TbrR4g8W', 'ativo'
WHERE NOT EXISTS (
  SELECT 1 FROM codtec_admin_users WHERE usuario = 'admin'
);

INSERT INTO config (chave, valor)
SELECT 'saque_minimo', '20.00'
WHERE NOT EXISTS (SELECT 1 FROM config WHERE chave = 'saque_minimo');

INSERT INTO config (chave, valor)
SELECT 'deposito_valor_1', '2'
WHERE NOT EXISTS (SELECT 1 FROM config WHERE chave = 'deposito_valor_1');

INSERT INTO config (chave, valor)
SELECT 'deposito_valor_2', '5'
WHERE NOT EXISTS (SELECT 1 FROM config WHERE chave = 'deposito_valor_2');

INSERT INTO config (chave, valor)
SELECT 'deposito_valor_3', '10'
WHERE NOT EXISTS (SELECT 1 FROM config WHERE chave = 'deposito_valor_3');

INSERT INTO config (chave, valor)
SELECT 'deposito_valor_4', '20'
WHERE NOT EXISTS (SELECT 1 FROM config WHERE chave = 'deposito_valor_4');
