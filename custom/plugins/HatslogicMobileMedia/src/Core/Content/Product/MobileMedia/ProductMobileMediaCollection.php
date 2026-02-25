<?php

declare(strict_types=1);

namespace HatslogicMobileMedia\Core\Content\Product\MobileMedia;

use Shopware\Core\Content\Media\MediaCollection;
use Shopware\Core\Content\Media\MediaType\SpatialObjectType;
use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;

/**
 * @extends EntityCollection<ProductMobileMediaEntity>
 * @method void add(ProductMobileMediaEntity $entity)
 * @method void set(string $key, ProductMobileMediaEntity $entity)
 * @method ProductMobileMediaEntity[] getIterator()
 * @method ProductMobileMediaEntity[] getElements()
 * @method ProductMobileMediaEntity|null get(string $key)
 * @method ProductMobileMediaEntity|null first()
 * @method ProductMobileMediaEntity|null last()
 */
class ProductMobileMediaCollection extends EntityCollection
{
    public function getProductIds(): array
    {
        return $this->fmap(fn(ProductMobileMediaEntity $productMobileMedia) => $productMobileMedia->getProductId());
    }

    public function filterByProductId(string $id): self
    {
        return $this->filter(fn(ProductMobileMediaEntity $productMobileMedia) => $productMobileMedia->getProductId() === $id);
    }

    public function getMediaIds(): array
    {
        return $this->fmap(fn(ProductMobileMediaEntity $productMobileMedia) => $productMobileMedia->getMediaId());
    }

    public function filterByMediaId(string $id): self
    {
        return $this->filter(fn(ProductMobileMediaEntity $productMobileMedia) => $productMobileMedia->getMediaId() === $id);
    }

    public function getMedia(): MediaCollection
    {
        return new MediaCollection(
            $this->fmap(fn(ProductMobileMediaEntity $productMobileMedia) => $productMobileMedia->getMedia())
        );
    }

    public function getApiAlias(): string
    {
        return 'product_mobile_media_collection';
    }

    public function hasSpatialObjects(): bool
    {
        return $this->firstWhere(
            fn(ProductMobileMediaEntity $productMobileMedia) =>
            $productMobileMedia->getMedia()?->getMediaType() instanceof SpatialObjectType
        ) !== null;
    }

    protected function getExpectedClass(): string
    {
        return ProductMobileMediaEntity::class;
    }
}
