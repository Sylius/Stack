# Default show

A show definition (`#[AsShow]`) is needed to render a show page. For simple resources, the default show generates the
page from the Doctrine mapping instead, like the default grid of index pages.

```yaml
# config/packages/sylius_show_ui.yaml
sylius_show_ui:
    default_show: true
```

It requires `doctrine/doctrine-bundle`. Show definitions still win: the default show is only used for Doctrine entities
without one, and only when no show name is given (`{{ sylius_show_ui(resource) }}`, or the
[Admin UI integration](sylius-stack.md)). Enabling it gives every entity show page of the admin a body: disable the
`page_body` hookable for the resources that should keep theirs.

```php
#[AsResource(
    section: 'admin',
    templatesDir: '@SyliusAdminUi/crud',
    routePrefix: '/admin',
    operations: [new Index(grid: BookGrid::class), new Show()],
)]
#[ORM\Entity]
class Book {}
```

## Displayed properties

The show contains a card without header (`general`), holding a details table (`properties`) with the mapped
properties of the entity, in declaration order (properties of parent classes last). Their fields are
[guessed](field-guessing.md), like the fields of show definitions, and labelled the same way (`app.ui.<property>`, or
the humanized property name).

| Skipped                                   | Why                                                                         |
|-------------------------------------------|-----------------------------------------------------------------------------|
| Identifiers                               | Like the default grid and the default resource form                         |
| To-many associations                      | Loading a whole collection on every show page can be costly                 |
| To-one associations without `__toString` | They would be displayed as their class name                                 |
| Embedded properties                       | Like the default grid; display them with a show definition                  |
| Names containing `password`, `secret`, `token`, `salt`, `hash` or `credentials` (camelCase or snake_case words) | Never display a secret by default |

{% hint style="warning" %}
The default show displays every other mapped property. Check that no sensitive data is stored under another name, or
write a show definition for the entity.
{% endhint %}

## Customizing the default show

The default show of a resource is named `default:<entity class>` (e.g. `default:App\Entity\Book`). Like any show, it
dispatches a [`ShowBuildEvent`](customization.md) before its fields are guessed, so listeners can change it:

```php
use App\Entity\Book;
use Sylius\ShowUi\DefaultShow\DoctrineDefaultShowProvider;
use Sylius\ShowUi\Event\ShowBuildEvent;
use Sylius\ShowUi\Model\Field\NumberField;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener]
final class BookDefaultShowListener
{
    public function __invoke(ShowBuildEvent $event): void
    {
        if (DoctrineDefaultShowProvider::getShowName(Book::class) !== $event->getName()) {
            return;
        }

        $properties = $event->getShow()->find('general.properties');
        $properties?->removeChild('internalNotes');
        $properties?->addChild(NumberField::create('price')->setDecimals(2)->setSuffix(' €'));
    }
}
```

To change the properties of every default show, decorate `sylius_show_ui.default_show_provider`
(`DefaultShowProviderInterface`). For more than a few changes, write a show definition: it replaces the default show.

{% hint style="warning" %}
`DefaultShowProviderInterface` is experimental: the properties listed by the default show may follow rules shared with
the default grid and the default resource form, so this API can change in a minor version.
{% endhint %}
