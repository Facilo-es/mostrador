=== Facilo Mostrador for WooCommerce ===
Contributors: facilo
Tags: desistimiento, botón de desistimiento, nif, iva, precio por unidad
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 7.4
Requires Plugins: woocommerce
Stable tag: 1.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Botón de desistimiento ("Desistir del contrato aquí"), NIF, IVA, order button and price per kilo for WooCommerce shops in Spain.

== Description ==

**From 25 January 2027, shops that sell online to consumers in Spain must offer an online withdrawal function** ("botón de desistimiento", article 106 bis of the consumer law, added by Real Decreto-ley 44/2026). Mostrador adds it with the Spanish wording of that article, "Desistir del contrato aquí" and "Confirmar desistimiento", together with the other things a shop in Spain has to show: NIF/NIE/CIF field, order button wording, unit prices, delivery times, GPSR and food information.

**Sell in Spain without patches.** Mostrador brings together, in one plugin, what a Spanish shop has to show and calculate and WooCommerce doesn't include: your customer's NIF, an order button that makes clear the order must be paid, the price per kilo or per litre, delivery times, product safety and allergens. A wizard gets it ready in five minutes.

= The withdrawal button (botón de desistimiento) =

1. A link, "Desistir del contrato aquí", at the foot of every page and on each order: in the customer's account, on the order received page and in the order email. Guests can use it too, without an account.
2. A short form that asks only for the name, the order and the email for the confirmation.
3. A second step where the customer checks the details and presses "Confirmar desistimiento".
4. An email receipt sent at once, with what the customer wrote, the date and the time.
5. A record on the order and an email to you. Mostrador never refunds, cancels or changes an order by itself: you decide what comes next.

You can mark the products that have no right of withdrawal, such as made-to-order or perishable goods, and the shopper sees the reason on the product page. If another withdrawal plugin is active, Mostrador's stays off, so your shop never shows two buttons.

= What you gain =

* Returns that start in writing, with the order, date and time on record, instead of loose emails and calls.
* Customers who ask for an invoice with their NIF, NIE or CIF already typed in and checked, with no mistakes to fix later.
* An order button with the wording the law asks for ("Pedido con obligación de pago").
* Clear prices: "IVA incluido", shipping costs and the price per unit next to the price.
* Your conditions and the withdrawal form in the order email, without touching templates.
* Manufacturer, warnings (GPSR) and the 14 allergens in a product tab, and a "Sin gluten" or "Sin leche" filter for your customers.
* Spain's IVA rates created for you, with Canarias, Ceuta and Melilla without IVA.
* A shop check that tells you what's missing and takes you to fix it.

= Everything in the free version =

* Online withdrawal function: link, two-step form, email receipt and a record on the order. For guest and customer orders. It also comes as a block and as the shortcode `[mostrador_withdrawal]`.
* NIF, NIE and CIF field at checkout, checked as the customer types: optional, required, or required for companies. Works with the classic checkout and the block checkout.
* Order button text: "Pedido con obligación de pago", "Comprar y pagar", "Confirmar pedido y pagar" or your own.
* Price per unit (per kilo, litre, metre…) from the product's weight or your own quantity.
* "IVA incluido" and shipping notes next to the price, on product pages and lists.
* Delivery time ("plazo de entrega") per product, per variation or for the whole shop, with a separate time for backorders.
* Product safety (GPSR): manufacturer, EU responsible person, warnings and an image, in a product tab.
* Food information: ingredients with allergens in bold, the 14 allergens ("alérgenos"), nutrition table, with an allergen filter widget and block.
* Your terms, withdrawal information and form (Annex B) in the first order email.
* Digital content consent at checkout, kept with the order.
* IVA rates (21 %, 10 %, 4 % and 0 %), prices with IVA included, and zero IVA for Canarias, Ceuta and Melilla.
* Two styles for the product information, matched to your theme.
* A shop check with what's ready and what to review.

= Mostrador Pro =

For shops that sell to other businesses or have many products: automatic recargo de equivalencia for retailer customers, IRPF withholding on sales to companies and professionals, EU VAT number checks to sell without IVA to EU businesses, bulk editing and CSV import, a quarterly summary for your accountant, product metrics and six styles with your colours. 49 € a year for one shop.

= Important =

Mostrador is a tool: it is not legal or tax advice, and each shop remains responsible for its texts and its taxes. Mostrador issues no invoices, numbers nothing and keeps no invoice records, so keep using your invoicing program or plugin; it will show the NIF and taxes of the order.

= Languages =

The plugin's screens come in Spanish: with WordPress in Spanish, the wizard, the settings, the withdrawal function, its emails and everything your customers see show in Spanish from the first minute. WordPress in Catalan, Galician or Basque shows them in Spanish too, and any other language in English.

= Your data =

Withdrawal statements (name, order, email, date and time) are stored only in your shop. They can be exported and erased with the WordPress privacy tools. The NIF is stored only in your shop, with the order and the customer's account, and it can be exported and erased with the WordPress privacy tools. The free version connects to no outside service.

== Installation ==

1. Install and activate WooCommerce.
2. Install Mostrador from Plugins > Add New, or upload the zip, and activate it.
3. The setup wizard opens. Choose where your shop is, your taxes, your checkout, your products and your emails. You can skip any step and change it later in Mostrador > Settings.
4. Open Mostrador > Shop check to see what's still missing.

== Frequently Asked Questions ==

= How do I turn on the withdrawal button? =

In a new shop, the setup wizard offers it already ticked. If you are updating from an earlier version, go to Mostrador > Settings > Emails and turn it on: it stays off until you do. Mostrador creates the page for you. If you use a cache plugin, clear the cache afterwards.

= What does the link say? =

"Desistir del contrato aquí", and the button of the second step says only "Confirmar desistimiento". Both follow the wording of article 106 bis.

= Does it refund the order? =

No. It records the withdrawal, sends the receipt to the customer and tells you. You accept the return and refund the order as always.

= Can guests use it? =

Yes. They type their name, order number and email. If the details don't match an order, the customer still gets the receipt and you see the statement marked for review.

= What about products with no right of withdrawal? =

Mark them in the product's Mostrador tab and choose the reason. The product page says so. The order link hides only when nothing in the order can be withdrawn from. If a customer sends a withdrawal anyway, it is recorded and you decide.

= I already use another withdrawal plugin =

Mostrador detects the main ones and keeps its own function off.

= Does it create invoices? =

No. Mostrador doesn't create or number invoices. Your invoicing plugin will show the order's NIF and taxes.

= Does it work with the block checkout? =

Yes, with the classic checkout and the block checkout.

= What if I already use WC APG NIF? =

Mostrador detects it and leaves your field as it is.

= Does it work in the Canary Islands? =

Yes, except for the IGIC rates, which it doesn't create. The same goes for IPSI in Ceuta and Melilla.

= Will it change the tax rates I already have? =

No. If you already have rates for Spain, Mostrador only offers to add the ones that are missing. It never edits or deletes yours.

= Does it work with my theme? =

It is tested with Storefront, Astra, GeneratePress, Kadence, OceanWP, Hello Elementor and Twenty Twenty-Five, on phones and computers.

= What happens if I uninstall it? =

Your settings stay unless you tick "Delete all Mostrador data when uninstalling". The NIF and other details saved with orders and products always stay, because your invoices and records may rely on them.

= How much is Pro? =

49 € a year for one shop, or 99 € a year for up to 10 shops. Taxes extra where they apply. You can ask for a refund within 14 days.

== Screenshots ==

1. The withdrawal button: the customer confirms with "Confirmar desistimiento".
2. Product page with price per unit, "IVA incluido" and the delivery time.
3. Food tab with ingredients and allergens.
4. Checkout with the NIF field and the order button.
5. Your conditions in the order email.
6. The shop check.
7. Setup wizard, taxes step.

== Changelog ==

= 1.1.1 =
* New: the plugin's screens come in Spanish. With WordPress in Spanish, the wizard, the settings and the shop check now show in Spanish too, with nothing to install.
* Improved: the "Buy Pro" checkout opens in your browser's language.
* Fixed: after changing whether prices are entered with IVA, products with variations could keep showing the old price and price per unit. They now update straight away.

= 1.1.0 =
* New: online withdrawal function for shops in Spain ("Desistir del contrato aquí"), with a two-step form, an email receipt with date and time, and a record on the order. Works for guests and customers, and never refunds by itself. Updating shops turn it on in Mostrador > Settings > Emails.
* New: mark products with no right of withdrawal and show the reason on the product page.
* New: the order email says where the withdrawal function is.
* Improved: in shops in Spanish, the order button, price notes, conditions and withdrawal form show in Spanish without a language pack.

= 1.0.2 =
* Fixed: the shop check said Spain had no rule yet on the online withdrawal button. It does: from 25 January 2027, shops that sell online to consumers in Spain must offer one (consumer law, article 106 bis). The check now says so, and asks you to review it when no known withdrawal plugin is active.
* The shop check recognises 16 more withdrawal plugins.

= 1.0.1 =
* The "Buy Pro" button in the Pro tab now opens the Mostrador Pro checkout.

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.1.1 =
The plugin's screens now come in Spanish, and prices of products with variations update as soon as you change how prices are entered. Your settings stay as they are.

= 1.1.0 =
Adds the online withdrawal function that shops in Spain need from 25 January 2027. Turn it on in Mostrador > Settings > Emails.

= 1.0.2 =
The shop check now gives Spain's real rule and date for the online withdrawal button: 25 January 2027.

= 1.0.1 =
The "Buy Pro" button now opens the Pro checkout.

= 1.0.0 =
First release.
