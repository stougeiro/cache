[English](README.md) | [Português](README.pt.md)

![PHP](https://img.shields.io/badge/PHP-%20^8.3-777BB4)
![PHPStan-Level](https://img.shields.io/badge/PHPStan-Level%209-224488)
![Pest-php](https://img.shields.io/badge/Tests-Passed-019733)
![License](https://img.shields.io/badge/License-MIT-777)

# Cache

Uma biblioteca de cache pequena e extensível para PHP que abstrai o
armazenamento atrás de uma API unificada. Inclui dois handlers — FileCache e
SQLite — ambos com expiração por TTL, serialização segura e comportamento
previsível. Troque de handler sem tocar no código da aplicação.

## ✨ Recursos

- **API unificada**  
  Uma única `CacheInterface` para todos os handlers, mantendo a aplicação
  totalmente desacoplada do motor de armazenamento.

- **Handlers intercambiáveis**  
  Alterne entre FileCache e SQLite apenas mudando a configuração — sem
  modificar o código da aplicação.

- **Expiração por TTL**  
  Cada entrada expira automaticamente; itens vencidos são removidos no acesso
  para manter o armazenamento limpo e previsível.

- **Serialização segura**  
  Valores corrompidos ou ilegíveis são descartados com segurança, evitando
  exceções e estados inconsistentes.

- **Sharding de arquivos**  
  O handler de arquivos distribui as entradas em subdiretórios baseados em MD5,
  melhorando a busca e reduzindo a contenção no sistema de arquivos.

- **Degradação graciosa**  
  Falhas de leitura/escrita ou entradas corrompidas retornam valores padrão sem
  quebrar o fluxo da aplicação.

- **Arquitetura extensível**  
  Implemente novos handlers via `CacheHandlerInterface` e registre-os no método
  `createHandler()` da classe `Cache`.

---

## 📦 Instalação

Instale via Composer:

```bash
composer require stougeiro/cache
```

## 🚀 Exemplo de uso

### Uso básico

```php
use STDW\Cache\Cache;
use STDW\Cache\CacheConfig;

$config = [
    'handler' => 'file', // ou 'sqlite'
    'storage' => __DIR__ . '/cache',
];

$cache = new Cache( new CacheConfig($config));

// Guarda um valor por 5 minutos (300 segundos)
$cache->set('username', 'sidney', ttl: 300);

// Recupera
$user = $cache->get('username'); // "sidney"

// Verifica a existência
if ($cache->has('username')) {
    echo "Em cache!";
}

// Remove uma única entrada
$cache->delete('username');

// Limpa todas as entradas
$cache->clear();
```

---

## 🧠 Por quê?

Porque bibliotecas de cache devem ser rápidas, simples e extensíveis, sem
complexidade desnecessária. Este pacote oferece dois handlers prontos para
produção com tradeoffs diferentes — baseado em arquivos pela simplicidade,
SQLite pela concorrência — atrás de uma única interface que pode ser trocada
sem alterar o código da aplicação.

O objetivo é oferecer uma camada de cache que:
- evita abstrações desnecessárias;
- permanece previsível e fácil de depurar;
- funciona em qualquer ambiente (CLI, web, microsserviços);
- e pode ser estendida com motores de armazenamento próprios quando necessário.

---

## 🤝 Contribuições

Contribuições são bem-vindas.
Sinta-se à vontade para abrir issues ou enviar pull requests.

<br>

[<img src="https://cdn.buymeacoffee.com/buttons/v2/default-yellow.png" width="170"/>](https://www.buymeacoffee.com/stougeiro)
