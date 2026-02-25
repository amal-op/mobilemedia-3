const { Criteria } = Shopware.Data;
const { Component, Context } = Shopware;

Component.override('sw-product-detail', {
    data() {
        return {
            originalMobileMediaIds: [],
        };
    },

    watch: {
        'product.mobileMedia': {
            handler(newVal) {
                if (newVal && newVal.length > 0 && this.originalMobileMediaIds.length === 0) {
                    this.originalMobileMediaIds = newVal.getIds();
                }
            },
            immediate: true,
        },
    },

    methods: {
        async saveProduct() {
            if (!this.product) {
                return this.$super('saveProduct');
            }

            const productMobileMediaRepository = this.repositoryFactory.create('product_mobile_media');

            try {
                const currentIds = this.product.mobileMedia?.getIds() || [];
                const deletedIds = this.originalMobileMediaIds.filter(id => !currentIds.includes(id));

                if (deletedIds.length > 0) {
                    for (const id of deletedIds) {
                        await productMobileMediaRepository.delete(id, Context.api);
                    }
                }

                if (this.product.mobileMedia && this.product.mobileMedia.length > 0) {
                    const itemsToSave = [];
                    this.product.mobileMedia.forEach(mediaItem => {
                        if (mediaItem.isNew?.() && !this.originalMobileMediaIds.includes(mediaItem.id)) {
                            itemsToSave.push(mediaItem);
                        }
                    });

                    if (itemsToSave.length > 0) {
                        await Promise.all(
                            itemsToSave.map(item =>
                                productMobileMediaRepository.save(item, Context.api)
                            )
                        );
                    }
                }
                this.originalMobileMediaIds = [...currentIds];
            } catch (error) {
                console.error('Error saving mobile media items:', error);
                this.createNotificationError({
                    message: this.$tc('hatslogic-mobile-media.productDetail.errorSavingMobileMedia')
                });
            }

            const mobileMediaBackup = this.product.mobileMedia;
            const mobileCoverBackup = this.product.mobileCover;

            delete this.product.mobileMedia;
            delete this.product.mobileCover;

            try {
                const result = await this.$super('saveProduct');
                this.product.mobileMedia = mobileMediaBackup;
                this.product.mobileCover = mobileCoverBackup;
                return result;
            } catch (error) {
                this.product.mobileMedia = mobileMediaBackup;
                this.product.mobileCover = mobileCoverBackup;
                throw error;
            }
        },
        async loadAll() {
            this.originalMobileMediaIds = [];
            const result = await this.$super('loadAll');
            if (this.product && this.product.id) {
                await Promise.all([
                    this.loadMobileMedia(),
                    this.loadParentMobileMedia()
                ]);
            }
            return result;
        },

        async loadMobileMedia() {
            if (!this.product?.id) {
                return;
            }

            try {
                const productMobileMediaRepository = this.repositoryFactory.create('product_mobile_media');
                const criteria = new Criteria();
                criteria.addAssociation('media');
                criteria.addFilter(Criteria.equals('productId', this.product.id));
                criteria.addSorting(Criteria.sort('position', 'ASC'));

                const result = await productMobileMediaRepository.search(criteria, Context.api);

                if (!this.product.mobileMedia) {
                    this.product.mobileMedia = new Shopware.Data.EntityCollection(
                        '/product_mobile_media',
                        'product_mobile_media',
                        Context.api
                    );
                }

                const existingIds = this.product.mobileMedia.getIds();
                existingIds.forEach(id => {
                    this.product.mobileMedia.remove(id);
                });

                result.forEach(mediaItem => {
                    this.product.mobileMedia.add(mediaItem);
                });

                this.originalMobileMediaIds = this.product.mobileMedia.getIds();

            } catch (error) {
                console.error('Failed to load mobile media:', error);
                this.createNotificationError({
                    message: this.$tc('hatslogic-mobile-media.productDetail.errorSavingMobileMedia')
                });
            }
        },

        async loadParentMobileMedia() {
            if (!this.parentProduct?.id) {
                return;
            }

            try {
                const productMobileMediaRepository = this.repositoryFactory.create('product_mobile_media');
                const criteria = new Criteria();
                criteria.addAssociation('media');
                criteria.addFilter(Criteria.equals('productId', this.parentProduct.id));
                criteria.addSorting(Criteria.sort('position', 'ASC'));

                const result = await productMobileMediaRepository.search(criteria, Context.api);

                if (!this.parentProduct.mobileMedia) {
                    this.parentProduct.mobileMedia = new Shopware.Data.EntityCollection(
                        '/product_mobile_media',
                        'product_mobile_media',
                        Context.api
                    );
                }

                const existingIds = this.parentProduct.mobileMedia.getIds();
                existingIds.forEach(id => {
                    this.parentProduct.mobileMedia.remove(id);
                });

                result.forEach(mediaItem => {
                    this.parentProduct.mobileMedia.add(mediaItem);
                });

            } catch (error) {
                console.error('Failed to load parent mobile media:', error);
                this.createNotificationError({
                    message: this.$tc('hatslogic-mobile-media.productDetail.errorSavingMobileMedia')
                });
            }
        },
    }
});