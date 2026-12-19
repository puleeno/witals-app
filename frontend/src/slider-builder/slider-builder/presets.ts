import {
  CarouselLayout,
  LayerAnimation,
  SlideItem,
  SlideKind,
  SliderConfig,
  TransitionEffect,
} from '../slider-core/types';

export interface SeoAuditCheck {
  id: string;
  label: string;
  detail: string;
  passed: boolean;
  metricTag: 'LCP' | 'CLS' | 'INP' | 'SEO' | 'A11Y';
}

export const LAYOUT_MODE_OPTIONS: {
  value: CarouselLayout;
  label: string;
  summary: string;
}[] = [
  {value: 'hero', label: 'Full-Frame Hero', summary: 'Single full-bleed stage'},
  {value: 'carousel', label: 'Peek Track', summary: '68% card + next peek'},
  {value: 'cards-2', label: '2-Column Cards', summary: 'Side-by-side duo track'},
  {value: 'cards-3', label: '3-Column Grid', summary: 'Compact 3-card showcase'},
  {value: 'center-stage', label: 'Center Stage', summary: 'Partial-view left/right'},
  {value: 'bento-split', label: 'Bento Rail', summary: 'Stage + vertical index'},
  {value: 'vertical', label: 'Vertical Slide', summary: 'Top-to-bottom glide'},
  {value: 'stacked-deck', label: 'Stacked Deck', summary: 'Layered 3D card stack'},
  {value: 'magazine-grid', label: 'Magazine Mosaic', summary: '1 hero + 2 side tiles'},
  {value: 'tab-bar', label: 'Integrated Tabs', summary: 'Stage + docked tab bar'},
];

export const SLIDE_KIND_OPTIONS: {
  value: SlideKind;
  label: string;
  summary: string;
}[] = [
  {value: 'hero', label: 'Hero Banner', summary: 'Full-bleed image & CTA'},
  {value: 'image-only', label: 'Image Only', summary: 'Clean photo, zero text'},
  {value: 'split', label: 'Split Product', summary: '50/50 image & specs'},
  {value: 'promo', label: 'Promo Campaign', summary: 'Centered offer banner'},
  {value: 'video', label: 'Video Poster', summary: 'Poster + MP4 playback'},
  {value: 'testimonial', label: 'Quote / Story', summary: 'Editorial blockquote'},
];

export const TRANSITION_OPTIONS: {
  value: TransitionEffect;
  label: string;
  summary: string;
}[] = [
  {value: 'slide', label: 'Horizontal Slide', summary: 'GPU translate3d track'},
  {value: 'fade', label: 'Crossfade', summary: 'Opacity blend'},
  {value: 'scale', label: 'Zoom Scale', summary: 'Scale & opacity settle'},
  {value: 'mask', label: 'Curtain Mask', summary: 'Clip-path wipe'},
  {value: 'flow', label: '3D Coverflow', summary: 'Perspective rotateY'},
  {value: 'kenburns', label: 'Ken Burns', summary: 'Continuous slow pan'},
  {value: 'parallax', label: 'Layered Parallax', summary: 'Differential layer speed'},
  {value: 'disintegrate', label: 'Disintegrate', summary: '15-tile image shatter'},
];

export const LAYER_ANIMATION_OPTIONS: {
  value: LayerAnimation;
  label: string;
}[] = [
  {value: 'rise', label: 'Rise Up'},
  {value: 'slide-left', label: 'Slide In'},
  {value: 'wipe', label: 'Clip Wipe'},
  {value: 'none', label: 'Instant (Zero Delay)'},
];

export const IMAGE_PRESETS: {label: string; url: string; defaultAlt: string}[] = [
  {
    label: 'Glass Pavilion',
    url: '/images/banner-slider-demo/slide_arch_pavilion_1795818551471.jpg',
    defaultAlt: 'Minimalist concrete and glass pavilion beside a reflecting pool at golden hour',
  },
  {
    label: 'Studio Turntable',
    url: '/images/banner-slider-demo/slide_studio_audio_1795818551701.jpg',
    defaultAlt: 'Matte black anodized aluminum turntable and studio headphones on travertine stone',
  },
  {
    label: 'Coastal Highway',
    url: '/images/banner-slider-demo/slide_coastal_cliff_1795818551436.jpg',
    defaultAlt: 'Scenic coastal road winding along rugged ocean cliffs at twilight',
  },
  {
    label: 'Botanical Atrium',
    url: '/images/banner-slider-demo/slide_botanical_atrium_1795818552062.jpg',
    defaultAlt: 'Sunlit glass and steel botanical conservatory filled with architectural ferns',
  },
];

export function createSlideTemplate(kind: SlideKind, indexNumber: number): SlideItem {
  const preset = IMAGE_PRESETS[(indexNumber - 1) % IMAGE_PRESETS.length];
  const baseId = `slide-${Date.now()}-${indexNumber}`;

  switch (kind) {
    case 'split':
      return {
        id: baseId,
        kind: 'split',
        imageUrl: IMAGE_PRESETS[1].url,
        alt: IMAGE_PRESETS[1].defaultAlt,
        kicker: `Product Spotlight · 0${indexNumber}`,
        headline: 'Reference Acoustic Edition',
        description:
          'Balanced two-column layout keeps product details crisp beside full-bleed hardware photography.',
        secondaryMeta: '$1,290 · Ships in 24h · 5-Year Warranty',
        ctaLabel: 'Select Finish',
        ctaHref: '#product',
        secondaryCtaLabel: 'Datasheet',
        align: 'left',
        focalPoint: 'center',
        layerAnimation: 'slide-left',
        scrimStrength: 52,
      };
    case 'promo':
      return {
        id: baseId,
        kind: 'promo',
        imageUrl: IMAGE_PRESETS[2].url,
        alt: IMAGE_PRESETS[2].defaultAlt,
        kicker: 'Seasonal Campaign · Limited Run',
        headline: 'Mid-Season Archive Release',
        description:
          'Focused promotional banner with high-contrast scrim and single-line call to action.',
        secondaryMeta: 'Save 20% · Code ARCHIVE20 · Free Delivery',
        ctaLabel: 'Shop Release',
        ctaHref: '#promo',
        align: 'center',
        focalPoint: 'center',
        layerAnimation: 'wipe',
        scrimStrength: 68,
      };
    case 'video':
      return {
        id: baseId,
        kind: 'video',
        imageUrl: IMAGE_PRESETS[0].url,
        mediaUrl: '',
        alt: IMAGE_PRESETS[0].defaultAlt,
        kicker: 'Motion Film · 4K Poster',
        headline: 'Architecture in Natural Motion',
        description:
          'Poster image paints first for zero LCP delay; optional MP4 stream plays muted inline with user pause control.',
        ctaLabel: 'Watch Full Film',
        ctaHref: '#film',
        align: 'left',
        focalPoint: 'center',
        layerAnimation: 'rise',
        scrimStrength: 60,
      };
    case 'testimonial':
      return {
        id: baseId,
        kind: 'testimonial',
        imageUrl: IMAGE_PRESETS[3].url,
        alt: IMAGE_PRESETS[3].defaultAlt,
        kicker: 'Partner Review · Verified Build',
        headline:
          'Moving our hero and product carousels off legacy JS sliders gave us instant CLS 0.00 across every storefront template.',
        description: '',
        authorName: 'Lan Tran',
        secondaryMeta: 'Head of Frontend · Studio Atelier',
        ctaLabel: 'Read Story',
        ctaHref: '#story',
        align: 'left',
        focalPoint: 'center',
        layerAnimation: 'rise',
        scrimStrength: 72,
      };
    case 'image-only':
      return {
        id: baseId,
        kind: 'image-only',
        imageUrl: preset.url,
        alt: preset.defaultAlt,
        kicker: '',
        headline: '',
        description: '',
        ctaLabel: '',
        ctaHref: '',
        align: 'left',
        focalPoint: 'center',
        layerAnimation: 'none',
        scrimStrength: 0,
      };
    default:
      return {
        id: baseId,
        kind: 'hero',
        imageUrl: preset.url,
        alt: preset.defaultAlt,
        kicker: `Editorial · Frame 0${indexNumber}`,
        headline: `Minimalist Showcase ${indexNumber}`,
        description:
          'Semantic HTML headings, locked aspect ratio, and GPU-only transitions engineered for Core Web Vitals.',
        ctaLabel: 'Explore More',
        ctaHref: '#explore',
        align: 'left',
        focalPoint: 'center',
        layerAnimation: 'rise',
        scrimStrength: 62,
      };
  }
}

export interface BannerPresetTemplate {
  key: string;
  label: string;
  summary: string;
  build: () => SliderConfig;
}

export const BANNER_TEMPLATES: BannerPresetTemplate[] = [
  {
    // Slideshow trang chủ của web cũ (legacy Swiper #slide_home):
    // full-bleed 1 slide/lượt, speed 500ms, autoplay delay 3000ms, loop,
    // prev/next arrows, hover stop/start — không dots/thumbnails. Text
    // overlay trong legacy bị comment out nên slide chỉ là ảnh trơn
    // (2560×934 → 21:9), đúng 2 banner thật /uploaded/logo/banner-0X.jpg.
    key: 'legacy-homepage',
    label: 'Trang chủ (Web cũ)',
    summary: 'Full-bleed Hero · Slide 500ms · Autoplay 3s',
    build: () => ({
      id: `banner-${Date.now()}`,
      title: 'Trang chủ (Web cũ)',
      layout: 'hero',
      aspectRatio: '21/9',
      transition: 'slide',
      durationMs: 500,
      autoplay: true,
      intervalMs: 3000,
      loop: true,
      pauseOnHover: true,
      showArrows: true,
      showDots: false,
      showThumbnails: false,
      showProgress: false,
      slides: [
        {
          id: `slide-${Date.now()}-1`,
          kind: 'image-only',
          imageUrl: '/uploaded/logo/banner-01.jpg',
          alt: 'SlideHome01',
          kicker: '',
          headline: '',
          description: '',
          ctaLabel: '',
          ctaHref: '',
          align: 'left',
          focalPoint: 'center',
          layerAnimation: 'none',
          scrimStrength: 0,
        },
        {
          id: `slide-${Date.now()}-2`,
          kind: 'image-only',
          imageUrl: '/uploaded/logo/banner-02.jpg',
          alt: 'SlideHome02',
          kicker: '',
          headline: '',
          description: '',
          ctaLabel: '',
          ctaHref: '',
          align: 'left',
          focalPoint: 'center',
          layerAnimation: 'none',
          scrimStrength: 0,
        },
      ],
    }),
  },
  {
    key: 'product-carousel',
    label: 'Product Showcase Carousel',
    summary: '3-Column Grid · Split Product cards',
    build: () => ({
      id: `banner-${Date.now()}`,
      title: 'Product Showcase Carousel',
      layout: 'cards-3',
      aspectRatio: '16/9',
      transition: 'slide',
      durationMs: 550,
      autoplay: false,
      intervalMs: 5000,
      loop: true,
      pauseOnHover: true,
      showArrows: true,
      showDots: true,
      showThumbnails: false,
      showProgress: false,
      slides: [
        createSlideTemplate('split', 1),
        createSlideTemplate('hero', 2),
        createSlideTemplate('promo', 3),
        createSlideTemplate('split', 4),
      ],
    }),
  },
  {
    key: 'promo-strip',
    label: 'Campaign Promo Banner',
    summary: '21:9 Cinema · Curtain Mask',
    build: () => ({
      id: `banner-${Date.now()}`,
      title: 'Campaign Promo Banner',
      layout: 'hero',
      aspectRatio: '21/9',
      transition: 'mask',
      durationMs: 650,
      autoplay: true,
      intervalMs: 4500,
      loop: true,
      pauseOnHover: true,
      showArrows: true,
      showDots: true,
      showThumbnails: false,
      showProgress: true,
      slides: [
        createSlideTemplate('promo', 1),
        createSlideTemplate('hero', 2),
        createSlideTemplate('testimonial', 3),
      ],
    }),
  },
  {
    key: 'center-gallery',
    label: 'Partial-View Lookbook',
    summary: 'Center Stage · Bento & Stories',
    build: () => ({
      id: `banner-${Date.now()}`,
      title: 'Partial-View Lookbook',
      layout: 'center-stage',
      aspectRatio: '16/10',
      transition: 'slide',
      durationMs: 600,
      autoplay: false,
      intervalMs: 5500,
      loop: true,
      pauseOnHover: true,
      showArrows: true,
      showDots: true,
      showThumbnails: true,
      showProgress: false,
      slides: [
        createSlideTemplate('hero', 1),
        createSlideTemplate('video', 2),
        createSlideTemplate('testimonial', 3),
        createSlideTemplate('split', 4),
      ],
    }),
  },
  {
    key: 'bento-editorial',
    label: 'Editorial Bento Rail',
    summary: 'Bento Split · Ken Burns',
    build: () => ({
      id: `banner-${Date.now()}`,
      title: 'Editorial Bento Rail',
      layout: 'bento-split',
      aspectRatio: '16/9',
      transition: 'kenburns',
      durationMs: 700,
      autoplay: true,
      intervalMs: 6000,
      loop: true,
      pauseOnHover: true,
      showArrows: true,
      showDots: false,
      showThumbnails: false,
      showProgress: true,
      slides: [
        createSlideTemplate('hero', 1),
        createSlideTemplate('split', 2),
        createSlideTemplate('promo', 3),
        createSlideTemplate('testimonial', 4),
      ],
    }),
  },
];
