# Facilo Mostrador for WooCommerce

**Más información:** https://facilo.es/proyectos/mostrador/

**Qué es:** un plugin gratuito de WordPress que deja tu tienda WooCommerce lista para vender en España: botón de desistimiento ("Desistir del contrato aquí"), NIF en el checkout, botón "Pedido con obligación de pago", "IVA incluido", precio por kilo o litro, alérgenos y los tipos de IVA españoles.\
**Para quién:** tiendas online en España que venden con WooCommerce, sin necesidad de saber programar.\
**Cómo se usa:** 1) descarga el zip, 2) súbelo en WordPress y actívalo, 3) sigue el asistente de cinco minutos y mira en **Mostrador → Revisión** qué te falta.

👉 **[Descargar mostrador.zip](https://github.com/Facilo-es/mostrador/releases/latest/download/mostrador.zip)** (última versión, gratis)

Mostrador no crea facturas ni es asesoría legal o fiscal: sigues usando tu programa de facturación.

## Así se ve

![Asistente de configuración, paso de impuestos](docs/1-asistente-impuestos.png)
*El asistente activa los impuestos y crea los tipos de IVA de España, y te enseña cómo queda tu tienda mientras eliges.*

![Ficha de producto con precio por kilo, IVA incluido y plazo de entrega](docs/2-ficha-producto.png)
*En la ficha, el cliente ve el precio por kilo, "IVA incluido", "Envío no incluido" y cuándo le llega el pedido.*

![Checkout con campo NIF y botón Pedido con obligación de pago](docs/3-checkout-nif.png)
*En el checkout, el cliente escribe su NIF, NIE o CIF para su factura, y el botón dice "Pedido con obligación de pago".*

![Pestaña de información alimentaria con alérgenos](docs/4-alergenos.png)
*Para alimentación: ingredientes, los 14 alérgenos con iconos e información nutricional en su propia pestaña.*

![Revisión de la tienda con lo que está listo y lo que falta](docs/5-revision-tienda.png)
*La revisión te dice qué está listo y qué falta, y el botón "Arreglar" te lleva a corregirlo.*

## Botón de desistimiento para WooCommerce

Desde el 25 de enero de 2027, las tiendas que venden por internet a consumidores en España tienen que ofrecer una función para desistir en línea (artículo 106 bis de la ley de consumidores, añadido por el Real Decreto-ley 44/2026). Mostrador la añade en la versión gratuita:

![Segundo paso del desistimiento con el botón Confirmar desistimiento](docs/6-desistimiento.png)

1. Un enlace, **"Desistir del contrato aquí"**, al pie de todas las páginas y en cada pedido: en la cuenta del cliente, en la página de pedido recibido y en el correo del pedido. También para quien compra sin cuenta.
2. Un formulario corto: nombre, pedido y email para la confirmación.
3. Un segundo paso con el botón **"Confirmar desistimiento"**.
4. Un acuse de recibo por email al momento, con el contenido, la fecha y la hora.
5. Un registro en el pedido y un aviso para ti. Nunca reembolsa ni cancela nada por su cuenta.

Puedes marcar los productos sin derecho de desistimiento (a medida, perecederos…). Si ya tienes otro plugin de desistimiento activo, Mostrador deja el suyo apagado. Si actualizas desde una versión anterior, actívalo en **Mostrador → Ajustes → Emails**.

## Lo que gana tu tienda

- **Facturas sin errores:** el cliente escribe su NIF, NIE o CIF en el checkout y se comprueba al momento. Nada que corregir después.
- **Un botón de compra claro:** "Pedido con obligación de pago", como pide la ley, para que nadie diga que no sabía que pagaba.
- **Precios que generan confianza:** "IVA incluido", gastos de envío y precio por kilo o por litro junto al precio.
- **Menos dudas antes de comprar:** plazo de entrega por producto, fabricante y advertencias (GPSR) y los 14 alérgenos en una pestaña, con filtro "Sin gluten" o "Sin leche".
- **Correos completos sin tocar plantillas:** tus condiciones y el formulario de desistimiento en el primer correo del pedido.
- **Los tipos de IVA de España creados por ti,** con Canarias, Ceuta y Melilla sin IVA.
- **Una revisión de la tienda** que te dice qué falta y te lleva a arreglarlo.

En español, y también en alemán, francés, italiano, portugués, neerlandés y polaco. La versión gratuita no se conecta a ningún servicio externo.

## Descarga e instalación

1. Descarga **[mostrador.zip](https://github.com/Facilo-es/mostrador/releases/latest/download/mostrador.zip)** (última versión).
2. En WordPress, ve a **Plugins → Añadir nuevo → Subir plugin**, elige el zip y actívalo. Necesitas WooCommerce activo.
3. Se abre el asistente: elige dónde está tu tienda, tus impuestos, tu checkout, tus productos y tus correos. Después, **Mostrador → Revisión** te dice qué falta.

**Actualizaciones:** lo más cómodo es instalarlo desde [WordPress.org](https://wordpress.org/plugins/facilo-mostrador/) (**Plugins → Añadir nuevo**, busca "Facilo Mostrador"): las versiones nuevas te llegan en **Escritorio → Actualizaciones**. El zip de aquí es el mismo plugin con las siete traducciones dentro; se actualiza subiendo el zip nuevo de [Releases](https://github.com/Facilo-es/mostrador/releases) igual que la primera vez. Si instalaste la 1.0.0 desde aquí, su carpeta se llamaba `mostrador`; la nueva se llama `facilo-mostrador`: desactiva la antigua, activa la nueva y borra la antigua. Tus ajustes se quedan.

## Preguntas frecuentes

**¿Los precios de Pro (49 € y 99 €) llevan el IVA incluido?**
No. Son precios sin IVA: al pagar se suma el IVA que corresponda. En España, con el 21 %, son 59,29 € y 119,79 € al año.

**¿El NIF se comprueba en algún registro oficial?**
No. La versión gratuita comprueba el formato y la letra o el dígito de control del NIF, NIE o CIF, dentro de tu propia web y sin conectarse a ningún servicio. No consulta a Hacienda, así que un NIF bien escrito pero que no existe pasaría. Pro, además, comprueba el NIF-IVA de empresas de otros países de la UE en VIES, el servicio oficial de la Comisión Europea que consulta los registros de cada país.

**¿Qué versiones necesito?**
WordPress 6.6 o superior (probado hasta la 7.1), WooCommerce 9.0 o superior (probado hasta la 11.2) y PHP 7.4 o superior. Funciona con el checkout clásico y con el de bloques, y con el almacenamiento de pedidos de alto rendimiento (HPOS).

**¿Choca con mi plugin de facturación o con otros plugins del checkout?**
Mostrador no crea ni numera facturas, así que no compite con tu plugin de facturación. Los impuestos que crea son impuestos normales de WooCommerce y el NIF se guarda en el pedido (campo `_billing_nif`), donde tu programa de facturación puede leerlos. Si ya usas el plugin WC APG NIF, Mostrador lo detecta y no añade un segundo campo NIF.

## Mostrador Pro: para tiendas que venden a empresas

Recargo de equivalencia automático para clientes minoristas, retención de IRPF en ventas a empresas y profesionales, comprobación del NIF-IVA europeo para vender sin IVA a empresas de la UE, edición masiva e importación CSV, resumen trimestral para tu gestoría, métricas de producto y seis estilos con tus colores.

**49 € al año para una tienda, 99 € al año para diez, más IVA.** 14 días de garantía de devolución.

👉 **[Comprar Mostrador Pro](https://checkout.freemius.com/plugin/44922/plan/79190/)**

## Importante

Mostrador es una herramienta, no asesoría legal ni fiscal: cada tienda sigue siendo responsable de sus textos e impuestos. Mostrador no emite facturas ni las numera; sigue usando tu programa de facturación.

**Quién lo hace:** Facilo, un pequeño estudio de Andalucía · support@facilo.es · [facilo.es](https://facilo.es) · Licencia GPLv2 o posterior.
