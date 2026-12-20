'use strict';

const express = require('express');
const fs = require('fs');
const path = require('path');
const crypto = require('crypto');

const app = express();
const PORT = Number(process.env.PORT) || 3000;
const HOST = process.env.HOST || '0.0.0.0';

app.use(express.json({ limit: '15mb' }));

// Security headers suitable for preview iframe
app.use((req, res, next) => {
  res.setHeader('X-Content-Type-Options', 'nosniff');
  next();
});

const SHAPES_DIR = path.join(__dirname, 'assets', 'shapes');
const DATA_DIR = path.join(__dirname, 'data');
const UPLOADS_DIR = path.join(DATA_DIR, 'uploads');
const STORE_FILE = path.join(DATA_DIR, 'store.json');
const ASSETS_IMAGES_DIR = path.join(__dirname, 'assets', 'images');

fs.mkdirSync(UPLOADS_DIR, { recursive: true });

// Authentic Embroidery categories (from includes/managers/elements.php)
const CATEGORIES = [
  { name: 'basic', title: 'Basic', icon: 'eicon-font' },
  { name: 'general-elements', title: 'General Elements', icon: 'eicon-apps' }
];

// Authentic Embroidery shapes (from includes/shapes.php)
const SHAPES = {
  mountains: { title: 'Mountains', has_flip: true, has_negative: false },
  drops: { title: 'Drops', has_flip: true, has_negative: true },
  clouds: { title: 'Clouds', has_flip: true, has_negative: true },
  zigzag: { title: 'Zigzag', has_flip: false, has_negative: false },
  pyramids: { title: 'Pyramids', has_flip: true, has_negative: true },
  triangle: { title: 'Triangle', has_flip: false, has_negative: true },
  'triangle-asymmetrical': { title: 'Triangle Asymmetrical', has_flip: true, has_negative: true },
  tilt: { title: 'Tilt', has_flip: true, has_negative: false },
  'opacity-tilt': { title: 'Tilt Opacity', has_flip: true, has_negative: false },
  'opacity-fan': { title: 'Fan Opacity', has_flip: false, has_negative: false },
  curve: { title: 'Curve', has_flip: false, has_negative: true },
  'curve-asymmetrical': { title: 'Curve Asymmetrical', has_flip: true, has_negative: true },
  waves: { title: 'Waves', has_flip: true, has_negative: true },
  'wave-brush': { title: 'Waves Brush', has_flip: true, has_negative: false },
  'waves-pattern': { title: 'Waves Pattern', has_flip: true, has_negative: false },
  arrow: { title: 'Arrow', has_flip: false, has_negative: true },
  split: { title: 'Split', has_flip: false, has_negative: true },
  book: { title: 'Book', has_flip: false, has_negative: true }
};

// Authentic Embroidery section structure presets
const STRUCTURE_PRESETS = [
  { structure: 10, cols: [100] },
  { structure: 20, cols: [50, 50] },
  { structure: 30, cols: [33.33, 33.33, 33.33] },
  { structure: 40, cols: [25, 25, 25, 25] },
  { structure: 21, cols: [33.33, 66.66] },
  { structure: 22, cols: [66.66, 33.33] },
  { structure: 31, cols: [25, 25, 50] },
  { structure: 32, cols: [50, 25, 25] },
  { structure: 33, cols: [25, 50, 25] },
  { structure: 50, cols: [20, 20, 20, 20, 20] },
  { structure: 60, cols: [16.66, 16.66, 16.66, 16.66, 16.66, 16.66] },
  { structure: 34, cols: [16.66, 66.66, 16.66] }
];

// Authentic Embroidery widgets (from includes/managers/widgets.php & includes/widgets/*.php)
const WIDGETS = [
  {
    type: 'heading',
    title: 'Heading',
    icon: 'eicon-type-tool',
    category: 'basic',
    defaults: {
      title: 'Add Your Heading Text Here',
      header_size: 'h2',
      align: 'left',
      title_color: '#495157',
      font_family: 'Roboto',
      font_size: 32,
      font_weight: '600',
      link: ''
    }
  },
  {
    type: 'image',
    title: 'Image',
    icon: 'eicon-insert-image',
    category: 'basic',
    defaults: {
      url: '/assets/images/placeholder.png',
      alt: 'Embroidery Image',
      caption: '',
      align: 'center',
      width: 100,
      border_radius: 0,
      link: ''
    }
  },
  {
    type: 'text-editor',
    title: 'Text Editor',
    icon: 'eicon-align-left',
    category: 'basic',
    defaults: {
      text: 'Click edit button to change this text. Embroidery is a lightweight, performance-first page builder designed for Core Web Vitals optimization.',
      align: 'left',
      text_color: '#6d7882',
      font_size: 15,
      line_height: 1.65
    }
  },
  {
    type: 'video',
    title: 'Video',
    icon: 'eicon-youtube',
    category: 'basic',
    defaults: {
      url: 'https://www.youtube.com/embed/XHOmBV4js_E',
      aspect_ratio: '16/9',
      caption: ''
    }
  },
  {
    type: 'button',
    title: 'Button',
    icon: 'eicon-button',
    category: 'basic',
    defaults: {
      text: 'Click here',
      link: '#',
      align: 'left',
      size: 'md',
      background_color: '#39b54a',
      text_color: '#ffffff',
      border_radius: 3
    }
  },
  {
    type: 'divider',
    title: 'Divider',
    icon: 'eicon-divider',
    category: 'basic',
    defaults: {
      style: 'solid',
      weight: 1,
      color: '#d5dadf',
      width: 100,
      align: 'center',
      gap: 15
    }
  },
  {
    type: 'spacer',
    title: 'Spacer',
    icon: 'eicon-spacer',
    category: 'basic',
    defaults: {
      space: 50
    }
  },
  {
    type: 'google_maps',
    title: 'Google Maps',
    icon: 'eicon-google-maps',
    category: 'basic',
    defaults: {
      address: 'London Eye, London, United Kingdom',
      zoom: 12,
      height: 260
    }
  },
  {
    type: 'icon',
    title: 'Icon',
    icon: 'eicon-favorite',
    category: 'basic',
    defaults: {
      icon: 'fa fa-star',
      align: 'center',
      size: 48,
      primary_color: '#B7084E',
      view: 'default'
    }
  },
  {
    type: 'image-box',
    title: 'Image Box',
    icon: 'eicon-image-box',
    category: 'general-elements',
    defaults: {
      image: '/assets/images/placeholder.png',
      title_text: 'This is the heading',
      description_text: 'Clean semantic HTML output with minimal footprint and optimized Core Web Vitals.',
      align: 'center',
      title_color: '#495157',
      text_color: '#6d7882'
    }
  },
  {
    type: 'icon-box',
    title: 'Icon Box',
    icon: 'eicon-icon-box',
    category: 'general-elements',
    defaults: {
      icon: 'fa fa-bolt',
      title_text: 'Performance First',
      description_text: 'Built from the ground up for LCP < 2.5s, minimal CSS overhead, and zero bloat.',
      position: 'top',
      align: 'center',
      primary_color: '#B7084E',
      title_color: '#495157',
      text_color: '#6d7882'
    }
  },
  {
    type: 'image-gallery',
    title: 'Image Gallery',
    icon: 'eicon-gallery-grid',
    category: 'general-elements',
    defaults: {
      columns: 3,
      gap: 10,
      images: [
        '/assets/images/placeholder.png',
        '/assets/images/placeholder.png',
        '/assets/images/placeholder.png'
      ]
    }
  },
  {
    type: 'image-carousel',
    title: 'Image Carousel',
    icon: 'eicon-slider-push',
    category: 'general-elements',
    defaults: {
      slides: [
        { image: '/assets/images/placeholder.png', caption: 'Slide 1 — Fast Layouts' },
        { image: '/assets/images/placeholder.png', caption: 'Slide 2 — Responsive Controls' },
        { image: '/assets/images/placeholder.png', caption: 'Slide 3 — Clean HTML' }
      ],
      show_arrows: true,
      show_dots: true
    }
  },
  {
    type: 'banner-slider',
    title: 'Banner Slider',
    icon: 'eicon-slideshow',
    category: 'general-elements',
    defaults: {
      preset: 'ms-classic',
      display_mode: 'fullwidth',
      slide_style: 'overlay',
      transition: 'ken-burns',
      transition_speed: 800,
      easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
      height: 480,
      border_radius: 0,
      gap: 14,
      slides_per_view: 2,
      skin: 'dark',
      autoplay: true,
      autoplay_speed: 5500,
      pause_on_hover: true,
      loop: true,
      swipe: true,
      keyboard: true,
      show_arrows: true,
      arrow_style: 'minimal',
      show_dots: true,
      pagination_style: 'thumbnails',
      thumb_position: 'below',
      timer_style: 'circle',
      show_counter: true,
      show_progress_bar: false,
      slides: [
        {
          id: 'sl_1',
          badge: 'Architecture',
          title: 'Spaces Shaped by Natural Light',
          subtitle: 'Full-bleed photography with balanced dark scrims, hairline navigation, and layered editorial typography inspired by Master Slider.',
          cta_text: 'Explore Projects',
          cta_link: '#features',
          secondary_text: 'Studio Info',
          secondary_link: '#',
          bg_type: 'image',
          bg_color: '#1c1d21',
          bg_gradient: '',
          bg_image: '/assets/images/ms-architecture.jpg',
          overlay_color: 'rgba(14, 16, 20, 0.34)',
          text_color: '#ffffff',
          accent_color: '#B7084E',
          align: 'left',
          vertical_align: 'center',
          content_animation: 'fadeUp'
        },
        {
          id: 'sl_2',
          badge: 'Creative Process',
          title: 'Crafted Tools for Modern Studios',
          subtitle: 'Switch seamlessly between classic hairline arrows, ring autoplay timer, bottom caption bars, and pointer thumbnail strips.',
          cta_text: 'View Process',
          cta_link: '#',
          secondary_text: '',
          secondary_link: '',
          bg_type: 'image',
          bg_color: '#1c1d21',
          bg_gradient: '',
          bg_image: '/assets/images/ms-workspace.jpg',
          overlay_color: 'rgba(14, 16, 20, 0.36)',
          text_color: '#ffffff',
          accent_color: '#B7084E',
          align: 'left',
          vertical_align: 'center',
          content_animation: 'fadeLeft'
        },
        {
          id: 'sl_3',
          badge: 'Collection 2026',
          title: 'Timeless Material & Form',
          subtitle: 'Solid matte backgrounds and sharp photography keep focus on your products without distracting neon gradients.',
          cta_text: 'Shop Lookbook',
          cta_link: '#',
          secondary_text: 'Details',
          secondary_link: '#',
          bg_type: 'image',
          bg_color: '#1c1d21',
          bg_gradient: '',
          bg_image: '/assets/images/ms-product-studio.jpg',
          overlay_color: 'rgba(14, 16, 20, 0.24)',
          text_color: '#ffffff',
          accent_color: '#c29b61',
          align: 'right',
          vertical_align: 'center',
          content_animation: 'zoomIn'
        },
        {
          id: 'sl_4',
          badge: 'Journal',
          title: 'Across High Alpine Horizons',
          subtitle: 'Pair Ken Burns cinema motion, crossfade, or parallax transitions with a decoupled frontend runtime built for speed.',
          cta_text: 'Read Story',
          cta_link: '#',
          secondary_text: '',
          secondary_link: '',
          bg_type: 'image',
          bg_color: '#1c1d21',
          bg_gradient: '',
          bg_image: '/assets/images/ms-mountain-horizon.jpg',
          overlay_color: 'rgba(14, 16, 20, 0.30)',
          text_color: '#ffffff',
          accent_color: '#B7084E',
          align: 'center',
          vertical_align: 'center',
          content_animation: 'fadeUp'
        }
      ]
    }
  },
  {
    type: 'icon-list',
    title: 'Icon List',
    icon: 'eicon-bullet-list',
    category: 'general-elements',
    defaults: {
      items: [
        { text: 'Lightweight footprint under 2MB', icon: 'fa fa-check' },
        { text: 'Core Web Vitals optimized', icon: 'fa fa-check' },
        { text: 'Mobile-first responsive design', icon: 'fa fa-check' }
      ],
      icon_color: '#39b54a',
      text_color: '#55595c',
      space_between: 10
    }
  },
  {
    type: 'counter',
    title: 'Counter',
    icon: 'eicon-counter',
    category: 'general-elements',
    defaults: {
      starting_number: 0,
      ending_number: 98,
      prefix: '',
      suffix: '+',
      title: 'Lighthouse Score',
      number_color: '#B7084E',
      title_color: '#55595c'
    }
  },
  {
    type: 'progress',
    title: 'Progress Bar',
    icon: 'eicon-skill-bar',
    category: 'general-elements',
    defaults: {
      title: 'Performance Optimization',
      inner_text: 'Core Web Vitals',
      percent: 92,
      bar_color: '#39b54a',
      bar_bg_color: '#eceeef'
    }
  },
  {
    type: 'testimonial',
    title: 'Testimonial',
    icon: 'eicon-testimonial',
    category: 'general-elements',
    defaults: {
      content: 'Embroidery cut our page load time in half while keeping live drag-and-drop editing effortless.',
      name: 'Jordan Lee',
      job: 'Lead Engineer',
      image: '/assets/images/placeholder.png',
      align: 'center'
    }
  },
  {
    type: 'tabs',
    title: 'Tabs',
    icon: 'eicon-tabs',
    category: 'general-elements',
    defaults: {
      tabs: [
        { tab_title: 'Performance', tab_content: 'Zero unnecessary JS overhead. CSS-first transitions and native flexbox layout.' },
        { tab_title: 'Responsive', tab_content: 'Preview Desktop, Tablet (768px), and Mobile (360px) directly inside the canvas.' }
      ],
      accent_color: '#B7084E'
    }
  },
  {
    type: 'accordion',
    title: 'Accordion',
    icon: 'eicon-accordion',
    category: 'general-elements',
    defaults: {
      items: [
        { title: 'Why choose Embroidery?', content: 'Lightweight architecture, clean semantic HTML, and instant live editing.' },
        { title: 'Does it support shape dividers?', content: 'Yes — 18 SVG shape dividers from assets/shapes/ are built in.' }
      ],
      accent_color: '#495157'
    }
  },
  {
    type: 'toggle',
    title: 'Toggle',
    icon: 'eicon-toggle',
    category: 'general-elements',
    defaults: {
      items: [
        { title: 'Toggle Item #1', content: 'Click the title to expand or collapse this panel independently.' },
        { title: 'Toggle Item #2', content: 'Smooth CSS expand/collapse with accessible ARIA states.' }
      ],
      accent_color: '#495157'
    }
  },
  {
    type: 'social-icons',
    title: 'Social Icons',
    icon: 'eicon-social-icons',
    category: 'general-elements',
    defaults: {
      align: 'center',
      shape: 'rounded',
      size: 18,
      items: [
        { network: 'facebook', icon: 'fa fa-facebook', color: '#3b5998', url: '#' },
        { network: 'twitter', icon: 'fa fa-twitter', color: '#1da1f2', url: '#' },
        { network: 'github', icon: 'fa fa-github', color: '#333333', url: '#' },
        { network: 'linkedin', icon: 'fa fa-linkedin', color: '#0077b5', url: '#' }
      ]
    }
  },
  {
    type: 'alert',
    title: 'Alert',
    icon: 'eicon-alert',
    category: 'general-elements',
    defaults: {
      alert_type: 'info',
      alert_title: 'This is an Alert',
      alert_description: 'Lightweight notice block supporting Info, Success, Warning, and Danger variants.',
      show_dismiss: true
    }
  },
  {
    type: 'audio',
    title: 'SoundCloud',
    icon: 'eicon-headphones',
    category: 'general-elements',
    defaults: {
      title: 'Featured Audio Track',
      url: 'https://soundcloud.com/shchxango/chopin-nocturne-op-9-no-2',
      visual: false
    }
  },
  {
    type: 'html',
    title: 'HTML',
    icon: 'eicon-coding',
    category: 'general-elements',
    defaults: {
      html: '<div style="padding:14px;border:1px dashed #c2cbd2;border-radius:3px;color:#55595c;font-family:sans-serif;font-size:14px;">Custom HTML snippet rendered inside a sandboxed preview frame.</div>'
    }
  },
  {
    type: 'menu-anchor',
    title: 'Menu Anchor',
    icon: 'eicon-anchor',
    category: 'general-elements',
    defaults: {
      anchor: 'section-anchor'
    }
  },
  {
    type: 'shortcode',
    title: 'Shortcode',
    icon: 'eicon-shortcode',
    category: 'general-elements',
    defaults: {
      shortcode: '[embroidery_template id="hero"]'
    }
  }
];

function uid(prefix = 'el') {
  return `${prefix}_${crypto.randomBytes(4).toString('hex')}`;
}

function nowIso() {
  return new Date().toISOString();
}

function createInitialHomeElements() {
  return [
    {
      id: uid('sec'),
      elType: 'section',
      structure: 10,
      settings: {
        background_color: '#495157',
        background_gradient: '#B7084E',
        padding_top: 84,
        padding_bottom: 96,
        padding_left: 24,
        padding_right: 24,
        content_width: 'boxed',
        shape_divider_bottom: 'waves',
        shape_divider_bottom_color: '#ffffff',
        shape_divider_bottom_height: 60,
        shape_divider_bottom_flip: false
      },
      elements: [
        {
          id: uid('col'),
          elType: 'column',
          width: 100,
          settings: { padding: 12 },
          elements: [
            {
              id: uid('w'),
              elType: 'widget',
              widgetType: 'heading',
              settings: {
                title: 'Performance-First Page Builder',
                header_size: 'h1',
                align: 'center',
                title_color: '#ffffff',
                font_family: 'Roboto',
                font_size: 46,
                font_weight: '700',
                link: ''
              }
            },
            {
              id: uid('w'),
              elType: 'widget',
              widgetType: 'text-editor',
              settings: {
                text: 'Build blazing-fast, responsive pages with clean semantic HTML, 18 SVG shape dividers, and zero bloat — designed for Core Web Vitals optimization.',
                align: 'center',
                text_color: '#f1f3f5',
                font_size: 17,
                line_height: 1.65
              }
            },
            {
              id: uid('w'),
              elType: 'widget',
              widgetType: 'spacer',
              settings: { space: 18 }
            },
            {
              id: uid('w'),
              elType: 'widget',
              widgetType: 'button',
              settings: {
                text: 'Explore Components',
                link: '#features',
                align: 'center',
                size: 'lg',
                background_color: '#39b54a',
                text_color: '#ffffff',
                border_radius: 4
              }
            }
          ]
        }
      ]
    },
    {
      id: uid('sec'),
      elType: 'section',
      structure: 10,
      settings: {
        background_color: '#ffffff',
        background_gradient: '',
        padding_top: 28,
        padding_bottom: 20,
        padding_left: 20,
        padding_right: 20,
        content_width: 'boxed'
      },
      elements: [
        {
          id: uid('col'),
          elType: 'column',
          width: 100,
          settings: { padding: 0 },
          elements: [
            {
              id: uid('w'),
              elType: 'widget',
              widgetType: 'banner-slider',
              settings: JSON.parse(JSON.stringify(WIDGETS.find(w => w.type === 'banner-slider').defaults))
            }
          ]
        }
      ]
    },
    {
      id: uid('sec'),
      elType: 'section',
      structure: 30,
      settings: {
        background_color: '#ffffff',
        background_gradient: '',
        padding_top: 56,
        padding_bottom: 48,
        padding_left: 24,
        padding_right: 24,
        content_width: 'boxed'
      },
      elements: [
        {
          id: uid('col'),
          elType: 'column',
          width: 33.33,
          settings: { padding: 14 },
          elements: [
            {
              id: uid('w'),
              elType: 'widget',
              widgetType: 'icon-box',
              settings: {
                icon: 'fa fa-bolt',
                title_text: 'Lightweight Footprint',
                description_text: 'Minimal CSS and modular assets keep page delivery fast on desktop and mobile.',
                position: 'top',
                align: 'center',
                primary_color: '#B7084E',
                title_color: '#495157',
                text_color: '#6d7882'
              }
            }
          ]
        },
        {
          id: uid('col'),
          elType: 'column',
          width: 33.33,
          settings: { padding: 14 },
          elements: [
            {
              id: uid('w'),
              elType: 'widget',
              widgetType: 'icon-box',
              settings: {
                icon: 'fa fa-desktop',
                title_text: 'Responsive Preview',
                description_text: 'Switch seamlessly between Desktop, Tablet (768px), and Mobile (360px) viewports.',
                position: 'top',
                align: 'center',
                primary_color: '#B7084E',
                title_color: '#495157',
                text_color: '#6d7882'
              }
            }
          ]
        },
        {
          id: uid('col'),
          elType: 'column',
          width: 33.33,
          settings: { padding: 14 },
          elements: [
            {
              id: uid('w'),
              elType: 'widget',
              widgetType: 'icon-box',
              settings: {
                icon: 'fa fa-code',
                title_text: 'Clean Code Output',
                description_text: 'Export semantic HTML pages powered directly by the original Embroidery stylesheet.',
                position: 'top',
                align: 'center',
                primary_color: '#B7084E',
                title_color: '#495157',
                text_color: '#6d7882'
              }
            }
          ]
        }
      ]
    },
    {
      id: uid('sec'),
      elType: 'section',
      structure: 20,
      settings: {
        background_color: '#f1f3f5',
        background_gradient: '',
        padding_top: 56,
        padding_bottom: 56,
        padding_left: 24,
        padding_right: 24,
        content_width: 'boxed',
        shape_divider_top: 'tilt',
        shape_divider_top_color: '#ffffff',
        shape_divider_top_height: 36,
        shape_divider_top_flip: false
      },
      elements: [
        {
          id: uid('col'),
          elType: 'column',
          width: 50,
          settings: { padding: 14 },
          elements: [
            {
              id: uid('w'),
              elType: 'widget',
              widgetType: 'menu-anchor',
              settings: { anchor: 'features' }
            },
            {
              id: uid('w'),
              elType: 'widget',
              widgetType: 'heading',
              settings: {
                title: 'Core Web Vitals Targets',
                header_size: 'h2',
                align: 'left',
                title_color: '#495157',
                font_family: 'Roboto',
                font_size: 28,
                font_weight: '600',
                link: ''
              }
            },
            {
              id: uid('w'),
              elType: 'widget',
              widgetType: 'progress',
              settings: {
                title: 'LCP Optimization (< 2.5s)',
                inner_text: 'Target Achieved',
                percent: 96,
                bar_color: '#39b54a',
                bar_bg_color: '#d5dadf'
              }
            },
            {
              id: uid('w'),
              elType: 'widget',
              widgetType: 'progress',
              settings: {
                title: 'Layout Stability (CLS < 0.1)',
                inner_text: 'Minimal Shift',
                percent: 94,
                bar_color: '#B7084E',
                bar_bg_color: '#d5dadf'
              }
            },
            {
              id: uid('w'),
              elType: 'widget',
              widgetType: 'icon-list',
              settings: {
                items: [
                  { text: '26 authentic Embroidery widgets ready to drag & drop', icon: 'fa fa-check-circle' },
                  { text: '12 responsive column structure presets', icon: 'fa fa-check-circle' },
                  { text: 'Live undo/redo history and template library', icon: 'fa fa-check-circle' }
                ],
                icon_color: '#39b54a',
                text_color: '#495157',
                space_between: 10
              }
            }
          ]
        },
        {
          id: uid('col'),
          elType: 'column',
          width: 50,
          settings: { padding: 14 },
          elements: [
            {
              id: uid('w'),
              elType: 'widget',
              widgetType: 'tabs',
              settings: {
                tabs: [
                  { tab_title: 'Architecture', tab_content: 'Built with semantic sections, flexbox columns, and modular CSS rules from Embroidery frontend.min.css.' },
                  { tab_title: 'Templates', tab_content: 'Open the Template Library to insert predesigned layouts, save custom pages, or import/export JSON templates.' },
                  { tab_title: 'History', tab_content: 'Use Ctrl+Z / Ctrl+Y or open the History footer icon to inspect actions and restore saved revisions.' }
                ],
                accent_color: '#B7084E'
              }
            },
            {
              id: uid('w'),
              elType: 'widget',
              widgetType: 'spacer',
              settings: { space: 12 }
            },
            {
              id: uid('w'),
              elType: 'widget',
              widgetType: 'counter',
              settings: {
                starting_number: 0,
                ending_number: 98,
                prefix: '',
                suffix: '/100',
                title: 'Target Performance Score',
                number_color: '#B7084E',
                title_color: '#55595c'
              }
            }
          ]
        }
      ]
    },
    {
      id: uid('sec'),
      elType: 'section',
      structure: 20,
      settings: {
        background_color: '#ffffff',
        background_gradient: '',
        padding_top: 48,
        padding_bottom: 56,
        padding_left: 24,
        padding_right: 24,
        content_width: 'boxed'
      },
      elements: [
        {
          id: uid('col'),
          elType: 'column',
          width: 50,
          settings: { padding: 14 },
          elements: [
            {
              id: uid('w'),
              elType: 'widget',
              widgetType: 'accordion',
              settings: {
                items: [
                  { title: 'How do I edit any element?', content: 'Click directly on a section, column, or widget in the canvas to open its Content, Style, and Advanced controls in the left panel.' },
                  { title: 'How do I add shape dividers?', content: 'Select a section and open the Style tab to choose any of the 18 bundled SVG dividers.' }
                ],
                accent_color: '#495157'
              }
            }
          ]
        },
        {
          id: uid('col'),
          elType: 'column',
          width: 50,
          settings: { padding: 14 },
          elements: [
            {
              id: uid('w'),
              elType: 'widget',
              widgetType: 'testimonial',
              settings: {
                content: 'Clean markup, snappy live preview, and zero unnecessary framework bloat. Embroidery keeps page building fast and straightforward.',
                name: 'Alex Rivera',
                job: 'Frontend Architect',
                image: '/assets/images/placeholder.png',
                align: 'center'
              }
            }
          ]
        }
      ]
    }
  ];
}

// Local JSON file-backed store (persists across server restarts)
const pages = new Map();
const revisions = new Map();
const templates = new Map();
const mediaItems = new Map();

let globalSchemes = {
  colors: {
    primary: '#495157',
    secondary: '#6d7882',
    text: '#55595c',
    accent: '#B7084E'
  },
  typography: {
    primary_font: 'Roboto',
    secondary_font: 'Roboto Slab',
    body_font: 'Roboto',
    accent_font: 'Roboto'
  }
};

const DEFAULT_MENU_SETTINGS = {
  trigger_mode: 'hover',
  panel_animation: 'fade-up',
  mobile_mode: 'slide-right',
  desktop_fullscreen_toggle: false,
  breakpoint: 960,
  menu_align: 'center',
  gap: 26,
  font_size: 14,
  hover_underline: true,
  smooth_transition: true,
  panel_radius: 6,
  panel_bg: '#ffffff',
  panel_text: '#2d343a',
  panel_muted: '#6d7882',
  panel_border: '#e6e9ec'
};

const DEFAULT_HEADER = {
  enabled: true,
  layout: 'classic',
  brand_name: 'Embroidery',
  logo_url: '/assets/images/vibe-logo-mark.svg',
  brand_link: '/',
  width_mode: 'boxed',
  height: 70,
  sticky: true,
  has_border: true,
  bg_color: '#ffffff',
  text_color: '#2d343a',
  accent_color: '#B7084E',
  border_color: '#e6e9ec',
  transparent_overlay: false,
  scrolled_bg: '#ffffff',
  scrolled_text_color: '#2d343a',
  top_bar_enabled: false,
  top_bar_text: 'Performance-first page builder — clean semantic HTML & zero bloat.',
  top_bar_bg: '#1c1d21',
  top_bar_color: '#f1f3f5',
  show_cta: true,
  cta_text: 'Get Started',
  cta_link: '#features',
  menu_settings: { ...DEFAULT_MENU_SETTINGS },
  menu_items: [
    { label: 'Home', url: '#', menu_type: 'link' },
    { label: 'Features', url: '#features', menu_type: 'link' },
    { label: 'Showcase', url: '#showcase', menu_type: 'link' },
    { label: 'About', url: '#about', menu_type: 'link' },
    { label: 'Contact', url: '#contact', menu_type: 'link' }
  ]
};

const DEFAULT_FOOTER = {
  enabled: true,
  layout: 'columns-4',
  brand_name: 'Embroidery',
  logo_url: '/assets/images/vibe-logo-mark.svg',
  description: 'Lightweight, performance-first page builder designed for Core Web Vitals optimization and clean semantic HTML.',
  width_mode: 'boxed',
  has_border: true,
  bg_color: '#1c1d21',
  bottom_bg: '#151619',
  text_color: '#c9cfd6',
  heading_color: '#ffffff',
  accent_color: '#B7084E',
  border_color: '#2c2f36',
  copyright: '© 2026 Embroidery. All rights reserved.',
  show_socials: true,
  socials: [
    { icon: 'fa fa-facebook', url: '#', label: 'Facebook' },
    { icon: 'fa fa-twitter', url: '#', label: 'Twitter' },
    { icon: 'fa fa-github', url: '#', label: 'GitHub' },
    { icon: 'fa fa-linkedin', url: '#', label: 'LinkedIn' }
  ],
  columns: [
    {
      title: 'Product',
      links: [
        { label: 'Page Builder', url: '#' },
        { label: 'Banner Slider', url: '#' },
        { label: 'Icon Library', url: '#' },
        { label: 'Templates', url: '#' }
      ]
    },
    {
      title: 'Company',
      links: [
        { label: 'About Us', url: '#' },
        { label: 'Careers', url: '#' },
        { label: 'Blog', url: '#' },
        { label: 'Contact', url: '#' }
      ]
    },
    {
      title: 'Resources',
      links: [
        { label: 'Documentation', url: '#' },
        { label: 'Performance Guide', url: '#' },
        { label: 'Export HTML', url: '#' },
        { label: 'Support', url: '#' }
      ]
    }
  ]
};

let siteChrome = {
  header: JSON.parse(JSON.stringify(DEFAULT_HEADER)),
  footer: JSON.parse(JSON.stringify(DEFAULT_FOOTER))
};

function seedData() {
  const homeId = 'home';
  const homeElements = createInitialHomeElements();
  const timestamp = nowIso();

  pages.set(homeId, {
    id: homeId,
    title: 'Embroidery Landing Page',
    status: 'publish',
    settings: {
      page_background: '#ffffff',
      canvas_mode: true,
      hide_title: true
    },
    elements: homeElements,
    updatedAt: timestamp,
    createdAt: timestamp
  });

  revisions.set(homeId, [
    {
      id: uid('rev'),
      label: 'Initial Published Version',
      author: 'Editor',
      createdAt: timestamp,
      status: 'publish',
      elements: JSON.parse(JSON.stringify(homeElements))
    }
  ]);

  const seedTemplates = [
    {
      id: 'tpl_hero_landing',
      title: 'Performance Landing Hero',
      source: 'remote',
      type: 'page',
      author: 'Embroidery',
      favorite: true,
      date: '2026-01-10',
      trendIndex: 95,
      popularityIndex: 98,
      description: 'Gradient hero with SVG wave divider, feature columns, and metrics.',
      elements: createInitialHomeElements()
    },
    {
      id: 'tpl_product_launch',
      title: 'Minimal Product Launch',
      source: 'remote',
      type: 'page',
      author: 'Embroidery',
      favorite: false,
      date: '2026-01-18',
      trendIndex: 88,
      popularityIndex: 84,
      description: 'High-contrast announcement layout with video embed, alert, and CTA.',
      elements: [
        {
          id: uid('sec'),
          elType: 'section',
          structure: 10,
          settings: {
            background_color: '#2C2C2C',
            background_gradient: '',
            padding_top: 72,
            padding_bottom: 72,
            padding_left: 24,
            padding_right: 24,
            content_width: 'boxed',
            shape_divider_bottom: 'pyramids',
            shape_divider_bottom_color: '#ffffff',
            shape_divider_bottom_height: 44,
            shape_divider_bottom_flip: false
          },
          elements: [
            {
              id: uid('col'),
              elType: 'column',
              width: 100,
              settings: { padding: 12 },
              elements: [
                {
                  id: uid('w'),
                  elType: 'widget',
                  widgetType: 'heading',
                  settings: {
                    title: 'Ship Faster Pages Today',
                    header_size: 'h1',
                    align: 'center',
                    title_color: '#ffffff',
                    font_family: 'Roboto',
                    font_size: 42,
                    font_weight: '700',
                    link: ''
                  }
                },
                {
                  id: uid('w'),
                  elType: 'widget',
                  widgetType: 'text-editor',
                  settings: {
                    text: 'A minimal canvas engineered to keep Time to First Byte low and layout stability rock solid.',
                    align: 'center',
                    text_color: '#d5dadf',
                    font_size: 16,
                    line_height: 1.6
                  }
                },
                {
                  id: uid('w'),
                  elType: 'widget',
                  widgetType: 'button',
                  settings: {
                    text: 'Get Started Free',
                    link: '#',
                    align: 'center',
                    size: 'md',
                    background_color: '#B7084E',
                    text_color: '#ffffff',
                    border_radius: 3
                  }
                }
              ]
            }
          ]
        },
        {
          id: uid('sec'),
          elType: 'section',
          structure: 20,
          settings: {
            background_color: '#ffffff',
            background_gradient: '',
            padding_top: 48,
            padding_bottom: 48,
            padding_left: 24,
            padding_right: 24,
            content_width: 'boxed'
          },
          elements: [
            {
              id: uid('col'),
              elType: 'column',
              width: 50,
              settings: { padding: 12 },
              elements: [
                {
                  id: uid('w'),
                  elType: 'widget',
                  widgetType: 'image-box',
                  settings: {
                    image: '/assets/images/placeholder.png',
                    title_text: 'Visual Editing',
                    description_text: 'Customize colors, typography, spacing, and shape dividers with instant preview.',
                    align: 'left',
                    title_color: '#495157',
                    text_color: '#6d7882'
                  }
                }
              ]
            },
            {
              id: uid('col'),
              elType: 'column',
              width: 50,
              settings: { padding: 12 },
              elements: [
                {
                  id: uid('w'),
                  elType: 'widget',
                  widgetType: 'alert',
                  settings: {
                    alert_type: 'success',
                    alert_title: 'Optimized Output',
                    alert_description: 'Every exported page uses semantic HTML5 and minified Embroidery styles.',
                    show_dismiss: true
                  }
                },
                {
                  id: uid('w'),
                  elType: 'widget',
                  widgetType: 'spacer',
                  settings: { space: 14 }
                },
                {
                  id: uid('w'),
                  elType: 'widget',
                  widgetType: 'social-icons',
                  settings: {
                    align: 'left',
                    shape: 'rounded',
                    size: 16,
                    items: [
                      { network: 'github', icon: 'fa fa-github', color: '#333333', url: '#' },
                      { network: 'twitter', icon: 'fa fa-twitter', color: '#1da1f2', url: '#' },
                      { network: 'linkedin', icon: 'fa fa-linkedin', color: '#0077b5', url: '#' }
                    ]
                  }
                }
              ]
            }
          ]
        }
      ]
    },
    {
      id: 'tpl_metrics_section',
      title: 'Stats & Social Proof Row',
      source: 'remote',
      type: 'section',
      author: 'Embroidery',
      favorite: true,
      date: '2026-01-24',
      trendIndex: 91,
      popularityIndex: 90,
      description: 'Three-column counter row for highlighting key metrics.',
      elements: [
        {
          id: uid('sec'),
          elType: 'section',
          structure: 30,
          settings: {
            background_color: '#f7f7f7',
            background_gradient: '',
            padding_top: 48,
            padding_bottom: 48,
            padding_left: 24,
            padding_right: 24,
            content_width: 'boxed'
          },
          elements: [
            {
              id: uid('col'),
              elType: 'column',
              width: 33.33,
              settings: { padding: 12 },
              elements: [
                {
                  id: uid('w'),
                  elType: 'widget',
                  widgetType: 'counter',
                  settings: {
                    starting_number: 0,
                    ending_number: 50,
                    prefix: '',
                    suffix: '%',
                    title: 'Smaller Footprint',
                    number_color: '#B7084E',
                    title_color: '#55595c'
                  }
                }
              ]
            },
            {
              id: uid('col'),
              elType: 'column',
              width: 33.33,
              settings: { padding: 12 },
              elements: [
                {
                  id: uid('w'),
                  elType: 'widget',
                  widgetType: 'counter',
                  settings: {
                    starting_number: 0,
                    ending_number: 95,
                    prefix: '',
                    suffix: '+',
                    title: 'Lighthouse Score',
                    number_color: '#39b54a',
                    title_color: '#55595c'
                  }
                }
              ]
            },
            {
              id: uid('col'),
              elType: 'column',
              width: 33.33,
              settings: { padding: 12 },
              elements: [
                {
                  id: uid('w'),
                  elType: 'widget',
                  widgetType: 'counter',
                  settings: {
                    starting_number: 0,
                    ending_number: 18,
                    prefix: '',
                    suffix: '',
                    title: 'SVG Shape Dividers',
                    number_color: '#495157',
                    title_color: '#55595c'
                  }
                }
              ]
            }
          ]
        }
      ]
    },
    {
      id: 'tpl_contact_split',
      title: 'Contact & Map Split',
      source: 'remote',
      type: 'section',
      author: 'Embroidery',
      favorite: false,
      date: '2026-01-29',
      trendIndex: 76,
      popularityIndex: 79,
      description: 'Two-column layout pairing contact details with an embedded map.',
      elements: [
        {
          id: uid('sec'),
          elType: 'section',
          structure: 20,
          settings: {
            background_color: '#ffffff',
            background_gradient: '',
            padding_top: 48,
            padding_bottom: 48,
            padding_left: 24,
            padding_right: 24,
            content_width: 'boxed'
          },
          elements: [
            {
              id: uid('col'),
              elType: 'column',
              width: 50,
              settings: { padding: 12 },
              elements: [
                {
                  id: uid('w'),
                  elType: 'widget',
                  widgetType: 'heading',
                  settings: {
                    title: 'Visit Our Studio',
                    header_size: 'h2',
                    align: 'left',
                    title_color: '#495157',
                    font_family: 'Roboto',
                    font_size: 28,
                    font_weight: '600',
                    link: ''
                  }
                },
                {
                  id: uid('w'),
                  elType: 'widget',
                  widgetType: 'icon-list',
                  settings: {
                    items: [
                      { text: 'London Eye, Westminster Bridge Rd', icon: 'fa fa-map-marker' },
                      { text: 'hello@embroidery.example', icon: 'fa fa-envelope' },
                      { text: 'Mon - Fri, 09:00 - 18:00', icon: 'fa fa-clock-o' }
                    ],
                    icon_color: '#B7084E',
                    text_color: '#55595c',
                    space_between: 12
                  }
                }
              ]
            },
            {
              id: uid('col'),
              elType: 'column',
              width: 50,
              settings: { padding: 12 },
              elements: [
                {
                  id: uid('w'),
                  elType: 'widget',
                  widgetType: 'google_maps',
                  settings: {
                    address: 'London Eye, London, United Kingdom',
                    zoom: 13,
                    height: 240
                  }
                }
              ]
            }
          ]
        }
      ]
    },
    {
      id: 'tpl_banner_slider_showcase',
      title: 'Pro Banner Slider Showcase',
      source: 'remote',
      type: 'section',
      author: 'Embroidery',
      favorite: true,
      date: '2026-02-04',
      trendIndex: 99,
      popularityIndex: 97,
      description: 'Standalone responsive Banner Slider with 9 transitions, 6 display modes, and 7 slide styles.',
      elements: [
        {
          id: uid('sec'),
          elType: 'section',
          structure: 10,
          settings: {
            background_color: '#ffffff',
            background_gradient: '',
            padding_top: 20,
            padding_bottom: 20,
            padding_left: 16,
            padding_right: 16,
            content_width: 'full'
          },
          elements: [
            {
              id: uid('col'),
              elType: 'column',
              width: 100,
              settings: { padding: 0 },
              elements: [
                {
                  id: uid('w'),
                  elType: 'widget',
                  widgetType: 'banner-slider',
                  settings: JSON.parse(JSON.stringify(WIDGETS.find(w => w.type === 'banner-slider').defaults))
                }
              ]
            }
          ]
        }
      ]
    }
  ];

  seedTemplates.forEach((tpl) => templates.set(tpl.id, tpl));
}

function saveStore() {
  try {
    fs.mkdirSync(DATA_DIR, { recursive: true });
    const payload = {
      version: 1,
      savedAt: nowIso(),
      pages: Array.from(pages.entries()),
      revisions: Array.from(revisions.entries()),
      templates: Array.from(templates.entries()),
      mediaItems: Array.from(mediaItems.entries()),
      globalSchemes,
      siteChrome
    };
    const tmpFile = `${STORE_FILE}.tmp`;
    fs.writeFileSync(tmpFile, JSON.stringify(payload, null, 2), 'utf8');
    fs.renameSync(tmpFile, STORE_FILE);
  } catch (err) {
    console.error('Failed to persist data store:', err.message);
  }
}

function loadStore() {
  if (!fs.existsSync(STORE_FILE)) {
    seedData();
    saveStore();
    return;
  }
  try {
    const raw = JSON.parse(fs.readFileSync(STORE_FILE, 'utf8'));
    pages.clear();
    revisions.clear();
    templates.clear();
    mediaItems.clear();
    (raw.pages || []).forEach(([k, v]) => pages.set(k, v));
    (raw.revisions || []).forEach(([k, v]) => revisions.set(k, v));
    (raw.templates || []).forEach(([k, v]) => templates.set(k, v));
    (raw.mediaItems || []).forEach(([k, v]) => {
      if (v && typeof v === 'object' && v.url) mediaItems.set(k, v);
    });
    if (raw.globalSchemes && typeof raw.globalSchemes === 'object') {
      globalSchemes = raw.globalSchemes;
    }
    if (raw.siteChrome && typeof raw.siteChrome === 'object') {
      siteChrome = {
        header: sanitizeHeader(raw.siteChrome.header, DEFAULT_HEADER),
        footer: sanitizeFooter(raw.siteChrome.footer, DEFAULT_FOOTER)
      };
    }
    if (!pages.size) {
      seedData();
      saveStore();
    }
  } catch (err) {
    console.error('Failed to load store.json, reseeding:', err.message);
    pages.clear();
    revisions.clear();
    templates.clear();
    mediaItems.clear();
    seedData();
    saveStore();
  }
}

function detectImageMime(buffer) {
  if (!Buffer.isBuffer(buffer) || buffer.length < 12) return null;
  // PNG
  if (buffer[0] === 0x89 && buffer[1] === 0x50 && buffer[2] === 0x4e && buffer[3] === 0x47) {
    return { mime: 'image/png', ext: '.png' };
  }
  // JPEG
  if (buffer[0] === 0xff && buffer[1] === 0xd8 && buffer[2] === 0xff) {
    return { mime: 'image/jpeg', ext: '.jpg' };
  }
  // GIF
  if (buffer[0] === 0x47 && buffer[1] === 0x49 && buffer[2] === 0x46 && buffer[3] === 0x38) {
    return { mime: 'image/gif', ext: '.gif' };
  }
  // WebP
  if (
    buffer.subarray(0, 4).toString('ascii') === 'RIFF' &&
    buffer.subarray(8, 12).toString('ascii') === 'WEBP'
  ) {
    return { mime: 'image/webp', ext: '.webp' };
  }
  return null;
}

function listBuiltInMedia() {
  if (!fs.existsSync(ASSETS_IMAGES_DIR)) return [];
  const mimeByExt = {
    '.png': 'image/png',
    '.jpg': 'image/jpeg',
    '.jpeg': 'image/jpeg',
    '.gif': 'image/gif',
    '.webp': 'image/webp',
    '.svg': 'image/svg+xml'
  };
  return fs.readdirSync(ASSETS_IMAGES_DIR)
    .filter(name => Object.prototype.hasOwnProperty.call(mimeByExt, path.extname(name).toLowerCase()))
    .map(name => {
      const full = path.join(ASSETS_IMAGES_DIR, name);
      const stat = fs.statSync(full);
      const ext = path.extname(name).toLowerCase();
      return {
        id: `builtin_${name}`,
        name,
        url: `/assets/images/${name}`,
        mime: mimeByExt[ext] || 'image/png',
        size: stat.size,
        source: 'builtin',
        alt: name.replace(/\.[^.]+$/, '').replace(/[-_]+/g, ' '),
        createdAt: stat.mtime.toISOString()
      };
    });
}

loadStore();

// Escape helper for clean HTML export
function escHtml(str) {
  return String(str ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function safeUrl(url) {
  const s = String(url ?? '').trim();
  if (!s) return '#';
  if (s.startsWith('/') || s.startsWith('#') || s.startsWith('https://') || s.startsWith('http://')) {
    return s;
  }
  return '#';
}

function sanitizeStyleAttr(raw) {
  const allowed = new Set(['color', 'background-color', 'text-align', 'font-size', 'font-weight', 'font-style', 'text-decoration']);
  const safeParts = [];
  String(raw || '').split(';').forEach(decl => {
    const idx = decl.indexOf(':');
    if (idx === -1) return;
    const prop = decl.slice(0, idx).trim().toLowerCase();
    const val = decl.slice(idx + 1).trim();
    if (!allowed.has(prop)) return;
    if (!val || /url\s*\(|expression\s*\(|javascript:/i.test(val)) return;
    safeParts.push(`${prop}:${val}`);
  });
  return safeParts.join(';');
}

function sanitizeRichHtml(input) {
  const raw = String(input ?? '');
  if (!raw) return '';
  if (!/[<>]/.test(raw)) {
    return escHtml(raw).replace(/\n/g, '<br>');
  }
  const allowedTags = new Set([
    'p', 'br', 'b', 'strong', 'i', 'em', 'u', 's', 'strike', 'del',
    'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ol', 'li',
    'blockquote', 'a', 'span', 'div', 'sub', 'sup', 'code', 'pre', 'hr'
  ]);
  const voidTags = new Set(['br', 'hr']);
  // Strip dangerous container elements completely
  const stripped = raw
    .replace(/<(script|style|iframe|object|embed|svg|math|noscript)\b[^>]*>[\s\S]*?<\/\1>/gi, '')
    .replace(/<!--[\s\S]*?-->/g, '');

  return stripped.replace(/<\/?([a-zA-Z0-9-]+)([^>]*)>/g, (match, tagName, attrs) => {
    const tag = tagName.toLowerCase();
    if (!allowedTags.has(tag)) return '';
    const isClose = match.startsWith('</');
    if (isClose) {
      return voidTags.has(tag) ? '' : `</${tag}>`;
    }
    const cleanAttrs = [];
    const attrRe = /([a-zA-Z-]+)\s*=\s*(?:"([^"]*)"|'([^']*)'|([^\s"'=<>`]+))/g;
    let m;
    let hasBlankTarget = false;
    while ((m = attrRe.exec(attrs)) !== null) {
      const name = m[1].toLowerCase();
      const val = m[2] ?? m[3] ?? m[4] ?? '';
      if (tag === 'a' && name === 'href') {
        cleanAttrs.push(`href="${escHtml(safeUrl(val))}"`);
      } else if (tag === 'a' && name === 'target' && val === '_blank') {
        hasBlankTarget = true;
        cleanAttrs.push('target="_blank"');
      } else if (name === 'style') {
        const cleanStyle = sanitizeStyleAttr(val);
        if (cleanStyle) cleanAttrs.push(`style="${escHtml(cleanStyle)}"`);
      }
    }
    if (tag === 'a' && hasBlankTarget) {
      cleanAttrs.push('rel="noopener noreferrer"');
    }
    const attrStr = cleanAttrs.length ? ' ' + cleanAttrs.join(' ') : '';
    return voidTags.has(tag) ? `<${tag}${attrStr}>` : `<${tag}${attrStr}>`;
  });
}

function renderWidgetHtml(w) {
  const s = w.settings || {};
  switch (w.widgetType) {
    case 'heading': {
      const tag = ['h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div'].includes(s.header_size) ? s.header_size : 'h2';
      const style = `text-align:${escHtml(s.align || 'left')};color:${escHtml(s.title_color || '#495157')};font-size:${Number(s.font_size) || 28}px;font-weight:${escHtml(s.font_weight || '600')};font-family:'${escHtml(s.font_family || 'Roboto')}',sans-serif;margin:0 0 12px;line-height:1.25;`;
      const inner = s.link ? `<a href="${escHtml(safeUrl(s.link))}" style="color:inherit;text-decoration:none;">${escHtml(s.title)}</a>` : escHtml(s.title);
      return `<${tag} class="embroidery-heading-title" style="${style}">${inner}</${tag}>`;
    }
    case 'text-editor':
      return `<div class="embroidery-text-editor emb-richtext" style="text-align:${escHtml(s.align || 'left')};color:${escHtml(s.text_color || '#6d7882')};font-size:${Number(s.font_size) || 15}px;line-height:${Number(s.line_height) || 1.65};margin-bottom:12px;">${sanitizeRichHtml(s.text)}</div>`;
    case 'image':
      return `<figure style="text-align:${escHtml(s.align || 'center')};margin:0 0 12px;"><img src="${escHtml(safeUrl(s.url))}" alt="${escHtml(s.alt || '')}" style="max-width:100%;width:${Number(s.width) || 100}%;border-radius:${Number(s.border_radius) || 0}px;" loading="lazy">${s.caption ? `<figcaption style="font-size:13px;color:#818a91;margin-top:6px;">${escHtml(s.caption)}</figcaption>` : ''}</figure>`;
    case 'button':
      return `<div style="text-align:${escHtml(s.align || 'left')};margin-bottom:12px;"><a href="${escHtml(safeUrl(s.link))}" class="embroidery-button embroidery-size-${escHtml(s.size || 'md')}" style="display:inline-block;background:${escHtml(s.background_color || '#39b54a')};color:${escHtml(s.text_color || '#ffffff')};border-radius:${Number(s.border_radius) || 3}px;padding:12px 24px;text-decoration:none;font-weight:500;">${escHtml(s.text || 'Button')}</a></div>`;
    case 'divider':
      return `<div style="padding:${Number(s.gap) || 15}px 0;text-align:${escHtml(s.align || 'center')};"><span style="display:inline-block;width:${Number(s.width) || 100}%;border-top:${Number(s.weight) || 1}px ${escHtml(s.style || 'solid')} ${escHtml(s.color || '#d5dadf')};"></span></div>`;
    case 'spacer':
      return `<div style="height:${Number(s.space) || 40}px;"></div>`;
    case 'icon':
      return `<div style="text-align:${escHtml(s.align || 'center')};font-size:${Number(s.size) || 48}px;color:${escHtml(s.primary_color || '#B7084E')};margin-bottom:12px;"><i class="${escHtml(s.icon || 'fa fa-star')}"></i></div>`;
    case 'icon-box':
      return `<div class="embroidery-icon-box-wrapper" style="text-align:${escHtml(s.align || 'center')};padding:10px;"><div style="font-size:36px;color:${escHtml(s.primary_color || '#B7084E')};margin-bottom:12px;"><i class="${escHtml(s.icon || 'fa fa-bolt')}"></i></div><h3 style="color:${escHtml(s.title_color || '#495157')};font-size:19px;margin:0 0 8px;">${escHtml(s.title_text)}</h3><p style="color:${escHtml(s.text_color || '#6d7882')};font-size:14px;line-height:1.6;margin:0;">${escHtml(s.description_text)}</p></div>`;
    case 'image-box':
      return `<div style="text-align:${escHtml(s.align || 'center')};"><img src="${escHtml(safeUrl(s.image))}" alt="${escHtml(s.title_text)}" style="max-width:100%;border-radius:3px;margin-bottom:12px;" loading="lazy"><h3 style="color:${escHtml(s.title_color || '#495157')};font-size:19px;margin:0 0 8px;">${escHtml(s.title_text)}</h3><p style="color:${escHtml(s.text_color || '#6d7882')};font-size:14px;line-height:1.6;margin:0;">${escHtml(s.description_text)}</p></div>`;
    case 'icon-list':
      return `<ul style="list-style:none;padding:0;margin:0;">${(s.items || []).map(it => `<li style="display:flex;align-items:center;gap:10px;margin-bottom:${Number(s.space_between) || 8}px;color:${escHtml(s.text_color || '#55595c')};font-size:15px;"><i class="${escHtml(it.icon || 'fa fa-check')}" style="color:${escHtml(s.icon_color || '#39b54a')};"></i><span>${escHtml(it.text)}</span></li>`).join('')}</ul>`;
    case 'counter':
      return `<div style="text-align:center;padding:12px;"><div style="font-size:48px;font-weight:700;color:${escHtml(s.number_color || '#B7084E')};line-height:1.1;">${escHtml(s.prefix || '')}${Number(s.ending_number) || 0}${escHtml(s.suffix || '')}</div><div style="font-size:15px;color:${escHtml(s.title_color || '#55595c')};margin-top:6px;">${escHtml(s.title || '')}</div></div>`;
    case 'progress':
      return `<div style="margin-bottom:16px;"><div style="font-size:14px;font-weight:500;color:#495157;margin-bottom:6px;">${escHtml(s.title || '')}</div><div style="background:${escHtml(s.bar_bg_color || '#eceeef')};height:30px;border-radius:3px;overflow:hidden;"><div style="width:${Math.max(0, Math.min(100, Number(s.percent) || 0))}%;background:${escHtml(s.bar_color || '#39b54a')};color:#fff;height:100%;display:flex;justify-content:space-between;align-items:center;padding:0 12px;font-size:12px;"><span>${escHtml(s.inner_text || '')}</span><span>${Number(s.percent) || 0}%</span></div></div></div>`;
    case 'testimonial':
      return `<blockquote style="margin:0;padding:18px;text-align:${escHtml(s.align || 'center')};"><p style="font-style:italic;font-size:16px;color:#55595c;line-height:1.6;margin:0 0 14px;">"${escHtml(s.content || '')}"</p><footer><strong>${escHtml(s.name || '')}</strong><div style="font-size:13px;color:#818a91;">${escHtml(s.job || '')}</div></footer></blockquote>`;
    case 'alert': {
      const palette = {
        info: { bg: '#d9edf7', border: '#bce8f1', text: '#31708f' },
        success: { bg: '#dff0d8', border: '#d6e9c6', text: '#3c763d' },
        warning: { bg: '#fcf8e3', border: '#faebcc', text: '#8a6d3b' },
        danger: { bg: '#f2dede', border: '#ebccd1', text: '#a94442' }
      }[s.alert_type] || { bg: '#d9edf7', border: '#bce8f1', text: '#31708f' };
      return `<div style="padding:15px 18px;background:${palette.bg};border-left:5px solid ${palette.border};color:${palette.text};border-radius:2px;"><div style="font-weight:700;margin-bottom:4px;">${escHtml(s.alert_title || '')}</div><div style="font-size:14px;">${escHtml(s.alert_description || '')}</div></div>`;
    }
    case 'menu-anchor':
      return `<div id="${escHtml(s.anchor || '')}"></div>`;
    case 'shortcode':
      return `<div style="padding:10px 14px;background:#f7f7f7;border:1px solid #d5dadf;font-family:monospace;font-size:13px;color:#495157;">${escHtml(s.shortcode || '')}</div>`;
    case 'social-icons':
      return `<div style="text-align:${escHtml(s.align || 'center')};">${(s.items || []).map(it => `<a href="${escHtml(safeUrl(it.url))}" style="display:inline-flex;align-items:center;justify-content:center;width:36px;height:36px;margin:0 4px;background:${escHtml(it.color || '#555')};color:#fff;border-radius:${s.shape === 'circle' ? '50%' : s.shape === 'square' ? '0' : '4px'};text-decoration:none;"><i class="${escHtml(it.icon || 'fa fa-link')}"></i></a>`).join('')}</div>`;
    case 'banner-slider':
      return renderBannerSliderSsr(w);
    default:
      return `<div style="padding:10px;color:#6d7882;font-size:13px;">[${escHtml(w.widgetType)}]</div>`;
  }
}

let cachedBannerCss = null;
let cachedBannerJs = null;

function getBannerFrontendAssets() {
  if (cachedBannerCss === null) {
    try { cachedBannerCss = fs.readFileSync(path.join(__dirname, 'public', 'banner-slider.css'), 'utf8'); } catch (_) { cachedBannerCss = ''; }
  }
  if (cachedBannerJs === null) {
    try { cachedBannerJs = fs.readFileSync(path.join(__dirname, 'public', 'banner-slider.js'), 'utf8'); } catch (_) { cachedBannerJs = ''; }
  }
  return { css: cachedBannerCss, js: cachedBannerJs };
}

function pageUsesBannerSlider(page) {
  return (page.elements || []).some(sec =>
    (sec.elements || []).some(col =>
      (col.elements || []).some(w => w.widgetType === 'banner-slider')
    )
  );
}

function renderBannerSliderSsr(w) {
  const s = w.settings || {};
  const slides = Array.isArray(s.slides) && s.slides.length ? s.slides : [];
  if (!slides.length) return '';
  const total = slides.length;
  const displayMode = String(s.display_mode || 'fullwidth');
  const slideStyle = String(s.slide_style || 'overlay');
  const transition = String(s.transition || 'ken-burns');
  const effectiveTrans = (displayMode === 'multi' || displayMode === 'coverflow') ? 'slide' : transition;
  const arrowStyle = String(s.arrow_style || 'minimal');
  const paginationStyle = String(s.pagination_style || 'thumbnails');
  const thumbPosition = s.thumb_position === 'overlay' ? 'overlay' : 'below';
  const skin = s.skin === 'light' ? 'light' : 'dark';
  const timerStyle = ['circle', 'bar', 'none'].includes(s.timer_style) ? s.timer_style : (s.show_progress_bar ? 'bar' : 'circle');
  const isSplit = displayMode === 'split' || slideStyle === 'split-left' || slideStyle === 'split-right';
  const accent = slides[0]?.accent_color || '#B7084E';

  const bgCss = (sl) => {
    const t = sl.bg_type || (sl.bg_image ? 'image' : sl.bg_gradient ? 'gradient' : 'color');
    if (t === 'image' && sl.bg_image) {
      const u = safeUrl(sl.bg_image);
      if (u !== '#') return `background-image:url('${escHtml(u)}');background-color:${escHtml(sl.bg_color || '#1c1d21')};`;
    }
    if (t === 'gradient' && sl.bg_gradient && !/url\s*\(|javascript:|expression\s*\(/i.test(sl.bg_gradient)) {
      return `background:${escHtml(sl.bg_gradient)};`;
    }
    return `background-color:${escHtml(sl.bg_color || '#1c1d21')};`;
  };

  const arrowSvg = (dir) => {
    if (arrowStyle === 'minimal') {
      return dir === 'prev'
        ? '<svg viewBox="0 0 28 48" aria-hidden="true"><polyline points="22,4 6,24 22,44"></polyline></svg>'
        : '<svg viewBox="0 0 28 48" aria-hidden="true"><polyline points="6,4 22,24 6,44"></polyline></svg>';
    }
    return dir === 'prev'
      ? '<svg viewBox="0 0 24 24" aria-hidden="true"><polyline points="15,5 8,12 15,19"></polyline></svg>'
      : '<svg viewBox="0 0 24 24" aria-hidden="true"><polyline points="9,5 16,12 9,19"></polyline></svg>';
  };

  const slidesHtml = slides.map((sl, i) => {
    const animCls = sl.content_animation && sl.content_animation !== 'none' ? `ebs-anim-${escHtml(sl.content_animation)}` : '';
    const content = `<div class="ebs-slide-inner"><div class="ebs-content">${sl.badge ? `<span class="ebs-badge ${animCls}">${escHtml(sl.badge)}</span>` : ''}${sl.title ? `<h2 class="ebs-title ${animCls}">${escHtml(sl.title)}</h2>` : ''}${sl.subtitle ? `<p class="ebs-subtitle ${animCls}">${escHtml(sl.subtitle)}</p>` : ''}${(sl.cta_text || sl.secondary_text) ? `<div class="ebs-actions ${animCls}">${sl.cta_text ? `<a class="ebs-btn ebs-btn-primary" href="${escHtml(safeUrl(sl.cta_link))}">${escHtml(sl.cta_text)}</a>` : ''}${sl.secondary_text ? `<a class="ebs-btn ebs-btn-secondary" href="${escHtml(safeUrl(sl.secondary_link))}">${escHtml(sl.secondary_text)}</a>` : ''}</div>` : ''}</div></div>`;
    const slideVars = `--slide-accent:${escHtml(sl.accent_color || '#B7084E')};color:${escHtml(sl.text_color || '#ffffff')};`;
    if (isSplit) {
      return `<article class="ebs-slide ebs-align-${escHtml(sl.align || 'left')} ebs-valign-${escHtml(sl.vertical_align || 'center')} ${i === 0 ? 'is-active' : ''}" data-ebs-slide="${i}" style="${slideVars}">${content}<div class="ebs-slide-visual" style="${bgCss(sl)}"><div class="ebs-slide-overlay" style="background:${escHtml(sl.overlay_color || 'transparent')};"></div></div></article>`;
    }
    return `<article class="ebs-slide ebs-align-${escHtml(sl.align || 'left')} ebs-valign-${escHtml(sl.vertical_align || 'center')} ${i === 0 ? 'is-active' : ''}" data-ebs-slide="${i}" style="${slideVars}"><div class="ebs-slide-bg" style="${bgCss(sl)}"></div><div class="ebs-slide-overlay" style="background:${escHtml(sl.overlay_color || 'rgba(14,16,20,0.34)')};"></div>${content}</article>`;
  }).join('');

  let pagHtml = '';
  if (s.show_dots !== false && total > 1 && paginationStyle !== 'thumbnails') {
    if (paginationStyle === 'progress') {
      pagHtml = `<div class="ebs-pagination ebs-pag-progress" data-ebs-pagination><div class="ebs-pag-track-fill" style="width:${Math.round(100 / total)}%;"></div></div>`;
    } else {
      pagHtml = `<div class="ebs-pagination ebs-pag-${escHtml(paginationStyle)}" data-ebs-pagination>${slides.map((_, i) => `<button type="button" class="ebs-dot ${i === 0 ? 'is-active' : ''}" data-ebs-goto="${i}" aria-label="Go to slide ${i + 1}">${paginationStyle === 'numbers' ? i + 1 : ''}</button>`).join('')}</div>`;
    }
  }
  const thumbsHtml = (s.show_dots !== false && paginationStyle === 'thumbnails' && total > 1)
    ? `<div class="ebs-thumbs ${thumbPosition === 'overlay' ? 'ebs-thumbs-overlay' : ''}" data-ebs-thumbs>${slides.map((sl, i) => `<button type="button" class="ebs-thumb ${i === 0 ? 'is-active' : ''}" data-ebs-goto="${i}" aria-label="Select slide ${i + 1}"><span class="ebs-thumb-img" style="${bgCss(sl)}"></span><span class="ebs-thumb-label">${escHtml(sl.badge || sl.title || `Slide ${i + 1}`)}</span></button>`).join('')}</div>`
    : '';
  const ringHtml = (timerStyle === 'circle' && total > 1)
    ? `<svg class="ebs-timer-ring" viewBox="0 0 28 28" aria-hidden="true"><circle class="ebs-timer-ring-bg" cx="14" cy="14" r="12"></circle><circle class="ebs-timer-ring-fg" data-ebs-ring cx="14" cy="14" r="12"></circle></svg>`
    : '';
  const cfgAttr = escHtml(JSON.stringify({
    display_mode: displayMode,
    slide_style: slideStyle,
    transition,
    transition_speed: Number(s.transition_speed) || 800,
    autoplay: s.autoplay !== false,
    autoplay_speed: Number(s.autoplay_speed) || 5500,
    pause_on_hover: s.pause_on_hover !== false,
    loop: s.loop !== false,
    swipe: s.swipe !== false,
    keyboard: s.keyboard !== false,
    slides_per_view: Number(s.slides_per_view) || 2,
    gap: Number(s.gap) || 14,
    pagination_style: paginationStyle,
    timer_style: timerStyle,
    show_counter: Boolean(s.show_counter),
    initialIndex: 0
  }));
  const styleVars = `--ebs-height:${Number(s.height) || 480}px;--ebs-radius:${Number(s.border_radius ?? 0)}px;--ebs-speed:${Number(s.transition_speed) || 800}ms;--ebs-ease:${escHtml(s.easing || 'cubic-bezier(0.22, 1, 0.36, 1)')};--ebs-gap:${Number(s.gap) || 14}px;--ebs-per-view:${Number(s.slides_per_view) || 2};--ebs-accent:${escHtml(accent)}`;
  return `<div class="ebs-slider ebs-mode-${escHtml(displayMode)} ebs-style-${escHtml(slideStyle)} ebs-trans-${escHtml(effectiveTrans)} ebs-arrows-${escHtml(arrowStyle)} ebs-skin-${skin}" style="${styleVars}" tabindex="0" data-ebs-slider data-ebs-id="${escHtml(w.id)}" data-ebs-config="${cfgAttr}"><div class="ebs-viewport"><div class="ebs-track" data-ebs-track>${slidesHtml}</div>${s.show_counter && total > 1 ? `<div class="ebs-counter" data-ebs-counter>01 / ${String(total).padStart(2, '0')}</div>` : ''}${ringHtml}${s.show_arrows !== false && total > 1 ? `<button type="button" class="ebs-arrow ebs-prev" data-ebs-prev aria-label="Previous slide">${arrowSvg('prev')}</button><button type="button" class="ebs-arrow ebs-next" data-ebs-next aria-label="Next slide">${arrowSvg('next')}</button>` : ''}${pagHtml}${thumbPosition === 'overlay' ? thumbsHtml : ''}${timerStyle === 'bar' && total > 1 ? `<div class="ebs-progress-wrap"><div class="ebs-progress-fill" data-ebs-progress></div></div>` : ''}</div>${thumbPosition !== 'overlay' ? thumbsHtml : ''}</div>`;
}

let cachedSiteChromeCss = null;
let cachedSiteChromeJs = null;

function getSiteChromeCss() {
  if (cachedSiteChromeCss === null) {
    try {
      cachedSiteChromeCss = fs.readFileSync(path.join(__dirname, 'public', 'site-chrome.css'), 'utf8');
    } catch (_) {
      cachedSiteChromeCss = '';
    }
  }
  return cachedSiteChromeCss;
}

function getSiteChromeJs() {
  if (cachedSiteChromeJs === null) {
    try {
      cachedSiteChromeJs = fs.readFileSync(path.join(__dirname, 'public', 'site-chrome.js'), 'utf8');
    } catch (_) {
      cachedSiteChromeJs = '';
    }
  }
  return cachedSiteChromeJs;
}

const VALID_HEADER_LAYOUTS = ['classic', 'centered', 'minimal', 'split'];
const VALID_FOOTER_LAYOUTS = ['columns-4', 'columns-3', 'centered', 'minimal'];
const VALID_MENU_TYPES = ['link', 'dropdown', 'flyout', 'half_mega', 'mega', 'columns'];
const VALID_PANEL_ANIMS = ['fade-up', 'fade', 'scale', 'slide-down', 'clip-reveal'];
const VALID_MOBILE_MODES = ['drawer', 'slide-left', 'slide-right', 'fullscreen', 'accordion'];

function normalizeColor(val, fallback) {
  const s = String(val ?? '').trim();
  return /^#[0-9a-fA-F]{3,8}$|^rgba?\([0-9.,\s]+\)$/.test(s) ? s : fallback;
}

function safeIconClass(val) {
  return String(val ?? '').replace(/[^a-zA-Z0-9 _-]/g, '').trim().slice(0, 64);
}

function sanitizeMenuSettings(raw, base = DEFAULT_MENU_SETTINGS) {
  const s = raw && typeof raw === 'object' ? raw : {};
  const b = base || DEFAULT_MENU_SETTINGS;
  return {
    trigger_mode: s.trigger_mode === 'click' ? 'click' : (s.trigger_mode === 'hover' ? 'hover' : b.trigger_mode),
    panel_animation: VALID_PANEL_ANIMS.includes(s.panel_animation) ? s.panel_animation : b.panel_animation,
    mobile_mode: VALID_MOBILE_MODES.includes(s.mobile_mode) ? s.mobile_mode : b.mobile_mode,
    desktop_fullscreen_toggle: typeof s.desktop_fullscreen_toggle === 'boolean' ? s.desktop_fullscreen_toggle : Boolean(b.desktop_fullscreen_toggle),
    breakpoint: Math.max(480, Math.min(9999, Number(s.breakpoint ?? b.breakpoint) || DEFAULT_MENU_SETTINGS.breakpoint)),
    menu_align: ['left', 'center', 'right'].includes(s.menu_align) ? s.menu_align : b.menu_align,
    gap: Math.max(8, Math.min(56, Number(s.gap ?? b.gap) || DEFAULT_MENU_SETTINGS.gap)),
    font_size: Math.max(12, Math.min(20, Number(s.font_size ?? b.font_size) || DEFAULT_MENU_SETTINGS.font_size)),
    hover_underline: typeof s.hover_underline === 'boolean' ? s.hover_underline : (b.hover_underline !== false),
    smooth_transition: typeof s.smooth_transition === 'boolean' ? s.smooth_transition : (b.smooth_transition !== false),
    panel_radius: Math.max(0, Math.min(20, Number(s.panel_radius ?? b.panel_radius ?? 6))),
    panel_bg: normalizeColor(s.panel_bg, b.panel_bg || '#ffffff'),
    panel_text: normalizeColor(s.panel_text, b.panel_text || '#2d343a'),
    panel_muted: normalizeColor(s.panel_muted, b.panel_muted || '#6d7882'),
    panel_border: normalizeColor(s.panel_border, b.panel_border || '#e6e9ec')
  };
}

function sanitizeSubNodes(arr, depth = 1) {
  if (!Array.isArray(arr) || depth > 3) return [];
  return arr.slice(0, 16).map(n => {
    const label = String(n?.label ?? '').slice(0, 80);
    if (!label.trim()) return null;
    const node = {
      label,
      url: safeUrl(n?.url)
    };
    const ic = safeIconClass(n?.icon);
    if (ic) node.icon = ic;
    const desc = String(n?.description ?? '').slice(0, 140);
    if (desc.trim()) node.description = desc;
    const tag = String(n?.tag ?? n?.highlight ?? '').replace(/[^a-zA-Z0-9 +.-]/g, '').slice(0, 16);
    if (tag.trim()) node.tag = tag;
    if (depth < 3 && Array.isArray(n?.children) && n.children.length) {
      const kids = sanitizeSubNodes(n.children, depth + 1);
      if (kids.length) node.children = kids;
    }
    return node;
  }).filter(Boolean);
}

function sanitizeHeader(raw, base = DEFAULT_HEADER) {
  const s = raw && typeof raw === 'object' ? raw : {};
  const b = base || DEFAULT_HEADER;
  const menuItems = Array.isArray(s.menu_items)
    ? s.menu_items.slice(0, 20).map(it => {
        const label = String(it?.label ?? '').slice(0, 80);
        if (!label.trim()) return null;
        const menu_type = VALID_MENU_TYPES.includes(it?.menu_type) ? it.menu_type : (
          Array.isArray(it?.columns) && it.columns.length ? 'mega' :
          Array.isArray(it?.children) && it.children.some(c => Array.isArray(c?.children) && c.children.length) ? 'flyout' :
          Array.isArray(it?.children) && it.children.length ? 'dropdown' : 'link'
        );
        const item = {
          label,
          url: safeUrl(it?.url),
          menu_type
        };
        const ic = safeIconClass(it?.icon);
        if (ic) item.icon = ic;
        const hl = String(it?.highlight ?? '').replace(/[^a-zA-Z0-9 +.-]/g, '').slice(0, 16);
        if (hl.trim()) item.highlight = hl;
        const children = sanitizeSubNodes(it?.children, 1);
        if (children.length) item.children = children;
        if (Array.isArray(it?.columns)) {
          const cols = it.columns.slice(0, 4).map(col => ({
            title: String(col?.title ?? '').slice(0, 60),
            links: sanitizeSubNodes(col?.links, 3)
          }));
          if (cols.length) item.columns = cols;
        }
        if (it?.featured && typeof it.featured === 'object') {
          item.featured = {
            enabled: Boolean(it.featured.enabled),
            title: String(it.featured.title ?? '').slice(0, 80),
            description: String(it.featured.description ?? '').slice(0, 220),
            image_url: it.featured.image_url === '' ? '' : safeUrl(it.featured.image_url),
            cta_text: String(it.featured.cta_text ?? '').slice(0, 50),
            cta_url: safeUrl(it.featured.cta_url)
          };
        }
        return item;
      }).filter(Boolean)
    : b.menu_items;
  return {
    enabled: typeof s.enabled === 'boolean' ? s.enabled : b.enabled,
    layout: VALID_HEADER_LAYOUTS.includes(s.layout) ? s.layout : b.layout,
    brand_name: String(s.brand_name ?? b.brand_name).slice(0, 100),
    logo_url: s.logo_url === '' ? '' : safeUrl(s.logo_url !== undefined ? s.logo_url : b.logo_url),
    brand_link: safeUrl(s.brand_link !== undefined ? s.brand_link : b.brand_link),
    width_mode: s.width_mode === 'full' ? 'full' : (s.width_mode === 'boxed' ? 'boxed' : b.width_mode),
    height: Math.max(48, Math.min(140, Number(s.height ?? b.height) || DEFAULT_HEADER.height)),
    sticky: typeof s.sticky === 'boolean' ? s.sticky : b.sticky,
    has_border: typeof s.has_border === 'boolean' ? s.has_border : b.has_border,
    bg_color: normalizeColor(s.bg_color, b.bg_color),
    text_color: normalizeColor(s.text_color, b.text_color),
    accent_color: normalizeColor(s.accent_color, b.accent_color),
    border_color: normalizeColor(s.border_color, b.border_color),
    transparent_overlay: typeof s.transparent_overlay === 'boolean' ? s.transparent_overlay : Boolean(b.transparent_overlay),
    scrolled_bg: normalizeColor(s.scrolled_bg, b.scrolled_bg || '#ffffff'),
    scrolled_text_color: normalizeColor(s.scrolled_text_color, b.scrolled_text_color || '#2d343a'),
    top_bar_enabled: typeof s.top_bar_enabled === 'boolean' ? s.top_bar_enabled : b.top_bar_enabled,
    top_bar_text: String(s.top_bar_text ?? b.top_bar_text).slice(0, 240),
    top_bar_bg: normalizeColor(s.top_bar_bg, b.top_bar_bg),
    top_bar_color: normalizeColor(s.top_bar_color, b.top_bar_color),
    show_cta: typeof s.show_cta === 'boolean' ? s.show_cta : b.show_cta,
    cta_text: String(s.cta_text ?? b.cta_text).slice(0, 60),
    cta_link: safeUrl(s.cta_link !== undefined ? s.cta_link : b.cta_link),
    menu_settings: sanitizeMenuSettings(s.menu_settings, b.menu_settings || DEFAULT_MENU_SETTINGS),
    menu_items: menuItems
  };
}

function sanitizeFooter(raw, base = DEFAULT_FOOTER) {
  const s = raw && typeof raw === 'object' ? raw : {};
  const b = base || DEFAULT_FOOTER;
  const socials = Array.isArray(s.socials)
    ? s.socials.slice(0, 12).map(so => ({
        icon: String(so?.icon ?? 'fa fa-link').replace(/[^a-zA-Z0-9 _-]/g, '').slice(0, 60) || 'fa fa-link',
        url: safeUrl(so?.url),
        label: String(so?.label ?? 'Social').slice(0, 40)
      }))
    : b.socials;
  const columns = Array.isArray(s.columns)
    ? s.columns.slice(0, 5).map(col => ({
        title: String(col?.title ?? '').slice(0, 60),
        links: Array.isArray(col?.links)
          ? col.links.slice(0, 15).map(l => ({
              label: String(l?.label ?? '').slice(0, 80),
              url: safeUrl(l?.url)
            }))
          : []
      }))
    : b.columns;
  return {
    enabled: typeof s.enabled === 'boolean' ? s.enabled : b.enabled,
    layout: VALID_FOOTER_LAYOUTS.includes(s.layout) ? s.layout : b.layout,
    brand_name: String(s.brand_name ?? b.brand_name).slice(0, 100),
    logo_url: s.logo_url === '' ? '' : safeUrl(s.logo_url !== undefined ? s.logo_url : b.logo_url),
    description: String(s.description ?? b.description).slice(0, 400),
    width_mode: s.width_mode === 'full' ? 'full' : (s.width_mode === 'boxed' ? 'boxed' : b.width_mode),
    has_border: typeof s.has_border === 'boolean' ? s.has_border : b.has_border,
    bg_color: normalizeColor(s.bg_color, b.bg_color),
    bottom_bg: normalizeColor(s.bottom_bg, b.bottom_bg),
    text_color: normalizeColor(s.text_color, b.text_color),
    heading_color: normalizeColor(s.heading_color, b.heading_color),
    accent_color: normalizeColor(s.accent_color, b.accent_color),
    border_color: normalizeColor(s.border_color, b.border_color),
    copyright: String(s.copyright ?? b.copyright).slice(0, 200),
    show_socials: typeof s.show_socials === 'boolean' ? s.show_socials : b.show_socials,
    socials,
    columns
  };
}

function renderHeaderSsr(raw) {
  const h = sanitizeHeader(raw, DEFAULT_HEADER);
  const ms = h.menu_settings || DEFAULT_MENU_SETTINGS;
  const classes = [
    'emb-site-header',
    `layout-${h.layout}`,
    h.width_mode === 'full' ? 'is-fullwidth' : 'is-boxed',
    h.sticky ? 'is-sticky' : '',
    h.has_border ? 'has-border' : '',
    h.transparent_overlay ? 'is-transparent' : '',
    `trigger-${ms.trigger_mode}`,
    `anim-${ms.panel_animation}`,
    `mobile-mode-${ms.mobile_mode}`,
    `nav-align-${ms.menu_align}`,
    ms.hover_underline ? 'has-hover-line' : '',
    ms.desktop_fullscreen_toggle ? 'has-desktop-overlay-btn' : ''
  ].filter(Boolean).join(' ');
  const style = [
    `--sh-bg:${escHtml(h.bg_color)}`,
    `--sh-text:${escHtml(h.text_color)}`,
    `--sh-accent:${escHtml(h.accent_color)}`,
    `--sh-border:${escHtml(h.border_color)}`,
    `--sh-scrolled-bg:${escHtml(h.scrolled_bg || '#ffffff')}`,
    `--sh-scrolled-text:${escHtml(h.scrolled_text_color || '#2d343a')}`,
    `--sh-height:${h.height}px`,
    `--sh-topbar-bg:${escHtml(h.top_bar_bg)}`,
    `--sh-topbar-text:${escHtml(h.top_bar_color)}`,
    `--sh-menu-gap:${ms.gap}px`,
    `--sh-menu-size:${ms.font_size}px`,
    `--sh-panel-bg:${escHtml(ms.panel_bg)}`,
    `--sh-panel-text:${escHtml(ms.panel_text)}`,
    `--sh-panel-muted:${escHtml(ms.panel_muted)}`,
    `--sh-panel-border:${escHtml(ms.panel_border)}`,
    `--sh-panel-radius:${ms.panel_radius}px`
  ].join(';');
  const richLink = (item) => {
    const ic = safeIconClass(item.icon);
    const tag = item.highlight || item.tag || '';
    const iconHtml = ic ? `<i class="${escHtml(ic)} emb-sh-link-icon" aria-hidden="true"></i>` : '';
    const tagHtml = tag ? `<span class="emb-sh-tag">${escHtml(tag)}</span>` : '';
    const descHtml = item.description ? `<span class="emb-sh-link-desc">${escHtml(item.description)}</span>` : '';
    return `${iconHtml}<span class="emb-sh-link-text"><span class="emb-sh-link-title">${escHtml(item.label)}${tagHtml}</span>${descHtml}</span>`;
  };
  const renderFlyout = (nodes, depth) => {
    if (!Array.isArray(nodes) || !nodes.length || depth > 3) return '';
    return nodes.map(n => {
      const kids = Array.isArray(n.children) ? n.children : [];
      const arrow = kids.length && depth < 3 ? `<i class="fa fa-angle-right emb-sh-sub-arrow" aria-hidden="true"></i>` : '';
      const sub = kids.length && depth < 3 ? `<ul class="emb-sh-flyout-sub">${renderFlyout(kids, depth + 1)}</ul>` : '';
      return `<li class="${kids.length && depth < 3 ? 'has-fly-sub' : ''}"><a href="${escHtml(safeUrl(n.url))}">${richLink(n)}${arrow}</a>${sub}</li>`;
    }).join('');
  };
  const renderMega = (it, type) => {
    const cols = Array.isArray(it.columns) ? it.columns : [];
    const promo = it.featured && it.featured.enabled && (it.featured.title || it.featured.image_url) ? it.featured : null;
    const colCount = Math.max(1, Math.min(4, cols.length || 1));
    const colsInner = cols.map(col => `<div class="emb-sh-mega-col">${col.title ? `<h4 class="emb-sh-mega-col-title">${escHtml(col.title)}</h4>` : ''}<ul class="emb-sh-mega-links">${(col.links || []).map(l => `<li><a href="${escHtml(safeUrl(l.url))}">${richLink(l)}</a></li>`).join('')}</ul></div>`).join('');
    const promoHtml = promo ? `<div class="emb-sh-promo">${promo.image_url ? `<img class="emb-sh-promo-img" src="${escHtml(safeUrl(promo.image_url))}" alt="${escHtml(promo.title || '')}" />` : ''}<div class="emb-sh-promo-body">${promo.title ? `<h5 class="emb-sh-promo-title">${escHtml(promo.title)}</h5>` : ''}${promo.description ? `<p class="emb-sh-promo-desc">${escHtml(promo.description)}</p>` : ''}${promo.cta_text ? `<a class="emb-sh-promo-cta" href="${escHtml(safeUrl(promo.cta_url))}">${escHtml(promo.cta_text)} <i class="fa fa-arrow-right" aria-hidden="true"></i></a>` : ''}</div></div>` : '';
    const gridCols = promo ? (type === 'half_mega' ? '1.5fr 1fr' : '2.2fr 1fr') : '1fr';
    return `<div class="emb-sh-mega-inner" style="grid-template-columns:${gridCols};"><div class="emb-sh-mega-cols" style="grid-template-columns:repeat(${type === 'half_mega' ? Math.min(2, colCount) : colCount}, minmax(0, 1fr));">${colsInner}</div>${promoHtml}</div>`;
  };
  const topBar = h.top_bar_enabled && h.top_bar_text ? `<div class="emb-sh-topbar">${escHtml(h.top_bar_text)}</div>` : '';
  const brandHtml = `<a class="emb-sh-brand" href="${escHtml(safeUrl(h.brand_link))}">${h.logo_url ? `<img src="${escHtml(safeUrl(h.logo_url))}" alt="${escHtml(h.brand_name)}" />` : ''}<span>${escHtml(h.brand_name)}</span></a>`;
  const renderDesktopItem = (it, idx) => {
    const type = it.menu_type || 'link';
    const ic = safeIconClass(it.icon);
    const iconHtml = ic ? `<i class="${escHtml(ic)} emb-sh-nav-icon" aria-hidden="true"></i>` : '';
    const tag = it.highlight ? `<span class="emb-sh-tag">${escHtml(it.highlight)}</span>` : '';
    const kids = Array.isArray(it.children) ? it.children : [];
    const cols = Array.isArray(it.columns) ? it.columns : [];
    const hasMega = (type === 'mega' || type === 'half_mega' || type === 'columns') && (cols.length || (it.featured && it.featured.enabled));
    const hasDrop = type === 'dropdown' && kids.length;
    const hasFlyout = type === 'flyout' && kids.length;
    const hasPanel = hasMega || hasDrop || hasFlyout;
    const liCls = [hasPanel ? 'has-panel' : '', type === 'mega' && hasPanel ? 'is-mega-host' : '', `item-type-${type}`].filter(Boolean).join(' ');
    const caret = hasPanel ? `<i class="fa fa-angle-down emb-sh-caret" aria-hidden="true"></i>` : '';
    let panel = '';
    if (hasDrop) panel = `<ul class="emb-sh-panel emb-sh-sub">${kids.map(ch => `<li><a href="${escHtml(safeUrl(ch.url))}">${richLink(ch)}</a></li>`).join('')}</ul>`;
    else if (hasFlyout) panel = `<ul class="emb-sh-panel emb-sh-flyout">${renderFlyout(kids, 1)}</ul>`;
    else if (hasMega) panel = `<div class="emb-sh-panel ${type === 'mega' ? 'emb-sh-mega' : (type === 'half_mega' ? 'emb-sh-half-mega' : 'emb-sh-columns-panel')}">${renderMega(it, type)}</div>`;
    return `<li class="${liCls}" data-emb-nav-idx="${idx}"><a href="${escHtml(safeUrl(it.url))}" ${hasPanel ? 'aria-haspopup="true" aria-expanded="false"' : ''}>${iconHtml}<span>${escHtml(it.label)}</span>${tag}${caret}</a>${panel}</li>`;
  };
  const renderMobileItem = (it, idx) => {
    const type = it.menu_type || 'link';
    const ic = safeIconClass(it.icon);
    const iconHtml = ic ? `<i class="${escHtml(ic)}" style="opacity:0.75;width:16px;text-align:center;" aria-hidden="true"></i>` : '';
    const tag = it.highlight ? `<span class="emb-sh-tag">${escHtml(it.highlight)}</span>` : '';
    let subRows = '';
    if (type === 'mega' || type === 'half_mega' || type === 'columns') {
      subRows = (it.columns || []).map(col => `${col.title ? `<li class="emb-sh-drawer-sub-group">${escHtml(col.title)}</li>` : ''}${(col.links || []).map(l => `<li><a href="${escHtml(safeUrl(l.url))}">${escHtml(l.label)}</a></li>`).join('')}`).join('');
    } else {
      subRows = (it.children || []).map(ch => {
        const nested = Array.isArray(ch.children) && ch.children.length ? `<ul class="emb-sh-drawer-sub" style="padding-left:14px;">${ch.children.map(g => `<li><a href="${escHtml(safeUrl(g.url))}">${escHtml(g.label)}</a></li>`).join('')}</ul>` : '';
        return `<li><a href="${escHtml(safeUrl(ch.url))}">${escHtml(ch.label)}</a>${nested}</li>`;
      }).join('');
    }
    return `<li class="emb-sh-drawer-item" data-emb-mob-idx="${idx}"><div class="emb-sh-drawer-row"><a href="${escHtml(safeUrl(it.url))}">${iconHtml}<span>${escHtml(it.label)}</span>${tag}</a>${subRows ? `<button type="button" class="emb-sh-acc-btn" data-emb-acc-toggle aria-label="Expand submenu"><i class="fa fa-angle-down" aria-hidden="true"></i></button>` : ''}</div>${subRows ? `<div class="emb-sh-drawer-sub-wrap"><ul class="emb-sh-drawer-sub">${subRows}</ul></div>` : ''}</li>`;
  };
  const desktopNav = `<div class="emb-sh-nav-wrap"><ul class="emb-sh-nav">${h.menu_items.map(renderDesktopItem).join('')}</ul></div>`;
  const ctaHtml = h.show_cta && h.cta_text ? `<a class="emb-sh-cta emb-sh-cta-desktop" href="${escHtml(safeUrl(h.cta_link))}">${escHtml(h.cta_text)}</a>` : '';
  const burgerHtml = `<button type="button" class="emb-sh-burger" data-emb-burger aria-label="Toggle menu" aria-expanded="false"><i class="fa fa-bars" aria-hidden="true"></i></button>`;
  let inner = '';
  if (h.layout === 'minimal') inner = `<div class="emb-sh-main">${brandHtml}${ms.desktop_fullscreen_toggle ? '' : desktopNav}</div><div class="emb-sh-actions">${ctaHtml}${burgerHtml}</div>`;
  else if (h.layout === 'split') inner = `${ms.desktop_fullscreen_toggle ? '<div></div>' : desktopNav}${brandHtml}<div class="emb-sh-actions">${ctaHtml}${burgerHtml}</div>`;
  else if (h.layout === 'centered') inner = `${brandHtml}${ms.desktop_fullscreen_toggle ? '' : desktopNav}<div class="emb-sh-actions">${burgerHtml}</div>`;
  else inner = `${brandHtml}${ms.desktop_fullscreen_toggle ? '' : desktopNav}<div class="emb-sh-actions">${ctaHtml}${burgerHtml}</div>`;
  const overlayHead = `<div class="emb-sh-overlay-head">${brandHtml}<button type="button" class="emb-sh-overlay-close" data-emb-overlay-close aria-label="Close menu"><i class="fa fa-times" aria-hidden="true"></i></button></div>`;
  const drawerHtml = `<div class="emb-sh-backdrop" data-emb-backdrop></div><div class="emb-sh-drawer" data-emb-drawer role="dialog" aria-label="Navigation menu">${overlayHead}<div class="emb-sh-drawer-scroll"><ul class="emb-sh-drawer-list">${h.menu_items.map(renderMobileItem).join('')}</ul>${h.show_cta && h.cta_text ? `<a class="emb-sh-cta" style="width:100%;max-width:320px;" href="${escHtml(safeUrl(h.cta_link))}">${escHtml(h.cta_text)}</a>` : ''}</div></div>`;
  return `<header class="${classes}" style="${style}" data-emb-header data-emb-breakpoint="${ms.breakpoint}" data-emb-trigger="${ms.trigger_mode}" data-emb-mobile-mode="${ms.mobile_mode}">${topBar}<div class="emb-sh-inner">${inner}</div>${drawerHtml}</header>`;
}

function renderFooterSsr(raw) {
  const f = sanitizeFooter(raw, DEFAULT_FOOTER);
  const classes = [
    'emb-site-footer',
    `layout-${f.layout}`,
    f.width_mode === 'full' ? 'is-fullwidth' : 'is-boxed',
    f.has_border ? 'has-border' : ''
  ].filter(Boolean).join(' ');
  const style = [
    `--sf-bg:${escHtml(f.bg_color)}`,
    `--sf-bottom-bg:${escHtml(f.bottom_bg)}`,
    `--sf-text:${escHtml(f.text_color)}`,
    `--sf-heading:${escHtml(f.heading_color)}`,
    `--sf-accent:${escHtml(f.accent_color)}`,
    `--sf-border:${escHtml(f.border_color)}`
  ].join(';');
  const brandHtml = `<a class="emb-sf-brand" href="/">${f.logo_url ? `<img src="${escHtml(safeUrl(f.logo_url))}" alt="${escHtml(f.brand_name)}" />` : ''}<span>${escHtml(f.brand_name)}</span></a>`;
  const socialsHtml = f.show_socials && f.socials.length
    ? `<div class="emb-sf-socials">${f.socials.map(so => `<a class="emb-sf-social" href="${escHtml(safeUrl(so.url))}" aria-label="${escHtml(so.label || 'Social')}"><i class="${escHtml(so.icon || 'fa fa-link')}" aria-hidden="true"></i></a>`).join('')}</div>`
    : '';
  const flatLinks = f.columns.flatMap(col => (col.links || [])).slice(0, 6);
  let bodyHtml = '';
  if (f.layout === 'minimal') {
    bodyHtml = `<div class="emb-sf-inner"><div class="emb-sf-min-row">${brandHtml}<ul class="emb-sf-inline-links">${flatLinks.map(l => `<li><a href="${escHtml(safeUrl(l.url))}">${escHtml(l.label)}</a></li>`).join('')}</ul><div style="font-size:12px;">${escHtml(f.copyright)}</div></div></div>`;
  } else if (f.layout === 'centered') {
    bodyHtml = `<div class="emb-sf-inner">${brandHtml}${f.description ? `<p class="emb-sf-desc">${escHtml(f.description)}</p>` : ''}<ul class="emb-sf-inline-links">${flatLinks.map(l => `<li><a href="${escHtml(safeUrl(l.url))}">${escHtml(l.label)}</a></li>`).join('')}</ul>${socialsHtml}</div><div class="emb-sf-bottom"><div class="emb-sf-bottom-inner"><span>${escHtml(f.copyright)}</span></div></div>`;
  } else {
    const colLimit = f.layout === 'columns-3' ? 2 : 3;
    const colsHtml = f.columns.slice(0, colLimit).map(col => `<div><h4 class="emb-sf-col-title">${escHtml(col.title)}</h4><ul class="emb-sf-links">${(col.links || []).map(l => `<li><a href="${escHtml(safeUrl(l.url))}">${escHtml(l.label)}</a></li>`).join('')}</ul></div>`).join('');
    bodyHtml = `<div class="emb-sf-inner"><div class="emb-sf-grid"><div>${brandHtml}${f.description ? `<p class="emb-sf-desc">${escHtml(f.description)}</p>` : ''}${socialsHtml}</div>${colsHtml}</div></div><div class="emb-sf-bottom"><div class="emb-sf-bottom-inner"><span>${escHtml(f.copyright)}</span><span style="opacity:0.75;">Built with Embroidery</span></div></div>`;
  }
  return `<footer class="${classes}" style="${style}" data-emb-footer>${bodyHtml}</footer>`;
}

function visibilityClasses(settings) {
  const s = settings || {};
  return [
    s.hide_desktop ? 'emb-hide-desktop' : '',
    s.hide_tablet ? 'emb-hide-tablet' : '',
    s.hide_mobile ? 'emb-hide-mobile' : ''
  ].filter(Boolean).join(' ');
}

function resolveChromeForPage(page) {
  const ps = page.settings || {};
  const header = ps.header_override && typeof ps.header_override === 'object'
    ? sanitizeHeader({ ...siteChrome.header, ...ps.header_override }, siteChrome.header)
    : siteChrome.header;
  const footer = ps.footer_override && typeof ps.footer_override === 'object'
    ? sanitizeFooter({ ...siteChrome.footer, ...ps.footer_override }, siteChrome.footer)
    : siteChrome.footer;
  return { header, footer };
}

function toRelativeAssetPaths(html) {
  return html
    .replace(/(src|href)="\/(assets|uploads)\//g, '$1="$2/')
    .replace(/url\((['"]?)\/(assets|uploads)\//g, 'url($1$2/');
}

function buildExportHtml(page, opts = {}) {
  const chrome = resolveChromeForPage(page);
  const showHeader = page.settings?.show_header !== false && chrome.header.enabled !== false;
  const showFooter = page.settings?.show_footer !== false && chrome.footer.enabled !== false;
  const headerHtml = showHeader ? renderHeaderSsr(chrome.header) : '';
  const footerHtml = showFooter ? renderFooterSsr(chrome.footer) : '';
  const siteChromeCss = (showHeader || showFooter) ? getSiteChromeCss() : '';

  const responsiveRules = [];
  const sectionsHtml = (page.elements || []).map(sec => {
    if (sec.settings?.hidden) return '';
    const s = sec.settings || {};
    const vis = visibilityClasses(s);
    const bg = s.background_gradient
      ? `background:linear-gradient(135deg, ${escHtml(s.background_color || '#495157')}, ${escHtml(s.background_gradient)});`
      : `background:${escHtml(s.background_color || 'transparent')};`;
    const pad = `padding:${Number(s.padding_top) || 32}px ${Number(s.padding_right) || 24}px ${Number(s.padding_bottom) || 32}px ${Number(s.padding_left) || 24}px;`;
    if (s.responsive?.tablet) {
      const rt = s.responsive.tablet;
      if (rt.padding_top !== undefined || rt.padding_bottom !== undefined || rt.padding_left !== undefined || rt.padding_right !== undefined) {
        responsiveRules.push(`@media (max-width: 1024px) { [data-emb-id="${escHtml(sec.id)}"] { padding: ${Number(rt.padding_top ?? s.padding_top ?? 32)}px ${Number(rt.padding_right ?? s.padding_right ?? 24)}px ${Number(rt.padding_bottom ?? s.padding_bottom ?? 32)}px ${Number(rt.padding_left ?? s.padding_left ?? 24)}px !important; } }`);
      }
    }
    if (s.responsive?.mobile) {
      const rm = s.responsive.mobile;
      if (rm.padding_top !== undefined || rm.padding_bottom !== undefined || rm.padding_left !== undefined || rm.padding_right !== undefined) {
        responsiveRules.push(`@media (max-width: 767px) { [data-emb-id="${escHtml(sec.id)}"] { padding: ${Number(rm.padding_top ?? s.padding_top ?? 24)}px ${Number(rm.padding_right ?? s.padding_right ?? 16)}px ${Number(rm.padding_bottom ?? s.padding_bottom ?? 24)}px ${Number(rm.padding_left ?? s.padding_left ?? 16)}px !important; } }`);
      }
    }
    const colsHtml = (sec.elements || []).map(col => {
      if (col.settings?.hidden) return '';
      const widgetsHtml = (col.elements || []).map(w => {
        if (w.settings?.hidden) return '';
        const wVis = visibilityClasses(w.settings);
        const ws = w.settings || {};
        if (ws.responsive?.tablet?.font_size) {
          responsiveRules.push(`@media (max-width: 1024px) { [data-emb-id="${escHtml(w.id)}"] > * { font-size: ${Number(ws.responsive.tablet.font_size)}px !important; } }`);
        }
        if (ws.responsive?.mobile?.font_size) {
          responsiveRules.push(`@media (max-width: 767px) { [data-emb-id="${escHtml(w.id)}"] > * { font-size: ${Number(ws.responsive.mobile.font_size)}px !important; } }`);
        }
        return `<div class="emb-widget-wrap ${wVis}" data-emb-id="${escHtml(w.id)}">${renderWidgetHtml(w)}</div>`;
      }).join('\n');
      return `<div class="embroidery-column ${visibilityClasses(col.settings)}" style="flex:0 0 ${Number(col.width) || 100}%;max-width:${Number(col.width) || 100}%;padding:${Number(col.settings?.padding) || 10}px;box-sizing:border-box;">${widgetsHtml}</div>`;
    }).join('\n');
    const maxW = s.content_width === 'full' ? '100%' : '1140px';
    return `<section class="embroidery-section ${vis}" data-emb-id="${escHtml(sec.id)}" style="position:relative;${bg}${pad}"><div class="embroidery-container" style="max-width:${maxW};margin:0 auto;display:flex;flex-wrap:wrap;">${colsHtml}</div></section>`;
  }).join('\n');

  const customFontLinks = (Array.isArray(page.settings?.icon_fonts) ? page.settings.icon_fonts : [])
    .map(f => String(f?.url || '').trim())
    .filter(u => u && (u.startsWith('/') || u.startsWith('https://') || u.startsWith('http://')))
    .map(u => `  <link rel="stylesheet" href="${escHtml(u)}" />`)
    .join('\n');

  const hasBannerSlider = pageUsesBannerSlider(page);
  const bannerAssets = hasBannerSlider ? getBannerFrontendAssets() : { css: '', js: '' };

  const siteChromeJs = showHeader ? getSiteChromeJs() : '';
  const headerToggleJs = showHeader && siteChromeJs
    ? `${siteChromeJs.replace(/<\/script/gi, '<\\/script')}\ndocument.addEventListener('DOMContentLoaded',function(){if(window.EmbroiderySiteChrome){window.EmbroiderySiteChrome.initAll();}});`
    : '';

  const html = `<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>${escHtml(page.title)}</title>
  <link rel="stylesheet" href="/assets/lib/eicons/css/embroidery-icons.min.css" />
  <link rel="stylesheet" href="/assets/lib/font-awesome/css/font-awesome.min.css" />
${customFontLinks ? customFontLinks + '\n' : ''}  <style>
    *, *::before, *::after { box-sizing: border-box; }
    body { margin: 0; font-family: 'Roboto', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background: ${escHtml(page.settings?.page_background || '#ffffff')}; color: #55595c; }
    .emb-richtext p { margin: 0 0 0.7em; }
    .emb-richtext p:last-child { margin-bottom: 0; }
    .emb-richtext ul, .emb-richtext ol { margin: 0.4em 0 0.7em; padding-left: 1.5em; }
    .emb-richtext blockquote { margin: 0.5em 0 0.7em; padding: 6px 12px; border-left: 3px solid #B7084E; background: rgba(183, 8, 78, 0.04); font-style: italic; }
    .emb-richtext a { color: #B7084E; text-decoration: underline; }
    .emb-richtext code, .emb-richtext pre { background: #f1f3f5; padding: 1px 4px; border-radius: 2px; font-family: monospace; }
    .emb-richtext pre { padding: 8px 10px; overflow-x: auto; }
    @media (min-width: 1025px) { .emb-hide-desktop { display: none !important; } }
    @media (min-width: 768px) and (max-width: 1024px) { .emb-hide-tablet { display: none !important; } }
    @media (max-width: 767px) { .emb-hide-mobile { display: none !important; } .embroidery-column { flex: 0 0 100% !important; max-width: 100% !important; } }
${responsiveRules.join('\n')}
${siteChromeCss ? siteChromeCss + '\n' : ''}${bannerAssets.css ? bannerAssets.css : ''}
  </style>
</head>
<body>
${headerHtml ? headerHtml + '\n' : ''}<main>
${sectionsHtml}
</main>
${footerHtml ? footerHtml + '\n' : ''}${bannerAssets.js ? `<script>\n${bannerAssets.js.replace(/<\/script/gi, '<\\/script')}\ndocument.addEventListener('DOMContentLoaded',function(){if(window.EmbroideryBannerSlider){window.EmbroideryBannerSlider.initAll();}});\n</script>\n` : ''}${headerToggleJs ? `<script>${headerToggleJs}</script>` : ''}
</body>
</html>`;

  return opts.rootPaths ? html : toRelativeAssetPaths(html);
}

// ---------- API Routes ----------

app.get('/api/config', (req, res) => {
  res.json({
    version: '1.0.0',
    categories: CATEGORIES,
    widgets: WIDGETS,
    shapes: SHAPES,
    presets: STRUCTURE_PRESETS,
    schemes: globalSchemes,
    siteChrome,
    fonts: ['Roboto', 'Roboto Slab', 'Open Sans', 'Lato', 'Montserrat', 'Merriweather', 'Playfair Display', 'Georgia', 'Arial', 'Courier New'],
    animations: ['none', 'fadeIn', 'fadeInUp', 'fadeInDown', 'fadeInLeft', 'fadeInRight', 'zoomIn', 'bounceIn', 'slideInUp']
  });
});

app.get('/api/shapes/:name', (req, res) => {
  const raw = String(req.params.name || '').replace(/\.svg$/i, '');
  const baseName = raw.replace(/-negative$/, '');
  if (!Object.prototype.hasOwnProperty.call(SHAPES, baseName)) {
    return res.status(404).json({ error: 'Shape not found' });
  }
  const filePath = path.join(SHAPES_DIR, `${raw}.svg`);
  const resolved = path.resolve(filePath);
  if (!resolved.startsWith(path.resolve(SHAPES_DIR) + path.sep) || !fs.existsSync(resolved)) {
    return res.status(404).json({ error: 'Shape file missing' });
  }
  res.type('image/svg+xml').sendFile(resolved);
});

app.get('/api/pages', (req, res) => {
  const list = Array.from(pages.values()).map(p => ({
    id: p.id,
    title: p.title,
    status: p.status,
    updatedAt: p.updatedAt,
    sectionCount: (p.elements || []).length
  }));
  res.json(list);
});

app.post('/api/pages', (req, res) => {
  const title = String(req.body?.title || 'Untitled Page').trim().slice(0, 120) || 'Untitled Page';
  const id = uid('page');
  const timestamp = nowIso();
  const page = {
    id,
    title,
    status: 'draft',
    settings: {
      page_background: '#ffffff',
      canvas_mode: true,
      hide_title: false
    },
    elements: Array.isArray(req.body?.elements) ? req.body.elements : [],
    updatedAt: timestamp,
    createdAt: timestamp
  };
  pages.set(id, page);
  revisions.set(id, [
    {
      id: uid('rev'),
      label: 'Created Page',
      author: 'Editor',
      createdAt: timestamp,
      status: 'draft',
      elements: JSON.parse(JSON.stringify(page.elements))
    }
  ]);
  saveStore();
  res.status(201).json(page);
});

app.get('/api/pages/:id', (req, res) => {
  const page = pages.get(req.params.id);
  if (!page) {
    return res.status(404).json({ error: 'Page not found' });
  }
  res.json(page);
});

app.put('/api/pages/:id', (req, res) => {
  const page = pages.get(req.params.id);
  if (!page) {
    return res.status(404).json({ error: 'Page not found' });
  }
  if (typeof req.body?.title === 'string' && req.body.title.trim()) {
    page.title = req.body.title.trim().slice(0, 120);
  }
  if (req.body?.status === 'publish' || req.body?.status === 'draft') {
    page.status = req.body.status;
  }
  if (req.body?.settings && typeof req.body.settings === 'object') {
    page.settings = { ...page.settings, ...req.body.settings };
  }
  if (Array.isArray(req.body?.elements)) {
    page.elements = req.body.elements;
  }
  page.updatedAt = nowIso();

  if (req.body?.createRevision !== false) {
    const revList = revisions.get(page.id) || [];
    revList.unshift({
      id: uid('rev'),
      label: page.status === 'publish' ? 'Published Update' : 'Saved Draft',
      author: 'Editor',
      createdAt: page.updatedAt,
      status: page.status,
      elements: JSON.parse(JSON.stringify(page.elements))
    });
    revisions.set(page.id, revList.slice(0, 20));
  }

  saveStore();
  res.json(page);
});

app.delete('/api/pages/:id', (req, res) => {
  if (req.params.id === 'home') {
    return res.status(400).json({ error: 'Cannot delete the primary page' });
  }
  if (!pages.delete(req.params.id)) {
    return res.status(404).json({ error: 'Page not found' });
  }
  revisions.delete(req.params.id);
  saveStore();
  res.json({ deleted: true });
});

app.get('/api/pages/:id/revisions', (req, res) => {
  if (!pages.has(req.params.id)) {
    return res.status(404).json({ error: 'Page not found' });
  }
  const list = (revisions.get(req.params.id) || []).map(r => ({
    id: r.id,
    label: r.label,
    author: r.author,
    createdAt: r.createdAt,
    status: r.status,
    sectionCount: (r.elements || []).length
  }));
  res.json(list);
});

app.post('/api/pages/:id/revisions/:revId/restore', (req, res) => {
  const page = pages.get(req.params.id);
  if (!page) {
    return res.status(404).json({ error: 'Page not found' });
  }
  const revList = revisions.get(page.id) || [];
  const rev = revList.find(r => r.id === req.params.revId);
  if (!rev) {
    return res.status(404).json({ error: 'Revision not found' });
  }
  page.elements = JSON.parse(JSON.stringify(rev.elements));
  page.updatedAt = nowIso();
  saveStore();
  res.json(page);
});

app.get('/api/templates', (req, res) => {
  res.json(Array.from(templates.values()));
});

app.post('/api/templates', (req, res) => {
  const title = String(req.body?.title || '').trim().slice(0, 120);
  if (!title) {
    return res.status(400).json({ error: 'Template title is required' });
  }
  const id = uid('tpl');
  const tpl = {
    id,
    title,
    source: 'local',
    type: ['section', 'block'].includes(req.body?.type) ? 'section' : 'page',
    author: 'You',
    favorite: false,
    date: new Date().toISOString().slice(0, 10),
    trendIndex: 50,
    popularityIndex: 50,
    description: String(req.body?.description || 'Saved from Embroidery editor').slice(0, 200),
    elements: Array.isArray(req.body?.elements) ? req.body.elements : []
  };
  templates.set(id, tpl);
  saveStore();
  res.status(201).json(tpl);
});

app.delete('/api/templates/:id', (req, res) => {
  const tpl = templates.get(req.params.id);
  if (!tpl) {
    return res.status(404).json({ error: 'Template not found' });
  }
  if (tpl.source !== 'local') {
    return res.status(400).json({ error: 'Predesigned templates cannot be deleted' });
  }
  templates.delete(req.params.id);
  saveStore();
  res.json({ deleted: true });
});

app.post('/api/templates/import', (req, res) => {
  const title = String(req.body?.title || 'Imported Template').trim().slice(0, 120);
  const elements = req.body?.elements;
  if (!Array.isArray(elements)) {
    return res.status(400).json({ error: 'Template JSON must include an elements array' });
  }
  const id = uid('tpl');
  const tpl = {
    id,
    title,
    source: 'local',
    type: req.body?.type === 'section' ? 'section' : 'page',
    author: 'Imported',
    favorite: false,
    date: new Date().toISOString().slice(0, 10),
    trendIndex: 40,
    popularityIndex: 40,
    description: 'Imported JSON template',
    elements
  };
  templates.set(id, tpl);
  saveStore();
  res.status(201).json(tpl);
});

app.get('/api/schemes', (req, res) => {
  res.json(globalSchemes);
});

app.put('/api/schemes', (req, res) => {
  if (req.body?.colors && typeof req.body.colors === 'object') {
    globalSchemes.colors = { ...globalSchemes.colors, ...req.body.colors };
  }
  if (req.body?.typography && typeof req.body.typography === 'object') {
    globalSchemes.typography = { ...globalSchemes.typography, ...req.body.typography };
  }
  saveStore();
  res.json(globalSchemes);
});

app.get('/api/site-chrome', (req, res) => {
  res.json(siteChrome);
});

app.put('/api/site-chrome', (req, res) => {
  if (req.body?.header && typeof req.body.header === 'object') {
    siteChrome.header = sanitizeHeader(req.body.header, siteChrome.header);
  }
  if (req.body?.footer && typeof req.body.footer === 'object') {
    siteChrome.footer = sanitizeFooter(req.body.footer, siteChrome.footer);
  }
  saveStore();
  res.json(siteChrome);
});

// Media Library API (local server upload & fetch; custom remote APIs handled on client adapter)
app.get('/api/media', (req, res) => {
  const sourceFilter = String(req.query.source || 'all').toLowerCase();
  const q = String(req.query.q || '').trim().toLowerCase();
  const sort = String(req.query.sort || 'newest').toLowerCase();

  let items = [
    ...Array.from(mediaItems.values()),
    ...listBuiltInMedia()
  ];
  if (sourceFilter === 'upload' || sourceFilter === 'builtin') {
    items = items.filter(it => it.source === sourceFilter);
  }
  if (q) {
    items = items.filter(it =>
      String(it.name || '').toLowerCase().includes(q) ||
      String(it.alt || '').toLowerCase().includes(q)
    );
  }
  if (sort === 'name') {
    items.sort((a, b) => String(a.name).localeCompare(String(b.name)));
  } else if (sort === 'size') {
    items.sort((a, b) => (Number(b.size) || 0) - (Number(a.size) || 0));
  } else {
    items.sort((a, b) => String(b.createdAt || '').localeCompare(String(a.createdAt || '')));
  }
  res.json({ items, total: items.length });
});

app.post('/api/media', (req, res) => {
  const dataUrl = String(req.body?.dataUrl || '');
  const rawName = String(req.body?.filename || 'image').replace(/[^a-zA-Z0-9._-]+/g, '-').slice(0, 80);
  const alt = String(req.body?.alt || rawName.replace(/\.[^.]+$/, '')).slice(0, 140);
  const match = dataUrl.match(/^data:(image\/(?:png|jpeg|jpg|gif|webp));base64,([A-Za-z0-9+/=\s]+)$/i);
  if (!match) {
    return res.status(400).json({ error: 'Only PNG, JPEG, GIF, and WebP base64 image uploads are supported' });
  }
  const buffer = Buffer.from(match[2].replace(/\s+/g, ''), 'base64');
  if (!buffer.length || buffer.length > 8 * 1024 * 1024) {
    return res.status(400).json({ error: 'Image must be between 1 byte and 8 MB' });
  }
  const detected = detectImageMime(buffer);
  if (!detected) {
    return res.status(400).json({ error: 'Uploaded file signature does not match a valid PNG, JPEG, GIF, or WebP image' });
  }
  const id = `med_${crypto.randomBytes(8).toString('hex')}`;
  const storedName = `${id}${detected.ext}`;
  const targetPath = path.join(UPLOADS_DIR, storedName);
  fs.mkdirSync(UPLOADS_DIR, { recursive: true });
  fs.writeFileSync(targetPath, buffer);

  const item = {
    id,
    name: rawName || storedName,
    storedName,
    url: `/uploads/${storedName}`,
    mime: detected.mime,
    size: buffer.length,
    width: Number(req.body?.width) || null,
    height: Number(req.body?.height) || null,
    alt,
    source: 'upload',
    createdAt: nowIso()
  };
  mediaItems.set(id, item);
  saveStore();
  res.status(201).json(item);
});

app.delete('/api/media/:id', (req, res) => {
  const id = String(req.params.id || '');
  const item = mediaItems.get(id);
  if (!item) {
    return res.status(404).json({ error: 'Uploaded media item not found' });
  }
  if (item.storedName) {
    const resolved = path.resolve(UPLOADS_DIR, item.storedName);
    if (resolved.startsWith(path.resolve(UPLOADS_DIR) + path.sep) && fs.existsSync(resolved)) {
      fs.unlinkSync(resolved);
    }
  }
  mediaItems.delete(id);
  saveStore();
  res.json({ deleted: true });
});

app.get('/api/export/:id', (req, res) => {
  const page = pages.get(req.params.id);
  if (!page) {
    return res.status(404).json({ error: 'Page not found' });
  }
  const safeName = page.title.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') || 'embroidery-page';
  res.setHeader('Content-Disposition', `attachment; filename="${safeName}.html"`);
  res.type('text/html').send(buildExportHtml(page, { rootPaths: req.query.rootPaths === '1' }));
});

// Serve uploaded images safely
app.use('/uploads', express.static(UPLOADS_DIR, { maxAge: '7d' }), (_req, res) => {
  res.status(404).json({ error: 'Upload not found' });
});

// Serve original Embroidery assets (compiled CSS, eicons, Font Awesome, Animate.css, images, SVG shapes)
app.use('/assets', express.static(path.join(__dirname, 'assets'), { maxAge: '1h' }));

// Serve standalone preview view
app.get('/preview/:id', (req, res) => {
  res.sendFile(path.join(__dirname, 'public', 'preview.html'));
});

// Serve editor frontend
app.use(express.static(path.join(__dirname, 'public')));

// Fallback to editor
app.get('*', (req, res) => {
  if (req.path.startsWith('/api/')) {
    return res.status(404).json({ error: 'API route not found' });
  }
  res.sendFile(path.join(__dirname, 'public', 'index.html'));
});

app.listen(PORT, HOST, () => {
  console.log(`Embroidery Page Builder running at http://${HOST}:${PORT}`);
});
