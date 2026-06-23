/**
 * Scripts do Frontend
 *
 * @package GeoIaWp
 * @subpackage Assets
 */

(function($) {
    'use strict';

    /**
     * Classe GeoIaWpFrontend
     */
    const GeoIaWpFrontend = {
        /**
         * Inicializar
         */
        init: function() {
            this.bindEvents();
        },

        /**
         * Vincular eventos
         */
        bindEvents: function() {
            // Implementar eventos do frontend
        }
    };

    /**
     * Inicializar ao carregar o documento
     */
    $(document).ready(function() {
        GeoIaWpFrontend.init();
    });

})(jQuery);
