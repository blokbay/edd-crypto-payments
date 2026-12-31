# Blokbay Crypto Payments for Easy Digital Downloads – Decentralized USDT & USDC

> **Decentralized crypto payment gateway** by [Blokbay](https://blokbay.com/crypto-payment-gateway): non-custodial, each payment is settled on the blockchain and goes straight to your own wallet, never to a Blokbay wallet. The 1% fee is withheld in the same transaction.

Payment gateway for Easy Digital Downloads (WordPress): accept USDT, USDC, ETH, BTC and SOL, paid straight to your own wallet. 1% per payment, no monthly fee. License GPL-2.0-or-later.

The plugin is published in the official [WordPress.org plugin directory](https://wordpress.org/plugins/blokbay-crypto-payments-for-easy-digital-downloads/): in your dashboard open Plugins > Add New Plugin, search for Blokbay, install and activate. The zip is also in the [Releases](../../releases) of this repository.

## Install
1. WordPress: Plugins > Add New Plugin > Upload Plugin > choose the zip > Activate. Easy Digital Downloads 3.x must be active.
2. Blokbay dashboard > **Payments on your site** (https://blokbay.com/dashboard/gateway): add your wallet addresses, create the **secret key** (shown once), copy the **public key** and the **webhook signing secret**.
3. Downloads > Settings > Payments > **Crypto (Blokbay)**: paste secret key, public key and webhook signing secret, save.
4. Downloads > Settings > Payments > General: enable **Crypto (Blokbay)**.
5. Back in Blokbay set the webhook URL to `https://your-store/?edd-listener=blokbay` (shown in the plugin settings) and press **Send a test event**.
6. Test it: in the Blokbay dashboard, under Payments on your site, turn on Test mode, place an order and press "Simulate payment" on the payment page: no money moves. While test mode is on, real orders can also be completed without any payment, so turn it off before real sales.

## How it works
- At checkout the plugin creates a pending order and a payment (`POST /api/v1/payments`, idempotent per order and amount) and redirects to the Blokbay payment page.
- The customer pays from a connected wallet, or by address and QR code from any wallet or exchange, and returns to the confirmation page.
- The signed webhook `payment.paid` (HMAC SHA-256, checked in constant time, 5 minute tolerance, public key checked) completes the order, so the customer gets the download links. If the webhook is late, the confirmation page asks the API.
- `payment.expired` marks a pending order as failed. A payment that arrives after expiry still completes the order (the funds are already in your wallet).
- The amount and currency must match the order, otherwise the order gets a note and is not completed.

## Optional chat button (since 1.2.0)
Off by default. In **Settings > Blokbay Chat** write your @nickname and turn the button on: your store shows a plain link that opens an end-to-end encrypted chat with you on [Blokbay Chat](https://chat.blokbay.com/). You and your customers sign in with a crypto wallet such as MetaMask: no password, no email, no phone number. No script and no request from your site; never on the cart and checkout pages.

## Requirements
WordPress 6.7+, Easy Digital Downloads 3.x (tested with 3.7.3 on WordPress 7.2), PHP 7.4+, store currency USD, EUR, GBP, CHF, JPY, CAD, AUD, SGD, HKD or AED (converted to crypto at the current exchange rate).

Docs: https://blokbay.com/docs/api · Terms: https://blokbay.com/terms · Privacy: https://blokbay.com/privacy · Support: mail@blokbay.com

## Test mode

In the Blokbay dashboard ([Payments on your site](https://blokbay.com/dashboard/gateway)) turn on Test mode. It is off by default and turns off on its own after 24 hours. While it is on, the payments your site creates are test payments: the payment page says TEST, shows no address or QR code and has a "Simulate payment" button, which sends your site the usual payment.paid webhook with "test": true. No money moves and no fee is charged.

Warning: while test mode is on, real orders on your site can also be completed without any payment. Turn it off before you go back to real sales.

A real payment of 1 USD with USDC on Polygon or Base also stays available, for a few cents of network fee.
