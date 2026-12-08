<?php

/*
 * This file is part of the Sylius package.
 *
 * (c) Sylius Sp. z o.o.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Tests\Sylius\ShowUi\Functional\Application\Show;

use Sylius\ShowUi\Attribute\AsShow;
use Sylius\ShowUi\Builder\ShowBuilder;
use Sylius\ShowUi\Model\Color;
use Sylius\ShowUi\Model\Field\AssociationField;
use Sylius\ShowUi\Model\Field\BadgeField;
use Sylius\ShowUi\Model\Field\CollectionField;
use Sylius\ShowUi\Model\Field\FileField;
use Sylius\ShowUi\Model\Field\IconField;
use Sylius\ShowUi\Model\Field\ImageField;
use Sylius\ShowUi\Model\Field\NumberField;
use Sylius\ShowUi\Model\Field\ProgressField;
use Sylius\ShowUi\Model\Field\SensitiveField;
use Sylius\ShowUi\Model\Field\StatusField;
use Sylius\ShowUi\Model\Field\StringField;
use Sylius\ShowUi\Model\Field\TwigField;
use Sylius\ShowUi\Model\Field\UrlField;
use Sylius\ShowUi\Model\Layout\Datagrid;
use Sylius\ShowUi\Model\Layout\SideNav;
use Sylius\ShowUi\Model\Layout\SideNavDivider;
use Sylius\ShowUi\Model\Layout\Tab;
use Sylius\ShowUi\Model\Layout\Template;
use Tests\Sylius\ShowUi\Functional\Application\Model\Author;

/**
 * Uses every element type, to make sure all default templates render.
 */
#[AsShow(resourceClass: Author::class, name: 'kitchen_sink')]
final class KitchenSinkShow
{
    public function __invoke(ShowBuilder $show, Author $author): void
    {
        $show->withChildren(
            SideNav::create('menu')->withChildren(
                SideNavDivider::create('first_divider')->setLabel('Divider'),
                Tab::create('general')->setLabel('General')->withChildren(
                    Datagrid::create('grid')->withChildren(
                        StringField::create('name')->setLabel('Name')->setMaxLength(3),
                        NumberField::create('id')->setLabel('Id')->setDecimals(2)->setPrefix('#'),
                        BadgeField::create('badges')->setPath('.')->setLabel('Badges')->setColorMapping(['Jane' => Color::Success])->setPill(),
                        StatusField::create('status')->setPath('name')->setLabel('Status')->setAnimated(),
                        ProgressField::create('progress')->setPath('id')->setLabel('Progress')->setMax(4),
                        IconField::create('icon')->setPath('name')->setLabel('Icon'),
                        IconField::create('svg_icon')->setPath('name')->setLabel('Svg icon')->setSvgAllowed(),
                        UrlField::create('url')->setPath('name')->setLabel('Url')->setNewTab(),
                        FileField::create('file')->setPath('name')->setLabel('File'),
                        ImageField::create('image')->setPath('name')->setLabel('Image')->setLightbox(),
                        SensitiveField::create('secret')->setPath('name')->setLabel('Secret')->setBlurred('3px'),
                        TwigField::create('custom')->setPath('name')->setLabel('Custom')->setTemplate('custom_field.html.twig'),
                        StringField::create('missing')->setPath('unknown?')->setLabel('Missing')->setEnabled(false),
                    ),
                ),
                Tab::create('more')->setLabel('More')->withChildren(
                    CollectionField::create('books')->setPath('books')->setLabel('Books')->withFields(
                        StringField::create('title')->setLabel('Book title'),
                    ),
                    AssociationField::create('friends')->setPath('books')->setLabel('Friends')->setDisplayMode(AssociationField::MODE_BADGE)->setLabelProperty('title'),
                    AssociationField::create('friends_list')->setPath('books')->setLabel('Friend list')->setDisplayMode(AssociationField::MODE_LIST)->setLabelProperty('title'),
                    Template::create('custom_template')->setTemplate('custom_template.html.twig')->setContext(['greeting' => 'Hello']),
                ),
            ),
        );
    }
}
