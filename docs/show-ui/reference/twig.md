# Twig reference

## Functions

| Function                                                 | Description                                                                                                                                  |
|----------------------------------------------------------|----------------------------------------------------------------------------------------------------------------------------------------------|
| `sylius_show_ui(resource, name = null, options = {})`    | Builds and renders the show of a resource. Throws `ShowNotFoundException` if none supports it.                                               |
| `sylius_show_ui_exists(resource, name = null)`           | Whether a show exists for the resource (or with this name). Returns `false` for non-objects.                                                 |
| `sylius_show_ui_render(element, resource, options = {})` | Renders an element. Option `render_label: false` renders a field without its label row.                                                      |
| `sylius_show_ui_value(resource, path)`                   | Null-safe property access (`.` returns the resource).                                                                                        |
| `sylius_show_ui_label(element)`                          | The label of an element: explicit, generated translation key or humanized name (`''` when `false`).                                          |
| `sylius_show_ui_attributes(element, defaults = {})`      | Renders escaped HTML attributes; `class` values are merged with the defaults.                                                                |
| `sylius_show_ui_template(type)`                          | The template configured for a type in the current theme (e.g. `twig_hooks`, `field_row`).                                                    |
| `sylius_show_ui_association_href(field, item)`           | The link to an associated object, from the route of the `AssociationField` (null without route or object). Throws without `symfony/routing`. |

## Filters

| Filter                                           | Description                                                                                                 |
|--------------------------------------------------|-------------------------------------------------------------------------------------------------------------|
| `value\|sylius_show_ui_string(separator = ', ')` | Converts a value to text: enums (backed value or case name), dates (ATOM), iterables (joined), stringables. |

## Templates

Templates are grouped by theme (`sylius_show_ui.theme`: `bootstrap` or `shadcn`). Each type maps to
`<theme directory>/<path>` (`@SyliusShowUi/<theme>/<path>` for the built-in themes):

| Type               | Path                                                                            |
|--------------------|---------------------------------------------------------------------------------|
| `show`             | `show.html.twig`                                                                |
| `field_row`        | `field/_row.html.twig`                                                          |
| `empty`            | `field/_empty.html.twig` (value of a field whose value is empty)                |
| `card`             | `layout/card.html.twig`                                                         |
| `column`           | `layout/column.html.twig`                                                       |
| `datagrid`         | `layout/datagrid.html.twig`                                                     |
| `details_table`    | `layout/details_table.html.twig`                                                |
| `hook`             | `layout/hook.html.twig`                                                         |
| `section`          | `layout/section.html.twig`                                                      |
| `side_nav`         | `layout/side_nav.html.twig`                                                     |
| `tab`              | `layout/children.html.twig`                                                     |
| `side_nav_divider` | `layout/side_nav_divider.html.twig`                                             |
| `tabs`             | `layout/tabs.html.twig`                                                         |
| `twig_hooks`       | `integration/twig_hooks.html.twig` (page wrapper of the Twig Hooks integration) |
| `<field type>`     | `field/<type>.html.twig`                                                        |

The Twig Hooks hookable uses `@SyliusShowUi/integration/twig_hooks/show.html.twig`, which does not depend on the theme:
it includes the `twig_hooks` template of the theme.
