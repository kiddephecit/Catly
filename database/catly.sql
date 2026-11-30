CREATE DATABASE IF NOT EXISTS catly
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;
USE catly;

CREATE TABLE gatos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    idade_aproximada VARCHAR(50),
    sexo ENUM('M', 'F'),
    descricao TEXT,
    foto_url VARCHAR(255),
    nome_doador VARCHAR(150),
    contato_doador VARCHAR(100),
    status ENUM('pendente_analise', 'disponivel', 'adotado') DEFAULT 'pendente_analise',
    data_cadastro DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE doacoes_financeiras (
    id INT AUTO_INCREMENT PRIMARY KEY,
    valor DECIMAL(10, 2) NOT NULL,
    nome_doador VARCHAR(150),
    data_doacao DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE solicitacoes_adocao (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_gato INT NOT NULL,
    nome_interessado VARCHAR(150) NOT NULL,
    contato_interessado VARCHAR(100) NOT NULL,
    observacoes TEXT,
    status ENUM('pendente', 'aprovada', 'recusada') DEFAULT 'pendente',
    data_solicitacao DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_gato) REFERENCES gatos(id) ON DELETE CASCADE
);