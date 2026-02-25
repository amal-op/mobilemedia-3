<?php

declare(strict_types=1);

namespace HatslogicMobileMedia\Subscriber;

use Detection\MobileDetect;
use Shopware\Core\Content\Product\ProductEntity;
use Shopware\Core\Framework\DataAbstractionLayer\Event\EntityLoadedEvent;
use Shopware\Core\Content\Product\ProductEvents;
use Shopware\Core\Content\Product\Aggregate\ProductMedia\ProductMediaCollection;
use Shopware\Core\Content\Product\Aggregate\ProductMedia\ProductMediaEntity;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Shopware\Storefront\Page\Product\ProductPageCriteriaEvent;
use Shopware\Core\Content\Product\Events\ProductListingCriteriaEvent;
use Shopware\Core\Content\Product\Events\ProductSearchCriteriaEvent;
use Shopware\Core\Content\Product\Events\ProductSuggestCriteriaEvent;
use Shopware\Storefront\Page\Checkout\Cart\CheckoutCartPageLoadedEvent;
use Shopware\Storefront\Page\Checkout\Offcanvas\OffcanvasCartPageLoadedEvent;
use Shopware\Core\Content\Product\Events\ProductGatewayCriteriaEvent;
use Shopware\Storefront\Page\Wishlist\WishListPageProductCriteriaEvent;
use Shopware\Storefront\Page\Wishlist\WishlistPageLoadedEvent;
use Shopware\Storefront\Pagelet\Wishlist\GuestWishListPageletProductCriteriaEvent;
use Shopware\Storefront\Pagelet\Wishlist\GuestWishlistPageletLoadedEvent;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Sorting\FieldSorting;
use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;
use Shopware\Core\Framework\Uuid\Uuid;

class ProductMediaSwapSubscriber implements EventSubscriberInterface
{
    private RequestStack $requestStack;
    private MobileDetect $mobileDetect;

    public function __construct(
        RequestStack $requestStack,
        MobileDetect $mobileDetect
    ) {
        $this->requestStack = $requestStack;
        $this->mobileDetect = $mobileDetect;
    }

    public static function getSubscribedEvents(): array
    {
        return [
            ProductPageCriteriaEvent::class => 'onProductDetailPageCriteria',
            ProductListingCriteriaEvent::class => 'onProductListingPageCriteria',
            ProductSearchCriteriaEvent::class => 'onSearchPageCriteria',
            ProductSuggestCriteriaEvent::class => 'onSearchSuggestionCriteria',
            ProductGatewayCriteriaEvent::class => 'onOffcanvasCartPageCriteria',
            WishListPageProductCriteriaEvent::class => 'onWishlistPageProductCriteria',
            ProductEvents::PRODUCT_LOADED_EVENT => ['onProductsLoaded', 200],
            OffcanvasCartPageLoadedEvent::class => 'onOffcanvasCartPageLoaded',
            WishlistPageLoadedEvent::class => 'onWishlistPageLoaded',
            GuestWishlistPageletLoadedEvent::class => 'onGuestWishlistPageletLoaded',
            GuestWishListPageletProductCriteriaEvent::class => 'onGuestWishListPageletProductCriteria'
        ];
    }

    public function onOffcanvasCartPageCriteria(ProductGatewayCriteriaEvent $event): void
    {
        $this->addMobileMediaAssociations($event);
    }

    public function onProductDetailPageCriteria(ProductPageCriteriaEvent $event): void
    {
        $this->addMobileMediaAssociations($event);
    }

    public function onSearchPageCriteria(ProductSearchCriteriaEvent $event): void
    {
        $this->addMobileMediaAssociations($event);
    }

    public function onProductListingPageCriteria(ProductListingCriteriaEvent $event): void
    {
        $this->addMobileMediaAssociations($event);
    }

    public function onSearchSuggestionCriteria(ProductSuggestCriteriaEvent $event): void
    {
        $this->addMobileMediaAssociations($event);
    }

    public function onWishlistPageProductCriteria(WishListPageProductCriteriaEvent $event): void
    {
        $this->addMobileMediaAssociations($event);
    }

    public function onGuestWishListPageletProductCriteria(GuestWishListPageletProductCriteriaEvent $event): void
    {
        $this->addMobileMediaAssociations($event);
    }

    private function addMobileMediaAssociations($event): void
    {
        if (!$this->isMobileDevice()) {
            return;
        }

        $criteria = $event->getCriteria();
        $criteria->addAssociation('mobileMedia.media');
        $criteria->addAssociation('mobileCover.media');
        $criteria->getAssociation('mobileMedia')
            ->addSorting(new FieldSorting('position', 'ASC'));
    }

    public function onProductsLoaded(EntityLoadedEvent $event): void
    {
        if (!$this->isStorefront() || !$this->isMobileDevice()) {
            return;
        }
        $products = $event->getEntities();
        $isDetailPage = $this->isProductDetailPage();

        foreach ($products as $product) {
            if ($product instanceof ProductEntity) {
                if ($isDetailPage) {
                    $this->swapProductMedia($product);
                } else {
                    $this->swapProductCover($product);
                }
            }
        }
    }

    public function onWishlistPageLoaded(WishlistPageLoadedEvent $event): void
    {
        if (!$this->isMobileDevice()) {
            return;
        }
        $products = $event->getPage()->getWishlist()->getProductListing();

        foreach ($products as $product) {
            if (!$product instanceof ProductEntity) {
                continue;
            }
            $this->swapProductCover($product);
        }
    }

    public function onGuestWishlistPageletLoaded(GuestWishlistPageletLoadedEvent $event): void
    {
        if (!$this->isMobileDevice()) {
            return;
        }

        $pagelet = $event->getPagelet();
        $searchResult = $pagelet->getSearchResult();

        $products = $searchResult->getProducts();
        foreach ($products as $product) {
            if (!$product instanceof ProductEntity) {
                continue;
            }

            $mobileMedia = $product->getExtension('mobileMedia');
            $mobileCover = $product->getExtension('mobileCover');

            if ($mobileMedia || $mobileCover) {
                $this->swapProductCover($product);
            }
        }
    }

    public function onOffcanvasCartPageLoaded(OffcanvasCartPageLoadedEvent $event): void
    {
        if (!$this->isMobileDevice()) {
            return;
        }

        $lineItems = $event->getPage()->getCart()->getLineItems();

        foreach ($lineItems as $lineItem) {
            $product = $lineItem->getPayloadValue('product');

            if (!$product instanceof ProductEntity) {
                continue;
            }

            $this->swapProductCover($product);
        }
    }

    public function onCartPageLoaded(CheckoutCartPageLoadedEvent $event): void
    {
        if (!$this->isMobileDevice()) {
            return;
        }

        $lineItems = $event->getPage()->getCart()->getLineItems();

        foreach ($lineItems as $lineItem) {
            $product = $lineItem->getPayloadValue('product');

            if (!$product instanceof ProductEntity) {
                continue;
            }

            $this->swapProductCover($product);
        }
    }

    private function isProductDetailPage(): bool
    {
        $request = $this->requestStack->getCurrentRequest();

        if (!$request) {
            return false;
        }

        $route = $request->attributes->get('_route');

        if (!$route) {
            return false;
        }

        return $route === 'frontend.detail.page' ||
            $route === 'store-api.product.detail';
    }

    private function swapProductCover(ProductEntity $product): void
    {
        $mobileCover = $product->getExtension('mobileCover');

        if (!$mobileCover || !$mobileCover->getMedia()) {
            $this->trySetFirstMobileMediaAsCover($product);
            return;
        }

        $coverMediaId = $mobileCover->getMediaId();

        if (!Uuid::isValid($coverMediaId)) {
            $this->trySetFirstMobileMediaAsCover($product);
            return;
        }
        $productMedia = new ProductMediaEntity();
        $productMedia->setId($mobileCover->getId());
        $productMedia->setProductId($product->getId());
        $productMedia->setMediaId($coverMediaId);
        $productMedia->setMedia($mobileCover->getMedia());
        $productMedia->setPosition(0);

        $product->setCover($productMedia);
        $product->setCoverId($productMedia->getId());
    }

    private function trySetFirstMobileMediaAsCover(ProductEntity $product): void
    {
        $mobileMedia = $product->getExtension('mobileMedia');

        if (!$mobileMedia || $mobileMedia->count() === 0) {
            return;
        }

        if (!$mobileMedia instanceof EntityCollection) {
            return;
        }

        $firstMobileMedia = $mobileMedia->first();

        if (!$firstMobileMedia || !$firstMobileMedia->getMedia()) {
            return;
        }

        $mediaId = $firstMobileMedia->getMediaId();
        if (!Uuid::isValid($mediaId)) {
            return;
        }

        $productMedia = new ProductMediaEntity();
        $productMedia->setId($firstMobileMedia->getId());
        $productMedia->setProductId($product->getId());
        $productMedia->setMediaId($mediaId);
        $productMedia->setMedia($firstMobileMedia->getMedia());
        $productMedia->setPosition(0);

        $product->setCover($productMedia);
        $product->setCoverId($productMedia->getId());
    }

    private function swapProductMedia(ProductEntity $product): void
    {
        $mobileMedia = $product->getExtension('mobileMedia');

        if (!$mobileMedia || $mobileMedia->count() === 0) {
            return;
        }

        if (!$mobileMedia instanceof EntityCollection) {
            return;
        }

        $newMediaCollection = new ProductMediaCollection();

        foreach ($mobileMedia as $productMobileMedia) {

            if (!$productMobileMedia || !$productMobileMedia->getMedia()) {
                continue;
            }

            $mediaId = $productMobileMedia->getMediaId();
            if (!Uuid::isValid($mediaId)) {
                continue;
            }

            $position = $productMobileMedia->getPosition() ?? 0;
            if ($position < 0 || $position > 9999) {
                $position = 0;
            }

            $productMedia = new ProductMediaEntity();
            $productMedia->setId($productMobileMedia->getId());
            $productMedia->setProductId($product->getId());
            $productMedia->setMediaId($mediaId);
            $productMedia->setMedia($productMobileMedia->getMedia());
            $productMedia->setPosition((int) $position);

            $newMediaCollection->add($productMedia);
        }

        if ($newMediaCollection->count() === 0) {
            return;
        }

        $product->setMedia($newMediaCollection);

        $this->setProductCover($product, $newMediaCollection);
    }

    private function setProductCover(ProductEntity $product, ProductMediaCollection $mediaCollection): void
    {
        $mobileCover = $product->getExtension('mobileCover');

        if ($mobileCover && $mobileCover->getMedia()) {
            $coverMediaId = $mobileCover->getMediaId();

            if (!Uuid::isValid($coverMediaId)) {
                $this->setFirstMediaAsCover($product, $mediaCollection);
                return;
            }

            foreach ($mediaCollection as $media) {
                if ($media->getMediaId() === $coverMediaId) {
                    $product->setCover($media);
                    $product->setCoverId($media->getId());
                    return;
                }
            }
        }

        $this->setFirstMediaAsCover($product, $mediaCollection);
    }

    private function setFirstMediaAsCover(ProductEntity $product, ProductMediaCollection $mediaCollection): void
    {
        $firstMedia = $mediaCollection->first();

        if ($firstMedia) {
            $product->setCover($firstMedia);
            $product->setCoverId($firstMedia->getId());
        }
    }

    private function isStorefront(): bool
    {
        $request = $this->requestStack->getCurrentRequest();

        if (!$request) {
            return false;
        }

        $route = $request->attributes->get('_route');

        if (!$route) {
            return false;
        }

        return str_starts_with($route, 'frontend.') ||
            str_starts_with($route, 'store-api.');
    }

    private function isMobileDevice(): bool
    {
        $request = $this->requestStack->getCurrentRequest();

        if (!$request) {
            return false;
        }

        if ($request->attributes->has('_is_mobile_device')) {
            return (bool) $request->attributes->get('_is_mobile_device');
        }

        $userAgent = $request->headers->get('User-Agent', '');
        $this->mobileDetect->setUserAgent($userAgent);
        $isMobile = $this->mobileDetect->isMobile();
        $request->attributes->set('_is_mobile_device', $isMobile);

        return $isMobile;
    }
}
