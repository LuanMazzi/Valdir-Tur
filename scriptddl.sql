-- Criação do banco e das tabelas
CREATE DATABASE bdValdirTur;
USE bdValdirTur;

-- Veículos da frota (midia = fotos e vídeos separados por vírgula)
CREATE TABLE tbVeiculo (
    idVeiculo INT PRIMARY KEY AUTO_INCREMENT,
    tipoVeiculo VARCHAR(20) NOT NULL,
    nomeIdentificacao VARCHAR(250) NOT NULL,
    numeracao VARCHAR(20) NOT NULL,
    capacidadeTotal INT NOT NULL,
    capacidadePrimeiroAndar INT NULL,
    capacidadeSegundoAndar INT NULL,
    midia TEXT,
    descricao VARCHAR(350),
    tags VARCHAR(400),
    ano INT NOT NULL,
    placa VARCHAR(7) NOT NULL UNIQUE,
    tipoLeito VARCHAR(200) NULL,
    leitoPrimeiroAndar VARCHAR(200) NULL,
    leitoSegundoAndar VARCHAR(200) NULL,
    status VARCHAR(100) NOT NULL
);

-- Funcionários (também são quem faz login no painel)
CREATE TABLE tbFuncionario (
    idFuncionario INT PRIMARY KEY AUTO_INCREMENT,
    nome VARCHAR(250) NOT NULL,
    sobrenome VARCHAR(250) NOT NULL,
    CPF VARCHAR(14) NOT NULL UNIQUE,
    RG VARCHAR(14),
    dataNascimento DATE NOT NULL,
    telefone VARCHAR(15) NOT NULL,
    email VARCHAR(150) NOT NULL,
    funcao VARCHAR(100) NOT NULL,
    senha VARCHAR(150) NOT NULL,
    cidade VARCHAR(100) NOT NULL,
    UF VARCHAR(2) NOT NULL,
    CEP VARCHAR(9) NOT NULL,
    logradouro VARCHAR(150) NOT NULL,
    bairro VARCHAR(150) NOT NULL,
    numero INT NOT NULL,
    status VARCHAR(100) NOT NULL
);

-- Clientes: pessoa física (PF) ou empresa (PJ)
CREATE TABLE tbCliente (
    idCliente INT PRIMARY KEY AUTO_INCREMENT,
    tipoCliente VARCHAR(100) NOT NULL,

    -- Pessoa física
    nome VARCHAR(250) NULL,
    sobrenome VARCHAR(250) NULL,
    dataNascimento DATE NULL,
    CPF VARCHAR(14) NULL UNIQUE,
    RG VARCHAR(14),

    -- Pessoa jurídica
    razaoSocial VARCHAR(150) NULL,
    nomeFantasia VARCHAR(150) NULL,
    nomeResponsavel VARCHAR(150) NULL,
    CNPJ VARCHAR(18) NULL UNIQUE,

    -- Comum aos dois
    email VARCHAR(150) NOT NULL,
    telefone VARCHAR(15) NOT NULL,
    cidade VARCHAR(100) NOT NULL,
    UF VARCHAR(2) NOT NULL,
    CEP VARCHAR(9) NOT NULL,
    logradouro VARCHAR(150) NOT NULL,
    bairro VARCHAR(150) NOT NULL,
    numero INT NOT NULL,
    status VARCHAR(100) NOT NULL
);

-- Pacotes de viagem
CREATE TABLE tbPacote (
    idPacote INT PRIMARY KEY AUTO_INCREMENT,
    nomePacote VARCHAR(150) NOT NULL,
    descricaoCurta VARCHAR(100),
    descricaoLonga TEXT,
    destino VARCHAR(150) NOT NULL,
    locaisEmbarque VARCHAR(150) NOT NULL,
    dataHoraSaida DATETIME NOT NULL,
    dataHoraRetorno DATETIME NOT NULL,
    preco DOUBLE NOT NULL,
    qtdParcelas INT,
    juros INT,
    duracaoViagem TIME NOT NULL,
    vagasDisponiveis INT NOT NULL,
    pacoteParceiro VARCHAR (100) NOT NULL,
    nomeParceiro VARCHAR(150),
    midia TEXT,
    status VARCHAR(100) NOT NULL
);

-- Fretamentos (aluguel de um ônibus pra um grupo)
CREATE TABLE tbFretamento (
    idFretamento INT PRIMARY KEY AUTO_INCREMENT,
    idVeiculo INT,
    idCliente INT,
    idFuncionario INT,
    cidadeOrigem VARCHAR(150) NOT NULL,
    locaisEmbarque VARCHAR(250) NOT NULL,
    dataHoraSaida DATETIME NOT NULL,
    destino VARCHAR(150) NOT NULL,
    dataHoraRetorno DATETIME NOT NULL,
    valorCombustivel DOUBLE NOT NULL,
    qtdPassageiros INT NOT NULL,
    qtdKm DOUBLE NOT NULL,
    valorKm DOUBLE NOT NULL DEFAULT 0,
    consumoCombustivel DOUBLE NOT NULL,
    preco DOUBLE NOT NULL,
    valorSinal DOUBLE NOT NULL DEFAULT 0,
    status VARCHAR(100) NOT NULL,
    FOREIGN KEY (idVeiculo)
        REFERENCES tbVeiculo (idVeiculo),
    FOREIGN KEY (idCliente)
        REFERENCES tbCliente (idCliente),
    FOREIGN KEY (idFuncionario)
        REFERENCES tbFuncionario (idFuncionario)
);

-- Vendas (podem ser de um pacote ou de um fretamento)
CREATE TABLE tbVenda (
    idVenda INT PRIMARY KEY AUTO_INCREMENT,
    dataVenda DATE NOT NULL,
    idFuncionario INT,
    idCliente INT,
    idPacote INT,
    idFretamento INT,
    formaRecebimento VARCHAR(150) NOT NULL,
    dataRecebimento DATE NOT NULL,
    valorRecebido DOUBLE NOT NULL,
    qtdParcelas INT,
    juros INT,
    status VARCHAR(100) NOT NULL,
    FOREIGN KEY (idPacote)
        REFERENCES tbPacote (idPacote),
    FOREIGN KEY (idCliente)
        REFERENCES tbCliente (idCliente),
    FOREIGN KEY (idFuncionario)
        REFERENCES tbFuncionario (idFuncionario),
    FOREIGN KEY (idFretamento)
        REFERENCES tbFretamento (idFretamento)
);

