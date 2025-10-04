/**
 * Vendor Return Request Module
 *
 * @author    Abhimanyu Kumar Gupta <abhimanyukumargupta@gmail.com>
 * @link      https://www.linkedin.com/in/aaabhimanyu/
 */
define(
    [
    'jquery',
    'underscore',
    'jquery/ui',
    'Magento_Ui/js/modal/modal',
    'mage/translate'
    ], function ($, _) {
        'use strict';

        $.widget(
            'mage.popup', $.mage.modal, {
                options: {
                    responsive: true,
                    innerScroll: true,
                    type: 'slide',
                    modalClass: 'confirm',
                    title: '',
                    focus: '.action-accept',
                    actions: {

                        /**
                         * Callback always - called on all actions.
                         */
                        always: function () {},

                        /**
                         * Callback cancel.
                         */
                        cancel: function () {}
                    },
                    buttons: [{
                        text: $.mage.__('Cancel'),
                        class: 'action-secondary action-dismiss',

                        /**
                         * Click handler.
                         */
                        click: function (event) {
                            this.closeModal(event);
                        }
                    }]
                },

                /**
                 * Create widget.
                 */
                _create: function () {
                    this._super();
                    this.modal.find(this.options.modalCloseBtn).off().on('click', _.bind(this.closeModal, this));
                    this.openModal();
                },

                /**
                 * Remove modal window.
                 */
                _remove: function () {
                    this.modal.remove();
                },

                /**
                 * Open modal window.
                 */
                openModal: function () {
                    return this._super();
                },

                /**
                 * Close modal window.
                 */
                closeModal: function (event, result) {
                    result = result || false;

                    if (result) {
                        this.options.actions.confirm(event);
                    } else {
                        this.options.actions.cancel(event);
                    }
                    this.options.actions.always(event);
                    this.element.bind('confirmclosed', _.bind(this._remove, this));

                    return this._super();
                }
            }
        );

        return function (config) {
            return $('<div></div>').html(config.content).popup(config);
        };
    }
);
