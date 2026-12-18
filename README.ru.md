![Структура сайта для Filament 5 от Gordeev.Pro](docs/cover.jpg)

# Site Tree для Filament 5

Дерево структуры сайта и меню с перетаскиванием (drag-and-drop), переключателями шапки, футера и индексации, и кэшируемым выводом меню на фронтенде.

**Filament 5** · Laravel 12/13 · PHP 8.4+ · Apache-2.0 · [English documentation](README.md)

## Возможности

- Вложенное дерево страниц и ссылок с перетаскиванием и действиями строк (`Выше`, `Ниже`, `Вложить`, `На уровень выше`).
- Переключатели «Шапка», «Футер» и «Индексация» прямо в строках с подсветкой наследования скрытых разделов.
- Защита от зацикливания и атомарная перенумерация порядка в транзакции.
- Поддержка страниц (`slug`), произвольных URL, именованных маршрутов Laravel, email, телефонов и мультиязычных заголовков.
- Кэшируемый построитель меню (`SiteMenu::header()`, `SiteMenu::footer()`) с мгновенным сбросом кэша при изменениях.
- Готовые переводы интерфейса: русский, английский и китайский (`zh_CN`).

## Установка

```sh
composer require gordeevpro/filament-site-tree
php artisan vendor:publish --tag=filament-site-tree-migrations
php artisan migrate
```

Публикация конфигурации (по желанию):

```sh
php artisan vendor:publish --tag=filament-site-tree-config
```

## Подключение

Зарегистрируйте `SiteTreePlugin` в провайдере панели Filament:

```php
use GordeevPro\FilamentSiteTree\SiteTreePlugin;

return $panel
    ->plugins([
        SiteTreePlugin::make()
            ->navigationGroup('Контент')
            ->navigationSort(1),
    ]);
```

## Вывод меню на сайте

```php
use GordeevPro\FilamentSiteTree\Support\SiteMenu;

$headerMenu = SiteMenu::header(app()->getLocale());
$footerMenu = SiteMenu::footer(app()->getLocale());
```

## Проверка

Переместите страницу внутрь другой, включите её в меню шапки и обновите дерево. Проверьте порядок в `SiteMenu::header()`.

## Поддержка проекта

Если пакет экономит время вашей команде, вы можете поддержать развитие наших открытых пакетов для Filament 5:

[![Поддержать Gordeev.Pro на Boosty](https://img.shields.io/badge/%D0%9F%D0%BE%D0%B4%D0%B4%D0%B5%D1%80%D0%B6%D0%B0%D1%82%D1%8C%20%D0%BD%D0%B0-Boosty-F15F2C?style=for-the-badge&logo=boosty&logoColor=white)](https://boosty.to/gordeevpro)

## Лицензия

Apache License 2.0. Подробности в [LICENSE.md](LICENSE.md) и [NOTICE](NOTICE).
