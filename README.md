<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and
creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in
many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache)
  storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all
modern web application frameworks, making it a breeze to get started with the framework.

You may also try the [Laravel Bootcamp](https://bootcamp.laravel.com), where you will be guided through building a
modern Laravel application from scratch.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video
tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging
into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in
becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com/)**
- **[Tighten Co.](https://tighten.co)**
- **[WebReinvent](https://webreinvent.com/)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel/)**
- **[Cyber-Duck](https://cyber-duck.co.uk)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Jump24](https://jump24.co.uk)**
- **[Redberry](https://redberry.international/laravel/)**
- **[Active Logic](https://activelogic.com)**
- **[byte5](https://byte5.de)**
- **[OP.GG](https://op.gg)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in
the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by
the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell
via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

# Работа транзакций

## Транзакция остатков товара:

**Состояния транзакции:**

- **Завершенное**. Транзакция считается завершенной, если остатки всех МП обновлены(горит зеленым) Это состояние при
  котором
  синхронизация остатков товара происходит(не заблокирована) между CRM и МП. Пример завершенной
  транзакции: ![img.png](public/readme/images/successful_transaction_example.png)

- **Заблокированное**. Транзакция считается заблокированной, если остатки хотя бы одного МП не обновлены(горит красным).
  Это
  состояние при котором синхронизация остатков товара не происходит(заблокирована) между CRM и МП. Пример
  заблокированной транзакции:  ![img.png](public/readme/images/blocked_transaction_example.png)

## Дополнительные понятия:

- Инициатор транзакции — Инициатором транзакции может быть как сама CRM(когда клиент изменяет остатки товара) так и
  любой из МП(когда поступает новое значение остатка). Инициатор это тот, кто предоставил новые данные и задал остаток
  инициатора транзакции.
- Блокировщик транзакции — Блокировщиком транзакции может являться любой МП. Блокировщик это МП, чей остаток отличается
  от остатка инициатора транзакции. Пока все остатки на всех МП не будут равны этому значению, транзакция не завершится.

## Нотификации, которые будут приходить в телеграмм:

- Если с момента перехода транзакции в заблокированное состояние прошло больше 15 минут.
- Транзакция заблокирована и при этом случилось изменение остатка.

## Что делать с зависшей/заблокированной транзакцией товара?

Причины изменения остатков и их валидность нам неизвестна и узнать это можно только ручной проверкой. Если транзакция
заблокирована больше 15 минут, то нужно проверить остатки товара на МП, который вызвал блокировку. Если на этом МП
случился заказ или возврат, то есть изменение остатка(повлекшее за собой блокировку) чем-то обсуловлено, то тогда
необходимо удалить заблокированную транзакцию в CRM и заново проставить остатки в соответствии с обновленным валидным
значением остатка МП, вызвавшим блокировку.

## Правило изменения остатков:

Остаток меняется только в самой CRM, за исключением случаев когда происходят ошибки и нужно срочно обнулить остатки. Это
нужно для того, чтобы у CRM не было проблем с пониманием, почему изменился остаток. Если изменили остаток на МП, то его
также необходимо обновить в самой CRM, чтобы транзакция не заблокировалась.

## Пример сценария работы заблокированной транзакции.

Мы создали транзакцию с 1 на 0 через CRM. При импорте остатков мы должны получить 0 со всех МП как знак, что остатки
обновлены на всех МП, и то, что транзакция заввершилась успешно. На момент импорта остатков с МП, например, с озона
приходит 1, а не 0 как ожидалось. В этом случае транзакция блокируется, потому что значения инициатора транзакции равно
0 и мы ожидаем от всех МП остаток равным 0, а не 1.

Есть две причины по которой с озона пришел 1:

1. Значения остатка еще просто не успело обновитсья на МП.
2. Произошел возврат товара.

Если товар просто не успел обновиться, то он должен успеть сделать это за 15 минут(мы предполагаем). Здесь проблем нет.
После того, как на озоне обновиться остаток, он вернет 0, и мы успешно завершим транзакцию. Но если произошел возврат,
то транзакция так и останется заблокированной, потому что мы никак не сможем узнать был ли возврат или нет с нашей
системой*. В этом случае спустся 15 минут поступит уведомление в чат о том, что остатки не обновились. В этом случае
клиенту необходимо пойти на МП озона, удостовериться что действительно был возврат, после этого вернуться в CRM, удалить
заблокированную транзакцию и создать новую с остатком 1 на все МП.

*У нас выбрана система синхронизации остатков на основе данных остатков на МП, а не на основе заказов, поэтому она не
автоматическая.

## Исключения для транзакции:

Если при импорте на незаблокированную транзакцию с еще неподтвержденными значениями остатков поступил нулевой остаток,
то в этом случае CRM не дожидается завершения потдверждений обновлений других МП, а сразу производит обнуляет остатки
всех МП и экспортирует их.
Это нужно для того, чтобы как можно скорее обнулить остаток и избежать возможной покупки уже нулевого товара на другом
МП.




