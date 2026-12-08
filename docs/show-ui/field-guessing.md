# Field guessing

Fields added by their name with `withFields()` / `addField()` are *auto fields*: their type is guessed when the show is built.

```php
Card::create('general')->withFields('name', 'enabled', 'createdAt', 'category', 'price');
```

Auto fields can be configured like any element, the configuration is kept on the guessed field:

```php
$card->withFields('createdAt');
$card->getChild('createdAt')?->setLabel('app.ui.created_at');
```

## Guessers

Each guesser returns a `FieldGuess` (field class, options and a **confidence**). The guess with the highest confidence
wins, like Symfony Form type guessers.

| Guesser                    | Source                                      | Examples                                                                                                                                                                                                          |
|----------------------------|---------------------------------------------|-------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| `DoctrineFieldGuesser`     | Doctrine mapping (if Doctrine is installed) | to-one → `AssociationField` (link), to-many → `AssociationField` (list), `boolean`, `date*`, `time*`, numbers, `text` (multiline), enums                                                                          |
| `PropertyInfoFieldGuesser` | PHP types / PHPDoc (`property_info`)        | `bool`, `int`/`float`, `DateTimeInterface`, enums, arrays/collections, objects, `string` (low confidence)                                                                                                         |
| `NameFieldGuesser`         | Naming conventions (medium confidence)      | `*image`/`*avatar`/`*logo`/`*photo`... (optionally followed by `Url`/`Path`) → image, `*url`/`*link`/`*website`/`*homepage` → url, `is*`/`has*`/`can*` → boolean, `*At`/`*_at`/`*Date`/`*_date`/`date` → datetime |

Anything that cannot be guessed, and nested paths (`customer.email`), fall back to `StringField`.

## Adding a guesser

{% hint style="warning" %}
`FieldGuesserInterface`, `FieldGuess` and `AutoFieldResolverInterface` are experimental: the guessers of Show UI, of
the default grid and of the default resource form may share a common contract, so this API can change in a minor
version.
{% endhint %}

Implement `FieldGuesserInterface`; with autoconfiguration the service is tagged `sylius_show_ui.field_guesser`
automatically:

```php
use Sylius\ShowUi\Guesser\FieldGuess;
use Sylius\ShowUi\Guesser\FieldGuesserInterface;
use Sylius\ShowUi\Model\Field\NumberField;

final class MoneyFieldGuesser implements FieldGuesserInterface
{
    public function guess(string $class, string $property): ?FieldGuess
    {
        if (!str_ends_with($property, 'Total') && 'total' !== $property) {
            return null;
        }

        return new FieldGuess(NumberField::class, ['decimals' => 2, 'suffix' => ' €'], FieldGuess::HIGH_CONFIDENCE);
    }
}
```

`FieldGuess::VERY_HIGH_CONFIDENCE` stops the chain immediately.
