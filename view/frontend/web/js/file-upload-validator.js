/**
 * Vendor Return Request Module
 *
 * @author    Abhimanyu Kumar Gupta <abhimanyukumargupta@gmail.com>
 * @link      https://www.linkedin.com/in/aaabhimanyu/
 */
define([
    'jquery',
    'mage/translate'
], function ($, $t) {
    'use strict';

    $.widget('vendor.fileUploadValidator', {
        options: {
            maxFileSize: 2, // MB
            allowedExtensions: ['jpg', 'jpeg', 'png', 'gif']
        },

        /**
         * Initialize widget
         */
        _create: function () {
            this.element.on('submit', $.proxy(this._validateFile, this));
        },

        /**
         * Validate file before form submission
         *
         * @param {Object} e - event object
         * @return {Boolean}
         */
        _validateFile: function (e) {
            var fileInput = this.element.find('input[type="file"]');
            var file = fileInput[0].files[0];

            if (!file) {
                return true;
            }

            // Check file extension
            var extension = file.name.split('.').pop().toLowerCase();
            if (this.options.allowedExtensions.indexOf(extension) === -1) {
                alert($t('Invalid file type. Allowed types: ') + this.options.allowedExtensions.join(', '));
                e.preventDefault();
                return false;
            }

            // Check file size
            var fileSizeMB = file.size / 1024 / 1024;
            if (fileSizeMB > this.options.maxFileSize) {
                alert($t('File size exceeds maximum allowed size of ') + this.options.maxFileSize + 'MB');
                e.preventDefault();
                return false;
            }

            return true;
        }
    });

    return $.vendor.fileUploadValidator;
});
