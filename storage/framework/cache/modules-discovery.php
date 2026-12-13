<?php return array (
  'metadata' => 
  array (
    'auto-index' => 
    array (
      'type' => 'feature',
      'priority' => 30,
      'enabled' => true,
      'description' => 'Auto index: submits URLs to Google Index API and tracks submission status. Defensive no-op without credentials.',
      'namespace' => '',
      'entry' => 'Module.php',
      'providers' => 
      array (
        0 => 'Modules\\AutoIndex\\Providers\\AutoIndexServiceProvider',
      ),
      'routes' => 
      array (
      ),
      'route_prefix' => '',
      'requires' => 
      array (
        'php' => '^8.1',
      ),
      'dependencies' => 
      array (
      ),
      'provides' => 
      array (
        0 => 'auto-index.service',
      ),
      'autoload' => 
      array (
        'psr-4' => 
        array (
          'Modules\\AutoIndex\\' => 'src/',
        ),
      ),
      'functions' => 
      array (
      ),
      'keywords' => 
      array (
      ),
      'composer' => false,
      'name' => 'auto-index',
      'version' => '1.0.0',
      'depends' => 
      array (
        0 => 'seo',
      ),
      '_type' => 'feature',
      '_path' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/auto-index',
    ),
    'banner-slider' => 
    array (
      'type' => 'data',
      'priority' => 5,
      'enabled' => true,
      'description' => 'Banner slider trang chủ — CRUD slide trên table logo (category slideshow) như legacy, render Swiper.',
      'namespace' => '',
      'entry' => 'Module.php',
      'providers' => 
      array (
        0 => 'Modules\\BannerSlider\\Providers\\BannerSliderServiceProvider',
      ),
      'routes' => 
      array (
      ),
      'route_prefix' => '',
      'requires' => 
      array (
        'php' => '^8.1',
      ),
      'dependencies' => 
      array (
      ),
      'provides' => 
      array (
        0 => 'banner-slider.admin',
      ),
      'autoload' => 
      array (
        'psr-4' => 
        array (
          'Modules\\BannerSlider\\' => 'src/',
        ),
      ),
      'functions' => 
      array (
      ),
      'keywords' => 
      array (
      ),
      'composer' => false,
      'name' => 'banner-slider',
      'version' => '1.0.0',
      'depends' => 
      array (
      ),
      'admin' => 
      array (
        'data_type' => 'Nội dung',
        'group' => 'Nội dung',
        'group_icon' => '📄',
        'nav' => 
        array (
          'label' => 'Banner Slider',
          'url' => '/dashboard/banner-slider',
          'icon' => '🖼️',
        ),
      ),
      '_type' => 'data',
      '_path' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/banner-slider',
    ),
    'category' => 
    array (
      'type' => 'data',
      'priority' => 44,
      'enabled' => true,
      'description' => 'Danh mục (categories) — taxonomy + nav tree, quản lý qua generic CRUD.',
      'namespace' => '',
      'entry' => 'Module.php',
      'providers' => 
      array (
      ),
      'routes' => 
      array (
      ),
      'route_prefix' => '',
      'requires' => 
      array (
        'php' => '^8.1',
      ),
      'dependencies' => 
      array (
      ),
      'provides' => 
      array (
        0 => 'category.data',
      ),
      'autoload' => 
      array (
        'psr-4' => 
        array (
          'Modules\\Category\\' => 'src/',
        ),
      ),
      'functions' => 
      array (
      ),
      'keywords' => 
      array (
      ),
      'composer' => false,
      'name' => 'category',
      'version' => '1.0.0',
      'depends' => 
      array (
      ),
      'admin' => 
      array (
        'data_type' => 'Danh mục',
        'group' => 'Nội dung',
        'group_icon' => '📄',
        'nav' => 
        array (
          'label' => 'Danh mục',
          'url' => '/dashboard/category',
          'icon' => '📂',
        ),
        'crud' => 
        array (
          'table' => 'categories',
          'pk' => 'id',
          'title' => 'Danh mục',
          'title_field' => 'name',
          'list_fields' => 
          array (
            0 => 'name',
            1 => 'url',
            2 => 'data_type',
            3 => 'is_active',
          ),
          'form_fields' => 
          array (
            0 => 'name',
            1 => 'parent_id',
            2 => 'is_active',
            3 => 'sort_order',
            4 => 'url',
            5 => 'data_type',
            6 => 'position',
            7 => 'seo_title',
            8 => 'seo_keywords',
            9 => 'seo_description',
            10 => 'image',
            11 => 'lang',
          ),
        ),
      ),
      '_type' => 'data',
      '_path' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/category',
    ),
    'comment' => 
    array (
      'type' => 'data',
      'priority' => 43,
      'enabled' => true,
      'description' => 'Product comments — submit handler (POST /comment/post). Render list still in legacy product page.',
      'namespace' => '',
      'entry' => 'Module.php',
      'providers' => 
      array (
        0 => 'Modules\\Comment\\Providers\\CommentServiceProvider',
      ),
      'routes' => 
      array (
      ),
      'route_prefix' => '',
      'requires' => 
      array (
        'php' => '^8.1',
      ),
      'dependencies' => 
      array (
      ),
      'provides' => 
      array (
        0 => 'comment.data',
      ),
      'autoload' => 
      array (
        'psr-4' => 
        array (
          'Modules\\Comment\\' => 'src/',
        ),
      ),
      'functions' => 
      array (
      ),
      'keywords' => 
      array (
      ),
      'composer' => false,
      'name' => 'comment',
      'version' => '1.0.0',
      'depends' => 
      array (
      ),
      '_type' => 'data',
      '_path' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/comment',
    ),
    'contact' => 
    array (
      'type' => 'data',
      'priority' => 41,
      'enabled' => true,
      'description' => 'Liên hệ — form contact public + inbox form_submissions (form=contact).',
      'namespace' => '',
      'entry' => 'Module.php',
      'providers' => 
      array (
        0 => 'Modules\\Contact\\Providers\\ContactServiceProvider',
      ),
      'routes' => 
      array (
      ),
      'route_prefix' => '',
      'requires' => 
      array (
        'php' => '^8.1',
      ),
      'dependencies' => 
      array (
      ),
      'provides' => 
      array (
        0 => 'contact.data',
      ),
      'autoload' => 
      array (
        'psr-4' => 
        array (
          'Modules\\Contact\\' => 'src/',
        ),
      ),
      'functions' => 
      array (
      ),
      'keywords' => 
      array (
      ),
      'composer' => false,
      'name' => 'contact',
      'version' => '1.0.0',
      'depends' => 
      array (
      ),
      'admin' => 
      array (
        'data_type' => 'Liên hệ',
        'group_icon' => '✉️',
        'nav' => 
        array (
          'label' => 'Liên hệ',
          'url' => '/dashboard/contact',
          'icon' => '✉️',
        ),
        'crud' => 
        array (
          'table' => 'form_submissions',
          'pk' => 'id',
          'title' => 'Liên hệ',
          'title_field' => 'name',
          'filters' => 
          array (
            'form' => 'contact',
          ),
          'list_fields' => 
          array (
            0 => 'name',
            1 => 'email',
            2 => 'phone',
            3 => 'is_read',
            4 => 'created_at',
          ),
          'form_fields' => 
          array (
            0 => 'name',
            1 => 'email',
            2 => 'phone',
            3 => 'address',
            4 => 'subject',
            5 => 'body',
            6 => 'is_read',
            7 => 'status',
          ),
        ),
        'group' => 'Liên hệ',
      ),
      '_type' => 'data',
      '_path' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/contact',
    ),
    'content' => 
    array (
      'type' => 'data',
      'priority' => 43,
      'enabled' => true,
      'description' => 'Nội dung generic (news/page/service/…) — một bảng `content` cho mọi type editorial, thay cho news/info/service/video/… legacy.',
      'namespace' => '',
      'entry' => 'Module.php',
      'providers' => 
      array (
      ),
      'routes' => 
      array (
      ),
      'route_prefix' => '',
      'requires' => 
      array (
        'php' => '^8.1',
      ),
      'dependencies' => 
      array (
      ),
      'provides' => 
      array (
        0 => 'content.data',
      ),
      'autoload' => 
      array (
        'psr-4' => 
        array (
          'Modules\\Content\\' => 'src/',
        ),
      ),
      'functions' => 
      array (
      ),
      'keywords' => 
      array (
      ),
      'composer' => false,
      'name' => 'content',
      'version' => '1.0.0',
      'depends' => 
      array (
      ),
      'admin' => 
      array (
        'data_type' => 'Nội dung',
        'group' => 'Nội dung',
        'group_icon' => '📄',
        'nav' => 
        array (
          'label' => 'Nội dung',
          'url' => '/dashboard/content',
          'icon' => '📝',
        ),
        'crud' => 
        array (
          'table' => 'content',
          'pk' => 'id',
          'title' => 'Nội dung',
          'title_field' => 'title',
          'list_fields' => 
          array (
            0 => 'title',
            1 => 'type',
            2 => 'category_id',
            3 => 'is_active',
            4 => 'published_at',
          ),
          'form_fields' => 
          array (
            0 => 'type',
            1 => 'title',
            2 => 'category_id',
            3 => 'url',
            4 => 'excerpt',
            5 => 'body',
            6 => 'image',
            7 => 'seo_title',
            8 => 'seo_description',
            9 => 'seo_keywords',
            10 => 'tags',
            11 => 'is_active',
            12 => 'is_featured',
            13 => 'on_home',
            14 => 'sort_order',
            15 => 'published_at',
            16 => 'lang',
          ),
        ),
      ),
      '_type' => 'data',
      '_path' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/content',
    ),
    'dashboard' => 
    array (
      'type' => 'admin',
      'priority' => 10,
      'enabled' => true,
      'description' => 'Headless-CMS style admin dashboard (SPA shell served by RoadRunner).',
      'namespace' => '',
      'entry' => 'Module.php',
      'providers' => 
      array (
        0 => 'Modules\\Dashboard\\Providers\\DashboardServiceProvider',
      ),
      'routes' => 
      array (
      ),
      'route_prefix' => '/dashboard',
      'requires' => 
      array (
        'php' => '^8.1',
      ),
      'dependencies' => 
      array (
      ),
      'provides' => 
      array (
        0 => 'dashboard.context',
      ),
      'autoload' => 
      array (
        'psr-4' => 
        array (
          'Modules\\Dashboard\\' => 'src/',
        ),
      ),
      'functions' => 
      array (
      ),
      'keywords' => 
      array (
      ),
      'composer' => false,
      'name' => 'dashboard',
      'version' => '1.0.0',
      'depends' => 
      array (
      ),
      'admin' => 
      array (
        'group' => 'Bán Hàng',
        'group_icon' => '🛒',
        'nav' => 
        array (
          'label' => 'Đơn hàng',
          'url' => '/dashboard/orders',
          'icon' => '🧾',
          'badge' => 'pending_orders',
        ),
      ),
      '_type' => 'admin',
      '_path' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/dashboard',
    ),
    'data-migrate' => 
    array (
      'type' => 'data',
      'priority' => 45,
      'enabled' => true,
      'description' => 'Migrate data from the old web (sitemap / urls.txt) into the new architecture, preserving URL, HTML, content.',
      'namespace' => '',
      'entry' => 'Module.php',
      'providers' => 
      array (
        0 => 'Modules\\DataMigrate\\Providers\\DataMigrateServiceProvider',
      ),
      'routes' => 
      array (
      ),
      'route_prefix' => '',
      'requires' => 
      array (
        'php' => '^8.1',
      ),
      'dependencies' => 
      array (
      ),
      'provides' => 
      array (
        0 => 'data.migrate',
      ),
      'autoload' => 
      array (
        'psr-4' => 
        array (
          'Modules\\DataMigrate\\' => 'src/',
        ),
      ),
      'functions' => 
      array (
      ),
      'keywords' => 
      array (
      ),
      'composer' => false,
      'name' => 'data-migrate',
      'version' => '1.0.0',
      'depends' => 
      array (
      ),
      '_type' => 'data',
      '_path' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/data-migrate',
    ),
    'ecommerce' => 
    array (
      'type' => 'data',
      'priority' => 47,
      'enabled' => true,
      'description' => 'Ecommerce — sản phẩm (products), giỏ hàng (session) và đơn hàng (orders).',
      'namespace' => '',
      'entry' => 'Module.php',
      'providers' => 
      array (
        0 => 'Modules\\Ecommerce\\Providers\\EcommerceServiceProvider',
      ),
      'routes' => 
      array (
      ),
      'route_prefix' => '',
      'requires' => 
      array (
        'php' => '^8.1',
      ),
      'dependencies' => 
      array (
      ),
      'provides' => 
      array (
        0 => 'ecommerce.data',
        1 => 'ecommerce.cart',
      ),
      'autoload' => 
      array (
        'psr-4' => 
        array (
          'Modules\\Ecommerce\\' => 'src/',
        ),
      ),
      'functions' => 
      array (
      ),
      'keywords' => 
      array (
      ),
      'composer' => false,
      'name' => 'ecommerce',
      'version' => '1.0.0',
      'depends' => 
      array (
      ),
      'config' => 
      array (
        'paths' => 
        array (
          'products' => '/san-pham',
          'cart' => '/gio-hang',
          'addcart' => '/addcart',
        ),
      ),
      'admin' => 
      array (
        'data_type' => 'Sản phẩm',
        'group_icon' => '🛒',
        'group' => 'Bán Hàng',
        'nav' => 
        array (
          'label' => 'Sản phẩm',
          'url' => '/dashboard/ecommerce',
          'icon' => '🛒',
        ),
        'crud' => 
        array (
          'table' => 'products',
          'pk' => 'id',
          'title' => 'Sản phẩm',
          'title_field' => 'title',
          'list_fields' => 
          array (
            0 => 'title',
            1 => 'price',
            2 => 'discount_price',
            3 => 'is_active',
          ),
          'form_fields' => 
          array (
            0 => 'title',
            1 => 'category_id',
            2 => 'sku',
            3 => 'price',
            4 => 'price_label',
            5 => 'discount_percent',
            6 => 'discount_price',
            7 => 'is_active',
            8 => 'is_new',
            9 => 'summary',
            10 => 'body',
            11 => 'image',
            12 => 'url',
            13 => 'sort_order',
            14 => 'tags',
          ),
        ),
      ),
      '_type' => 'data',
      '_path' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/ecommerce',
    ),
    'email' => 
    array (
      'type' => 'support',
      'priority' => 10,
      'enabled' => false,
      'description' => 'Email delivery service — provides mail sender for other modules',
      'namespace' => '',
      'entry' => 'Module.php',
      'providers' => 
      array (
        0 => 'Modules\\Email\\Providers\\EmailServiceProvider',
      ),
      'routes' => 
      array (
      ),
      'route_prefix' => '',
      'requires' => 
      array (
        'php' => '^8.1',
      ),
      'dependencies' => 
      array (
      ),
      'provides' => 
      array (
        0 => 'email.sender',
        1 => 'email.template',
      ),
      'autoload' => 
      array (
        'psr-4' => 
        array (
          'Modules\\Email\\' => 'src/',
        ),
      ),
      'functions' => 
      array (
      ),
      'keywords' => 
      array (
      ),
      'composer' => false,
      'name' => 'email',
      'version' => '1.0.0',
      'depends' => 
      array (
      ),
      'consumes' => 
      array (
      ),
      '_type' => 'support',
      '_path' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/email',
    ),
    'faq' => 
    array (
      'type' => 'data',
      'priority' => 42,
      'enabled' => true,
      'description' => 'FAQ / customer questions — replaces legacy sendquestion submit (POST /faq/send).',
      'namespace' => '',
      'entry' => 'Module.php',
      'providers' => 
      array (
        0 => 'Modules\\Faq\\Providers\\FaqServiceProvider',
      ),
      'routes' => 
      array (
      ),
      'route_prefix' => '',
      'requires' => 
      array (
        'php' => '^8.1',
      ),
      'dependencies' => 
      array (
      ),
      'provides' => 
      array (
        0 => 'faq.data',
      ),
      'autoload' => 
      array (
        'psr-4' => 
        array (
          'Modules\\Faq\\' => 'src/',
        ),
      ),
      'functions' => 
      array (
      ),
      'keywords' => 
      array (
      ),
      'composer' => false,
      'name' => 'faq',
      'version' => '1.0.0',
      'depends' => 
      array (
      ),
      '_type' => 'data',
      '_path' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/faq',
    ),
    'flashsale' => 
    array (
      'type' => 'data',
      'priority' => 48,
      'enabled' => true,
      'description' => 'Trang FlashSale — danh sách sản phẩm đang giảm giá (pricekm > 0), markup giống /flashsale/ legacy.',
      'namespace' => '',
      'entry' => 'Module.php',
      'providers' => 
      array (
        0 => 'Modules\\Flashsale\\Providers\\FlashsaleServiceProvider',
      ),
      'routes' => 
      array (
      ),
      'route_prefix' => '',
      'requires' => 
      array (
        'php' => '^8.1',
      ),
      'dependencies' => 
      array (
      ),
      'provides' => 
      array (
        0 => 'flashsale.page',
      ),
      'autoload' => 
      array (
        'psr-4' => 
        array (
          'Modules\\Flashsale\\' => 'src/',
        ),
      ),
      'functions' => 
      array (
      ),
      'keywords' => 
      array (
      ),
      'composer' => false,
      'name' => 'flashsale',
      'version' => '1.0.0',
      'depends' => 
      array (
      ),
      '_type' => 'data',
      '_path' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/flashsale',
    ),
    'home' => 
    array (
      'type' => 'data',
      'priority' => 60,
      'enabled' => true,
      'description' => 'Trang chủ động — render theo danh sách section cấu hình (config.sections). Mỗi section là một component độc lập, có thể là HTML thô, view bất kỳ, danh sách sản phẩm/tin tức, slideshow... Dễ mở rộng.',
      'namespace' => '',
      'entry' => 'Module.php',
      'providers' => 
      array (
        0 => 'Modules\\Home\\Providers\\HomeServiceProvider',
      ),
      'routes' => 
      array (
      ),
      'route_prefix' => '',
      'requires' => 
      array (
        'php' => '^8.1',
      ),
      'dependencies' => 
      array (
      ),
      'provides' => 
      array (
        0 => 'home.page',
      ),
      'autoload' => 
      array (
        'psr-4' => 
        array (
          'Modules\\Home\\' => 'src/',
        ),
      ),
      'functions' => 
      array (
      ),
      'keywords' => 
      array (
      ),
      'composer' => false,
      'name' => 'home',
      'version' => '1.0.0',
      'depends' => 
      array (
      ),
      'config' => 
      array (
        'path' => '/',
        'sections' => 
        array (
          0 => 
          array (
            'type' => 'homeblocks',
            'data' => 
            array (
              'blocks' => 
              array (
                0 => 
                array (
                  'kind' => 'product',
                  'cat' => 1,
                  'url' => '/flashsale/',
                  'label' => 'Flash Sale ',
                  'icon' => '/uploaded/ico/flash-sale-icon.png',
                ),
                1 => 
                array (
                  'kind' => 'product',
                  'cat' => 64,
                  'url' => '/top-san-pham-ban-chay/',
                  'label' => 'Top sản phẩm bán chạy',
                  'icon' => '/uploaded/ico/icon-hot.gif',
                ),
                2 => 
                array (
                  'kind' => 'product',
                  'cat' => 2,
                  'url' => '/cay-gia/',
                  'label' => '308+ Mẫu Cây Giả Trang Trí ',
                  'icon' => '',
                ),
                3 => 
                array (
                  'kind' => 'product',
                  'cat' => 12,
                  'url' => '/co-la-reu-gia/',
                  'label' => 'Cỏ, lá, rêu giả',
                  'icon' => '',
                ),
                4 => 
                array (
                  'kind' => 'product',
                  'cat' => 23,
                  'url' => '/hoa-gia/',
                  'label' => 'Hoa Giả',
                  'icon' => '',
                ),
                5 => 
                array (
                  'kind' => 'service',
                  'cat' => 38,
                  'url' => '/thi-cong-tieu-canh/',
                  'label' => 'Thi công tiểu cảnh',
                ),
                6 => 
                array (
                  'kind' => 'artifact',
                ),
              ),
            ),
          ),
        ),
      ),
      '_type' => 'data',
      '_path' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/home',
    ),
    'media' => 
    array (
      'type' => 'data',
      'priority' => 41,
      'enabled' => true,
      'description' => 'Thư viện ảnh đa hình (media) — thay cho legacy sys_image, gắn ảnh vào bất kỳ entity nào.',
      'namespace' => '',
      'entry' => 'Module.php',
      'providers' => 
      array (
      ),
      'routes' => 
      array (
      ),
      'route_prefix' => '',
      'requires' => 
      array (
        'php' => '^8.1',
      ),
      'dependencies' => 
      array (
      ),
      'provides' => 
      array (
        0 => 'media.data',
      ),
      'autoload' => 
      array (
        'psr-4' => 
        array (
          'Modules\\Media\\' => 'src/',
        ),
      ),
      'functions' => 
      array (
      ),
      'keywords' => 
      array (
      ),
      'composer' => false,
      'name' => 'media',
      'version' => '1.0.0',
      'depends' => 
      array (
      ),
      'admin' => 
      array (
        'data_type' => 'Media',
        'group' => 'Nội dung',
        'group_icon' => '🖼️',
        'nav' => 
        array (
          'label' => 'Thư viện ảnh',
          'url' => '/dashboard/media',
          'icon' => '🖼️',
        ),
        'crud' => 
        array (
          'table' => 'media',
          'pk' => 'id',
          'title' => 'Thư viện ảnh',
          'title_field' => 'title',
          'list_fields' => 
          array (
            0 => 'title',
            1 => 'entity_type',
            2 => 'path',
            3 => 'sort_order',
            4 => 'is_active',
          ),
          'form_fields' => 
          array (
            0 => 'entity_type',
            1 => 'entity_id',
            2 => 'category_id',
            3 => 'title',
            4 => 'caption',
            5 => 'path',
            6 => 'type_code',
            7 => 'sort_order',
            8 => 'is_active',
          ),
        ),
      ),
      '_type' => 'data',
      '_path' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/media',
    ),
    'news' => 
    array (
      'type' => 'data',
      'priority' => 45,
      'enabled' => true,
      'description' => 'Tin tức (content type=news) — list + detail render bằng Stempler; data sống trong bảng `content`.',
      'namespace' => '',
      'entry' => 'Module.php',
      'providers' => 
      array (
        0 => 'Modules\\News\\Providers\\NewsServiceProvider',
      ),
      'routes' => 
      array (
      ),
      'route_prefix' => '',
      'requires' => 
      array (
        'php' => '^8.1',
      ),
      'dependencies' => 
      array (
      ),
      'provides' => 
      array (
        0 => 'news.data',
      ),
      'autoload' => 
      array (
        'psr-4' => 
        array (
          'Modules\\News\\' => 'src/',
        ),
      ),
      'functions' => 
      array (
      ),
      'keywords' => 
      array (
      ),
      'composer' => false,
      'name' => 'news',
      'version' => '1.0.0',
      'depends' => 
      array (
      ),
      'admin' => 
      array (
        'data_type' => 'Tin tức',
        'group_icon' => '📄',
        'group' => 'Nội dung',
        'nav' => 
        array (
          'label' => 'Tin tức',
          'url' => '/dashboard/news',
          'icon' => '📰',
        ),
        'crud' => 
        array (
          'table' => 'content',
          'pk' => 'id',
          'title' => 'Tin tức',
          'title_field' => 'title',
          'filters' => 
          array (
            'type' => 'news',
          ),
          'list_fields' => 
          array (
            0 => 'title',
            1 => 'url',
            2 => 'is_active',
            3 => 'published_at',
          ),
          'form_fields' => 
          array (
            0 => 'title',
            1 => 'seo_title',
            2 => 'url',
            3 => 'category_id',
            4 => 'is_active',
            5 => 'excerpt',
            6 => 'body',
            7 => 'seo_keywords',
            8 => 'seo_description',
            9 => 'image',
            10 => 'sort_order',
            11 => 'on_home',
          ),
        ),
      ),
      '_type' => 'data',
      '_path' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/news',
    ),
    'newsletter' => 
    array (
      'type' => 'data',
      'priority' => 40,
      'enabled' => true,
      'description' => 'Newsletter subscribers — bảng newsletter_subscribers (hợp nhất legacy).',
      'namespace' => '',
      'entry' => 'Module.php',
      'providers' => 
      array (
        0 => 'Modules\\Newsletter\\Providers\\NewsletterServiceProvider',
      ),
      'routes' => 
      array (
      ),
      'route_prefix' => '',
      'requires' => 
      array (
        'php' => '^8.1',
      ),
      'dependencies' => 
      array (
      ),
      'provides' => 
      array (
        0 => 'newsletter.data',
      ),
      'autoload' => 
      array (
        'psr-4' => 
        array (
          'Modules\\Newsletter\\' => 'src/',
        ),
      ),
      'functions' => 
      array (
      ),
      'keywords' => 
      array (
      ),
      'composer' => false,
      'name' => 'newsletter',
      'version' => '1.0.0',
      'depends' => 
      array (
      ),
      'admin' => 
      array (
        'data_type' => 'Marketing',
        'group_icon' => '📣',
        'group' => 'Marketing',
        'nav' => 
        array (
          'label' => 'Newsletter',
          'url' => '/dashboard/newsletter',
          'icon' => '✉️',
        ),
        'crud' => 
        array (
          'table' => 'newsletter_subscribers',
          'pk' => 'id',
          'title' => 'Đăng ký nhận tin',
          'title_field' => 'email',
          'list_fields' => 
          array (
            0 => 'email',
            1 => 'name',
            2 => 'phone',
            3 => 'created_at',
          ),
          'form_fields' => 
          array (
            0 => 'email',
            1 => 'name',
            2 => 'phone',
            3 => 'address',
            4 => 'message',
          ),
        ),
      ),
      '_type' => 'data',
      '_path' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/newsletter',
    ),
    'notfound' => 
    array (
      'type' => 'data',
      'priority' => 70,
      'enabled' => true,
      'description' => 'Trang 404 — thay legacy 404.php.',
      'namespace' => '',
      'entry' => 'Module.php',
      'providers' => 
      array (
        0 => 'Modules\\NotFound\\Providers\\NotFoundServiceProvider',
      ),
      'routes' => 
      array (
      ),
      'route_prefix' => '',
      'requires' => 
      array (
        'php' => '^8.1',
      ),
      'dependencies' => 
      array (
      ),
      'provides' => 
      array (
        0 => 'notfound.page',
      ),
      'autoload' => 
      array (
        'psr-4' => 
        array (
          'Modules\\NotFound\\' => 'src/',
        ),
      ),
      'functions' => 
      array (
      ),
      'keywords' => 
      array (
      ),
      'composer' => false,
      'name' => 'notfound',
      'version' => '1.0.0',
      'depends' => 
      array (
      ),
      '_type' => 'data',
      '_path' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/notfound',
    ),
    'pages' => 
    array (
      'type' => 'data',
      'priority' => 65,
      'enabled' => true,
      'description' => 'Category pages catch-all (daily/article/service/info/...) — thay legacy page modules. Route fallback /{alias}.',
      'namespace' => '',
      'entry' => 'Module.php',
      'providers' => 
      array (
        0 => 'Modules\\Pages\\Providers\\PagesServiceProvider',
      ),
      'routes' => 
      array (
      ),
      'route_prefix' => '',
      'requires' => 
      array (
        'php' => '^8.1',
      ),
      'dependencies' => 
      array (
      ),
      'provides' => 
      array (
        0 => 'pages.catchall',
      ),
      'autoload' => 
      array (
        'psr-4' => 
        array (
          'Modules\\Pages\\' => 'src/',
        ),
      ),
      'functions' => 
      array (
      ),
      'keywords' => 
      array (
      ),
      'composer' => false,
      'name' => 'pages',
      'version' => '1.0.0',
      'depends' => 
      array (
      ),
      '_type' => 'data',
      '_path' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/pages',
    ),
    'rewrite-url' => 
    array (
      'type' => 'core',
      'priority' => 10,
      'enabled' => true,
      'description' => 'URL rewrite nhiều tầng (code routes > object URL > datatype format > 404): bất kỳ loại data nào cũng gắn được URL bất kỳ — Strategy/Chain of Responsibility/Template Method/Builder/Facade/Decorator.',
      'namespace' => '',
      'entry' => 'Module.php',
      'providers' => 
      array (
        0 => 'Modules\\RewriteUrl\\Providers\\RewriteUrlServiceProvider',
      ),
      'routes' => 
      array (
      ),
      'route_prefix' => '',
      'requires' => 
      array (
        'php' => '^8.1',
      ),
      'dependencies' => 
      array (
      ),
      'provides' => 
      array (
        0 => 'rewrite.url',
        1 => 'rewrite.object',
        2 => 'rewrite.datatype',
      ),
      'autoload' => 
      array (
        'psr-4' => 
        array (
          'Modules\\RewriteUrl\\' => 'src/',
        ),
      ),
      'functions' => 
      array (
      ),
      'keywords' => 
      array (
      ),
      'composer' => false,
      'name' => 'rewrite-url',
      'version' => '1.0.0',
      'depends' => 
      array (
      ),
      '_type' => 'core',
      '_path' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/rewrite-url',
    ),
    'sample' => 
    array (
      'type' => 'route',
      'priority' => 50,
      'enabled' => true,
      'description' => 'Example route module — handles /api/sample/* endpoints',
      'namespace' => '',
      'entry' => 'Module.php',
      'providers' => 
      array (
        0 => 'Modules\\Sample\\Providers\\SampleServiceProvider',
      ),
      'routes' => 
      array (
        0 => 
        array (
          'method' => 'GET',
          'path' => '/hello',
          'handler' => 
          array (
            0 => 'Modules\\Sample\\Controllers\\SampleController',
            1 => 'hello',
          ),
        ),
        1 => 
        array (
          'method' => 'GET',
          'path' => '/hello/{name}',
          'handler' => 
          array (
            0 => 'Modules\\Sample\\Controllers\\SampleController',
            1 => 'greet',
          ),
        ),
      ),
      'route_prefix' => '/api/sample',
      'requires' => 
      array (
        'php' => '^8.1',
      ),
      'dependencies' => 
      array (
      ),
      'provides' => 
      array (
        0 => 'sample.greeting',
      ),
      'autoload' => 
      array (
        'psr-4' => 
        array (
          'Modules\\Sample\\' => 'src/',
        ),
      ),
      'functions' => 
      array (
        'greeter' => 
        array (
          'description' => 'Greeting functions',
          'type' => 'route',
          'routes' => 
          array (
            0 => 
            array (
              'method' => 'GET',
              'path' => '/greet/{name}',
              'handler' => 
              array (
                0 => 'Modules\\Sample\\Controllers\\SampleController',
                1 => 'greet',
              ),
            ),
          ),
          'provides' => 
          array (
            0 => 'sample.greeter',
          ),
        ),
        'admin' => 
        array (
          'description' => 'Admin functions',
          'type' => 'route',
          'route_prefix' => '/admin',
          'routes' => 
          array (
            0 => 
            array (
              'method' => 'GET',
              'path' => '/dashboard',
              'handler' => 
              array (
                0 => 'Modules\\Sample\\Controllers\\SampleController',
                1 => 'hello',
              ),
            ),
          ),
          'functions' => 
          array (
            'users' => 
            array (
              'description' => 'User management',
              'routes' => 
              array (
                0 => 
                array (
                  'method' => 'GET',
                  'path' => '/users',
                  'handler' => 
                  array (
                    0 => 'Modules\\Sample\\Controllers\\SampleController',
                    1 => 'hello',
                  ),
                ),
              ),
            ),
          ),
        ),
      ),
      'keywords' => 
      array (
      ),
      'composer' => false,
      'name' => 'sample',
      'version' => '1.0.0',
      'depends' => 
      array (
      ),
      'consumes' => 
      array (
      ),
      '_type' => 'route',
      '_path' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/sample',
    ),
    'sample.greeter' => 
    array (
      'description' => 'Greeting functions',
      'type' => 'route',
      'routes' => 
      array (
        0 => 
        array (
          'method' => 'GET',
          'path' => '/greet/{name}',
          'handler' => 
          array (
            0 => 'Modules\\Sample\\Controllers\\SampleController',
            1 => 'greet',
          ),
        ),
      ),
      'provides' => 
      array (
        0 => 'sample.greeter',
      ),
      'name' => 'sample.greeter',
      'enabled' => true,
      'priority' => 50,
      '_function' => true,
      '_module' => 'sample',
      '_chain' => 
      array (
        0 => 'greeter',
      ),
      '_path' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/sample',
      '_parent' => NULL,
      'route_prefix' => '',
    ),
    'sample.admin' => 
    array (
      'description' => 'Admin functions',
      'type' => 'route',
      'route_prefix' => '/admin',
      'routes' => 
      array (
        0 => 
        array (
          'method' => 'GET',
          'path' => '/dashboard',
          'handler' => 
          array (
            0 => 'Modules\\Sample\\Controllers\\SampleController',
            1 => 'hello',
          ),
        ),
      ),
      'name' => 'sample.admin',
      'enabled' => true,
      'priority' => 50,
      '_function' => true,
      '_module' => 'sample',
      '_chain' => 
      array (
        0 => 'admin',
      ),
      '_path' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/sample',
      '_parent' => NULL,
    ),
    'sample.admin.users' => 
    array (
      'description' => 'User management',
      'routes' => 
      array (
        0 => 
        array (
          'method' => 'GET',
          'path' => '/users',
          'handler' => 
          array (
            0 => 'Modules\\Sample\\Controllers\\SampleController',
            1 => 'hello',
          ),
        ),
      ),
      'name' => 'sample.admin.users',
      'type' => 'support',
      'enabled' => true,
      'priority' => 50,
      '_function' => true,
      '_module' => 'sample',
      '_chain' => 
      array (
        0 => 'admin',
        1 => 'users',
      ),
      '_path' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/sample',
      '_parent' => 'sample.admin',
      'route_prefix' => '',
    ),
    'schema-org' => 
    array (
      'type' => 'feature',
      'priority' => 21,
      'enabled' => true,
      'description' => 'schema.org JSON-LD structured data injected into <head> via the shared render.head hook.',
      'namespace' => '',
      'entry' => 'Module.php',
      'providers' => 
      array (
        0 => 'Modules\\SchemaOrg\\Providers\\SchemaOrgServiceProvider',
      ),
      'routes' => 
      array (
      ),
      'route_prefix' => '',
      'requires' => 
      array (
        'php' => '^8.1',
      ),
      'dependencies' => 
      array (
      ),
      'provides' => 
      array (
        0 => 'schema-org.render',
      ),
      'autoload' => 
      array (
        'psr-4' => 
        array (
          'Modules\\SchemaOrg\\' => 'src/',
        ),
      ),
      'functions' => 
      array (
      ),
      'keywords' => 
      array (
      ),
      'composer' => false,
      'name' => 'schema-org',
      'version' => '1.0.0',
      'depends' => 
      array (
        0 => 'seo',
      ),
      '_type' => 'feature',
      '_path' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/schema-org',
    ),
    'search' => 
    array (
      'type' => 'data',
      'priority' => 55,
      'enabled' => true,
      'description' => 'Tìm kiếm (search_content) — thay legacy search.php + info_search.htm.',
      'namespace' => '',
      'entry' => 'Module.php',
      'providers' => 
      array (
        0 => 'Modules\\Search\\Providers\\SearchServiceProvider',
      ),
      'routes' => 
      array (
      ),
      'route_prefix' => '',
      'requires' => 
      array (
        'php' => '^8.1',
      ),
      'dependencies' => 
      array (
      ),
      'provides' => 
      array (
        0 => 'search.page',
      ),
      'autoload' => 
      array (
        'psr-4' => 
        array (
          'Modules\\Search\\' => 'src/',
        ),
      ),
      'functions' => 
      array (
      ),
      'keywords' => 
      array (
      ),
      'composer' => false,
      'name' => 'search',
      'version' => '1.0.0',
      'depends' => 
      array (
      ),
      '_type' => 'data',
      '_path' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/search',
    ),
    'seo' => 
    array (
      'type' => 'feature',
      'priority' => 20,
      'enabled' => true,
      'description' => 'SEO metadata: edit-screen fields + <head> rendering via shared ModuleContext hooks.',
      'namespace' => '',
      'entry' => 'Module.php',
      'providers' => 
      array (
        0 => 'Modules\\Seo\\Providers\\SeoServiceProvider',
      ),
      'routes' => 
      array (
      ),
      'route_prefix' => '',
      'requires' => 
      array (
        'php' => '^8.1',
      ),
      'dependencies' => 
      array (
      ),
      'provides' => 
      array (
        0 => 'seo.service',
        1 => 'seo.edit_fields',
      ),
      'autoload' => 
      array (
        'psr-4' => 
        array (
          'Modules\\Seo\\' => 'src/',
        ),
      ),
      'functions' => 
      array (
      ),
      'keywords' => 
      array (
      ),
      'composer' => false,
      'name' => 'seo',
      'version' => '1.0.0',
      'depends' => 
      array (
      ),
      '_type' => 'feature',
      '_path' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/seo',
    ),
    'settings' => 
    array (
      'type' => 'data',
      'priority' => 42,
      'enabled' => true,
      'description' => 'Cấu hình site dạng key/value — hợp nhất legacy settings / settingshow / static / static_text / banner_slider config.',
      'namespace' => '',
      'entry' => 'Module.php',
      'providers' => 
      array (
      ),
      'routes' => 
      array (
      ),
      'route_prefix' => '',
      'requires' => 
      array (
        'php' => '^8.1',
      ),
      'dependencies' => 
      array (
      ),
      'provides' => 
      array (
        0 => 'settings.data',
      ),
      'autoload' => 
      array (
        'psr-4' => 
        array (
          'Modules\\Settings\\' => 'src/',
        ),
      ),
      'functions' => 
      array (
      ),
      'keywords' => 
      array (
      ),
      'composer' => false,
      'name' => 'settings',
      'version' => '1.0.0',
      'depends' => 
      array (
      ),
      'admin' => 
      array (
        'data_type' => 'Cấu hình',
        'group' => 'Hệ thống',
        'group_icon' => '⚙️',
        'nav' => 
        array (
          'label' => 'Cấu hình site',
          'url' => '/dashboard/settings',
          'icon' => '⚙️',
        ),
        'crud' => 
        array (
          'table' => 'settings',
          'pk' => 'id',
          'title' => 'Cấu hình site',
          'title_field' => 'name',
          'list_fields' => 
          array (
            0 => 'name',
            1 => 'updated_at',
          ),
          'form_fields' => 
          array (
            0 => 'name',
            1 => 'value',
          ),
        ),
      ),
      '_type' => 'data',
      '_path' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/settings',
    ),
    'static-pages' => 
    array (
      'type' => 'data',
      'priority' => 46,
      'enabled' => true,
      'description' => 'Trang tĩnh (content type=page) — chính sách/giới thiệu; data trong bảng `content`.',
      'namespace' => '',
      'entry' => 'Module.php',
      'providers' => 
      array (
        0 => 'Modules\\StaticPages\\Providers\\StaticPagesServiceProvider',
      ),
      'routes' => 
      array (
      ),
      'route_prefix' => '',
      'requires' => 
      array (
        'php' => '^8.1',
      ),
      'dependencies' => 
      array (
      ),
      'provides' => 
      array (
        0 => 'static-pages.data',
      ),
      'autoload' => 
      array (
        'psr-4' => 
        array (
          'Modules\\StaticPages\\' => 'src/',
        ),
      ),
      'functions' => 
      array (
      ),
      'keywords' => 
      array (
      ),
      'composer' => false,
      'name' => 'static-pages',
      'version' => '1.0.0',
      'depends' => 
      array (
      ),
      'admin' => 
      array (
        'data_type' => 'Trang tĩnh',
        'group_icon' => '📄',
        'group' => 'Nội dung',
        'nav' => 
        array (
          'label' => 'Trang tĩnh',
          'url' => '/dashboard/static-pages',
          'icon' => '📄',
        ),
        'crud' => 
        array (
          'table' => 'content',
          'pk' => 'id',
          'title' => 'Trang tĩnh',
          'title_field' => 'title',
          'filters' => 
          array (
            'type' => 'page',
          ),
          'list_fields' => 
          array (
            0 => 'title',
            1 => 'url',
            2 => 'category_id',
            3 => 'is_active',
          ),
          'form_fields' => 
          array (
            0 => 'title',
            1 => 'seo_title',
            2 => 'url',
            3 => 'category_id',
            4 => 'is_active',
            5 => 'excerpt',
            6 => 'body',
            7 => 'seo_keywords',
            8 => 'seo_description',
            9 => 'sort_order',
          ),
        ),
      ),
      '_type' => 'data',
      '_path' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/static-pages',
    ),
  ),
  '_paths' => 
  array (
    0 => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules',
    1 => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/framework/witals/modules',
    2 => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/framework/presto/Modules',
  ),
  'classmap' => 
  array (
    'Modules\\AutoIndex\\Controllers\\AutoIndexController' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/auto-index/src//Controllers/AutoIndexController.php',
    'Modules\\AutoIndex\\Providers\\AutoIndexServiceProvider' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/auto-index/src//Providers/AutoIndexServiceProvider.php',
    'Modules\\AutoIndex\\Services\\AutoIndexService' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/auto-index/src//Services/AutoIndexService.php',
    'Modules\\BannerSlider\\Controllers\\BannerSliderController' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/banner-slider/src//Controllers/BannerSliderController.php',
    'Modules\\BannerSlider\\Controllers\\values' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/banner-slider/src//Controllers/BannerSliderController.php',
    'Modules\\BannerSlider\\Providers\\BannerSliderServiceProvider' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/banner-slider/src//Providers/BannerSliderServiceProvider.php',
    'Modules\\Comment\\Controllers\\CommentController' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/comment/src//Controllers/CommentController.php',
    'Modules\\Comment\\Providers\\CommentServiceProvider' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/comment/src//Providers/CommentServiceProvider.php',
    'Modules\\Contact\\Controllers\\CaptchaController' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/contact/src//Controllers/CaptchaController.php',
    'Modules\\Contact\\Controllers\\ContactController' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/contact/src//Controllers/ContactController.php',
    'Modules\\Contact\\Events\\ContactSubmitted' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/contact/src//Events/ContactSubmitted.php',
    'Modules\\Contact\\Listeners\\SendContactMail' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/contact/src//Listeners/SendContactMail.php',
    'Modules\\Contact\\Providers\\ContactServiceProvider' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/contact/src//Providers/ContactServiceProvider.php',
    'Modules\\Dashboard\\Controllers\\DashboardController' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/dashboard/src//Controllers/DashboardController.php',
    'Modules\\Dashboard\\Providers\\DashboardServiceProvider' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/dashboard/src//Providers/DashboardServiceProvider.php',
    'Modules\\DataMigrate\\Commands\\DataMigrateCommand' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/data-migrate/src//Commands/DataMigrateCommand.php',
    'Modules\\DataMigrate\\Config\\MigrationConfig' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/data-migrate/src//Config/MigrationConfig.php',
    'Modules\\DataMigrate\\Contracts\\DataStoreInterface' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/data-migrate/src//Contracts/DataStoreInterface.php',
    'Modules\\DataMigrate\\Contracts\\PageFetcherInterface' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/data-migrate/src//Contracts/PageFetcherInterface.php',
    'Modules\\DataMigrate\\Contracts\\UrlSourceInterface' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/data-migrate/src//Contracts/UrlSourceInterface.php',
    'Modules\\DataMigrate\\Data\\FetchResult' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/data-migrate/src//Data/FetchResult.php',
    'Modules\\DataMigrate\\Extraction\\LinkExtractor' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/data-migrate/src//Extraction/LinkExtractor.php',
    'Modules\\DataMigrate\\Factory\\MigrationFactory' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/data-migrate/src//Factory/MigrationFactory.php',
    'Modules\\DataMigrate\\Fetchers\\HttpPageFetcher' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/data-migrate/src//Fetchers/HttpPageFetcher.php',
    'Modules\\DataMigrate\\Migration\\MigrationRunner' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/data-migrate/src//Migration/MigrationRunner.php',
    'Modules\\DataMigrate\\Providers\\DataMigrateServiceProvider' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/data-migrate/src//Providers/DataMigrateServiceProvider.php',
    'Modules\\DataMigrate\\Sources\\SitemapUrlSource' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/data-migrate/src//Sources/SitemapUrlSource.php',
    'Modules\\DataMigrate\\Sources\\UrlsFileUrlSource' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/data-migrate/src//Sources/UrlsFileUrlSource.php',
    'Modules\\DataMigrate\\Stores\\CycleDatabaseStore' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/data-migrate/src//Stores/CycleDatabaseStore.php',
    'Modules\\DataMigrate\\Stores\\PdoDataStore' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/data-migrate/src//Stores/PdoDataStore.php',
    'Modules\\Ecommerce\\Controllers\\CartController' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/ecommerce/src//Controllers/CartController.php',
    'Modules\\Ecommerce\\Controllers\\OrderController' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/ecommerce/src//Controllers/OrderController.php',
    'Modules\\Ecommerce\\Controllers\\ProductController' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/ecommerce/src//Controllers/ProductController.php',
    'Modules\\Ecommerce\\Providers\\EcommerceServiceProvider' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/ecommerce/src//Providers/EcommerceServiceProvider.php',
    'Modules\\Email\\Providers\\EmailServiceProvider' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/email/src//Providers/EmailServiceProvider.php',
    'Modules\\Email\\Services\\MailSender' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/email/src//Services/MailSender.php',
    'Modules\\Faq\\Controllers\\FaqController' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/faq/src//Controllers/FaqController.php',
    'Modules\\Faq\\Providers\\FaqServiceProvider' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/faq/src//Providers/FaqServiceProvider.php',
    'Modules\\Flashsale\\Controllers\\FlashsaleController' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/flashsale/src//Controllers/FlashsaleController.php',
    'Modules\\Flashsale\\Providers\\FlashsaleServiceProvider' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/flashsale/src//Providers/FlashsaleServiceProvider.php',
    'Modules\\Home\\Controllers\\HomeController' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/home/src//Controllers/HomeController.php',
    'Modules\\Home\\Providers\\HomeServiceProvider' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/home/src//Providers/HomeServiceProvider.php',
    'Modules\\Home\\Sections\\CathomeSection' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/home/src//Sections/CathomeSection.php',
    'Modules\\Home\\Sections\\HomeblocksSection' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/home/src//Sections/HomeblocksSection.php',
    'Modules\\Home\\Sections\\HtmlSection' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/home/src//Sections/HtmlSection.php',
    'Modules\\Home\\Sections\\NewsSection' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/home/src//Sections/NewsSection.php',
    'Modules\\Home\\Sections\\ProductsSection' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/home/src//Sections/ProductsSection.php',
    'Modules\\Home\\Sections\\SectionInterface' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/home/src//Sections/SectionInterface.php',
    'Modules\\Home\\Sections\\SectionRegistry' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/home/src//Sections/SectionRegistry.php',
    'Modules\\Home\\Sections\\SlideshowSection' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/home/src//Sections/SlideshowSection.php',
    'Modules\\Home\\Sections\\ViewSection' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/home/src//Sections/ViewSection.php',
    'Modules\\News\\Controllers\\NewsController' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/news/src//Controllers/NewsController.php',
    'Modules\\News\\Providers\\NewsServiceProvider' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/news/src//Providers/NewsServiceProvider.php',
    'Modules\\Newsletter\\Controllers\\SubscribeController' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/newsletter/src//Controllers/SubscribeController.php',
    'Modules\\Newsletter\\Providers\\NewsletterServiceProvider' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/newsletter/src//Providers/NewsletterServiceProvider.php',
    'Modules\\NotFound\\Controllers\\NotFoundController' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/notfound/src//Controllers/NotFoundController.php',
    'Modules\\NotFound\\Providers\\NotFoundServiceProvider' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/notfound/src//Providers/NotFoundServiceProvider.php',
    'Modules\\Pages\\Controllers\\PagesController' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/pages/src//Controllers/PagesController.php',
    'Modules\\Pages\\Providers\\PagesServiceProvider' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/pages/src//Providers/PagesServiceProvider.php',
    'Modules\\Pages\\Support\\NewsLister' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/pages/src//Support/NewsLister.php',
    'Modules\\RewriteUrl\\Contracts\\ObjectHandlerInterface' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/rewrite-url/src//Contracts/ObjectHandlerInterface.php',
    'Modules\\RewriteUrl\\Contracts\\by' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/rewrite-url/src//Contracts/ObjectHandlerInterface.php',
    'Modules\\RewriteUrl\\Contracts\\RewriteResolverInterface' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/rewrite-url/src//Contracts/RewriteResolverInterface.php',
    'Modules\\RewriteUrl\\Controllers\\RewriteController' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/rewrite-url/src//Controllers/RewriteController.php',
    'Modules\\RewriteUrl\\Providers\\RewriteUrlServiceProvider' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/rewrite-url/src//Providers/RewriteUrlServiceProvider.php',
    'Modules\\RewriteUrl\\Rewrite\\DataTypeBuilder' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/rewrite-url/src//Rewrite/DataTypeBuilder.php',
    'Modules\\RewriteUrl\\Rewrite\\DataTypeDefinition' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/rewrite-url/src//Rewrite/DataTypeDefinition.php',
    'Modules\\RewriteUrl\\Rewrite\\DataTypeRegistry' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/rewrite-url/src//Rewrite/DataTypeRegistry.php',
    'Modules\\RewriteUrl\\Rewrite\\Handlers\\ControllerHandlerAdapter' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/rewrite-url/src//Rewrite/Handlers/ControllerHandlerAdapter.php',
    'Modules\\RewriteUrl\\Rewrite\\Handlers\\HandlerFactory' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/rewrite-url/src//Rewrite/Handlers/HandlerFactory.php',
    'Modules\\RewriteUrl\\Rewrite\\MemoizingResolver' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/rewrite-url/src//Rewrite/MemoizingResolver.php',
    'Modules\\RewriteUrl\\Rewrite\\ObjectUrlRegistry' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/rewrite-url/src//Rewrite/ObjectUrlRegistry.php',
    'Modules\\RewriteUrl\\Rewrite\\ResolverChain' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/rewrite-url/src//Rewrite/ResolverChain.php',
    'Modules\\RewriteUrl\\Rewrite\\Rewrite' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/rewrite-url/src//Rewrite/Rewrite.php',
    'Modules\\RewriteUrl\\Rewrite\\RewriteMatch' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/rewrite-url/src//Rewrite/RewriteMatch.php',
    'Modules\\RewriteUrl\\Rewrite\\Sources\\AbstractTableUrlSource' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/rewrite-url/src//Rewrite/Sources/AbstractTableUrlSource.php',
    'Modules\\RewriteUrl\\Rewrite\\Sources\\CategorizedSlugUrlSource' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/rewrite-url/src//Rewrite/Sources/CategorizedSlugUrlSource.php',
    'Modules\\RewriteUrl\\Rewrite\\Sources\\ExplicitUrlSource' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/rewrite-url/src//Rewrite/Sources/ExplicitUrlSource.php',
    'Modules\\RewriteUrl\\Rewrite\\Sources\\StoredPathUrlSource' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/rewrite-url/src//Rewrite/Sources/StoredPathUrlSource.php',
    'Modules\\RewriteUrl\\Rewrite\\UrlGenerator' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/rewrite-url/src//Rewrite/UrlGenerator.php',
    'Modules\\RewriteUrl\\Rewrite\\UrlStrategies\\FormatUrlBuildStrategy' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/rewrite-url/src//Rewrite/UrlStrategies/FormatUrlBuildStrategy.php',
    'Modules\\RewriteUrl\\Rewrite\\UrlStrategies\\StoredUrlBuildStrategy' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/rewrite-url/src//Rewrite/UrlStrategies/StoredUrlBuildStrategy.php',
    'Modules\\RewriteUrl\\Rewrite\\UrlStrategies\\UrlBuildStrategy' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/rewrite-url/src//Rewrite/UrlStrategies/UrlBuildStrategy.php',
    'Modules\\Sample\\Controllers\\SampleController' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/sample/src//Controllers/SampleController.php',
    'Modules\\Sample\\Providers\\SampleServiceProvider' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/sample/src//Providers/SampleServiceProvider.php',
    'Modules\\SchemaOrg\\Providers\\SchemaOrgServiceProvider' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/schema-org/src//Providers/SchemaOrgServiceProvider.php',
    'Modules\\SchemaOrg\\Services\\SchemaOrgService' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/schema-org/src//Services/SchemaOrgService.php',
    'Modules\\Search\\Controllers\\SearchController' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/search/src//Controllers/SearchController.php',
    'Modules\\Search\\Providers\\SearchServiceProvider' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/search/src//Providers/SearchServiceProvider.php',
    'Modules\\Seo\\Providers\\SeoServiceProvider' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/seo/src//Providers/SeoServiceProvider.php',
    'Modules\\Seo\\Services\\SeoService' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/seo/src//Services/SeoService.php',
    'Modules\\StaticPages\\Controllers\\StaticPagesController' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/static-pages/src//Controllers/StaticPagesController.php',
    'Modules\\StaticPages\\Providers\\StaticPagesServiceProvider' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/static-pages/src//Providers/StaticPagesServiceProvider.php',
    'Modules\\StaticPages\\Repositories\\StaticPagesRepository' => '/Users/puleeno/Projects/xanhvina.com/xanhvina.com/modules/static-pages/src//Repositories/StaticPagesRepository.php',
  ),
);
