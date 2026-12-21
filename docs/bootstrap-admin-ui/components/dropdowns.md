# Dropdowns

The `dropdown` helper renders a Bootstrap dropdown. `dropdown.list()` builds its menu from a list of items:

```twig
{% import '@SyliusBootstrapAdminUi/shared/helper/dropdown.html.twig' as dropdown %}

{{ dropdown.list({button: {text: 'app.ui.help'|trans}, direction: 'down-end'}, [
    {type: 'header', title: 'app.ui.resources'},
    {title: 'app.ui.documentation', url: 'https://docs.example.com', icon: 'tabler:book', attr: {target: '_blank', rel: 'noopener'}},
    {type: 'divider'},
    {title: 'app.ui.logout', url: path('app_logout')},
]) }}
```

`dropdown.default()` takes the HTML of the menu in `content` instead of a list of items.

## Params

| Param            | Description                                                                 |
|------------------|-----------------------------------------------------------------------------|
| `button`         | The params of the `button.default()` macro rendering the default trigger   |
| `custom_trigger` | The HTML of the element opening the menu, instead of the default button     |
| `direction`      | `down` (default) or `down-end`, to align the menu on the end of the trigger |
| `class`          | Extra classes of the menu                                                   |

`customTrigger` is deprecated since 0.17: use `custom_trigger`.

## Items

| Key     | Description                                                                         |
|---------|-------------------------------------------------------------------------------------|
| `title` | The translation key, or the text, of the item                                       |
| `url`   | The URL the item links to                                                           |
| `icon`  | The name of a UX icon                                                               |
| `class` | Extra classes of the item                                                           |
| `type`  | `header` or `divider`, to render a header or a divider instead of a link            |
| `attr`  | The HTML attributes of the link, e.g. `{target: '_blank', rel: 'noopener'}`        |

The attributes are rendered with the `html_attr()` function of twig/html-extra: `true` renders a bare attribute (or
`"true"` for `aria-*` and `data-*` attributes), `false` and `null` skip it. `class` and `href` are ignored in `attr`:
use the `class` and `url` of the item.
