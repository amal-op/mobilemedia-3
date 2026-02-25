import template from './sw-product-detail-base.html.twig';

const { Component, Context } = Shopware;
Component.override('sw-product-detail-base', {
    template,

    data() {
        return {
            showMobileMediaModal: false,
            childMobileMediaBackup: null,
            childMobileCoverBackup: null,
            preventAutoInheritance: false,
        };
    },

    computed: {
        mobileMediaFormVisible() {
            return (
                !this.loading.product &&
                !this.loading.parentProduct
            );
        },
        productMobileMediaRepository() {
            return this.repositoryFactory.create('product_mobile_media');
        },
    },
    methods: {
        mobileMediaRemoveInheritanceFunction(newValue) {
            if (!this.product.mobileMedia) {
                this.product.mobileMedia = new Shopware.Data.EntityCollection(
                    '/product_mobile_media',
                    'product_mobile_media',
                    Context.api
                );
            }

            const sourceItems =
                (this.childMobileMediaBackup && this.childMobileMediaBackup.length > 0)
                    ? this.childMobileMediaBackup
                    : (Array.isArray(newValue) && newValue.length > 0
                        ? newValue
                        : (this.parentProduct?.mobileMedia || []));

            this.product.mobileMedia.getIds().forEach((mediaId) => {
                this.product.mobileMedia.remove(mediaId);
            });

            if (!sourceItems.length) {
                this.product.mobileCoverId = null;
                this.$refs.productMobileMediaInheritance.forceInheritanceRemove = true;
                return this.product.mobileMedia;
            }

            sourceItems.forEach(({ id, mediaId, position, media: sourceMedia }, index) => {
                const newItem = this.productMobileMediaRepository.create(Context.api);

                Object.assign(newItem, {
                    mediaId,
                    position: typeof position === 'number' ? position : index,
                    productId: this.product.id,
                });
                if (sourceMedia) {
                    newItem.media = sourceMedia;
                }

                const shouldSetCoverFromChild = this.childMobileCoverBackup && mediaId === this.childMobileCoverBackup;
                const shouldSetCoverFromParent = !shouldSetCoverFromChild && this.parentProduct?.mobileCoverId === id;

                if (shouldSetCoverFromChild || shouldSetCoverFromParent) {
                    this.product.mobileCoverId = newItem.id;
                }
                this.product.mobileMedia.add(newItem);
            });

            if (!this.product.mobileCoverId && this.product.mobileMedia.length > 0) {
                this.product.mobileCoverId = this.product.mobileMedia.first().id;
            }

            this.$refs.productMobileMediaInheritance.forceInheritanceRemove = true;

            return this.product.mobileMedia;
        },

        mobileMediaRestoreInheritanceFunction() {
            if (this.product?.mobileMedia?.length) {
                this.childMobileMediaBackup = this.product.mobileMedia.map(item => ({
                    id: item.id,
                    mediaId: item.mediaId,
                    position: item.position,
                    media: item.media,
                }));
                this.childMobileCoverBackup = this.product.mobileCoverId || null;
            } else {
                this.childMobileMediaBackup = null;
                this.childMobileCoverBackup = null;
            }

            this.$refs.productMobileMediaInheritance.forceInheritanceRemove = false;
            this.product.mobileCoverId = null;

            this.product.mobileMedia.getIds().forEach((mediaId) => {
                this.product.mobileMedia.remove(mediaId);
            });

            return this.product.mobileMedia;
        },

        onOpenMobileMediaModal() {
            this.showMobileMediaModal = true;
        },

        onCloseMobileMediaModal() {
            this.showMobileMediaModal = false;
        },

        onAddMobileMedia(media) {

            if (!media || media.length === 0) {
                return;
            }

            if (!this.product.mobileMedia) {
                this.product.mobileMedia = new Shopware.Data.EntityCollection(
                    '/product_mobile_media',
                    'product_mobile_media',
                    Context.api
                );
            }
            media.forEach((item) => {
                this.addMobileMedia(item);
            });
        },

        addMobileMedia(media) {
            const exists = this.product.mobileMedia.some(
                ({ id, mediaId }) => id === media.id || mediaId === media.id
            );

            if (exists) {
                this.createNotificationError({
                    message: this.$tc('sw-product.mediaForm.errorMediaItemDuplicated', { fileName: media.fileName }, 0),
                });
                return;
            }

            const newMedia = this.productMobileMediaRepository.create(Context.api);
            newMedia.mediaId = media.id;
            newMedia.productId = this.product.id;
            newMedia.position = this.product.mobileMedia.length;
            newMedia.media = {
                url: media.url,
                id: media.id,
            };
            if (this.product.mobileMedia.length === 0) {
                newMedia.position = 0;
                this.product.mobileCoverId = newMedia.id;
                this.product.mobileCover = newMedia;
            }
            this.product.mobileMedia.add(newMedia);
        },
    },
});