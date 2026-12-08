# Fields

Fields live in `Sylius\ShowUi\Model\Field`. A field reads a value from the resource with the
[PropertyAccess](https://symfony.com/doc/current/components/property_access.html) component and renders it.

```php
StringField::create('title');                          // reads $resource->getTitle() / ->title / ->isTitle()...
StringField::create('customer')->setPath('customer.email');
StringField::create('self')->setPath('.');             // the resource itself
```

Unreachable paths (e.g. `customer.email` when there is no customer) render the **empty value** (`-` by default,
see `setEmptyValue()`) instead of throwing.

When rendered outside of a `DetailsTable` or a `Datagrid`, a field is wrapped with its label (`field_row` template).
Use `setLabel(false)` to render the bare value. Attributes (`addClass()`, `setAttribute()`) go on the row, or on a
`<div>` around the value when there is no row.

Empty values never reach the field template: `FieldInterface::isEmpty($value)` decides (null, `''` and empty iterables by
default; only `null` for `BooleanField`; never for `TwigField`, whose template renders its own empty state), and the
theme's `empty` template renders the translated `getEmptyValue()`.

## Common API

| Method                                                                                                         | Description                                                           |
|----------------------------------------------------------------------------------------------------------------|-----------------------------------------------------------------------|
| `setPath(string $path)`                                                                                        | Property path, defaults to the name. `.` targets the resource itself. |
| `setEmptyValue(string $value)`                                                                                 | Text (or translation key) displayed for empty values (default `-`).   |
| + every [element method](show-definitions.md#using-the-builder) (`setLabel`, `setTemplate`, `setPriority`...). |                                                                       |

## Available fields

| Field              | Type          | Options / methods                                                                                                                                                                                                                                                                                        |
|--------------------|---------------|----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| `StringField`      | `string`      | `setMultiline()` (converts new lines to `<br>`), `setMaxLength(?int)` (truncates).                                                                                                                                                                                                                       |
| `NumberField`      | `number`      | `setDecimals(int)`, `setPrefix(?string)`, `setSuffix(?string)`.                                                                                                                                                                                                                                          |
| `BooleanField`     | `boolean`     | `setBadge(bool)` — green/red badge (default) or plain "Yes"/"No" (`sylius.ui.yes` / `sylius.ui.no`).                                                                                                                                                                                                     |
| `DateTimeField`    | `datetime`    | `setFormat(string)` (default `Y-m-d H:i:s`), `setTimezone(?string)`.                                                                                                                                                                                                                                     |
| `EnumField`        | `enum`        | `setChoices([value => label])`, `setTranslatable()`, `setBadge(bool\|[value => color])`.                                                                                                                                                                                                                 |
| `AssociationField` | `association` | `setDisplayMode(link\|list\|inline\|badge)`, `setLabelProperty(path)`, `setRoute(name, [param => path])` (needs `symfony/routing`), `setBadgeColor()`.                                                                                                                                                   |
| `CollectionField`  | `collection`  | `withFields(FieldInterface\|string ...)` — renders a table, each column being a field resolved against every item. Fields given by name are guessed from the item class (`setItemClass()`, or the PHP type of the collection property). `setEmptyValue()` defaults to `sylius.ui.no_results_to_display`. |
| `BadgeField`       | `badge`       | `setColorMapping([value => color])`, `setDefaultColor()`, `setOutline()`, `setPill()`. Iterable values render one badge per item.                                                                                                                                                                        |
| `StatusField`      | `status`      | `setColorMapping([value => color])`, `setDefaultColor()` (default `secondary`), `setAnimated()`.                                                                                                                                                                                                         |
| `ProgressField`    | `progress`    | `setMax(int\|float)` (default 100), `setColor(?Color)`.                                                                                                                                                                                                                                                  |
| `ImageField`       | `image`       | `setShape(square\|rounded\|circle)`, `setSize(xs\|sm\|md\|lg\|xl)`, `setLightbox()`, `setBasePath(?string)`. Unsafe sources are rendered as text; `data:image/…` is shown but never linked.                                                                                                              |
| `IconField`        | `icon`        | Renders `<i class="{value}">`. `setSvgAllowed()` renders `<svg>` values inline, sanitized: scripts, event handlers, links, styles, images and external references are removed.                                                                                                                           |
| `UrlField`         | `url`         | `setNewTab()`, `setLabelProperty(path)`. Only `http`, `https`, `mailto`, `tel` and relative URLs are linked; others are rendered as text.                                                                                                                                                                |
| `FileField`        | `file`        | Same as `UrlField`, rendered as a download button.                                                                                                                                                                                                                                                       |
| `SensitiveField`   | `sensitive`   | `setBlurred(radius = '5px')` (revealed on hover/focus, default) or `setMasked(maskCharacter = '*', visibleCharacters = 0)`. Blurring only hides the value from onlookers: it is in the HTML. Use `setMasked()` when it must not reach the browser.                                                       |
| `TwigField`        | `twig`        | Renders the value with your template (required): `TwigField::create('stock')->setTemplate('admin/stock.html.twig')`.                                                                                                                                                                                     |

Colors are semantic, so that every theme can render them: `Sylius\ShowUi\Model\Color` cases or their values
(`primary`, `secondary`, `success`, `info`, `warning`, `danger`). Any other value throws an `InvalidShowException`.

## Examples

```php
EnumField::create('state')
    ->setChoices(['new' => 'app.ui.new', 'fulfilled' => 'app.ui.fulfilled'])
    ->setTranslatable()
    ->setBadge(['new' => Color::Info, 'fulfilled' => Color::Success]);

AssociationField::create('customer')
    ->setLabelProperty('fullName')
    ->setRoute('sylius_admin_customer_show', ['id' => 'id']);

AssociationField::create('taxons')
    ->setDisplayMode(AssociationField::MODE_BADGE)
    ->setLabelProperty('name');

CollectionField::create('items')->withFields(
    StringField::create('productName')->setLabel('app.ui.product'),
    NumberField::create('quantity'),
    NumberField::create('total')->setDecimals(2)->setSuffix(' €'),
);

// Columns guessed from OrderItem (or from the "@var Collection<int, OrderItem>" type of Order::$items)
CollectionField::create('items')->setItemClass(OrderItem::class)->withFields('productName', 'quantity', 'total');

SensitiveField::create('iban')->setMasked('•', 4);
```

## Presentation rules

What a value looks like is decided by the field, in PHP, so every theme renders the same thing and the rules can be
unit-tested: `StringField::format()` (truncation), `SensitiveField::format()` (masking), `ProgressField::getPercent()`,
`EnumField::getChoiceLabel()` / `getBadgeColor()`, `BadgeField` / `StatusField::getColorFor()`,
`UrlField::getHref()` (null unless `Value::isSafeUrl()`: `http`, `https`, `mailto`, `tel` or relative), `FileField::getFileName()`,
`ImageField::getSource()` / `getLightboxHref()`, `IconField::isSvg()` / `getSvg()`, and `sylius_show_ui_association_href(field, item)`
for the link of an `AssociationField`. Templates only turn their results into markup: call them when overriding a field
template, e.g. `{{ field.format(value) }}`.

## Custom value template

Any field can use its own template. The template receives `value`, `field`, `resource` and `options`:

```php
StringField::create('stock')->setTemplate('admin/product/show/stock.html.twig');
```

```twig
{# admin/product/show/stock.html.twig #}
<span class="badge bg-{{ value > 0 ? 'success' : 'danger' }}-lt">{{ value }}</span>
```

To create a reusable field type, see [custom element types](customization.md#creating-a-custom-element-type).
