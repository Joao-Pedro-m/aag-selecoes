# AAG Seleções — Sistema de Gestão de Concursos Públicos

Protótipo funcional local para validação e apresentação acadêmica de Engenharia de Requisitos do estudo de caso **"AAG Seleções"** (CEUB, 2026), construído em **PHP 8.2+ puro (arquitetura limpa/modular), SQLite via PDO, Vanilla JS e Tailwind CSS via CDN**.

---

## Como Executar

### Opção 1 — Com Docker (Recomendado — Zero instalação de PHP local)

Basta possuir o **Docker** e o **Docker Compose** instalados (Windows, macOS ou Linux):

```bash
git clone https://github.com/Joao-Pedro-m/aag-selecoes.git
cd aag-selecoes
docker compose up -d --build
```

- Para parar os containers: `docker compose down`
- Para apagar totalmente o volume do banco SQLite e recriar do zero: `docker compose down -v && docker compose up -d`
- Caso a porta `8000` esteja ocupada na sua máquina, rode em outra porta com: `APP_PORT=8080 docker compose up -d`

### Opção 2 — Com PHP Local (Sem Docker)

Requisitos: PHP 8.2+ com extensão `pdo_sqlite` habilitada.

```bash
php -S localhost:8000 -t public
```

Na primeira execução (via Docker ou PHP local), o banco SQLite é criado e populado automaticamente com todo o cenário realista de demonstração.

---

## Estrutura Modular do Projeto

```text
aag-selecoes/
├── public/
│   ├── index.php                  # Front Controller e roteamento limpo
│   └── assets/
│       ├── css/app.css            # Identidade visual institucional e folha de impressão A4 (RNF05)
│       └── js/app.js              # Interações reativas em Vanilla JS (RN03, RF04, RF06, RN11, RNF05)
├── src/
│   ├── Config/Bootstrap.php       # Sessão PHP, fuso horário e autoloader PSR-4
│   ├── Controllers/AppController.php # Orquestração de ações POST, RBAC e dados das abas
│   ├── Database/
│   │   ├── Connection.php         # Singleton PDO SQLite + restauração de dados demo
│   │   └── Migrator.php           # Criação automática das 10 tabelas e seed realista
│   ├── Services/
│   │   ├── AuditService.php       # Trilha de auditoria imutável (RNF03)
│   │   ├── ExamService.php        # Motor de gabarito, correção parcial, recursos e classificação (RN03–RN11)
│   │   └── InscricaoService.php   # Cadastro com trava de prazo, número automático e lotação de sala (RN01, RN02, RF05)
│   └── Support/
│       ├── Auth.php               # Controle de acesso por perfil (RNF01) e simulador de fases/datas
│       ├── Flash.php              # Mensagens de feedback citando códigos RF/RN/RNF
│       └── Format.php             # Mascaramento de CPF (LGPD — RNF02), moeda, datas e idade
├── views/
│   ├── layout/                    # Navbar de demonstração, abas, tela de acesso negado e rodapé
│   └── tabs/                      # 7 módulos funcionais do sistema
└── storage/                       # Armazena database.sqlite gerado automaticamente
```

---

## Matriz de Rastreabilidade Implementada

| Código | Descrição do Requisito / Regra | Onde Testar |
| :--- | :--- | :--- |
| **RF01–RF03** | Cadastro de Editais, Cargos/Localidades e Provas | Aba `2. Editais, Cargos e Provas` |
| **RF04–RF05** | Inscrição de candidatos e alocação por capacidade de sala | Aba `3. Inscrições e Alocação` |
| **RF06** | Registro de presença/ausência, respostas objetivas e nota prática | Aba `4. Frequência e Respostas` |
| **RF07–RF08** | Gabarito oficial, correção parcial, recursos e resultado final | Aba `5. Gabarito, Correção e Recursos` |
| **RF09** | Portal do Candidato com consulta e emissão de comprovantes | Aba `6. Portal do Candidato` |
| **RF10** | Relatório financeiro consolidado de inscrições | Aba `7. Relatório Financeiro` |
| **RN01** | Bloqueio de cadastros administrativos após 5 dias do fim das inscrições | Simulador `Fase 2` + Aba `3` |
| **RN02** | Geração automática de inscrição no padrão `AAG-2026-0006` | Aba `3. Inscrições e Alocação` |
| **RN03** | Prova Prática armazena apenas nota final (sem questões nem gabarito) | Abas `2` e `4` |
| **RN04 / RN05** | Eliminação por mínimo da prova (60%) e mínimo geral do edital (50%) | Candidata D (`AAG-2026-0004`) |
| **RN06** | Desempate automático por maior idade na classificação final | Bruno (1988) vs. Amanda (1995) |
| **RN07** | Liberação de Cartão, Locais e Cand./Vaga após +7 dias das inscrições | Simulador `Fase 3` + Aba `6` |
| **RN08** | Liberação de Gabarito e Resultados após +1 dia da prova | Simulador `Fase 4` + Aba `6` |
| **RN09** | Separação de vagas Totais vs. PcD por cargo/localidade | Abas `1`, `2`, `3` e `6` |
| **RN10** | Gabarito oficial (A–E) restrito ao Supervisor de Seleção | Aba `5` |
| **RN11** | Recursos deferidos alteram gabarito ou anulam questão (ponto p/ todos) e recalculam notas | Aba `5` |
| **RNF01** | Controle de acesso e segregação de perfis via sessão PHP | Seletor de Perfil na barra superior |
| **RNF02** | Mascaramento de CPF em listagens públicas (conformidade LGPD) | Abas `1`, `3`, `4` e `6` |
| **RNF03** | Log de auditoria para alterações de gabarito, correção e recursos | Aba `5` (Trilha de Auditoria) |
| **RNF05** | Impressão limpa e padronizada em formato A4 (`window.print()`) | Aba `6. Portal do Candidato` |
| **RNF06** | Integração simulada com remessas/retornos do Banco do Brasil e Caixa | Aba `7. Relatório Financeiro` |
