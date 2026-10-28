# ERP Odontys

ERP para clínica odontológica. Multi-clínica: o admin da plataforma gerencia as clínicas
contratantes; cada clínica só enxerga os próprios dados. Os módulos de **Agenda** e
**Financeiro** são liberados por contrato, clínica a clínica.

> **Este arquivo é o mapa do projeto.** Sempre que o código mudar de forma relevante
> (schema, módulo novo, regra de negócio, decisão de arquitetura), atualize-o na mesma
> tarefa — é ele que mantém o contexto entre sessões.

## Stack

PHP 8.4 · Laravel 13 · Livewire 3 (+ Volt na autenticação) · Filament 4 (painel admin) ·
Tailwind · DomPDF (`barryvdh/laravel-dompdf`) · SQLite em dev
(`database/database.sqlite`) · Herd (`erp-odontys.test`).

---

## Os três níveis de acesso

`users.role` — enum `admin` | `clinic_admin` | `operator`.

| Papel | Onde entra | Enxerga |
|---|---|---|
| `admin` | Painel Filament (`/admin`) **e** o app | Todas as clínicas |
| `clinic_admin` | App | Só a própria clínica |
| `operator` | App | Só a própria clínica |

**Um usuário pertence a exatamente uma clínica** (`users.clinic_id`, nullable — admin não
tem clínica). Havia uma pivot `clinic_user` (muitos-para-muitos) que foi removida por não
refletir a realidade do produto.

Não existe cadastro público: a rota `/register` foi removida deliberadamente. Usuários são
provisionados pelo admin no Filament.

Pelo mesmo motivo, **autoexclusão de conta em `/profile` está desativada** (`abort(403)` no
`deleteUser`, não só o botão escondido). Quem cria o acesso é quem encerra. Sem isso o último
admin da plataforma podia se apagar e trancar todo mundo fora do `/admin` — trava que o
`UserResource` tem e que essa tela contornava.

---

## As duas travas de acesso (e por que são separadas)

### 1. Contrato ativo — `EnsureClinicSubscriptionIsActive`

`clinics.signature_status` (`active`/`expired`/`blocked`) + `clinics.expires_at`.
`Clinic::hasActiveSubscription()` decide; o middleware `subscription.active` protege todas
as rotas do app e redireciona para `/assinatura-bloqueada`.

**Detalhe crítico:** o middleware também está registrado como *persistent middleware* do
Livewire em `AppServiceProvider`. Sem isso, a checagem valeria só no carregamento da página —
ações do Livewire (`POST /livewire/update`) não passam pelos middlewares das rotas, e uma
clínica bloqueada continuaria gravando dados por uma aba já aberta. E como um middleware que
*retorna* redirect não interrompe o Livewire, ele usa `abort()` quando detecta o header
`X-Livewire`. Coberto por `SubscriptionBlocksLivewireActionsTest`.

### 2. Módulo contratado — `clinics.has_scheduling` / `has_financial`

Checado direto nos componentes: `abort_if(! $user->isAdmin() && ! $user->clinic?->has_financial, 403)`.
Também esconde os grupos correspondentes da sidebar.

Admin nunca é barrado por nenhuma das duas.

**Onde cada coisa mora** — a divisa não é óbvia e já foi movida uma vez:

| Módulo | O que inclui |
|---|---|
| `has_scheduling` | Agenda, Procedimentos **e todo o Estoque**: Produtos, Compras, Fornecedores, a receita de materiais e a baixa por consumo |
| `has_financial` | Orçamentos, Entradas, Saídas, Categorias, Dashboard, relatório PDF — **e a despesa gerada pela compra** |

Estoque ficou com a agenda porque é **operacional, não financeiro**: o material sai da
prateleira porque o atendimento aconteceu, não porque o dinheiro entrou — a mesma razão que
tirou a baixa de dentro do faturamento (ver `MaterialWriteOff`).

O detalhe que faz isso funcionar: **`Compras` é o único caminho pelo qual o estoque sobe**
(`current_stock` só é editável na criação do produto). Se Compras tivesse ficado no
financeiro, uma clínica só com agenda veria o saldo descer a cada atendimento sem nunca
conseguir repor — o módulo nasceria quebrado. Então a compra sempre registra a entrada, e o
que depende de `has_financial` é só o `Expense` (`Compras\Create::launchesExpense()`).
`expenses.product_purchase_id` é nullable, então compra sem despesa é estado previsto no
schema, não brecha.

Pacientes e prontuário não têm trava de módulo — são o núcleo do produto.

---

## Padrão de segurança (seguir em todo componente novo)

Toda propriedade pública de um componente Livewire é adulterável por request forjada, mesmo
que não exista input para ela na tela. O padrão aplicado em todo o app:

1. **Policy** por model (`admin || user.clinic_id === model.clinic_id`) — chamada em
   `mount()` **e** de novo na ação de gravar.
2. **`clinic_id` nunca vem do cliente para não-admin** — sempre `$user->clinic_id` (no
   create) ou `$model->clinic_id` (no update).
3. **Todo FK recebido é reconfirmado contra a clínica resolvida** antes de gravar
   (`Procedure::where('clinic_id', $clinicId)->where('id', $x)->exists()`).
4. **`#[Locked]`** em ids de registro (`$customerId`, `$scheduleId`…).
5. **Listas fechadas** para dado clínico — dente, face e status validados contra
   `App\Support\Dentition`, nunca string livre.

Distinção que importa: `abort()` é para adulteração; esquecimento do usuário é erro de
validação no campo. (Já erramos isso uma vez — paciente não selecionado derrubava a página
com 422 em vez de mostrar mensagem no campo.)

**Policy e trava de módulo são perguntas diferentes, e as duas precisam estar no `mount()`.**
A policy responde "esse registro é da minha clínica?"; a trava responde "essa clínica
contratou isso?". Uma varredura achou 4 telas de `Edit` com policy mas sem trava de módulo
(`Entradas`, `Saidas`, `CategoriasFinanceiras`, `Procedimentos`, além de `Produtos` e
`Fornecedores` já corrigidas antes): o `Index` barrava, mas a URL direta de edição passava.
Coberto por `SegurancaTest`.

**Componente Volt continua endereçável por `/livewire/update` mesmo sem estar em tela
nenhuma.** Tirar o botão da view não protege nada — a trava tem que ser `abort()` no método.

---

## Modelo de dados

Tudo que é da clínica tem `clinic_id`. Relações principais:

```
Clinic ──< User
       ──< Customer ──< PatientSchedule ──< ToothRecord
       │              ──< ToothRecord      ──o Revenue (1:1)
       │              ──< Revenue          ──o TreatmentPlanItem (1:1)
       │              ──< TreatmentPlan ──< TreatmentPlanItem
       │                               └──o Revenue (1:1)
       ──< Procedure ──< PatientSchedule
       │             ──< TreatmentPlanItem
       ──< Product ──< ProductPurchase ──o Expense (1:1)
       │            ──< ProductConsumption ──o PatientSchedule
       │            ──o Procedure (pivot procedure_product: a receita do procedimento)
       ──< Supplier ──< Expense
       ──< FinancialCategory ──< Revenue, Expense

Revenue ──< Installment >── Expense   (revenue_id / expense_id, exatamente um preenchido)
```

`leads` é a única tabela fora desse desenho: são contatos da landing pública, ainda sem
clínica. Quando o contrato fecha, o lead vira `Clinic` e guarda o vínculo em
`leads.clinic_id` (ver Painel Admin › Interesses).

### Vínculos 1:1 que travam duplicidade no banco

- `revenues.patient_schedule_id` — **unique**. Um agendamento só pode ser faturado uma vez.
- `expenses.product_purchase_id` — **unique**. Uma compra gera uma despesa só.
- `treatment_plans.revenue_id` — **unique**. Um orçamento aprovado gera uma entrada só.
- `customers (clinic_id, cpf_cnpj)` e `suppliers (clinic_id, cpf_cnpj)` — **unique por
  clínica**, não global. Já foi global, e isso dava 500 em produção quando a mesma pessoa era
  paciente em duas clínicas (e a mesma distribuidora atende várias); pior, a falha contava à
  clínica B que aquele CPF é paciente em outra. A validação usa o mesmo escopo
  (`Rule::unique(...)->where('clinic_id', …)`) — checar global na validação reabriria o
  vazamento, agora como mensagem explícita. Registros excluídos (SoftDeletes) continuam no
  índice, e a validação os enxerga.
- `treatment_plans (clinic_id, number)` — **unique**. O número que o paciente vê no documento
  é sequencial dentro da clínica; a unique faz uma corrida falhar alto em vez de duplicar.

### Parcelas

`Revenue` e `Expense` usam o trait `HasInstallments`; `installments` aponta pra um dos dois
via `revenue_id`/`expense_id`. Ver a seção de Parcelamento no módulo Financeiro.

### Regras embutidas nos models

- `Customer::isMinor()` — < 18 anos, exige responsável legal (`guardian_name/cpf/phone`).
- `Customer::suggestedDentition()` — qual arcada abrir no odontograma. **Não usa
  `isMinor()`**: "menor de 18" é o critério do responsável legal, não o da dentição — aos 16
  a permanente já está completa. A régua é decídua < 6 anos.
- `PatientSchedule::endsAt()` — fim = início + `duration_minutes` (não há coluna de fim,
  para não dessincronizar).
- `Expense::isOverdue()` — `pending` + `due_date` no passado. O status "Vencida" é calculado
  na hora, não persistido: não precisa de cron.
- `Product::isLowStock()` — `current_stock <= minimum_stock`.
- `Product::isNegativeStock()` — saldo abaixo de zero. Não é "acabou": é o consumo registrado
  tendo passado do cadastrado, ou seja, sistema e prateleira divergiram.

---

## Onde mora a lógica compartilhada

Antes de escrever regra nova, olhe aqui — o padrão do projeto é ter **uma** implementação de
cada conta, usada por todas as telas.

| Classe | Responsabilidade |
|---|---|
| `App\Support\InstallmentPlan` | gera o plano de parcelas (centavos, vencimento, entrada) |
| `App\Support\MonthlyReport` | todos os números do mês — dashboard **e** PDF |
| `App\Support\Dentition` | arcadas, faces, tipo de dente, status e rótulos (FDI) |
| `App\Support\Quantity` | formata quantidade decimal sem casa desnecessária |
| `App\Support\MaterialWriteOff` | baixa dos materiais ao **concluir** o atendimento; idempotente |
| `App\Models\Concerns\HasInstallments` | `installments()`, geração e `recalculateStatus()` — `Revenue` e `Expense` |
| `App\Livewire\Concerns\SearchesCustomers` | busca de paciente já limitada à clínica |
| `App\Livewire\Concerns\ManagesProcedureMaterials` | receita do procedimento; revalida os produtos contra a clínica e **soma duplicados** em vez de deixar o `sync()` sobrescrever |
| `App\Livewire\Concerns\ManagesTreatmentPlanItems` | itens do orçamento, pendências do odontograma e totais — compartilhado por Create e Edit |

---

## Módulos

### Pacientes — `/clientes`
Listagem + cadastro (wizard de 3 passos, com passo de responsável legal para menores) +
**prontuário** em `/clientes/{id}`.

#### Inativar, lixeira e restaurar

A listagem tem abas **Ativos / Inativos / Lixeira** e caixas de seleção com ações em lote.
**Só `clinic_admin` e admin** (`User::canManagePatients()`) veem as caixas e a aba Lixeira; o
`operator` vê e edita, mas não tira paciente de circulação. A trava é no servidor
(`abort_unless` + policy `deactivate`/`delete`/`restore`), não só na tela.

- **Inativo** (`is_active=false`) some da busca de paciente pra novo agendamento, orçamento e
  entrada (`SearchesCustomers`). O que já aponta pra ele continua funcionando.
- **Lixeira** é o `SoftDeletes` do `Customer`. `moveToTrash()` grava `deleted_by` (quem) além
  do `deleted_at` (quando) — em prontuário, "quem apagou?" é a primeira pergunta.
- **Não existe exclusão definitiva**, para ninguém: `CustomerPolicy::forceDelete` devolve
  `false`. O paciente carrega prontuário, e a Lei 13.787/2018 exige guardá-lo por no mínimo
  20 anos. "Esvaziar lixeira" transformaria um clique errado em descumprimento irreversível.
- **Paciente com atendimento marcado não vai pra lixeira** (`upcomingAppointments`): o horário
  continuaria ocupado na agenda apontando pra alguém que ninguém consegue mais selecionar. O
  resto do lote segue, e o aviso diz quem ficou de fora.
- Os `selecionados` vêm do navegador: `pacientesSelecionados()` refaz a query já limitada à
  clínica e passa cada registro pela policy. Id de outra clínica não volta da query.

**Efeito colateral que precisou ser resolvido junto:** soft delete esconde o paciente das
relações, e agenda, orçamento, PDF e entradas leem `->customer->name` direto. As relações
`customer()` de `PatientSchedule`, `Revenue`, `ToothRecord` e `TreatmentPlan` usam
`withTrashed()` — histórico continua mostrando de quem é. **Relação nova apontando pra
`Customer` precisa do mesmo `withTrashed()`**, senão quebra no primeiro paciente excluído.

O CPF de um paciente na lixeira continua no índice `(clinic_id, cpf_cnpj)`, por isso a
mensagem de CPF repetido no cadastro manda procurar em Inativos ou na Lixeira.

O prontuário é um componente pai (`Clientes\Prontuario`) com abas, cada uma um componente
Livewire próprio — trocar de aba não recarrega nem perde o estado das outras. Aba corrente
vai na URL (`?aba=`).

- **Dados** — o formulário de cadastro
- **Histórico Clínico** — tudo que aconteceu com o paciente, em ordem; abaixo
- **Odontograma** — abaixo
- **Orçamentos** — só aparece com `has_financial`; ver o módulo de Orçamento

#### Histórico Clínico: duas origens, uma linha do tempo

A aba lia só `PatientSchedule`, e o odontograma grava `ToothRecord` — **duas tabelas que não
se conversavam**. Quem atende sem passar pela agenda (o encaixe do dia a dia) marcava o dente
como tratado e não via nada no prontuário. Foi relato de dentista usando o sistema.

Nada liga uma coisa à outra no banco: `tooth_records.patient_schedule_id` não é preenchido
por ninguém. A junção é de leitura — `Historico::linhaDoTempo` concatena as duas coleções e
ordena por data, e cada item carrega o próprio `tipo` (`atendimento` ou `dente`) para a view
saber o que desenhar. **Não** virou tabela de eventos nem coluna nova: as duas origens já
guardam o que precisam, e uma terceira cópia só criaria divergência.

- **Só `status = 'done'` entra.** "A tratar" é plano, não procedimento feito — já tem lugar no
  próprio odontograma e no orçamento. No histórico, encheria o prontuário de idas e vindas de
  planejamento.
- **A data do registro do odontograma é `performed_at ?? created_at`.** Sem o fallback, um
  registro sem data de execução ordena como nulo e **some do fim da lista** — e some em
  silêncio, que é o pior jeito de um prontuário falhar.
- O cabeçalho conta as duas origens separadamente ("1 atendimento(s) · 1 no odontograma"):
  quem procura o que marcou no dente precisa saber que a tela olhou lá.

> Na view, `$registro = $evento['registro']` está na forma de **bloco** (`@php … @endphp`), e
> não inline. A forma inline com parênteses é casada pelo Blade como abertura do bloco
> `@php` que existe mais abaixo nesta mesma view, e tudo que estiver no meio — `@if`,
> `@continue`, `@endif` — sai **cru no HTML compilado**. O erro que aparece é de sintaxe PHP
> numa linha que não tem nada de errado.

### Odontograma
Registro **por face do dente** (vestibular, lingual, mesial, distal, oclusal/incisal),
notação FDI. `App\Support\Dentition` centraliza arcadas, faces, tipo do dente e rótulos —
usado pela view, pela validação e pelos testes.

**Decisão de arquitetura:** existia `customers.odontogram_state` (JSON), removido. Um JSON
guarda só o estado atual — não diz quem marcou, quando, nem por qual procedimento. Prontuário
é registro clínico, então cada mudança é uma linha nova em `tooth_records`, e o **estado
atual de uma face é o registro mais recente dela** (derivado em memória; são poucas dezenas
de linhas por paciente). O histórico vem de graça e aparece no painel lateral.

Cores: **vermelho = a tratar, azul = tratado** (convenção odontológica brasileira).
O componente `<x-tooth>` desenha silhueta anatômica (por tipo: incisivo/canino/pré-molar/
molar) + quadrado de faces clicável. A silhueta muda de cor conforme o dente tenha pendência,
para dar leitura rápida da arcada.

### Agenda — `/agendamentos`
Grade semanal, um profissional por vez, montada em Blade/Tailwind puro (sem lib de
calendário). Blocos posicionados por `top`/`height` proporcionais ao horário e duração.
Estado (semana, profissional) na URL via `#[Url]`.

**Conflito de horário** é validado na aplicação: ao salvar, procura agendamento do mesmo
profissional, no mesmo dia, com status ≠ `Cancelled`, cujo intervalo sobreponha.

**"Faturar e Finalizar"** — painel inline no Edit que, numa transação, cria a `Revenue` e
marca o agendamento como `Completed`. Valor pré-preenchido do procedimento mas editável
(pode haver desconto); categoria "Atendimento" criada automaticamente se não existir. Some
quando já faturado, e depois de faturado não se pode voltar o status para "em aberto".

Botão **"Emitir NF · Via GOV"** no topo é só um atalho externo pro portal gov.br
(`sso.acesso.gov.br`), sem integração nenhuma com o sistema — abre em nova aba, com
`rel="noopener"`.

`/procedimentos` — catálogo da clínica; `duration_minutes` pré-preenche a duração ao agendar,
e a lista de materiais define o que sai do estoque ao concluir (ver Financeiro › Baixa
automática de material).

A receita de materiais segue a mesma trava da tela (`has_scheduling`), porque estoque mora
com a agenda — ver "Onde cada coisa mora".

A trava vale **também no servidor**, por um motivo específico: se a clínica montou a receita
com o módulo ativo e depois perdeu o contrato, `sincronizarMateriais()` não pode rodar — um
`materiais: []` vindo de request forjada faria o `sync()` **apagar a receita em silêncio**.
Sem módulo, a receita fica intocável: nem lida, nem escrita.

### Financeiro — só com `has_financial`

#### Orçamento / plano de tratamento — `/orcamentos`

A peça que faltava no meio do fluxo do paciente: o dentista examinava, marcava as faces como
"a tratar" no odontograma, e o sistema não tinha mais nada até alguém criar um agendamento
solto e faturar no fim. O orçamento é **o que foi combinado com o paciente**, e liga os três
módulos: sai do odontograma, usa o catálogo de procedimentos com preço, e aprovado vira
entrada parcelada.

`treatment_plans` (o documento) + `treatment_plan_items` (as linhas).

**O preço congela no item.** `unit_price` é copiado de `procedure.base_price` no momento em
que o item entra, nunca lido por join — reajustar a tabela mês que vem não pode mudar um
orçamento já apresentado. Mesma lógica que fez o dinheiro morar na parcela. `procedure_id` é
`nullOnDelete` e `description` é copiada junto, então apagar o procedimento do catálogo não
evapora a linha. Itens avulsos (sem procedimento) são permitidos: nem tudo está no catálogo.

`items_total`, `discount_amount` e `total_amount` ficam **persistidos no pai**, recalculados
por `recalculateTotals()` quando os itens mudam — a listagem e o PDF leem um número só. O
desconto é validado contra a soma dos itens: desconto maior geraria `Revenue` negativa.

**"Vencido" é derivado**, não persistido: `draft` + `valid_until` no passado. Não precisa de
cron e não dessincroniza — a mesma escolha do `Expense::isOverdue()`. Por isso o filtro da
listagem traduz "vencido" em SQL em vez de existir como valor de `status` (que tem só
`draft`/`approved`/`rejected`).

**Aprovar gera a entrada; não gera os agendamentos.** Agendar exige profissional e horário, e
a agenda valida conflito — criar N agendamentos no chute produziria choque de horário ou uma
pilha de blocos errados. Cada item ganha um botão "Agendar" que abre o `Agendamentos\Create`
pré-preenchido (`?plan_item=`) e amarra `patient_schedule_id` no item ao salvar.

**A trava que importa: não faturar duas vezes.** Se o orçamento já gerou a `Revenue`, o
agendamento nascido dele não pode passar por "Faturar e Finalizar" — seriam duas entradas pro
mesmo dinheiro. `PatientSchedule::billedInTreatmentPlan()` responde isso e `canBill()` fica
falso; a tela mostra o orçamento de origem. Foi essa trava que obrigou a baixa de estoque a
sair do faturamento (ver Baixa automática de material).

Depois de aprovado, valores e itens ficam **somente leitura** — alterá-los reescreveria caixa
de parcela que pode já estar paga. O caminho é estornar e refazer, igual às Entradas.

**O odontograma alimenta o Create:** as faces `planned` do paciente aparecem como pendências
com checkbox, trazendo dente, face, procedimento e preço. Usa a mesma derivação da aba
(estado = registro mais recente da face), e some da lista quando a face já está no orçamento.

**PDF em `/orcamentos/{plan}.pdf`** — é o único artefato do sistema que sai da clínica na mão
do paciente: procedimentos com dente e valor, desconto, total, as parcelas (quando já
aprovado), validade e linha de assinatura. A clínica sai do próprio plano, sem parâmetro na
URL pra forjar.

Numeração **sequencial por clínica** (`number`), gerada dentro da transação de criação.

#### Parcelamento: o dinheiro mora na parcela, não no lançamento

**Toda entrada e toda saída tem parcelas** — à vista é 1 parcela. `installments` é a tabela
com o dado real: valor, vencimento, situação e data de quitação de cada uma.

O lançamento pai (`Revenue`/`Expense`) guarda só o que descreve o negócio: `total_amount`,
`installments_count`, `payment_plan`, `description`. Não tem mais `due_date`,
`payment_date` nem `installment_amount` — mantê-los nos dois lugares divergiria na primeira
edição. O `status` do pai é **derivado**: `recalculateStatus()` é chamado por model event
sempre que uma parcela muda, e ele só fica `paid` quando todas estiverem.

Por que não relação polimórfica: `installments` tem `revenue_id` e `expense_id` (nullable,
exatamente uma preenchida). Isso mantém `cascadeOnDelete` de verdade nos dois lados — parcela
órfã em módulo financeiro é dado corrompido silencioso — e deixa o fluxo de caixa sair numa
query só.

**`App\Support\InstallmentPlan`** gera o plano e é a única conta de parcelamento do sistema
(usada por Entradas, Saídas, faturamento de agendamento e compras). Duas regras não óbvias:
- **A sobra de centavos fecha na última parcela.** 100 em 3x = 33,33 + 33,33 + 33,34. Sem
  isso a soma não bate com o total e o relatório fecha errado por centavos.
- **Vencimento mensal não estoura o mês.** 31/01 + 1 mês vence 28/02, não 03/03
  (`addMonths()` do Carbon faria overflow).

**Entrada/sinal é opcional**: quando informada, vira a parcela 1 e o saldo se divide nas
demais. Em branco, é parcelamento simples — uma implementação cobre os dois casos.

No formulário, **"Forma de Pagamento" é um select À vista / Parcelado** que controla a tela:
à vista esconde nº de parcelas, entrada e prévia, e grava 1 parcela ignorando o que tivesse
sobrado nesses campos. `payment_plan` é derivado ("À vista" / "Parcelado em 12x"), por isso
não é editável no Edit.

**Entradas** e **Saídas** listam **parcelas**, não lançamentos, ordenadas por vencimento e
com "3/12" na linha — é a visão que responde "o que recebo/pago essa semana". Abrir a linha
leva ao lançamento, que mostra o conjunto e quanto já foi quitado.

Nos Edit, **valor e parcelamento não são editáveis**: alterá-los reescreveria histórico de
caixa de parcela já paga. O caminho para corrigir é estornar e lançar de novo.

As três datas seguem com significados distintos, agora na parcela:
- `due_date` **Vencimento** — quando precisa pagar
- `payment_date` **Pago em** — quando pagou de fato
- `created_at` **Lançado em** — quando registrou no sistema

Daí sai o status efetivo (Paga / Vencida / A Vencer), que é o filtro e o destaque central da
tela.

#### Receber uma parte: a parcela se divide

`App\Support\RecebimentoParcial`, trait `App\Livewire\Concerns\RegistraRecebimento` e o
componente `<x-painel-recebimento>`. O painel aparece em **duas telas**: no Edit da entrada
("Receber um valor") e no Edit do orçamento, abaixo de "Execução do tratamento"
("Receber do paciente").

A clínica lança o tratamento inteiro e o paciente paga conforme os procedimentos acontecem —
R$ 550 hoje (limpeza + duas restaurações) de um orçamento de R$ 1.600. Marcar parcela é
tudo-ou-nada, então não havia como registrar isso: ou cobrava 1.600, ou não registrava nada.

**Receber divide a parcela em vez de criar estado "parcialmente paga":**

```
antes    1 parcela de 1.600,00  (a vencer)
depois   1 parcela de   550,00  (paga, hoje)
         1 parcela de 1.050,00  (a vencer)
```

A escolha segue o princípio acima — o dinheiro mora na parcela, e a soma fecha com o total.
Dashboard, relatório em PDF, fluxo de caixa e as duas listagens **todos somam parcelas**; um
campo "valor recebido" obrigaria cada um deles a saber que parte de uma parcela conta e parte
não. Cinco lugares para divergir no primeiro ajuste. Dividindo, nenhum muda.

Detalhes que não são óbvios:

- **Consome da parcela mais antiga para a mais nova.** Quem paga por cima quita o que venceu
  antes, e é isso que faz "Vencida" sumir da tela.
- **A parcela paga herda o vencimento da original**, não a data de hoje. Vencimento é quando
  *era para* pagar; trocar pela data do pagamento jogaria o valor para o mês errado no
  histórico por vencimento do dashboard.
- **As parcelas são renumeradas** depois da divisão, senão a listagem mostra duas "1/1" —
  `number` e `total` são colunas, não contagem na hora. No empate de vencimento (que é o caso
  normal, já que as duas metades herdam a data), a **quitada vem primeiro**: por id, ficava
  "1/2 em aberto, 2/2 paga", que se lê ao contrário do que aconteceu.
- Receber acima do saldo é recusado — é o erro que estraga a conta.

##### Conta aberta não é parcelamento

"À vista" com duas parcelas é informação errada, mas **"Parcelado em 2x" também**: o paciente
não combinou parcelamento nenhum, e o número crescia a cada visita — `Parcelado em 4x` depois
de quatro recebimentos. O campo aparece na listagem **e no PDF do orçamento**, sob "Condições
de pagamento", então era uma condição inventada reescrevendo o que o paciente levou para
casa.

Conta aberta tem nome próprio: **`Revenue::CONDICAO_CONFORME_TRATAMENTO`**
(*"Conforme o tratamento"*), fixo, que não cresce. A contagem de recebimentos é **derivada na
exibição** (`paidInstallmentsCount()`), nunca gravada no rótulo — condição de pagamento é o
que foi acertado, não um contador.

**Parcelamento combinado mantém o rótulo dele.** Receber um valor quebrado no meio de um 3x
acertado não desfaz o acordo. A distinção é feita **antes** de dividir — depois as duas
situações ficam idênticas (várias parcelas de valores diferentes):

```php
$contaAberta = $revenue->isContaAberta() || $revenue->installments()->count() === 1;
```

##### Por que o painel mora em duas telas

A dentista trabalha no **orçamento**: é ali que ela vê o que foi feito. Com o recebimento só
no Financeiro, o caminho era orçamento → "Ver parcelas" → "Registrar recebimento" — dois
cliques atrás de um link que não diz "receber". Pagamento que exige procurar não é
registrado, e aí o saldo na tela não é o saldo real.

Daí o trait + componente Blade em vez de duas implementações: é conta de dinheiro, e duas
cópias divergem no primeiro ajuste. O componente que usa o painel expõe
`revenueDoRecebimento()`; **orçamento não aprovado devolve `null` e o trait aborta com 404** —
sem aprovação não há entrada, e receber criaria dinheiro sem lançamento no caixa. A trava
está no método, não na view: método de componente Livewire é endereçável mesmo escondido.

#### Os procedimentos quitados — `treatment_plan_items.paid_installment_id`

Quando a entrada veio de um orçamento, a tela de receber lista os procedimentos **ainda não
pagos** com caixa de seleção, e o valor se soma sozinho: é assim que a clínica chega no
número ("fiz isso hoje, recebi isso").

O vínculo não é enfeite. Sem ele a tela ofereceria os mesmos procedimentos na visita
seguinte, e **cobrar duas vezes a mesma restauração** é o erro mais fácil de cometer aqui e o
mais constrangedor de descobrir.

- Aponta para a **parcela**, não para a entrada: é a parcela que carrega data e valor do que
  entrou.
- `nullOnDelete` — estornar o recebimento devolve o item para a lista de "a receber" em vez
  de apagar a linha, que é documento do que foi combinado com o paciente.
- **Fora do `fillable`**: é vínculo de dinheiro, não campo de formulário. Os ids vêm do
  navegador e são reconferidos contra os itens em aberto *daquele* orçamento antes de gravar.
- Marcar procedimento é **opcional**: dá para receber um valor avulso (o paciente deixou
  R$ 500 por conta) sem quitar item nenhum.

**Compras** (`ProductPurchase`) — uma ação só: registra a compra, soma no estoque **e** lança
a saída financeira, tudo em transação. Sem `Edit` de propósito: compra lançada é histórico,
editar quantidade mexeria em estoque retroativamente.

A tela pertence ao **Estoque** (`has_scheduling`), não ao Financeiro: sem `has_financial` ela
registra a entrada e para por aí, sem `Expense`, sem campos de vencimento/pagamento na tela.
É o que permite uma clínica só com agenda repor material — ver "Onde cada coisa mora".

**Produtos** — `current_stock` só é editável na criação (estoque inicial); depois muda por
compra (entrada) ou consumo (saída), para manter o rastro.

#### Estoque: quantidade é decimal, não inteiro

`products.current_stock`/`minimum_stock`, `product_consumptions.quantity`,
`product_purchases.quantity` e `procedure_product.quantity` são `decimal(12,3)`.

O motivo: `products.unit` sempre permitiu kg/ml/cx. Comprar 3 kg de algodão e consumir 0,8 kg
numa sessão com estoque inteiro truncaria 200 g silenciosamente — o pior tipo de erro, porque
não avisa. Três casas cobrem grama e mililitro.

`App\Support\Quantity::format()` exibe sem casa decimal desnecessária (3 un, 0,8 kg, 2,25 cx).

#### Baixa automática de material — dispara por *concluir*, não por faturar

Cada procedimento tem uma **receita** — quais materiais consome e quanto de cada (pivot
`procedure_product`, editável no cadastro de Procedimentos). Ao **concluir** um atendimento,
os materiais viram `ProductConsumption` e saem do `current_stock`.

A regra vive em **`App\Support\MaterialWriteOff::forSchedule()`**. Isso já morou dentro de
"Faturar e Finalizar", o que amarrava estoque a caixa — coisas diferentes: o material sai da
prateleira porque **o atendimento aconteceu**, não porque o dinheiro entrou. A diferença ficou
visível com o orçamento: um atendimento pago dentro de um orçamento aprovado é concluído sem
faturar, e o material precisa sair do mesmo jeito.

Faturar continua concluindo, então nada mudou nesse caminho; o que mudou é que "Concluir sem
faturar" também dá baixa. A função é **idempotente** (não faz nada se o agendamento já tem
consumo registrado) — sem isso os dois caminhos baixariam duas vezes o mesmo material.

**Estoque insuficiente não bloqueia o faturamento.** O atendimento já aconteceu e o material já
foi usado — travar aqui transformaria cadastro desatualizado em bloqueio de caixa. O saldo pode
ficar negativo, e é isso que sinaliza a divergência: a listagem de Produtos mostra "Conferir
contagem" em vermelho, distinto de "Estoque baixo".

`product_consumptions` guarda `patient_schedule_id` e `procedure_id` — sem isso não dá pra
responder "de onde saiu esse material?", que é a pergunta que sempre aparece quando o número
não bate com a prateleira.

O painel de faturamento lista o que vai sair e quanto resta de cada item antes de confirmar.

Na listagem de Procedimentos, a coluna **Materiais** mostra a contagem (`withCount`, pra não
carregar a receita de toda linha) e abre uma pré-visualização com consumo, estoque atual e
**para quantos atendimentos o estoque ainda dá** — que é a leitura que o profissional
realmente faz, em vez de deixá-lo dividir de cabeça.

**Fornecedores**, **Categorias Financeiras** (tipo `revenue`/`expense`, compartilhadas).

### Dashboard — `/dashboard`
Cards do mês (Entradas/Saídas por `payment_date`) + saldo em aberto (a receber / a pagar,
sem recorte de período, porque é saldo acumulado). Gráficos de pizza por categoria em
`conic-gradient` CSS puro, sem lib. Seletor de mês controla cards, gráficos e histórico.

**Os números vêm de `App\Support\MonthlyReport`**, não do componente. É a mesma classe que
alimenta o PDF — se os cálculos morassem nos dois lugares, divergiriam na primeira mudança.

Tudo ali soma **parcelas**, não lançamentos: uma venda de R$ 1.200 em 12x entra como R$ 100
no mês, não R$ 1.200 de uma vez. O "Histórico de Movimentação" é por **vencimento** (o que
entra e sai no mês), não por data de lançamento.

### Relatório em PDF — `/dashboard/relatorio.pdf`
`MonthlyReportPdfController` + view `pdf/relatorio-mensal`. Respeita o mês do filtro do
dashboard (`?month=`); `?clinic=` só é honrado para admin.

**DomPDF renderiza CSS 2.1**: sem flexbox, sem grid, sem `conic-gradient`. Layout em
`<table>`, e as pizzas do dashboard viram barras proporcionais — que num relatório impresso
comparam melhor que fatias. Rodapé repetido com `position: fixed`. Fonte `DejaVu Sans`
(embutida, por causa dos acentos — é o que faz o arquivo passar de 800 KB, é normal).

O relatório abre com **Resultado do mês** (entradas − saídas), que é o número que responde
"o mês fechou bem?", e cada bloco tem uma nota curta dizendo o que aquele valor significa.

### Landing pública — `/`
`welcome.blade.php`, sem Livewire (é página estática com um pouco de JS). Antes a raiz
redirecionava direto pro login e a landing não tinha rota — ninguém a via.

O formulário de interesse grava em `leads` via `LeadController`; a rota `POST /leads` que o
modal já chamava também não existia (dava 404 e o contato se perdia).

Decisões de design (direção **editorial**, não "SaaS template"): sem gradiente de fundo,
glow, blob ou malha texturizada — a estrutura vem de tipografia, espaço em branco e fios de
1px. **Cantos retos e sem sombra**: o que separa uma seção da outra é uma régua fina, não uma
caixa elevada. Nada levita no hover; só a cor muda.

Playfair Display em itálico é a assinatura da marca, usada só em dois destaques (hero e
Financeiro). Rótulos de seção em caixa alta pequena e muito espaçada, alinhados numa coluna
lateral. As listas de módulos e planos são divididas por fio, não por cartão.

O carrossel usa **screenshots reais do sistema** com abas sublinhadas (não dots nem pílulas),
autoplay que para no hover e swipe no mobile. O estado ativo da aba mora só no
`aria-selected`, e o CSS deriva a aparência dali — assim a marcação acessível e o visual não
podem divergir. A moldura da tela não imita navegador (sem os três pontinhos): a tela do
sistema é o assunto.

**O texto tem que descrever o que o sistema faz de verdade.** A versão anterior prometia
lembretes automáticos, geração de contratos e orçamentos — nada disso existia. Ao mudar
funcionalidade, revisar essa página.

> **Pendência:** o orçamento/plano de tratamento **passou a existir** (com PDF para o
> paciente), e a landing ainda não fala dele. É conteúdo legítimo para a página agora.
> Lembretes automáticos e contratos seguem não existindo.

### Painel Admin (Filament) — `/admin`
`ClinicsResource` (contrato, vencimento, módulos, equipe da clínica) e `UserResource`
(gestão de usuários e admins da plataforma, com trava contra auto-exclusão e contra remover
o último admin).

#### Interesses — `LeadResource`

O funil comercial: o que chega do formulário da landing. `leads` ganhou `status`
(`new`/`contacted`/`converted`/`discarded`), `notes`, `contacted_at` e `clinic_id`, porque
**uma lista sem estado não é atendível** — sem saber quem já foi contatado, o mesmo
interessado é cobrado duas vezes ou nenhuma.

- **Contador no menu** com os novos ainda não atendidos. É o que faz o admin *notar* que
  chegou alguém; sem ele a tela só serve pra quem lembrou de abrir, e o lead esfria.
- **Abas** (A atender / Convertidos / Descartados / Todos) recortam a visão. O filtro de
  situação **não tem `default`** de propósito: somado às abas, ele faria um lead marcado como
  "em contato" sumir da aba "A atender", que é justamente onde precisa aparecer.
- O contato em si é **somente leitura** no formulário — quem digitou foi o interessado, e
  reescrever apaga a origem. O que se edita é o acompanhamento (situação e anotações).
- Sem `Create`: lead nasce do formulário público.

**"Fechar contrato"** leva pro cadastro de clínica com `?lead=`, já com o nome preenchido —
não cria a clínica sozinho porque CNPJ e endereço são obrigatórios e o lead não os tem.
`CreateClinics::afterCreate()` marca o lead como convertido e grava `clinic_id`. Reabrir o
link de um lead já convertido redireciona pra clínica existente em vez de criar uma segunda.
O `leadId` viaja como **id, não como model**: entre o `mount()` e o `create()` há uma nova
request do Livewire, e o objeto se perderia.

Lead convertido não pode ser apagado (nem em massa): é o registro de onde veio um contrato.

`Clinic` usa **SoftDeletes** — sem isso, o botão Delete apagaria em cascata todo o histórico
da clínica (clientes, agendamentos, financeiro), porque todas as FKs são `cascadeOnDelete`.

---

## Convenções de UI

- Cards brancos, `rounded-xl`, `border-gray-100`, acento azul. Cor só onde tem significado
  (verde/vermelho para dinheiro, status). Sem gradiente, sem sombra pesada.
- Números com `tabular-nums`.
- Páginas dedicadas em vez de modal (o odontograma usa painel lateral fixo, para não tapar a
  arcada).
- **Menu lateral vira gaveta abaixo de 1024px (`lg`)**: três traços na topbar abrem, tocar
  fora / Esc / tocar num link fecha. Estado só no Alpine (`menuAberto`), sem ida ao servidor.
  O conteúdo usa `lg:ml-64` — sem o `lg:` o celular ficava com ~120px úteis. A gaveta abre
  pelo atributo `data-aberto` + `data-[aberto=true]:translate-x-0`, não trocando classes pelo
  Alpine: no Tailwind 3 duas classes base de `translate` no mesmo elemento disputam pela
  ordem do CSS, enquanto classe com variante sempre vence. `[x-cloak]` está no `app.css`.
- Classe Tailwind nova só existe depois do `npm run build` — em produção, o `deploy.sh` faz.
- Rótulos em português; nomes de rota e código em português quando é domínio
  (`clientes.index`, `Saidas\Create`).

---

## Testes

`php artisan test` — SQLite em memória. Cobrem o que mais importa: as travas de acesso.

| Arquivo | Cobre |
|---|---|
| `ClinicSubscriptionAccessTest` | contrato bloqueado/vencido, módulo não contratado, usuário sem clínica |
| `SubscriptionBlocksLivewireActionsTest` | clínica bloqueada não grava via Livewire com aba aberta |
| `ProntuarioTest` | odontograma: registro, histórico preservado, isolamento por clínica, validações, dentição sugerida |
| `RelatorioPdfTest` | PDF gera, `?clinic=` forjado não vaza outra clínica, módulo/contrato barram, mês inválido recusado |
| `ParcelamentoTest` | soma das parcelas fecha com o total, entrada, vencimento sem overflow de mês, status derivado, fluxo de caixa mês a mês, isolamento por clínica |
| `LandingPageTest` | landing responde na raiz, atalho muda para logado, formulário de lead grava e valida |
| `ConsumoDeEstoqueTest` | baixa ao concluir **e** ao faturar (uma vez só), unidade fracionada (3 kg − 0,8 kg), rastro do consumo, estoque insuficiente não bloqueia, material de outra clínica recusado, atendimento de orçamento não refatura, **estoque liberado por `has_scheduling` e compra sem financeiro repondo sem gerar despesa** |
| `InteressesAdminTest` | funil de leads no admin: listagem, marcar contato, descartar/reabrir, fechar contrato criando a clínica e amarrando o lead, lead convertido não gera segunda clínica, formulário público não forja `status`, usuário de clínica não acessa |
| `PacientesLixeiraTest` | lixeira com autor, restaurar, exclusão definitiva negada pra todos, atendimento marcado bloqueia (e o resto do lote segue), inativar/reativar, inativo fora da busca de agendamento, operador barrado no servidor e sem aba Lixeira, id de outra clínica ignorado, agenda abre com paciente na lixeira |
| `CadastroPacienteTest` | os dois 500 de produção: CEP com máscara gravado só com dígitos, e CPF único **por clínica** (mesmo paciente em duas clínicas, repetido na mesma clínica vira erro no campo, excluído continua barrado, save revalida e volta ao passo 1, fornecedor compartilhado); CEP/UF inválidos, ano de nascimento absurdo ou no futuro |
| `SegurancaTest` | trava de módulo nas telas de Edit (não só policy), autoexclusão de conta barrada, limite no formulário público de leads, painel Filament recusa usuário de clínica, perfil não escala para admin, prontuário de outra clínica barrado em todas as abas |
| `RecebimentoParcialTest` | receber parte do total: a parcela se divide e o saldo desce, a soma das parcelas continua fechando com o total, quitação consumindo da mais antiga, valor acima do saldo e valor zero recusados, renumeração com a paga na frente, vencimento original preservado; o rótulo — conta aberta virando "Conforme o tratamento", não crescendo a cada recebimento, e parcelamento combinado mantendo o que foi combinado; pelos procedimentos — marcar soma o valor e os quita, item já pago não reaparece, recebimento avulso sem marcar nada, erro no campo em vez de exceção, entrada de outra clínica recusada; e pela tela do orçamento — receber por lá, as duas telas abatendo o mesmo saldo, orçamento não aprovado dando 404 e orçamento de outra clínica recusado |
| `HistoricoClinicoTest` | o histórico lendo as duas origens: procedimento do odontograma aparecendo (inclusive pelo fluxo real, marcando no componente), "a tratar" ficando de fora, atendimento e dente na mesma ordem cronológica, registro sem `performed_at` não sumindo, paciente de outra clínica barrado e dente de outro paciente fora da lista |
| `OrcamentoTest` | totais e desconto, preço congelado contra reajuste no catálogo, aprovação gerando entrada parcelada que fecha com o total, aprovação dupla barrada, vencimento derivado, pendências do odontograma virando itens, dente/procedimento de outra clínica recusados, PDF, numeração por clínica |

Factories: `ClinicFactory` (com estados `blocked`, `expired`, `withoutFinancial`),
`CustomerFactory` (com `minor()`), `UserFactory`.

Ao testar interação Livewire que dependa de estado do banco alterado no meio do teste, use
`actingAs($user->fresh())` — a instância reusada carrega relações em cache e esconde a
mudança.

---

## Armadilhas já encontradas (não repetir)

- **`@php(...)` inline numa view que também tem um bloco `@php … @endphp`.** O Blade casa a
  forma inline como **abertura** do bloco que está mais abaixo e engole tudo no meio: `@if`,
  `@continue` e `@endif` saem crus no HTML compilado, e o erro é "syntax error" numa linha
  correta. Numa view com bloco, use só a forma de bloco. E o Blade extrai os blocos **antes**
  de remover comentários, então nem dentro de `{{-- --}}` pode aparecer um `@php(` literal —
  foi assim que o erro voltou depois de corrigido. Aconteceu em
  `livewire/clientes/prontuario/historico.blade.php`.
- **Colunas NOT NULL vs formulário opcional** — `customers`, `suppliers` e
  `product_purchases` tinham campos obrigatórios no banco que a tela tratava como opcionais.
  Ao criar formulário, conferir a migration.
- **SQLite ignora o tamanho do `varchar`; o MySQL de produção não.** `zip_code` é
  `varchar(8)` e o formulário manda o CEP com máscara (`59633-760`, 9 caracteres): passava
  em dev e nos testes, e em produção dava 500 com "Data too long for column". Corrigido na
  raiz com `NormalizesZipCode` (Customer, Supplier, Clinic gravam só dígitos). Ao criar
  campo com máscara ou coluna com tamanho (`state` é `varchar(2)`), valide o tamanho **e**
  teste o valor gravado — o teste não vai quebrar sozinho, porque roda em SQLite.
- **Índice unique no banco sem regra `unique` na validação = 500.** O banco barra, mas com
  exceção, não com mensagem no campo. Toda restrição de unicidade precisa da regra
  equivalente no formulário, **com o mesmo escopo** do índice. Em multi-clínica, unicidade
  quase sempre é por `clinic_id`.
- **Campo sem validação entra do jeito que vier.** `birth_date` não era validado e chegou
  `0004-12-16` em produção — idade de 2 mil anos, passo de responsável legal pulado. Agora
  `after:1900-01-01|before_or_equal:today`.
- **Livewire perde contexto em `/livewire/update`** — o que depender de middleware de rota
  precisa de `Livewire::addPersistentMiddleware`.
- **Select que alimenta outra lista precisa de `wire:model.live`.** Com `wire:model` puro não
  há re-render, então a lista dependente nunca carrega. Foi o que quebrou os materiais no
  Create de Procedimentos para o admin: sem `.live` no `clinic_id`, escolher a clínica não
  fazia nada e a receita só aparecia depois de salvar e reabrir no Edit (onde a clínica já
  vem preenchida). Ao trocar a clínica, **limpe as listas dependentes** — deixá-las com dados
  da clínica anterior faz o `sync()` descartá-los em silêncio no save.
- **"Lista vazia" e "filtro não escolhido" são estados diferentes.** Dizer "nenhum produto
  cadastrado" quando o que falta é escolher a clínica manda o usuário cadastrar um produto
  que já existe. Vale para qualquer tela onde o admin escolhe a clínica no formulário.
- **Implicit route binding não funciona com componente Livewire** sem type-hint no `mount()`.
- **`route()` sem parâmetro obrigatório** quebra em página que renderiza a sidebar.
- **Divisão exata em PHP devolve `int`** (`60000/100 === 600`, não `600.0`). Em cálculo
  monetário, faça o cast explícito — senão o array sai com tipos misturados.
- **Config cacheada quebra a suíte de testes de um jeito enganoso.** Se
  `bootstrap/cache/config.php` existir, o `APP_ENV=testing` do `phpunit.xml` é ignorado: o
  CSRF volta a valer (erros 419) e as macros de teste do Livewire somem
  (`assertSeeLivewire does not exist`). Parece regressão no código e não é —
  `php artisan optimize:clear` resolve. Suspeite disso quando falharem testes que você não
  tocou, principalmente os de autenticação e de formulário.
- **`@php use ... @endphp` dentro de `@if` quebra o Blade** ("unexpected token use, expecting
  elseif"): o `use` tem que ficar no topo do arquivo compilado. Dentro de bloco condicional,
  referencie a classe pelo nome completo.
- Imports mortos de um trait `BelongsToClinic` que nunca existiu já foram limpos.

## Antes de subir para produção

`AppServiceProvider::hardenProduction()` já força duas coisas quando `APP_ENV=production`:

- **quebra o boot se `APP_DEBUG=true`** — em produção isso transforma qualquer exceção numa
  página com stack trace, trecho de código e conteúdo do `.env`, credenciais do banco
  inclusive. É o vazamento mais fácil de causar e o mais caro aqui, porque o banco tem
  prontuário;
- **`URL::forceScheme('https')`** — sem isso um link `http://` gerado em qualquer canto faz o
  navegador mandar o cookie de sessão em texto claro.

O que ainda depende de configuração no servidor, e o código não tem como garantir:

- `SESSION_ENCRYPT=true` (a sessão fica no banco; sem isso o conteúdo dela é legível por
  quem ler a tabela)
- `APP_URL` com o domínio real em https
- **`APP_ENV=production`** — é ele que liga o `hardenProduction()`. Com `APP_ENV=local` a
  trava do `APP_DEBUG` simplesmente não roda. Já aconteceu: um erro de cadastro em produção
  mostrou para a usuária a página de debug inteira, com nome do banco, host e os dados do
  paciente (nome, CPF, telefone, endereço) no SQL
- backup do MySQL (o `deploy.sh` já faz antes de migrar)
- HTTPS obrigatório no servidor web, e `public/` como docroot (nunca a raiz do projeto, que
  exporia `.env`)

## Deploy (Hostinger + MySQL, via SSH)

`./deploy.sh` na raiz do projeto no servidor. **`git pull` sozinho não basta**, e é o erro
mais fácil de cometer aqui, porque funciona até o dia em que não funciona:

| Fora do git | O que quebra sem o passo extra |
|---|---|
| `/vendor` | pacote novo do Composer → classe não encontrada |
| `/public/build` | CSS/JS do Vite → layout desatualizado ou quebrado |
| migrations | `git pull` não roda `migrate` → tabela nova não existe, 500 |

O script faz, nesta ordem: **backup do MySQL** (antes de qualquer migration — o banco tem
prontuário), guarda o commit atual como ponto de volta, `php artisan down`, pull,
`composer install --no-dev`, build dos assets, `migrate --force`, limpa e refaz os caches
(Laravel e Filament), `php artisan up`. Qualquer passo que falhe interrompe o deploy e
devolve o site ao ar, imprimindo o comando de rollback.

**Rollback é assimétrico**: `git reset --hard <commit>` volta o código, mas migration
aplicada não volta sozinha. Migration destrutiva (drop de coluna/tabela) exige restaurar o
dump — por isso o backup é o primeiro passo, não o último.

### Primeiro acesso em produção

```bash
php artisan odontys:criar-admin
```

**Nunca `db:seed` em produção.** O `DatabaseSeeder` é ferramenta de desenvolvimento: cria um
admin com senha trivial, e admin da plataforma enxerga todas as clínicas e todos os
prontuários. Ele agora lança exceção se `APP_ENV=production`.

Além disso, seeder depende de `fake()`, que vem do `fakerphp/faker` em **require-dev** — num
servidor instalado com `composer install --no-dev` a função nem existe, e o erro que aparece
(`Call to undefined function Database\Factories\fake()`) não deixa óbvio que o problema real
é estar usando a ferramenta errada.

`odontys:criar-admin` pede a senha interativamente (nunca como argumento de linha de comando,
que ficaria no `~/.bash_history` e apareceria no `ps`), exige 12 caracteres e confirmação, e
cria o usuário com `role=admin` e `clinic_id=null`.

## Comandos

```bash
php artisan migrate
php artisan test
```
