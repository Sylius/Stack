---
description: >-
    Show UI describes your show (detail) pages in PHP, the way grids describe your index pages, and renders them with your admin panel theme.
---

# Getting started

The [Grid](../grid/index.md) describes *index* pages in PHP. Show UI brings the same philosophy to *show* pages: you
describe **what** to display (tabs, cards, columns, fields) in a PHP class, and the package renders it with the markup
of your admin panel theme: `shadcn` for [Shadcn Admin UI](../shadcn-admin-ui/getting-started.md), `bootstrap` for
[Bootstrap Admin UI](../bootstrap-admin-ui/getting-started.md). It works in any Symfony application too.

<div data-full-width="false"><figure><img src="../.gitbook/assets/show-ui-shadcn.png" alt="A book show page rendered by Show UI with Shadcn Admin UI"><figcaption><p>Shadcn Admin UI</p></figcaption></figure></div>

<div data-full-width="false"><figure><img src="../.gitbook/assets/show-ui-bootstrap.png" alt="A book show page rendered by Show UI with Bootstrap Admin UI"><figcaption><p>Bootstrap Admin UI</p></figcaption></figure></div>

## How it works

```
 #[AsShow] class ──► ShowRegistry ──► ShowFactory ──► ShowBuildEvent ──► AutoFieldResolver ──► TwigShowRenderer
   (definition)      (name / class)    (builds tree)    (extensions)        (guessers)            (templates per type)
```

1. **Definitions** are invokable services tagged through the `#[AsShow]` attribute (like `#[AsGrid]`).
2. The **registry** finds the definition by name, or by resource class (walking parents and interfaces).
3. The **factory** builds a tree of **elements** (layouts and fields) and dispatches a `ShowBuildEvent`.
4. Fields added by their name with `withFields()` are **guessed** from Doctrine metadata, PHP types and naming conventions.
5. The **renderer** renders each element with the Twig template configured for its **type**.
6. With [Twig Hooks](../twig-hooks/getting-started.md), the show is **automatically rendered** on the show pages of your admin panel.

## Requirements

* PHP 8.1+
* Symfony 6.4, 7.4 or 8.x
* Optional: [AdminUi](../admin-ui/getting-started.md) with [Shadcn Admin UI](../shadcn-admin-ui/getting-started.md) or [Bootstrap Admin UI](../bootstrap-admin-ui/getting-started.md), and [Twig Hooks](../twig-hooks/getting-started.md)
* Optional: `doctrine/doctrine-bundle` for Doctrine-based field guessing
* Optional: `symfony/routing` to link associated objects (`AssociationField::setRoute()`)

## Installation

Install the package using Composer and Symfony Flex:

```bash
composer require sylius/show-ui
```

Register the bundle if you are not using Symfony Flex:

```php
// config/bundles.php
return [
    // ...
    Sylius\ShowUi\Symfony\SyliusShowUiBundle::class => ['all' => true],
];
```

No configuration is required. See the [configuration reference](reference/configuration.md) for the available options.

## Your first show

Create an invokable class and add the `#[AsShow]` attribute. With autoconfiguration enabled (the Symfony default),
nothing else is needed.

```php
// src/Show/BookShow.php
namespace App\Show;

use App\Entity\Book;
use Sylius\ShowUi\Attribute\AsShow;
use Sylius\ShowUi\Builder\ShowBuilder;
use Sylius\ShowUi\Model\Field\DateTimeField;
use Sylius\ShowUi\Model\Field\StringField;
use Sylius\ShowUi\Model\Layout\Card;
use Sylius\ShowUi\Model\Layout\Column;
use Sylius\ShowUi\Model\Layout\Section;

#[AsShow(resourceClass: Book::class, name: 'app_book')]
final class BookShow
{
    public function __invoke(ShowBuilder $show, Book $book): void
    {
        $show->withChildren(
            Section::create('main')->withChildren(
                Column::create(8)->withChildren(
                    Card::create('general')
                        ->setLabel('app.ui.general')
                        ->withChildren(
                            StringField::create('title')->setLabel('app.ui.title'),
                            StringField::create('description')->setMultiline(),
                        ),
                ),
                Column::create(4)->withChildren(
                    Card::create('dates')
                        ->withChildren(DateTimeField::create('createdAt')->setFormat('d/m/Y'))
                        ->withFields('updatedAt'), // the field type is guessed
                ),
            ),
        );
    }
}
```

The second argument is the resource being displayed: use it to adapt the show (e.g. hide a card when the order is
not paid yet).

## Rendering

### With the Sylius Stack (Admin UI + Twig Hooks)

Nothing to do: the show is rendered in the `sylius_admin.common.show.content` hook of every show page whose resource
has a show definition. Just enable the `Show` operation on your resource:

```php
#[AsResource(section: 'admin', templatesDir: '@SyliusAdminUi/crud', routePrefix: '/admin', operations: [
    new Show(),
    // ...
])]
class Book {}
```

See [Admin UI & Twig Hooks integration](sylius-stack.md).

### In any Twig template

```twig
{{ sylius_show_ui(book) }}              {# show resolved from the resource class #}
{{ sylius_show_ui(book, 'app_book') }}  {# explicit show name #}
```

The templates come from a [theme](customization.md#themes) (`sylius_show_ui.theme`): `bootstrap` (Tabler classes, for
`sylius/bootstrap-admin-ui`) or `shadcn` (Tailwind CSS, for `sylius/shadcn-admin-ui`, selected automatically when its
bundle is enabled).
