# ChangeLog

## v1.36.0

Interface in twelve more languages

- Interface in Greek, Romanian, Czech, Slovak, Hungarian, Bulgarian, Croatian, Slovenian, Estonian, Latvian, Lithuanian and Icelandic, the spoken narrations staying in English, French and Spanish (01/01/2027)
- French screens: "Graphiques du site" quoted under its real name (01/01/2027)

## v1.35.1

CI actions up to date

- CI actions bumped: setup-php 2.41.0, codeql-action v4.39.7 (01/01/2027)

## v1.35.0

Interface in Danish and Polish

- Interface in Danish and Polish, the spoken narrations staying in English, French and Spanish (31/12/2026)

## v1.34.0

Interface in seven more languages

- Interface in Italian, German, Portuguese, Dutch, Swedish, Norwegian and Finnish, the spoken narrations staying in English, French and Spanish (31/12/2026)
- Guided projects and settings: menu, button and print options quoted under their real names (31/12/2026)

## v1.33.18

Seeded e-mails follow the languages of the site

- E-mails: seeded in the languages the site offers and the bundle ships, no longer always in French, English and Spanish (30/12/2026)
- Requires `c975l/core-bundle` ^1.129.14 (30/12/2026)

## v1.33.17

License headers and shorter comments

- License header on every source file (30/12/2026)
- Comments: shortened, one line each, in English (30/12/2026)
- Tests: repository fixtures moved to their own files (30/12/2026)

## v1.33.16

CI no longer failing on an outage of Codacy

- CI: upload of the coverage to Codacy no longer blocking (26/12/2026)

## v1.33.15

Contact address of the 975L Community

- Contact address of the 975L Community author given in `composer.json` (25/12/2026)

## v1.33.14

Print prices without their zeros

- Prices of the print offers written without their decimals when they are zeros, "45 €" yet "7,50 €" (23/12/2026)
- Required `c975l/payment-bundle` ^6.39.5 (23/12/2026)

## v1.33.13

Composer stability settings removed

- Removed `minimum-stability: dev` and `prefer-stable` from `composer.json`, every dependency resolving to a stable release (21/12/2026)

## v1.33.12

Print offers passing their price to the shipping details

- Print offers passing their price to `OfferSnippetBuilder::shippingDetails()`, a print at or above the free shipping threshold published with a zero rate (21/12/2026)
- Requiring `c975l/payment-bundle` ^6.36.2 (21/12/2026)

## v1.33.11

Gallery pages past the last one redirected for good

- Gallery page past the last one (`?p=N`) redirected with a 301 to the last page, no longer a 404, the infinite scroll's fetch keeping its 404 (21/12/2026)

## v1.33.10

Guided projects and shared code moved onto CoreBundle's bases

- Moved the guided projects onto CoreBundle's `AbstractGuidedProjectProvider` (19/12/2026)
- Moved the narration test onto CoreBundle's `NarrationCatalogueTestCase` (19/12/2026)
- Moved the block forms onto CoreBundle's `AbstractBlockType` (19/12/2026)
- Moved `GalleryTranslator` onto CoreBundle's `AbstractRowTranslator` (19/12/2026)
- Required `c975l/core-bundle` ^1.123 (19/12/2026)

## v1.33.9

Category and media field lists split into smaller methods

- Category and media back-office fields declared from one private method per group, under Codacy's method length limit (18/12/2026)

## v1.33.8

Fewer queries on the gallery and contact sheet indexes

- Contact sheet reading each media's gallery with it (17/12/2026)
- Gallery index counting the medias from its summary, no longer loading each gallery's medias (17/12/2026)

## v1.33.7

EasyAdmin 5.11 required

- `easycorp/easyadmin-bundle` ^5.11 required (12/12/2026)

## v1.33.6

Rector and PHPStan no longer pinned

- Rector and PHPStan no longer pinned, the CI installing Rector in its latest release again (05/12/2026)

## v1.33.5

Quality tools updated

- Quality tools updated to PHPStan 2.4.0 and Rector 2.9.3, Rector's new rules applied (04/12/2026)

## v1.33.4

Rector and PHPStan pinned

- Rector and PHPStan pinned in require-dev to the versions checked on every c975L bundle, Rector no longer installed by the CI (04/12/2026)

## v1.33.3

OpenSSF Scorecard

- OpenSSF Scorecard run weekly, its badge in the README (04/12/2026)

## v1.33.2

CI actions bumped, Dependabot grouped in one pull request

- CI actions bumped: checkout v7.0.1, setup-php 2.40.0, setup-python v7.1.0 (04/12/2026)
- Dependabot groups the action updates in one monthly pull request (04/12/2026)

## v1.33.1

Security policy, CI actions pinned by SHA

- Added `SECURITY.md`, vulnerabilities reported privately through GitHub (03/12/2026)
- CI actions pinned by SHA, kept up to date by Dependabot (03/12/2026)

## v1.33.0

MCP tools for every gallery screen, showing, trash and sales to admins

- Added `Service\GalleryTrash`, the trash of galleries and medias shared by the screens and the MCP tools (30/11/2026)
- Added `Service\GalleryEditions`, the numbered edition settled for the media screen and the MCP tools (30/11/2026)
- Added `gallery_license` and `gallery_media_settings` for editors (30/11/2026)
- Added `gallery_visibility`, `gallery_trashed`, `gallery_trash`, `gallery_restore`, `gallery_purge` and `gallery_media_sale` for administrators (30/11/2026)
- Added `gallery_print_formats`, `gallery_print_format_save`, `gallery_print_format_sale`, `gallery_print_orders` and `gallery_print_order_release` (30/11/2026)
- `GalleryBlockOwnerResolver` tells the MCP block tools the role and the block picker context of its screens (`BlockOwnerScreenInterface`) (30/11/2026)
- Requires `c975l/core-bundle` ^1.108 for `McpGuard` and `BlockOwnerScreenInterface` (30/11/2026)

## v1.32.0

Symfony 8.2 required for the routing condition service

- Requires `symfony/routing` ^8.2 (30/11/2026)
- `GalleryRoutePrefix` takes `AsRoutingConditionService` from the Routing component (30/11/2026)
- Tests sign their urls with an expiration (30/11/2026)

## v1.31.4

Markdown lint allows the centred README banner

- `.markdownlint.json` allows only the `p` and `img` elements the centred banner uses (23/11/2026)

## v1.31.3

README banner centred, showcase film shown

- The contents of the README shown as a plain list again under its reference (23/11/2026)
- README banner centred, the showcase film's poster under the links, opening its YouTube video (23/11/2026)
- README support tip moved under its "Why" section (23/11/2026)

## v1.31.2

README opened on a short overview for humans

- README opened on a short overview for humans, the reference folded below it (23/11/2026)

## v1.31.1

Agents told their gallery edits are live

- The MCP instructions and the edit tools say an edit of a gallery or media already visible shows on the site at once (23/11/2026)

## v1.31.0

Gallery tools on the site's MCP endpoint

- `GalleryMcpProvider`: an agent lists the galleries and their medias, adds a hidden gallery and writes the titles, summaries, captions and credits, with the rights of its token's account and the back office's own rules (21/11/2026)
- `GalleryCategoryUrls` builds a gallery's slug and settles its url on creation, restore and rename, for the category screen, the dedupe command and the MCP tools (21/11/2026)
- `GalleryCategoryCrudController` takes `GalleryCategoryUrls` in place of the slugger (21/11/2026) [BC-Break]
- `GalleryAutomaticDedupeCommand` takes `GalleryCategoryUrls` in place of `GalleryUrlRedirector` and the url generator (21/11/2026) [BC-Break]
- `php-http/discovery` plugin allowed in `allow-plugins`, so `composer qa` no longer stops on its prompt (21/11/2026)

## v1.30.2

Gallery index drawn on SQLite too

- `GalleryMediaRepository::visibleSummaryRows()` draws with `RANDOM()` outside MariaDB / MySQL, SQLite having no `RAND()` (17/11/2026)

## v1.30.1

CI replay runs the other PHP versions in parallel

- `bin/ci.sh`: tests on the other PHP versions run in parallel with `composer qa`, each in its own copy, its log shown only on failure (12/11/2026)
- `bin/ci.sh`: identical in every bundle, the versions printed are those of the binaries `composer qa` runs (12/11/2026)

## v1.30.0

Print orders taken back on refund, nothing real made in test mode

- `GalleryPrintBasketItemProvider` implements `RefundableBasketItemProviderInterface`: a refunded order not yet at the lab is cancelled and its numbers freed, one at the lab flagged and logged (12/11/2026)
- A test-mode basket writes a cancelled order, with no copy, no edition number, no letter and nothing sent to the lab (12/11/2026)
- `GalleryPrintOrderSender` sends the edition letters and the lab message once the payment's transaction is committed, dropping a rolled-back order (12/11/2026)
- `GalleryPrintBasketItemProvider` takes `GalleryPrintOrderRepository`, `GalleryPrintOrderSender` and a logger in place of the mailer and the bus (12/11/2026) [BC-Break]
- A print withdrawn between checkout and payment flags its order instead of being skipped (12/11/2026)
- `GalleryPrintCopyRepository::claimNumber()` claims in one `UPDATE … LIMIT 1`, no longer recursing (12/11/2026)
- `GalleryPrintCopyRepository::releaseNumbers()` and `hasSoldCopyAmong()` (12/11/2026)
- A trashed photograph or gallery is no longer for sale, `findOffer()` answering null for a trashed media (12/11/2026)
- `GalleryPrintFileBuilder` reads the sold format by slug, published or not, and takes `GalleryPrintFormatRepository` (12/11/2026) [BC-Break]
- Gallery index, blocks and pages count and draw their tiles in SQL, a gallery's page reading only its own medias (12/11/2026)
- `GalleryMediaRepository::summarizeVisibleByCategories()` and `findVisiblePage()` replace `findVisibleByCategories()` (12/11/2026) [BC-Break]
- `GalleryCategory::setListingSummary()` replaces `setLoadedMedias()` (12/11/2026) [BC-Break]
- A hidden cover is no longer a gallery's tile nor its og:image, and keeps the categories block uncached (12/11/2026)
- Every string column carries an `Assert\Length` of its size, prices, VAT, weight and sizes their bounds (12/11/2026)
- A limited edition is capped at 100 copies (`GalleryMedia::EDITION_MAX_SIZE`) (12/11/2026)
- Credits, title root and new gallery title longer than their column are refused with a flash in the media toolbar (12/11/2026)
- Batch upload bounds its title root and credits (12/11/2026)
- The upload screen refuses an automatic or trashed gallery (12/11/2026)
- Block maximums are bounded server side, a stored zero or negative one meaning no maximum (12/11/2026)
- Print format prices are entered in `shop-currency` (12/11/2026)
- Import refuses a category holding a limited edition or a sold print, with a warning (12/11/2026)
- Import reads every manifest path through `ArchivePath::resolve()` and only stores media extensions, Vich never moving an archived file (12/11/2026)
- `GalleryImportProvider` takes `GalleryPrintCopyRepository`, `RequestStack` and the translator (12/11/2026) [BC-Break]
- JSON-LD printed from a `set` capture instead of `|raw` (12/11/2026)
- `tests/CodeRulesTest.php` replays the audit rules (12/11/2026)
- `c975l/core-bundle` required in ^1.90 and `c975l/payment-bundle` in ^6.26 (12/11/2026)

## v1.29.1

Permanent delete confirmation names the gallery

- Permanent delete confirmation names the gallery it acts on (11/11/2026)
- `easycorp/easyadmin-bundle` required in ^5.10 (11/11/2026)

## v1.29.0

Prints publish shipping, returns, brand and sku to merchant listings

- `GallerySnippetBuilder::buildPrint()`: offers carry `sku`, `shippingDetails` and `hasMerchantReturnPolicy` (10/11/2026)
- `GallerySnippetBuilder::buildPrint()`: product carries a `brand`, the credit or `shop-name` (10/11/2026)
- `GallerySnippetBuilder::buildPrint()`: `description` falls back on the gallery's summary (10/11/2026)
- `GallerySnippetBuilder` takes PaymentBundle's `OfferSnippetBuilder` (10/11/2026) [BC-Break]
- `c975l/payment-bundle` required in ^6.24 (10/11/2026)

## v1.28.14

Buttons and badges colored through EasyAdmin 5.9's color prop

- Changed the buttons' and badges' colors to EasyAdmin 5.9's `color` prop, EasyAdmin required in ^5.9 (05/11/2026)

## v1.28.13

Composer states why a PHP version failed to resolve

- `bin/ci.sh`: Composer states why a PHP version failed to resolve (03/11/2026)

## v1.28.12

CI tests PHP 8.5 and 8.6, bin/ci.sh replays them locally

- CI runs the tests on PHP 8.5 and 8.6 besides the quality job on 8.4 (03/11/2026)
- `bin/ci.sh` runs the tests on each other PHP version installed locally (03/11/2026)

## v1.28.11

bin/ci.sh replays the CI's lizard, stale wording corrected

- Corrected `bin/ci.sh` comment and message: vendor frozen on composer.lock, no symlinks (02/11/2026)
- `bin/ci.sh`: lizard unpinned, as in the CI (02/11/2026)
- `ci.yml`: lizard comment corrected (02/11/2026)

## v1.28.10

An automatic gallery answers at its own url

- `GalleryAutomaticProvider::findAutomaticBySlug()`: an automatic gallery created when opened by its url (01/11/2026)

## v1.28.9

Print actions guarded, category summary sanitized

- `GalleryPrintFormatCrudController::importPrintCatalogue()`: the editor role and a CSRF token checked, the button sending it (01/11/2026)
- `GalleryPrintOrderCrudController::releaseToLab()`, `printCertificates()`: the same guard (01/11/2026)
- `GalleryPrintOrderCrudController::releaseToLab()`, `printCertificates()`: an `#[AdminRoute]` each, the list of orders failing without them (01/11/2026)
- `gallery/category.html.twig`: the summary printed through `sanitize_html('c975l.rich')` rather than `|raw` (01/11/2026)
- README and help of the "hidden" fields: masking keeps the files in `public/`, it is no privacy (01/11/2026)
- `GalleryMedia::$externalUrl`: `Assert\Url` http and https on the entity, whichever form writes it (01/11/2026)
- `ProdigiFulfilment::createOrder()`: an `idempotencyKey` per order and per site, an order sent twice printed once (01/11/2026)
- Requires `c975l/core-bundle` ^1.85.0 (01/11/2026)

## v1.28.8

Trash emptied in a batch for real

- `GalleryCategoryCrudController`: trash's batch action posted with "trash=1" (31/10/2026)
- `GalleryCategoryCrudController`: batch removal through ConfigBundle's `TrashBatchDeleteTrait` (31/10/2026)
- `GalleryCategoryCrudController`: "Non classé" never removed for good from the trash (31/10/2026)
- `GalleryViewingBehaviourTest`: neighbours' preload waited for rather than read at once (31/10/2026)
- Requires `c975l/core-bundle` ^1.84.0 (31/10/2026)

## v1.28.7

Trash emptied in a batch, and titled as such

- `GalleryCategoryCrudController`: batch "Delete" worded "Move to trash" / "Delete permanently" (31/10/2026)
- `GalleryCategoryCrudController`: batch "Delete permanently" in the trash, admin only (31/10/2026)
- `GalleryCategoryCrudController`: trash titled "Trash" (31/10/2026)
- `GalleryCategoryCrudController`: shared `removeForGood()`, `RatingRepository` in the constructor (31/10/2026)
- `GalleryCategoryCrudController`: "Non classé" kept out of batch trashing (31/10/2026)
- `GalleryCategoryCrudController`: batch action decided by the screen, not by the row's trash flag (31/10/2026)
- `GalleryCategoryCrudController`: trash batch refused below the admin role before the first row (31/10/2026)
- `GalleryCategoryCrudController`: warning when a batch skips "Non classé" (31/10/2026)
- `GalleryCategoryCrudController`: `deletePermanently()` ignores a category not in the trash (31/10/2026)
- Trash guided project mentions the batch gestures (31/10/2026)
- `action.move_to_trash` and `action.delete_permanently` read from ConfigBundle's `config` catalog (31/10/2026)
- Requires `c975l/core-bundle` ^1.83.0 (31/10/2026)

## v1.28.6

Demo pictures copied through UiBundle's DemoFixtureMediaCopier

- `GalleryDemoFixtureProvider`: pictures copied through UiBundle's `DemoFixtureMediaCopier`, its own copy removed (30/10/2026)
- Requires `c975l/core-bundle` ^1.81.3 (30/10/2026)

## v1.28.5

Gallery route prefix on error pages

- Gallery route prefix listener declared at `RedirectSubscriber::PRIORITY + 1` (29/10/2026)
- Gallery route prefix set on a sub-request whose context lacks it (29/10/2026)
- Gallery route prefix read once per request (29/10/2026)
- Required `c975l/core-bundle` ^1.79.8 (29/10/2026)

## v1.28.4

Showcase links no longer repeat the demonstration's base url

- Showcase links built without the generator's base url, no more `/demo/demo/gallery/...` (26/10/2026)

## v1.28.3

Lizard no longer pinned in the CI complexity job

- Lizard installed unpinned in the CI complexity job (25/10/2026)

## v1.28.2

Row actions drawn as icons on the gallery back-office lists

- Requires `c975l/core-bundle` ^1.72.2 (21/10/2026)
- Row actions of galleries, print formats and print orders drawn as icons, their label as the title (21/10/2026)
- Translate action icon-only from `ContentLocaleCrudTrait::translateAction()` (21/10/2026)

## v1.28.1

Copyright notice published for every credited photograph

- `copyrightNotice` published as soon as a credit is typed, no longer only when the rights-reserved box is ticked (21/10/2026)

## v1.28.0

Back-office drawn with EasyAdmin 5.7 Twig components

- Requires `easycorp/easyadmin-bundle` ^5.7 (14/10/2026)
- Custom actions no longer add the `btn` classes EasyAdmin already sets (14/10/2026)
- Back-office screens drawn with EasyAdmin Twig components, `ea()` in place of the removed `ea` global (14/10/2026)
- Fixed permanent deletion from the photo trash posting no selection (14/10/2026)
- Print setup guided project walks the format's weight (14/10/2026)

## v1.27.1

Videos posted by their still and picked medias held as contents

- `GallerySocialContentSource` hands over videos and embeds, by their still (13/10/2026)
- `GalleryPickableMediaProvider` names each media's source type and id (13/10/2026)
- Added `GallerySocialContentSource::SOURCE_TYPE` and `GalleryMediaLikeCounter::OWNER_TYPE` (13/10/2026)
- Requires `c975l/core-bundle` ^1.64 (13/10/2026)

## v1.27.0

Atom feed of the latest photographs and browsable social source

- Added `GalleryFeedProvider`, serving the latest medias at `/feed/gallery.xml` (09/10/2026)
- `GallerySocialContentSource` implements `BrowsableSocialContentSourceInterface` (09/10/2026)
- Added `GalleryMediaRepository::findRecent()` and `findPostableLatest()` (09/10/2026)
- Media tiles show whether a social post reserved or published the photograph (09/10/2026)
- Media mover keeps the folders a namer put above `gallery/`, refusing any `..` (09/10/2026)
- `GalleryMedia::$user` is set to null when its account is deleted (09/10/2026) [Needs db update]
- Requires `c975l/core-bundle` ^1.61 (09/10/2026)
- Guided tour mentions the social badge (09/10/2026)
- Added `GalleryFeedProviderTest` (09/10/2026)

## v1.26.1

Print files folder set by a container parameter

- Added the `c975l_gallery.print_dir` container parameter, defaulting to `var/gallery-print` (09/10/2026)
- Removed `GalleryPrintFileBuilder::DIRECTORY` (09/10/2026)
- Print files are named after the copy and its certificate (09/10/2026)
- Added `GalleryPrintFileBuilderTest` (09/10/2026)

## v1.26.0

Print formats carry a shipping weight

- New `GalleryPrintFormat::$weight`, the packed weight in whole grams (07/10/2026) [Needs db update]
- `GalleryPrintBasketItemProvider` implements PaymentBundle's `WeighableBasketItemProviderInterface` (07/10/2026)
- `GalleryPrintBasketItemProvider` implements PaymentBundle's `ShippingBasketItemProviderInterface` (07/10/2026)
- Prints ship parcels only while the sale is on and a format exists (07/10/2026)
- Requires `c975l/payment-bundle` ^6.18 (07/10/2026)
- Added the weight and `shipsParcels()` cases to `GalleryPrintBasketItemProviderTest` (07/10/2026)

## v1.25.3

Photos and short gallery summaries described in a full sentence

- A media whose composed description is shorter than 50 characters is described by a sentence naming it, its gallery and the site (07/10/2026)
- A gallery whose summary is shorter than 50 characters is described by the sentence naming it, closed by that summary (07/10/2026)
- Added the `text.meta_media` translation (07/10/2026)
- `text.meta_category` takes the `%summary%` parameter (07/10/2026)
- Added the short composed case to `GalleryMediaDescriptionTest` (07/10/2026)
- Updated `GalleryDescriptionFallbackTest` (07/10/2026)

## v1.25.2

Gallery pages described in a full sentence

- The gallery index falls back on a sentence naming the site as meta description (07/10/2026)
- A gallery without a summary, the automatic one first, falls back on a sentence naming it (07/10/2026)
- Added the `text.meta_gallery` and `text.meta_category` translations (07/10/2026)
- Added `GalleryDescriptionFallbackTest` (07/10/2026)

## v1.25.1

Automatic gallery takes back the empty one a lost flag left behind

- `findOrCreateAutomatic()` re-flags the empty `latest` a lost flag left behind instead of writing a `latest-2` (06/10/2026)
- Catch-all, automatic and trashed galleries are never taken back (06/10/2026)
- Added `c975l:gallery:automatic:dedupe` command merging an existing `latest-2` into `latest` (06/10/2026)
- `GalleryAutomaticProvider::prepare()` no longer lists a taken-back gallery twice (06/10/2026)

## v1.25.0

Photographs and videos offered to a social post

- `GalleryPickableMediaProvider`: the gallery's visible photographs and uploaded videos offered to another bundle (05/10/2026)
- Requires `c975l/core-bundle` ^1.53.0 (05/10/2026)

## v1.24.2

Media caption offers Donovan's rephrase button

- Media `description` field opted into Donovan's rephrase button (03/10/2026)

## v1.24.1

Print screens listed before the sale opens

- Print screens, their guided projects and the test-mode tile no longer hidden while `gallery-print-enabled` is off (02/10/2026)
- Print indexes warn that the sale is closed, with a link to the switch for an admin (02/10/2026)
- Gallery bulk **printable** action offered whatever the switch says (02/10/2026)
- Print setup guided project ends on opening the sale (02/10/2026)

## v1.24.0

Publication slots may pick the galleries their photographs come from

- `GallerySocialContentSource` implements `ScopedSocialContentSourceInterface`, its scopes being the galleries (30/09/2026)
- `GallerySocialContentSource` takes `GalleryCategoryRepository` (30/09/2026) [BC-Break]
- `GalleryMediaRepository::findNextToPost()` and `findPostableIds()` take an optional list of category ids (30/09/2026)
- Requires `c975l/core-bundle` ^1.49.2 (30/09/2026)
- Readme links to SocialBundle's guide for connecting the networks (30/09/2026)
- Guided gallery creation walks the licence field (30/09/2026)
- Skill documents the scoped social source (30/09/2026)

## v1.23

Prints published as a Product, the trail as a BreadcrumbList

- New `gallery_print_json_ld()`: a photograph's prints published as a `Product`, one `Offer` per size (28/09/2026)
- `Gallery:Navigation` publishes the `BreadcrumbList` of the trail it prints, counts left out (28/09/2026)
- Item list, encoding and plain text delegated to UiBundle's `JsonLdBuilder` (28/09/2026)
- Requires `c975l/core-bundle` ^1.47 (28/09/2026)

## v1.22.0

A member's print orders in the export of their data

- New `Management\AccountDataProvider`: the account's print orders in ConfigBundle's data export (27/09/2026)
- New `GalleryPrintOrderRepository::findForUser()` (27/09/2026)
- Requires `c975l/core-bundle` ^1.45 (27/09/2026)

## v1.21.1

Credits draw a Creative Commons licence with its icons

- Adds `GalleryLicense::name()` and `icons()` (26/09/2026)
- Ships the Creative Commons icons in `public/icons/` (26/09/2026)
- `Gallery:Credits` draws the licence with its icons and short name (26/09/2026)
- `Gallery:Credits` links the `gallery-license-url` page under a reserved gallery (26/09/2026)

## v1.21

Each gallery publishes its photographs under a licence of its own

- `GalleryCategory` gains a `license` column, all rights reserved by default (26/09/2026) [Needs db update]
- Adds `Model\GalleryLicense`, offering the Creative Commons 4.0 set and CC0 (26/09/2026)
- The category edit screen offers the licence choice (26/09/2026)
- A Creative Commons gallery names its deed as each photograph's `license` (26/09/2026)
- `Gallery:Credits` links the deed in place of the rights-reserved mark (26/09/2026)
- A gallery keeping all rights reserved marks its pages `tdm-reservation` (26/09/2026)
- The licence travels through the export/import (26/09/2026)

## v1.20.5

Photographs publish the site's terms page as their licence

- Adds the `gallery-license-url` config entry for the photographs' terms page (26/09/2026)
- A photograph's structured data publishes that page as `license` (26/09/2026)
- `acquireLicensePage` falls back on that page when no print is offered (26/09/2026)

## v1.20.4

QR codes are drawn by UiBundle's QrCodeGenerator

- The README opens on its bundle page, tutorials, block kinds and live demo with its back-office (25/09/2026)
- The license badge links to `main` rather than `master` (25/09/2026)
- The dead `/pages/block-gallery` link gives way to the bundle's own block page (25/09/2026)
- Rector declares the annotations-to-attributes sets with `withAttributesSets()` (25/09/2026)
- The qr codes are drawn by UiBundle's `QrCodeGenerator` (25/09/2026)
- Requires `c975l/core-bundle` ^1.38.0 (25/09/2026)
- `endroid/qr-code` is no longer a direct dependency (25/09/2026)

## v1.20.3

Print orders no longer count as an unused feature

- The print orders menu is declared non-creatable (25/09/2026)

## v1.20.2

The CI sets up Python with setup-python v6

- Bumps `actions/setup-python` to v6 in the CI (25/09/2026)

## v1.20.1

The compiled stylesheet stays ASCII, without @charset

- The video thumbnail's glyph is interpolated, keeping its escape in the compiled CSS (24/09/2026)

## v1.20.0

The photographs are handed to SocialBundle's publication

- Adds `GallerySocialContentSource`, one photograph at a time for SocialBundle (23/09/2026)
- Adds the `gallery-social-order` setting, `random` or `oldest` (23/09/2026)
- Adds the `gallery-social` guided project, offered where SocialBundle is installed (23/09/2026)
- The route provider declares the `gallery_galleries` cache tag (23/09/2026)
- Requires `c975l/core-bundle` `^1.33.0` (23/09/2026)

## v1.19.3

The print offer no longer draws a basket bar of its own

- `print/_offer` no longer emits `Basket:Navbar` (21/09/2026)
- `c975l/core-bundle` moves to `^1.31.0` (21/09/2026)

## v1.19.2

The bundle's Stimulus controllers join the one application of the page

- `controllers.js` and `controllers-admin.js` join the page's shared Stimulus application instead of starting their own (12/09/2026)
- `c975l/payment-bundle` moves to `^6.9.3`, the first release joining it (12/09/2026)
- A guided project walks the print orders screen (12/09/2026)
- `phpmd` leaves the quality gate, the CI workflow and `bin/ci.sh` (12/09/2026)
- `phpcs.xml.dist` forbids the debug calls and `eval()` phpmd used to report (12/09/2026)

## v1.19.1

The lustre range drops the sizes printed in Sweden

- `ProdigiCatalogue` no longer ships `lustre-30x40`, `lustre-a4`, `lustre-a3` and `lustre-a2` (12/09/2026)
- The four formats a shop already imported stay, to be deactivated by hand (12/09/2026)

## v1.19.0

The category grid grows as the visitor scrolls

- **The category grid grows as the visitor scrolls**, through UiBundle's infinite scroll (11/09/2026)
- `GalleryController::MEDIAS_PER_PAGE` serves 60 medias a page, read from `?p=` (11/09/2026)
- `category.html.twig` receives `medias` as a UiBundle `Pagination` instead of an array (11/09/2026) [BC-Break]
- A category page past its last one answers 404 (11/09/2026)
- The grid's counter shows the thumbnails on screen (11/09/2026)
- The `Medias` component takes `infinite`, marking the grid the scroll appends to (11/09/2026)
- `gallery_json_ld()` takes an `$offset`, a page's positions following the pages before it (11/09/2026)
- Medias sharing a position are ordered by id, on the site and in the back office (11/09/2026)
- Added `label.load_more` (11/09/2026)
- Extended `GalleryControllerTest`, `GallerySnippetBuilderTest` and `GalleryJsonLdExtensionTest` (11/09/2026)

## v1.18.1

Sort directions pass Doctrine's SortDirection enum

- Query and mapping orderings pass `\SortDirection` instead of `'ASC'`/`'DESC'` (11/09/2026)
- PHPStan reports deprecated calls through `phpstan-deprecation-rules` (11/09/2026)
- PHPStan moves to `require-dev`, out of the CI's installed tools (11/09/2026)
- PHPUnit sees Doctrine's deprecations through `DOCTRINE_DEPRECATIONS=trigger` (11/09/2026)
- Requires `doctrine/orm` `^3.7` (11/09/2026)

## v1.18.0

The gallery is read in every language the site declares

- `CatalogueCompletenessTest` checks every language file of a domain against the bundle's own (10/09/2026)
- **A gallery, a photograph and a print format are translatable** through `GalleryTranslator` (10/09/2026)
- Slugs, file names, mime types, SKUs and credits stay untranslated (10/09/2026)
- **The three public screens answer under `/{_locale}/{gallery_prefix}`** in every language the site declares (10/09/2026)
- `GalleryTranslatedLocales` holds which languages those screens answer in (10/09/2026)
- `GalleryLinkLocalizer` rewrites the gallery's stored links into the language being read (10/09/2026)
- Public templates use `localized_path` instead of `path` (10/09/2026)
- The previous/next arrows and the JSON-LD urls are localized too (11/09/2026)
- Gallery blocks and print offers are read in the language being read (10/09/2026)
- Translated texts are laid over rows for the render only, never persisted (10/09/2026)
- **The back office gains a language screen per row**, opened with `?contenu=xx` (10/09/2026)
- `ContentLocaleCrudTrait` shares it between the three CRUD controllers (10/09/2026)
- A language screen's texts are stored on the flush saving the row (10/09/2026)
- **The edit screens carry the language tabs**, and the galleries and print formats lists a **Translate** action (11/09/2026)
- **`gallery-translation` guided project** walks a gallery's translation (11/09/2026)
- **`GalleryTranslationPurgeListener`** deletes a row's translations with the row (10/09/2026)
- **A demo site is seeded with its gallery in every declared language** (10/09/2026)
- SiteBundle's language menu shows on the gallery screens (10/09/2026)
- The three CRUD constructors list their services alphabetically (10/09/2026)
- Requires `c975l/core-bundle` `^1.28.0` (10/09/2026)

## v1.17.2

The gallery section carries its own icon

- The **Galerie** section carries the `fas fa-camera` icon (10/09/2026)

## v1.17.1

The gallery gathers under its own sidebar section

- **`MenuProvider` returns the gallery's own section** rather than the shared "management" one (09/09/2026)
- The categories entry is labelled `label.gallery_categories` (09/09/2026)
- `narration.gallery` names the renamed entry and its section (09/09/2026)
- `eslint.config.mjs` takes `sessionStorage`, aligned on CoreBundle's (09/09/2026)

## v1.17.0

The zoom this bundle invented becomes everyone's

- **`c975l/core-bundle` moves from `^1.25` to `^1.26`**, which is what ships `Image:Zoom` (09/09/2026)
- **The lightbox moves to UiBundle** as `<twig:c975LUi:Image:Zoom>`: `Gallery:Lightbox` now hands it the two files and the words the link is announced with, and no longer writes the markup itself (08/09/2026) [BC-Break]
- Removed `.gallery-media-zoom`, `.gallery-lightbox` and `.gallery-lightbox__image`, the mount of the opened high resolution moving to `.gallery-media-container .image-zoom__image` (09/09/2026) [BC-Break]
- `assets/js/gallery-lightbox.js` deleted, the media page mounting `gallery-media-preload` and `gallery-media-protect` alone - the zoom carries its own controller now (08/09/2026) [BC-Break]
- Its four behaviour tests move with it, to UiBundle's `ImageZoomBehaviourTest` (08/09/2026)
- `--gallery-lightbox-max-width`, `-max-height` and `-backdrop` are kept and handed to UiBundle's own tokens on `.gallery-media-container`: a site that overrode them keeps overriding the same three names, and a picture zooming elsewhere on the page is not framed by this gallery's settings (08/09/2026)
- The passe-partout stays here, being this gallery's own and no other picture's (08/09/2026)

## v1.16.0

An ecosystem cannot hold two majors of the same uploader

- **`vich/uploader-bundle` moves from `^2.9` to `^3.0`** (08/09/2026)
- **`c975l/core-bundle` moves from `^1.21` to `^1.25`** (08/09/2026)
- The README reads both constraints, UPGRADE the move they ask for (08/09/2026)

## v1.15.2

The CI runs the two checks the qa chain took on

- **The CI workflow runs `mess` and `lizard`** (08/09/2026)
- `bin/ci.sh` installs phpmd with the other quality tools (08/09/2026)
- Lizard is pinned to 1.17.31, the version Codacy runs (08/09/2026)

## v1.15.1

The qa chain picks up the two checks it left to the push gate

- **`composer qa` chains `mess` and `lizard`** (07/09/2026)
- `mess` reports how many files PDepend could not parse (07/09/2026)
- `phpmd.xml.dist` drops `NPathComplexity` (07/09/2026)
- `.gitignore` takes `.phpmd-report.log` (07/09/2026)
- `phpunit.xml.dist` sets `failOnNotice` (07/09/2026)
- Descriptions for the `audit-deps` and `rector` scripts (07/09/2026)

## v1.15.0

The whole library reads as one contact sheet

- **`GalleryMediaCrudController` lists every gallery's medias on its index**, which used to redirect (07/09/2026)
- The redirect stays for a request carrying a `category`, so a gallery's own screens come back to it (07/09/2026)
- **New `management/gallery_media_index.html.twig`**, drawing that index as a grid of thumbnails (07/09/2026)
- Filters on the gallery, the sale, the masking and the rights, search on the title, the caption and the credits (07/09/2026)
- The trash is left out, a media's own and its gallery's alike (07/09/2026)
- **Each thumbnail now carries what it is worth reading without opening it**: masked, on sale, edition size, likes (07/09/2026)
- The same badges on a gallery's own grid, both screens drawing the same tile (07/09/2026)
- **New `Service\GalleryMediaLikeCounter`**, counting a whole grid's likes in one read and none at all where `gallery-rating` is off (07/09/2026)
- **New `gallery_media` menu entry**, next to the galleries one (07/09/2026)
- The contact sheet states `site-role-editor` itself, as the categories screen does (07/09/2026)
- **New `gallery-library-sorting` guided project**, walking that sheet (07/09/2026)
- **`ProdigiCatalogue` adds the 45 × 45 cm square on the four papers** (07/09/2026)
- **New `PrintCatalogueEntry::$dpi`**, set by the size in the Prodigi range (07/09/2026)
- **The paper descriptions ship as `print_paper.*` translation ids**, en, fr and es (07/09/2026)
- **`PrintCatalogueImporter` refreshes the rows still as shipped**, counted in `PrintCatalogueImportReport::$refreshed` (07/09/2026)
- `PrintCatalogueEntry::toFormat()` takes the resolved description (07/09/2026)

## v1.14.1

A shared config drawer is no longer this bundle's to label

- **`ConfigsJsonTest` only requires a `label.group_*` for a group absent from `Config::GROUPS`** (04/09/2026)
- Drops `testEveryGroupIsTranslatedInEveryLocale`, superseded by that check (04/09/2026)
- The test file is back to the shape the seven other bundles carry (04/09/2026)

## v1.14.0

Photographs describe themselves to a search engine

- **The three public pages publish a schema.org graph as JSON-LD**, built by `Service\GallerySnippetBuilder`: a photograph as an `ImageObject`, a video as a `VideoObject`, a gallery as an `ImageGallery` and the index as an `ItemList` (03/09/2026)
- The graph carries the four properties Google's "Licensable" badge is drawn from: `creator`, `creditText`, `copyrightNotice` and `acquireLicensePage` (03/09/2026)
- `acquireLicensePage` names the page only where the page really prints an offer (03/09/2026)
- A video framed from a platform publishes its player as `embedUrl` (03/09/2026)
- **New `Twig\Extension\GalleryJsonLdExtension`** and its `gallery_media_json_ld()`, `gallery_json_ld()` and `gallery_index_json_ld()`, so a site overriding a page keeps its structured data (03/09/2026)
- A gallery's `ItemList` addresses each photograph under the category filing it (03/09/2026)
- **Both block kinds are now `cacheable: true`**, their entries carrying the tag the new `Service\GalleryBlockCacheTagProvider` applies (03/09/2026)
- **New `Listener\GalleryCacheInvalidationListener`**, dropping that tag on a gallery, a photograph or one of the six settings the blocks are drawn from (03/09/2026)
- The tag goes out after the flush and once per flush, never inside the transaction nor once per row (03/09/2026)
- **New `Service\GalleryBlockCacheInvalidator`**, the one place the tag is named (03/09/2026)
- A block drawn at random, the gallery of the last additions and a listing where a gallery has no cover decline their cache entry (03/09/2026)

## v1.13.0

The print shop runs from the lab's catalogue to the letterbox

- **This bundle's own javascript is now run rather than read**, through the harness `c975L/UiBundle` ships (`Testing\JsCase`, hence the `c975l/core-bundle` floor at `^1.21` and `chrome-php/chrome` in `require-dev`): 31 scenarios over all six of its scripts, where it had none. All this bundle declares is where its assets are (`tests/Assets/JsCase`) (02/09/2026)
- **The upload ceilings are now weighed against selections a browser really made.** This is the one check with no server-side counterpart to fall back on: past `max_file_uploads` php drops the extra files in silence and the screen reports a success over part of the batch, past `post_max_size` the request arrives empty, and by the time php has truncated what was sent is gone. A selection is a `FileList`, which nothing but a browser hands a script - so the scenarios build one with `DataTransfer` and read back the lines, one per file that is too big, named rather than counted (02/09/2026)
- A file name reaches that report as text and never as markup, which is now checked with a name written as a `<img onerror>`: the name is the person's own, typed on their machine and put on a back-office screen (02/09/2026)
- **The media grid is dragged with a real pointer.** Where a dragged tile lands is computed from the pointer against `getBoundingClientRect` on a grid that wraps - the one thing no emulated DOM can answer, every tile sitting at the same nowhere. What is checked is what the drop actually sends: the order as the grid now shows it, the cover beside it whichever of the two was changed, and nothing at all for a tile put back where it was picked up. The gesture underneath is UiBundle's `pointer-sort.js`, reached by the bare specifier the importmap resolves, so this says the borrowing still works too (02/09/2026)
- The selection toolbar is held to the two things it does that have no markup to be read for: the "select all" box left indeterminate over a partial selection - a state nothing but a script can set, where an unchecked box over eight medias out of ten reads as none - and Enter in a text box reaching the button of its own group rather than the form's first submit, which is what a browser does on its own and which would move the medias when the person meant to credit them (02/09/2026)
- The media page's three controllers are run together: the high resolution is fetched when it is asked for and not before, written once rather than on every opening, the lightbox closes on anything clicked inside it, and the two neighbours are really warmed - read off what the browser went and requested, not off the call that asked it to (02/09/2026)
- **New action "Import the lab's catalogue"** on the print formats screen, filling an empty catalogue from what the configured lab prints. Idempotent on the slug and on the reference alike, so it is run again after an update to pick up what the range has gained and touches nothing already there - and everything arrives unpublished, at a placeholder price, pricing being the shop's own business (02/09/2026)
- **New `Contract\PrintCatalogueProviderInterface`**, optional and separate from `PrintFulfilmentInterface` - sending an order and proposing a range are two different jobs, and a lab whose products nobody wrote down still has a working driver. Implementations are collected on the `gallery.print_catalogue_provider` tag (02/09/2026)
- **New `Service\Fulfilment\ProdigiCatalogue`**: 52 lines - the five shapes a photograph comes in (square, 3:2, 4:3, 16:9 and the ISO sizes), three of each, on the four papers a gallery sells. Deliberately short of everything the lab prints: a catalogue is read by the admin pricing it, and a hundred lines to sort through is how a shop ends up publishing none of them. Photographic Art Print 240 g (`GLOBAL-PAP`) for saturated colour, Enhanced Matte Art 200 g (`GLOBAL-FAP`) for everyday prints, and the two cottons an art print is actually sold on: Hahnemühle Photo Rag (`GLOBAL-HPR`), smooth and safe on any subject, and Hahnemühle German Etching (`GLOBAL-HGE`), whose texture is what black and white and matter are printed on. Every reference was read back from the lab's own `GET /products/{sku}` rather than composed from its naming pattern, which is how the small 16:9 turned out to be printed on matte art alone, and the 23x30 to be missing from the Photo Rag (02/09/2026)
- **The references are checked before they are written**, when an api key is configured: one the lab no longer has is reported and left out rather than imported as a row an admin could publish and sell. A refused key or an unreachable lab is reported as *unchecked*, which is not the same answer as *nothing is missing* (02/09/2026)
- **A print format carries the paper it is printed on**, `GalleryPrintFormat::$paper` and `::$paperDescription`, and the offer under a photograph gathers its sizes under that paper with the sentence saying what the paper is for. Four papers across three sizes was twelve near-identical lines with a price climbing for no stated reason - which is a visitor hesitating instead of buying. New `gallery_print_offers_by_paper()` (grouped in php, Twig having no filter for it) and `GalleryPrintFormat::getSizeLabel()`; a catalogue naming no paper falls into one unnamed group and draws exactly the flat list it drew before (02/09/2026)
- **A lab's two accounts are held at once**: new entry `gallery-print-api-key-test` beside `gallery-print-api-key`, and the new `Service\Fulfilment\ProdigiEnvironment` picks the endpoint and the secret from `gallery-print-sandbox` - the shape PaymentBundle already has for `stripe-secret` / `stripe-secret-test`. Prodigi's sandbox is a separate account with its own credentials, so the production key answers 401 there: until now switching meant pasting a secret over the other one, and a site left on the sandbox with a production key had every call refused for a reason nothing said out loud. A missing key now names the account it is missing for (02/09/2026) [BC-Break]
- New `Service\PrintCatalogueImporter` and its `Model\PrintCatalogueEntry` / `Model\PrintCatalogueImportReport` (02/09/2026)
- **The state a lab reports is claimed and not written**: `GalleryPrintOrderRepository::claim()` is a single conditional `UPDATE` over `GalleryPrintOrder::STATES_HELD_BY_LAB`, so a callback replayed alongside the nightly command posts one shipping letter and frees the print files once (02/09/2026)
- The letter asking for a certificate to be signed only goes out where `gallery-print-edition-hold` is on, an order that left at once having no release to wait for (02/09/2026)
- The price under a photograph reads `shop-currency` instead of being printed in euros (02/09/2026)
- **New guided project "opening the print shop"** (`gallery-print-setup`, order 5070), offered where `gallery-print-enabled` is on, as its two screens are (02/09/2026)
- The print orders and print formats screens carry the opening line their menu entry states, as the categories screen does (02/09/2026)
- **An automatic gallery whose feature is turned off now leaves the index**: `GalleryAutomaticProvider::prepare()` only consulted `isAvailable()` before writing the row, so emptying `gallery-latest-days` left a tile holding nothing (02/09/2026)
- New `tests/Translation/NarrationCatalogueTest`, a narration being spoken and never drawn - a missing key showed nowhere until a film was made (02/09/2026)
- Floor raised to `c975l/payment-bundle: ^6.7`, which ships the basket navbar the print offer draws (02/09/2026)
- **The states a lab reports are applied**, through the new `Service\GalleryPrintOrderTracker` - the one writer of them, whichever road they arrived by: an order is stamped `shippedAt`, its buyer is written to, and its composed print files are freed. Until now `PrintFulfilmentInterface::readCallback()` and `::getState()` had no caller at all, so an order stayed on `sent` for ever (02/09/2026)
- **New route `gallery_print_callback`** (`/gallery-print-callback/{provider}`, `Controller\PrintCallbackController`), where a lab reports an order has moved on. The payload is only ever read as a name: which order this is about - the state is then asked of the lab itself, a print lab signing nothing it posts and that url being public (02/09/2026)
- `ProdigiFulfilment` sends that address as the order's own `callbackUrl`, so nothing has to be pasted into the lab's dashboard - and a site in the sandbox does not share that setting with the site in production (02/09/2026)
- **New command `c975l:gallery:print:sync`**, declared to the maintenance schedule by the new `Scheduler\GalleryMaintenanceTaskProvider`, asking each lab about the orders it holds. What makes the callbacks optional: one lost request would otherwise leave an order reading *sent* for ever, and a printer with no api posts none at all (02/09/2026)
- **New shipping letter**, `GalleryPrintEmailInterface::shipped()` and the `gallery_print_shipped` template - PaymentBundle's own notice covers the item kinds its back-office marks as shipped, and a print leaves without anybody clicking anything (02/09/2026) [BC-Break]
- **A lab cancelling an order writes to the shop** (`GalleryPrintEmailInterface::cancelled()`, template `gallery_print_cancelled`): the customer has paid and will receive nothing, and whether that becomes a refund or the same prints ordered elsewhere is the shopkeeper's call - never an automatic letter promising the buyer money nobody has sent yet (02/09/2026)
- `GalleryPrintOrderRepository::findTracked()` lists the orders a lab is holding, and `ProdigiFulfilment` takes the router alongside the print file url generator (02/09/2026) [BC-Break]
- **The index lists the galleries in alphabetical order of title**, `GalleryCategoryRepository::findAllOrdered()` ordering on the title instead of on a rank arranged by hand - the public index, the categories block, the sitemap, the menu link picker and the back-office listing follow (02/09/2026) [BC-Break]
- Removed `GalleryCategory::$position`, its getter and its setter, the `position` column, the field on the category form and the rank given to a gallery created from the medias toolbar: an order maintained by hand was only ever maintaining an alphabetical one (02/09/2026) [BC-Break]
- The category's `position` leaves the export, and an archive still carrying one imports with it ignored (02/09/2026)
- **The automatic galleries are shown apart**, in a row of their own above the alphabetical grid, on larger thumbnails and parted from it by a rule - `--gallery-featured-thumb-size`, `--gallery-featured-gap`, `--gallery-featured-rule-height` and `--gallery-featured-rule-color`, offered in the scaffolded `themes/gallery.css` (02/09/2026)
- `GalleryBlockExtension::getCategories()` floats the automatic galleries before capping the list, so a categories block asked for a handful of them still carries the two shown apart - alphabetically they sit at D and at T, well past the cut (02/09/2026)
- `GalleryAutomaticProvider::prepare()` reads the list back from the database on the render that writes an automatic gallery, rather than sorting it in PHP: the order is then the collation's, the same one every later render is served in (02/09/2026)
- Recompiled `public/css/styles.css`, which had drifted from the sass and was missing the print offer's rules (02/09/2026)
- **The "organise a gallery" parcours opens a gallery it can fill**, and no longer the first row of the list: the automatic gallery shows medias it does not hold, so its screen carries neither the upload zone nor the handles the three steps after it point at. It is told apart by the very action it does not offer - `tr:has(.action-uploadMedias) .action-edit` (02/09/2026)
- **`gallery-latest-days`, `gallery-latest-max` and `gallery-printable-max` are read as they stand**, the 7/200/200 repeated in `GalleryLatestProvider` and `GalleryPrintableProvider` being the values their entries already ship with (01/09/2026)
- An entry left empty, or set below one, closes its gallery through `isAvailable()` rather than quietly drawing it over a single day or a single media (01/09/2026)
- Removed `GalleryLatestProvider::DEFAULT_DAYS`, `::DEFAULT_MAX` and `GalleryPrintableProvider::DEFAULT_MAX` (01/09/2026)
- The fixtures no longer carry a real TikTok account or a real media path, `@example` and `medias/gallery/demo/` standing in their place (01/09/2026)

**UPGRADE**: run `php bin/console make:migration` then `doctrine:migrations:migrate` - it drops the `position` column of `gallery_category` and adds the two nullable columns `gallery_print_format.paper` and `.paper_description`, a catalogue filled before them keeping working untouched. Route `GalleryPrintOrderMessage` to an asynchronous transport, and see [UPGRADE.md](UPGRADE.md) for a site implementing `GalleryPrintEmailInterface` itself. A site printing at Prodigi in the sandbox fills the new **Lab's test API key** entry with the key of its sandbox account (credentials distinct from production's); `ProdigiFulfilment` now takes `ProdigiEnvironment` where it took `ConfigServiceInterface`. Upgrade `c975l/payment-bundle` to `^6.7` along with it, the print offer drawing the basket navbar it ships.

## v1.12.3

The basket finds its way back to the galleries

- `GalleryPrintBasketItemProvider` implements PaymentBundle's `CatalogueBasketItemProviderInterface` (31/08/2026)
- The basket's "continue shopping" button goes back to `gallery_index` (31/08/2026)
- The README and the `c975l-gallery` skill follow, UPGRADE the dependency they ask for (31/08/2026)
- Requires `c975l/payment-bundle` `^6.6` (31/08/2026)

## v1.12.2

The README shows the block kinds as a picture

- New `.github/images/GalleryBlocks.png`, one tile per kind, captured on the showcase (31/08/2026)

## v1.12.1

The showcase shows the gallery's own photographs

- `GalleryShowcaseProvider` attaches the photograph the site declares for each media (`gallery/<slug>`) instead of rotating the generic pool (30/08/2026)
- `GallerySampleCatalog` resolves that photograph, the showcase and the demo fixtures reading it from there (30/08/2026)
- Its stand-ins carry the url they lead to, built on UiBundle's new `ui-showcase-demo-url` (30/08/2026)
- Those links carry the default gallery prefix, not the one this site renamed its own to (30/08/2026)
- `Category.html.twig` and `Media.html.twig` read that url when the stand-in carries one (30/08/2026)
- An empty url renders a `<span>` rather than a dead link (30/08/2026)
- `StylesheetProvider` implements `BundleStylesheetManagementProviderInterface`, tagged `ui.management_stylesheet` (30/08/2026)
- `sass/block-thumbs.scss` draws `gallery_categories` and `gallery_medias` for the back-office block picker (30/08/2026)
- `StylesheetProviderTest` fails on a pickable kind left without a silhouette (30/08/2026)
- `phpmd.xml.dist` holds the ruleset, the counting rules measuring the contract left out (30/08/2026)
- `configureFields()` carries PHPMD's length marker, PHPStan ignoring the tag it cannot parse (30/08/2026)
- `.codacy.yaml` excludes the repository root's own `public/`, `tests/` and minified files (30/08/2026)
- `GalleryImportProvider`, `GalleryPrintBasketItemProvider` and `GalleryMediaUploadController` split their longest methods (30/08/2026)
- The README and the `c975l-gallery` skill follow (30/08/2026)
- Requires `c975l/core-bundle` `^1.19.1` (30/08/2026)

## v1.12.0

Photographs are sold as numbered prints

- New `GalleryPrintFormat`, `GalleryPrintOrder` and `GalleryPrintCopy`: the print catalogue, the orders sent to a lab, and the register of what was printed (30/08/2026)
- The sale plugs into PaymentBundle's basket as a `BasketItemProviderInterface` of kind `gallery_print` (30/08/2026)
- A format is only offered for an original carrying its pixels and its proportions, never cropped to fit (30/08/2026)
- `GalleryMedia` takes `hidden`, `printable` and `editionSize`, all three appliable to a whole selection (30/08/2026)
- `GalleryCategory` takes `hidden`: the gallery leaves the index, the blocks, the menus and the sitemap (30/08/2026)
- A masked gallery's medias leave the automatic galleries with it (30/08/2026)
- An edition's rows are written when it is announced, `settleEdition()` refusing every later change to the number (30/08/2026)
- A copy is claimed by a single conditional `UPDATE`, so the last one cannot be sold twice (30/08/2026)
- New `PrintFulfilmentInterface` with a Prodigi driver and a manual fallback, any implementation being tagged on sight (30/08/2026)
- The print file is composed from the original, the signature restamped at print resolution (30/08/2026)
- It is served to the lab by a signed url expiring at 7 days (30/08/2026)
- New `PrintCopySnapshot`: what a certificate states is frozen onto the copy at the sale (30/08/2026)
- The lab's sku is frozen too, and it is the sku that is sent rather than the catalogue slug (30/08/2026)
- Certificate of authenticity as a pdf, one page per copy, with a qr code pointing at its public verification page (30/08/2026)
- New `gallery_print_certificate` and `gallery_print_file` routes, both outside the renamable gallery prefix (30/08/2026)
- Six configuration entries for the shop, `gallery-print-enabled` gating the lot (30/08/2026)
- New `AutomaticGalleryInterface`: `GalleryAutomaticProvider` carries the plumbing, each kind answering only what it gathers (30/08/2026)
- `GalleryCategory::$automatic` becomes `$automaticKind`, the prints joining the last additions as a second kind (30/08/2026) [Needs db update]
- `GalleryLatestProvider` keeps the window and the days, everything around it moving to `GalleryAutomaticProvider` (30/08/2026)
- New `GalleryShortcutProvider`: a dashboard tile toggling the lab's test mode, with its banner on the sale block (30/08/2026)
- Each gallery's own qr code on its edit screen, built on `site-url` (30/08/2026)
- The breadcrumb takes a `--gallery-breadcrumb-margin-block-start`, 1.5rem by default (30/08/2026)
- New `.gallery-certificate-label`, the one rule the certificate check page needs (30/08/2026)
- Requires `c975l/payment-bundle` `^6.2` and `endroid/qr-code` `^6` (30/08/2026)
- Added `tests/Entity/GalleryPrintFormatTest.php`, `tests/Entity/GalleryPrintCopyTest.php` and `tests/Model/PrintOfferTest.php` (30/08/2026)
- Added `tests/Service/GalleryPrintServiceTest.php`, `tests/Entity/GalleryPrintOrderTest.php` and `tests/MessageHandler/GalleryPrintOrderMessageHandlerTest.php` (30/08/2026)
- Added `tests/Twig/Extension/GalleryPrintExtensionTest.php`, `tests/Management/GalleryShortcutProviderTest.php`, `tests/Service/GalleryPrintFileUrlGeneratorTest.php` and `tests/Service/Fulfilment/ManualFulfilmentTest.php` (30/08/2026)
- Added `tests/Controller/CertificateControllerTest.php`, `tests/Controller/PrintFileControllerTest.php` and `tests/Service/GalleryCertificateServiceTest.php` (30/08/2026)
- `SkillsTest` reads a typed class constant, a plain substring having taken `const string X` for absent (30/08/2026)
- New `GallerySampleCatalog`: the made-up gallery held once as plain data, three categories of four named photographs (28/08/2026)
- New `GalleryDemoFixtureProvider` (`c975L\UiBundle\Contract\DemoFixtureProviderInterface`): that gallery persisted, photographs included (28/08/2026)
- It takes the photograph a site declares for one media, keyed `gallery/<slug>` (28/08/2026)
- Only the categories are yielded, so a reload leaves a demo site's own galleries alone (28/08/2026)
- The photographs are seeded from a temporary copy of the site's placeholders, handed over as a `ReplacingFile` (28/08/2026)
- `GalleryShowcaseProvider` reads its stand-ins off that catalog instead of numbering them (28/08/2026)
- The `label.gallery_showcase_category_title` and `label.gallery_showcase_media_title` keys leave the catalogs, replaced by the `label.gallery_sample_*` ones (28/08/2026)
- Requires `c975l/core-bundle` `^1.18` for `DemoFixtureProviderInterface` (28/08/2026)
- Added `tests/Service/GallerySampleCatalogTest.php` and `tests/Service/GalleryDemoFixtureProviderTest.php` (28/08/2026)
- The move toolbar preselects no arrival gallery, its button waiting for one to be chosen (28/08/2026)
- Its last entry creates the arrival gallery on the spot, under the name typed beside it (28/08/2026)
- A name whose slug another gallery already carries is refused, never suffixed (28/08/2026)
- The guided project's title root step names its input, a second one now preceding it (28/08/2026)

## v1.11.0

A media changes gallery with its files

- `GalleryMediaMover` moves a selection into another gallery (28/08/2026)
- The medias toolbar carries the gallery to move to and an optional title root (28/08/2026)
- The stored file, its two derivatives, the kept original and the video follow the media (28/08/2026)
- The old media page is left redirecting to the new one (28/08/2026)
- A slug the arrival gallery already holds is suffixed (28/08/2026)
- The medias arrive after what the gallery already holds (28/08/2026)
- The gap they leave behind is closed (28/08/2026)
- The cover of the gallery left behind is released (28/08/2026)
- The title root renumbers the titles from where the arrival gallery leaves off (28/08/2026)
- The selection is moved in the order the grid shows it (28/08/2026)
- The media's own edit form goes through the same move, files included (28/08/2026)
- `GalleryCategory::getNextMediaPosition()` replaces `GalleryMediaFactory`'s own numbering (28/08/2026)
- Enter in a toolbar text box reaches the button of its own group (28/08/2026)
- A guided project walks through moving a selection (28/08/2026)
- The banner's text is outlined, the card no longer carrying webfonts (28/08/2026)

## v1.10.5

The tooling is CoreBundle's

- `eslint.config.mjs` aligned on CoreBundle's, five browser globals more (25/08/2026)
- `.codacy.yaml` and `.stylelintrc.json` aligned on CoreBundle's (25/08/2026)
- Added `.markdownlint.json` (25/08/2026)
- `.gitattributes` keeps it out of the dist archive (25/08/2026)
- Rector caches in `.rector.cache` inside the repository (25/08/2026)
- `composer rector` drops `--clear-cache` (25/08/2026)
- `.rector.cache` is gitignored (25/08/2026)
- `bin/ci.sh` aligned on CoreBundle's, leaving that cache out of the copy (25/08/2026)

## v1.10.4

The showcase categories carry the keys the components read

- The stand-in category is built once, holding `coverOrRandomMedia`, `mediasCount` and `automatic` (24/08/2026)
- Each media of the medias showcase names the category filing it (24/08/2026)

## v1.10.3

The guided projects move into the block reserved to this bundle

- The guided projects are renumbered to 5010-5060, the block reserved to this bundle (23/08/2026)
- The range is read from `GuidedProjectProviderInterface`'s docblock rather than recopied here (23/08/2026)
- The README reads the new numbering (23/08/2026)

## v1.10.2

The guided projects name the range SocialBundle actually uses

- The order sequence quoted by the guided projects reads SocialBundle at 130-137 (23/08/2026)
- The README reads the same range (23/08/2026)

## v1.10.1

A self-hosted video stays inside the screen it plays on

- A video of the site's own is capped by the viewport's height (22/08/2026)
- Added `--gallery-video-self-hosted-max-height` (70vh), offered commented in the scaffolded `themes/gallery.css` (22/08/2026)
- The player is shrunk to the shape the browser reads off the file, its border framing it and the arrows staying against it (22/08/2026)
- The caption is read in a card of the site's own surface, radius and shadow (22/08/2026)
- Added `--gallery-media-description-padding`, `-background`, `-radius` and `-shadow`, offered commented in the scaffolded `themes/gallery.css` (22/08/2026)
- The score under a media is centred like every other line of the page (22/08/2026)
- Added `--gallery-rating-margin-top` (22/08/2026)
- The sidebar entry states `site-role-editor`, the bar its own screen sits at (22/08/2026)
- Requires `c975l/core-bundle` in `^1.14.0`, which reads the role a menu entry states (22/08/2026)
- The README and the `c975l-gallery` skill carry the cap, the caption card and the entry's role, UPGRADE the socle it asks for (22/08/2026)
- Added cases to `GalleryStyleTest`, `VideoPlatformRatioTest` and `MenuProviderTest` (22/08/2026)

## v1.10.0

A photograph says what it shows

- `GalleryMedia` gains a `description` column, the caption read under it on its page (21/08/2026) [Needs db update]
- The media edit form carries the caption as a textarea, hidden from the grid (21/08/2026)
- The media page prints the caption between the photograph and its credits (21/08/2026)
- The caption fills the page's meta description and `og:description`, the composed sentence staying the fallback (21/08/2026)
- The caption travels with its media through the export/import (21/08/2026)
- Added `--gallery-media-description-font-size`, `-line-height` and `-color`, offered commented in the scaffolded `themes/gallery.css` (21/08/2026)
- `GalleryCategory` and `GalleryMedia` gain a `data` column, holding the fields a site adds of its own (21/08/2026) [Needs db update]
- Added `GalleryCustomizationProviderInterface`, its registry and the `gallery.customization_provider` compiler pass (21/08/2026)
- Added `GalleryDataField`, rendering the declared form on the edit screens (21/08/2026)
- A site declaring no fields of its own gets no field at all (21/08/2026)
- The site's own fields travel through the export/import whole (21/08/2026)
- The README documents both, UPGRADE the migration they ask for (21/08/2026)
- The detail screen prints a nested payload as json and a boolean as a word (21/08/2026)
- Added `GalleryMediaDescriptionTest`, `GalleryCustomizationRegistryTest`, `GalleryDataFieldTemplateTest` and cases to six existing test classes (21/08/2026)

## v1.9.0

A visitor likes a photo without an account

- Added `gallery-rating` to the **gallery** configuration group, on out of the box (20/08/2026)
- The media page prints UiBundle's rating widget under the photo, one heart and no average (20/08/2026)
- Requires `c975l/core-bundle` in `^1.13.1`, which brings the `rating` table (20/08/2026) [Needs db update]
- Deleting a category for good, and dropping trashed medias for good, drop their likes (20/08/2026)
- The trash leaves the likes alone, a photo coming back finding them where it left them (20/08/2026)
- Reimporting a category drops the likes of the medias it replaces (21/08/2026)
- The likes are dropped once the flush has removed the medias, in one query for the whole set (21/08/2026)
- `GalleryLatestProvider::prepare()` and `hydrate()` read the medias of every listed category in one query (19/08/2026)
- A block showing a single gallery reads nothing ahead (21/08/2026)
- Added `GalleryMediaRepository::findVisibleByCategories()` and `GalleryCategory::setLoadedMedias()` (19/08/2026)
- `GalleryCategoryRepository::findAllOrdered()` is memoized for the request (19/08/2026)
- Added the `gallery-trash`, `gallery-medias-recovery` and `gallery-latest` guided projects (21/08/2026)
- No step of a parcours highlights the permanent deletion, held above the editor role (21/08/2026)
- Added `data-gallery-download-medias` to the downloads of a category's edit screen (21/08/2026)
- `ManagementTargetsTest` reads back the controller each parcours opens on (21/08/2026)
- The README documents the likes and the six guided projects, UPGRADE the `rating` migration (21/08/2026)
- The shipped skill names `gallery-rating`, the likes dropped on deletion and the preloading (21/08/2026)
- The query of `findAllOrdered()` and of `findVisibleByCategories()` sits in a protected method of its own (21/08/2026)
- Added `GalleryMediaLikeTest` and cases to seven existing test classes (21/08/2026)

## v1.8.0

A gallery gathers the latest additions of all the others

- Added `GalleryCategory::$automatic`, a gallery holding no media of its own (19/08/2026) [Needs db update]
- Added an index on `gallery_media.created_at` (19/08/2026) [Needs db update]
- Added `Service\GalleryLatestProvider`, the one place answering what that gallery shows (19/08/2026)
- Added `GalleryMediaRepository::findLatest()`, the medias of the last days, all galleries taken together (19/08/2026)
- It falls back on the last day carrying an addition when the window catches nothing (19/08/2026)
- Added `GalleryCategoryRepository::findOrCreateAutomatic()`, writing it on the first listing (19/08/2026)
- A trashed automatic gallery is left in the trash, unlike the catch-all (19/08/2026)
- Added `GalleryCategoryRepository::freeSlug()`, suffixing a slug already taken (19/08/2026)
- Added `gallery-latest-days` and `gallery-latest-max` to the **gallery** configuration group (19/08/2026)
- `GalleryCategory::getCoverOrRandomMedia()` returns the newest photo on that gallery (19/08/2026)
- A grid links each media under its own category, with `?from=` naming the gallery being walked (19/08/2026)
- The media page browses the last additions when that parameter names them (19/08/2026)
- The **Galerie - médias** block shows the last additions when pointed at that gallery (19/08/2026)
- The medias count of the automatic gallery is rendered by its own template (19/08/2026)
- Its edit screen lists the medias of every gallery, cut into one section per day (19/08/2026)
- Each tile there names the gallery the media belongs to, and the selection acts on it (19/08/2026)
- The screen offers no upload, no reordering, no cover and no trash view (19/08/2026)
- Extracted the medias grid tile into `_gallery_media_tile.html.twig` (19/08/2026)
- The category picker of a media leaves out the automatic and trashed galleries (19/08/2026)
- The export carries the automatic flag, and an import gives it to one category at most (19/08/2026)
- The README documents the automatic gallery, UPGRADE its migration (19/08/2026)
- The shipped skill names `GalleryLatestProvider`, the two entries and the `?from=` parameter (19/08/2026)
- Added `GalleryLatestProviderTest` and cases to nine existing test classes (19/08/2026)

## v1.7.0

A gallery hands its files back, and reports the ones it lost

- Added `Management\GalleryFilesHealthCheckProvider` (kind `files-gallery`), reporting the medias whose file is gone from the server (19/08/2026)
- A media hosting its own video gets one row per file (19/08/2026)
- Added `GalleryMediaRepository::findWithFilename()`, the trash left out (19/08/2026)
- `GalleryMediaFactory` no longer counts the trash when placing a new batch (19/08/2026)
- A media taken out of the trash comes back at the end of the gallery (19/08/2026)
- `c975l/core-bundle` is required from `^1.12.5` (19/08/2026)
- Added `GalleryFilesHealthCheckProviderTest` and two cases to `GalleryMediaFactoryTest` (19/08/2026)
- Added `Service\GalleryMediaArchiver` and `GalleryCategoryCrudController::downloadMedias()`, handing a selection's files back as one zip (19/08/2026)
- **Download high resolution** and **Download originals** on the medias toolbar of a category (19/08/2026)
- The two downloads are offered in the medias trash as well (19/08/2026)
- Each archive entry is named after its media's slug (19/08/2026)
- Entries are stored rather than deflated (19/08/2026)
- A selection past 1 GB is refused with its size stated (19/08/2026)
- A selection holding no file says so rather than downloading an empty archive (19/08/2026)
- An archive that could not be written says so on its own flash (19/08/2026)
- `ext-zip` is now required (19/08/2026)
- Added `GalleryMediaArchiverTest` and eight cases to `GalleryCategoryCrudControllerTest` (19/08/2026)
- The category's own **Move to trash** leaves the page toolbar for the foot of the page (19/08/2026)
- The README documents the new check, the two downloads and where the delete button now sits (19/08/2026)
- The shipped skill names the files check, `findWithFilename()` and `GalleryMediaArchiver` (19/08/2026)

## v1.6.1

The CI caches Composer's archives from one run to the next

- Composer's archive cache is carried from one CI run to the next (17/08/2026)
- The CI runs on a push to main and on pull requests only (17/08/2026)
- Concurrent CI runs on the same ref are cancelled (17/08/2026)
- The CI workflow's `GITHUB_TOKEN` is pinned to `contents: read` (17/08/2026)

## v1.6.0

A gallery is never lost in one click

- `GalleryCategory` and `GalleryMedia` carry UiBundle's `TrashableTrait`, each with a trash of its own (17/08/2026) [Needs db update]
- Deleting a category now only moves it to the trash (17/08/2026)
- No cascade and no file removed at the move to trash (17/08/2026)
- The category index switches between the galleries and the trash (17/08/2026)
- **Restore** and **Delete permanently** on each trashed category (17/08/2026)
- A category's own edit screen carries the same trash for its medias (17/08/2026)
- Permanent deletion is held at `site-role-admin` (17/08/2026)
- A trashed category or media answers 410 (17/08/2026)
- The "gone" `Redirect` tree moved from the deletion to the permanent one (17/08/2026)
- Restoring releases the "gone" rows left under the url (17/08/2026)
- `findAllOrdered()` filters the trash out (17/08/2026)
- Added `countVisible()`, which counts the categories the site shows (17/08/2026)
- `findOneBySlug()` stays unfiltered, the front-office answering 410 from the row (17/08/2026)
- `getCoverOrRandomMedia()` and `getMediasCount()` skip the trash (17/08/2026)
- The previous/next navigation and the random media skip trashed medias (17/08/2026)
- The archive carries the flag both ways (17/08/2026)
- `findOrCreateUncategorized()` lifts the flag off the catch-all category (17/08/2026)
- Added the trash labels and confirmations in the three locales (17/08/2026)
- `restore()` and `deletePermanently()` check a csrf token carried in their url (17/08/2026)
- The medias' trash renders neither the drag handles nor the cover radios (17/08/2026)
- `saveMediasLayout()` skips trashed medias (17/08/2026)
- The selection actions only reach medias of the screen they belong to (17/08/2026)
- Trashing a single media releases the cover it was (17/08/2026)
- Dropped the unused `findByCategoryIncludingTrashed()` (17/08/2026)
- The upload screen carries UiBundle's progress bar (17/08/2026)
- `GalleryMediaBatchUploadType` arms it over the ceilings it already declares (17/08/2026)
- `GalleryMediaUploadController` hands the arrival url back to the bar (17/08/2026)
- Requires `c975l/core-bundle` v1.11.7 (17/08/2026)
- `skills/c975l-gallery/SKILL.md` ships in the package, for the coding agents of the sites installing it (17/08/2026)
- `SkillsTest` checks every path, route, config slug, command, class member, Twig function, block kind and component the skill quotes (17/08/2026)
- README documents the two-step deletion and the trash screens (17/08/2026)
- README documents what the upload screen shows while the batch goes up (17/08/2026)
- README documents where an agent reads the skill from (17/08/2026)

## v1.5.4

A category's edit screen links the sharing debugger

- The category edit screen carries ConfigBundle's sharing debugger note, on the category's own url (14/08/2026)
- Requires `c975l/core-bundle` v1.11.4 (14/08/2026)
- README documents the note under the share image (14/08/2026)

## v1.5.3

Every gallery page carries a photo of its own as og:image

- Added `GalleryCategory::getCoverOrRandomMedia()`, the cover or one of the medias at random (14/08/2026)
- The public category component and the admin thumbnail read it instead of composing the fallback themselves (14/08/2026)
- A media page sets its `ogImage` from its stored (medium) file (14/08/2026)
- A category page sets its `ogImage` from its cover (14/08/2026)
- The gallery index sets its `ogImage` from one of the categories' covers, unless its url metadata carries one (14/08/2026)
- README documents the image a shared page carries (14/08/2026)

## v1.5.2

The gallery index is listed in "Descriptions d'urls"

- Added `GalleryUrlMetadataProvider`, declaring the gallery index to `c975l:url-metadata:sync` (14/08/2026)
- The declared path follows the configured route prefix, read at sync time (14/08/2026)
- README documents the declared url and links it from the category summary (14/08/2026)

## v1.5.1

The dev-only files stay out of the Composer archive, and the CI audits the dependencies

- Added `.gitattributes`, marking the dev-only paths `export-ignore` (14/08/2026)
- Added the `audit-deps` script, run by `qa` and by the CI ahead of the other checks (14/08/2026)
- Added `.github/FUNDING.yml` (14/08/2026)
- ConfigBundle's guided projects are placed at 10-40, in the README and in `GalleryGuidedProjectProvider` (14/08/2026)

## v1.5.0

A category names its summary as a page does, and every gallery page carries one

- Renamed `GalleryCategory::$description` to `$summarySocialNetwork`, with its getter and setter (13/08/2026)
- The category form labels it from ConfigBundle's `label.summary_social_network` (13/08/2026)
- The export carries it as `summarySocialNetwork` (13/08/2026)
- The import falls back on `description`, from an archive predating the rename (13/08/2026)
- Requires `c975l/core-bundle` v1.10 (13/08/2026)
- The media page composes its `summarySocialNetwork` from the site, the category, the title and the credits (13/08/2026)
- A media with no title takes its category's as the alt of its thumbnail and of its lightbox (13/08/2026)
- Added a "view on site" action to the category index and edit screens (13/08/2026)
- Added `action.view_on_site` and `label.gallery_summary_social_network_help` (13/08/2026)
- Dropped `label.gallery_description` and its help (13/08/2026)
- Added `GalleryGuidedProjectProvider`, contributing three guided projects to the dashboard (13/08/2026)
- The gallery menu entry carries a description, reused by the onboarding tour (13/08/2026)
- Added `data-gallery-upload-medias` and `data-gallery-cover-radio`, read by the guided projects (13/08/2026)
- Added the guided projects' labels and descriptions in the three locales (13/08/2026)
- README documents the category's summary and the guided projects (14/08/2026)
- README documents the "view on site" action and a media's alt fallback (14/08/2026)
- UPGRADE documents the renamed field and its migration (14/08/2026)

## v1.4.3

The bundle carries its own stylelint config

- Added `.stylelintrc.json` (13/08/2026)

## v1.4.2

An imported gallery keeps the names its files were exported under

- The export archives a media's thumbnail, high resolution and stored file alike (13/08/2026)
- The export carries each file's name and the media's `updatedAt` (13/08/2026)
- The import lays the archived files back under their exported names (13/08/2026)
- An archived name is only honoured under `GalleryMedia::MEDIA_DIRECTORY` (13/08/2026)
- Added `GalleryMedia::MEDIA_DIRECTORY`, used by `getVichMediaPath()` and `GalleryBackupPathProvider` (13/08/2026)
- The Twig extensions declare their functions with `#[AsTwigFunction]` (13/08/2026)
- Dropped `AbstractExtension` from the Twig extensions (13/08/2026)
- Added `symfony/twig-bundle` and `twig/twig` to the requirements (13/08/2026)
- Rector binds its Symfony and Doctrine rules to the installed versions through `withComposerBased()` (13/08/2026)
- The `rector` composer script clears its cache (13/08/2026)
- `bin/ci.sh` installs the quality tools in their latest release, as the CI does (13/08/2026)
- `bin/ci.sh` prints the version of each quality tool it ran (13/08/2026)
- `bin/ci.sh` runs Rector on a private `TMPDIR` (13/08/2026)

## v1.4.1

- The lightbox closes on any click inside, the close button being removed

- Removed the lightbox close button, a click anywhere inside closing it (11/08/2026)
- Removed the `theme-color-gallery-lightbox-close` and `theme-color-gallery-lightbox-close-background` configs (11/08/2026)

## v1.4.0

Rector runs over the bundle, with a site's own sets

- Added `rector.php`, carrying the sets of a site's Symfony migration (11/08/2026)
- Added the `rector` composer script, joined to `qa` (11/08/2026)
- The CI runs Rector over `src/`, `tests/` and `scaffold/` (11/08/2026)
- Modernised `src/` and `tests/`: typed constants, `#[\Override]`, first-class callables, `readonly` properties (11/08/2026)
- `GalleryCategory` implements `\Stringable` (11/08/2026)

## v1.3.1

The lightbox frames the high resolution too

- The passe-partout frames the high resolution in the lightbox as well as the media on the page (11/08/2026)
- The lightbox image is `border-box`, the mount being taken off the dialog's measure rather than added to it (11/08/2026)

## v1.3.0

A gallery is laid on a ground of its own

- Added the `gallery-style` choice config, offering the `light` and `dark` styles (11/08/2026)
- A style retunes UiBundle's `--background`, `--text`, `--black`, `--white`, `--primary` and `--link-color` for the gallery's pages (11/08/2026)
- A style outranks SiteBundle's own dark mode (11/08/2026)
- `dark` also retunes SiteBundle's `--footer-background` and `--footer-text`, `light` leaving the site's band alone (11/08/2026)
- Added the `gallery-frame` choice config, picking the passe-partout between `none`, `thin` and `wide` (11/08/2026)
- The passe-partout takes `--text` instead of `--white`, inverting against the ground it is laid on (11/08/2026)
- The three pages of the viewer fill SiteBundle's `bodyClass` block with `gallery-page` (11/08/2026)
- Added `Twig\Extension\GalleryStyleExtension` and its `gallery_body_class()`, dropping an unknown value (11/08/2026)
- The arrows, the lightbox and the video badge default to literal black and white instead of `var(--black)` / `var(--white)` (11/08/2026)
- `dark` sets SiteBundle's `--title-color`, the headings reading a brand color at barely 1:1 on its ground (11/08/2026)
- `dark` drops the footer link's hover wash and takes the site name to the titles' ink (11/08/2026)
- Requires a `c975l/site-bundle` whose layout offers the `bodyClass` block and whose headings read `--title-color` (11/08/2026)
- Requires `c975l/core-bundle` v1.8 for `RedirectRepository::findByFromPathPrefix()` (11/08/2026)
- Added the `GalleryStyleTest` and `GalleryStyleExtensionTest` cases (11/08/2026)
- Seven `theme-color-gallery-*` configs ship with the color their fallback paints (11/08/2026)
- The four whose fallback is an expression stay empty, having no fixed color to declare (11/08/2026)
- Added the `ThemeColorDefaultTest` case, pinning each declared value on its sass fallback (11/08/2026)
- A deleted media leaves its url answering 410 Gone (11/08/2026)
- A deleted category covers its whole tree with a single wildcard row (11/08/2026)
- The rows pointing at a deleted url answer the same 410 directly (11/08/2026)
- A row leaving the deleted tree keeps its redirect (11/08/2026)
- Added `GalleryUrlRedirector::release()`, lifting the 410 of a slug created again (11/08/2026)
- `record()` clears the gone flag of the row it reuses (11/08/2026)
- The breadcrumb's home level prints the number of categories, as a category prints its medias (11/08/2026)
- The index counts the list it reads, a category and a media page count without listing (11/08/2026)
- The `Gallery:Navigation` component prints no count when none is passed (11/08/2026)
- The previous/next arrows are revealed on hover and on keyboard focus (11/08/2026)
- A touch screen keeps them on, having no hover to reveal them with (11/08/2026)
- Added `--gallery-thumb-label-gap`, parting a category's title from its cover (11/08/2026)

## v1.2.3

Blocks share one read of the category list per request

- `GalleryBlockExtension` reads the ordered categories once per request, resolving each block's slug in PHP (10/08/2026)
- `GalleryBlockExtension` implements `ResetInterface`, dropping the list between two requests (10/08/2026)
- Added the `GalleryBlockExtensionTest` cases covering the shared read and the reset (10/08/2026)

## v1.2.2

Categories are listed without a query per cover

- `findAllOrdered()` joins and selects `coverMedia`, dropping the query per category (10/08/2026)
- README links the live demo and the block gallery (10/08/2026)

## v1.2.1

A gallery's uploads are declared to the backup, and its news to the dashboard

- Added `Management\WhatsNewProvider` and `config/whatsnew.json`, feeding the dashboard's What's new (08/08/2026)
- README documents the What's new file (08/08/2026)
- Added the `WhatsNewProviderTest` cases (08/08/2026)
- Added `GalleryBackupPathProvider`, mirroring the two upload roots (08/08/2026)
- README documents the declared backup paths (08/08/2026)
- README no longer names the removed `backup_exclude.cnf` (08/08/2026)
- Added the `GalleryBackupPathProviderTest` cases (08/08/2026)
- Added the `GalleryImportProviderTest` cases covering the video import (08/08/2026)

## v1.2

A video is an url now, self-hosted or from any declared platform

- A media carries `externalUrl` instead of a `mediaType`/`externalId` pair (08/08/2026) [BC-Break] [Needs db update]
- Removed `GalleryMedia::setMediaType()`, the type being derived from the url (08/08/2026) [BC-Break]
- Replaced `GalleryMedia::MEDIA_TYPES` with `mediaTypes()`, built from UiBundle's registry (08/08/2026) [BC-Break]
- Added Vimeo and Dailymotion support (08/08/2026)
- An undeclared platform is stored as pasted, under the `embed` type (08/08/2026)
- A pasted url is stored as its platform's privacy-first embed url (08/08/2026)
- Players render through UiBundle's `Video:Iframe`, behind the site's consent gate (08/08/2026) [BC-Break]
- The media edit screen asks for an url instead of a type and an id (08/08/2026)
- Export carries `externalUrl`, the import rebuilding it from an older archive's id (08/08/2026)
- Added the `--gallery-video-ratio-default`, `…-vimeo` and `…-dailymotion` theme tokens (08/08/2026)
- Added the `label.gallery_external_url(_help)` and `label.gallery_media_type_*` translations (08/08/2026)
- Removed the `label.gallery_external_id(_help)` translations (08/08/2026)
- A media can carry an uploaded video (mp4/webm/ogg), played by the browser (08/08/2026) [Needs db update]
- A self-hosted video wins over a pasted url, which stays as its fallback (08/08/2026)
- The video field is capped by php's `upload_max_filesize`, not the bundle's photo ceiling (08/08/2026)
- Added `UploadLimits::getMaxVideoFileSize()` (08/08/2026)
- Export and import carry the self-hosted video file (08/08/2026)
- Added the `label.gallery_video_file(_help)` and `label.gallery_media_type_video` translations (08/08/2026)
- Capped a portrait player on the viewport's height (08/08/2026)
- The previous/next arrows follow a player narrower than the container (08/08/2026)
- Added the `--gallery-video-portrait-max-width` theme token (08/08/2026)
- README and UPGRADE document the url, the consent gate and the CSP parameter (08/08/2026)
- Added a rich-text `description` on a category, edited with Trix (08/08/2026) [Needs db update]
- The description prints above the grid (08/08/2026)
- The description feeds the page's `description`/`og:description` metas (08/08/2026)
- Export and import carry the category's description (08/08/2026)
- The description is centered under a short rule, its measure and alignment being tokens (08/08/2026)
- Added the `--gallery-category-description-*` and `…-rule-*` theme tokens (08/08/2026)
- Added the `label.gallery_description(_help)` translations (08/08/2026)
- Added `Management\LinkableRouteProvider`, offering the gallery index and each category as SiteBundle menu targets (08/08/2026)
- A category target is keyed on its id, so renaming it leaves no menu item behind (08/08/2026)
- A category is listed as "Galerie - Paysages" in the target select, the navbar item reading "Paysages" (08/08/2026)
- README documents linking a gallery from a menu (08/08/2026)
- A media's slug is edited behind EasyAdmin's padlock (08/08/2026)
- An `externalUrl` is only kept if it is http(s) (08/08/2026)
- An `externalUrl` longer than its column comes back as a form error (08/08/2026)
- The derived media type is shown read-only on the media's edit screen (08/08/2026)
- Requires `c975l/core-bundle` ^1.4 (08/08/2026)
- Requires `symfony/validator` ^8.0 (08/08/2026)

## v1.1

Stop storing the watermark on a media, asking it at upload instead

- The watermark is no longer stored on a media, only asked when a file is uploaded (07/08/2026) [BC-Break]
- `GalleryMedia::setWatermarked()` is now `setWatermark()` (07/08/2026) [BC-Break]
- The media edit screen asks for the watermark, applied to a replaced file (07/08/2026)
- Added the `label.gallery_media_watermark_help` translation (07/08/2026)
- README states nothing about the watermark is stored on a media (07/08/2026)
- UPGRADE documents the dropped columns and the renamed setter (07/08/2026)

## v1.0

First production release

- Export carries a category's blocks, the import replacing them (07/08/2026)
- Export carries a media's kept original, the import putting it back under `private/` (07/08/2026)
- Removed the export's unread `originalFilename` key, `originalFile` replacing it (07/08/2026)
- README states what an export carries of a media's original and watermark (07/08/2026)
- README states an export carries a category's blocks (07/08/2026)
- The media page shows an edit button over the media (07/08/2026)
- A category page shows one over its grid, opening the category itself (07/08/2026)
- Added `Twig\Extension\GalleryEditUrlExtension`, with `gallery_category_edit_url()` and `gallery_media_edit_url()` (07/08/2026)
- The gallery back-office moved from `ROLE_ADMIN` to the `site-role-editor` config (07/08/2026) [BC-Break]
- README describes editing from the public pages (07/08/2026)
- A category's edit screen carries its own delete button, hidden for "Uncategorized" (07/08/2026)
- `GalleryMediaDerivativeCleanupListener` removes a media directory left empty, in `public/` and `private/` (07/08/2026)
- The watermark position's placeholder carries its own translation domain (07/08/2026)
- The categories screen says the watermark exists and where its three settings are (07/08/2026)
- Added the `label.info_gallery_watermark` translation (07/08/2026)
- README describes watermarking a batch and the `ui-watermark-*` configs (07/08/2026)
- README describes deleting a gallery (07/08/2026)
- Thumbnails bounce on hover, and the `--gallery-thumb-hover-animation` token sets or removes it (07/08/2026)
- Thumbnails hold the whole photo, both grids squaring them in CSS (07/08/2026) [BC-Break]
- Requires the `c975l/core-bundle` version generating inset thumbnails (07/08/2026)
- `GalleryMedia::THUMBNAIL_SIZE` raised to 600, the cropped display keeping only the shortest side (07/08/2026)
- Added the `gallery-thumbnail-whole` config, off by default, and the `--gallery-thumb-background` token (07/08/2026)
- Added the `label.gallery_thumbnail_whole` and `description.gallery_thumbnail_whole` translations (07/08/2026)
- Added `c975l:gallery:rebuild-thumbnails`, with `--dry-run`, and `Service\GalleryThumbnailRebuilder` (07/08/2026)
- `imagine/imagine` is now required explicitly, in `^1.5` (07/08/2026)
- README describes the thumbnail framing setting and the rebuild command (07/08/2026)
- `GalleryMedia::$alt` became `$title`, serving as name, alt text and slug source (07/08/2026)
- Added `GalleryMedia::$slug`, unique per category (07/08/2026)
- The media page is reached by slug, `/{prefix}/{category}/{slug}` (07/08/2026)
- The media edit form shows its slug, editable, warning before it is changed (07/08/2026)
- Added the `label.gallery_media_slug_help` translation (07/08/2026)
- Stored files are named after the media's slug (07/08/2026)
- Added `Service\GalleryMediaSlugger`, suffixing a slug already taken in the category (07/08/2026)
- Added `Service\GalleryUrlRedirector`, shared by the category and media CRUDs (07/08/2026)
- Added `GalleryMediaCrudController::updateEntity()`, redirecting a re-slugged or moved media's old url (07/08/2026)
- A renamed category redirects the media urls under it, wildcarded (07/08/2026)
- Added `c975l:gallery:fill-slugs`, with `--dry-run` (07/08/2026)
- Export carries `title` and `slug`, import reads the legacy `alt` (07/08/2026)
- Removed the `label.alt_text` translation, added `label.gallery_media_title_help` and `confirm.media_slug_change` (07/08/2026)
- Renamed the `label.gallery_showcase_media_alt` translation to `label.gallery_showcase_media_title` (07/08/2026)
- README describes renaming a media (07/08/2026)
- A media's slug no longer follows its title, so retitling moves no url (07/08/2026) [BC-Break]
- The slug field is editable, carrying the confirmation the title used to (07/08/2026)
- An emptied slug is rebuilt from the title (07/08/2026)
- Added the batch title root, numbering every title from where the category leaves off (07/08/2026)
- A rooted batch takes its slug from a 6-character hash of the photo's EXIF capture date (07/08/2026)
- Added `Model\GalleryMediaBatch`, replacing `GalleryMediaFactory::createFromUploads()`'s trailing arguments (07/08/2026) [BC-Break]
- Added the batch "keep the originals" option, `GalleryMedia` implementing `VichOriginalKeepableInterface` (07/08/2026)
- Added `GalleryMedia::$originalFilename` and `ORIGINAL_DIRECTORY`, the original living under `private/` (07/08/2026)
- `GalleryMediaDerivativeCleanupListener` removes a kept original along with the derivatives (07/08/2026)
- Added the `label.gallery_title_root`, `label.gallery_keep_originals`, `label.gallery_batch_title_root_help` and `label.gallery_batch_keep_originals_help` translations (07/08/2026)
- Suggests `ext-exif` (07/08/2026)
- Requires the `c975l/core-bundle` version providing `VichOriginalKeepableInterface` (07/08/2026)
- README describes uploading a batch and keeping the originals (07/08/2026)
- A category's medias are reordered by dragging their thumbnails (07/08/2026)
- Added `assets/js/gallery-media-sort.js`, registered in `controllers-admin.js` (07/08/2026)
- The drag is UiBundle's `addSortGesture()`, reordering by finger as by mouse (07/08/2026)
- Each tile carries a move handle, the tile itself staying mouse-only (07/08/2026)
- Added the `action.move` translation (07/08/2026)
- Needs the `@c975l/ui-bundle/pointer-sort.js` importmap entry in the consuming app (07/08/2026)
- The cover is picked among the medias, or left random (07/08/2026)
- The order and the cover save themselves as they are changed (07/08/2026)
- Added `GalleryCategoryCrudController::saveMediasLayout()`, csrf token read from the `X-CSRF-Token` header (07/08/2026)
- Added the `label.gallery_cover`, `label.gallery_cover_random`, `label.gallery_cover_select` and `label.gallery_medias_layout_failed` translations (07/08/2026)
- Rewrote `label.info_gallery_category_medias` (07/08/2026)
- README describes ordering the medias and picking a cover (07/08/2026)
- README describes the medias list's toolbar and its "Add medias" button (05/08/2026)
- README's import section no longer says a colliding slug is suffixed (05/08/2026)
- The "Add medias" button moved from the edit toolbar to the medias' own list, before the "Select all" box (05/08/2026)
- A category with no media shows the button and says so (05/08/2026)
- Added the `label.info_gallery_category_medias_empty` translation (05/08/2026)
- Documented the CSP directives a site's videos need (05/08/2026)
- A renamed category has its slug rebuilt from its new title (05/08/2026)
- The title field asks to confirm first, through UiBundle's `title-confirm` controller (05/08/2026)
- Added `GalleryCategoryCrudController::updateEntity()`, redirecting the category's old url to its new one (05/08/2026)
- The slug field gained its help text, and `label.slug_help` was rewritten (05/08/2026)
- Added the `confirm.title_change` translation (05/08/2026)
- Documented renaming a category in the readme (05/08/2026)
- The gallery's ten colors are admin-editable, as `theme-color-gallery-*` configs in the gallery group (05/08/2026)
- Each color token reads its `--c975l-color-gallery-*` first, keeping the bundle's default as fallback (05/08/2026)
- Requires `c975l/core-bundle` ^1.3 (05/08/2026)
- Added the `--gallery-nav-hover-color` token, used by the arrows' hover and focus rule (05/08/2026)
- Added the `label.theme_color_gallery_*` and `description.theme_color_gallery_*` translations (05/08/2026)
- Each color's description names the default applying while it is empty, and the syntax expected (05/08/2026)
- The category creation form takes a batch of medias, added with the category (05/08/2026)
- Added `Service\GalleryMediaFactory`, shared by the creation form and the upload screen (05/08/2026)
- Added `UploadLimits::isTruncatedRequest()`, used by both screens (05/08/2026)
- The upload screen's flashes are translated in this bundle's domain (05/08/2026)
- Each media of a category's edit screen carries a checkbox, with a "Select all" box (05/08/2026)
- Added `GalleryCategoryCrudController::deleteMedias()`, deleting the checked medias in one go (05/08/2026)
- The deletion is confirmed through EasyAdmin's own action confirmation modal (05/08/2026)
- Added `assets/js/gallery-media-selection.js`, registered in `controllers-admin.js` (05/08/2026)
- Added the `action.select`, `action.select_all`, `action.delete_selection`, `label.gallery_select_media`, `label.gallery_medias_delete_confirm` and `label.gallery_medias_deleted` translations (05/08/2026)
- A category whose slug is already used is refused with a form error instead of being suffixed (05/08/2026) [BC-Break]
- Removed `GalleryCategoryRepository::makeSlugUnique()` (05/08/2026) [BC-Break]
- The submitted slug is slugified before validation, `persistEntity()`/`updateEntity()` no longer doing it (05/08/2026)
- The medias block offers every category, two sharing a title being told apart by their slug (05/08/2026)
- The EasyAdmin menu entry opens the categories, on `/management/gallery` (05/08/2026) [BC-Break]
- The category listing gained a media count column, with `GalleryCategory::getMediasCount()` (05/08/2026)
- A category's medias are listed under its edit form, each thumbnail opening that media's edit screen (05/08/2026)
- Removed the all-medias listing, `GalleryMediaCrudController::index()` redirecting to the category instead (05/08/2026) [BC-Break]
- Removed the media CRUD's category filter, its `manageCategories` action and `management/gallery_photo_index.html.twig` (05/08/2026) [BC-Break]
- The media edit screen carries its own delete button, there being no listing left to offer one (05/08/2026)
- The upload screen moves to `/management/gallery-upload` and returns to the category filled (05/08/2026) [BC-Break]
- Added the `label.info_gallery_category_medias` translations, `label.gallery_manage_categories` being removed (05/08/2026)
- The public routes move from `/photos` to `/gallery` (05/08/2026) [BC-Break]
- Added `config/configs.json` and its `gallery-route-prefix` entry, in a `gallery` group of its own (05/08/2026)
- Added `Routing\GalleryRoutePrefix`, the routes' condition matching that entry at each request (05/08/2026)
- Added `Listener\GalleryRoutePrefixListener`, carrying the prefix to the url generator (05/08/2026)
- Added the `site_config` and `config` translations of that entry and its group (05/08/2026)
- `symfony/expression-language` is now required, in `^8.0`, route conditions needing it (05/08/2026)
- The EasyAdmin menu entry is labelled `label.gallery`, with the new translation (05/08/2026)
- Removed the `Gallery` entity and its repository, the category becoming the top-level unit (05/08/2026) [BC-Break]
- Photo files move from `medias/gallery/{gallery}/{category}/` to `medias/gallery/{category}/` (05/08/2026) [BC-Break]
- Photos are added from a category's row action and edit screen, the photo index losing its upload button (05/08/2026) [BC-Break]
- The upload screen takes every file at once, the category being read-only and the per-row fields gone (05/08/2026) [BC-Break]
- The uploaded filename seeds each photo's alt text (05/08/2026)
- The category index shows its row actions inlined (05/08/2026)
- Added `Service\UploadLimits`, reading php's `max_file_uploads`/`upload_max_filesize`/`post_max_size` (05/08/2026)
- `UploadLimits` caps a batch at 100 files and 20M per file of its own, whichever is smaller applying (05/08/2026)
- The upload screen states those ceilings and refuses a batch before sending it (05/08/2026)
- Added `assets/js/gallery-upload-limits.js` and `assets/controllers-admin.js` (05/08/2026)
- `ScriptProvider` implements `BundleScriptAdminProviderInterface`, and `ImportmapProvider` declares the admin entrypoint (05/08/2026)
- A batch php emptied past `post_max_size` is reported (05/08/2026)
- The batch upload accepts a file up to 20M instead of 10M, stated in bytes (05/08/2026)
- README documents the PHP ceilings a bulk upload meets (05/08/2026)
- Removed `c975l:gallery:import-legacy` and its command class (05/08/2026) [BC-Break]
- README replaces it with the back-office walkthrough for bringing an existing gallery in (05/08/2026)
- The video embed keeps its ratio, UiBundle's global `iframe` rule being reset (05/08/2026)
- The high resolution opens in a lightbox, the `gallery_photo_hr` route and its page being removed (05/08/2026) [BC-Break]
- Added `assets/js/gallery-lightbox.js` and its `--gallery-lightbox-*` tokens (05/08/2026)
- Added `assets/js/gallery-photo-protect.js`, blocking right click and drag on the grids and the photo page (05/08/2026)
- The breadcrumb's `resolution` parameter is now `mention`, only carrying a video entry (05/08/2026) [BC-Break]
- The photo previous/next arrows are shaped as buttons, with three new `--gallery-nav-*` tokens (05/08/2026)
- Added the `gallery_categories` and `gallery_photos` block kinds, with `Twig\Extension\GalleryBlockExtension` (05/08/2026)
- `GalleryCategory` implements `HasBlocksInterface`, its blocks rendering above the category grid (05/08/2026)
- Added `Management\GalleryBlockOwnerResolver` and the blocks field of the category CRUD (05/08/2026)
- Added `Service\GalleryShowcaseProvider`, showing both block kinds in the block showcase (05/08/2026)
- `GallerySitemapProvider` titles the index and the categories, feeding `llms.txt` (05/08/2026)
- README restructured on SiteBundle's outline, and its requirements now name `c975l/core-bundle` (05/08/2026)
- Added the `qa` Composer script and its steps, which the CI workflow now calls (03/08/2026)
- Added `bin/ci.sh`, replaying the CI checks on dependencies freshly resolved from Packagist (03/08/2026)
- The `gallery_medias` block gained a "draw them at random" option, applied before its maximum (05/08/2026)
- `GalleryPhoto` is renamed `GalleryMedia`, the `gallery_photo` table becoming `gallery_media` (05/08/2026) [BC-Break]
- The repository, both controllers, both forms and both listeners follow that name (05/08/2026) [BC-Break]
- `GalleryCategory`'s photo collection, cover and count are now `medias`/`coverMedia`/`mediasCount` (05/08/2026) [BC-Break]
- The `gallery_photo` route is now `gallery_media`, and the `gallery_photos` block kind `gallery_medias` (05/08/2026) [BC-Break]
- The `Photo`/`Photos` components and the `gallery/photo`, `blocks/Photos` and `management/gallery_photo_*` templates follow (05/08/2026) [BC-Break]
- The `photo` translation keys are renamed, their wording moving to "media" in the three locales (05/08/2026) [BC-Break]
- The export writes `medias`/`coverMediaIndex`, the import still reading the former keys (05/08/2026) [BC-Break]
- New uploads are named `media-*` instead of `photo-*`, stored files being untouched (05/08/2026)
- The `--gallery-photo-*` tokens are now `--gallery-media-*`, in the sass, the compiled css and the scaffolded theme (05/08/2026) [BC-Break]
- `.photo-container`/`.photo-display`/`.photo-zoom`/`.gallery-photo-nav` become `.gallery-media-*` (05/08/2026) [BC-Break]
- The `gallery-photo-preload`/`gallery-photo-protect` controllers and their files are renamed `gallery-media-*` (05/08/2026) [BC-Break]
- UPGRADE documents the rename, the table rename and the `site_block.kind` update it needs (05/08/2026)

## v0.2

Add a public gallery viewer, video entries and category export/import

- `ImportmapProvider` declares its entrypoint relative to this bundle, `ImportmapRegistry` resolving where it sits under `vendor/` (03/08/2026) [BC-Break]
- The high-resolution page's previous/next arrows now fall back to a video neighbour's medium view (03/08/2026)
- `GalleryCategory` gained a unique constraint on `(gallery, slug)` (03/08/2026) [BC-Break]
- Added `GalleryCategoryRepository::makeSlugUnique()`, suffixing a colliding category slug (03/08/2026)
- An import no longer creates a second default `Gallery` (03/08/2026)
- `GalleryPhotoDerivativeCleanupListener` now removes the `-thumb`/`-highres` files on `preRemove` too (03/08/2026)
- Removed `GalleryPhotoCrudController::deleteEntity()`, that cleanup now being the listener's (03/08/2026)
- `GalleryPhoto` gained `mediaType` (`image`/`youtube`/`tiktok`) and `externalId` (02/08/2026)
- A video entry keeps its own uploaded still and opens on a cookie-free embed instead of the high-resolution page (02/08/2026)
- `/photos/{category}/{id}/hr` now returns a 404 for a video (02/08/2026)
- Added `Gallery/Video.html.twig`, and a badge marking a video entry in the grids (02/08/2026)
- The batch upload picks the type per batch and the video id per row (02/08/2026)
- `GalleryExportProvider`/`GalleryImportProvider` carry both new fields (02/08/2026)
- `c975l:gallery:import-legacy` gained `--category`, landing a flat source in a named category (02/08/2026)
- Added `sass/` and the compiled `public/css/styles.min.css`, replacing `_photo_navigation_style.html.twig` (02/08/2026) [BC-Break]
- Added `Service\StylesheetProvider`, contributing that sheet to UiBundle's registry (02/08/2026)
- Added `scaffold/assets/styles/themes/gallery.css`, this bundle's own theme file (02/08/2026)
- Colors and fonts are read from UiBundle's admin-editable tokens, only shapes being themable here (02/08/2026)
- The grids now carry `gallery-grid`/`gallery-thumb` instead of `photo` (02/08/2026) [BC-Break]
- `Gallery::$default` is now stored in the `is_default` column (02/08/2026) [BC-Break]
- `c975l/config-bundle` is now required in `^6`, `c975l/ui-bundle` in `^1.18` (02/08/2026) [BC-Break]
- `GallerySitemapProvider` now carries `#[AsHealthCheck(frequency: monthly)]`, its urls being health-checked too (31/07/2026)
- `php` is now required in `>=8.4` instead of `>=8.0` (30/07/2026) [BC-Break]
- The `symfony/*` requirements are now constrained to `^8.0` instead of `*` (30/07/2026) [BC-Break]
- The third-party requirements left in `*` are now bounded on their installed version (30/07/2026)
- The `c975l/*` requirements are now bounded on their major (30/07/2026)
- `GalleryPhoto::$user` is now typed `c975L\ConfigBundle\Contract\UserInterface` instead of `App\Entity\User` (30/07/2026) [BC-Break]
- `GalleryPhotoUserListener` now assigns the logged-in user only when it implements `c975L\ConfigBundle\Contract\UserInterface` (30/07/2026)
- Added the `GalleryPhotoUserListenerTest` cases covering the logged-in branches (30/07/2026)
- Removed the `vendor-dir` composer setting pointing at `.vendor` (30/07/2026)
- Added `.codacy.yaml`, `phpcs.xml.dist` and `eslint.config.mjs` (30/07/2026)
- Applied PSR-12 to the codebase (30/07/2026)
- Added `.php-cs-fixer.dist.php`, applying the Symfony coding standards (30/07/2026)
- Added `phpstan.dist.neon`, running the static analysis at level 5 (30/07/2026)
- Added the `CI` GitHub Actions workflow, running PSR-12, the static analysis, the tests and the coverage upload (30/07/2026)
- The local Codacy CLI now runs `eslint@9.39.5` (30/07/2026)
- Added `GalleryExportProvider`/`GalleryImportProvider`, plugging category export/import into ConfigBundle's dashboard (24/07/2026)
- Added `ImportmapProvider`, declaring `controllers.js`'s importmap.php entry (24/07/2026)
- The photo detail page's navigation is now a text breadcrumb instead of full buttons (24/07/2026)
- Previous/next are now semi-transparent overlay arrows on the photo (24/07/2026)
- The front-office gallery templates are now translated via the `gallery` domain instead of hardcoded French (24/07/2026)
- Fixed the public gallery index never showing a category with no `coverPhoto` set (24/07/2026)
- Added a public front-office gallery viewer (`GalleryController`: index/category/photo/photo_hr) (24/07/2026)
- Added previous/next image preloading via a Stimulus controller (24/07/2026)
- Added the `c975l:gallery:import-legacy` command to migrate a Finder-based flat-file gallery (24/07/2026)
- Added missing test coverage for the bundle class, entities, forms, `GalleryPhotoCrudController`, `GalleryPhotoUploadController` and repositories (24/07/2026)
- Fixed `c975l:gallery:import-legacy` deleting each original source photo after import (24/07/2026)
- Fixed `GalleryImportProvider` creating duplicate galleries when two imported categories share a new gallery slug (24/07/2026)
- Fixed `c975l:gallery:import-legacy`'s file matching being case-sensitive, missing `.JPG`/`.JPEG` files (24/07/2026)
- Fixed `c975l:gallery:import-legacy` using subdirectory names as category slugs verbatim instead of slugifying them (24/07/2026)
- Fixed `c975l:gallery:import-legacy --credits=0` being stored as no credits (24/07/2026)
- Fixed `c975l:gallery:import-legacy --dry-run` previewing a hardcoded French title for the "Uncategorized" category instead of the translated one (24/07/2026)
- Fixed the admin category thumbnail ignoring `coverPhoto`, always picking a random photo instead (24/07/2026)
- Fixed a photo's alt text of "0" incorrectly falling back to the category title (24/07/2026)
- Added a CSP nonce to the photo navigation's inline stylesheet (24/07/2026)
- Optimized previous/next photo lookup to two indexed queries instead of loading the whole category (24/07/2026)
- Expanded the explanatory text on the Gallery photo/category index and edit screens (22/07/2026)
- Removed the detail/view page on Gallery photo and Gallery category (22/07/2026)
- Added a Cancel action on every create/edit screen (22/07/2026)
- Index-page inline row actions now show icon-only, via ConfigBundle's `EasyAdminActionHelper::toIconOnly()` (16/07/2026)
- Added the Codacy grade badge to the README (30/07/2026)

## v0.1

- Initial commit (13/07/2026)
