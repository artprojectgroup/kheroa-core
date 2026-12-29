/**
 * WPML language switcher editor preview.
 *
 * The public block is rendered on the server and loads no frontend JavaScript.
 * @since 0.1.0
 */
(function (wp) {
 wp.blocks.registerBlockType('kheroa-core/languages', {
  edit: function () {
   return wp.element.createElement('div', wp.blockEditor.useBlockProps({className: 'kheroa-language-placeholder'}), wp.i18n.__('Languages · WPML', 'kheroa-core'));
  },
  save: function () { return null; }
 });
})(window.wp);
