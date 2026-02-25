<?php

declare(strict_types=1);

namespace HatslogicMobileMedia\Core\Content\Product\Extension;

use HatslogicMobileMedia\Core\Content\Product\MobileMedia\ProductMobileMediaDefinition;
use Shopware\Core\Content\Product\ProductDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\EntityExtension;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\NoConstraint;
use Shopware\Core\Framework\DataAbstractionLayer\Field\FkField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\ApiAware;
use Shopware\Core\Framework\DataAbstractionLayer\Field\OneToManyAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToOneAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\CascadeDelete;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Inherited;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ReferenceVersionField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Required;

class ProductExtension extends EntityExtension
{
    public function extendFields(FieldCollection $collection): void
    {
        $collection->add((new FkField('product_mobile_media_id', 'mobileCoverId', ProductMobileMediaDefinition::class))->addFlags(new NoConstraint(), new Inherited()));

        $collection->add((new ReferenceVersionField(ProductMobileMediaDefinition::class))->addFlags(new ApiAware(), new Required(), new Inherited()));

        $collection->add((new ManyToOneAssociationField('mobileCover', 'product_mobile_media_id', ProductMobileMediaDefinition::class, 'id'))->addFlags(new ApiAware(), new Inherited()));

        $collection->add((new OneToManyAssociationField('mobileMedia', ProductMobileMediaDefinition::class, 'product_id'))->addFlags(new ApiAware(), new CascadeDelete(), new Inherited()));
    }

    public function getEntityName(): string
    {
        return ProductDefinition::ENTITY_NAME;
    }
}
