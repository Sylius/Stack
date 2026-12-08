---
description: >-
  A form type for a list of strings typed as removable tags.
---

# Tags

`TagsType` is a form type for a list of strings (emails, keywords, codes...) typed as removable tags. Enter, a
separator, or leaving the input adds the typed tag. The × button, or Backspace in an empty input, removes one. Pasting
a list adds a tag per item. It is rendered by [Shadcn Admin UI](../shadcn-admin-ui/getting-started.md) and
[Bootstrap Admin UI](../bootstrap-admin-ui/getting-started.md).

![The keywords of a talk, typed as tags](../.gitbook/assets/admin-ui-tags.png)

{% code title="src/Form/TalkType.php" lineNumbers="true" %}
```php
use Sylius\AdminUi\Symfony\Form\Type\TagsType;
use Symfony\Component\Validator\Constraints\All;
use Symfony\Component\Validator\Constraints\Email;

$builder->add('recipients', TagsType::class, [
    'split_pattern' => '[,;\s]+',
    'tag_pattern' => '[^@\s]+@[^@\s]+\.[^@\s]+',
    'input_type' => 'email',
    'constraints' => [new All([new Email()])],
]);
```
{% endcode %}

Store the property as a list, for instance in a Doctrine `json` column:

{% code title="src/Entity/Talk.php" lineNumbers="true" %}
```php
/** @var list<string> */
#[ORM\Column(type: Types::JSON)]
private array $recipients = [];
```
{% endcode %}

## Options

| Option | Default | Description |
|---|---|---|
| `split_pattern` | `'[,;\n]+'` | Regex without delimiters, compatible with JavaScript and PCRE, separating the tags, typed or pasted. Checked when the form is built. |
| `tag_pattern` | `null` | Regex without delimiters a tag must fully match to be added, **in the browser only**. `null` accepts anything. |
| `unique` | `true` | Ignores a tag already in the list (case-insensitive). |
| `input_type` | `'text'` | Type of the input typing the next tag: `text`, `email`, `url`, `tel` or `search` (mobile keyboard). |
| `entry_placeholder` | `'sylius.ui.tags_placeholder'` | Placeholder of that input, translated with the `translation_domain` of the form. `null` for none. |

The model data is a `list<string>`: trimmed, without empty entries, and without duplicates when `unique` is true. The
type validates nothing on the server: add the constraints of the tags (`All([...])`, `Count`...).

The submitted value is the JSON list written by the Stimulus controller in a hidden input. Any other text is split with
`split_pattern`, so the field also works without JavaScript (`a, b`) and in functional tests:

```php
$this->client->submitForm('Update', ['talk[recipients]' => 'jane@example.com, john@example.com']);
```

## Rendering

The form theme of each admin UI renders the `sylius_admin_ui_tags_widget` block, driven by a Stimulus controller of
the admin UI: `tags` with Bootstrap Admin UI, `admin--tags` with Shadcn Admin UI. Both are registered with the other
controllers of the admin UI: nothing to add to `controllers.json` or to the importmap.

Override the `sylius_admin_ui_tags_widget` and `sylius_admin_ui_tags_tag` blocks in your own form theme to change the
markup. Keep the targets and values of the controller.
