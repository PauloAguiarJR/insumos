# 📦 Plugin Insumos para GLPI 11.0.6

Plugin completo para gerenciamento de insumos vinculados a chamados, com controle automático de estoque, rastreabilidade de movimentações e relatórios gerenciais.

---

## 📋 Funcionalidades

### 📦 Gestão de Insumos em Chamados
- ✅ Aba **"Insumos"** em cada chamado
- ✅ Seleção de insumos com visualização de estoque disponível
- ✅ Adição de insumos com validação de quantidade
- ✅ Estorno de insumos com retorno automático ao estoque
- ✅ Indicadores visuais de nível de estoque (🟢 verde / 🟡 amarelo / 🔴 vermelho)

### 📊 Histórico e Rastreabilidade
- ✅ Aba **"Saídas por chamado"** em cada insumo
- ✅ Código sequencial automático (MOV-000001, MOV-000002...)
- ✅ Histórico completo com tipo (Saída/Estorno) e status (Ativo/Estornado)
- ✅ Registro de técnico e requerente em cada movimentação
- ✅ Auditoria completa: estorno cria novo registro, não apaga o anterior

### 📈 Relatórios Gerenciais
- ✅ Menu **Gerência > Insumos**
- ✅ Filtros por período, insumo, técnico e requerente
- ✅ Tabs: Movimentações, Ranking de Insumos, Consumo por Técnico, Consumo por Requerente
- ✅ Dashboard com cards: Consumido Hoje, Consumido no Mês, Mais Utilizado
- ✅ Exportação **CSV** (separador `;` compatível com Excel)
- ✅ Exportação **PDF** com formatação profissional

### ⚙️ Configurações
- ✅ Limite de estoque baixo configurável
- ✅ Prefixo do código de movimentação personalizável
- ✅ Estorno automático ao excluir chamado (opcional)
- ✅ Integração com sistema de perfis do GLPI

---

## 📁 Estrutura do Plugin

```
insumos/
├── front/
│   ├── config.form.php              # Página de configurações
│   ├── consumable_movements.php     # Aba "Saídas por chamado"
│   ├── report.php                   # Relatórios gerenciais
│   └── ticket_consumables.php       # Aba "Insumos" no chamado
├── inc/
│   ├── config.class.php             # Classe de configuração
│   ├── display.class.php            # Classe de exibição das abas
│   ├── menu.class.php               # Classe do menu
│   ├── movement.class.php           # Classe principal (movimentações)
│   └── profile.class.php            # Classe de perfis
├── locales/
│   ├── pt_BR.mo                     # Tradução compilada
│   └── pt_BR.po                     # Tradução editável
├── public/
│   ├── css/
│   │   └── insumos.css              # Estilos do plugin
│   └── js/
│       └── insumos.js               # JavaScript do plugin
├── hook.php                         # Instalação/desinstalação
├── setup.php                        # Inicialização do plugin
└── README.md                        # Este arquivo
```

---

## 🔧 Requisitos

| Componente | Versão Mínima      |
|------------|--------------------|
| GLPI       | 11.0.6             |
| PHP        | 7.4                |
| MySQL      | 5.7 / MariaDB 10.2 |

---

## 🚀 Instalação

1. Copie a pasta `insumos` para `glpi/plugins/`
2. Acesse **Configurar > Plugins**
3. Localize **"Insumos"** e clique em **Instalar**
4. Após instalar, clique em **Ativar**

---

## ⚙️ Configuração

### Permissões
1. Acesse **Administração > Perfis**
2. Escolha um perfil e clique na aba **"Insumos"**
3. Configure as permissões:
   - **Movimentações**: Criar, Ler, Atualizar, Deletar
   - **Relatórios**: Leitura
   - **Configurações**: Leitura / Atualização

### Parâmetros
1. Acesse **Configurar > Geral > Configurações de Insumos**
2. Ajuste:
   - **Limite de estoque baixo**: Quantidade para alerta amarelo
   - **Habilitar notificações**: Ativar/desativar alertas
   - **Estorno automático**: Retornar insumos ao excluir chamado
   - **Prefixo do código**: Personalizar (padrão: MOV-)
   - **Próximo número**: Reiniciar contagem se necessário

---

## 📖 Uso

### Adicionar insumo a um chamado
1. Abra um chamado existente
2. Vá para a aba **📦 Insumos**
3. Selecione o insumo (mostra estoque disponível)
4. Informe a quantidade
5. Clique em **Adicionar**
6. O estoque será debitado automaticamente

### Estornar insumo
1. Na aba **📦 Insumos** do chamado, clique em **Estornar**
2. Confirme a ação
3. O insumo retorna ao estoque e um registro de estorno é criado

### Visualizar histórico de um insumo
1. Acesse **Ativos > Insumos**
2. Abra um insumo
3. Vá para a aba **📋 Saídas por chamado**
4. Use o filtro de período para buscar movimentações

### Relatórios
1. Acesse **Gerência > 📦 Insumos**
2. Use os filtros para refinar os dados
3. Navegue entre as tabs:
   - **Movimentações**: Lista detalhada
   - **Ranking de Insumos**: Mais utilizados
   - **Consumo por Técnico**: Por técnico
   - **Consumo por Requerente**: Por requerente
4. Exporte em **CSV** ou **PDF**

---

## 📊 Estrutura de Permissões

| Perfil | Movimentações | Relatórios | Configurações |
|--------|:------------:|:----------:|:-------------:|
| Super-Admin | Todas | Todas | Todas |
| Admin | Todas | Leitura | Leitura/Atualização |
| Técnico | Criar/Ler | - | - |

---

## 🎨 Cores e Indicadores

| Indicador | Cor | Significado |
|-----------|-----|-------------|
| Estoque adequado | 🟢 Verde | Acima do limite configurado |
| Estoque baixo | 🟡 Amarelo | Abaixo do limite configurado |
| Estoque zerado | 🔴 Vermelho | Sem itens disponíveis |
| Tipo: Saída | 🔴 Vermelho | Item saiu do estoque |
| Tipo: Estorno | 🟢 Verde | Item retornou ao estoque |
| Status: Ativo | 🟢 Badge verde | Movimentação ativa |
| Status: Estornado | ⚫ Badge cinza | Movimentação revertida |

---

## 🗃️ Banco de Dados

### `glpi_plugin_insumos_movements`

| Campo | Tipo | Descrição |
|-------|------|-----------|
| id | INT UNSIGNED | Chave primária |
| movement_code | VARCHAR(50) | Código sequencial (MOV-000001) |
| itemtype | VARCHAR(100) | Tipo do item (ConsumableItem) |
| items_id | INT UNSIGNED | ID do insumo |
| tickets_id | INT UNSIGNED | ID do chamado |
| quantity | DECIMAL(10,2) | Quantidade movimentada |
| movement_type | TINYINT | 1=Saída, 2=Estorno, 3=Entrada |
| status | TINYINT | 1=Ativo, 2=Estornado, 3=Cancelado |
| users_id | INT UNSIGNED | ID do técnico |
| entities_id | INT UNSIGNED | ID da entidade |
| date_creation | TIMESTAMP | Data de criação |
| date_mod | TIMESTAMP | Data de modificação |

### `glpi_plugin_insumos_configs`

| Campo | Tipo | Descrição |
|-------|------|-----------|
| id | INT UNSIGNED | Chave primária |
| low_stock_threshold | INT | Limite de estoque baixo |
| enable_notifications | TINYINT | Notificações ativas |
| auto_estorno_on_ticket_delete | TINYINT | Estorno automático |
| movement_code_prefix | VARCHAR(10) | Prefixo do código |
| movement_code_start | INT | Próximo número sequencial |

---

## 🔄 Ciclo de Vida de uma Movimentação

```
1. SAÍDA
   ├── Usuário adiciona insumo ao chamado
   ├── Estoque é debitado
   └── Registro MOV-0000XX (Tipo: Saída, Status: Ativo)

2. ESTORNO
   ├── Usuário clica em "Estornar"
   ├── Estoque é reposto
   ├── Registro original → Status: Estornado
   └── Novo registro MOV-0000YY (Tipo: Estorno, Status: Ativo)
```

---

## 🐛 Suporte

Para reportar bugs ou solicitar funcionalidades, entre em contato com o desenvolvedor.

---

## 📝 Licença

Este plugin é distribuído sob a licença **GPLv3+**.

Copyright © 2026 - Desenvolvido para GLPI 11.0.6