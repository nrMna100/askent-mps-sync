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
  синхронизация остатков товара происходит(не заблокирована) между CRM и МП. Пример завершенной транзакции:
  ![img.png](public/readme/images/successful_transaction_example.png)

- **Заблокированное**. Транзакция считается заблокированной, если остатки хотя бы одного МП не обновлены(горит красным).
  Это
  состояние при котором синхронизация остатков товара не происходит(заблокирована) между CRM и МП. Пример
  заблокированной транзакции:
  ![img_1.png](public/readme/images/blocked_transaction_example.png)

## Причины зависшей/заблокированной транзакции товара:

На всех МП у товара был одинаковый остаток, но при импорте с одного МП получили измененное значение остатка, которое
ничем не обусловлено(то есть ни заказа, ни возврата товара не было).

Это могло случиться по следующим причинам:

- Обновили остаток товара в CRM, но на момент следующего импорта остаток так и остался прежним. В этом случае транзакция
  блокируется и CRM пытается понять в чем дело проверяя заказы и возвраты с момента начала транзакции.
- Обновили остаток товара на МП, тем самым на момент следующего импорта CRM увидит, что остаток изменился, она
  попытается выяснить причину этого(попытается понять был товар куплен или возвращен). Так как никакой покупки и
  возврата не было, то CRM не сможет этого сделать. Транзакция не будет завершена и синхронизация заблокируется.

## Что делать с зависшей/заблокированной транзакцией товара?

- Если прошло больше 15 минут и не было оповещений в чате о покупке или возврате, то нужно сравнить остатки товара на
  проблемном МП. Если на МП остаток уже обновился, а CRM его не обновила, то следует обратиться к программисту.

## Что делать, если в момент заблокированной транзакции товар покупают или возвращают?

Если в момент заблокированной транзакции товар покупают или возвращают, то есть два пути:

- Подождать, пока завершится текущая транзакция(не больше 15 минут с начала блокировки) и начнется новая с уже
  подхваченными остатками. Это актуально, если у товара остаток больше 1, когда не надо особо спешить.
- Обновить актуальные остатки(с учетом заказа/возврата) на МП, далее удалить транзакцию и наконец обновить остатки в
  самой CRM. Новая транзакция будет создана автоматически при следующем импорте. Это актуально для товаров с остатками 0
  и 1 когда нет времени ждать.

## Нотификации, которые будут приходить в telegram:

- Если с момента перехода транзакции в заблокированное состояние проходит больше 15 минут.
- Транзакция заблокирована и при этом случился заказ/возврат.

## Правила работы:

Остаток меняется только в самой CRM, за исключением случаев когда происходят ошибки и нужно срочно обнулить остатки. Это
нужно для того, чтобы у CRM не было проблем с пониманием, почему изменился остаток. Если изменили остаток на МП, то его
также необходимо обновить в самой CRM, чтобы транзакция не зависла.

## Исключения для транзакции:

Если при импорте поступил нулевой остаток, то в этом случае CRM не дожидается завершения транзакции, а сразу производит
синхронизацию и обнуляет остатки всех МП. Это нужно для того, чтобы как можно скорее обнулить остаток и избежать
возможной покупки уже нулевого товара на другом МП, пока производится транзакции.

