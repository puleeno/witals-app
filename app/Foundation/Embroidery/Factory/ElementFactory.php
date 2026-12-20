<?php

declare(strict_types=1);

namespace App\Foundation\Embroidery\Factory;

use App\Foundation\Embroidery\Elements\Column;
use App\Foundation\Embroidery\Elements\ElementBase;
use App\Foundation\Embroidery\Elements\Section;
use App\Foundation\Embroidery\Widgets\Accordion;
use App\Foundation\Embroidery\Widgets\Alert;
use App\Foundation\Embroidery\Widgets\Audio;
use App\Foundation\Embroidery\Widgets\BannerSlider;
use App\Foundation\Embroidery\Widgets\Button;
use App\Foundation\Embroidery\Widgets\Counter;
use App\Foundation\Embroidery\Widgets\Divider;
use App\Foundation\Embroidery\Widgets\GoogleMaps;
use App\Foundation\Embroidery\Widgets\Heading;
use App\Foundation\Embroidery\Widgets\Html;
use App\Foundation\Embroidery\Widgets\Icon;
use App\Foundation\Embroidery\Widgets\IconBox;
use App\Foundation\Embroidery\Widgets\IconList;
use App\Foundation\Embroidery\Widgets\Image;
use App\Foundation\Embroidery\Widgets\ImageBox;
use App\Foundation\Embroidery\Widgets\ImageCarousel;
use App\Foundation\Embroidery\Widgets\ImageGallery;
use App\Foundation\Embroidery\Widgets\MenuAnchor;
use App\Foundation\Embroidery\Widgets\Progress;
use App\Foundation\Embroidery\Widgets\Shortcode;
use App\Foundation\Embroidery\Widgets\SocialIcons;
use App\Foundation\Embroidery\Widgets\Spacer;
use App\Foundation\Embroidery\Widgets\Tabs;
use App\Foundation\Embroidery\Widgets\Testimonial;
use App\Foundation\Embroidery\Widgets\TextEditor;
use App\Foundation\Embroidery\Widgets\Toggle;
use App\Foundation\Embroidery\Widgets\Video;
use App\Foundation\Embroidery\Widgets\WidgetBase;

final class ElementFactory
{
    /** @var array<string, class-string<ElementBase>> */
    private static array $widgetMap = [
        'heading' => Heading::class,
        'image' => Image::class,
        'text-editor' => TextEditor::class,
        'video' => Video::class,
        'button' => Button::class,
        'divider' => Divider::class,
        'spacer' => Spacer::class,
        'google_maps' => GoogleMaps::class,
        'icon' => Icon::class,
        'image-box' => ImageBox::class,
        'icon-box' => IconBox::class,
        'image-gallery' => ImageGallery::class,
        'image-carousel' => ImageCarousel::class,
        'banner-slider' => BannerSlider::class,
        'icon-list' => IconList::class,
        'counter' => Counter::class,
        'progress' => Progress::class,
        'testimonial' => Testimonial::class,
        'tabs' => Tabs::class,
        'accordion' => Accordion::class,
        'toggle' => Toggle::class,
        'social-icons' => SocialIcons::class,
        'alert' => Alert::class,
        'audio' => Audio::class,
        'html' => Html::class,
        'menu-anchor' => MenuAnchor::class,
        'shortcode' => Shortcode::class,
    ];

    /** @param array<string, mixed> $data */
    public static function create(array $data): ElementBase
    {
        $elType = (string) ($data['elType'] ?? 'widget');
        if ($elType === 'section') {
            return new Section($data);
        }
        if ($elType === 'column') {
            return new Column($data);
        }
        $widgetType = (string) ($data['widgetType'] ?? ($data['widget_type'] ?? ''));
        $class = self::$widgetMap[$widgetType] ?? null;
        if ($class !== null) {
            return new $class($data);
        }

        // Fallback: generic widget rendering raw html setting or type name
        return new class ($data) extends WidgetBase {
            protected function renderWidget(): string
            {
                $s = $this->settings;
                if (isset($s['html'])) {
                    return (string) $s['html'];
                }

                return '<div style="padding:10px;color:#6d7882;font-size:13px;">[' . htmlspecialchars($this->getWidgetType(), ENT_QUOTES) . ']</div>';
            }
        };
    }

    /** @param string $type @param class-string<ElementBase> $class */
    public static function registerWidget(string $type, string $class): void
    {
        self::$widgetMap[$type] = $class;
    }
}
