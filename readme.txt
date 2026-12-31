=== Blokbay Crypto Payments for Easy Digital Downloads – Decentralized USDT & USDC ===
Contributors: blokbay
Tags: crypto payments, bitcoin, usdt, usdc, easy digital downloads
Requires at least: 6.7
Tested up to: 7.2
Requires PHP: 7.4
Requires Plugins: easy-digital-downloads
Stable tag: 1.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Decentralized Crypto Payment Gateway for Easy Digital Downloads: USDT, USDC, ETH, BTC and SOL straight to your wallet. 1% fee.

== Description ==

Decentralized Crypto Payment Gateway. Blokbay adds a "Pay with crypto" method to your Easy Digital Downloads checkout. Your customer pays on a Blokbay payment page with your store name and logo, then returns to your store. On that page the customer chooses the coin and the network (and can change them before paying), then pays from a connected wallet, or by address and QR code from any wallet or exchange. The order is completed, and the files become available, when the signed confirmation (webhook) arrives.

Video: installation and a first payment, step by step.

https://www.youtube.com/watch?v=3tNqSRJ-TzY

= Funds go directly to your wallet =

Blokbay never holds your money. When the buyer pays from a connected wallet, each payment is split in the same transaction (by a public smart contract on the EVM networks): you receive your share in your own wallet the moment the buyer pays. When the buyer pays by address and QR code, they make two exact transfers, one of them to your address (Bitcoin always works this way). On Base, orders from 10 USD can also be paid with a single transfer to a one-time payment address: a public contract with no owner and no withdrawal function, which forwards your share to your wallet. There is no balance on our side, so there are no funds to be held, frozen or released later.

= Simple pricing =

* 1% of each payment, withheld automatically: you receive 99%.
* No monthly fee, no setup fee, no fixed cost per transaction.
* The buyer pays the network fee of their own transfer.

= Coins and networks =

* USDT and USDC on Ethereum, BNB Smart Chain (BSC), Arbitrum, Polygon and Solana.
* USDC on Base.
* ETH on Ethereum, Base and Arbitrum.
* SOL on Solana.
* Bitcoin (BTC), for orders from the equivalent of 100 USD.
* Payment from a connected wallet (browser or phone), or by address and QR code from any wallet or exchange.

= Made for digital products =

Ebooks, software, licenses, courses, music, templates: the customer pays in crypto and receives the download links as soon as the payment is confirmed, with the usual Easy Digital Downloads receipt and emails. Blockchain transfers cannot be reversed by the payer, so there are no chargebacks. Refunds, when you decide to give one, are sent by you from your wallet.

= Start right away =

Open your Blokbay account with your email, add your wallet address, create your keys and paste them in Easy Digital Downloads. No paperwork and no documents to send.

= Optional: a private chat button =

Give your customers a private way to write to you: turn on the chat button in Settings > Blokbay Chat, write your @nickname and a button on your store opens an end-to-end encrypted chat with you on [Blokbay Chat](https://chat.blokbay.com/). You and your customers sign in with a crypto wallet such as MetaMask: no password, no email, no phone number. The button is off by default, it is a plain link and it never appears on the cart and checkout pages. Your customers can also send you USDC or USDT in the chat; the fee is 1% and is paid by the person who receives.

= Features =

* Signed webhooks (HMAC SHA-256 with a 5 minute tolerance), checked in constant time; the order amount and currency are checked before the order is completed.
* If the webhook is late, the confirmation page asks the Blokbay API for the payment status.
* An expired payment marks the pending order as failed; a payment that arrives after expiry still completes the order, because the funds are already in your wallet.
* Idempotent payment creation: a repeated checkout for the same order and amount reuses the same payment.
* Works next to the other Blokbay plugins (for example the WooCommerce one) on the same site.

= Requirements =

* Easy Digital Downloads 3.x.
* Store currency: USD, EUR, GBP, CHF, JPY, CAD, AUD, SGD, HKD or AED. The buyer pays in crypto at the current exchange rate.
* A Blokbay account (free) and a wallet address for each coin you want to accept: an EVM address (USDT, USDC and ETH), a Solana address (USDT, USDC and SOL on Solana) and a Bitcoin address.

You remain the seller: you are responsible for your store, your products and your obligations towards your customers, including taxes and invoices.

== External services ==

This plugin connects to the Blokbay payments service (https://blokbay.com), which is needed to create and confirm crypto payments. Nothing is sent until a customer chooses "Pay with crypto" at checkout, or until an administrator presses one of the buttons of the settings page described below.

What is sent and when:

* Opening the plugin settings page sends nothing. In the admin area the plugin contacts Blokbay only when an administrator presses one of the buttons below.
* "Connect with Blokbay" (button in the settings): the plugin first asks `https://blokbay.com/api/v1/connect/status` whether the one-click connection is available (no store or user data is sent; the answer is cached for up to 6 hours). The browser is then sent to `https://blokbay.com/connect` with the address of the store, the address to come back to, the webhook address of the store, the platform name ("edd"), the language of the administrator, a random state and a code challenge. After the administrator confirms on blokbay.com, the plugin sends the one-time code and its code verifier to `https://blokbay.com/api/v1/connect/token` and receives the API keys of the account, which it saves in the plugin settings.
* "Start with just a wallet" (Activate button): the plugin sends to `https://blokbay.com/api/v1/connect/express` the address of the store, its webhook address, the platform name, the language, and the email and wallet address typed in the form. Blokbay creates an account for that email and answers with the API keys.
* "Check connection" (button in the Status panel of the settings; it also runs once right after a successful "Connect with Blokbay" or "Activate"): the plugin asks `https://blokbay.com/api/v1/connect/status` (no data is sent) and `https://blokbay.com/api/v1/account` with your secret key. Blokbay answers with yes/no flags (wallet set, webhook set and its host name), the coins the account can receive and the amount and date of the last payment received. No customer data is sent. The answer is kept for one day to show the panel.
* When the customer places an order with this method, the plugin sends to `https://blokbay.com/api/v1/payments`, with your secret key: the order total in the store currency, the currency, the order id (as reference), a description ("Order 123"), the email of the customer, the address of the confirmation page (it contains the order id and the receipt hash of the order) and the address of the failed transaction page, and an `Idempotency-Key` header built from the order id, the purchase key and the amount, so that a repeated checkout reuses the same payment. The customer is then redirected to the Blokbay payment page `https://blokbay.com/pay/<payment id>`.
* When the customer returns to the confirmation page and the order is not yet complete, the plugin asks `https://blokbay.com/api/v1/payments/<payment id>` for the payment status (no customer data is sent).
* Blokbay sends signed webhook requests to your store (`https://your-store/?edd-listener=blokbay`) when a payment is paid or expires. The plugin only reads them.

Blokbay Chat (https://chat.blokbay.com), only if you turn on the optional chat button:

* The chat button is off by default. When you turn it on in Settings > Blokbay Chat, the plugin puts on your site a link to `https://chat.blokbay.com/@your-nickname`. Blokbay Chat is a messaging service operated by Blokbay, the author of this plugin.
* The plugin itself sends no data to Blokbay Chat, neither from your site nor from your dashboard: no remote request, no script, font, image or iframe from outside, no cookie. It cannot check whether a nickname exists.
* When someone clicks the button, or a link to the chat in the settings page, their browser opens chat.blokbay.com in a new tab, as with any other link. The address contains your nickname and nothing about the visitor, the page or the product, and the button asks the browser not to tell the chat which page the visitor came from. From then on the visitor is using Blokbay Chat, under its own terms.
* Terms of use of Blokbay Chat: https://chat.blokbay.com/terms
* What Blokbay Chat stores and for how long: https://chat.blokbay.com/what-we-store

No data is sent to any other service, and the plugin does not collect usage statistics.

Terms and privacy of the Blokbay payments service:

* Terms of service: https://blokbay.com/terms
* Privacy policy: https://blokbay.com/privacy
* API documentation: https://blokbay.com/docs/api

== Installation ==

1. Install the plugin from Plugins > Add New (search "Blokbay"), or upload the zip in Plugins > Add New > Upload plugin, then activate it. Easy Digital Downloads must be active.
2. Open your Blokbay dashboard at https://blokbay.com/dashboard/gateway ("Payments on your site"): add your wallet addresses, create the secret key (shown only once) and copy the public key and the webhook signing secret.
3. In Downloads > Settings > Payments > Crypto (Blokbay): paste the secret key, the public key and the webhook signing secret and save.
4. In Downloads > Settings > Payments > General: enable "Crypto (Blokbay)" among the active gateways.
5. In the Blokbay dashboard set the webhook URL shown under the "Webhook signing secret" field (`https://your-store/?edd-listener=blokbay`) and press "Send a test event".
6. Test it: in the Blokbay dashboard, under Payments on your site, turn on Test mode, place an order and press "Simulate payment" on the payment page: no money moves. While test mode is on, real orders can also be completed without any payment, so turn it off before real sales.

== Frequently Asked Questions ==

= Does Blokbay hold my money? =

No. Payments from a connected wallet are split in the same transaction and your share goes straight to your wallet. Payments by address and QR code are two exact transfers made by the buyer, one of them to your address (Bitcoin always works this way); the one-time payment address on Base is a public contract with no owner and no withdrawal function, which forwards your share to your wallet. Blokbay has no balance in your name.

= How much does it cost? =

1% of each payment, withheld automatically. There is no monthly fee and no fixed cost.

= Which currency must my store use? =

USD, EUR, GBP, CHF, JPY, CAD, AUD, SGD, HKD or AED. The amount is converted to crypto at the current public exchange rate, locked when the buyer chooses the coin. For other store currencies the method is hidden at checkout and the settings page shows a notice.

= When does the customer get the download links? =

When the payment is confirmed on the blockchain and the signed webhook reaches your store, the order is completed and Easy Digital Downloads sends the usual purchase receipt. If the webhook is late, the confirmation page checks the status with the Blokbay API.

= What happens if the customer does not pay? =

The payment page stays open for 24 hours. Once the customer picks a coin, the page shows how long the amount is locked (from 15 minutes to a few hours, depending on the coin and on how the customer pays). If nothing arrives in time, the payment expires and the pending order is marked as failed.

= Can a buyer reverse a payment? =

No. A confirmed blockchain transfer cannot be charged back by the payer. If you want to refund a customer, you send the refund from your wallet.

= Does it work with subscriptions (Recurring Payments)? =

Not yet: this version handles one-time purchases. Crypto transfers are pushed by the buyer, so they cannot be charged automatically every month.

= Is there a test mode? =

Yes. In the Blokbay dashboard (https://blokbay.com/dashboard/gateway, "Payments on your site") turn on Test mode. It is off by default and turns off on its own after 24 hours. While it is on, the payments your site creates are test payments: the payment page says TEST, shows no address or QR code and has a "Simulate payment" button, which sends your site the usual payment.paid webhook with "test": true. No money moves and no fee is charged.

Warning: while test mode is on, real orders on your site can also be completed without any payment. Turn it off before you go back to real sales.

A real payment of 1 USD with USDC on Polygon or Base also stays available, for a few cents of network fee.

= I used another crypto payment plugin that is no longer available. How do I switch? =

Keep the old plugin active until your open orders are settled: match each pending order with the transfers received in your wallet and complete it by hand. Then set up this plugin with the same wallet address and pay a small test order. Step by step guides for stores moving from a crypto plugin that was closed: https://blokbay.com/crypto-payment-gateway#switch

= Can customers write to me in private from my store? =

Yes, if you turn on the chat button. Open [chat.blokbay.com](https://chat.blokbay.com/), sign in with your crypto wallet and choose your @nickname, then go to Settings > Blokbay Chat in WordPress, write the nickname, turn the button on and save. Your customers need a crypto wallet such as MetaMask to sign in. Messages are end-to-end encrypted: only you and your customer can read them. If you also use the plugin Blokbay Chat Button, the button appears once.

= Where do I get support? =

Use the support forum of this plugin or write to mail@blokbay.com.

== Screenshots ==

1. "Pay with crypto" in the Easy Digital Downloads checkout.
2. The Blokbay payment page: the customer chooses the coin and pays from their wallet.
3. Plugin settings in Downloads > Settings > Payments > Crypto (Blokbay).
4. The completed order with the transaction hash and the payment notes.

== Changelog ==

= 1.2.0 =
* New, optional and off by default: a chat button that opens an end-to-end encrypted chat with you on Blokbay Chat. Turn it on in Settings > Blokbay Chat with your @nickname. It is a plain link: no script, no request from your site, never on the cart and checkout pages.
* No change to how payments work. If you do not turn the button on, nothing changes on your store.
* Tested with WordPress 7.2.

= 1.1.2 =
* Privacy: opening the settings page no longer contacts Blokbay. The connection check runs only when you press "Check connection" (new button in the Status panel), "Connect with Blokbay" or "Activate".
* Translations are no longer bundled in the plugin: WordPress loads them from translate.wordpress.org. The .pot file stays in /languages.
* The "External services" section of this readme lists every request to blokbay.com, with what is sent and when.

= 1.1.1 =
* New plugin title and description: Decentralized Crypto Payment Gateway. No change to how payments work.

= 1.1.0 =
* Connect with Blokbay in one click: a button in the settings signs you in to Blokbay, lets you confirm your wallet address and brings you back with the API keys and the webhook set up. Nothing to copy.
* Start with just a wallet: enter a wallet address and an email in the settings and press Activate; payments go straight to that wallet.
* New "Status" panel in the settings: connection, wallet, signed test event from Blokbay and last payment, with a link to fix what is missing.
* Customers only see the coins your account can really receive (Bitcoin and SOL only when you have added those addresses).
* Help box for store owners who do not have a wallet yet.
* Saved keys keep working: sites already set up need no action.

= 1.0.0 =
* First release: Easy Digital Downloads gateway, hosted payment page, signed webhooks, status check on the confirmation page, store currencies USD, EUR, GBP, CHF, JPY, CAD, AUD, SGD, HKD and AED.

== Upgrade Notice ==

= 1.2.0 =
New optional chat button, off by default. Payments and your saved settings do not change.

= 1.1.2 =
The settings page makes no request to Blokbay until you press a button. Translations now come from translate.wordpress.org.

= 1.1.0 =
One-click setup with "Connect with Blokbay", a wallet-only start and a status panel. Saved keys keep working.

= 1.0.0 =
First release.
