# Templates, labels & events

## Overriding templates

Each element type is rendered with a template configured in `sylius_show_ui.templates`. Override a type globally:

```yaml
# config/packages/sylius_show_ui.yaml
sylius_show_ui:
    templates:
        card: 'admin/show/card.html.twig'
        field_row: 'admin/show/field_row.html.twig'   # wrapper "label + value" of fields
        empty: 'admin/show/field_empty.html.twig'     # value of every field whose value is empty
```

or a single element with `setTemplate()`:

```php
Card::create('danger_zone')->setTemplate('admin/book/show/danger_zone.html.twig');
```

Symfony's [bundle template overriding](https://symfony.com/doc/current/bundles/override.html#templates) also works:
`templates/bundles/SyliusShowUiBundle/<theme>/layout/card.html.twig`.

### Themes

A theme is a directory providing a template for every path of the [Twig reference](reference/twig.md#templates)
(`Configuration::TEMPLATES`). The bundle ships two themes, each one matching an admin UI:

| Theme       | Directory                 | Admin UI                                                                               | Default when                           |
|-------------|---------------------------|----------------------------------------------------------------------------------------|----------------------------------------|
| `bootstrap` | `@SyliusShowUi/bootstrap` | `sylius/bootstrap-admin-ui` (Tabler CSS and JS)                                        | otherwise                              |
| `shadcn`    | `@SyliusShowUi/shadcn`    | `sylius/shadcn-admin-ui` (palette, `badge`/`dot` components, `admin--tabs` controller) | `SyliusShadcnAdminUiBundle` is enabled |

The themes rely on the assets of their admin UI, which does not need to know about this bundle. With the `shadcn`
theme, Tailwind must scan the templates of this bundle:

```css
@source "../../vendor/sylius/show-ui/templates/shadcn";
```

Choose a theme explicitly, or register your own:

```yaml
sylius_show_ui:
    themes:
        acme: '@AcmeAdmin/show'
    theme: acme
```

Colors given to themes are [semantic](fields.md) (`Color` enum).

### Template context

| Variable   | Available for | Description                                              |
|------------|---------------|----------------------------------------------------------|
| `element`  | all           | The element being rendered.                              |
| `resource` | all           | The resource (for collection columns: the current item). |
| `options`  | all           | Render options (e.g. `render_label`).                    |
| `field`    | fields        | Alias of `element`.                                      |
| `value`    | fields        | Value read at the field path.                            |
| `content`  | `field_row`   | The rendered field value.                                |

Useful functions: `sylius_show_ui_render(child, resource)`, `sylius_show_ui_label(element)|trans`,
`sylius_show_ui_attributes(element, {class: 'default classes'})`, `value|sylius_show_ui_string` (see the
[Twig reference](reference/twig.md)).

## Creating a custom element type

1. Create a class extending `AbstractField` (a value) or `CompositeElement` (a layout) and return a new type:

```php
namespace App\Show\Field;

use Sylius\ShowUi\Model\AbstractField;

final class MoneyField extends AbstractField
{
    public function getType(): string
    {
        return 'money';
    }

    public function setCurrency(string $currency): static
    {
        return $this->setOption('currency', $currency);
    }

    public function getCurrency(): string
    {
        $currency = $this->getOption('currency');

        return \is_string($currency) ? $currency : 'EUR';
    }
}
```

2. Map the type to a template:

```yaml
sylius_show_ui:
    templates:
        money: 'admin/show/field/money.html.twig'
```

```twig
{# admin/show/field/money.html.twig #}
{#- Never called with an empty value: the "empty" template renders it (see FieldInterface::isEmpty()) -#}
{{ (value / 100)|format_currency(field.currency) }}
```

3. Use it: `MoneyField::create('total')->setCurrency('USD')`.

## Labels & translations

Elements without a label get the same label as in the default resource form: the `<label_prefix><snake_case_name>`
translation key when it is translated, else the humanized name. With the default `app.ui.` prefix, `publishedAt` is
labelled with `app.ui.published_at` when your translations define it, and "Published at" otherwise. Untranslated keys
are never displayed, and nothing is looked up in the `sylius.*` namespace.

```yaml
# translations/messages.en.yaml
app:
    ui:
        published_at: Publication date
```

The key is looked up in the element's translation domain (`messages` by default), in the current locale and its
fallbacks. Change the prefix with the `label_prefix` option:

```yaml
sylius_show_ui:
    label_prefix: 'acme.ui.'
```

```php
StringField::create('isbn')->setLabel('app.ui.isbn')->setTranslationDomain('admin');
Card::create('main')->setLabel(false); // no label / no card header
```

## Extending a show with events

After a definition has been executed, a `Sylius\ShowUi\Event\ShowBuildEvent` is dispatched. Listeners can add,
remove, reorder or change any element, e.g. from another bundle or plugin:

```php
use Sylius\ShowUi\Event\ShowBuildEvent;
use Sylius\ShowUi\Model\Layout\Card;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener]
final class AddLoyaltyCardListener
{
    public function __invoke(ShowBuildEvent $event): void
    {
        if ('app_customer' !== $event->getName()) {
            return;
        }

        $event->getShow()->find('main.sidebar')?->setPriority(10);

        $event->getShow()->addChild(
            Card::create('loyalty')->withFields('loyaltyPoints')->setPriority(-10),
        );
    }
}
```

`find()` returns an `ElementInterface`: check for `CompositeElementInterface` before adding children to it.

## Services

| Service id                           | Interface                    | Role                                                  |
|--------------------------------------|------------------------------|-------------------------------------------------------|
| `sylius_show_ui.registry`            | `ShowRegistryInterface`      | Show definitions by name / resource class.            |
| `sylius_show_ui.factory`             | `ShowFactoryInterface`       | Builds the element tree of a resource.                |
| `sylius_show_ui.renderer`            | `ShowRendererInterface`      | Renders an element tree with Twig.                    |
| `sylius_show_ui.template_resolver`   | `TemplateResolverInterface`  | Element type → template.                              |
| `sylius_show_ui.field_guesser`       | `FieldGuesserInterface`      | Chain of the `sylius_show_ui.field_guesser` services. |
| `sylius_show_ui.auto_field_resolver` | `AutoFieldResolverInterface` | Replaces auto fields by guessed fields.               |
| `sylius_show_ui.value_accessor`      | `ValueAccessorInterface`     | Null-safe property access.                            |

All of them can be decorated. To render a show from PHP (e.g. a PDF export):

```php
$show = $showFactory->create($book);          // or ->create($book, 'app_book')
$html = $showRenderer->render($show, $book);
```
