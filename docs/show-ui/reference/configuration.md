# Configuration reference

```yaml
# config/packages/sylius_show_ui.yaml
sylius_show_ui:
    # Prefix of the translation keys generated for elements without an explicit label.
    label_prefix: 'sylius.ui.'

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
        hookable: 'sylius_show_ui'
        priority: -50
```

## Service tags

| Tag                            | Attributes                                      | Added automatically by               |
|--------------------------------|-------------------------------------------------|--------------------------------------|
| `sylius_show_ui.show`          | `resource_class` (required), `name`, `priority` | `#[AsShow]`                          |
| `sylius_show_ui.field_guesser` | `priority`                                      | implementing `FieldGuesserInterface` |
