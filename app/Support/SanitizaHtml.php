<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

/**
 * Limpia el HTML que llega del editor de texto enriquecido del admin antes de
 * guardarlo.
 *
 * La descripción de un producto se guarda como HTML y se pinta con `v-html`
 * tanto en la vista previa del admin como en la ficha pública. Sin filtrar, un
 * `<script>` pegado desde Word (o desde una cuenta de admin comprometida)
 * quedaría almacenado y se ejecutaría en el navegador de cada cliente — XSS
 * persistente. Por eso se sanea **en el servidor**: el frontend nunca es la
 * frontera de seguridad.
 *
 * El criterio es lista blanca: lo que no está permitido, no pasa. Las etiquetas
 * desconocidas se *desenvuelven* (se conserva su texto) en vez de borrarse, para
 * no perder contenido al pegar desde un procesador de texto.
 */
class SanitizaHtml
{
    /** Etiquetas que sobreviven. Todo lo demás se desenvuelve o se borra. */
    private const ETIQUETAS_PERMITIDAS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's',
        'ul', 'ol', 'li', 'h2', 'h3', 'h4', 'blockquote', 'a',
    ];

    /** Etiquetas que se borran **con** su contenido (no sólo se desenvuelven). */
    private const ETIQUETAS_PROHIBIDAS = [
        'script', 'style', 'iframe', 'object', 'embed', 'form', 'input',
        'button', 'select', 'textarea', 'link', 'meta', 'base', 'svg',
    ];

    /** Atributos permitidos por etiqueta. El resto se elimina (incluidos todos los `on*`). */
    private const ATRIBUTOS_PERMITIDOS = [
        'a' => ['href', 'title'],
    ];

    /** Esquemas de URL aceptados en un enlace. Bloquea `javascript:` y `data:`. */
    private const ESQUEMAS_PERMITIDOS = ['http', 'https', 'mailto', 'tel'];

    public function limpiar(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return null;
        }

        $documento = new DOMDocument('1.0', 'UTF-8');
        $anterior = libxml_use_internal_errors(true);

        // El prefijo XML evita que DOMDocument interprete el fragmento como
        // latin-1 y rompa los acentos.
        $documento->loadHTML(
            '<?xml encoding="UTF-8"?><div id="raiz">'.$html.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NOERROR | LIBXML_NOWARNING,
        );

        libxml_clear_errors();
        libxml_use_internal_errors($anterior);

        $raiz = $documento->getElementById('raiz');

        if (! $raiz instanceof DOMElement) {
            return null;
        }

        $this->limpiarHijos($raiz);

        $limpio = '';

        foreach ($raiz->childNodes as $hijo) {
            $limpio .= $documento->saveHTML($hijo);
        }

        $limpio = trim($limpio);

        // Un documento que sólo tenía marcado vacío (`<p><br></p>`) cuenta como vacío.
        return strip_tags($limpio, '<img>') === '' && ! str_contains($limpio, '<img')
            ? null
            : $limpio;
    }

    private function limpiarHijos(DOMNode $nodo): void
    {
        // Se recorre al revés porque desenvolver o borrar un hijo muta la lista viva.
        for ($i = $nodo->childNodes->length - 1; $i >= 0; $i--) {
            $hijo = $nodo->childNodes->item($i);

            if ($hijo instanceof DOMText || $hijo === null) {
                continue;
            }

            if (! $hijo instanceof DOMElement) {
                $nodo->removeChild($hijo); // comentarios, CDATA, instrucciones de proceso

                continue;
            }

            $etiqueta = strtolower($hijo->nodeName);

            if (in_array($etiqueta, self::ETIQUETAS_PROHIBIDAS, true)) {
                $nodo->removeChild($hijo);

                continue;
            }

            $this->limpiarHijos($hijo);

            if (! in_array($etiqueta, self::ETIQUETAS_PERMITIDAS, true)) {
                $this->desenvolver($hijo, $nodo);

                continue;
            }

            $this->limpiarAtributos($hijo, $etiqueta);
        }
    }

    /** Sustituye el elemento por sus hijos: se pierde la etiqueta, no el texto. */
    private function desenvolver(DOMElement $elemento, DOMNode $padre): void
    {
        while ($elemento->firstChild !== null) {
            $padre->insertBefore($elemento->firstChild, $elemento);
        }

        $padre->removeChild($elemento);
    }

    private function limpiarAtributos(DOMElement $elemento, string $etiqueta): void
    {
        $permitidos = self::ATRIBUTOS_PERMITIDOS[$etiqueta] ?? [];

        for ($i = $elemento->attributes->length - 1; $i >= 0; $i--) {
            $atributo = $elemento->attributes->item($i);

            if ($atributo === null) {
                continue;
            }

            if (! in_array(strtolower($atributo->nodeName), $permitidos, true)) {
                $elemento->removeAttribute($atributo->nodeName);
            }
        }

        if ($etiqueta !== 'a') {
            return;
        }

        $href = trim($elemento->getAttribute('href'));

        if ($href === '' || ! $this->esEnlaceSeguro($href)) {
            $elemento->removeAttribute('href');

            return;
        }

        // Un enlace externo abierto en pestaña nueva sin `noopener` deja que la
        // página destino manipule la nuestra vía `window.opener`.
        $elemento->setAttribute('rel', 'noopener noreferrer');
        $elemento->setAttribute('target', '_blank');
    }

    private function esEnlaceSeguro(string $href): bool
    {
        // Enlaces internos relativos: siempre seguros.
        if (str_starts_with($href, '/') || str_starts_with($href, '#')) {
            return true;
        }

        $esquema = strtolower((string) parse_url($href, PHP_URL_SCHEME));

        return in_array($esquema, self::ESQUEMAS_PERMITIDOS, true);
    }
}
