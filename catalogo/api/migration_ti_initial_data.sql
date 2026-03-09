INSERT INTO catalogo_categorias (nome, slug, icone, ordem) VALUES
('Servidores & Infraestrutura', 'servidores-infra', 'fa-server', 1),
('Redes & Conectividade', 'redes-conectividade', 'fa-network-wired', 2),
('Segurança Digital', 'seguranca-digital', 'fa-shield-halved', 3),
('Softwares & Cloud', 'software-cloud', 'fa-cloud', 4);

INSERT INTO catalogo_produtos (nome, descricao, descricao_longa, specs, ativo, ordem, categoria_id)
SELECT 
    'Servidor Dell PowerEdge R750',
    'Servidor de rack de 2U de alto desempenho projetado para cargas de trabalho exigentes.',
    'O Dell EMC PowerEdge R750, com processadores escaláveis Intel® Xeon® de 3ª geração, é o servidor de rack ideal para o desempenho e a aceleração do aplicativo. Oferece suporte a 8 canais de memória por CPU e até 32 DDR4 DIMMs a velocidades de 3200 MT/s.',
    '{"Processador":"2x Intel Xeon Silver 4314 (16C/32T)","Memória":"64GB RDIMM 3200MT/s","Armazenamento":"2x 480GB SSD SATA Mixed Use + 4x 2.4TB SAS 10K","Controladora":"PERC H755 com Cache de 8GB","Fonte":"Dual Redundant 800W"}',
    1, 1, id
FROM catalogo_categorias WHERE slug = 'servidores-infra' LIMIT 1;

INSERT INTO catalogo_produtos (nome, descricao, descricao_longa, specs, ativo, ordem, categoria_id)
SELECT 
    'Firewall FortiGate 60F Next-Generation',
    'Segurança de rede convergente e SD-WAN para filiais e empresas de médio porte.',
    'A série FortiGate 60F oferece uma solução SD-WAN rápida e segura em um formato de desktop compacto e sem ventoinha para filiais de empresas e empresas de médio porte. Protege contra ameaças cibernéticas com aceleração de sistema em um chip e SD-WAN seguro líder do setor.',
    '{"Taxa de transferência Firewall":"10 Gbps","IPS throughput":"1.4 Gbps","VPN throughput":"6.5 Gbps","Interfaces":"10x GE RJ45 ports","Inspecção SSL":"750 Mbps"}',
    1, 2, id
FROM catalogo_categorias WHERE slug = 'seguranca-digital' LIMIT 1;

-- Switch Cisco Business 350
INSERT INTO catalogo_produtos (nome, descricao, descricao_longa, specs, ativo, ordem, categoria_id)
SELECT 
    'Switch Cisco Business 350 Series 24-Port',
    'Switch gerenciado de camada 3 com 24 portas Gigabit e 4 portas SFP+ 10G.',
    'Os switches Cisco Business série 350 são uma linha de switches gerenciados de configuração fixa acessíveis. Com um painel de controle intuitivo, recursos avançados e segurança forte, eles são projetados para acelerar sua transformação digital.',
    '{"Portas":"24x 10/100/1000 + 4x 10G SFP+","Capacidade de Comutação":"128 Gbps","Recursos":"Layer 3 Static Routing, IEEE 802.1X, VLANs","Gerenciamento":"Cisco Business Dashboard, SNMP, CLI"}',
    1, 3, id
FROM catalogo_categorias WHERE slug = 'redes-conectividade' LIMIT 1;

-- Licenciamento Microsoft 365 Business Premium
INSERT INTO catalogo_produtos (nome, descricao, descricao_longa, specs, ativo, ordem, categoria_id)
SELECT 
    'Microsoft 365 Business Premium',
    'Solução completa de produtividade e segurança para pequenas e médias empresas.',
    'O Microsoft 365 Business Premium reúne os melhores aplicativos do Office e serviços de nuvem avançados com segurança abrangente que ajuda a proteger sua empresa contra ameaças avançadas. Inclui Intune e Azure Information Protection.',
    '{"Apps Incluso":"Word, Excel, PowerPoint, Outlook, Teams, SharePoint","Segurança":"Proteção contra ameaças avançadas, Gerenciamento de dispositivos","Cloud":"1TB OneDrive por usuário","Suporte":"Até 300 usuários"}',
    1, 4, id
FROM catalogo_categorias WHERE slug = 'software-cloud' LIMIT 1;

-- Storage NAS QNAP TS-h973AX
INSERT INTO catalogo_produtos (nome, descricao, descricao_longa, specs, ativo, ordem, categoria_id)
SELECT 
    'Storage NAS QNAP TS-h973AX QuTS hero',
    'NAS de 9 baias de alta performance com conectividade 10GbE e 2.5GbE.',
    'O TS-h973AX com QuTS hero oferece um hardware potente em um formato compacto, com processador AMD Ryzen V1000 e conectividade multi-Gigabit. Ideal para virtualização, backup de alta velocidade e edição de vídeo colaborativa.',
    '{"Processador":"AMD Ryzen V1500B quad-core 2.2 GHz","Memória":"8GB DDR4 ECC (exp. até 32GB)","Baias":"5x 3.5\"/2.5\" SATA + 4x 2.5\" U.2 NVMe/SATA","Rede":"1x 10GbE (10G/5G/2.5G/1G) + 2x 2.5GbE"}',
    1, 5, id
FROM catalogo_categorias WHERE slug = 'servidores-infra' LIMIT 1;
