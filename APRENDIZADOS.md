# Aprendizados — Projeto busca-cursos-alura

Registro dos conceitos de PHP/Composer trabalhados enquanto debugamos o `Buscador.php` e o `buscador-curso.php`.

## 1. Composer só instala o que é compatível com sua versão de PHP

Rodar `composer require pacote/x` sem fixar uma versão pega a última disponível no Packagist. Se essa versão exigir um PHP mais novo que o instalado, o Composer recusa e reverte o `composer.json`/`composer.lock`.

- `symfony/dom-crawler` e `symfony/css-selector` na série `8.x` exigem PHP `>=8.4.1`.
- Nossa instalação é PHP `8.3.30` → precisamos fixar a série `^7.2` (que pede PHP `>=8.2`).

```
composer require symfony/dom-crawler:^7.2 symfony/css-selector:^7.2
```

## 2. Autoload PSR-4: o namespace da classe tem que bater com o `composer.json`

O `composer.json` mapeia um prefixo de namespace para uma pasta:

```json
"autoload": {
    "psr-4": { "Alura\\BuscadorDeCursos\\": "src/" }
}
```

Isso diz: "toda classe em `Alura\BuscadorDeCursos` está dentro de `src/`". Se o arquivo declarar um namespace diferente do mapeado (`namespace BuscadorDeCursos;`, por exemplo), o autoloader não acha a classe e o PHP acusa **Class not found**, mesmo que o arquivo exista fisicamente. Namespace do `use` no arquivo que consome a classe também precisa bater.

## 3. Parâmetro de função sempre precisa de `Tipo $variavel`

Um tipo sozinho, sem `$nome`, não é um parâmetro válido:

```php
// erro de sintaxe: falta a variável
public function __construct(ClientInterface, $httpClient, Crawler $crawler)

// certo
public function __construct(ClientInterface $httpClient, Crawler $crawler)
```

## 4. Propriedades dinâmicas são *deprecated* desde o PHP 8.2

Atribuir a `$this->algumaCoisa` sem antes declarar essa propriedade na classe cria uma "propriedade dinâmica" — o PHP aceita, mas avisa que isso vai ser proibido no futuro. Declare as propriedades (com tipo) no topo da classe:

```php
class Buscador {
    private ClientInterface $httpClient;
    private Crawler $crawler;

    public function __construct(ClientInterface $httpClient, Crawler $crawler) {
        $this->httpClient = $httpClient;
        $this->crawler = $crawler;
    }
}
```

## 5. Método com tipo de retorno declarado precisa devolver esse tipo, sempre

```php
public function buscar(string $url): array
{
    // ... monta $cursos ...
    // faltando "return $cursos;" aqui → TypeError: Return value must be of type array, none returned
}
```

Além disso, `Crawler::filter()` devolve um objeto `Crawler`, não um `array`. Pra satisfazer `: array`, é preciso montar o array manualmente (`foreach` + `$cursos[] = ...`) ou usar `iterator_to_array()`.

## 6. Seletor CSS: espaço ≠ ponto

- **Espaço** entre termos = "descendente de" (`a b` = elemento `b` dentro de `a`).
- **Ponto sem espaço** = classes compostas no **mesmo** elemento (`.a.b.c` = um elemento que tem as três classes ao mesmo tempo).

```php
// errado: interpreta cada classe como tag/descendente, nunca casa com nada
$crawler->filter('col-12 d-flex flex-justify-between public source');

// certo: um <li> que tem todas essas classes
$crawler->filter('li.col-12.d-flex.flex-justify-between.public.source');
```

Também é possível (e mais robusto) mirar direto no elemento específico que tem o dado que você quer, em vez do card inteiro — por exemplo, filtrar só o link do nome (`h3.wb-break-all a[itemprop="name codeRepository"]`) em vez do `<li>` inteiro, pra não trazer texto de elementos irmãos junto (idioma, data, badge "Public" etc.).

## 7. Aspas simples não interpolam variáveis

```php
$url = '/Casotti10?tab=repositories';

// errado: manda a string literal "$url" pro Guzzle, não o valor da variável
$client->request('GET', '$url');

// certo
$client->request('GET', $url);
```

## 8. `base_uri` do Guzzle: a chave da config tem que ser exata

```php
// errado: "base_uri " com espaço no fim — o Guzzle não reconhece essa chave e ignora
new Client(['base_uri ' => 'https://github.com/']);

// certo
new Client(['base_uri' => 'https://github.com/']);
```

Com `base_uri` configurado, uma URL relativa começando com `/` (ex.: `/Casotti10?tab=repositories`) é resolvida contra o host do `base_uri`. Sem isso, o Guzzle lança `RequestException: URI must include a scheme and host`.

## 9. Scraping simples não funciona em sites renderizados via JavaScript

`GuzzleHttp\Client` só baixa o HTML inicial que o servidor devolve — ele **não executa JavaScript**. Se o site monta o conteúdo (cards, listas) no navegador depois do carregamento (SPA/React, etc.), esse conteúdo nunca aparece no HTML que o Guzzle recebe, então nenhum seletor CSS vai encontrar nada, não importa qual você use. Foi o caso do site novo da Alura: `Buscador::buscar()` retornava array vazio porque o HTML baixado não tinha os cards de curso — eles só existem depois do JS rodar no navegador.

Alternativas quando isso acontece: usar uma ferramenta que renderiza JS (ex.: Symfony Panther, que controla um navegador headless), ou procurar se o site expõe os dados via uma API/JSON por trás da página.

## 10. Rodar um script PHP: o caminho é relativo à pasta onde você está, não à pasta do arquivo

`php arquivo.php` procura `arquivo.php` **na pasta atual do terminal**. O erro `Could not open input file: arquivo.php` normalmente significa que o terminal está em outra pasta — não que o arquivo não existe.

```
cd                                   # mostra a pasta atual
cd C:\Users\lucas.miguel\Documents\projetos\composer
php buscador-curso.php
```
