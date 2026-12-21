<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Tests\Service;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\GalleryBundle\Entity\GalleryCategory;
use c975L\GalleryBundle\Entity\GalleryMedia;
use c975L\GalleryBundle\Entity\GalleryPrintFormat;
use c975L\GalleryBundle\Model\PrintOffer;
use c975L\GalleryBundle\Service\GallerySnippetBuilder;
use c975L\PaymentBundle\Service\OfferSnippetBuilder;
use c975L\PaymentBundle\Service\ShippingRateResolverInterface;
use PHPUnit\Framework\TestCase;

// What an image search reads of a photograph: the four properties a licence rests on, and the type a video is published under
class GallerySnippetBuilderTest extends TestCase
{
    public function testAPhotographIsPublishedAsAnImageObject(): void
    {
        $snippet = $this->builder()->buildMedia(
            $this->media(),
            'https://example.org/medias/gallery/lac.webp',
            'https://example.org/medias/gallery/lac-thumbnail.webp',
            'https://example.org/galerie/montagne/lac',
        );

        $this->assertSame('ImageObject', $snippet['@type']);
        $this->assertSame('https://schema.org', $snippet['@context']);
        $this->assertSame('Le lac', $snippet['name']);
        $this->assertSame('https://example.org/medias/gallery/lac.webp', $snippet['contentUrl']);
        $this->assertSame('https://example.org/medias/gallery/lac-thumbnail.webp', $snippet['thumbnailUrl']);
        $this->assertSame('https://example.org/galerie/montagne/lac', $snippet['url']);
    }

    // The three properties an image search prints a licence from, plus the person behind the line
    public function testAPhotographPublishesItsCreditAndItsCopyright(): void
    {
        $snippet = $this->builder()->buildMedia($this->media()->setCredits('Laurent Marquet')->setRightsReserved(true), 'https://example.org/lac.webp');

        $this->assertSame(['@type' => 'Person', 'name' => 'Laurent Marquet'], $snippet['creator']);
        $this->assertSame('Laurent Marquet', $snippet['creditText']);
        $this->assertSame('© Laurent Marquet', $snippet['copyrightNotice']);
    }

    // The notice is the author's copyright, which a free licence or an unticked box leaves standing
    public function testACreditedPhotographPublishesItsCopyrightWithoutTheRightsReservedBox(): void
    {
        $snippet = $this->builder()->buildMedia($this->media()->setCredits('Laurent Marquet'), 'https://example.org/lac.webp');

        $this->assertSame('© Laurent Marquet', $snippet['copyrightNotice']);
    }

    // A photograph nobody claimed says nothing rather than a notice naming nobody
    public function testAPhotographWithoutACreditPublishesNeitherCreatorNorNotice(): void
    {
        $snippet = $this->builder()->buildMedia($this->media()->setRightsReserved(true), 'https://example.org/lac.webp');

        $this->assertArrayNotHasKey('creator', $snippet);
        $this->assertArrayNotHasKey('creditText', $snippet);
        $this->assertArrayNotHasKey('copyrightNotice', $snippet);
    }

    // The page a print is ordered on is this very one, which is what earns the licensable badge
    public function testAPrintablePhotographNamesThePageItsLicenceIsAcquiredOn(): void
    {
        $snippet = $this->builder()->buildMedia($this->media()->setPrintable(true), 'https://example.org/lac.webp', null, 'https://example.org/galerie/montagne/lac', true);

        $this->assertSame('https://example.org/galerie/montagne/lac', $snippet['acquireLicensePage']);
    }

    public function testAPhotographNotForSalePublishesNoLicencePage(): void
    {
        $snippet = $this->builder()->buildMedia($this->media(), 'https://example.org/lac.webp', null, 'https://example.org/galerie/montagne/lac');

        $this->assertArrayNotHasKey('acquireLicensePage', $snippet);
    }

    // The page prints no offer - a shop closed, a format nobody published: the photograph is still flagged, and the page it would name leads to nothing to order
    public function testAPrintablePhotographNamesNoPageWhereThePageOffersNothing(): void
    {
        $snippet = $this->builder()->buildMedia($this->media()->setPrintable(true), 'https://example.org/lac.webp', null, 'https://example.org/galerie/montagne/lac', false);

        $this->assertArrayNotHasKey('acquireLicensePage', $snippet);
    }

    // The terms page is the licence of every photograph, and where one is asked for when no print is sold
    public function testAPhotographNotForSaleNamesTheTermsPageAsItsLicence(): void
    {
        $snippet = $this->builder()->buildMedia($this->media(), 'https://example.org/lac.webp', null, 'https://example.org/galerie/montagne/lac', false, null, 'https://example.org/pages/licence');

        $this->assertSame('https://example.org/pages/licence', $snippet['license']);
        $this->assertSame('https://example.org/pages/licence', $snippet['acquireLicensePage']);
    }

    // A print sold on the page is still the licence acquired there, the terms staying the licence itself
    public function testAPrintablePhotographKeepsItsOwnPageToAcquireTheLicence(): void
    {
        $snippet = $this->builder()->buildMedia($this->media()->setPrintable(true), 'https://example.org/lac.webp', null, 'https://example.org/galerie/montagne/lac', true, null, 'https://example.org/pages/licence');

        $this->assertSame('https://example.org/pages/licence', $snippet['license']);
        $this->assertSame('https://example.org/galerie/montagne/lac', $snippet['acquireLicensePage']);
    }

    // A Creative Commons gallery publishes its deed as the licence, the site's page staying where anything more is asked for
    public function testAPhotographOfACreativeCommonsGalleryNamesItsDeed(): void
    {
        $media = $this->media();
        $media->getCategory()->setLicense('cc-by-nc');

        $snippet = $this->builder()->buildMedia($media, 'https://example.org/lac.webp', null, null, false, null, 'https://example.org/pages/licence');

        $this->assertSame('https://creativecommons.org/licenses/by-nc/4.0/', $snippet['license']);
        $this->assertSame('https://example.org/pages/licence', $snippet['acquireLicensePage']);
    }

    // The deed needs no page of the site's own: a Creative Commons gallery is licensed even where none is configured
    public function testACreativeCommonsGalleryIsLicensedWithoutATermsPage(): void
    {
        $media = $this->media();
        $media->getCategory()->setLicense('cc0');

        $snippet = $this->builder()->buildMedia($media, 'https://example.org/lac.webp');

        $this->assertSame('https://creativecommons.org/publicdomain/zero/1.0/', $snippet['license']);
        $this->assertArrayNotHasKey('acquireLicensePage', $snippet);
    }

    public function testAPhotographWithoutATermsPagePublishesNoLicence(): void
    {
        $snippet = $this->builder()->buildMedia($this->media(), 'https://example.org/lac.webp', null, null, false, null, '  ');

        $this->assertArrayNotHasKey('license', $snippet);
    }

    // A video is read as a video: its own file is the content, the still is the thumbnail, and the date it was filed is an upload date
    public function testAVideoIsPublishedAsAVideoObject(): void
    {
        $media = $this->media()->setVideoFilename('lac.mp4');

        $snippet = $this->builder()->buildMedia($media, 'https://example.org/lac.mp4', 'https://example.org/lac.webp');

        $this->assertSame('VideoObject', $snippet['@type']);
        $this->assertArrayHasKey('uploadDate', $snippet);
        $this->assertArrayNotHasKey('datePublished', $snippet);
    }

    // A video framed from a platform has no file of the site's own: the player is what it names, and the still stays its thumbnail
    public function testAnEmbeddedVideoIsPublishedWithItsPlayer(): void
    {
        $media = $this->media()->setExternalUrl('https://www.youtube.com/watch?v=abcdefghijk');

        $snippet = $this->builder()->buildMedia($media, null, 'https://example.org/lac.webp', null, false, $media->getEmbedUrl());

        $this->assertSame('VideoObject', $snippet['@type']);
        $this->assertSame($media->getEmbedUrl(), $snippet['embedUrl']);
        $this->assertSame('https://example.org/lac.webp', $snippet['thumbnailUrl']);
        $this->assertArrayNotHasKey('contentUrl', $snippet);
    }

    // Only a video is framed: an image handed a player url would publish an ImageObject naming no image at all
    public function testAPhotographPublishesNoPlayer(): void
    {
        $snippet = $this->builder()->buildMedia($this->media(), 'https://example.org/lac.webp', null, null, false, 'https://www.youtube.com/embed/abcdefghijk');

        $this->assertArrayNotHasKey('embedUrl', $snippet);
    }

    // No file, no graph: an image object without a content url names no image, and a video with no player has nothing to play
    public function testAMediaWithoutAFilePublishesNothing(): void
    {
        $this->assertSame([], $this->builder()->buildMedia($this->media()));
    }

    // A photograph left untitled is named by its gallery rather than published nameless
    public function testAnUntitledPhotographTakesTheNameOfItsGallery(): void
    {
        $media = $this->media()->setTitle(null);

        $this->assertSame('Montagne', $this->builder()->buildMedia($media, 'https://example.org/lac.webp')['name']);
    }

    public function testAGalleryListsThePhotographsThePageShows(): void
    {
        $snippet = $this->builder()->buildGallery(
            $this->category(),
            [
                ['name' => 'Le lac', 'url' => 'https://example.org/galerie/montagne/lac'],
                ['name' => 'Le sommet', 'url' => 'https://example.org/galerie/montagne/sommet'],
            ],
            'https://example.org/galerie/montagne',
        );

        $this->assertSame('ImageGallery', $snippet['@type']);
        $this->assertSame('Montagne', $snippet['name']);
        $this->assertSame(2, $snippet['mainEntity']['numberOfItems']);
        $this->assertSame(
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Le sommet', 'url' => 'https://example.org/galerie/montagne/sommet'],
            $snippet['mainEntity']['itemListElement'][1]
        );
    }

    // The second page of a grid growing on scroll numbers its photographs from where the first one stopped, not from 1 again
    public function testAGalleryPageNumbersItsPhotographsAfterThePagesBeforeIt(): void
    {
        $snippet = $this->builder()->buildGallery(
            $this->category(),
            [['name' => 'Le lac', 'url' => 'https://example.org/galerie/montagne/lac']],
            'https://example.org/galerie/montagne',
            60,
        );

        $this->assertSame(1, $snippet['mainEntity']['numberOfItems']);
        $this->assertSame(61, $snippet['mainEntity']['itemListElement'][0]['position']);
    }

    // A list whose positions skip one is malformed, so an entry pointing nowhere is dropped rather than numbered
    public function testAnEntryWithNothingToPointAtIsLeftOutOfTheList(): void
    {
        $snippet = $this->builder()->buildIndex([
            ['name' => 'Montagne', 'url' => 'https://example.org/galerie/montagne'],
            ['name' => 'Sans adresse', 'url' => ''],
            ['name' => 'Mer', 'url' => 'https://example.org/galerie/mer'],
        ]);

        $this->assertSame('ItemList', $snippet['@type']);
        $this->assertSame(2, $snippet['numberOfItems']);
        $this->assertSame([1, 2], array_column($snippet['itemListElement'], 'position'));
        $this->assertSame(['Montagne', 'Mer'], array_column($snippet['itemListElement'], 'name'));
    }

    public function testAnEmptyIndexPublishesNothing(): void
    {
        $this->assertSame([], $this->builder()->buildIndex([]));
        $this->assertSame('', $this->builder()->buildJson([]));
    }

    // A caption is rich text, and the graph carries the words only: the markup is stripped before the graph is even encoded
    public function testTheMarkupOfACaptionNeverReachesTheGraph(): void
    {
        $media = $this->media()->setDescription('</script><script>alert(1)</script>');

        $snippet = $this->builder()->buildMedia($media, 'https://example.org/lac.webp');

        $this->assertSame('alert(1)', $snippet['description']);
    }

    // The credit is published as typed, so a "</script>" left in it is what JSON_HEX_TAG is there for: it reaches the graph, escaped, and closes nothing
    public function testTheEncodedGraphNeverClosesItsOwnTag(): void
    {
        $media = $this->media()->setCredits('</script><script>alert(1)</script>');

        $json = $this->builder()->buildJson($this->builder()->buildMedia($media, 'https://example.org/lac.webp'));

        $this->assertStringNotContainsString('</script>', $json);
        $this->assertStringContainsString('\u003C/script\u003E', $json);
    }

    // The prints are what a visitor buys of the photograph: a Product with one Offer per size, at the price the page prints
    public function testThePrintsArePublishedAsAProductWithOneOfferPerSize(): void
    {
        $media = new GalleryMedia()->setTitle('Lac d\'Annecy');
        $offers = [
            new PrintOffer($media, new GalleryPrintFormat()->setLabel('30 x 40 cm')->setSlug('30x40')->setPrice(4500)),
            new PrintOffer($media, new GalleryPrintFormat()->setLabel('50 x 70 cm')->setPrice(8900)),
        ];

        $snippet = $this->builder()->buildPrint($media, $offers, 'EUR', null, 'https://example.org/lac.webp', 'https://example.org/galerie/lac');

        $this->assertSame('Product', $snippet['@type']);
        $this->assertCount(2, $snippet['offers']);
        $this->assertSame(['@type' => 'Offer', 'name' => '30 x 40 cm', 'sku' => '0:30x40', 'price' => '45.00', 'priceCurrency' => 'EUR', 'availability' => 'https://schema.org/InStock', 'itemCondition' => 'https://schema.org/NewCondition', 'url' => 'https://example.org/galerie/lac'], $snippet['offers'][0]);
    }

    // A numbered edition with none left is sold out, not in stock
    public function testASoldOutEditionSaysSo(): void
    {
        $media = new GalleryMedia()->setTitle('Lac d\'Annecy');
        $snippet = $this->builder()->buildPrint($media, [new PrintOffer($media, new GalleryPrintFormat()->setLabel('A3')->setPrice(4500))], 'EUR', 0);

        $this->assertSame('https://schema.org/SoldOut', $snippet['offers'][0]['availability']);
    }

    // No currency configured, no price anyone can read
    public function testNoCurrencyPublishesNoProduct(): void
    {
        $media = new GalleryMedia()->setTitle('Lac d\'Annecy');

        $this->assertSame([], $this->builder()->buildPrint($media, [new PrintOffer($media, new GalleryPrintFormat()->setPrice(4500))], ''));
    }

    // The prints of a shop posting to France, returns accepted for 14 days, its grid charging 9.50 for the format's weight
    public function testThePrintsCarryTheShopsShippingReturnsAndBrand(): void
    {
        $media = new GalleryMedia()->setTitle('Lac d\'Annecy')->setCredits('Author');
        $offers = [new PrintOffer($media, new GalleryPrintFormat()->setLabel('A3')->setSlug('a3')->setPrice(4500)->setWeight(300))];

        $snippet = $this->builder(['shop-shipping-country' => 'fr', 'shop-currency' => 'eur', 'shop-return-days' => 14], 950)->buildPrint($media, $offers, 'EUR');

        $this->assertSame(['@type' => 'Brand', 'name' => 'Author'], $snippet['brand']);
        $this->assertSame('9.50', $snippet['offers'][0]['shippingDetails']['shippingRate']['value']);
        $this->assertSame('FR', $snippet['offers'][0]['shippingDetails']['shippingDestination']['addressCountry']);
        $this->assertSame(14, $snippet['offers'][0]['hasMerchantReturnPolicy']['merchantReturnDays']);
    }

    // A print priced at or above the free shipping threshold is published with a zero rate, whatever the grid charges for its weight
    public function testAPrintAboveTheFreeShippingThresholdShipsFree(): void
    {
        $media = new GalleryMedia()->setTitle('Lac d\'Annecy');
        $offers = [new PrintOffer($media, new GalleryPrintFormat()->setLabel('A3')->setSlug('a3')->setPrice(4500)->setWeight(300))];

        $snippet = $this->builder(['shop-shipping-country' => 'fr', 'shop-shipping-free' => 4500], 950)->buildPrint($media, $offers, 'EUR');

        $this->assertSame('0.00', $snippet['offers'][0]['shippingDetails']['shippingRate']['value']);
    }

    // A photograph without a caption is described by its gallery's summary, the shop's name standing for the photographer nobody credited
    public function testAnUncaptionedPrintIsDescribedByItsGallery(): void
    {
        $media = new GalleryMedia()->setTitle('Lac d\'Annecy')->setCategory($this->category()->setSummarySocialNetwork('<p>Summary</p>'));

        $snippet = $this->builder(['shop-name' => 'Catalog'])->buildPrint($media, [new PrintOffer($media, new GalleryPrintFormat()->setLabel('A3')->setPrice(4500))], 'EUR');

        $this->assertSame('Summary', $snippet['description']);
        $this->assertSame(['@type' => 'Brand', 'name' => 'Catalog'], $snippet['brand']);
        $this->assertArrayNotHasKey('shippingDetails', $snippet['offers'][0]);
        $this->assertArrayNotHasKey('hasMerchantReturnPolicy', $snippet['offers'][0]);
    }

    // PaymentBundle's settings as given, its grid answering $rate for any parcel
    private function builder(array $config = [], ?int $rate = null): GallerySnippetBuilder
    {
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturnCallback(static fn (string $key): mixed => $config[$key] ?? null);

        $resolver = $this->createStub(ShippingRateResolverInterface::class);
        $resolver->method('resolve')->willReturn($rate);

        return new GallerySnippetBuilder(new OfferSnippetBuilder($configService, $resolver));
    }

    private function media(): GalleryMedia
    {
        return new GalleryMedia()
            ->setTitle('Le lac')
            ->setSlug('lac')
            ->setCategory($this->category());
    }

    private function category(): GalleryCategory
    {
        return new GalleryCategory()
            ->setTitle('Montagne')
            ->setSlug('montagne');
    }
}
