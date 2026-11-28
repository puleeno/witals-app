export type TransitionEffect =
  | 'slide'
  | 'fade'
  | 'scale'
  | 'mask'
  | 'flow'
  | 'kenburns'
  | 'parallax'
  | 'disintegrate';

export type LayerAnimation = 'rise' | 'slide-left' | 'wipe' | 'none';

export type CarouselLayout =
  | 'hero'
  | 'carousel'
  | 'cards-2'
  | 'cards-3'
  | 'center-stage'
  | 'bento-split'
  | 'vertical'
  | 'stacked-deck'
  | 'magazine-grid'
  | 'tab-bar';

export type AspectRatioOption = '16/9' | '21/9' | '16/10' | '4/3';

export type TextAlignment = 'left' | 'center' | 'right';

export type FocalPoint = 'center' | 'top' | 'bottom' | 'left' | 'right';

export type SlideKind =
  | 'hero'
  | 'split'
  | 'promo'
  | 'video'
  | 'testimonial'
  | 'image-only';

export interface SlideItem {
  id: string;
  kind: SlideKind;
  imageUrl: string;
  mediaUrl?: string;
  alt: string;
  kicker: string;
  headline: string;
  description: string;
  secondaryMeta?: string;
  authorName?: string;
  ctaLabel: string;
  ctaHref: string;
  secondaryCtaLabel?: string;
  align: TextAlignment;
  focalPoint: FocalPoint;
  layerAnimation: LayerAnimation;
  scrimStrength: number;
}

export interface SliderConfig {
  id: string;
  title: string;
  layout: CarouselLayout;
  aspectRatio: AspectRatioOption;
  transition: TransitionEffect;
  durationMs: number;
  autoplay: boolean;
  intervalMs: number;
  loop: boolean;
  pauseOnHover: boolean;
  showArrows: boolean;
  showDots: boolean;
  showThumbnails: boolean;
  showProgress: boolean;
  slides: SlideItem[];
}

export const SLIDER_STORAGE_KEY = 'veloslider:config:v1';
export const SLIDER_COLLECTION_KEY = 'veloslider:collection:v1';

export function createInitialSliderConfig(): SliderConfig {
  return {
    id: 'featured-showcase',
    title: 'Editorial & Product Showcase',
    layout: 'hero',
    aspectRatio: '16/9',
    transition: 'parallax',
    durationMs: 650,
    autoplay: true,
    intervalMs: 5500,
    loop: true,
    pauseOnHover: true,
    showArrows: true,
    showDots: true,
    showThumbnails: true,
    showProgress: true,
    slides: [
      {
        id: 'slide-1',
        kind: 'hero',
        imageUrl: '/images/banner-slider-demo/slide_arch_pavilion_1795818551471.jpg',
        alt: 'Minimalist concrete and glass pavilion beside a reflecting pool at golden hour',
        kicker: 'Hero Banner · Architecture',
        headline: 'Quiet Concrete & Golden Light',
        description:
          'First slide renders eagerly with fetchpriority="high" and locked aspect ratio for instant Largest Contentful Paint and zero layout shift.',
        ctaLabel: 'Explore Residence',
        ctaHref: '#residence',
        align: 'left',
        focalPoint: 'center',
        layerAnimation: 'rise',
        scrimStrength: 62,
      },
      {
        id: 'slide-2',
        kind: 'split',
        imageUrl: '/images/banner-slider-demo/slide_studio_audio_1795818551701.jpg',
        alt: 'Matte black anodized aluminum turntable and studio headphones on travertine stone',
        kicker: 'Split Product · Reference Series',
        headline: 'Machined Analog Turntable',
        description:
          'Two-column editorial split keeps product photography unobstructed beside crisp specifications and call-to-action.',
        secondaryMeta: '$1,490 · Free 48h Shipping · In Stock',
        ctaLabel: 'Configure Unit',
        ctaHref: '#audio-specs',
        secondaryCtaLabel: 'Spec Sheet',
        align: 'left',
        focalPoint: 'center',
        layerAnimation: 'slide-left',
        scrimStrength: 50,
      },
      {
        id: 'slide-3',
        kind: 'promo',
        imageUrl: '/images/banner-slider-demo/slide_coastal_cliff_1795818551436.jpg',
        alt: 'Scenic coastal road winding along rugged ocean cliffs at twilight',
        kicker: 'Seasonal Campaign · Limited Run',
        headline: 'Autumn Expedition Collection',
        description:
          'High-contrast promotional banner format built for campaign launches with direct crawlable links and zero layout shift.',
        secondaryMeta: '25% Off Select Kits · Code AUTUMN25 · Ends Sunday',
        ctaLabel: 'Shop Campaign',
        ctaHref: '#campaign',
        align: 'center',
        focalPoint: 'center',
        layerAnimation: 'wipe',
        scrimStrength: 68,
      },
      {
        id: 'slide-4',
        kind: 'testimonial',
        imageUrl: '/images/banner-slider-demo/slide_botanical_atrium_1795818552062.jpg',
        alt: 'Sunlit glass and steel botanical conservatory filled with architectural ferns',
        kicker: 'Client Story · Conservatory Studio',
        headline:
          'Switching from Master Slider cut our homepage LCP by 1.4 seconds while keeping every transition smooth.',
        description: '',
        authorName: 'Minh Nguyen',
        secondaryMeta: 'Principal Architect · Botanica Atelier',
        ctaLabel: 'Read Case Study',
        ctaHref: '#case-study',
        align: 'left',
        focalPoint: 'center',
        layerAnimation: 'rise',
        scrimStrength: 72,
      },
    ],
  };
}

export function loadStoredSliderConfig(bannerId?: string | null): SliderConfig {
  try {
    if (bannerId) {
      const colRaw = window.localStorage.getItem(SLIDER_COLLECTION_KEY);
      if (colRaw) {
        const list = JSON.parse(colRaw) as SliderConfig[];
        const found = Array.isArray(list)
          ? list.find((item) => item.id === bannerId)
          : undefined;
        if (found && Array.isArray(found.slides)) {
          return normalizeConfig(found);
        }
      }
    }

    const raw = window.localStorage.getItem(SLIDER_STORAGE_KEY);
    if (!raw) return createInitialSliderConfig();
    const parsed = JSON.parse(raw) as Partial<SliderConfig>;
    if (!parsed || !Array.isArray(parsed.slides)) {
      return createInitialSliderConfig();
    }
    return normalizeConfig(parsed);
  } catch {
    return createInitialSliderConfig();
  }
}

function normalizeConfig(parsed: Partial<SliderConfig>): SliderConfig {
  const base = createInitialSliderConfig();
  return {
    ...base,
    ...parsed,
    slides: (parsed.slides ?? base.slides).map((slide) => ({
      ...slide,
      kind: slide.kind ?? 'hero',
    })),
  };
}
