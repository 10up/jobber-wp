# Jobber API Switcher (testing only)

A small WordPress plugin that switches the Jobber plugin between the production and staging middleware. Use it to test middleware changes on a WordPress site before they reach production.

It is for test sites only. It is not part of the Jobber plugin release, and it is never included in the release zip.

## What it does

- Adds a settings page under **Tools > Jobber API** with two choices: **Production** (the default) and **Staging**.
- When you choose Staging, it sets `JOBBER_API_URL` to `https://jobber-stage.10upmanaged.io`. The Jobber plugin reads this constant to decide which middleware to call.
- Shows the active middleware in the admin bar, for example "Jobber API: Staging", so nobody forgets that a site is on staging.
- If `JOBBER_API_URL` is already set in `wp-config.php`, that value always wins. The settings page shows a warning, and the admin bar says "Jobber API: set in wp-config".

## Install

In the repo's wp-env environment (`npm run env:start`), the switcher is already installed and active on the development site. Go straight to [Switch to staging](#switch-to-staging).

On any other site:

1. Copy or symlink this folder into `wp-content/plugins` on a site that has the Jobber plugin:

   ```bash
   ln -s /path/to/jobber-wp/tools/jobber-api-switcher /path/to/site/wp-content/plugins/jobber-api-switcher
   ```

2. Activate **Jobber API Switcher (testing only)** under **Plugins**.
3. Remove any `JOBBER_API_URL` line from `wp-config.php`, or the switcher has no effect.

## Switch to staging

Each middleware keeps its own connections. A connection made on production does not work on staging, and the other way round. So always disconnect before you switch.

1. Go to **Settings > Jobber** and click **Disconnect**.
2. Go to **Tools > Jobber API**, choose **Staging** and click **Save environment**.
3. Go to **Settings > Jobber** and click **Connect to Jobber**. Sign in to Jobber and allow access.
4. Embed a form with the Jobber block and check that it loads.

To go back, disconnect, choose **Production**, and connect again.

## Connecting from a local site

To connect, the middleware calls back to your site to collect a token. It must reach the site over the internet, so a local site such as `mysite.local` fails with "We couldn't reach your website".

Open a temporary tunnel for the connect step only:

1. Start a tunnel. For example, with [cloudflared](https://developers.cloudflare.com/cloudflare-one/connections/connect-networks/do-more-with-tunnels/trycloudflare/) (no account needed):

   ```bash
   cloudflared tunnel --url https://mysite.local --http-host-header mysite.local --no-tls-verify
   ```

   It prints a public address such as `https://random-words.trycloudflare.com`.

2. Set the site address to the tunnel address:

   ```bash
   wp option update siteurl https://random-words.trycloudflare.com
   wp option update home https://random-words.trycloudflare.com
   ```

3. Open the site through the tunnel address, log in, and connect as described above.
4. Set the site address back, then stop the tunnel with Ctrl+C:

   ```bash
   wp option update siteurl https://mysite.local
   wp option update home https://mysite.local
   ```

The connection keeps working after you set the address back. Forms still load from staging.

While the tunnel runs, anyone with the address can reach your local site. Keep it open only for the connect step.

## Add another middleware

Use the `jobber_api_switcher_environments` filter, for example for a middleware running on your machine. The switcher reads the filter as soon as it loads, so add the filter in a must-use plugin, for example `wp-content/mu-plugins/jobber-local-middleware.php`. A filter in a theme or a normal plugin runs too late.

```php
add_filter(
	'jobber_api_switcher_environments',
	function ( $environments ) {
		$environments['local'] = [
			'label' => 'Local',
			'url'   => 'http://localhost:8000',
		];
		return $environments;
	}
);
```
