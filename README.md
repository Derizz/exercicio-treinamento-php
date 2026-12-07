# Exercícios de Treinamento — PHP (Dias 1 a 3)

Repositório com os exercícios práticos de treinamento em PHP (executados em ambiente local via Apache/XAMPP e versionados com Git), baseados nos conteúdos dos Dias 1, 2 e 3 da apostila de PHP[cite: 1].

## Estrutura do Repositório

O projeto é organizado por exercício, cada um com seu script principal, documentação (`LEIAME.txt`) e arquivos auxiliares exigidos pelo enunciado[cite: 1]:

### Dia 3 (Exercícios 6 a 8)
- `ex06-vendas/` — Relatório de vendas com funções de array (`array_map`, `array_filter`, `array_column`, `array_sum`, `array_unique`, `array_slice`, `array_count_values`, `usort` com `<=>`), agrupamento com `foreach`, paginação, casos com listas vazias/extremos e laboratório de chaves (`vendas.php` e `LEIAME.txt`)[cite: 1].
- `ex07-contatos/` — Importador de contatos a partir de texto colado (`preg_split('/\R/')`, `explode`, funções `mb_`, normalização com partículas, validação de e-mail/telefone, detecção de duplicados e busca/ordenação sem acentos) (`contatos.php` e `LEIAME.txt`)[cite: 1].
- `ex08-conciliacao/` — Conciliação de estoque entre sistema e contagem física com tratamento de chaves numéricas/zeros à esquerda, `array_key_exists` vs. `isset`, operador `+` vs. `array_merge`, `ksort(..., SORT_STRING)`, `strcmp` e laboratório de chaves (`conciliacao.php` e `LEIAME.txt`)[cite: 1].

### Dias 1 e 2 (Exercícios 1 a 5)
- `ex01-orcamento/` — Página de orçamento de pedido com variáveis, constantes, cálculos monetários em centavos inteiros, formatação em reais e laboratório de números.
- `ex02-detetive/` — Diagnóstico e correção de 11 defeitos (`bugs.php` intacto, `corrigido.php`, `defeitos.txt` e `LEIAME.txt`) abrangendo sintaxe, avisos/erros fatais, lógica e segurança.
- `ex03-frete/` — Cálculo de frete por peso, região, valor do pedido e entrega expressa (`if`/`elseif`, `match`, tipos estritos, retorno antecipado, bateria de testes e simulador).
- `ex04-relatorio/` — Relatório de estoque e catálogo de produtos usando laços (`for`, `while`, `foreach`, `break`, `continue`), acumuladores, casos extremos e simulações de reposição e descontos.
- `ex05-cpf/` — Validação formal e formatação/mascaramento de CPF com normalização, verificação de dígitos repetidos, cálculo dos dígitos verificadores e bateria de testes.

## Como Executar Localmente

1. Coloque ou mantenha a pasta do projeto dentro do diretório público do servidor local (por exemplo, `C:\xampp\htdocs\exercicios` ou conforme configurado no Apache/XAMPP).
2. Inicie o Apache no painel do XAMPP[cite: 1].
3. Acesse os arquivos no navegador via `http://localhost/...` apontando para a pasta do respectivo exercício:
   - `ex06-vendas/vendas.php`[cite: 1]
   - `ex07-contatos/contatos.php`[cite: 1]
   - `ex08-conciliacao/conciliacao.php`[cite: 1]
   - `ex01-orcamento/orcamento.php`
   - `ex02-detetive/corrigido.php`
   - `ex03-frete/frete.php`
   - `ex04-relatorio/relatorio.php`
   - `ex05-cpf/cpf.php`

## Diretrizes e Boas Práticas Aplicadas

- Uso de `declare(strict_types=1);` nos arquivos aplicáveis e exibição de erros habilitada em ambiente de desenvolvimento, sem avisos na tela[cite: 1].
- Separação entre lógica/retorno de funções e saída/exibição HTML, sem `echo` dentro de funções e sem alterar parâmetros ou listas originais[cite: 1].
- Escape de saída com função de escape (`htmlspecialchars` com `ENT_QUOTES | ENT_SUBSTITUTE` e `'UTF-8'`) para dados exibidos no HTML[cite: 1].
- Comparações estritas (`===` e `!==`), uso de `true` como terceiro argumento em `in_array` e `array_search`, funções `mb_` para textos com acentos e testes de robustez em listas vazias, entradas inválidas e casos de borda[cite: 1].
- Histórico de commits incremental no Git (mínimo de quatro commits por exercício) com mensagens claras documentando as alterações de cada etapa[cite: 1].

## Observação sobre o Repositório

- Repositório no GitHub: https://github.com/Derizz/exercicio-treinamento-php.
- Cada pasta contém um arquivo `LEIAME.txt` com o que o programa faz, como abrir em `localhost`, decisões técnicas, respostas às perguntas do exercício, laboratórios/casos de teste e observações[cite: 1].
