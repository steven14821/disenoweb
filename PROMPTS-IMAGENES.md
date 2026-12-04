# Prompts para las imágenes de Nodo Store

Estilo único para **todas** las imágenes: fotografía de producto editorial premium, estética Apple, **estrictamente monocroma** (negro, blanco y grises), sin azul ni violeta, iluminación suave y direccional, sombras limpias, composición minimalista, enfoque nítido, materiales mate.

Añade este sufijo al final de **cada prompt**:

> Fotografía de producto editorial premium, estética Apple, monocroma en negro/blanco/grises, iluminación suave desde arriba, sombras limpias, fondo liso, composición minimalista, enfoque nítido, texturas realistas, sin texto, sin logotipos, sin marcas, sin marcas de agua, sin luces RGB, sin personas salvo cuando se indique.

**Prompt negativo:** `color, azul, morado, violeta, cian, RGB, neon, texto, tipografía, logo, marca, watermark, persona, rostro, desenfocado, ruido, saturación`

**Ajustes recomendados:** `1200x900 px` (o `1600x1200`), JPG calidad 80-85. En Midjourney añade `--ar 4:3 --style raw --v 6 --q 2`. En DALL·E usa el prompt en lenguaje natural sin los parámetros.

---

## 1. `img/portada.jpg` — fondo del hero (opcional)

> Minimalist desk setup photographed from directly above, matte black desk surface, a wireless mouse, a compact keyboard and over-ear headphones arranged in perfect symmetry, one soft light source from a window, long clean shadows, no visible cables, empty dark screen, generous negative space in the center for a headline.

## 2. `img/hero-1.jpg` — objeto decorativo claro

> Close-up three-quarter view of a matte black wireless mouse resting on a dark stone slab, subtle rim light on the edges, crisp silhouette, deep soft shadow, luxury editorial still life.

## 3. `img/hero-2.jpg` — objeto decorativo oscuro

> Compact mechanical keyboard and over-ear headphones hovering just above a charcoal surface, dramatic but soft shadow beneath, precise geometry, matte finishes, high-end product photography.

## 4. `img/mouse.jpg` — Mouse inalámbrico

> Wireless ergonomic mouse in matte black, centered on a seamless light gray studio background, three-quarter angle, soft natural shadow underneath, clean negative space around the product.

## 5. `img/teclado.jpg` — Teclado

> Compact low-profile mechanical keyboard, matte dark keycaps with no visible legends, on a uniform charcoal background, top-down angle, precise edges, minimal and elegant.

## 6. `img/paquete.jpg` — Paquete completo

> Curated tech kit neatly arranged: wireless mouse, compact keyboard and over-ear headphones beside a minimal matte black box without printed text, dark seamless background, soft directional light.

## 7. `img/audifonos.jpg` — Audífonos

> Over-ear headphones in matte black, side profile, floating against a clean white seamless background, soft diffused light, refined silhouette, subtle contact shadow.

## 8. `img/servicio.jpg` — Configuración guiada

> A pair of hands adjusting a minimal desk setup, only the hands visible, matte black accessories, dark charcoal background, calm editorial composition, no face, no logos.

## 9. `img/garantia.jpg` — Garantía

> Minimal matte black box with a subtly embossed checkmark, no letters or labels, clean white background, soft shadow to the right, understated premium mood.

## 10. `img/envios.jpg` — Envíos

> Plain matte black shipping box, no labels, no tape logos, photographed from above on a white surface, clean geometric shadow, minimalist e-commerce still life.

## 11. `img/soporte.jpg` — Soporte

> Close-up of a hand holding a matte black wireless mouse over a dark desk, calm minimal composition, soft window light, no face, no branding.

---

## Cómo colocarlas

1. Guarda los JPG con los nombres exactos dentro de `img/`.
2. En `index.html`, reemplaza cada bloque de placeholder por el `<img>`, por ejemplo:

```html
<img src="img/mouse.jpg" class="img-fluid mx-auto d-block" alt="Mouse inalámbrico" style="width:80%;">
```

3. Para el fondo opcional, descomenta el bloque `background-image: url("img/portada.jpg");` en la regla `.seccion-cover`.
4. Recuerda copiar también `index.html` a `D:\xampp\htdocs\pagina-web\` si estás viendo la versión de Apache.
