# Kheroa Core

Contributors: artprojectgroup

Tags: blocks, contact form, tabs, icons, wpml

Requires at least: 6.6

Tested up to: 7.2

Requires PHP: 8.1

Stable tag: 0.1.0

License: GPL-2.0-or-later

License URI: https://www.gnu.org/licenses/gpl-2.0.html

Bloques de contenido, formulario de contacto y herramientas de diseño que se quedan en la web aunque cambie el tema.

## Description

**Kheroa Core** guarda en un plugin lo que no debería depender del tema. También es la base de los conversores Kheroa Bridge, que pasan una web de un maquetador a bloques.

### Características

* 22 bloques de contenido: pestañas, tarjeta giratoria, cuenta atrás, contador, barra de progreso, antes y después, puntos sobre imagen, ventana emergente, gráfico, valoración con estrellas, texto en trazado, separador con forma, botones de compartir, índice de contenidos, progreso de lectura, contador de visitas, noticias en movimiento, animación Lottie, formulario de cuenta, zona de widgets, migas de pan e icono.
* Cada bloque carga sus estilos y scripts solo en las páginas donde se usa.
* Iconos en SVG dentro de la página, con Font Awesome Free incluido y sin fuentes de iconos.
* Formato de texto «Tooltip» y estilo «Carrusel» para el bloque Galería, con flechas opcionales que también sirven en grupos, listas de entradas y listas de productos.
* Formulario con un bloque por campo, envío por correo, protección contra spam y Turnstile opcional.
* Enlaces de idioma para WPML.
* Ajustes de identidad del sitio y habilidades de diseño para agentes de IA.
* Las webs convertidas conservan los iconos, colores, fuentes, tipos de contenido y CSS de página de su maquetador anterior sin necesitar ni el maquetador ni el conversor.
* Motor y pantalla de conversión comunes a los conversores, que se cargan solo mientras hay uno activo.

## Changelog

### 0.1.0
* Primera versión: formulario, enlaces de idioma de WPML, identidad y habilidades de diseño.
* 22 bloques de contenido, el formato «Tooltip» y el estilo «Carrusel», que hasta ahora formaban parte de Kheroa Bridge for Avada.
* El diseño de las webs convertidas (iconos, colores, fuentes, tipos de contenido y CSS de página) se conserva sin el conversor.
* Motor de conversión para los conversores Kheroa Bridge.
* Los estilos globales importados o cambiados desde WP-CLI ya se aplican a la web.
* Los iconos conservan su tamaño junto a textos largos.
* Flechas opcionales en los carruseles de galerías, grupos, entradas y productos.
* Pantalla para convertir desde el escritorio con los conversores Kheroa Bridge.
* Con varios conversores activos, WP-CLI nombra las fuentes según el maquetador correcto.
* Aviso cuando una fuente de Google no se descarga entera; la siguiente importación la completa.

## Créditos

Iconos: Font Awesome Free 5.15.3 y 6, de Fonticons, Inc., CC BY 4.0 (https://fontawesome.com/license/free).
