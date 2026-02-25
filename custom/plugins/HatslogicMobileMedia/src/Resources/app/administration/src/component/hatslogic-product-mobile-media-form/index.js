import template from './hatslogic-product-mobile-media-form.html.twig';
import './hatslogic-product-mobile-media-form.scss';

const { Component, Mixin, Context } = Shopware;

Component.register('hatslogic-product-mobile-media-form', {
    template,

    inject: [
        'repositoryFactory',
        'acl',
        'systemConfigApiService',
    ],

    emits: ['media-open'],

    mixins: [
        Mixin.getByName('notification'),
    ],

    props: {
        disabled: {
            type: Boolean,
            required: false,
            default: false,
        },

        isInherited: {
            type: Boolean,
            required: false,
            default: false,
        },

        fileAccept: {
            type: String,
            required: false,
            default: '*/*',
        },
    },

    data() {
        return {
            showCoverLabel: true,
            isMediaLoading: false,
            columnCount: 5,
            columnWidth: 90,
            globalIsArReady: false,
        };
    },

    created() {
        this.createdComponent();
    },

    computed: {
        product() {
            const state = Shopware.Store.get('swProductDetail');
            if (this.isInherited) {
                return state.parentProduct;
            }
            return state.product;
        },
        parentProduct() {
            return Shopware.Store.get('swProductDetail').parentProduct;
        },
        mediaItems() {
            const mediaItems = this.productMobileMedia.slice();
            const placeholderCount = this.getPlaceholderCount(this.columnCount);

            if (placeholderCount === 0) {
                return mediaItems;
            }

            for (let i = 0; i < placeholderCount; i += 1) {
                mediaItems.push(this.createPlaceholderMedia(mediaItems));
            }
            return mediaItems;
        },

        cover() {
            if (!this.product || !this.product.mobileMedia || this.product.mobileMedia.length === 0) {
                return null;
            }

            const coverId = this.product.mobileCoverId;

            if (!coverId) {
                return this.product.mobileMedia.first();
            }

            return this.product.mobileMedia.find((media) => media.id === coverId);
        },

        currentMobileCoverID() {
            if (!this.productMobileMedia || this.productMobileMedia.length === 0) {
                return null;
            }

            const coverMediaItem = this.productMobileMedia.find(
                (coverMedium) => coverMedium.id === this.product.mobileCoverId
            );

            return coverMediaItem?.id;
        },

        isStoreLoading() {
            return Shopware.Store.get('swProductDetail').isLoading;
        },

        isLoading() {
            return this.isMediaLoading || this.isStoreLoading;
        },

        productMobileMediaRepository() {
            return this.repositoryFactory.create('product_mobile_media');
        },

        mediaRepository() {
            return this.repositoryFactory.create('media');
        },

        productMobileMedia() {
            if (!this.product || !this.product.mobileMedia) {
                return [];
            }
            return this.product.mobileMedia;
        },

        gridAutoRows() {
            return `grid-auto-rows: ${this.columnWidth}`;
        },
        
        productMobileMediaStore() {
            return this.product.getAssociation('media');
        },
    },

    methods: {
        createdComponent() {
            this.loadMobileMediaIfNeeded();
            this.loadParentMobileMediaIfNeeded();
            this.onCreated();
        },

        async loadMobileMediaIfNeeded() {
            if (this.product?.mobileMedia && this.product.mobileMedia.length > 0) {
                return;
            }

            if (!this.product?.id) {
                return;
            }

            this.isMediaLoading = true;

            try {
                if (!this.product.mobileMedia) {
                    this.product.mobileMedia = new Shopware.Data.EntityCollection(
                        '/product_mobile_media',
                        'product_mobile_media',
                        Shopware.Context.api
                    );
                }

                const criteria = new Shopware.Data.Criteria();
                criteria.addAssociation('media');
                criteria.addFilter(
                    Shopware.Data.Criteria.equals('productId', this.product.id)
                );
                criteria.addSorting(
                    Shopware.Data.Criteria.sort('position', 'ASC')
                );

                const result = await this.productMobileMediaRepository.search(
                    criteria,
                    Shopware.Context.api
                );

                const existingIds = new Set(this.product.mobileMedia.getIds());

                result.forEach(item => {
                    if (!existingIds.has(item.id)) {
                        this.product.mobileMedia.add(item);
                    } else {
                        existingIds.delete(item.id);
                    }
                });

                existingIds.forEach(id => {
                    this.product.mobileMedia.remove(id);
                });

            } catch (error) {
                console.error('Failed to load mobile media:', error);
                this.createNotificationError({
                    message: this.$tc('hatslogic-mobile-media.productDetail.errorLoadingMobileMedia')
                });
            } finally {
                this.isMediaLoading = false;
            }
        },

        async loadParentMobileMediaIfNeeded() {
            if (this.parentProduct?.mobileMedia && this.parentProduct.mobileMedia.length > 0) {
                return;
            }

            if (!this.parentProduct?.id) {
                return;
            }

            this.isMediaLoading = true;

            try {
                if (!this.parentProduct.mobileMedia) {
                    this.parentProduct.mobileMedia = new Shopware.Data.EntityCollection(
                        '/product_mobile_media',
                        'product_mobile_media',
                        Shopware.Context.api
                    );
                }

                const criteria = new Shopware.Data.Criteria();
                criteria.addAssociation('media');
                criteria.addFilter(
                    Shopware.Data.Criteria.equals('productId', this.parentProduct.id)
                );
                criteria.addSorting(
                    Shopware.Data.Criteria.sort('position', 'ASC')
                );

                const result = await this.productMobileMediaRepository.search(
                    criteria,
                    Shopware.Context.api
                );

                const existingIds = new Set(this.parentProduct.mobileMedia.getIds());

                result.forEach(item => {
                    if (!existingIds.has(item.id)) {
                        this.parentProduct.mobileMedia.add(item);
                    } else {
                        existingIds.delete(item.id);
                    }
                });

                existingIds.forEach(id => {
                    this.parentProduct.mobileMedia.remove(id);
                });

            } catch (error) {
                console.error('Failed to load parent mobile media:', error);
                this.createNotificationError({
                    message: this.$tc('hatslogic-mobile-media.productDetail.errorLoadingParentMobileMedia')
                });
            } finally {
                this.isMediaLoading = false;
            }
        },
        onCreated() {
            this.systemConfigApiService
                .getValues('core.media')
                .then((response) => {
                    this.globalIsArReady = response['core.media.defaultEnableAugmentedReality'];
                })
                .catch((error) => {
                    console.error('Failed to load system config:', error);
                });
        },

        onOpenMedia() {
            this.$emit('media-open');
        },

        updateColumnCount() {
            this.$nextTick(() => {
                if (this.isLoading) {
                    return false;
                }

                if (!this.$refs.grid) {
                    return false;
                }

                const cssColumns = window
                    .getComputedStyle(this.$refs.grid, null)
                    .getPropertyValue('grid-template-columns')
                    .split(' ');
                this.columnCount = cssColumns.length;
                this.columnWidth = cssColumns[0];

                return true;
            });
        },

        getPlaceholderCount(columnCount) {
            if (this.productMobileMedia.length + 3 < columnCount * 2) {
                columnCount *= 2;
            }

            let placeholderCount = columnCount;

            if (this.productMobileMedia.length !== 0) {
                placeholderCount = columnCount - (this.productMobileMedia.length % columnCount);
                if (placeholderCount === columnCount) {
                    return 0;
                }
            }

            return placeholderCount;
        },

        createPlaceholderMedia(mediaItems) {
            return {
                isPlaceholder: true,
                isCover: mediaItems.length === 0,
                media: {
                    isPlaceholder: true,
                    name: '',
                },
                mediaId: mediaItems.length.toString(),
            };
        },

        createMediaAssociation(targetId) {
            if (!this.product.mobileMedia) {
                this.product.mobileMedia = new Shopware.Data.EntityCollection(
                    '/product_mobile_media',
                    'product_mobile_media',
                    Context.api
                );
            }

            const productMedia = this.productMobileMediaRepository.create(Context.api);
            productMedia.productId = this.product.id;
            productMedia.mediaId = targetId;

            if (this.product.mobileMedia.length <= 0) {
                productMedia.position = 0;
                this.product.mobileCoverId = productMedia.id;
            } else {
                productMedia.position = this.product.mobileMedia.length;
            }

            return productMedia;
        },

        async successfulUpload({ targetId }) {
            const existingMedia = this.product.mobileMedia.find((productMedia) => productMedia.mediaId === targetId);

            if (existingMedia) {
                const mediaItem = await this.mediaRepository.get(targetId, Context.api);

                const productMedia = this.createMediaAssociation(targetId);
                productMedia.media = mediaItem;

                const existingMediaWasCover = this.product.mobileCoverId === existingMedia.id;

                this.product.mobileMedia.remove(existingMedia.id);
                this.product.mobileMedia.add(productMedia);

                if (existingMediaWasCover) {
                    this.product.mobileCoverId = productMedia.id;
                }
                return;
            }

            const productMedia = this.createMediaAssociation(targetId);
            this.product.mobileMedia.add(productMedia);
        },

        onUploadFailed(uploadTask) {
            if (!this.product.mobileMedia) {
                return;
            }

            const toRemove = this.product.mobileMedia.find((productMedia) => {
                return productMedia.mediaId === uploadTask.targetId;
            });

            if (toRemove) {
                if (this.product.mobileCoverId === toRemove.id) {
                    this.product.mobileCoverId = null;
                }
                this.product.mobileMedia.remove(toRemove.id);
            }

            this.product.isLoading = false;
        },

        isCover(productMedia) {
            if (!this.product.mobileMedia || this.product.mobileMedia.length === 0 || productMedia.isPlaceholder) {
                return false;
            }

            return productMedia.id === this.product.mobileCoverId;
        },

        removeCover() {
            this.product.mobileCoverId = null;
        },

        isSpatial(productMedia) {
            return productMedia.media?.fileExtension === 'glb' ||
                !!productMedia.media?.url?.endsWith('.glb');
        },

        isArReady(productMedia) {
            return productMedia.media?.config?.spatial?.arReady ?? this.globalIsArReady;
        },

        removeFile(productMedia) {
            if (!this.product.mobileMedia) {
                return;
            }

            if (this.product.mobileCoverId === productMedia.id) {
                this.product.mobileCoverId = null;
            }

            this.product.mobileMedia.remove(productMedia.id);

            if (this.product.mobileCoverId === null && this.product.mobileMedia.length > 0) {
                this.product.mobileCoverId = this.product.mobileMedia.first().id;
            }
        },

        markMediaAsCover(productMedia) {
            this.product.mobileCoverId = productMedia.id;

            this.product.mobileMedia.moveItem(productMedia.position, 0);
            this.updateMediaItemPositions();
        },

        onDropMedia(dragData) {
            if (!this.product.mobileMedia) {
                this.product.mobileMedia = new Shopware.Data.EntityCollection(
                    '/product_mobile_media',
                    'product_mobile_media',
                    Context.api
                );
            }

            if (this.product.mobileMedia.find((productMedia) => productMedia.mediaId === dragData.id)) {
                return;
            }

            const productMedia = this.createMediaAssociation(dragData.mediaItem.id);

            if (this.product.mobileMedia.length === 0) {
                productMedia.position = 0;
                this.product.mobileCoverId = productMedia.id;
            }

            this.product.mobileMedia.add(productMedia);
        },

        onMediaItemDragSort(dragData, dropData, validDrop) {
            if (
                validDrop !== true ||
                (dragData.id === this.product.mobileCoverId && dragData.position === 0) ||
                (dropData.id === this.product.mobileCoverId && dropData.position === 0)
            ) {
                return;
            }

            this.product.mobileMedia.moveItem(dragData.position, dropData.position);
            this.updateMediaItemPositions();
        },

        updateMediaItemPositions() {
            this.productMobileMedia.forEach((medium, index) => {
                medium.position = index;
            });
        },
    },
});