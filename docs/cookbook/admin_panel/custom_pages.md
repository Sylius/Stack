# Custom admin pages without hooks

Not every admin screen is a CRUD operation: reports, settings or tools are often rendered by a plain Symfony controller. To give such a page the full admin layout (sidebar, navbar, flashes, page header and footer), extend `@SyliusAdminUi/layout.html.twig` and fill its Twig blocks. You don't need to know Twig Hooks for this.

## Create the controller

A regular Symfony controller renders a template:

{% code title="src/Controller/LibraryStatisticsController.php" lineNumbers="true" %}
```php
namespace App\Controller;

use App\Repository\BookRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class LibraryStatisticsController extends AbstractController
{
    public function __construct(private readonly BookRepository $bookRepository)
    {
    }

    #[Route('/admin/library/statistics', name: 'app_admin_library_statistics', methods: ['GET'])]
    public function __invoke(): Response
    {
        return $this->render('library/statistics.html.twig', [
            'books_count' => $this->bookRepository->count([]),
        ]);
    }
}
```
{% endcode %}

{% hint style="info" %}
Put the route under the admin firewall path (`/admin` by default), so only administrators can access it. To add the page to the sidebar, see [Customizing the menu](menu.md).
{% endhint %}

## Create the template

Extend the admin layout and fill the blocks you need:

{% code title="templates/library/statistics.html.twig" lineNumbers="true" %}
```twig
{% extends '@SyliusAdminUi/layout.html.twig' %}

{% block page_title %}{{ 'app.ui.library_statistics'|trans }}{% endblock %}

{% block actions %}
    <a href="{{ path('app_admin_book_index') }}" class="btn">{{ 'app.ui.books'|trans }}</a>
{% endblock %}

{% block content %}
    <p>{{ 'app.ui.books_in_the_library'|trans({'%count%': books_count}) }}</p>
{% endblock %}
```
{% endcode %}

That's it: the page is rendered with the sidebar, the navbar, the flash messages, the page header and the footer.

## Available blocks

| Block         | Description                                                                                                                       |
|---------------|-----------------------------------------------------------------------------------------------------------------------------------|
| `page_title`  | The page heading. It is also used in the `<title>` tag and as the last item of the default breadcrumbs.                           |
| `breadcrumbs` | Replaces the default breadcrumbs (`Dashboard > page title`). Define it empty to hide the breadcrumbs.                             |
| `actions`     | Buttons displayed next to the page heading.                                                                                       |
| `content`     | The page content.                                                                                                                 |
| `sidebar`     | Replaces the whole sidebar. Define it empty to remove the sidebar.                                                                |
| `navbar`      | Replaces the whole navbar. Define it empty to remove the navbar.                                                                  |
| `footer`      | Replaces the whole footer. Define it empty to remove the footer.                                                                  |

Every block is optional. The blocks of `@SyliusAdminUi/base.html.twig` (`title`, `stylesheets`, `javascripts`...) are still available.

### Customizing the breadcrumbs

Use the `breadcrumbs` macro of your admin theme. It takes a list of items with a `name` (translated), an optional `url` and an optional `active` flag:

{% tabs %}
{% tab title="Shadcn Admin UI" %}
{% code title="templates/library/statistics.html.twig" lineNumbers="true" %}
```twig
{% extends '@SyliusAdminUi/layout.html.twig' %}

{% from '@SyliusShadcnAdminUi/shared/helper/breadcrumbs.html.twig' import breadcrumbs %}

{% block breadcrumbs %}
    {{ breadcrumbs([
        {name: 'sylius.ui.dashboard', url: path('sylius_admin_ui_dashboard')},
        {name: 'app.ui.library', url: path('app_admin_book_index')},
        {name: 'app.ui.library_statistics', active: true},
    ]) }}
{% endblock %}
```
{% endcode %}
{% endtab %}

{% tab title="Bootstrap Admin UI" %}
{% code title="templates/library/statistics.html.twig" lineNumbers="true" %}
```twig
{% extends '@SyliusAdminUi/layout.html.twig' %}

{% from '@SyliusBootstrapAdminUi/shared/helper/breadcrumbs.html.twig' import breadcrumbs %}

{% block breadcrumbs %}
    {{ breadcrumbs([
        {name: 'sylius.ui.dashboard', url: path('sylius_admin_ui_dashboard')},
        {name: 'app.ui.library', url: path('app_admin_book_index')},
        {name: 'app.ui.library_statistics', active: true},
    ]) }}
{% endblock %}
```
{% endcode %}
{% endtab %}
{% endtabs %}

### Replacing the sidebar, the navbar or the footer

These blocks replace a whole zone of the layout, so their markup depends on your admin theme. An empty block removes the zone, which is handy for a print-friendly or a "focus" page:

{% code title="templates/library/statistics/print.html.twig" lineNumbers="true" %}
```twig
{% extends 'library/statistics.html.twig' %}

{% block sidebar %}{% endblock %}

{% block footer %}{% endblock %}

{% block breadcrumbs %}{% endblock %}

{% block actions %}
    <button type="button" class="btn btn-primary" onclick="window.print()">{{ 'app.ui.print'|trans }}</button>
{% endblock %}
```
{% endcode %}

{% hint style="info" %}
To keep the default zone and add something to it, use Twig Hooks instead (see below): the sidebar and the navbar render the `sylius_admin.common.component.sidebar` and `sylius_admin.common.component.navbar` hooks.
{% endhint %}

## Going further with Twig Hooks

Blocks are the simple path; hooks are the composition path. The layout renders its zones through the `sylius_admin.layout` hook, so the same page can still be extended by a bundle or a plugin:

```
sylius_admin.layout                               sidebar, navbar, content
sylius_admin.layout.content                       flashes, header, main, footer
sylius_admin.layout.content.header                breadcrumbs, title_block
sylius_admin.layout.content.header.title_block    title, actions
sylius_admin.layout.content.header.title_block.actions
```

Hookables added to these hooks are rendered on every page using the layout. To target a single page, give it its own hook names with the `hook_prefixes` variable. They take precedence over `sylius_admin.layout`:

{% code title="templates/library/statistics.html.twig" lineNumbers="true" %}
```twig
{% extends '@SyliusAdminUi/layout.html.twig' %}

{% set hook_prefixes = ['app_admin.library.statistics'] %}

{# ... #}
```
{% endcode %}

{% code title="config/packages/sylius_twig_hooks.yaml" lineNumbers="true" %}
```yaml
sylius_twig_hooks:
    hooks:
        'app_admin.library.statistics.content.header.title_block.actions':
            export:
                template: 'library/statistics/export_action.html.twig'
```
{% endcode %}

The content of the blocks is available in the hookables through `hookable_metadata.context.blocks`, when they are defined.

The `sidebar`, `navbar` and `footer` hookables use the `@SyliusAdminUi/layout/zone.html.twig` template: it renders the block of the same name when the page defines it, and the template set in its `template` configuration otherwise. To change the default template of a zone, override this configuration:

{% code title="config/packages/sylius_twig_hooks.yaml" lineNumbers="true" %}
```yaml
sylius_twig_hooks:
    hooks:
        'sylius_admin.layout.content':
            footer:
                configuration:
                    template: 'admin/footer.html.twig'
```
{% endcode %}

{% hint style="info" %}
The admin dashboard is built on this layout too: it uses `{% raw %}{% set hook_prefixes = ['sylius_admin.dashboard.index', 'sylius_admin.common.index'] %}{% endraw %}`, so all the `sylius_admin.dashboard.index.*` hooks keep working.
{% endhint %}
