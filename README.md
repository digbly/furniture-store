# Furniture Store — Digbly CMS Template

A furniture and home decor storefront for [Digbly CMS](https://github.com/digbly/cms), with a calm, room-led design. The demo shop is called *Still & Grain*.

## Features

- Home page assembled from page blocks: three-slide hero, welcome story with optional video, service policies, "why choose us" grid, most-loved product carousel, collection banner, category mosaic, news carousel and partner logos. Shop the room, new arrivals, room collections, season offers and promo code blocks can also be added.
- Catalog and product pages with a category and best-seller sidebar.
- Catalogue with room filters, search, sorting; product pages with finishes and reviews; cart, promo codes and checkout (via [digbly/ecommerce](https://github.com/digbly/ecommerce-module)).
- Blog, static pages, search and error pages.
- English and Vietnamese, responsive, Tailwind CSS 4.

## Setup

```bash
git clone git@github.com:digbly/furniture-store.git
cd furniture-store
composer setup
pnpm install && pnpm run build
php artisan storage:link
php artisan db:seed              # test@example.com / password
php artisan demo:seed            # bilingual demo store, safe to run again
php artisan permission:generate
php artisan make:user --super-admin
php artisan serve
```

## Editing from the admin panel

| What | Where |
| --- | --- |
| Home page sections, order and headings | Pages → Home |
| Slider, welcome story, reasons, policies, featured product slugs, collection banner, category images, partner logos, footer, contact, social links, home widgets | Customize |
| Header menu, top bar and footer links | Menus (four locations) |
| Sidebar widgets on content pages | Customize → Widgets |
| Products, categories, coupons, payment, shipping | Shop |
| Journal posts and their thumbnails | Blog |

Copy left empty in the customizer falls back to the translated default in `resources/lang`. A value typed in the customizer is shown in every language.

## Images

The demo uses CC0 / public domain photographs and one CC0 video from Wikimedia Commons. Source, author and licence of every file are listed in [database/data/furniture-store/SOURCES.md](database/data/furniture-store/SOURCES.md).

## Development

```bash
php artisan test
vendor/bin/pint --test app tests database routes config resources bootstrap/app.php
pnpm run build
```

## License

Based on Digbly CMS, released under the Common Public Attribution License 1.0 (CPAL-1.0). See [LICENSE](LICENSE).
