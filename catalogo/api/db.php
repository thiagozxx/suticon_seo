<?php
/**
 * catalogo/api/db.php
 * Conecta ao banco MySQL e garante que as tabelas do catálogo existam
 * com suporte a categorias, múltiplas imagens (JSON) e specs.
 */

require_once __DIR__ . '/../../includes/db.php';

// ── Criação / migração das tabelas (idempotente) ───────────────────────────

$pdo->exec("
    CREATE TABLE IF NOT EXISTS catalogo_categorias (
        id        INT AUTO_INCREMENT PRIMARY KEY,
        slug      VARCHAR(100) NOT NULL UNIQUE,
        nome      VARCHAR(255) NOT NULL,
        icone     VARCHAR(100) DEFAULT 'fa-box',
        ordem     INT          DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

$pdo->exec("
    CREATE TABLE IF NOT EXISTS catalogo_produtos (
        id            INT AUTO_INCREMENT PRIMARY KEY,
        nome          VARCHAR(255)  NOT NULL,
        descricao     TEXT,
        descricao_longa TEXT,
        specs         JSON          DEFAULT NULL,
        imagem        VARCHAR(500)  DEFAULT NULL,
        imagens_json  JSON          DEFAULT NULL,
        categoria_id  INT           DEFAULT NULL,
        ativo         TINYINT(1)    DEFAULT 1,
        ordem         INT           DEFAULT 0,
        criado_em     DATETIME      DEFAULT CURRENT_TIMESTAMP,
        atualizado_em DATETIME      DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (categoria_id) REFERENCES catalogo_categorias(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

// Adiciona colunas novas caso a tabela já exista sem elas
$cols = $pdo->query("SHOW COLUMNS FROM catalogo_produtos")->fetchAll(PDO::FETCH_COLUMN);
if (!in_array('descricao_longa', $cols)) {
    $pdo->exec("ALTER TABLE catalogo_produtos ADD COLUMN descricao_longa TEXT AFTER descricao");
}
if (!in_array('specs', $cols)) {
    $pdo->exec("ALTER TABLE catalogo_produtos ADD COLUMN specs JSON DEFAULT NULL AFTER descricao_longa");
}
if (!in_array('imagens_json', $cols)) {
    $pdo->exec("ALTER TABLE catalogo_produtos ADD COLUMN imagens_json JSON DEFAULT NULL AFTER imagem");
}
if (!in_array('categoria_id', $cols)) {
    $pdo->exec("ALTER TABLE catalogo_produtos ADD COLUMN categoria_id INT DEFAULT NULL AFTER imagens_json");
}

$pdo->exec("
    CREATE TABLE IF NOT EXISTS catalogo_mensagens (
        id                INT AUTO_INCREMENT PRIMARY KEY,
        nome              VARCHAR(255) NOT NULL,
        email             VARCHAR(255) NOT NULL,
        mensagem          TEXT         NOT NULL,
        produto_interesse VARCHAR(255) DEFAULT NULL,
        lida              TINYINT(1)   DEFAULT 0,
        recebida_em       DATETIME     DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

// ── Seed de categorias (se vazio) ──────────────────────────────────────────
$total = $pdo->query("SELECT COUNT(*) FROM catalogo_categorias")->fetchColumn();
if ($total == 0) {
    $cats = [
        ['infraestrutura',   'Infraestrutura',        'fa-server',          1],
        ['seguranca',        'Segurança',              'fa-shield-halved',   2],
        ['cloud',            'Cloud & Virtualização',  'fa-cloud',           3],
        ['redes',            'Redes',                  'fa-network-wired',   4],
        ['software',         'Software Corporativo',   'fa-code',            5],
        ['suporte',          'Suporte & Serviços',     'fa-headset',         6],
    ];
    $stmt = $pdo->prepare("INSERT INTO catalogo_categorias (slug, nome, icone, ordem) VALUES (?, ?, ?, ?)");
    foreach ($cats as $c) $stmt->execute($c);
}

// ── Seed de produtos (se vazio) ────────────────────────────────────────────
$totalP = $pdo->query("SELECT COUNT(*) FROM catalogo_produtos")->fetchColumn();
if ($totalP == 0) {
    $catIds = [];
    $rows = $pdo->query("SELECT slug, id FROM catalogo_categorias")->fetchAll();
    foreach ($rows as $r) $catIds[$r['slug']] = $r['id'];

    $produtos = [
        // Infraestrutura
        [
            'nome'          => 'Servidor Dell PowerEdge R750',
            'descricao'     => 'Servidor rack 2U de alto desempenho para cargas críticas.',
            'descricao_longa'=> 'O Dell PowerEdge R750 é uma solução de servidor 2U projetada para desempenho máximo em ambientes de datacenter exigentes. Com suporte a processadores Intel Xeon Scalable de 3ª geração, memória DDR4 de alta velocidade e opções de armazenamento NVMe, oferece escalabilidade e confiabilidade superiores para aplicações críticas de negócio.',
            'specs'         => json_encode([
                'Processador' => 'Intel Xeon Gold 6330 (2x)',
                'Memória'     => 'Até 6 TB DDR4 3200 MT/s',
                'Armazenamento' => 'Até 24x NVMe/SAS/SATA 2,5"',
                'Conectividade' => '2x 25GbE + 1x iDRAC9',
                'Expansão'    => '6x PCIe Gen 4',
                'Fonte'       => 'Redundante 800W / 1400W / 2400W',
                'Garantia'    => '3 anos ProSupport',
            ]),
            'categoria_id'  => $catIds['infraestrutura'],
            'ordem'         => 1,
        ],
        [
            'nome'          => 'Storage NAS Synology RS1221+',
            'descricao'     => 'NAS rack 2U para backup e armazenamento centralizado de dados.',
            'descricao_longa'=> 'O Synology RackStation RS1221+ oferece armazenamento NAS de alta disponibilidade com suporte a 8 baias de HDD/SSD. Ideal para PMEs que precisam de backup centralizado, compartilhamento de arquivos e virtualização de storage. Compatível com protocolos SMB, NFS, iSCSI e Btrfs com snapshots automáticos.',
            'specs'         => json_encode([
                'CPU'         => 'AMD Ryzen V1500B (2,2 GHz, 4 núcleos)',
                'RAM'         => '4 GB DDR4 ECC (expansível a 32 GB)',
                'Baias'       => '8x SATA 3,5"/2,5"',
                'Rede'        => '4x RJ-45 1GbE',
                'Expansão'    => '2x USB 3.2 GEN 1, PCIe 3.0',
                'Sistema'     => 'DSM 7.2',
                'Garantia'    => '3 anos',
            ]),
            'categoria_id'  => $catIds['infraestrutura'],
            'ordem'         => 2,
        ],
        [
            'nome'          => 'Workstation HP Z4 G5',
            'descricao'     => 'Estação de trabalho ultra-potente para engenharia e renderização 3D.',
            'descricao_longa'=> 'A HP Z4 G5 é uma workstation tower projetada para profissionais que demandam o máximo em poder computacional. Suporta processadores Intel Xeon W3400, placas NVIDIA RTX série 4000 e memória ECC DDR5. Ideal para CAD/CAM, renderização, engenharia e simulações científicas.',
            'specs'         => json_encode([
                'Processador' => 'Intel Xeon W3-2423 a W9-3595X',
                'Memória'     => 'Até 2 TB DDR5 ECC',
                'GPU'        => 'NVIDIA RTX 4000 SFF / 4500 / 5000 Ada',
                'Armazenamento' => 'Até 4x NVMe PCIe Gen4',
                'Fonte'       => '700W até 1800W Ti Platinum',
                'Certificação' => 'ISV Certified (AutoCAD, SolidWorks, Maya)',
                'Garantia'    => '3 anos on-site',
            ]),
            'categoria_id'  => $catIds['infraestrutura'],
            'ordem'         => 3,
        ],
        // Segurança
        [
            'nome'          => 'Firewall Fortinet FortiGate 60F',
            'descricao'     => 'NGFW compacto para PMEs com inspeção SSL e proteção avançada.',
            'descricao_longa'=> 'O FortiGate 60F é um Next-Generation Firewall (NGFW) projetado para pequenas e médias empresas. Oferece inspeção SSL completa, proteção contra ameaças avançadas, VPN IPsec/SSL e gerenciamento centralizado via FortiManager. Com ASIC NP7, entrega até 10 Gbps de throughput de firewall sem comprometer a segurança.',
            'specs'         => json_encode([
                'Throughput FW' => '10 Gbps',
                'Throughput NGFW' => '1 Gbps',
                'Throughput VPN' => '6,5 Gbps IPsec',
                'Interfaces'  => '10x GE RJ45, 2x SFP',
                'Usuários'    => 'Até 200 dispositivos',
                'Licença'     => 'FortiGuard Enterprise Protection',
                'Garantia'    => '1 ano FortiCare',
            ]),
            'categoria_id'  => $catIds['seguranca'],
            'ordem'         => 1,
        ],
        [
            'nome'          => 'Endpoint Detection & Response (EDR)',
            'descricao'     => 'Proteção avançada para endpoints com IA e resposta automatizada.',
            'descricao_longa'=> 'Nossa solução de EDR utiliza inteligência artificial e machine learning para detectar, investigar e responder a ameaças em endpoints de forma automatizada. Monitora comportamentos suspeitos em tempo real, isola dispositivos comprometidos e gera relatórios detalhados de incidentes. Compatible com Windows, macOS e Linux.',
            'specs'         => json_encode([
                'Plataformas'   => 'Windows 10/11/Server, macOS, Linux',
                'Detecção'      => 'IA + Assinaturas + Comportamental',
                'Resposta'      => 'Automática e Manual',
                'SIEM'          => 'Integração via API/Syslog',
                'Conselho'      => 'SOC 24x7 opcional',
                'Conformidade'  => 'LGPD, ISO 27001, SOC 2',
                'Licença'       => 'Por dispositivo/ano',
            ]),
            'categoria_id'  => $catIds['seguranca'],
            'ordem'         => 2,
        ],
        // Cloud
        [
            'nome'          => 'Backup em Nuvem Gerenciado',
            'descricao'     => 'Solução de backup automático e recuperação de desastres em cloud.',
            'descricao_longa'=> 'Nosso serviço de backup em nuvem gerenciado garante a proteção total dos seus dados com backups incrementais automáticos, retenção configurável e restauração pontual. Suporta servidores físicos, virtuais e aplicações como SQL, Exchange e Microsoft 365. SLA de 4h para recuperação de desastres.',
            'specs'         => json_encode([
                'Tipos'       => 'Bare Metal, VM, App, SaaS',
                'Frequência'  => 'Contínuo, Horário, Diário',
                'Retenção'    => 'Configurável (7 dias a 10 anos)',
                'Criptografia'=> 'AES-256 em trânsito e em repouso',
                'RTO'         => '< 4 horas',
                'RPO'         => '< 1 hora',
                'Conformidade'=> 'LGPD, ISO 27001',
            ]),
            'categoria_id'  => $catIds['cloud'],
            'ordem'         => 1,
        ],
        [
            'nome'          => 'Virtualização VMware vSphere',
            'descricao'     => 'Plataforma líder mundial em virtualização de servidores e desktops.',
            'descricao_longa'=> 'VMware vSphere é a plataforma de virtualização mais usada no mercado corporativo. Com vSphere, você consolida múltiplos servidores físicos em máquinas virtuais altamente disponíveis, reduz custos operacionais e aumenta a agilidade do seu datacenter. Inclui vCenter Server, vMotion, HA e DRS.',
            'specs'         => json_encode([
                'Hypervisor'  => 'ESXi 8.0',
                'VMs por host'=> 'Até 1024',
                'vCPUs por VM'=> 'Até 768',
                'RAM por VM'  => 'Até 24 TB',
                'Alta Disp.'  => 'HA, Fault Tolerance, DRS',
                'Armazenamento' => 'vSAN, NFS, iSCSI, FC',
                'Licença'     => 'Perpetua ou Subscrição',
            ]),
            'categoria_id'  => $catIds['cloud'],
            'ordem'         => 2,
        ],
        // Redes
        [
            'nome'          => 'Switch Cisco Catalyst 9300',
            'descricao'     => 'Switch enterprise com suporte a SD-Access, PoE+ e alta disponibilidade.',
            'descricao_longa'=> 'O Cisco Catalyst 9300 é a plataforma de switch enterprise mais vendida do mundo. Com suporte a Cisco SD-Access, PoE+ (até 90W por porta com UPOE+), stacking de alta velocidade e segurança integrada, é a escolha ideal para redes corporativas modernas. Suporta até 48 portas 10/100/1000 Mbps com uplinks de 10G.',
            'specs'         => json_encode([
                'Portas'      => '24 ou 48x GbE PoE+',
                'Uplinks'     => '4x 10G SFP+',
                'PoE Budget'  => 'Até 1440W',
                'Stacking'    => '160 Gbps',
                'Switching'   => '256 Gbps',
                'Segurança'   => 'TrustSec, MACsec, 802.1X',
                'Garantia'    => 'Lifetime Limited',
            ]),
            'categoria_id'  => $catIds['redes'],
            'ordem'         => 1,
        ],
        [
            'nome'          => 'Solução Wi-Fi Corporativo Ubiquiti',
            'descricao'     => 'Rede sem fio de alto desempenho para empresas com gestão centralizada.',
            'descricao_longa'=> 'Nossa solução Wi-Fi corporativo baseada na plataforma Ubiquiti UniFi oferece cobertura total, gestão centralizada em nuvem e segurança avançada. Com APs Wi-Fi 6 (802.11ax), suporte a VLAN, portal cativo e roaming seamless, garante conectividade estável para centenas de usuários simultâneos.',
            'specs'         => json_encode([
                'Padrão'      => 'Wi-Fi 6 (802.11ax)',
                'Throughput'  => 'Até 5,3 Gbps (tri-band)',
                'Usuários'    => 'Até 300 por AP',
                'Gestão'      => 'UniFi Network (Cloud/On-premise)',
                'Segurança'   => 'WPA3, 802.1X, VLAN isolada',
                'PoE'         => '802.3at/af',
                'Garantia'    => '2 anos',
            ]),
            'categoria_id'  => $catIds['redes'],
            'ordem'         => 2,
        ],
        // Software
        [
            'nome'          => 'Microsoft 365 Business',
            'descricao'     => 'Suite completa de produtividade e colaboração em nuvem para empresas.',
            'descricao_longa'=> 'Microsoft 365 Business Premium reúne Office Apps (Word, Excel, PowerPoint, Outlook), Teams, SharePoint, Exchange Online, OneDrive e proteção avançada (Defender for Business, Intune). Perfeito para empresas de até 300 usuários que precisam de colaboração eficiente e segurança de nível enterprise.',
            'specs'         => json_encode([
                'Aplicativos' => 'Office 365 Apps + Teams + Exchange',
                'Armazenamento' => '1 TB OneDrive por usuário',
                'E-mail'      => '50 GB caixa de entrada',
                'Segurança'   => 'Defender for Business + MDM',
                'Licença'     => 'Por usuário/mês',
                'Usuários'    => 'Até 300 por tenant',
                'Suporte'     => '24x7 Microsoft + SUTICON',
            ]),
            'categoria_id'  => $catIds['software'],
            'ordem'         => 1,
        ],
        [
            'nome'          => 'ERP TOTVS Protheus',
            'descricao'     => 'Sistema de gestão empresarial integrado para médias e grandes empresas.',
            'descricao_longa'=> 'O TOTVS Protheus é o ERP líder no mercado brasileiro, com módulos completos para Financeiro, Contabilidade, RH, Estoque, Compras, Vendas, Produção e Fiscal. A SUTICON oferece implementação, customização e suporte técnico especializado, incluindo integração com NFe, eSocial e SPED.',
            'specs'         => json_encode([
                'Módulos'     => 'Financeiro, RH, Estoque, Fiscal, Produção',
                'Conformidade'=> 'NF-e, NFS-e, eSocial, SPED, LGPD',
                'Banco'       => 'SQL Server, Oracle, Progress',
                'Deploy'      => 'On-premise ou Cloud Totvs',
                'Integrações' => 'API REST, EDI, WebServices',
                'Suporte'     => 'SUTICON Certified Partner',
                'Treinamento' => 'Incluído na implementação',
            ]),
            'categoria_id'  => $catIds['software'],
            'ordem'         => 2,
        ],
        // Suporte
        [
            'nome'          => 'TI Gerenciada (MSP)',
            'descricao'     => 'Gestão proativa de toda a infraestrutura de TI com SLA garantido.',
            'descricao_longa'=> 'Nosso serviço de TI Gerenciada (MSP) cobre o monitoramento 24x7 de toda a sua infraestrutura, atualizações e patches de segurança, backup monitorado, helpdesk ilimitado e gerenciamento de ativos. A SUTICON atua como seu departamento de TI externo, reduzindo custos e aumentando a disponibilidade dos sistemas.',
            'specs'         => json_encode([
                'Monitoramento' => '24x7x365',
                'SLA Resposta'  => '< 2h crítico, < 8h normal',
                'Helpdesk'      => 'Ilimitado (remoto + presencial)',
                'Manutenção'    => 'Preventiva mensal incluída',
                'Relatórios'    => 'Mensais detalhados',
                'ITSM'          => 'Portal de chamados integrado',
                'Cobertura'     => 'Campinas e região',
            ]),
            'categoria_id'  => $catIds['suporte'],
            'ordem'         => 1,
        ],
        [
            'nome'          => 'Assessoria em Segurança da Informação',
            'descricao'     => 'Consultoria especializada em cybersecurity, pentests e conformidade LGPD.',
            'descricao_longa'=> 'Nossa equipe de especialistas em segurança da informação oferece avaliação completa de riscos, testes de intrusão (pentest), análise de vulnerabilidades, políticas de segurança e adequação à LGPD. Entregamos um relatório executivo com priorização de riscos e plano de ação estruturado.',
            'specs'         => json_encode([
                'Serviços'    => 'Pentest, VA, LGPD Gap Analysis',
                'Metodologia' => 'OWASP, PTES, NIST CSF',
                'Escopo'      => 'Rede, Web, Mobile, Social Eng.',
                'Entregáveis' => 'Relatório executivo + técnico',
                'Pós-venda'   => '30 dias de suporte incluso',
                'Certificações' => 'CISSP, CEH, OSCP',
                'Conformidade'=> 'LGPD, ISO 27001, PCI-DSS',
            ]),
            'categoria_id'  => $catIds['suporte'],
            'ordem'         => 2,
        ],
    ];

    $stmt = $pdo->prepare("
        INSERT INTO catalogo_produtos (nome, descricao, descricao_longa, specs, categoria_id, ordem)
        VALUES (:nome, :descricao, :descricao_longa, :specs, :categoria_id, :ordem)
    ");
    foreach ($produtos as $p) {
        $stmt->execute([
            ':nome'           => $p['nome'],
            ':descricao'      => $p['descricao'],
            ':descricao_longa'=> $p['descricao_longa'],
            ':specs'          => $p['specs'],
            ':categoria_id'   => $p['categoria_id'],
            ':ordem'          => $p['ordem'],
        ]);
    }
}
