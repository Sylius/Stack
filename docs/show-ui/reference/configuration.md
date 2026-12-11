# Configuration reference

```yaml
# config/packages/sylius_show_ui.yaml
sylius_show_ui:
    # Prefix of the translation keys looked up for elements without an explicit label.
    # When the key is not translated, the humanized element name is used ("publishedAt" => "Published at").
    label_prefix: 'app.ui.'

    # Theme providing the default templates (see the Twig reference): "bootstrap" (sylius/bootstrap-admin-ui),
    # "shadcn" (sylius/shadcn-admin-ui) or one of "themes".
    # Default: "shadcn" when SyliusShadcnAdminUiBundle is enabled, "bootstrap" otherwise.
    theme: ~

    # Additional themes: name => template directory.
    themes:
        # acme: '@AcmeAdmin/show'

    # Templates per element type, merged with the ones of the theme (see the Twig reference).
    templates:
        # card: 'admin/show/card.html.twig'
        # money: 'admin/show/field/money.html.twig'

    # Sylius Twig Hooks integration (only active when SyliusTwigHooksBundle is enabled).
    twig_hooks:
        enabled: true
        hook: 'sylius_admin.common.show.content'
        hookable: 'page_body'
        priority: -50

    # Generated show for Doctrine entities without show definition (see "Default show"). Requires doctrine/doctrine-bundle.
    default_show:
        enabled: false
```

## Service tags

| Tag                            | Attributes                                      | Added automatically by               |
|--------------------------------|-------------------------------------------------|--------------------------------------|
| `sylius_show_ui.show`          | `resource_class` (required), `name`, `priority` | `#[AsShow]`                          |
| `sylius_show_ui.field_guesser` | `priority`                                      | implementing `FieldGuesserInterface` |

## Services

| Service                                 | Alias                          | Defined                                     |
|-----------------------------------------|--------------------------------|---------------------------------------------|
| `sylius_show_ui.default_show_provider`  | `DefaultShowProviderInterface` | when `default_show` is enabled              |
